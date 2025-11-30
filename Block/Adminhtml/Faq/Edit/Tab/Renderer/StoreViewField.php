<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Faq\Edit\Tab\Renderer;

use Magento\Backend\Block\Widget\Form\Renderer\Fieldset\Element;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\Faq;
use Orangecat\Faqs\Model\ResourceModel\Faq as FaqResource;

/**
 * Renderer for store-specific fields with "Use Default" checkbox
 */
class StoreViewField extends Element
{
    /**
     * @var string
     */
    protected $_template = 'Orangecat_Faqs::faq/edit/store-view-field.phtml';

    /**
     * @var Registry
     */
    private $registry;

    /**
     * @var FaqResource
     */
    private $faqResource;

    /**
     * Constructor
     *
     * @param \Magento\Backend\Block\Template\Context $context
     * @param Registry $registry
     * @param FaqResource|null $faqResource
     * @param array $data
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        Registry $registry,
        FaqResource $faqResource = null,
        array $data = []
    ) {
        $this->registry = $registry;
        $this->faqResource = $faqResource;
        parent::__construct($context, $data);
    }

    /**
     * Check if "Use Default" checkbox should be displayed
     *
     * @return bool
     */
    public function canDisplayUseDefault(): bool
    {
        /** @var Faq $faq */
        $faq = $this->registry->registry('faqs_faq');
        
        // Only show checkbox if:
        // 1. We're editing an existing FAQ (has ID)
        // 2. We're in a specific store view (not "All Store Views")
        return $faq && $faq->getId() && $this->getStoreId() > 0;
    }

    /**
     * Check if field is using default value
     *
     * @return bool
     */
    public function usedDefault(): bool
    {
        if (!$this->canDisplayUseDefault() || !$this->faqResource) {
            return false;
        }

        /** @var Faq $faq */
        $faq = $this->registry->registry('faqs_faq');
        $fieldName = $this->getElement()->getName();
        
        // Check if store-specific record exists
        $storeData = $this->faqResource->getStoreData((int)$faq->getId(), $this->getStoreId());
        
        // If no store-specific record exists, we're using default
        return !$storeData;
    }

    /**
     * Get default value for field from store_id = 0
     *
     * @return string|null
     */

    /**
     * Get default value for field from store_id = 0
     *
     * @return string|null
     */
    public function getDefaultValue(): ?string
    {
        /** @var Faq $faq */
        $faq = $this->registry->registry('faqs_faq');
        
        if (!$faq || !$faq->getId() || !$this->faqResource) {
            return null;
        }

        $defaultData = $this->faqResource->getStoreData((int)$faq->getId(), 0);
        
        if (!$defaultData) {
            return null;
        }

        $fieldName = $this->getElement()->getName();
        
        // Extract field name without 'faq[' prefix
        if (preg_match('/\[([^\]]+)\]/', $fieldName, $matches)) {
            $fieldName = $matches[1];
        }

        return $defaultData[$fieldName] ?? null;
    }

    /**
     * Get current store ID
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return (int)$this->_request->getParam('store', 0);
    }

    /**
     * Get field code for use_default array
     *
     * @return string
     */
    public function getFieldCode(): string
    {
        $fieldName = $this->getElement()->getName();
        
        // Extract field name: "faq[question]" -> "question"
        if (preg_match('/\[([^\]]+)\]/', $fieldName, $matches)) {
            return $matches[1];
        }

        return $fieldName;
    }

    /**
     * Disable field if using default
     *
     * @return $this
     */
    public function checkFieldDisable()
    {
        if ($this->canDisplayUseDefault() && $this->usedDefault()) {
            $this->getElement()->setDisabled(true);
        }
        return $this;
    }
}
