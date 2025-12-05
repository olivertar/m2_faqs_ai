<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\ResourceModel\Faq;

use Magento\Framework\DB\Select;
use Magento\Sales\Model\ResourceModel\Collection\AbstractCollection;
use Orangecat\Faqs\Api\Data\SearchResult\FaqSearchResultInterface;
use Orangecat\Faqs\Model\Faq;

/**
 * FAQ Collection
 *
 * Collection class for FAQ entities with search result interface implementation
 */
class Collection extends AbstractCollection implements FaqSearchResultInterface
{
    /**
     * FAQ ID field name
     */
    private const FAQ_ID_FIELD = 'faq_id';

    /**
     * Default label field for option arrays
     */
    private const DEFAULT_LABEL_FIELD = 'question';

    /**
     * Event prefix for collection events
     */
    private const EVENT_PREFIX = 'faqs_faq_collection';

    /**
     * Event object name for collection events
     */
    private const EVENT_OBJECT = 'faq_collection';

    /**
     * Primary key field name
     *
     * @var string
     */
    protected $_idFieldName = self::FAQ_ID_FIELD;

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = self::EVENT_PREFIX;

    /**
     * Event object name
     *
     * @var string
     */
    protected $_eventObject = self::EVENT_OBJECT;

    /**
     * Current store ID for filtering
     *
     * @var int|null
     */
    protected $storeId = null;

    /**
     * Override store ID for loading translations
     *
     * @var int|null
     */
    private $_overrideStoreId = null;

    /**
     * Get SQL for record count without GROUP BY clause
     *
     * Reset GROUP BY clause to get accurate count for pagination
     *
     * @return Select
     */
    public function getSelectCountSql(): Select
    {
        $countSelect = parent::getSelectCountSql();
        $countSelect->reset(Select::GROUP);

        return $countSelect;
    }

    /**
     * Set store ID for filtering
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
     * @return int|null
     */
    public function getStoreId(): ?int
    {
        return $this->storeId;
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
     * Join store-specific data to collection
     *
     * @param int $storeId
     * @return $this
     */
    public function addStoreData(int $storeId): self
    {
        // Set the store ID for _afterLoad to use
        $this->_overrideStoreId = $storeId;
        
        // Join with default store (store_id = 0)
        $this->getSelect()->joinLeft(
            ['faq_store_default' => $this->getTable('faqs_faq_store')],
            'main_table.faq_id = faq_store_default.faq_id AND faq_store_default.store_id = 0',
            []
        );
        
        if ($storeId > 0) {
            // Join with specific store
            $this->getSelect()->joinLeft(
                ['faq_store' => $this->getTable('faqs_faq_store')],
                sprintf(
                    'main_table.faq_id = faq_store.faq_id AND faq_store.store_id = %d',
                    (int)$storeId
                ),
                []
            );
            
            // Use COALESCE: specific store first, then fallback to default (store_id = 0)
            $this->getSelect()->columns([
                'question' => new \Zend_Db_Expr('COALESCE(faq_store.question, faq_store_default.question)'),
                'answer' => new \Zend_Db_Expr('COALESCE(faq_store.answer, faq_store_default.answer)')
            ]);
        } else {
            // If store_id = 0 or not set, just use default store data
            $this->getSelect()->columns([
                'question' => new \Zend_Db_Expr('faq_store_default.question'),
                'answer' => new \Zend_Db_Expr('faq_store_default.answer')
            ]);
        }
        
        return $this;
    }

    /**
     * Add category filter to collection
     *
     * @param int $categoryId
     * @return $this
     */
    public function addCategoryFilter(int $categoryId): self
    {
        $this->getSelect()->join(
            ['faq_category' => $this->getTable('faqs_faq_category')],
            'main_table.faq_id = faq_category.faq_id',
            ['position'] // Include position column from the join table
        )->where('faq_category.category_id = ?', $categoryId);

        return $this;
    }

    /**
     * Add product filter to collection
     *
     * @param int $productId
     * @return $this
     */
    public function addProductFilter(int $productId): self
    {
        $this->getSelect()->join(
            ['faq_product' => $this->getTable('faqs_faq_product')],
            'main_table.faq_id = faq_product.faq_id',
            ['position'] // Include position column from the join table
        )->where('faq_product.entity_id = ?', $productId);

        return $this;
    }

    /**
     * Initialize collection model and resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Faq::class, \Orangecat\Faqs\Model\ResourceModel\Faq::class);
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

        $storeId = $this->_overrideStoreId ?? 0;

        // Load store-specific data for all FAQs at once
        $faqIds = array_keys($this->_items);
        $connection = $this->getConnection();
        $storeTable = $this->getTable('faqs_faq_store');

        // Load store-specific data
        $select = $connection->select()
            ->from($storeTable)
            ->where('faq_id IN (?)', $faqIds)
            ->where('store_id = ?', $storeId);

        $storeData = $connection->fetchAll($select);

        // If no store-specific data, load from default (store_id = 0)
        if (empty($storeData) || count($storeData) < count($faqIds)) {
            $foundIds = array_column($storeData, 'faq_id');
            $missingIds = array_diff($faqIds, $foundIds);

            if ($missingIds) {
                $selectDefault = $connection->select()
                    ->from($storeTable)
                    ->where('faq_id IN (?)', $missingIds)
                    ->where('store_id = ?', 0);

                $defaultData = $connection->fetchAll($selectDefault);
                $storeData = array_merge($storeData, $defaultData);
            }
        }

        // Apply store data to items
        foreach ($storeData as $data) {
            $faqId = $data['faq_id'];
            if (isset($this->_items[$faqId])) {
                foreach (\Orangecat\Faqs\Model\Faq::TRANSLATABLE_FIELDS as $field) {
                    if (isset($data[$field])) {
                        $this->_items[$faqId]->setData($field, $data[$field]);
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Convert collection to option array format
     *
     * @param string|null $valueField Field to use as option value
     * @param string $labelField Field to use as option label
     * @param array $additional Additional fields to include
     * @return array
     */
    protected function _toOptionArray(
        $valueField = null,
        $labelField = self::DEFAULT_LABEL_FIELD,
        $additional = []
    ): array {
        $valueField = $valueField ?: self::FAQ_ID_FIELD;

        return parent::_toOptionArray($valueField, $labelField, $additional);
    }
}
