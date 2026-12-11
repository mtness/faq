<?php

declare(strict_types = 1);

namespace HDNET\Faq\Tests\Functional\Tca;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FaqShowitemTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['lochmueller/faq'];

    #[Test]
    public function theQuestionsAreShownInThePluginTabBelowThePluginSettings(): void
    {
        $pluginTab = $this->getTabContaining('pi_flexform');

        self::assertNotNull($pluginTab);
        self::assertContains('tx_faq_category', $pluginTab);
        self::assertContains('tx_faq_questions', $pluginTab);
        self::assertLessThan(
            (int)array_search('tx_faq_category', $pluginTab, true),
            (int)array_search('pi_flexform', $pluginTab, true),
            'The plugin settings are shown above the questions'
        );
        self::assertLessThan(
            (int)array_search('tx_faq_questions', $pluginTab, true),
            (int)array_search('tx_faq_category', $pluginTab, true),
            'The category is shown above the questions'
        );
    }

    #[Test]
    public function theQuestionsDoNotOpenATabOfTheirOwn(): void
    {
        $tabs = $this->getTabs();

        self::assertCount(
            1,
            array_filter($tabs, static fn (array $tab): bool => in_array('tx_faq_questions', $tab, true))
        );
        self::assertSame(
            [],
            array_filter(
                $tabs,
                static fn (array $tab): bool => str_starts_with($tab[0], '--div--') && str_contains($tab[0], 'tab.questions')
            )
        );
    }

    /**
     * The items of the showitem of the FAQ plugin, grouped by the tab they belong to.
     *
     * The first item of a tab is its "--div--" definition, the others are the fields it holds.
     *
     * @return array<int, array<int, string>>
     */
    private function getTabs(): array
    {
        $showitem = $GLOBALS['TCA']['tt_content']['types']['faq_faq']['showitem'] ?? '';
        $items = GeneralUtility::trimExplode(',', $showitem, true);

        $tabs = [];
        foreach ($items as $item) {
            if (str_starts_with($item, '--div--')) {
                $tabs[] = [$item];
                continue;
            }
            if ($tabs === []) {
                $tabs[] = [];
            }
            $tabs[count($tabs) - 1][] = GeneralUtility::trimExplode(';', $item)[0];
        }

        return $tabs;
    }

    /**
     * @return array<int, string>|null
     */
    private function getTabContaining(string $field): ?array
    {
        foreach ($this->getTabs() as $tab) {
            if (in_array($field, $tab, true)) {
                return $tab;
            }
        }

        return null;
    }
}
