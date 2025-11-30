<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Exception;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Orangecat\Faqs\Controller\Adminhtml\Category;

/**
 * Delete FAQ Category controller
 */
class Delete extends Category
{
    /**
     * Execute delete action
     *
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $id = (int) $this->getRequest()->getParam('id');

        if (!$id) {
            $this->messageManager->addErrorMessage(__('FAQ Category to delete was not found.'));
            $resultRedirect->setPath('faqs/*/');
            return $resultRedirect;
        }

        // Prevent deletion of root category
        if ($id === 1) {
            $this->messageManager->addErrorMessage(__('Root category cannot be deleted.'));
            $resultRedirect->setPath('faqs/*/');
            return $resultRedirect;
        }

        try {
            $category = $this->categoryFactory->create();
            $parentCategoryCollection = $category->getCollection()
                ->addFieldToFilter('category_id', ['eq' => $id])
                ->addFieldToFilter('parent_id', ['eq' => 1]);

            if ($parentCategoryCollection->getSize() > 0) {
                // Delete category with children
                $this->deleteCategoryWithChildren($id);
            } else {
                // Delete single category
                $category->load($id)->delete();
            }

            $this->messageManager->addSuccessMessage(__('The FAQ Category has been deleted.'));
            $resultRedirect->setPath('faqs/*/');
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $resultRedirect->setPath('faqs/*/edit', ['id' => $id]);
        }

        return $resultRedirect;
    }

    /**
     * Delete category and all its children
     *
     * @param int $categoryId
     * @return void
     * @throws Exception
     */
    private function deleteCategoryWithChildren(int $categoryId): void
    {
        $category = $this->categoryFactory->create();
        $pathCategory = $category->load($categoryId)->getPath();

        $childCategories = $category->getCollection()
            ->addFieldToFilter('path', ['like' => $pathCategory . '%']);

        foreach ($childCategories as $childCategory) {
            $childCategory->delete();
        }
    }
}
