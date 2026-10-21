<?php

declare(strict_types = 1);

namespace HDNET\Faq\DataHandling;

use HDNET\Faq\Service\OwnedCategoryService;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * DataHandler hook that keeps the questions of a FAQ plugin assigned to their category.
 */
class OwnedCategoryHook
{
    private static bool $running = false;

    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        if (self::$running) {
            return;
        }

        $contentUids = [];
        foreach (array_keys($dataHandler->datamap['tt_content'] ?? []) as $id) {
            $contentUids[] = (int)($dataHandler->substNEWwithIDs[$id] ?? $id);
        }

        $questionUids = [];
        foreach (array_keys($dataHandler->datamap['tx_faq_domain_model_question'] ?? []) as $id) {
            $questionUids[] = (int)($dataHandler->substNEWwithIDs[$id] ?? $id);
        }

        $pageUids = array_filter(array_keys($dataHandler->datamap['pages'] ?? []), 'is_int');

        $contentUids = array_unique($contentUids);
        if ([] === $contentUids && [] === $questionUids && [] === $pageUids) {
            return;
        }

        $this->run(static function (OwnedCategoryService $service) use ($contentUids, $questionUids, $pageUids): void {
            foreach ($contentUids as $contentUid) {
                $service->syncContentElement($contentUid);
            }

            foreach ($questionUids as $questionUid) {
                $service->syncQuestion($questionUid);
            }

            foreach ($pageUids as $pageUid) {
                $service->syncPageTitle((int)$pageUid);
            }

            $service->removeUnusedPageCategories();
        });
    }

    /**
     * @param int|string $id
     * @param mixed $value
     * @param mixed $pasteUpdate
     */
    public function processCmdmap_postProcess(string $command, string $table, $id, $value, DataHandler $dataHandler, $pasteUpdate): void
    {
        if (self::$running || !in_array($table, ['tt_content', 'tx_faq_domain_model_question', 'pages'], true)) {
            return;
        }

        $contentUids = [];
        if (in_array($command, ['copy', 'move'], true)) {
            if ('tt_content' === $table) {
                $contentUids = 'copy' === $command
                    ? array_values($dataHandler->copyMappingArray_merged['tt_content'] ?? [])
                    : [(int)$id];
            } elseif ('pages' === $table && 'copy' === $command) {
                $contentUids = array_values($dataHandler->copyMappingArray_merged['tt_content'] ?? []);
            }
        } elseif (!in_array($command, ['delete', 'undelete'], true)) {
            return;
        }

        $this->run(static function (OwnedCategoryService $service) use ($contentUids): void {
            foreach ($contentUids as $contentUid) {
                $service->syncContentElement((int)$contentUid);
            }

            $service->removeUnusedPageCategories();
        });
    }

    protected function run(callable $callback): void
    {
        self::$running = true;
        try {
            $callback(GeneralUtility::makeInstance(OwnedCategoryService::class));
        } finally {
            self::$running = false;
        }
    }
}
