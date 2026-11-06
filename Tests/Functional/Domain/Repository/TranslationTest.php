<?php

declare(strict_types = 1);

namespace HDNET\Faq\Tests\Functional\Domain\Repository;

use HDNET\Faq\Domain\Model\Question;
use HDNET\Faq\Domain\Model\QuestionCategory;
use HDNET\Faq\Domain\Repository\QuestionCategoryRepository;
use HDNET\Faq\Domain\Repository\QuestionRepository;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class TranslationTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['lochmueller/faq'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/QuestionsAndCategories.csv');
        // The repositories read the language when they are created, so it has to be set before.
        $this->get(Context::class)->setAspect('language', new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_MIXED));
    }

    #[Test]
    public function aTranslatedQuestionIsFoundThroughTheCategoryOfTheDefaultLanguage(): void
    {
        $questions = $this->get(QuestionRepository::class)->findByCategories([1])->toArray();

        self::assertCount(1, $questions);
        self::assertInstanceOf(Question::class, $questions[0]);
        self::assertSame('Categorised EN', $questions[0]->getTitle());
    }

    #[Test]
    public function aQuestionWithoutTranslationIsStillListedInMixedMode(): void
    {
        $questions = $this->get(QuestionRepository::class)->findByCategories([3])->toArray();

        self::assertSame(['Second category question'], array_map(static fn (Question $question): string => $question->getTitle(), $questions));
    }

    #[Test]
    public function inStrictModeOnlyTranslatedQuestionsAreListed(): void
    {
        $this->get(Context::class)->setAspect('language', new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_OFF));

        $questions = $this->get(QuestionRepository::class)->findAllQuestions()->toArray();

        self::assertSame(['Categorised EN'], array_map(static fn (Question $question): string => $question->getTitle(), $questions));
    }

    #[Test]
    public function theTitleOfACategoryIsTranslated(): void
    {
        $titles = array_map(
            static fn (QuestionCategory $category): string => $category->getTitle(),
            $this->get(QuestionCategoryRepository::class)->findByParent(0)->toArray()
        );
        sort($titles);

        self::assertSame(['First category EN', 'Second category'], $titles);
    }
}
