<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Category\Edit\Tab;

use Magento\Backend\Block\Store\Switcher\Form\Renderer\Fieldset\Element;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Cms\Model\Wysiwyg\Config as WysiwygConfig;
use Magento\Config\Model\Config\Source\Enabledisable;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Store\Model\System\Store;
use Orangecat\Faqs\Model\Category as CategoryModel;

/**
 * Category admin form tab block
 */
class Category extends Generic implements TabInterface
{
    /**
     * @var Enabledisable
     */
    private $enableDisable;

    /**
     * @var Store
     */
    private $systemStore;

    /**
     * @var WysiwygConfig
     */
    private $_wysiwygConfig;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param Enabledisable $enableDisable
     * @param Store $systemStore
     * @param WysiwygConfig $wysiwygConfig
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Enabledisable $enableDisable,
        Store $systemStore,
        WysiwygConfig $wysiwygConfig,
        array $data = []
    ) {
        $this->enableDisable = $enableDisable;
        $this->systemStore = $systemStore;
        $this->_wysiwygConfig = $wysiwygConfig;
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
        return __('Category');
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
     * Check if tab is hidden
     *
     * @return bool
     */
    public function isHidden(): bool
    {
        return false;
    }

    /**
     * Prepare form for tab
     *
     * @return Generic
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    protected function _prepareForm()
    {
        /** @var CategoryModel $category */
        $category = $this->_coreRegistry->registry('category');
        $storeId = (int) $this->getRequest()->getParam('store', 0);
        $category->setStoreId($storeId);

        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('category_');
        $form->setFieldNameSuffix('category');

        $fieldset = $form->addFieldset(
            'base_fieldset',
            [
                'legend' => __('Category Information'),
                'class' => 'fieldset-wide'
            ]
        );

        $this->addIdFields($fieldset, $category);
        $this->addGlobalFields($fieldset, $storeId);
        $this->addCategoryFields($fieldset, $storeId);
        $this->addMetaFields($fieldset, $storeId);

        $form->addValues($category->getData());
        $this->setForm($form);

        $this->_eventManager->dispatch('adminhtml_faq_edit_form_prepare_form', ['block' => $this]);

        return parent::_prepareForm();
    }

    /**
     * Add ID and path fields to fieldset
     *
     * @param \Magento\Framework\Data\Form\Element\Fieldset $fieldset
     * @param CategoryModel $category
     * @return void
     */
    private function addIdFields($fieldset, CategoryModel $category): void
    {
        if ($category->getId()) {
            $fieldset->addField(
                'category_id',
                'hidden',
                [
                    'name' => 'id',
                    'value' => $category->getId()
                ]
            );
            $fieldset->addField(
                'path',
                'hidden',
                [
                    'name' => 'path',
                    'value' => $category->getPath()
                ]
            );
        } else {
            $fieldset->addField(
                'path',
                'hidden',
                [
                    'name' => 'path',
                    'value' => $this->getRequest()->getParam('parent') ?: 1
                ]
            );
        }
    }

    /**
     * Add category specific fields to fieldset
     *
     * @param \Magento\Framework\Data\Form\Element\Fieldset $fieldset
     * @param int $storeId
     * @return void
     */
    private function addCategoryFields($fieldset, int $storeId): void
    {
        // Name and URL Key: always visible (translatable fields)
        $fieldset->addField(
            'name',
            'text',
            [
                'name' => 'name',
                'label' => __('Name'),
                'title' => __('Name'),
                'required' => true,
            ]
        );

        $fieldset->addField(
            'url_key',
            'text',
            [
                'name' => 'url_key',
                'label' => __('URL Key'),
                'title' => __('URL Key')
            ]
        );

        $fieldset->addField(
            'description',
            'editor',
            [
                'name' => 'description',
                'label' => __('Description'),
                'title' => __('Description'),
                'config' => $this->_wysiwygConfig->getConfig()
            ]
        );
    }

    /**
     * Add meta fields to fieldset
     *
     * @param \Magento\Framework\Data\Form\Element\Fieldset $fieldset
     * @param int $storeId
     * @return void
     */
    private function addMetaFields($fieldset, int $storeId): void
    {
        $fieldset->addField(
            'meta_title',
            'text',
            [
                'name' => 'meta_title',
                'label' => __('Meta Title'),
                'title' => __('Meta Title')
            ]
        );

        $fieldset->addField(
            'meta_description',
            'textarea',
            [
                'name' => 'meta_description',
                'label' => __('Meta Description'),
                'title' => __('Meta Description')
            ]
        );

        $fieldset->addField(
            'meta_keywords',
            'textarea',
            [
                'name' => 'meta_keywords',
                'label' => __('Meta Keywords'),
                'title' => __('Meta Keywords')
            ]
        );

        $fieldset->addField(
            'meta_robots',
            'text',
            [
                'name' => 'meta_robots',
                'label' => __('Meta Robots'),
                'title' => __('Meta Robots')
            ]
        );
    }

    /**
     * Add global fields to fieldset (only for All Store Views)
     *
     * @param \Magento\Framework\Data\Form\Element\Fieldset $fieldset
     * @param int $storeId
     * @return void
     */
    private function addGlobalFields($fieldset, int $storeId): void
    {
        if ($storeId === 0) {
            $fieldset->addField(
                'enabled',
                'select',
                [
                    'name' => 'enabled',
                    'label' => __('Status'),
                    'title' => __('Status'),
                    'values' => $this->enableDisable->toOptionArray(),
                ]
            );
        } else {
            $note = __(
                'Global fields such as Status and tree structure can only be edited in "All Store Views" scope.'
            );
            $fieldset->addField(
                'global_fields_note',
                'note',
                [
                    'text' => '<div class="message message-notice">' . $note . '</div>'
                ]
            );
        }
    }
}
