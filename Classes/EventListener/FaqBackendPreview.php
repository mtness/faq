<?php

declare(strict_types = 1);

namespace HDNET\Faq\EventListener;

use TYPO3\CMS\Backend\View\Event\PageContentPreviewRenderingEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Shows the questions entered in a FAQ plugin in the page module.
 */
#[AsEventListener(identifier: 'faq/backend-preview')]
final class FaqBackendPreview
{
    private const MAX_QUESTIONS = 10;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {
    }

    public function __invoke(PageContentPreviewRenderingEvent $event): void
    {
        if ('tt_content' !== $event->getTable() || 'faq_faq' !== $event->getRecordType()) {
            return;
        }

        $record = $event->getRecord();
        $titles = $this->connectionPool->getConnectionForTable('tx_faq_domain_model_question')->select(
            ['title'],
            'tx_faq_domain_model_question',
            ['tt_content' => (int)($record['uid'] ?? 0), 'deleted' => 0],
            [],
            ['sorting' => 'ASC'],
        )->fetchFirstColumn();

        if ([] === $titles) {
            return;
        }

        $items = '';
        foreach (\array_slice($titles, 0, self::MAX_QUESTIONS) as $title) {
            $items .= '<li>' . htmlspecialchars((string)$title) . '</li>';
        }

        $more = \count($titles) > self::MAX_QUESTIONS ? '<p>…</p>' : '';
        $label = $GLOBALS['LANG']?->sL('LLL:EXT:faq/Resources/Private/Language/locallang_be.xlf:preview.questions') ?: 'Questions';

        $event->setPreviewContent(
            '<p><strong>' . htmlspecialchars($label) . ' (' . \count($titles) . ')</strong></p><ol>' . $items . '</ol>' . $more
        );
    }
}
