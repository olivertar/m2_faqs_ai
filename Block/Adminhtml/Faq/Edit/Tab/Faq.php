<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Faq\Edit\Tab;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Cms\Model\Wysiwyg\Config;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Orangecat\Faqs\Block\Adminhtml\Faq\Edit\Tab\Renderer\Category;
use Orangecat\Faqs\Model\Faq as FaqModel;

/**
 * FAQ admin form tab
 */
class Faq extends Generic implements TabInterface
{
    /**
     * @var Config
     */
    private $wysiwygConfig;

    /**
     * @var Yesno
     */
    private $booleanOptions;

    /**
     *  Constructor
     *
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param Config $wysiwygConfig
     * @param Yesno $booleanOptions
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Config $wysiwygConfig,
        Yesno $booleanOptions,
        array $data = []
    ) {
        $this->wysiwygConfig = $wysiwygConfig;
        $this->booleanOptions = $booleanOptions;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * Get tab title
     *
     * @return \Magento\Framework\Phrase
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * Get tab label
     *
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('FAQ');
    }

    /**
     * @inheritdoc
     */
    public function canShowTab(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    public function isHidden(): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     * @throws Exception
     */
    protected function _prepareForm()
    {
        /** @var FaqModel $faq */
        $faq = $this->_coreRegistry->registry('faqs_faq');
        $storeId = (int)$this->getRequest()->getParam('store', 0);

        /** @var Form $form */
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('faq_');
        $form->setFieldNameSuffix('faq');

        $fieldset = $form->addFieldset(
            'base_fieldset',
            [
                'legend' => __('FAQ Information'),
                'class' => 'fieldset-wide'
            ]
        );

        // Non-translatable fields: only show in "All Store Views" (store_id = 0)
        if ($storeId === 0) {
            $fieldset->addField(
                'enabled',
                'select',
                [
                    'name' => 'enabled',
                    'label' => __('Enable'),
                    'title' => __('Enable'),
                    'values' => $this->booleanOptions->toOptionArray()
                ]
            );

            $fieldset->addField(
                'pdp',
                'select',
                [
                    'name' => 'pdp',
                    'label' => __('Show in Page Product'),
                    'title' => __('Show in Page Product'),
                    'values' => $this->booleanOptions->toOptionArray()
                ]
            );

            $fieldset->addField(
                'in_feed',
                'select',
                [
                    'name' => 'in_feed',
                    'label' => __('Show in FEED'),
                    'title' => __('Show in FEED'),
                    'values' => $this->booleanOptions->toOptionArray()
                ]
            );

            $fieldset->addField(
                'categories_ids',
                Category::class,
                [
                    'name' => 'categories_ids',
                    'label' => __('Categories'),
                    'title' => __('Categories')
                ]
            );

            if ($faq !== null && !$faq->getCategoriesIds()) {
                $faq->setCategoriesIds($faq->getCategoryIds());
            }
        } else {
            // In specific store views, add a note explaining where to edit global settings
            $fieldset->addField(
                'store_view_note',
                'note',
                [
                    'text' => __(
                        'You are editing store-specific content. To change global settings (Enable, Categories, etc.), '
                        . 'please switch to "All Store Views".'
                    )
                ]
            );
        }

        $fieldset->addField(
            'question',
            'text',
            [
                'name' => 'question',
                'label' => __('Question'),
                'title' => __('Question'),
                'required' => true
            ]
        );

        $fieldset->addField(
            'answer',
            'editor',
            [
                'name' => 'answer',
                'label' => __('Answer'),
                'title' => __('Answer'),
                'required' => true,
                'config' => $this->wysiwygConfig->getConfig([
                    'add_variables' => false,
                    'add_widgets' => true,
                    'add_directives' => true
                ])
            ]
        );

        $this->_eventManager->dispatch(
            'after_adminhtml_faqs_faq_info_tab',
            ['fieldset' => $fieldset]
        );

        if ($faq !== null) {
            $form->addValues($faq->getData());
        }

        $this->setForm($form);

        $this->_eventManager->dispatch(
            'adminhtml_faqs_edit_form_prepare_form',
            ['block' => $this]
        );

        return parent::_prepareForm();
    }
}
