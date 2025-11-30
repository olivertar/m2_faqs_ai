<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\ResourceModel\Faq\Grid;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * FAQ Grid Collection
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
        $mainTable = 'faqs_faq',
        $resourceModel = \Orangecat\Faqs\Model\ResourceModel\Faq::class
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

        // Map faq_id to main_table to avoid ambiguity when filtering
        $this->addFilterToMap('faq_id', 'main_table.faq_id');

        // Get admin store context (or default to 0)
        $storeId = 0;
        try {
            $storeId = (int)$this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            // Use default store if unable to determine
        }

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
                    $storeId
                ),
                []
            );

            // Use COALESCE: specific store first, then fallback to default
            $this->getSelect()->columns([
                'question' => new \Zend_Db_Expr('COALESCE(faq_store.question, faq_store_default.question)'),
                'answer' => new \Zend_Db_Expr('COALESCE(faq_store.answer, faq_store_default.answer)')
            ]);
        } else {
            // If admin context or store_id = 0, use default store data
            $this->getSelect()->columns([
                'question' => new \Zend_Db_Expr('faq_store_default.question'),
                'answer' => new \Zend_Db_Expr('faq_store_default.answer')
            ]);
        }

        return $this;
    }
}
