<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Category\Edit\Tab;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Column;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Helper\Data;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\FaqFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq\Collection;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory;

/**
 * FAQ tab for category edit form
 */
class Faq extends Extended implements TabInterface
{
    /**
     * @var CollectionFactory
     */
    private $faqCollectionFactory;

    /**
     * @var Registry
     */
    private $coreRegistry;

    /**
     * @var FaqFactory
     */
    private $faqFactory;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param Data $backendHelper
     * @param FaqFactory $faqFactory
     * @param CollectionFactory $faqCollectionFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        Data $backendHelper,
        FaqFactory $faqFactory,
        CollectionFactory $faqCollectionFactory,
        array $data = []
    ) {
        $this->faqCollectionFactory = $faqCollectionFactory;
        $this->coreRegistry = $coreRegistry;
        $this->faqFactory = $faqFactory;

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
        $this->setId('faq_grid');
        $this->setDefaultSort('position');
        $this->setDefaultDir('ASC');
        $this->setUseAjax(true);

        if ($this->getCategory()->getId()) {
            $this->setDefaultFilter(['in_faqs' => 1]);
        }
    }

    /**
     * Get current category
     *
     * @return \Orangecat\Faqs\Model\Category
     */
    public function getCategory()
    {
        return $this->coreRegistry->registry('category');
    }

    /**
     * Retrieve selected FAQs
     *
     * @return array
     */
    public function getSelectedFaqs(): array
    {
        $selected = $this->getCategory()->getFaqsPosition();
        if (!is_array($selected)) {
            return [];
        }

        foreach ($selected as $key => $value) {
            $selected[$key] = ['position' => $value];
        }

        return $selected;
    }

    /**
     * Get row URL
     *
     * @param \Orangecat\Faqs\Model\Faq|Object $item
     * @return string
     */
    public function getRowUrl($item): string
    {
        return '#';
    }

    /**
     * Get grid URL
     *
     * @return string
     */
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/faqsGrid', ['id' => $this->getCategory()->getId()]);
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
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    /**
     * Get tab label
     *
     * @return string
     */
    public function getTabLabel(): string
    {
        return __('FAQs');
    }

    /**
     * Check if tab can be shown
     *
     * @return bool
     */
    public function canShowTab(): bool
    {
        return true;
    }

    /**
     * Get tab URL
     *
     * @return string
     */
    public function getTabUrl(): string
    {
        return $this->getUrl('faqs/category/faqs', ['_current' => true]);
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
     * Prepare collection
     *
     * @return $this
     */
    protected function _prepareCollection()
    {
        /** @var Collection $collection */
        $collection = $this->faqCollectionFactory->create();
        $categoryId = (int)$this->getRequest()->getParam('id', 0);

        $collection->getSelect()->joinLeft(
            ['related' => $collection->getTable('faqs_faq_category')],
            sprintf(
                'related.faq_id=main_table.faq_id AND related.category_id=%d',
                $categoryId
            ),
            ['position']
        );

        $collection->addFilterToMap('faq_id', 'main_table.faq_id');
        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * Prepare columns
     *
     * @return $this
     * @throws Exception
     */
    protected function _prepareColumns()
    {
        $this->addColumn('in_faqs', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'name' => 'in_faq',
            'values' => $this->_getSelectedFaqs(),
            'align' => 'center',
            'index' => 'faq_id'
        ]);

        $this->addColumn('faq_id', [
            'header' => __('ID'),
            'sortable' => true,
            'index' => 'faq_id',
            'type' => 'number',
            'header_css_class' => 'col-id',
            'column_css_class' => 'col-id'
        ]);

        $this->addColumn('question', [
            'header' => __('Question'),
            'index' => 'question',
            'header_css_class' => 'col-name',
            'column_css_class' => 'col-name'
        ]);

        $this->addColumn('position', [
            'header' => __('Position'),
            'name' => 'position',
            'width' => 60,
            'type' => 'number',
            'default' => 0,
            'validate_class' => 'validate-number',
            'index' => 'position',
            'editable' => true,
        ]);

        return $this;
    }

    /**
     * Retrieve selected FAQs
     *
     * @return array
     */
    protected function _getSelectedFaqs(): array
    {
        $faqs = $this->getRequest()->getPost('category_faqs', null);
        if (!is_array($faqs)) {
            $faqs = $this->getCategory()->getFaqsPosition();
            return array_keys($faqs);
        }

        return $faqs;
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
        if ($column->getId() === 'in_faqs') {
            $faqIds = $this->_getSelectedFaqs();
            if (empty($faqIds)) {
                $faqIds = [0];
            }

            if ($column->getFilter()->getValue()) {
                $this->getCollection()->addFieldToFilter('main_table.faq_id', ['in' => $faqIds]);
            } elseif (!empty($faqIds) && $faqIds !== [0]) {
                $this->getCollection()->addFieldToFilter('main_table.faq_id', ['nin' => $faqIds]);
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }

        return $this;
    }
}
