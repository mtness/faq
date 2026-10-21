<?php

declare(strict_types = 1);

namespace HDNET\Faq\Service;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Keeps the questions entered inside a FAQ plugin assigned to a category, so the other plugins find them.
 *
 * The category is chosen in the plugin (tt_content.tx_faq_category). Without a choice the plugin falls back to
 * a category named like its page, which is created on demand (questioncategory.tx_faq_page) and removed again
 * as soon as no question uses it.
 */
class OwnedCategoryService
{
    private const TABLE_CONTENT = 'tt_content';
    private const TABLE_QUESTION = 'tx_faq_domain_model_question';
    private const TABLE_CATEGORY = 'tx_faq_domain_model_questioncategory';
    private const TABLE_MM = 'tx_faq_mm_question_questioncategory';
    private const CTYPE = 'faq_faq';

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
    ) {
    }

    /**
     * Uid of the plugin a question is entered in, 0 for a standalone question.
     */
    public function getContentUidOfQuestion(int $questionUid): int
    {
        return (int)$this->connectionPool->getConnectionForTable(self::TABLE_QUESTION)->select(
            ['tt_content'],
            self::TABLE_QUESTION,
            ['uid' => $questionUid]
        )->fetchOne();
    }

    /**
     * Assign the inline questions of a plugin to its category.
     */
    public function syncContentElement(int $contentUid): void
    {
        $contentRow = $this->connectionPool->getConnectionForTable(self::TABLE_CONTENT)->select(
            ['uid', 'pid', 'CType', 'deleted', 'tx_faq_category'],
            self::TABLE_CONTENT,
            ['uid' => $contentUid]
        )->fetchAssociative();

        if (false === $contentRow || self::CTYPE !== $contentRow['CType'] || (int)$contentRow['deleted'] > 0) {
            return;
        }

        $questionUids = $this->getInlineQuestionUids($contentUid);
        if ([] === $questionUids) {
            return;
        }

        $categoryUid = (int)$contentRow['tx_faq_category'];
        if ($categoryUid > 0 && !$this->categoryExists($categoryUid)) {
            $categoryUid = 0;
        }

        if (0 === $categoryUid) {
            $categoryUid = $this->getOrCreatePageCategory((int)$contentRow['pid']);
            $this->warnAboutSharedPageCategory($contentUid, (int)$contentRow['pid']);
        }

        if ($categoryUid > 0) {
            $this->assignCategory($questionUids, $categoryUid);
        }
    }

    /**
     * Let the page category follow the title of its page.
     */
    public function syncPageTitle(int $pageUid): void
    {
        $title = $this->getPageTitle($pageUid);
        $category = $this->connectionPool->getConnectionForTable(self::TABLE_CATEGORY)->select(
            ['uid', 'title'],
            self::TABLE_CATEGORY,
            ['tx_faq_page' => $pageUid, 'deleted' => 0]
        )->fetchAssociative();

        if (false !== $category && '' !== $title && $category['title'] !== $title) {
            $this->process([self::TABLE_CATEGORY => [(int)$category['uid'] => ['title' => $title]]]);
        }
    }

    /**
     * A page category that was copied together with its page belongs to the new page.
     *
     * @param int[] $categoryUids
     */
    public function repairCopiedPageCategories(array $categoryUids): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_CATEGORY);
        foreach ($categoryUids as $categoryUid) {
            $row = $connection->select(['pid', 'tx_faq_page'], self::TABLE_CATEGORY, ['uid' => $categoryUid])->fetchAssociative();
            if (false !== $row && (int)$row['tx_faq_page'] > 0 && (int)$row['tx_faq_page'] !== (int)$row['pid']) {
                $connection->update(self::TABLE_CATEGORY, ['tx_faq_page' => (int)$row['pid']], ['uid' => $categoryUid]);
            }
        }
    }

    /**
     * Delete the page categories no question uses anymore.
     */
    public function removeUnusedPageCategories(): void
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_CATEGORY);
        $queryBuilder->getRestrictions()->removeAll();

        $categoryUids = $queryBuilder
            ->select('category.uid')
            ->from(self::TABLE_CATEGORY, 'category')
            ->where(
                $queryBuilder->expr()->gt('category.tx_faq_page', 0),
                $queryBuilder->expr()->eq('category.deleted', 0)
            )
            ->executeQuery()
            ->fetchFirstColumn();

        $delete = [];
        foreach ($categoryUids as $categoryUid) {
            if (!$this->hasQuestions((int)$categoryUid)) {
                $delete[self::TABLE_CATEGORY][(int)$categoryUid]['delete'] = 1;
            }
        }

        if ([] !== $delete) {
            $this->process([], $delete);
        }
    }

    /**
     * @return int[]
     */
    protected function getInlineQuestionUids(int $contentUid): array
    {
        $uids = $this->connectionPool->getConnectionForTable(self::TABLE_QUESTION)->select(
            ['uid'],
            self::TABLE_QUESTION,
            ['tt_content' => $contentUid, 'deleted' => 0]
        )->fetchFirstColumn();

        return array_map('intval', $uids);
    }

    protected function categoryExists(int $categoryUid): bool
    {
        return false !== $this->connectionPool->getConnectionForTable(self::TABLE_CATEGORY)->select(
            ['uid'],
            self::TABLE_CATEGORY,
            ['uid' => $categoryUid, 'deleted' => 0]
        )->fetchOne();
    }

    protected function hasQuestions(int $categoryUid): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_MM);
        $queryBuilder->getRestrictions()->removeAll();

        return (int)$queryBuilder
            ->count('question.uid')
            ->from(self::TABLE_MM, 'mm')
            ->innerJoin(
                'mm',
                self::TABLE_QUESTION,
                'question',
                (string)$queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('question.uid', $queryBuilder->quoteIdentifier('mm.uid_local')),
                    $queryBuilder->expr()->eq('question.deleted', 0)
                )
            )
            ->where($queryBuilder->expr()->eq('mm.uid_foreign', $queryBuilder->createNamedParameter($categoryUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne() > 0;
    }

    protected function getOrCreatePageCategory(int $pageUid): int
    {
        $existing = $this->connectionPool->getConnectionForTable(self::TABLE_CATEGORY)->select(
            ['uid'],
            self::TABLE_CATEGORY,
            ['tx_faq_page' => $pageUid, 'deleted' => 0]
        )->fetchOne();

        if (false !== $existing) {
            return (int)$existing;
        }

        $title = $this->getPageTitle($pageUid);
        if ('' === $title) {
            return 0;
        }

        $dataHandler = $this->process([
            self::TABLE_CATEGORY => [
                'NEW1' => ['pid' => $pageUid, 'title' => $title, 'tx_faq_page' => $pageUid],
            ],
        ]);

        return (int)($dataHandler->substNEWwithIDs['NEW1'] ?? 0);
    }

    /**
     * @param int[] $questionUids
     */
    protected function assignCategory(array $questionUids, int $categoryUid): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_MM);

        $data = [];
        foreach ($questionUids as $questionUid) {
            $assigned = array_map('intval', $connection->select(
                ['uid_foreign'],
                self::TABLE_MM,
                ['uid_local' => $questionUid]
            )->fetchFirstColumn());

            if ([$categoryUid] !== $assigned) {
                $data[self::TABLE_QUESTION][$questionUid]['categories'] = (string)$categoryUid;
            }
        }

        if ([] !== $data) {
            $this->process($data);
        }
    }

    protected function getPageTitle(int $pageUid): string
    {
        $title = $this->connectionPool->getConnectionForTable('pages')->select(
            ['title'],
            'pages',
            ['uid' => $pageUid]
        )->fetchOne();

        return false === $title ? '' : (string)$title;
    }

    /**
     * Two plugins on one page may not both fall back to the page category: their questions would merge.
     */
    protected function warnAboutSharedPageCategory(int $contentUid, int $pageUid): void
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_CONTENT);
        $otherPlugins = $queryBuilder
            ->select('content.uid')
            ->from(self::TABLE_CONTENT, 'content')
            ->innerJoin(
                'content',
                self::TABLE_QUESTION,
                'question',
                (string)$queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('question.tt_content', $queryBuilder->quoteIdentifier('content.uid')),
                    $queryBuilder->expr()->eq('question.deleted', 0)
                )
            )
            ->where(
                $queryBuilder->expr()->eq('content.pid', $queryBuilder->createNamedParameter($pageUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('content.CType', $queryBuilder->createNamedParameter(self::CTYPE)),
                $queryBuilder->expr()->eq('content.tx_faq_category', 0),
                $queryBuilder->expr()->neq('content.uid', $queryBuilder->createNamedParameter($contentUid, Connection::PARAM_INT))
            )
            ->groupBy('content.uid')
            ->executeQuery()
            ->fetchFirstColumn();

        if ([] === $otherPlugins) {
            return;
        }

        $languageService = $GLOBALS['LANG'] ?? null;
        $label = static fn (string $key, string $fallback): string => $languageService
            ? ($languageService->sL('LLL:EXT:faq/Resources/Private/Language/locallang_be.xlf:' . $key) ?: $fallback)
            : $fallback;

        GeneralUtility::makeInstance(FlashMessageService::class)
            ->getMessageQueueByIdentifier()
            ->enqueue(GeneralUtility::makeInstance(
                FlashMessage::class,
                $label(
                    'warning.sharedPageCategory.message',
                    'Another FAQ plugin on this page also uses the page category. Choose a category for one of the plugins, otherwise their questions are merged.'
                ),
                $label('warning.sharedPageCategory.title', 'FAQ plugins share one category'),
                ContextualFeedbackSeverity::WARNING,
                true
            ));
    }

    protected function process(array $data = [], array $commands = []): DataHandler
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, $commands);
        if ([] !== $data) {
            $dataHandler->process_datamap();
        }

        if ([] !== $commands) {
            $dataHandler->process_cmdmap();
        }

        return $dataHandler;
    }
}
