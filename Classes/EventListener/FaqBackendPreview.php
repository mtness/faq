<?php

declare(strict_types = 1);

namespace HDNET\Faq\EventListener;

use TYPO3\CMS\Backend\View\Event\PageContentPreviewRenderingEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;

/**
 * Shows the questions entered in a FAQ plugin in the page module.
 */
#[AsEventListener(identifier: 'faq/backend-preview')]
final class FaqBackendPreview
{
    private const MAX_QUESTIONS = 10;
    private const MAX_ANSWER_LENGTH = 120;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly IconFactory $iconFactory,
    ) {
    }

    public function __invoke(PageContentPreviewRenderingEvent $event): void
    {
        if ('tt_content' !== $event->getTable() || 'faq_faq' !== $event->getRecordType()) {
            return;
        }

        $record = $event->getRecord();
        // TYPO3 13 passes the row as array, TYPO3 14 a record object
        $contentUid = \is_array($record) ? (int)($record['uid'] ?? 0) : (int)$record->getUid();
        $questions = $this->connectionPool->getConnectionForTable('tx_faq_domain_model_question')->select(
            ['title', 'answer'],
            'tx_faq_domain_model_question',
            ['tt_content' => $contentUid, 'deleted' => 0],
            [],
            ['sorting' => 'ASC'],
        )->fetchAllAssociative();

        if ([] === $questions) {
            return;
        }

        $items = '';
        foreach (\array_slice($questions, 0, self::MAX_QUESTIONS) as $question) {
            $items .= '<li>' . $this->renderIcon('faq-question') . htmlspecialchars((string)$question['title']);
            $answer = $this->answerText((string)($question['answer'] ?? ''));
            if ('' !== $answer) {
                $items .= '<div>' . $this->renderIcon('faq-answer') . htmlspecialchars($answer) . '</div>';
            }
            $items .= '</li>';
        }

        $more = \count($questions) > self::MAX_QUESTIONS ? '<p>…</p>' : '';
        $label = ($GLOBALS['LANG'] ?? null)?->sL('LLL:EXT:faq/Resources/Private/Language/locallang_be.xlf:preview.questions') ?: 'Questions';

        $event->setPreviewContent(
            '<p><strong>' . htmlspecialchars($label) . ' (' . \count($questions) . ')</strong></p><ol>' . $items . '</ol>' . $more
        );
    }

    private function renderIcon(string $identifier): string
    {
        return $this->iconFactory->getIcon($identifier, IconSize::SMALL)->render();
    }

    /**
     * The answer is rich text, the preview shows it as plain text in one line.
     */
    private function answerText(string $answer): string
    {
        $text = trim(html_entity_decode(strip_tags($answer), \ENT_QUOTES | \ENT_HTML5));
        if (mb_strlen($text) > self::MAX_ANSWER_LENGTH) {
            $text = mb_substr($text, 0, self::MAX_ANSWER_LENGTH) . '…';
        }

        return $text;
    }
}
