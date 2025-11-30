<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use Orangecat\Faqs\Controller\Adminhtml\Faq;
use Orangecat\Faqs\Model\FaqFactory;

/**
 * Edit FAQ controller
 *
 * Handles the edit page for FAQ items in the admin panel
 */
class Edit extends Faq
{
    /**
     * Result page factory
     *
     * @var PageFactory
     */
    private PageFactory $resultPageFactory;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $registry
     * @param FaqFactory $faqFactory
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FaqFactory $faqFactory,
        PageFactory $resultPageFactory
    ) {
        $this->resultPageFactory = $resultPageFactory;
        parent::__construct($faqFactory, $registry, $context);
    }

    /**
     * Execute edit FAQ action
     *
     * @return Page|Redirect
     */
    public function execute()
    {
        /** @var \Orangecat\Faqs\Model\Faq $faq */
        $faq = $this->initFaq(true);

        if (!$faq) {
            $resultRedirect = $this->resultRedirectFactory->create();
            $resultRedirect->setPath('*');

            return $resultRedirect;
        }

        $data = $this->_session->getData('faqs_faq_data', true);
        if (!empty($data)) {
            $faq->setData($data);
        }

        $this->coreRegistry->register('faqs_faq_data', $faq);

        /** @var Page $resultPage */
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Orangecat_Faqs::faq');
        $resultPage->getConfig()->getTitle()->set(__('FAQs'));

        $title = $faq->getId() ? $faq->getQuestion() : __('New FAQ');
        $resultPage->getConfig()->getTitle()->prepend($title);

        return $resultPage;
    }
}
