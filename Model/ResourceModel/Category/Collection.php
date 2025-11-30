<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\ResourceModel\Category;

use Magento\Eav\Model\Entity\Attribute;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Select;
use Magento\Sales\Model\ResourceModel\Collection\AbstractCollection;
use Orangecat\Faqs\Api\Data\SearchResult\CategorySearchResultInterface;
use Orangecat\Faqs\Model\Category;
use Orangecat\Faqs\Model\ResourceModel\Category as CategoryResourceModel;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Category Collection
 */
class Collection extends AbstractCollection implements CategorySearchResultInterface
{
    private const CATEGORY_ID_FIELD = 'category_id';
    private const DEFAULT_LABEL_FIELD = 'name';
    private const EVENT_PREFIX = 'faqs_category_collection';
    private const EVENT_OBJECT = 'category_collection';

    /**
     * Primary key field name
     *
     * @var string
     */
    protected $_idFieldName = self::CATEGORY_ID_FIELD;

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = self::EVENT_PREFIX;

    /**
     * Event object
     *
     * @var string
     */
    protected $_eventObject = self::EVENT_OBJECT;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * Override store ID for loading translations
     *
     * @var int|null
     */
    private $_overrideStoreId = null;

    /**
     * Add attribute filter to collection
     *
     * @param Attribute|string $field
     * @param null $condition
     * @return AbstractDb|AbstractCollection
     */
    public function addAttributeToFilter($field, $condition = null)
    {
        return $this->addFieldToFilter($field, $condition);
    }

    /**
     * Add field filter to collection
     *
     * @param string $field
     * @param null $condition
     * @return AbstractCollection
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'entity_id') {
            $field = self::CATEGORY_ID_FIELD;
        }

        return parent::addFieldToFilter($field, $condition);
    }

    /**
     * Set product store id
     *
     * @return $this
     */
    public function setProductStoreId()
    {
        return $this;
    }

    /**
     * Set load product count
     *
     * @return $this
     */
    public function setLoadProductCount()
    {
        return $this;
    }

    /**
     * Set store id
     *
     * @return $this
     */
    public function setStoreId()
    {
        return $this;
    }

    /**
     * Add attribute to select
     *
     * @param string $attribute
     * @param bool $joinType
     * @return $this
     */
    public function addAttributeToSelect($attribute, $joinType = false)
    {
        return $this;
    }

    /**
     * Get SQL for get record count
     *
     * @return Select
     */
    public function getSelectCountSql()
    {
        $countSelect = parent::getSelectCountSql();
        $countSelect->reset(Select::GROUP);

        return $countSelect;
    }

    /**
     * Add category id filter
     *
     * @param array|mixed $categoryIds
     * @return $this
     */
    public function addIdFilter($categoryIds)
    {
        $condition = '';

        if (is_array($categoryIds)) {
            if (!empty($categoryIds)) {
                $condition = ['in' => $categoryIds];
            }
        } elseif (is_numeric($categoryIds)) {
            $condition = $categoryIds;
        } elseif (is_string($categoryIds)) {
            $ids = explode(',', $categoryIds);
            if (empty($ids)) {
                $condition = $categoryIds;
            } else {
                $condition = ['in' => $ids];
            }
        }

        if ($condition) {
            $this->addFieldToFilter(self::CATEGORY_ID_FIELD, $condition);
        }

        return $this;
    }

    /**
     * Initialize collection model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Category::class, CategoryResourceModel::class);
    }

    /**
     * Set store ID to use for loading translations
     *
     * @param int $storeId
     * @return $this
     */
    public function setTranslationStoreId($storeId)
    {
        $this->_overrideStoreId = $storeId;
        return $this;
    }

    /**
     * Convert collection items to option array
     *
     * @param string|null $valueField
     * @param string $labelField
     * @param array $additional
     * @return array
     */
    protected function _toOptionArray($valueField = null, $labelField = self::DEFAULT_LABEL_FIELD, $additional = [])
    {
        $valueField = self::CATEGORY_ID_FIELD;

        return parent::_toOptionArray($valueField, $labelField, $additional);
    }

    /**
     * After load processing - load store-specific translations
     *
     * @return $this
     */
    protected function _afterLoad()
    {
        parent::_afterLoad();

        if (!$this->_items) {
            return $this;
        }

        // Get current store ID for translations
        $storeId = $this->_overrideStoreId;
        if ($storeId === null) {
            try {
                if (!$this->_storeManager) {
                    $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
                    $this->_storeManager = $objectManager->get(StoreManagerInterface::class);
                }
                $storeId = (int)$this->_storeManager->getStore()->getId();
            } catch (\Exception $e) {
                $storeId = 0;
            }
        }

        // Load store-specific data for all categories at once
        $categoryIds = array_keys($this->_items);
        $connection = $this->getConnection();
        $storeTable = $this->getTable('faqs_category_store');

        // First, load default store data for all categories
        $selectDefault = $connection->select()
            ->from($storeTable)
            ->where('category_id IN (?)', $categoryIds)
            ->where('store_id = ?', 0);

        $defaultData = $connection->fetchAll($selectDefault);
        
        // Create indexed array by category_id
        $storeDataIndexed = [];
        foreach ($defaultData as $data) {
            $storeDataIndexed[$data['category_id']] = $data;
        }

        // If not default store, load and override with store-specific data
        if ($storeId > 0) {
            $select = $connection->select()
                ->from($storeTable)
                ->where('category_id IN (?)', $categoryIds)
                ->where('store_id = ?', $storeId);

            $storeSpecificData = $connection->fetchAll($select);
            
            // Override default with store-specific where available
            foreach ($storeSpecificData as $data) {
                $storeDataIndexed[$data['category_id']] = $data;
            }
        }

        // Apply store data to items
        foreach ($storeDataIndexed as $categoryId => $data) {
            if (isset($this->_items[$categoryId])) {
                foreach (\Orangecat\Faqs\Model\Category::TRANSLATABLE_FIELDS as $field) {
                    if (isset($data[$field])) {
                        $this->_items[$categoryId]->setData($field, $data[$field]);
                    }
                }
            }
        }

        return $this;
    }
}
