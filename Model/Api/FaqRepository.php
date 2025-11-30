<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Api;

use Exception;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Exception\NoSuchEntityException as NoSuchEntityExceptionAlias;
use Orangecat\Faqs\Api\Data\CategoryInterface;
use Orangecat\Faqs\Api\Data\FaqInterface;
use Orangecat\Faqs\Api\FaqRepositoryInterface;
use Orangecat\Faqs\Api\FaqSearchResultInterface;
use Orangecat\Faqs\Api\CategorySearchResultInterface;
use Orangecat\Faqs\Model\FaqFactory;
use Orangecat\Faqs\Model\CategoryFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq\Collection as FaqCollection;

/**
 * FAQ Repository implementation
 */
class FaqRepository implements FaqRepositoryInterface
{
    protected const DEFAULT_PAGE = 1;
    protected const DEFAULT_LIMIT = 10;
    protected const ROOT_CATEGORY_ID = '1';
    protected const DEFAULT_META_ROBOTS = 'INDEX,FOLLOW';

    /**
     * @var FaqFactory
     */
    protected $_faqFactory;

    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var CollectionProcessorInterface
     */
    protected $_collectionProcessor;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @param FaqFactory $faqFactory
     * @param CategoryFactory $categoryFactory
     * @param StoreManagerInterface $storeManager
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param CollectionProcessorInterface $collectionProcessor
     * @param RequestInterface $request
     * @param DateTime $date
     */
    public function __construct(
        FaqFactory $faqFactory,
        CategoryFactory $categoryFactory,
        StoreManagerInterface $storeManager,
        CustomerRepositoryInterface $customerRepositoryInterface,
        CollectionProcessorInterface $collectionProcessor,
        RequestInterface $request,
        DateTime $date
    ) {
        $this->_faqFactory = $faqFactory;
        $this->_categoryFactory = $categoryFactory;
        $this->_storeManager = $storeManager;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_collectionProcessor = $collectionProcessor;
        $this->_request = $request;
        $this->_date = $date;
    }

    /**
     * @inheritdoc
     */
    public function getAllFaq(): array
    {
        $collection = $this->_faqFactory->create()->getCollection();
        return $this->getAllItem($collection);
    }

    /**
     * @param AbstractCollection $collection
     * @return array
     */
    protected function getAllItem(AbstractCollection $collection): array
    {
        $page = (int)$this->_request->getParam('page', self::DEFAULT_PAGE);
        $limit = (int)$this->_request->getParam('limit', self::DEFAULT_LIMIT);
        $collection->getSelect()->limitPage($page, $limit);
        return $collection->getItems();
    }

    /**
     * @inheritdoc
     */
    public function getFaqView(string $faqId): FaqInterface
    {
        $faq = $this->_faqFactory->create();
        
        // Set store ID for loading store-specific data
        try {
            $storeId = (int)$this->_storeManager->getStore()->getId();
            $faq->setStoreId($storeId);
        } catch (NoSuchEntityExceptionAlias $e) {
            // If store not found, use default
        }
        
        return $faq->load($faqId);
    }

    /**
     * @inheritdoc
     */
    public function getProductByFaq(string $faqId): ProductInterface
    {
        $faq = $this->_faqFactory->create()->load($faqId);
        return $faq->getSelectedProductsCollection()->getItems();
    }

    /**
     * @inheritdoc
     */
    public function getFaqList(SearchCriteriaInterface $searchCriteria): FaqSearchResultInterface
    {
        $collection = $this->getFaqCollection();
        return $this->getListEntity($collection, $searchCriteria);
    }

    /**
     * Get FAQ Collection with filters
     *
     * @return FaqCollection
     * @throws NoSuchEntityException
     */
    protected function getFaqCollection(): FaqCollection
    {
        $collection = $this->_faqFactory->create()
            ->getCollection()
            ->addFieldToFilter('enabled', 1);
        
        // Add store-specific data to collection
        try {
            $storeId = (int)$this->_storeManager->getStore()->getId();
            $collection->addStoreData($storeId);
        } catch (NoSuchEntityExceptionAlias $e) {
            // If store not found, use default store data (store_id = 0)
            $collection->addStoreData(0);
        }

        return $collection;
    }

    /**
     * @param AbstractCollection $searchResult
     * @param SearchCriteriaInterface $searchCriteria
     * @return mixed
     */
    protected function getListEntity(AbstractCollection $searchResult, SearchCriteriaInterface $searchCriteria)
    {
        $this->_collectionProcessor->process($searchCriteria, $searchResult);
        $searchResult->setSearchCriteria($searchCriteria);
        return $searchResult;
    }

    /**
     * @param FaqInterface $faq
     * @return FaqInterface
     */
    public function createFaq(FaqInterface $faq): FaqInterface
    {
        $data = $faq->getData();
        if ($this->checkFaqData($data)) {
            $this->prepareData($data);
            $faq->addData($data);
            
            // If no store_id is set, default to 0 (All Store Views)
            if (!$faq->getStoreId()) {
                $faq->setStoreId(0);
            }
            
            $faq->save();
        }
        return $faq;
    }

