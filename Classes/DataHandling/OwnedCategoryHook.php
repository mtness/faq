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
            foreach ($questionUids as $questionUid) {
                $contentUid = $service->getContentUidOfQuestion($questionUid);
                if ($contentUid > 0 && !\in_array($contentUid, $contentUids, true)) {
                    $contentUids[] = $contentUid;
                }
            }

            foreach ($contentUids as $contentUid) {
                $service->syncContentElement($contentUid);
            }

            foreach ($pageUids as $pageUid) {
                $service->syncPageTitle((int)$pageUid);
            }

            $service->removeUnusedPageCategories();
        });
    }

    /**
     * Runs after copied records got their relations remapped, so the questions of a copy already know their category.
     */
    public function processCmdmap_afterFinish(DataHandler $dataHandler): void
    {
        if (self::$running || [] === array_intersect_key($dataHandler->cmdmap, array_flip(['tt_content', 'tx_faq_domain_model_question', 'pages']))) {
            return;
        }

        $contentUids = array_map('intval', array_values($dataHandler->copyMappingArray_merged['tt_content'] ?? []));
        foreach ($dataHandler->cmdmap['tt_content'] ?? [] as $id => $commands) {
            if (isset($commands['move'])) {
                $contentUids[] = (int)$id;
            }
        }

        $contentUids = array_values(array_unique($contentUids));
        $categoryUids = array_map('intval', array_values($dataHandler->copyMappingArray_merged['tx_faq_domain_model_questioncategory'] ?? []));

        $this->run(static function (OwnedCategoryService $service) use ($contentUids, $categoryUids): void {
            $service->repairCopiedPageCategories($categoryUids);

            foreach ($contentUids as $contentUid) {
                $service->syncContentElement($contentUid);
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
