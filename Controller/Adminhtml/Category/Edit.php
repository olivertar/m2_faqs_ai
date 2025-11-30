<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Backend\Model\View\Result\Page;
use Magento\Catalog\Model\Category as CategoryModel;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use Orangecat\Faqs\Controller\Adminhtml\Category;
use Orangecat\Faqs\Model\CategoryFactory;

/**
 * Edit category controller
 *
 * Handles the edit action for FAQ categories in the admin panel
 */
class Edit extends Category
{
    /**
     * Page factory
     *
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * Result JSON factory
     *
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * Data object
     *
     * @var DataObject
     */
    private $dataObject;

    /**
     * Edit constructor
     *
     * @param Context $context
     * @param Registry $registry
     * @param CategoryFactory $categoryFactory
     * @param DataObject $dataObject
     * @param PageFactory $resultPageFactory
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CategoryFactory $categoryFactory,
        DataObject $dataObject,
        PageFactory $resultPageFactory,
        JsonFactory $resultJsonFactory
    ) {
        $this->dataObject = $dataObject;
        $this->resultPageFactory = $resultPageFactory;
        $this->resultJsonFactory = $resultJsonFactory;

        parent::__construct($context, $registry, $categoryFactory);
    }

    /**
     * Edit FAQ category page
     *
     * @return ResultInterface
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function execute(): ResultInterface
    {
        $categoryId = (int)$this->getRequest()->getParam('id');
        $category = $this->initCategory();

        if (!$category) {
            $resultRedirect = $this->resultRedirectFactory->create();
            $resultRedirect->setPath('*');

            return $resultRedirect;
        }

        $this->restoreSessionData($category);
        $this->coreRegistry->register('category', $category);

        /** @var Page $resultPage */
        $resultPage = $this->resultPageFactory->create();

        if ($this->getRequest()->getQuery('isAjax')) {
            return $this->processAjaxRequest($resultPage, $category);
        }

        return $this->processPageRequest($resultPage, $categoryId, $category);
    }

    /**
     * Check if we have data in session and restore it
     *
     * @param object $category
     * @return void
     */
    private function restoreSessionData($category): void
    {
        $data = $this->_getSession()->getData('faqs_category_data', true);
        if (isset($data['category'])) {
            $category->addData($data['category']);
        }
    }

    /**
     * Process AJAX request
     *
     * @param Page $resultPage
     * @param object $category
     * @return Json
     */
    private function processAjaxRequest(Page $resultPage, $category): Json
    {
        $breadcrumbsPath = $this->prepareBreadcrumbsPath($category);

        $layout = $resultPage->getLayout();
        $content = $layout->getBlock('faqs.faq.category.edit')->getFormHtml()
            . $layout->getBlock('faqs.category.tree')
                ->getBreadcrumbsJavascript($breadcrumbsPath, 'editingCategoryBreadcrumbs');

        $eventResponse = $this->dataObject->addData([
            'content' => $content,
            'messages' => $layout->getMessagesBlock()->getGroupedHtml(),
            'toolbar' => $layout->getBlock('page.actions.toolbar')->toHtml()
        ]);

        $this->_eventManager->dispatch(
            'faqs_category_prepare_ajax_response',
            ['response' => $eventResponse, 'controller' => $this]
        );

        /** @var Json $resultJson */
        $resultJson = $this->resultJsonFactory->create();
        $resultJson->setHeader('Content-type', 'application/json', true);
        $resultJson->setData($eventResponse->getData());

        return $resultJson;
    }

    /**
     * Process regular page request
     *
     * @param Page $resultPage
     * @param int $categoryId
     * @param object $category
     * @return Page
     */
    private function processPageRequest(Page $resultPage, int $categoryId, $category): Page
    {
        $resultPage->setActiveMenu('Orangecat_Faqs::category');
        $resultPage->getConfig()->getTitle()->prepend(__('Categories'));

        $title = $this->getPageTitle($categoryId, $category);
        $resultPage->getConfig()->getTitle()->prepend($title);
        $resultPage->addBreadcrumb(__('Manage Categories'), __('Manage Categories'));

        return $resultPage;
    }

    /**
     * Prepare breadcrumbs path for category
     *
     * @param object $category
     * @return string
     */
    private function prepareBreadcrumbsPath($category): string
    {
        $breadcrumbsPath = $category->getPath();

        if (empty($breadcrumbsPath)) {
            $breadcrumbsPath = $this->_objectManager->get(Session::class)
                ->getDeletedPath(true);

            if (!empty($breadcrumbsPath)) {
                $breadcrumbsPath = explode('/', $breadcrumbsPath);

                if (count($breadcrumbsPath) <= 1) {
                    $breadcrumbsPath = '';
                } else {
                    array_pop($breadcrumbsPath);
                    $breadcrumbsPath = implode('/', $breadcrumbsPath);
                }
            }
        }

        return $breadcrumbsPath;
    }

    /**
     * Get page title based on category ID and category object
     *
     * @param int $categoryId
     * @param object $category
     * @return \Magento\Framework\Phrase
     */
    private function getPageTitle(int $categoryId, $category): \Magento\Framework\Phrase
    {
        if ($categoryId) {
            return __('%1 (ID: %2)', $category->getName(), $categoryId);
        }

        $parentId = (int)$this->getRequest()->getParam('parent');

        if ($parentId && $parentId !== CategoryModel::TREE_ROOT_ID) {
            return __('New Child Category');
        }

        return __('New Root Category');
    }
}
