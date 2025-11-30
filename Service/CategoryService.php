<?php
declare(strict_types=1);

namespace Orangecat\Faqs\Service;

use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Faqs\Model\CategoryFactory;
use Orangecat\Faqs\Model\Config;

/**
 * Service class for category operations
 */
class CategoryService
{
    /**
     * @var CategoryFactory
     */
    private $categoryFactory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param CategoryFactory $categoryFactory
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     */
    public function __construct(
        CategoryFactory $categoryFactory,
        StoreManagerInterface $storeManager,
        Config $config
    ) {
        $this->categoryFactory = $categoryFactory;
        $this->storeManager = $storeManager;
        $this->config = $config;
    }

    /**
     * Check if FAQ functionality is enabled
     *
     * @return bool
     */
    public function isFaqEnabled(): bool
    {
        return $this->config->isFaqPageEnabled();
    }

    /**
     * Get category by URL key
     *
     * @param string $urlKey
     * @return \Orangecat\Faqs\Model\Category|null
     */
    public function getCategoryByUrlKey(string $urlKey)
    {
        if (!$this->isFaqEnabled()) {
            return null;
        }

        try {
            $category = $this->categoryFactory->create();
            $storeId = (int)$this->storeManager->getStore()->getId();
            $category->setStoreId($storeId);
            $category->load($urlKey, 'url_key');

            if ($category->getId() && $category->getEnabled()) {
                return $category;
            }
        } catch (\Exception $e) {
            // Log error if needed
        }

        return null;
    }

    /**
     * Check if category exists and is enabled
     *
     * @param string $urlKey
     * @return bool
     */
    public function isCategoryValid(string $urlKey): bool
    {
        return $this->getCategoryByUrlKey($urlKey) !== null;
    }

    /**
     * Get current store ID
     *
     * @return int
     */
    public function getCurrentStoreId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }

    /**
     * Get category by ID
     *
     * @param int $categoryId
     * @return \Orangecat\Faqs\Model\Category|null
     */
    public function getCategoryById(int $categoryId)
    {
        if (!$this->isFaqEnabled()) {
            return null;
        }

        try {
            $category = $this->categoryFactory->create();
            $category->setStoreId($this->getCurrentStoreId());
            $category->load($categoryId);

            if ($category->getId() && $category->getEnabled()) {
                return $category;
            }
        } catch (\Exception $e) {
            // Log error if needed
        }

        return null;
    }
}
