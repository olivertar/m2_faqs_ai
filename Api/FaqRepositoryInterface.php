<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Api;

use Exception;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Orangecat\Faqs\Api\Data\CategoryInterface;
use Orangecat\Faqs\Api\Data\FaqInterface;

/**
 * Interface for managing FAQs and Categories.
 *
 */
interface FaqRepositoryInterface
{
    /**
     * Retrieve all FAQs.
     *
     * @return array
     */
    public function getAllFaq(): array;

    /**
     * Retrieve a single FAQ by ID.
     *
     * @param string $faqId
     * @return FaqInterface
     * @throws Exception
     */
    public function getFaqView(string $faqId): FaqInterface;

    /**
     * Get product associated with a FAQ.
     *
     * @param string $faqId
     * @return ProductInterface
     */
    public function getProductByFaq(string $faqId): ProductInterface;

    /**
     * Retrieve list of FAQs based on search criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return FaqSearchResultInterface
     * @throws NoSuchEntityException
     */
    public function getFaqList(SearchCriteriaInterface $searchCriteria): FaqSearchResultInterface;

    /**
     * Create a new FAQ.
     *
     * @param FaqInterface $faq
     * @return FaqInterface
     * @throws Exception
     */
    public function createFaq(FaqInterface $faq): FaqInterface;

    /**
     * Delete a FAQ by ID.
     *
     * @param string $faqId
     * @return string
     */
    public function deleteFaq(string $faqId): string;

    /**
     * Update a FAQ.
     *
     * @param string $faqId
     * @param FaqInterface $faq
     * @return FaqInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function updateFaq(string $faqId, FaqInterface $faq): FaqInterface;

    /**
     * Retrieve all categories.
     *
     * @return CategoryInterface
     */
    public function getAllCategory(): array;

    /**
     * Get category list based on search criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return CategorySearchResultInterface
     */
    public function getCategoryList(SearchCriteriaInterface $searchCriteria): CategorySearchResultInterface;

    /**
     * Get category by ID.
     *
     * @param string $categoryId
     * @return CategoryInterface
     */
    public function getCategoryView(string $categoryId): CategoryInterface;

    /**
     * Get FAQs associated with a category ID.
     *
     * @param string $categoryId
     * @return FaqInterface
     */
    public function getFaqsByCategoryId(string $categoryId): array;

    /**
     * Get FAQs by category key.
     *
     * @param string $categoryKey
     * @return FaqInterface
     */
    public function getFaqsByCategory(string $categoryKey): array;

    /**
     * Get categories associated with a FAQ ID.
     *
     * @param string $faqId
     * @return CategoryInterface
     */
    public function getCategoriesByFaqId(string $faqId): array;

    /**
     * Create a new category.
     *
     * @param CategoryInterface $category
     * @return CategoryInterface
     * @throws Exception
     */
    public function createCategory(CategoryInterface $category): CategoryInterface;

    /**
     * Delete category by ID.
     *
     * @param string $categoryId
     * @return string
     */
    public function deleteCategory(string $categoryId): string;

    /**
     * Update an existing category.
     *
     * @param string $categoryId
     * @param CategoryInterface $category
     * @return CategoryInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function updateCategory(string $categoryId, CategoryInterface $category): CategoryInterface;
}
