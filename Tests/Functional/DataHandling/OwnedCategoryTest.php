<?php

declare(strict_types = 1);

namespace HDNET\Faq\Tests\Functional\DataHandling;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class OwnedCategoryTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['lochmueller/faq'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUser.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Pages.csv');
        $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('default');
    }

    #[Test]
    public function pluginWithoutCategoryGetsACategoryNamedLikeItsPage(): void
    {
        $pluginUid = $this->createPlugin(['Question one', 'Question two']);

        $category = $this->getPageCategory(1);
        self::assertSame('Products', $category['title']);
        self::assertSame([(int)$category['uid']], $this->getCategoriesOfQuestion($this->getQuestionUids($pluginUid)[0]));
        self::assertSame([(int)$category['uid']], $this->getCategoriesOfQuestion($this->getQuestionUids($pluginUid)[1]));
    }

    #[Test]
    public function aChosenCategoryIsUsedInsteadOfThePageCategory(): void
    {
        $categoryUid = $this->createCategory('Manual');
        $pluginUid = $this->createPlugin(['Question one'], $categoryUid);

        self::assertSame([$categoryUid], $this->getCategoriesOfQuestion($this->getQuestionUids($pluginUid)[0]));
        self::assertFalse($this->getPageCategory(1));
    }

    #[Test]
    public function theCategoryFollowsTheTitleOfThePage(): void
    {
        $this->createPlugin(['Question one']);

        $this->process(['pages' => [1 => ['title' => 'Renamed']]]);

        self::assertSame('Renamed', $this->getPageCategory(1)['title']);
    }

    #[Test]
    public function theCategoryIsRemovedWithTheLastPluginUsingIt(): void
    {
        $pluginUid = $this->createPlugin(['Question one']);
        self::assertIsArray($this->getPageCategory(1));

        $this->process([], ['tt_content' => [$pluginUid => ['delete' => 1]]]);

        self::assertFalse($this->getPageCategory(1));
    }

    #[Test]
    public function aCopiedPageGetsACategoryOfItsOwn(): void
    {
        $this->createPlugin(['Question one']);

        $dataHandler = $this->process([], ['pages' => [1 => ['copy' => 0]]]);
        $newPageUid = (int)$dataHandler->copyMappingArray_merged['pages'][1];

        $copyCategory = $this->getPageCategory($newPageUid);
        self::assertIsArray($copyCategory);
        self::assertSame($newPageUid, (int)$copyCategory['pid']);
        self::assertNotSame((int)$this->getPageCategory(1)['uid'], (int)$copyCategory['uid']);
    }

    /**
     * @param string[] $questionTitles
     */
    private function createPlugin(array $questionTitles, int $categoryUid = 0): int
    {
        $questions = [];
        $newIds = [];
        foreach ($questionTitles as $index => $title) {
            $newIds[] = 'NEW' . ($index + 2);
            $questions['NEW' . ($index + 2)] = ['pid' => 1, 'title' => $title];
        }

        $dataHandler = $this->process([
            'tt_content' => [
                'NEW1' => [
                    'pid' => 1,
                    'CType' => 'faq_faq',
                    'tx_faq_category' => $categoryUid,
                    'tx_faq_questions' => implode(',', $newIds),
                ],
            ],
            'tx_faq_domain_model_question' => $questions,
        ]);

        return (int)$dataHandler->substNEWwithIDs['NEW1'];
    }

    private function createCategory(string $title): int
    {
        $dataHandler = $this->process(['tx_faq_domain_model_questioncategory' => ['NEW1' => ['pid' => 1, 'title' => $title]]]);

        return (int)$dataHandler->substNEWwithIDs['NEW1'];
    }

    private function process(array $data, array $commands = []): DataHandler
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, $commands);
        if ([] !== $data) {
            $dataHandler->process_datamap();
        }

        if ([] !== $commands) {
            $dataHandler->process_cmdmap();
        }

        self::assertSame([], $dataHandler->errorLog);

        return $dataHandler;
    }

    /**
     * @return array<string, mixed>|false
     */
    private function getPageCategory(int $pageUid): array|false
    {
        return $this->getConnection('tx_faq_domain_model_questioncategory')
            ->select(['uid', 'pid', 'title'], 'tx_faq_domain_model_questioncategory', ['tx_faq_page' => $pageUid, 'deleted' => 0])
            ->fetchAssociative();
    }

    /**
     * @return int[]
     */
    private function getQuestionUids(int $pluginUid): array
    {
        return array_map('intval', $this->getConnection('tx_faq_domain_model_question')
            ->select(['uid'], 'tx_faq_domain_model_question', ['tt_content' => $pluginUid, 'deleted' => 0], [], ['sorting' => 'ASC'])
            ->fetchFirstColumn());
    }

    /**
     * @return int[]
     */
    private function getCategoriesOfQuestion(int $questionUid): array
    {
        return array_map('intval', $this->getConnection('tx_faq_mm_question_questioncategory')
            ->select(['uid_foreign'], 'tx_faq_mm_question_questioncategory', ['uid_local' => $questionUid])
            ->fetchFirstColumn());
    }

    private function getConnection(string $table): \TYPO3\CMS\Core\Database\Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable($table);
    }
}
