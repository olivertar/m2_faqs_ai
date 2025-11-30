<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Category;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;
use Magento\Framework\App\ProductMetadataInterface;
use Orangecat\Faqs\Model\Category;

/**
 * Edit form container for Faqs category
 */
class Edit extends Container
{
    /**
     * @var Registry
     */
    private $coreRegistry;

    /**
     * @var ProductMetadataInterface
     */
    private $productMetadata;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param ProductMetadataInterface $productMetadata
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        ProductMetadataInterface $productMetadata,
        array $data = []
    ) {
        $this->coreRegistry = $coreRegistry;
        $this->productMetadata = $productMetadata;
        parent::__construct($context, $data);
    }

    /**
     * Get Magento version suffix for compatibility
     *
     * @return string
     */
    public function getMagentoVersion(): string
    {
        $version = $this->productMetadata->getVersion();
        return version_compare($version, '2.4.0', '>=') ? '' : '4';
    }

    /**
     * Initialize form container
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'Orangecat_Faqs';
        $this->_controller = 'adminhtml_category';

        parent::_construct();

        /** @var Category $category */
        $category = $this->coreRegistry->registry('category');
        $storeId = (int) $this->getRequest()->getParam('store', 0);

        $this->buttonList->remove('delete');
        $this->buttonList->remove('back');
        $this->buttonList->remove('reset');
        $this->buttonList->remove('save');

        // Add "Use Default Values" button for store-specific views
        if ($storeId > 0 && $category && $category->getId()) {
            $this->buttonList->add(
                'use_default',
                [
                    'label' => __('Use Default Values'),
                    'class' => 'use-default',
                    'onclick' => sprintf(
                        'deleteConfirm("%s", "%s")',
                        __('Are you sure you want to delete the store-specific translation and use the default values?'),
                        $this->getUrl(
                            '*/*/usedefault',
                            [
                                'id' => $category->getId(),
                                'store' => $storeId
                            ]
                        )
                    )
                ],
                -1
            );

            // Add "Translate with AI" button
            $this->buttonList->add(
                'translate_ai',
                [
                    'label' => __('Translate with AI'),
                    'class' => 'translate-ai',
                    'id' => 'category-translate-ai-button'
                ],
                -1
            );
        }
    }
}
