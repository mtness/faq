<?php

use TYPO3\CMS\Core\Imaging\IconProvider\BitmapIconProvider;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

return [
    'contains-faq' => [
        'provider' => BitmapIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/Extension.png',
    ],
    'apps-pagetree-folder-contains-faq' => [
        'provider' => BitmapIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/Extension.png',
    ],
    'extension-faq' => [
        'provider' => BitmapIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/Extension.png',
    ],
    'faq-question' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/faq-question.svg',
    ],
    'faq-answer' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/faq-answer.svg',
    ],
    'faq-question-category' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/faq-question-category.svg',
    ],
    'faq-plugin' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:faq/Resources/Public/Icons/faq-question-category.svg',
    ],
];