    /**
     * @param array $data
     * @return bool
     */
    protected function checkFaqData(array $data): bool
    {
        if (!empty($data['categories_ids'])) {
            $collection = $this->_categoryFactory->create()->getCollection();
            foreach (explode(',', $data['categories_ids']) as $id) {
                if ($collection->addFieldToFilter('category_id', $id)->count() < 1) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * @param array $data
     * @return void
     */
    protected function prepareData(array &$data): void
    {
        if (!empty($data['categories_ids'])) {
            $data['categories_ids'] = explode(',', $data['categories_ids'] ?? '');
        }
        $data['enabled'] = $data['enabled'] ?? '0';
        $data['in_feed'] = $data['in_feed'] ?? '0';
        $data['meta_robots'] = $data['meta_robots'] ?? self::DEFAULT_META_ROBOTS;
        $data['created_at'] = $this->_date->date();
    }

    /**
     * @inheritdoc
     */
    public function deleteFaq(string $faqId): string
    {
        $faq = $this->_faqFactory->create()->load($faqId);
        if ($faq->getId()) {
            try {
                $faq->delete();
                return 'true';
            } catch (Exception $e) {
                return 'false';
            }
        }
        return 'false';
    }

    /**
     * @inheritdoc
     */
    public function updateFaq(string $faqId, FaqInterface $faq): FaqInterface
    {
        if (empty($faqId)) {
            throw new InputException(__('Invalid faq id %1', $faqId));
        }

        $existingFaq = $this->getFaqView($faqId);
        if (!$existingFaq->getId()) {
            throw new NoSuchEntityException(
                __('The FAQ with id "%1" doesn\'t exist.', $faqId)
            );
        }

        // Preserve store_id from incoming FAQ or default to current
        if ($faq->getStoreId()) {
            $existingFaq->setStoreId($faq->getStoreId());
        }

        $existingFaq->addData($faq->getData())->save();
        return $existingFaq;
    }

    /**
     * @inheritdoc
     */
    public function getCategoryList(SearchCriteriaInterface $searchCriteria): CategorySearchResultInterface
    {
        $collection = $this->_categoryFactory->create()->getCollection();
        return $this->getListEntity($collection, $searchCriteria);
    }

    /**
     * @inheritdoc
     */
    public function getAllCategory(): array
    {
        $collection = $this->_categoryFactory->create()->getCollection();
        return $this->getAllItem($collection);
    }

    /**
     * @inheritdoc
     */
    public function getFaqsByCategoryId(string $categoryId): array
    {
        $category = $this->_categoryFactory->create()->load($categoryId);
        return $category->getSelectedFaqsCollection()->getItems();
    }

    /**
     * @inheritdoc
     */
    public function getFaqsByCategory(string $categoryKey): array
    {
        $category = $this->_categoryFactory->create()->getCollection()
            ->addFieldToFilter('url_key', $categoryKey)
            ->getFirstItem();
        return $category->getSelectedFaqsCollection()->getItems();
    }

    /**
     * @inheritdoc
     */
    public function getCategoriesByFaqId(string $faqId): array
    {
        $faq = $this->_faqFactory->create()->load($faqId);
        return $faq->getSelectedCategoriesCollection()->getItems();
    }

    /**
     * @inheritdoc
     */
    public function getCategoryView(string $categoryId): CategoryInterface
    {
        return $this->_categoryFactory->create()->load($categoryId);
    }

    /**
     * @param CategoryInterface $category
     * @return CategoryInterface
     */
    public function createCategory(CategoryInterface $category): CategoryInterface
    {
        if (!empty($category->getName())) {
            if (empty($category->getStoreIds())) {
                $category->setStoreIds('0');
            }
            if (empty($category->getEnabled())) {
                $category->setEnabled('1');
            }
            if (empty($category->getCreatedAt())) {
                $category->setCreatedAt($this->_date->date());
            }
            if (empty($category->getMetaRobots())) {
                $category->setMetaRobots(self::DEFAULT_META_ROBOTS);
            }
            if (empty($category->getParentId())) {
                $category->setParentId(self::ROOT_CATEGORY_ID);
            }
            $category->save();
        }
        return $category;
    }

    /**
     * @inheritdoc
     */
    public function deleteCategory(string $categoryId): string
    {
        if ($categoryId === self::ROOT_CATEGORY_ID) {
            throw new NoSuchEntityException(
                __('The ROOT Category cannot be removed.')
            );
        }

        $category = $this->_categoryFactory->create()->load($categoryId);
        if ($category->getId()) {
            try {
                $category->delete();
                return 'true';
            } catch (Exception $e) {
                return 'false';
            }
        }
        return 'false';
    }

    /**
     * @inheritdoc
     */
    public function updateCategory(string $categoryId, CategoryInterface $category): CategoryInterface
    {
        if (empty($categoryId)) {
            throw new InputException(__('Invalid category id %1', $categoryId));
        }

        $existingCategory = $this->getCategoryView($categoryId);
        if (!$existingCategory->getId()) {
            throw new NoSuchEntityException(
                __('The category "%1" doesn\'t exist.', $categoryId)
            );
        }

        $existingCategory->addData($category->getData())->save();
        return $existingCategory;
    }
}
