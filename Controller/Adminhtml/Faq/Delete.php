<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Exception;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Orangecat\Faqs\Controller\Adminhtml\Faq;

/**
 * Delete FAQ controller
 *
 * Handles the deletion of FAQ entries from the admin panel
 */
class Delete extends Faq
{
    /**
     * Execute delete action
     *
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $id = $this->getRequest()->getParam('id');

        if (!$id) {
            $this->messageManager->addErrorMessage(__('FAQ to delete was not found.'));
            $resultRedirect->setPath('faqs/*/');
            return $resultRedirect;
        }

        try {
            $faq = $this->faqFactory->create();
            $faq->load($id);

            if (!$faq->getId()) {
                $this->messageManager->addErrorMessage(__('FAQ to delete was not found.'));
                $resultRedirect->setPath('faqs/*/');
                return $resultRedirect;
            }

            $faq->delete();
            $this->messageManager->addSuccessMessage(__('The FAQ has been deleted.'));
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $resultRedirect->setPath('faqs/*/edit', ['id' => $id]);
            return $resultRedirect;
        }

        $resultRedirect->setPath('faqs/*/');
        return $resultRedirect;
    }
}
