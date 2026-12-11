<?php

declare(strict_types = 1);

namespace HDNET\Faq\Tests\Functional\Tca;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FaqIconTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['lochmueller/faq'];

    #[Test]
    public function theQuestionRecordUsesTheQuestionIcon(): void
    {
        self::assertSame(
            'EXT:faq/Resources/Public/Icons/faq-question.svg',
            $GLOBALS['TCA']['tx_faq_domain_model_question']['ctrl']['iconfile'] ?? ''
        );
    }

    #[Test]
    public function theQuestionCategoryRecordUsesTheCategoryIcon(): void
    {
        self::assertSame(
            'EXT:faq/Resources/Public/Icons/faq-question-category.svg',
            $GLOBALS['TCA']['tx_faq_domain_model_questioncategory']['ctrl']['iconfile'] ?? ''
        );
    }

    #[Test]
    #[DataProvider('iconFileProvider')]
    public function theIconFileExists(string $fileName): void
    {
        $path = GeneralUtility::getFileAbsFileName('EXT:faq/Resources/Public/Icons/' . $fileName);

        self::assertNotFalse($path);
        self::assertFileExists($path);
    }

    #[Test]
    #[DataProvider('registeredIconProvider')]
    public function theIconIsRegisteredInTheIconApi(string $identifier, string $source): void
    {
        $icons = $this->getContainer()->get('icons')->getArrayCopy();

        self::assertArrayHasKey($identifier, $icons);
        self::assertSame(SvgIconProvider::class, $icons[$identifier]['provider'] ?? '');
        self::assertSame($source, $icons[$identifier]['source'] ?? '');

        // The select trees and the page module use the inline markup, which TYPO3
        // only produces for SVG files its sanitizer accepts.
        $icon = $this->getContainer()->get(IconFactory::class)->getIcon($identifier, IconSize::SMALL);
        self::assertStringContainsString('<svg', $icon->getMarkup('inline'));
    }

    #[Test]
    public function theExtensionIconStaysTheExtensionImage(): void
    {
        $icons = $this->getContainer()->get('icons')->getArrayCopy();

        self::assertSame(
            'EXT:faq/Resources/Public/Icons/Extension.png',
            $icons['extension-faq']['source'] ?? ''
        );
    }

    #[Test]
    #[DataProvider('recordIconProvider')]
    public function theRecordIconRendersTheSvg(string $table, string $fileName): void
    {
        $iconFactory = $this->getContainer()->get(IconFactory::class);
        $markup = $iconFactory->getIconForRecord($table, ['uid' => 1, 'pid' => 0, 'hidden' => 0, 'deleted' => 0])->render();

        self::assertStringContainsString($fileName, $markup);
    }

    #[Test]
    public function thePluginsUseTheCategoryIcon(): void
    {
        $items = $GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'] ?? [];
        $faqItems = array_filter(
            $items,
            static fn (array $item): bool => str_starts_with((string)($item['value'] ?? ''), 'faq_')
        );

        self::assertNotEmpty($faqItems, 'The FAQ plugins are registered as content elements');
        foreach ($faqItems as $item) {
            self::assertSame('faq-plugin', $item['icon'] ?? '');
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function iconFileProvider(): array
    {
        return [
            'question' => ['faq-question.svg'],
            'answer' => ['faq-answer.svg'],
            'category' => ['faq-question-category.svg'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function recordIconProvider(): array
    {
        return [
            'question' => ['tx_faq_domain_model_question', 'faq-question.svg'],
            'category' => ['tx_faq_domain_model_questioncategory', 'faq-question-category.svg'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function registeredIconProvider(): array
    {
        return [
            'question' => ['faq-question', 'EXT:faq/Resources/Public/Icons/faq-question.svg'],
            'answer' => ['faq-answer', 'EXT:faq/Resources/Public/Icons/faq-answer.svg'],
            'category' => ['faq-question-category', 'EXT:faq/Resources/Public/Icons/faq-question-category.svg'],
            'plugin' => ['faq-plugin', 'EXT:faq/Resources/Public/Icons/faq-question-category.svg'],
        ];
    }
}
