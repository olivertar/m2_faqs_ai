<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Category\Edit;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\Category;

/**
 * Admin category edit tabs block
 */
class Tabs extends \Magento\Backend\Block\Widget\Tabs
{
    /**
     * @var Registry
     */
    private $coreRegistry;

    /**
     * @var string
     */
    protected $_template = 'Magento_Backend::widget/tabshoriz.phtml';

    /**
     * @param Context $context
     * @param Registry $coreRegistry
     * @param EncoderInterface $jsonEncoder
     * @param Session $authSession
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        EncoderInterface $jsonEncoder,
        Session $authSession,
        array $data = []
    ) {
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context, $jsonEncoder, $authSession, $data);
    }

    /**
     * Retrieve Faqs Category object
     *
     * @return Category|null
     */
    public function getCategory(): ?Category
    {
        return $this->coreRegistry->registry('category');
    }

    /**
     * Initialize Tabs
     *
     * @return void
     */
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('category_info_tabs');
        $this->setDestElementId('category_tab_content');
        $this->setTitle(__('Category Data'));
    }

    /**
     * Prepare layout
     *
     * @return $this
     * @throws Exception
     */
    protected function _prepareLayout()
    {
        $this->addTab(
            'category',
            [
                'label' => __('Category information'),
                'content' => $this->getLayout()
                    ->createBlock(
                        Tab\Category::class,
                        'faqs_category_edit_tab_category'
                    )
                    ->toHtml()
            ]
        );

        // Only show FAQ tab in "All Store Views" scope
        $storeId = (int) $this->getRequest()->getParam('store', 0);
        if ($storeId === 0) {
            $this->addTab(
                'faq',
                [
                    'label' => __('FAQs'),
                    'content' => $this->getLayout()
                        ->createBlock(
                            Tab\Faq::class,
                            'faqs_category_edit_tab_faq'
                        )
                        ->toHtml()
                ]
            );
        }

        $this->_eventManager->dispatch('adminhtml_faqs_category_tabs', ['tabs' => $this]);

        return parent::_prepareLayout();
    }
}
