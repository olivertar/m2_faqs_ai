<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Orangecat\Faqs\Controller\Adminhtml\Faq;
use Orangecat\Faqs\Model\FaqFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq as FaqResource;

/**
 * Controller to delete store-specific translation and use default values
 */
class UseDefault extends Faq
{
    /**
     * @var FaqResource
     */
    private $faqResource;

    /**
     * @param FaqFactory $faqFactory
     * @param Registry $coreRegistry
     * @param Context $context
     * @param FaqResource $faqResource
     */
    public function __construct(
        FaqFactory $faqFactory,
        Registry $coreRegistry,
        Context $context,
        FaqResource $faqResource
    ) {
        $this->faqResource = $faqResource;
        parent::__construct($faqFactory, $coreRegistry, $context);
    }

    /**
     * Delete store-specific translation
     *
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $faqId = (int)$this->getRequest()->getParam('id');
        $storeId = (int)$this->getRequest()->getParam('store', 0);

        if (!$faqId || $storeId === 0) {
            $this->messageManager->addErrorMessage(__('Invalid request.'));
            return $resultRedirect->setPath('faqs/*/');
        }

        try {
            // Delete store-specific record
            $this->faqResource->deleteStoreData($faqId, $storeId);
            
            $this->messageManager->addSuccessMessage(
                __('Store-specific translation has been deleted. Using default values now.')
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(
                __('Something went wrong while deleting the translation: %1', $e->getMessage())
            );
        }

        return $resultRedirect->setPath('*/*/edit', ['id' => $faqId, 'store' => $storeId]);
    }
}
