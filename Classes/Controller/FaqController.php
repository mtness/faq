<?php

declare(strict_types = 1);

namespace HDNET\Faq\Controller;

use HDNET\Faq\Domain\Model\QuestionCategory;
use HDNET\Faq\Domain\Repository\QuestionCategoryRepository;
use HDNET\Faq\Domain\Repository\QuestionRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheDataCollector;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

class FaqController extends ActionController
{
    public function __construct(
        protected readonly QuestionRepository $questionRepository,
        protected readonly QuestionCategoryRepository $questionCategoryRepository,
    ) {
    }

    public function indexAction(?QuestionCategory $category = null): ResponseInterface
    {
        $source = (string)($this->settings['faq']['source'] ?? 'categories');
        $pid = $this->getPageScope();

        switch ($source) {
            case 'all':
                $questions = $this->questionRepository->findAllQuestions($pid);
                $categories = [];
                break;
            case 'own':
                $questions = $this->questionRepository->findByContentElement((int)($this->getContentElementData()['uid'] ?? 0));
                $categories = [];
                break;
            case 'uncategorized':
                $questions = $this->questionRepository->findWithoutCategory($pid);
                $categories = [];
                break;
            default:
                $selectedCategories = GeneralUtility::intExplode(',', (string)($this->settings['faq']['categories'] ?? ''), true);
                if ([] !== $selectedCategories && !$category instanceof QuestionCategory) {
                    $questions = $this->questionRepository->findByCategories($selectedCategories, $pid);
                    $categories = [];
                    break;
                }

                $categoryUid = $category instanceof QuestionCategory
                    ? (int)$category->getUid()
                    : (int)($this->settings['initialCategory'] ?? 0);

                $questions = $this->questionRepository->findByCategories(
                    $this->questionCategoryRepository->findByParent($categoryUid),
                    $pid
                );
                $categories = $this->questionCategoryRepository->findByParent(0);
        }

        $itemsPerPage = max(1, (int)($this->settings['faq']['itemsPerPage'] ?? 10));
        $paginator = new QueryResultPaginator($questions, $this->getCurrentPage(), $itemsPerPage);
        $pagination = new SimplePagination($paginator);

        $this->view->assignMultiple([
            'questions' => $questions,
            'paginator' => $paginator,
            'pagination' => $pagination,
            'pages' => range(1, $pagination->getLastPageNumber()),
            'categories' => $categories,
            'faqGroup' => $this->getFaqGroupName(),
        ]);

        return $this->htmlResponse();
    }

    public function allAction(): ResponseInterface
    {
        $questionsPerCategory = [];

        foreach ($this->questionCategoryRepository->findAllParentCategories() as $parentCategory) {
            $questionsPerCategory[] = $this->getQuestionRec($parentCategory);
        }

        $this->view->assignMultiple([
            'questionsPerCategory' => $questionsPerCategory,
            'uncategorizedQuestions' => $this->questionRepository->findWithoutCategory(),
            'categories' => $this->questionCategoryRepository->findByParent(0),
            'faqGroup' => $this->getFaqGroupName(),
        ]);

        return $this->htmlResponse();
    }

    public function singleCategoryAction(): ResponseInterface
    {
        $errors = [];
        $category = null;
        $questions = [];
        $categoryUid = $this->settings['initialCategory'] ?? null;

        if (empty($categoryUid) || !is_numeric($categoryUid)) {
            $errors[] = 'plugin.FaqSingleCategory.errors.noCategorySelected';
        } else {
            $category = $this->questionCategoryRepository->findByUid((int)$categoryUid);
            if ($category instanceof QuestionCategory) {
                $questions = $this->questionRepository->findByCategory($category);
            }
        }

        $this->view->assignMultiple([
            'category' => $category,
            'questions' => $questions,
            'errors' => $errors,
            'faqGroup' => $this->getFaqGroupName(),
        ]);

        return $this->htmlResponse();
    }

    /**
     * Records that are added, changed or removed later must flush the cached page, even
     * where the list was empty before and no single record is tagged yet.
     */
    protected function initializeAction(): void
    {
        $cacheDataCollector = $this->request->getAttribute('frontend.cache.collector');
        if ($cacheDataCollector instanceof CacheDataCollector) {
            $cacheDataCollector->addCacheTags(
                new CacheTag('tx_faq_domain_model_question'),
                new CacheTag('tx_faq_domain_model_questioncategory'),
            );
        }
    }

    private function getQuestionRec(QuestionCategory $category): array
    {
        $childCategories = $this->questionCategoryRepository->findByParent((int)$category->getUid())->toArray();
        $element = [
            'category' => $category,
            'questions' => $this->questionRepository->findByCategory($category)->toArray(),
        ];
        if ([] !== $childCategories) {
            $childElements = [];
            foreach ($childCategories as $childCategory) {
                $childElements[] = $this->getQuestionRec($childCategory);
            }
            $element['childElements'] = $childElements;
        }

        return $element;
    }

    /**
     * The page of the plugin if the questions are limited to it, otherwise null (all pages).
     */
    private function getPageScope(): ?int
    {
        if (empty($this->settings['faq']['onlyThisPage'])) {
            return null;
        }

        return (int)($this->getContentElementData()['pid'] ?? 0);
    }

    private function getContentElementData(): array
    {
        $contentObject = $this->request->getAttribute('currentContentObject');

        return $contentObject instanceof ContentObjectRenderer ? $contentObject->data : [];
    }

    private function getCurrentPage(): int
    {
        $currentPage = $this->request->hasArgument('currentPage')
            ? (int)$this->request->getArgument('currentPage')
            : 1;

        return max(1, $currentPage);
    }

    private function getFaqGroupName(): string
    {
        return 'faq-' . (int)($this->getContentElementData()['uid'] ?? 0);
    }
}
