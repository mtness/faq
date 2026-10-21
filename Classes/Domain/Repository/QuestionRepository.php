<?php

declare(strict_types = 1);

namespace HDNET\Faq\Domain\Repository;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

class QuestionRepository extends Repository
{
    /**
     * Orderings.
     *
     * @var array
     */
    protected $defaultOrderings = [
        'title' => QueryInterface::ORDER_ASCENDING,
    ];

    public function __construct(
        ExtensionConfiguration $extensionConfiguration,
        protected readonly ConnectionPool $connectionPool,
    ) {
        parent::__construct();

        if ($extensionConfiguration->get('faq')['enableManuallySorting'] ?? false) {
            $this->defaultOrderings = [
                'sorting' => QueryInterface::ORDER_ASCENDING,
            ];
        }
    }

    public function initializeObject(): void
    {
        $querySettings = $this->createQuery()->getQuerySettings();
        // Show questions from all pages
        $querySettings->setRespectStoragePage(false);
        $this->setDefaultQuerySettings($querySettings);
    }

    /**
     * @param iterable|string $categories
     */
    public function findByCategories($categories, ?int $pid = null)
    {
        $query = $this->createQuery();

        $categorySelection = [];

        if (!is_iterable($categories)) {
            $categories = GeneralUtility::intExplode(',', $categories);
        }

        foreach ($categories as $category) {
            $categorySelection[] = $query->contains('categories', $category);
        }

        if ([] === $categorySelection) {
            // No categories given: match nothing instead of everything
            $query->matching($query->equals('uid', 0));

            return $query->execute();
        }

        $query->matching($this->withPid($query, $query->logicalOr(...$categorySelection), $pid));

        return $query->execute();
    }

    public function findByCategory($category, ?int $pid = null)
    {
        return $this->findByCategories([$category], $pid);
    }

    /**
     * All questions, with or without category.
     */
    public function findAllQuestions(?int $pid = null): QueryResultInterface
    {
        $query = $this->createQuery();
        if (null !== $pid) {
            $query->matching($query->equals('pid', $pid));
        }

        return $query->execute();
    }

    /**
     * Questions entered inside one content element, in the order of the editor.
     */
    public function findByContentElement(int $contentElementUid): QueryResultInterface
    {
        $query = $this->createQuery();
        $query->matching($query->equals('ttContent', $contentElementUid));
        $query->setOrderings(['sorting' => QueryInterface::ORDER_ASCENDING]);

        return $query->execute();
    }

    /**
     * Questions that are not assigned to any existing category.
     */
    public function findWithoutCategory(?int $pid = null): QueryResultInterface
    {
        $query = $this->createQuery();
        $uids = $this->getUidsWithoutCategory();

        if ([] === $uids) {
            $query->matching($query->equals('uid', 0));

            return $query->execute();
        }

        $query->matching($this->withPid($query, $query->in('uid', $uids), $pid));

        return $query->execute();
    }

    /**
     * @return int[]
     */
    protected function getUidsWithoutCategory(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_faq_domain_model_question');
        $queryBuilder->getRestrictions()->removeAll();

        $uids = $queryBuilder
            ->select('question.uid')
            ->from('tx_faq_domain_model_question', 'question')
            ->leftJoin(
                'question',
                'tx_faq_mm_question_questioncategory',
                'mm',
                $queryBuilder->expr()->eq('mm.uid_local', $queryBuilder->quoteIdentifier('question.uid'))
            )
            ->leftJoin(
                'mm',
                'tx_faq_domain_model_questioncategory',
                'category',
                (string)$queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('category.uid', $queryBuilder->quoteIdentifier('mm.uid_foreign')),
                    $queryBuilder->expr()->eq('category.deleted', 0)
                )
            )
            ->where($queryBuilder->expr()->isNull('category.uid'))
            ->executeQuery()
            ->fetchFirstColumn();

        return array_map('intval', $uids);
    }

    protected function withPid(QueryInterface $query, $constraint, ?int $pid)
    {
        if (null === $pid) {
            return $constraint;
        }

        return $query->logicalAnd($constraint, $query->equals('pid', $pid));
    }
}
