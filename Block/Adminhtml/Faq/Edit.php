<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Faq;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;
use Magento\Ui\Component\Control\Container as ControlContainer;
use Orangecat\Faqs\Model\Faq;

/**
 * FAQ edit form container block
 */
class Edit extends Container
{
    /**
     * Registry key for FAQ entity
     */
    private const REGISTRY_KEY = 'faqs_faq';

    /**
     * Core registry
     *
     * @var Registry
     */
    private $coreRegistry;

    /**
     * Constructor
     *
     * @param Registry $coreRegistry
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        Registry $coreRegistry,
        Context $context,
        array $data = []
    ) {
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context, $data);
    }

    /**
     * Retrieve text for header element depending on loaded FAQ
     *
     * @return \Magento\Framework\Phrase
     */
    public function getHeaderText()
    {
        $faq = $this->getCurrentFaq();

        if ($faq && $faq->getId()) {
            return __("Edit FAQ '%1'", $this->escapeHtml($faq->getQuestion()));
        }

        return __('New FAQ');
    }

    /**
     * Get form action URL
     *
     * @return string
     */
    public function getFormActionUrl()
    {
        $faq = $this->getCurrentFaq();
        $storeId = (int)$this->_request->getParam('store', 0);

        if ($faq && $faq->getId()) {
            return $this->getUrl('*/*/save', ['id' => $faq->getId(), 'store' => $storeId]);
        }

        return $this->getUrl('*/*/save', ['store' => $storeId]);
    }

    /**
     * Initialize FAQ edit block
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_blockGroup = 'Orangecat_Faqs';
        $this->_controller = 'adminhtml_faq';

        parent::_construct();

        $this->configureSaveButtons();
    }

    /**
     * Get current FAQ from registry
     *
     * @return Faq|null
     */
    private function getCurrentFaq(): ?Faq
    {
        return $this->coreRegistry->registry(self::REGISTRY_KEY);
    }

    /**
     * Configure save buttons
     *
     * @return void
     */
    private function configureSaveButtons(): void
    {
        $this->buttonList->remove('save');

        $this->buttonList->add(
            'save',
            [
                'label' => __('Save'),
                'class' => 'save primary',
                'data_attribute' => [
                    'mage-init' => [
                        'button' => [
                            'event' => 'save',
                            'target' => '#edit_form'
                        ]
                    ]
                ],
                'class_name' => ControlContainer::SPLIT_BUTTON,
                'options' => [
                    [
                        'id' => 'save-and-continue',
                        'label' => __('Save & Continue Edit'),
                        'data_attribute' => [
                            'mage-init' => [
                                'button' => [
                                    'event' => 'saveAndContinueEdit',
                                    'target' => '#edit_form'
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            -100
        );
        
        // Add "Use Default" button only for specific store views
        $faq = $this->getCurrentFaq();
        $storeId = (int)$this->_request->getParam('store', 0);
        
        if ($faq && $faq->getId() && $storeId > 0) {
            // Translate with AI button
            $this->buttonList->add(
                'translate_ai',
                [
                    'label' => __('Translate with AI'),
                    'class' => 'translate-ai',
                    'onclick' => 'faqTranslateAi.translate()',
                    'data_attribute' => [
                        'mage-init' => '{}'
                    ]
                ],
                -40
            );
            
            // Use Default button
            $this->buttonList->add(
                'use_default',
                [
                    'label' => __('Use Default Values'),
                    'class' => 'use-default',
                    'onclick' => sprintf(
                        "deleteConfirm('%s', '%s')",
                        __('Are you sure you want to delete the store-specific version and use default values?'),
                        $this->getUrl('*/*/useDefault', ['id' => $faq->getId(), 'store' => $storeId])
                    )
                ],
                -50
            );
        }
    }
}
