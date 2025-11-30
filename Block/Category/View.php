<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Category;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Theme\Block\Html\Pager;
use Orangecat\Faqs\Helper\CategoryTree;
use Orangecat\Faqs\Model\Config;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory as FaqCollectionFactory;
use Orangecat\Faqs\Service\CategoryService;

/**
 * FAQ Category View Block
 */
class View extends Template
{
    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var CategoryService
     */
    private CategoryService $categoryService;

    /**
     * @var CategoryCollectionFactory
     */
    private CategoryCollectionFactory $categoryCollectionFactory;

    /**
     * @var FaqCollectionFactory
     */
    private FaqCollectionFactory $faqCollectionFactory;

    /**
     * @var CategoryTree
     */
    private CategoryTree $categoryTree;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * @var \Orangecat\Faqs\Model\Category|null
     */
    private $category = null;

    /**
     * @var \Orangecat\Faqs\Model\ResourceModel\Faq\Collection|null
     */
    private $faqCollection = null;

    /**
     * @param Context $context
     * @param Config $config
     * @param CategoryService $categoryService
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param FaqCollectionFactory $faqCollectionFactory
     * @param CategoryTree $categoryTree
     * @param StoreManagerInterface $storeManager
     * @param RequestInterface $request
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        CategoryService $categoryService,
        CategoryCollectionFactory $categoryCollectionFactory,
        FaqCollectionFactory $faqCollectionFactory,
        CategoryTree $categoryTree,
        StoreManagerInterface $storeManager,
        RequestInterface $request,
        array $data = []
    ) {
        $this->config = $config;
        $this->categoryService = $categoryService;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->faqCollectionFactory = $faqCollectionFactory;
        $this->categoryTree = $categoryTree;
        $this->storeManager = $storeManager;
        $this->request = $request;
        parent::__construct($context, $data);
    }

    /**
     * Prepare layout - Register breadcrumbs for Hyva
     *
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        
        // Register breadcrumbs with PageConfig for Hyva
        if ($breadcrumbsBlock = $this->getLayout()->getBlock('breadcrumbs')) {
            $breadcrumbsBlock->addCrumb(
                'home',
                [
                    'label' => __('Home'),
                    'title' => __('Go to Home Page'),
                    'link' => $this->getUrl('')
                ]
            );
            
            $breadcrumbsBlock->addCrumb(
                'faqs',
                [
                    'label' => $this->config->getFaqsTitle(),
                    'title' => $this->config->getFaqsTitle(),
                    'link' => $this->getUrl($this->config->getRoute())
                ]
            );
            
            $category = $this->getCategory();
            if ($category) {
                $breadcrumbsBlock->addCrumb(
                    'faq_category',
                    [
                        'label' => $category->getData('name'),
                        'title' => $category->getData('name')
                    ]
                );
            }
        }
        
        return $this;
    }

    /**
     * Get current category
     *
     * @return \Orangecat\Faqs\Model\Category|null
     */
    public function getCategory()
    {
        if ($this->category === null) {
            $urlKey = $this->request->getParam('url_key');
            if ($urlKey) {
                $this->category = $this->categoryService->getCategoryByUrlKey($urlKey);
            }
        }
        return $this->category;
    }

    /**
     * Get FAQs for current category (paginated)
     *
     * @return \Orangecat\Faqs\Model\ResourceModel\Faq\Collection
     */
    public function getFaqs()
    {
        if ($this->faqCollection === null) {
            $category = $this->getCategory();
            if (!$category) {
                $this->faqCollection = $this->faqCollectionFactory->create();
                return $this->faqCollection;
            }

            $storeId = (int)$this->storeManager->getStore()->getId();
            $this->faqCollection = $this->faqCollectionFactory->create();
            $this->faqCollection->addFieldToFilter('enabled', 1)
                ->setTranslationStoreId($storeId)
                ->addCategoryFilter((int)$category->getId())
                ->setOrder('position', 'ASC');

            // Apply pagination
            $page = (int)$this->request->getParam('p', 1);
            $pageSize = $this->config->getFaqsPerPage();
            $this->faqCollection->setPageSize($pageSize)
                ->setCurPage($page);
        }

        return $this->faqCollection;
    }

    /**
     * Get pager HTML with friendly URLs
     *
     * @return string
     */
    public function getPagerHtml(): string
    {
        $category = $this->getCategory();
        if (!$category) {
            return '';
        }

        $collection = $this->getFaqs();
        if ($collection->getSize() <= $collection->getPageSize()) {
            return ''; // No pagination needed
        }

        // Create pager block
        $pagerBlock = $this->getLayout()->createBlock(
            \Magento\Theme\Block\Html\Pager::class,
            'faqs.category.pager'
        );

        // Check if Hyva theme is active
        $isHyva = $this->getLayout()->getUpdate()->getHandles()
            && in_array('hyva_default', $this->getLayout()->getUpdate()->getHandles());

        // Set custom template for Hyva
        if ($isHyva) {
            $pagerBlock->setTemplate('Orangecat_Faqs::hyva/html/pager.phtml');
        }

        $pagerBlock->setCollection($collection);
        $pagerBlock->setShowPerPage(false);
        $pagerBlock->setShowAmounts(false);
        $pagerBlock->setFrameLength(3);
        $pagerBlock->setJump(3);
        
        // Set custom page URL
        $pagerBlock->setPath($this->config->getRoute() . '/' . $category->getData('url_key'));

        return $pagerBlock->toHtml();
    }

