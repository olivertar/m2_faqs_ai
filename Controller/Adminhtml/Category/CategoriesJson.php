<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\LayoutFactory;
use Magento\Store\Model\App\Emulation;
use Orangecat\Faqs\Block\Adminhtml\Category\Tree;
use Orangecat\Faqs\Controller\Adminhtml\Category;
use Orangecat\Faqs\Model\CategoryFactory;

/**
 * Controller for handling AJAX requests to get category tree JSON data
 */
class CategoriesJson extends Category
{
    /**
     * @var JsonFactory
     */
    private JsonFactory $resultJsonFactory;

    /**
     * @var LayoutFactory
     */
    private LayoutFactory $layoutFactory;

    /**
     * @var Session
     */
    private Session $authSession;

    /**
     * @var Emulation
     */
    private Emulation $emulation;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     * @param JsonFactory $resultJsonFactory
     * @param LayoutFactory $layoutFactory
     * @param Session $authSession
     * @param Emulation $emulation
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        JsonFactory $resultJsonFactory,
        LayoutFactory $layoutFactory,
        Session $authSession,
        Emulation $emulation
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->layoutFactory = $layoutFactory;
        $this->authSession = $authSession;
        $this->emulation = $emulation;
        parent::__construct($context, $coreRegistry, $categoryFactory);
    }

    /**
     * Get tree node (Ajax version)
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $this->authSession->setIsTreeWasExpanded(
            (bool)$this->getRequest()->getParam('expand_all')
        );

        $resultJson = $this->resultJsonFactory->create();
        $categoryId = (int)$this->getRequest()->getPost('id');
        $storeId = (int)$this->getRequest()->getParam('store', 0);

        if ($categoryId) {
            $this->getRequest()->setParam('id', $categoryId);

            $category = $this->initCategory(true);
            if (!$category) {
                /** @var Redirect $resultRedirect */
                $resultRedirect = $this->resultRedirectFactory->create();
                return $resultRedirect->setPath('faqs/*/', ['_current' => true]);
            }

            // Get tree json with store context
            $treeBlock = $this->layoutFactory->create()->createBlock(Tree::class);

            // Set the store ID in the tree block so it can pass it to collections
            $treeBlock->setData('current_store_id', $storeId);

            $treeJson = $treeBlock->getTreeJson($category);

            return $resultJson->setJsonData($treeJson);
        }

        return $resultJson->setJsonData('[]');
    }
}
