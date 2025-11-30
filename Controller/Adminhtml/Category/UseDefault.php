<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;

/**
 * Controller to delete store-specific category translation
 */
class UseDefault extends Action
{
    public const ADMIN_RESOURCE = 'Orangecat_Faqs::category';

    /**
     * Delete store-specific translation and redirect back to edit page
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $categoryId = (int) $this->getRequest()->getParam('id');
        $storeId = (int) $this->getRequest()->getParam('store');

        if (!$categoryId || !$storeId) {
            $this->messageManager->addErrorMessage(__('Invalid parameters.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            $connection = $this->_objectManager->get(\Magento\Framework\App\ResourceConnection::class)
                ->getConnection();
            $tableName = $connection->getTableName('faqs_category_store');

            $connection->delete(
                $tableName,
                [
                    'category_id = ?' => $categoryId,
                    'store_id = ?' => $storeId
                ]
            );

            $this->messageManager->addSuccessMessage(
                __('Store-specific values deleted. Now using default values.')
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(
                __('An error occurred while deleting store-specific values.')
            );
        }

        return $resultRedirect->setPath(
            '*/*/edit',
            ['id' => $categoryId, 'store' => $storeId, '_current' => true]
        );
    }
}
