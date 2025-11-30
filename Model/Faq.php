<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model;

use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq as FaqResource;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory as FaqCollectionFactory;

class Faq extends AbstractModel
{
    /**
     * Entity code.
     * Can be used as part of method name for entity processing
     */
    public const ENTITY = 'faqs';

    /**
     * Cache tag
     *
     * @var string
     */
    public const CACHE_TAG = 'faqs_faq';

    /**
     * Store-specific translatable attributes
     *
     * @var array
     */
    public const TRANSLATABLE_FIELDS = ['question', 'answer'];

    /**
     * @var string
     */
    protected $_cacheTag = self::CACHE_TAG;

    /**
     * @var string
     */
    protected $_eventPrefix = 'faqs_faq';

    /**
     * Current store ID
     *
     * @var int|null
     */
    protected $storeId = null;

    /**
     * @var ResourceModel\Category\Collection
     */
    protected $categoryCollection;

    /**
     * @var ProductCollection
     */
    protected $productCollection;

    /**
     * @var CategoryCollectionFactory
     */
    protected $categoryCollectionFactory;

    /**
     * @var FaqCollectionFactory
     */
    protected $faqCollectionFactory;

    /**
     * @var ProductCollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param FaqCollectionFactory $faqCollectionFactory
     * @param ProductCollectionFactory $productCollectionFactory
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CategoryCollectionFactory $categoryCollectionFactory,
        FaqCollectionFactory $faqCollectionFactory,
        ProductCollectionFactory $productCollectionFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->faqCollectionFactory = $faqCollectionFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Set store ID for loading store-specific data
     *
     * @param int $storeId
     * @return $this
     */
    public function setStoreId(int $storeId): self
    {
        $this->storeId = $storeId;
        return $this;
    }

    /**
     * Get current store ID
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return $this->storeId ?? 0;
    }

    /**
     * Get FAQ question
     *
     * @return string
     */
    public function getQuestion(): string
    {
        return (string)$this->getData('question');
    }

    /**
     * Get identities
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * Get entity default values
     *
     * @return array
     */
    public function getDefaultValues(): array
    {
        return [
            'in_feed' => '1',
            'pdp' => '1',
            'enabled' => '1'
        ];
    }

    /**
     * Get selected categories collection
     *
     * @return ResourceModel\Category\Collection
     */
    public function getSelectedCategoriesCollection(): ResourceModel\Category\Collection
    {
        if ($this->categoryCollection === null) {
            $collection = $this->categoryCollectionFactory->create();
            $collection->join(
                $this->getResource()->getTable('faqs_faq_category'),
                $this->_buildCategoryJoinCondition(),
                ['position']
            );
            $this->categoryCollection = $collection;
        }

        return $this->categoryCollection;
    }

    /**
     * Get category IDs
     *
     * @return array
     * @throws LocalizedException
     */
    public function getCategoryIds(): array
    {
        if (!$this->hasData('category_ids')) {
            $ids = $this->_getResource()->getCategoryIds($this);
            $this->setData('category_ids', $ids);
        }

        return (array)$this->_getData('category_ids');
    }

    /**
     * Get selected products collection
     *
     * @return ProductCollection
     */
    public function getSelectedProductsCollection(): ProductCollection
    {
        if ($this->productCollection === null) {
            $collection = $this->productCollectionFactory->create();
            $collection->getSelect()->join(
                $this->getResource()->getTable('faqs_faq_product'),
                $this->_buildProductJoinCondition(),
                ['position']
            );
            $this->productCollection = $collection;
        }

        return $this->productCollection;
    }

    /**
     * Get products position
     *
     * @return array
     */
    public function getProductsPosition(): array
    {
        if (!$this->getId()) {
            return [];
        }

        $array = $this->getData('products_position');
        if ($array === null) {
            $array = $this->getResource()->getProductsPosition($this);
            $this->setData('products_position', $array);
        }

        return (array)$array;
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(FaqResource::class);
    }

    /**
     * Build category join condition
     *
     * @return string
     */
    protected function _buildCategoryJoinCondition(): string
    {
        $tableAlias = $this->getResource()->getTable('faqs_faq_category');
        return sprintf(
            'main_table.category_id=%s.category_id AND %s.faq_id="%s"',
            $tableAlias,
            $tableAlias,
            $this->getId()
        );
    }

    /**
     * Build product join condition
     *
     * @return string
     */
    protected function _buildProductJoinCondition(): string
    {
        $tableAlias = $this->getResource()->getTable('faqs_faq_product');
        return sprintf(
            'e.entity_id=%s.entity_id AND %s.faq_id=%d',
            $tableAlias,
            $tableAlias,
            $this->getId()
        );
    }
}
