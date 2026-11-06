<?php

declare(strict_types = 1);

namespace HDNET\Faq\Tests\Functional\Domain\Repository;

use HDNET\Faq\Domain\Model\Question;
use HDNET\Faq\Domain\Repository\QuestionRepository;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class QuestionRepositoryTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['lochmueller/faq'];

    private QuestionRepository $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/QuestionsAndCategories.csv');
        $this->subject = $this->get(QuestionRepository::class);
    }

    #[Test]
    public function findAllQuestionsReturnsQuestionsOfAllPages(): void
    {
        self::assertSame(
            ['Categorised', 'Entered in plugin 7', 'Only in a deleted category', 'Second category question', 'Uncategorised on page one', 'Uncategorised on page two'],
            $this->titles($this->subject->findAllQuestions())
        );
    }

    #[Test]
    public function findAllQuestionsCanBeLimitedToOnePage(): void
    {
        self::assertSame(
            ['Categorised', 'Entered in plugin 7', 'Only in a deleted category', 'Second category question', 'Uncategorised on page one'],
            $this->titles($this->subject->findAllQuestions(1))
        );
    }

    #[Test]
    public function findWithoutCategoryIgnoresDeletedCategories(): void
    {
        self::assertSame(
            ['Entered in plugin 7', 'Only in a deleted category', 'Uncategorised on page one', 'Uncategorised on page two'],
            $this->titles($this->subject->findWithoutCategory())
        );
    }

    #[Test]
    public function findWithoutCategoryCanBeLimitedToOnePage(): void
    {
        self::assertSame(
            ['Uncategorised on page two'],
            $this->titles($this->subject->findWithoutCategory(2))
        );
    }

    #[Test]
    public function findByCategoriesReturnsTheQuestionsOfTheCategory(): void
    {
        self::assertSame(['Categorised'], $this->titles($this->subject->findByCategories([1])));
        self::assertSame([], $this->titles($this->subject->findByCategories([1], 2)));
    }

    #[Test]
    public function findByCategoriesAcceptsSeveralCategories(): void
    {
        self::assertSame(['Categorised', 'Second category question'], $this->titles($this->subject->findByCategories([1, 3])));
    }

    #[Test]
    public function findByCategoriesWithoutCategoriesMatchesNothing(): void
    {
        self::assertSame([], $this->titles($this->subject->findByCategories([])));
    }

    #[Test]
    public function findByContentElementReturnsOnlyTheQuestionsEnteredInThePlugin(): void
    {
        self::assertSame(['Entered in plugin 7'], $this->titles($this->subject->findByContentElement(7)));
        self::assertSame([], $this->titles($this->subject->findByContentElement(8)));
    }

    /**
     * @return string[]
     */
    private function titles(iterable $questions): array
    {
        $titles = array_map(static fn (Question $question): string => $question->getTitle(), iterator_to_array($questions, false));
        sort($titles);

        return $titles;
    }
}
