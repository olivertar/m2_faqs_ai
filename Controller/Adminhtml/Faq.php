<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\Faq as FaqModel;
use Orangecat\Faqs\Model\FaqFactory;

/**
 * Abstract FAQ controller for admin area
 */
abstract class Faq extends Action
{
    /**
     * Authorization level of a basic admin session
     */
    public const ADMIN_RESOURCE = 'Orangecat_Faqs::faq';

    /**
     * @var FaqFactory
     */
    protected $faqFactory;

    /**
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * Constructor
     *
     * @param FaqFactory $faqFactory
     * @param Registry $coreRegistry
     * @param Context $context
     */
    public function __construct(
        FaqFactory $faqFactory,
        Registry $coreRegistry,
        Context $context
    ) {
        $this->faqFactory = $faqFactory;
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context);
    }

    /**
     * Initialize FAQ model
     *
     * @param bool $register
     * @param bool $isSave
     * @return bool|FaqModel
     */
    protected function initFaq(bool $register = false, bool $isSave = false)
    {
        $faqId = (int)$this->getRequest()->getParam('id');
        $storeId = (int)$this->getRequest()->getParam('store', 0);

        /** @var FaqModel $faq */
        $faq = $this->faqFactory->create();
        
        // Set store ID BEFORE loading to get correct store-specific data
        $faq->setStoreId($storeId);

        if ($faqId && !$isSave) {
            $faq->load($faqId);
            if (!$faq->getId()) {
                $this->messageManager->addErrorMessage(__('This FAQ no longer exists.'));
                return false;
            }
        }

        if ($register) {
            $this->coreRegistry->register('faqs_faq', $faq);
        }

        return $faq;
    }
}
