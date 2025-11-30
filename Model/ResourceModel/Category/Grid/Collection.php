<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\ResourceModel\Category\Grid;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Category Grid Collection
 *
 * Extends SearchResult to automatically include store-specific data
 */
class Collection extends SearchResult
{
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ManagerInterface $eventManager
     * @param StoreManagerInterface $storeManager
     * @param string $mainTable
     * @param string $resourceModel
     */
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        StoreManagerInterface $storeManager,
        $mainTable = 'faqs_category',
        $resourceModel = \Orangecat\Faqs\Model\ResourceModel\Category::class
    ) {
        $this->storeManager = $storeManager;
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            $mainTable,
            $resourceModel
        );
    }

    /**
     * Init select with store data JOIN
     *
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();

        // Map category_id to main_table to avoid ambiguity when filtering
        $this->addFilterToMap('category_id', 'main_table.category_id');

        // Get admin store context (or default to 0)
        $storeId = 0;
        try {
            $storeId = (int)$this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            // Use default store if unable to determine
        }

        // Join with default store (store_id = 0)
        $this->getSelect()->joinLeft(
            ['category_store_default' => $this->getTable('faqs_category_store')],
            'main_table.category_id = category_store_default.category_id AND category_store_default.store_id = 0',
            []
        );

        if ($storeId > 0) {
            // Join with specific store
            $this->getSelect()->joinLeft(
                ['category_store' => $this->getTable('faqs_category_store')],
                sprintf(
                    'main_table.category_id = category_store.category_id AND category_store.store_id = %d',
                    $storeId
                ),
                []
            );

            // Use COALESCE: specific store first, then fallback to default
            $this->getSelect()->columns([
                'name' => new \Zend_Db_Expr('COALESCE(category_store.name, category_store_default.name)'),
                'url_key' => new \Zend_Db_Expr('COALESCE(category_store.url_key, category_store_default.url_key)'),
                'description' => new \Zend_Db_Expr('COALESCE(category_store.description, category_store_default.description)'),
                'meta_title' => new \Zend_Db_Expr('COALESCE(category_store.meta_title, category_store_default.meta_title)'),
                'meta_description' => new \Zend_Db_Expr('COALESCE(category_store.meta_description, category_store_default.meta_description)'),
                'meta_keywords' => new \Zend_Db_Expr('COALESCE(category_store.meta_keywords, category_store_default.meta_keywords)'),
                'meta_robots' => new \Zend_Db_Expr('COALESCE(category_store.meta_robots, category_store_default.meta_robots)')
            ]);
        } else {
            // If admin context or store_id = 0, use default store data
            $this->getSelect()->columns([
                'name' => new \Zend_Db_Expr('category_store_default.name'),
                'url_key' => new \Zend_Db_Expr('category_store_default.url_key'),
                'description' => new \Zend_Db_Expr('category_store_default.description'),
                'meta_title' => new \Zend_Db_Expr('category_store_default.meta_title'),
                'meta_description' => new \Zend_Db_Expr('category_store_default.meta_description'),
                'meta_keywords' => new \Zend_Db_Expr('category_store_default.meta_keywords'),
                'meta_robots' => new \Zend_Db_Expr('category_store_default.meta_robots')
            ]);
        }

        return $this;
    }
}
