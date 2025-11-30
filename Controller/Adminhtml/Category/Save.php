<?php
declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Helper\Js;
use Magento\Catalog\Model\Category as CategoryModel;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Messages;
use Magento\Framework\View\LayoutFactory;
use Orangecat\Faqs\Controller\Adminhtml\Category;
use Orangecat\Faqs\Model\CategoryFactory;
use Psr\Log\LoggerInterface;

/**
 * Admin controller for saving Faqs categories
 *
 * Handles both AJAX and standard form submission for saving category data
 */
class Save extends Category
{
    /**
     * Result raw factory
     *
     * @var RawFactory
     */
    private $resultRawFactory;

    /**
     * Result JSON factory
     *
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * Layout factory
     *
     * @var LayoutFactory
     */
    private $layoutFactory;

    /**
     * JavaScript helper
     *
     * @var Js
     */
    private $jsHelper;

    /**
     * Logger instance
     *
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Initialize Save controller
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     * @param RawFactory $resultRawFactory
     * @param JsonFactory $resultJsonFactory
     * @param LayoutFactory $layoutFactory
     * @param Js $jsHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        RawFactory $resultRawFactory,
        JsonFactory $resultJsonFactory,
        LayoutFactory $layoutFactory,
        Js $jsHelper,
        LoggerInterface $logger
    ) {
        $this->resultRawFactory = $resultRawFactory;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->layoutFactory = $layoutFactory;
        $this->jsHelper = $jsHelper;
        $this->logger = $logger;

        parent::__construct($context, $coreRegistry, $categoryFactory);
    }

    /**
     * Execute save action
     *
     * Handles both AJAX requests for session messages and standard form submissions
     *
     * @return Json|Redirect
     */
    public function execute()
    {
        if ($this->getRequest()->getPost('return_session_messages_only')) {
            return $this->handleAjaxSave();
        }

        return $this->handleStandardSave();
    }

    /**
     * Handle AJAX save request
     *
     * @return Json
     */
    private function handleAjaxSave(): Json
    {
        $category = $this->initCategory();
        $categoryPostData = $this->getRequest()->getPostValue();
        // Set default values for new categories
        $categoryPostData['enabled'] = 1;

        $category->addData($categoryPostData);

        $parentId = (int)$this->getRequest()->getParam('parent') ?: CategoryModel::TREE_ROOT_ID;
        $parentCategory = $this->categoryFactory->create()->load($parentId);
        $category->setPath($parentCategory->getPath());
        $category->setParentId($parentId);

        try {
            $category->save();
            $this->messageManager->addSuccessMessage(__('You saved the category.'));
        } catch (AlreadyExistsException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->logger->critical($e);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->logger->critical($e);
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong while saving the category.'));
            $this->logger->critical($e);
        }

        $hasError = (bool)$this->messageManager->getMessages()->getCountByType(
            MessageInterface::TYPE_ERROR
        );

        $category->load($category->getId());
        $category->addData([
            'entity_id' => $category->getId(),
            'is_active' => $category->getEnabled(),
            'parent' => $category->getParentId()
        ]);

        /** @var Messages $block */
        $block = $this->layoutFactory->create()->getMessagesBlock();
        $block->setMessages($this->messageManager->getMessages(true));

        /** @var Json $resultJson */
        $resultJson = $this->resultJsonFactory->create();

        return $resultJson->setData([
            'messages' => $block->getGroupedHtml(),
            'error' => $hasError,
            'category' => $category->toArray(),
        ]);
    }

    /**
     * Handle standard form save request
     *
     * @return Redirect
     */
    private function handleStandardSave(): Redirect
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPost('category');
        $storeId = (int) $this->getRequest()->getParam('store', 0);

        if (!$data) {
            $resultRedirect->setPath('faqs/*/edit', ['_current' => true]);
            return $resultRedirect;
        }

        $category = $this->initCategory(false, true);
        if (!$category) {
            $resultRedirect->setPath('faqs/*/', ['_current' => true]);
            return $resultRedirect;
        }

        // Set store_id for proper data handling
        $category->setStoreId($storeId);

        // Filter data based on store scope
        if ($storeId > 0) {
            // In store-specific scope, only allow translatable fields
            $allowedFields = \Orangecat\Faqs\Model\Category::TRANSLATABLE_FIELDS;
            $data = array_intersect_key($data, array_flip($allowedFields));
        }

        $category->addData($data);

        // Only process FAQ relations in All Store Views scope
        if ($storeId === 0) {
            $faqs = $this->getRequest()->getPost('selected_products');
            if ($faqs) {
                $faqsData = json_decode($faqs, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($faqsData)) {
                    $category->setFaqsData($faqsData);
                }
            }
        }

        if (!$category->getId()) {
            $this->setParentCategory($category);
        }

        $this->_eventManager->dispatch(
            'faqs_category_prepare_save',
            ['category' => $category, 'request' => $this->getRequest()]
        );

        try {
            $category->save();
            $this->messageManager->addSuccessMessage(__('You saved the FAQ Category.'));
            $this->_getSession()->setData('faqs_category_data', false);
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->_getSession()->setData('faqs_category_data', $data);
        }

        $resultRedirect->setPath(
            'faqs/*/edit',
            [
                '_current' => true,
                'id' => $category->getId(),
                'store' => $storeId
            ]
        );
        return $resultRedirect;
    }

    /**
     * Set parent category for new categories
     *
     * @param \Orangecat\Faqs\Model\Category $category
     * @return void
     */
    private function setParentCategory($category): void
    {
        $parentId = (int)$this->getRequest()->getParam('parent') ?: CategoryModel::TREE_ROOT_ID;
        $parentCategory = $this->categoryFactory->create()->load($parentId);
        $category->setPath($parentCategory->getPath());
        $category->setParentId($parentId);
    }
}
