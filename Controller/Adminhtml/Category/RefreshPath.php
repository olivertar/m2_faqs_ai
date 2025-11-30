<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Registry;
use Orangecat\Faqs\Controller\Adminhtml\Category;
use Orangecat\Faqs\Model\CategoryFactory;

/**
 * Refresh category path controller
 */
class RefreshPath extends Category
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        JsonFactory $resultJsonFactory
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        parent::__construct($context, $coreRegistry, $categoryFactory);
    }

    /**
     * Build response for refresh input element 'path' in form
     *
     * @return Json
     */
    public function execute()
    {
        $categoryId = (int)$this->getRequest()->getParam('id');

        if (!$categoryId) {
            return $this->createErrorResponse('Invalid category ID');
        }

        $category = $this->categoryFactory->create()->load($categoryId);

        if (!$category->getId()) {
            return $this->createErrorResponse('Category not found');
        }

        $resultJson = $this->resultJsonFactory->create();

        return $resultJson->setData([
            'id' => $categoryId,
            'path' => $category->getPath()
        ]);
    }

    /**
     * Create error response
     *
     * @param string $message
     * @return Json
     */
    private function createErrorResponse(string $message): Json
    {
        $resultJson = $this->resultJsonFactory->create();

        return $resultJson->setData([
            'error' => true,
            'message' => $message
        ]);
    }
}
