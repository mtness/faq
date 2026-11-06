<?php

declare(strict_types = 1);

namespace HDNET\Faq\Tests\Functional\EventListener;

use HDNET\Faq\EventListener\FaqBackendPreview;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\View\PageLayoutContext;
use TYPO3\CMS\Backend\View\Event\PageContentPreviewRenderingEvent;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FaqBackendPreviewTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['lochmueller/faq'];

    #[Test]
    public function thePreviewListsTheQuestionsOfThePluginInTheirOrder(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/PluginWithQuestions.csv');
        $event = $this->createEvent(7);

        $this->createSubject()($event);

        $preview = (string)$event->getPreviewContent();
        self::assertStringContainsString('First', $preview);
        self::assertStringContainsString('Answer one', $preview);
        self::assertLessThan(strpos($preview, 'Second'), strpos($preview, 'First'));
        self::assertStringNotContainsString('Of another plugin', $preview);
    }

    #[Test]
    public function aPluginWithoutQuestionsKeepsTheDefaultPreview(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/PluginWithQuestions.csv');
        $event = $this->createEvent(9);

        $this->createSubject()($event);

        self::assertNull($event->getPreviewContent());
    }

    private function createSubject(): FaqBackendPreview
    {
        return new FaqBackendPreview($this->get(ConnectionPool::class), $this->get(IconFactory::class));
    }

    private function createEvent(int $uid): PageContentPreviewRenderingEvent
    {
        $row = $this->get(ConnectionPool::class)->getConnectionForTable('tt_content')
            ->select(['*'], 'tt_content', ['uid' => $uid])
            ->fetchAssociative();

        // TYPO3 13 hands the row to the listener, TYPO3 14 a record object
        $record = (new Typo3Version())->getMajorVersion() >= 14
            ? $this->get(RecordFactory::class)->createResolvedRecordFromDatabaseRow('tt_content', $row)
            : $row;
        $context = (new \ReflectionClass(PageLayoutContext::class))->newInstanceWithoutConstructor();

        return new PageContentPreviewRenderingEvent('tt_content', 'faq_faq', $record, $context);
    }
}