    /**
     * Get category tree for sidebar
     *
     * @return array
     */
    public function getCategoryTree(): array
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        $collection = $this->categoryCollectionFactory->create();
        $collection->addFieldToFilter('enabled', 1)
            ->addFieldToFilter('category_id', ['neq' => 1]) // Exclude ROOT only
            ->setTranslationStoreId($storeId)
            ->setOrder('position', 'ASC');
        
        // Build tree starting from parent_id = 2 (children of Default Category)
        return $this->categoryTree->buildTree($collection, 2);
    }

    /**
     * Get breadcrumbs
     *
     * @return array
     */
    public function getBreadcrumbs(): array
    {
        $breadcrumbs = [
            [
                'label' => __('Home'),
                'url' => $this->getUrl('')
            ],
            [
                'label' => $this->config->getFaqsTitle(),
                'url' => $this->getUrl($this->config->getRoute())
            ]
        ];

        $category = $this->getCategory();
        if ($category) {
            $breadcrumbs[] = [
                'label' => $category->getData('name'),
                'url' => ''
            ];
        }

        return $breadcrumbs;
    }

    /**
     * Get category URL
     *
     * @param \Orangecat\Faqs\Model\Category $category
     * @return string
     */
    public function getCategoryUrl($category): string
    {
        $path = $this->config->getRoute();
        $urlKey = $category->getData('url_key');
        $suffix = $this->config->getUrlSuffix();
        
        $url = $this->getUrl($path . '/' . $urlKey);
        if ($suffix) {
            $url = rtrim($url, '/') . '.' . $suffix;
        }
        
        return $url;
    }

    /**
     * Check if category is current
     *
     * @param \Orangecat\Faqs\Model\Category $category
     * @return bool
     */
    public function isCurrentCategory($category): bool
    {
        $currentCategory = $this->getCategory();
        return $currentCategory && $currentCategory->getId() == $category->getId();
    }

    /**
     * Get structured data (JSON-LD) for FAQPage schema
     *
     * @return string
     */
    public function getStructuredData(): string
    {
        $faqs = $this->getFaqs();
        $mainEntity = [];

        foreach ($faqs as $faq) {
            $mainEntity[] = [
                '@type' => 'Question',
                'name' => $faq->getQuestion(),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($faq->getData('answer'))
                ]
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity
        ];

        return json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Get breadcrumb structured data
     *
     * @return string
     */
    public function getBreadcrumbStructuredData(): string
    {
        $breadcrumbs = $this->getBreadcrumbs();
        $itemListElement = [];

        foreach ($breadcrumbs as $index => $breadcrumb) {
            $item = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => (string)$breadcrumb['label']
            ];
            
            if (!empty($breadcrumb['url'])) {
                $item['item'] = $breadcrumb['url'];
            }
            
            $itemListElement[] = $item;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $itemListElement
        ];

        return json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Render sidebar category tree HTML
     *
     * @param array $tree
     * @param int $level
     * @return string
     */
    public function renderSidebarTree(array $tree, int $level = 0): string
    {
        $html = '<ul class="category-list level-' . $level . '">';
        
        foreach ($tree as $node) {
            $category = $node['category'];
            $isCurrent = $this->isCurrentCategory($category);
            $hasChildren = !empty($node['children']);
            $categoryUrl = $this->getCategoryUrl($category);
            
            $html .= '<li class="category-item' . ($isCurrent ? ' active' : '') . '">';
            $html .= '<a href="' . $this->escapeUrl($categoryUrl) . '" class="category-link">';
            $html .= $this->escapeHtml($category->getData('name'));
            $html .= '</a>';
            
            if ($hasChildren) {
                $html .= $this->renderSidebarTree($node['children'], $level + 1);
            }
            
            $html .= '</li>';
        }
        
        $html .= '</ul>';
        return $html;
    }

    /**
     * Render sidebar category tree HTML for Hyva with Tailwind CSS
     *
     * @param array $tree
     * @param int $level
     * @return string
     */
    public function renderSidebarTreeHyva(array $tree, int $level = 0): string
    {
        $indentClass = $level > 0 ? 'ml-4 mt-2' : '';
        $html = '<ul class="category-list space-y-1 ' . $indentClass . '">';
        
        foreach ($tree as $node) {
            $category = $node['category'];
            $isCurrent = $this->isCurrentCategory($category);
            $hasChildren = !empty($node['children']);
            $categoryUrl = $this->getCategoryUrl($category);
            
            // Active state classes
            $activeClasses = $isCurrent
                ? 'bg-blue-50 text-blue-700 font-semibold border-l-4 border-blue-600 pl-3'
                : 'text-gray-700 hover:bg-gray-50 hover:text-blue-600 pl-4';
            
            $html .= '<li class="category-item">';
            $html .= '<a href="' . $this->escapeUrl($categoryUrl) . '" ';
            $html .= 'class="category-link block py-2 pr-3 text-sm rounded-r transition-colors ' . $activeClasses . '">';
            $html .= $this->escapeHtml($category->getData('name'));
            $html .= '</a>';
            
            if ($hasChildren) {
                $html .= $this->renderSidebarTreeHyva($node['children'], $level + 1);
            }
            
            $html .= '</li>';
        }
        
        $html .= '</ul>';
        return $html;
    }
}
