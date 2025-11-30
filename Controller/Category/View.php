<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Category;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use Orangecat\Faqs\Model\Config;
use Orangecat\Faqs\Service\CategoryService;

/**
 * FAQ Category View Controller
 */
class View implements HttpGetActionInterface
{
    /**
     * @var PageFactory
     */
    private PageFactory $resultPageFactory;

    /**
     * @var ForwardFactory
     */
    private ForwardFactory $forwardFactory;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var CategoryService
     */
    private CategoryService $categoryService;

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * @param PageFactory $resultPageFactory
     * @param ForwardFactory $forwardFactory
     * @param Config $config
     * @param CategoryService $categoryService
     * @param RequestInterface $request
     */
    public function __construct(
        PageFactory $resultPageFactory,
        ForwardFactory $forwardFactory,
        Config $config,
        CategoryService $categoryService,
        RequestInterface $request
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->forwardFactory = $forwardFactory;
        $this->config = $config;
        $this->categoryService = $categoryService;
        $this->request = $request;
    }

    /**
     * Execute action
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        // Only allow in Multi Page mode
        if ($this->config->isSinglePageMode()) {
            return $this->forwardFactory->create()->forward('noroute');
        }

        $urlKey = $this->request->getParam('url_key');
        if (!$urlKey) {
            return $this->forwardFactory->create()->forward('noroute');
        }

        $category = $this->categoryService->getCategoryByUrlKey($urlKey);
        if (!$category) {
            return $this->forwardFactory->create()->forward('noroute');
        }

        $resultPage = $this->resultPageFactory->create();
        
        // Set page title from category
        $title = $category->getData('name') ?: $this->config->getFaqsTitle();
        $resultPage->getConfig()->getTitle()->set($title);
        
        // Set meta tags from category
        if ($metaTitle = $category->getData('meta_title')) {
            $resultPage->getConfig()->getTitle()->set($metaTitle);
        }
        
        if ($metaDescription = $category->getData('meta_description')) {
            $resultPage->getConfig()->setDescription($metaDescription);
        }
        
        if ($metaKeywords = $category->getData('meta_keywords')) {
            $resultPage->getConfig()->setKeywords($metaKeywords);
        }
        
        return $resultPage;
    }
}
