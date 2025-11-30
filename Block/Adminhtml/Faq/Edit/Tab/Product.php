<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Faq\Edit\Tab;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Column;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Helper\Data;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\Faq;

/**
 * FAQ Product Tab Block
 */
class Product extends Extended implements TabInterface
{
    /**
     * @var CollectionFactory
     */
    private CollectionFactory $productCollectionFactory;

    /**
     * @var Registry
     */
    private Registry $coreRegistry;

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * Product constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param Data $backendHelper
     * @param RequestInterface $request
     * @param CollectionFactory $productCollectionFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        Data $backendHelper,
        RequestInterface $request,
        CollectionFactory $productCollectionFactory,
        array $data = []
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->coreRegistry = $coreRegistry;
        $this->request = $request;

        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * Set grid params
     *
     * @return void
     */
    public function _construct(): void
    {
        parent::_construct();

        $this->setId('product_grid');
        $this->setDefaultSort('position');
        $this->setDefaultDir('ASC');
        $this->setSaveParametersInSession(false);
        $this->setUseAjax(true);

        $faq = $this->getFaq();
        if ($faq && $faq->getId()) {
            $this->setDefaultFilter(['in_products' => 1]);
        }
    }

    /**
     * Get current FAQ model
     *
     * @return Faq|null
     */
    public function getFaq(): ?Faq
    {
        return $this->coreRegistry->registry('faqs_faq');
    }

    /**
     * Retrieve selected products with positions
     *
     * @return array
     */
    public function getSelectedProducts(): array
    {
        $faq = $this->getFaq();
        if (!$faq) {
            return [];
        }

        $selected = $faq->getProductsPosition();
        if (!is_array($selected)) {
            return [];
        }

        $result = [];
        foreach ($selected as $key => $value) {
            $result[$key] = ['position' => $value];
        }

        return $result;
    }

    /**
     * Get row URL (disabled for this grid)
     *
     * @param mixed $item
     * @return string
     */
    public function getRowUrl($item): string
    {
        return '#';
    }

    /**
     * Get grid URL for AJAX requests
     *
     * @return string
     */
    public function getGridUrl(): string
    {
        $faq = $this->getFaq();
        $faqId = $faq ? $faq->getId() : '';

        return $this->getUrl('*/*/productsGrid', ['faq_id' => $faqId]);
    }

    /**
     * Check if tab is hidden
     *
     * @return bool
     */
    public function isHidden(): bool
    {
        return false;
    }

    /**
     * Get tab title
     *
     * @return string
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * Get tab label
     *
     * @return string
     */
    public function getTabLabel()
    {
        return __('Products');
    }

    /**
     * Check if tab can be shown
     * Only show in "All Store Views" (store_id = 0)
     *
     * @return bool
     */
    public function canShowTab(): bool
    {
        $storeId = (int)$this->getRequest()->getParam('store', 0);
        return $storeId === 0;
    }

    /**
     * Get tab URL
     *
     * @return string
     */
    public function getTabUrl(): string
    {
        return $this->getUrl('faqs/faq/products', ['_current' => true]);
    }

    /**
     * Get tab CSS class
     *
     * @return string
     */
    public function getTabClass(): string
    {
        return 'ajax only';
    }

    /**
     * Prepare collection for grid
     *
     * @return $this
     */
    protected function _prepareCollection()
    {
        /** @var Collection $collection */
        $collection = $this->productCollectionFactory->create();
        $collection->clear();

        $collection->getSelect()->joinLeft(
            ['oc_p' => $collection->getTable('faqs_faq_product')],
            'e.entity_id = oc_p.entity_id',
            ['position']
        )->group('e.entity_id');

        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * Prepare grid columns
     *
     * @return $this
     * @throws Exception
     */
    protected function _prepareColumns()
    {
        $this->addColumn('in_products', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'name' => 'in_product',
            'values' => $this->_getSelectedProducts(),
            'align' => 'center',
            'index' => 'entity_id'
        ]);

        $this->addColumn('entity_id', [
            'header' => __('ID'),
            'sortable' => true,
            'index' => 'entity_id',
            'type' => 'number',
            'header_css_class' => 'col-id',
            'column_css_class' => 'col-id'
        ]);

        $this->addColumn('title', [
            'header' => __('SKU'),
            'index' => 'sku',
            'header_css_class' => 'col-name',
            'column_css_class' => 'col-name'
        ]);

        $this->addPositionColumn();

        return $this;
    }

    /**
     * Add position column based on FAQ context
     *
     * @return void
     */
    private function addPositionColumn(): void
    {
        $columnConfig = [
            'header' => __('Position'),
            'name' => 'position',
            'width' => 60,
            'type' => 'number',
            'validate_class' => 'validate-number',
            'index' => 'position',
            'editable' => true,
            'edit_only' => true,
        ];

        $faq = $this->getFaq();
        $hasFaqId = $this->request->getParam('faq_id') || ($faq && $faq->getId());

        if (!$hasFaqId) {
            $columnConfig['filter'] = false;
        }

        $this->addColumn('position', $columnConfig);
    }

    /**
     * Retrieve selected products for checkbox column
     *
     * @return array|null
     */
    protected function _getSelectedProducts(): ?array
    {
        $products = $this->getRequest()->getPost('faq_products', null);

        if (!is_array($products)) {
            $faq = $this->getFaq();
            if ($faq) {
                $products = $faq->getProductsPosition();
                return array_keys($products);
            }
        }

        return $products;
    }

    /**
     * Add column filter to collection
     *
     * @param Column $column
     * @return $this
     * @throws LocalizedException
     */
    protected function _addColumnFilterToCollection($column)
    {
        if ($column->getId() === 'in_products') {
            $productIds = $this->_getSelectedProducts();

            if (empty($productIds)) {
                $productIds = [0]; // Use array instead of scalar value
            }

            if ($column->getFilter()->getValue()) {
                $this->getCollection()->addFieldToFilter('entity_id', ['in' => $productIds]);
            } elseif (!empty($productIds) && $productIds !== [0]) {
                $this->getCollection()->addFieldToFilter('entity_id', ['nin' => $productIds]);
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }

        return $this;
    }
}
