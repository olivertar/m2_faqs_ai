<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Faqs\Helper\CategoryTree;
use Orangecat\Faqs\Model\Config;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory as FaqCollectionFactory;

/**
 * FAQ Index Block
 */
class Index extends Template
{
    /**
     * @var Config
     */
    private Config $config;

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
     * @var array|null
     */
    private ?array $categoryTreeData = null;

    /**
     * @param Context $context
     * @param Config $config
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param FaqCollectionFactory $faqCollectionFactory
     * @param CategoryTree $categoryTree
     * @param StoreManagerInterface $storeManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        CategoryCollectionFactory $categoryCollectionFactory,
        FaqCollectionFactory $faqCollectionFactory,
        CategoryTree $categoryTree,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->config = $config;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->faqCollectionFactory = $faqCollectionFactory;
        $this->categoryTree = $categoryTree;
        $this->storeManager = $storeManager;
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
                    'title' => $this->config->getFaqsTitle()
                ]
            );
        }
        
        return $this;
    }

    /**
     * Get config instance
     *
     * @return Config
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * Get display mode
     *
     * @return string
     */
    public function getDisplayMode(): string
    {
        return $this->config->getDisplayMode();
    }

    /**
     * Check if Single Page mode
     *
     * @return bool
     */
    public function isSinglePageMode(): bool
    {
        return $this->config->isSinglePageMode();
    }

    /**
     * Check if Multi Page mode
     *
     * @return bool
     */
    public function isMultiPageMode(): bool
    {
        return $this->config->isMultiPageMode();
    }

    /**
     * Get intro CMS block identifier
     *
     * @return string|null
     */
    public function getIntroCmsBlockId(): ?string
    {
        return $this->config->getIntroCmsBlock();
    }

    /**
     * Get category tree
     *
     * @return array
     */
    public function getCategoryTree(): array
    {
        if ($this->categoryTreeData === null) {
            $storeId = (int)$this->storeManager->getStore()->getId();
            $collection = $this->categoryCollectionFactory->create();
            $collection->addFieldToFilter('enabled', 1)
                ->addFieldToFilter('category_id', ['neq' => 1]) // Exclude ROOT only
                ->setTranslationStoreId($storeId)
                ->setOrder('position', 'ASC'); // Categories have position column
            
            // Build tree starting from parent_id = 2 (children of Default Category)
            // This shows Default Category's children but not Default Category itself
            $this->categoryTreeData = $this->categoryTree->buildTree($collection, 2);
        }
        
        return $this->categoryTreeData;
    }

    /**
     * Get all FAQs grouped by category (for Single Page mode)
     *
     * @return array
     */
    public function getAllFaqsByCategory(): array
    {
        if (!$this->isSinglePageMode()) {
            return [];
        }

        $storeId = (int)$this->storeManager->getStore()->getId();
        $faqCollection = $this->faqCollectionFactory->create();
        $faqCollection->addFieldToFilter('enabled', 1)
            ->setStoreId($storeId)
            ->setOrder('faq_id', 'ASC'); // Use faq_id since position doesn't exist in faqs_faq table

        // Group FAQs by category
        $faqsByCategory = [];
        foreach ($faqCollection as $faq) {
            $categoryIds = $faq->getCategoryIds();
            foreach ($categoryIds as $categoryId) {
                if (!isset($faqsByCategory[$categoryId])) {
                    $faqsByCategory[$categoryId] = [];
                }
                $faqsByCategory[$categoryId][] = $faq;
            }
        }

        return $faqsByCategory;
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
            // Remove trailing slash and add suffix
            $url = rtrim($url, '/') . '.' . $suffix;
        }
        
        return $url;
    }

    /**
     * Get structured data (JSON-LD) for FAQPage schema
     *
     * @return string
     */
    public function getStructuredData(): string
    {
        if (!$this->isSinglePageMode()) {
            return '';
        }

        $faqsByCategory = $this->getAllFaqsByCategory();
        $mainEntity = [];

        foreach ($faqsByCategory as $faqs) {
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
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity
        ];

        return json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Render category tree for Single Page mode (accordion)
     *
     * @param array $tree
     * @param array $faqsByCategory
     * @param int $level
     * @return string
     */
    public function renderCategoryTree(array $tree, array $faqsByCategory, int $level = 0): string
    {
        $html = '';
        foreach ($tree as $node) {
            $category = $node['category'];
            $categoryId = $category->getId();
            $categoryName = $category->getData('name');
            $hasChildren = !empty($node['children']);
            $hasFaqs = isset($faqsByCategory[$categoryId]) && !empty($faqsByCategory[$categoryId]);
            
            $html .= '<div class="faq-category-item level-' . $level . '" id="category-' . $this->escapeHtmlAttr($category->getData('url_key')) . '">';
            $html .= '<h' . (2 + $level) . ' class="category-title">';
            $html .= '<button type="button" class="category-toggle" aria-expanded="false">';
            $html .= '<span class="toggle-icon">›</span> ';
            $html .= $this->escapeHtml($categoryName);
            $html .= ' <span class="faq-count">(' . (isset($faqsByCategory[$categoryId]) ? count($faqsByCategory[$categoryId]) : 0) . ')</span>';
            $html .= '</button>';
            $html .= '</h' . (2 + $level) . '>';
            
            $html .= '<div class="category-content" style="display:none;">';
            
            // Render FAQs for this category
            if ($hasFaqs) {
                $html .= '<div class="faqs-list">';
                foreach ($faqsByCategory[$categoryId] as $faq) {
                    $html .= '<article class="faq-item" itemscope itemtype="https://schema.org/Question">';
                    $html .= '<h' . (3 + $level) . ' class="faq-question" itemprop="name">';
                    $html .= '<button type="button" class="faq-toggle" aria-expanded="false">';
                    $html .= '<span class="toggle-icon">›</span> ';
                    $html .= $this->escapeHtml($faq->getQuestion());
                    $html .= '</button>';
                    $html .= '</h' . (3 + $level) . '>';
                    $html .= '<div class="faq-answer" itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer" style="display:none;">';
                    $html .= '<div itemprop="text">' . $faq->getData('answer') . '</div>';
                    $html .= '</div>';
                    $html .= '</article>';
                }
                $html .= '</div>';
            }
            
            // Render children categories
            if ($hasChildren) {
                $html .= $this->renderCategoryTree($node['children'], $faqsByCategory, $level + 1);
            }
            
            $html .= '</div>'; // .category-content
            $html .= '</div>'; // .faq-category-item
        }
        return $html;
    }

    /**
     * Render category tree for Multi Page mode (grid with cards)
     *
     * @param array $tree
     * @return string
     */
    public function renderCategoryTreeMultiPage(array $tree): string
    {
        $html = '';
        foreach ($tree as $node) {
            $category = $node['category'];
            $categoryUrl = $this->getCategoryUrl($category);
            $categoryName = $category->getData('name');
            $description = $category->getData('description');
            $hasChildren = !empty($node['children']);
            
            $html .= '<div class="category-card">';
            $html .= '<h3 class="category-name">';
            $html .= '<a href="' . $this->escapeUrl($categoryUrl) . '">' . $this->escapeHtml($categoryName) . '</a>';
            $html .= '</h3>';
            
            if ($description) {
                $strippedDesc = strip_tags($description);
                $truncated = substr($strippedDesc, 0, 150);
                $html .= '<div class="category-description">' . $this->escapeHtml($truncated) . (strlen($strippedDesc) > 150 ? '...' : '') . '</div>';
            }
            
            if ($hasChildren) {
                $html .= '<div class="category-subcategories">';
                $html .= $this->renderSubcategoryTree($node['children']);
                $html .= '</div>';
            }
            
            $html .= '</div>';
        }
        return $html;
    }

    /**
     * Render subcategory tree recursively
     *
     * @param array $nodes
     * @return string
     */
    public function renderSubcategoryTree(array $nodes): string
    {
        $html = '<ul class="subcategory-list">';
        foreach ($nodes as $node) {
            $category = $node['category'];
            $categoryUrl = $this->getCategoryUrl($category);
            $categoryName = $category->getData('name');
            $hasChildren = !empty($node['children']);

            $html .= '<li>';
            $html .= '<a href="' . $this->escapeUrl($categoryUrl) . '">' . $this->escapeHtml($categoryName) . '</a>';
            
            if ($hasChildren) {
                $html .= $this->renderSubcategoryTree($node['children']);
            }
            
            $html .= '</li>';
        }
        $html .= '</ul>';
        return $html;
    }

    /**
     * Render category tree for Single Page mode with Alpine.js (Hyva)
     *
     * @param array $tree
     * @param array $faqsByCategory
     * @param int $level
     * @return string
     */
    public function renderCategoryTreeHyva(array $tree, array $faqsByCategory, int $level = 0): string
    {
        $html = '';
        foreach ($tree as $node) {
            $category = $node['category'];
            $categoryId = $category->getId();
            $categoryName = $category->getData('name');
            $hasChildren = !empty($node['children']);
            $hasFaqs = isset($faqsByCategory[$categoryId]) && !empty($faqsByCategory[$categoryId]);
            
            $categoryItemId = 'category-' . $categoryId;
            
            // Tailwind classes for category item
            $levelClass = $level === 0 ? 'mb-6' : 'mt-4 ml-5';
            
            $html .= '<div class="faq-category-item border border-gray-300 rounded-lg overflow-hidden ' . $levelClass . '" id="category-' . $this->escapeHtmlAttr($category->getData('url_key')) . '">';
            $html .= '<h' . (2 + $level) . ' class="m-0">';
            $html .= '<button type="button" class="category-toggle bg-blue-600 hover:bg-blue-700 focus:bg-blue-700 border-0 cursor-pointer text-left w-full px-5 py-4 text-base font-semibold text-white flex items-center gap-2 outline-none" ';
            $html .= '@click="toggle(\'' . $this->escapeHtmlAttr($categoryItemId) . '\')" ';
            $html .= ':aria-expanded="isOpen(\'' . $this->escapeHtmlAttr($categoryItemId) . '\').toString()">';
            $html .= '<span class="toggle-icon text-xl font-semibold text-white inline-block transition-transform duration-300 ease-in-out" :class="{ \'rotate-90\': isOpen(\'' . $this->escapeHtmlAttr($categoryItemId) . '\') }">›</span>';
            $html .= $this->escapeHtml($categoryName);
            $html .= ' <span class="faq-count ml-auto px-3 py-1 text-sm font-semibold">(' . (isset($faqsByCategory[$categoryId]) ? count($faqsByCategory[$categoryId]) : 0) . ')</span>';
            $html .= '</button>';
            $html .= '</h' . (2 + $level) . '>';
            
            $html .= '<div class="category-content bg-gray-50 p-0" ';
            $html .= 'x-show="isOpen(\'' . $this->escapeHtmlAttr($categoryItemId) . '\')" ';
            $html .= 'x-collapse style="display:none;">';
            
            // Render FAQs for this category
            if ($hasFaqs) {
                $html .= '<div class="faqs-list p-2.5">';
                foreach ($faqsByCategory[$categoryId] as $faq) {
                    $faqId = 'faq-' . $faq->getId();
                    $html .= '<article class="faq-item bg-white border border-gray-200 rounded-md mb-3 overflow-hidden" itemscope itemtype="https://schema.org/Question">';
                    $html .= '<h' . (3 + $level) . ' class="m-0">';
                    $html .= '<button type="button" class="faq-toggle bg-white hover:bg-gray-50 focus:bg-gray-50 border-0 cursor-pointer text-left w-full px-4 py-4 text-base font-semibold text-gray-800 flex items-center gap-2" ';
                    $html .= '@click="toggle(\'' . $this->escapeHtmlAttr($faqId) . '\')" ';
                    $html .= ':aria-expanded="isOpen(\'' . $this->escapeHtmlAttr($faqId) . '\').toString()">';
                    $html .= '<span class="toggle-icon text-blue-600 text-xl font-bold flex-shrink-0 inline-block transition-transform duration-300 ease-in-out" :class="{ \'rotate-90\': isOpen(\'' . $this->escapeHtmlAttr($faqId) . '\') }">›</span>';
                    $html .= $this->escapeHtml($faq->getQuestion());
                    $html .= '</button>';
                    $html .= '</h' . (3 + $level) . '>';
                    $html .= '<div class="faq-answer py-3 px-3 bg-gray-50 border-t-2 border-blue-600 leading-relaxed text-gray-600" itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer" ';
                    $html .= 'x-show="isOpen(\'' . $this->escapeHtmlAttr($faqId) . '\')" ';
                    $html .= 'x-collapse style="display:none;">';
                    $html .= '<div itemprop="text">' . $faq->getData('answer') . '</div>';
                    $html .= '</div>';
                    $html .= '</article>';
                }
                $html .= '</div>';
            }
            
            // Render children categories
            if ($hasChildren) {
                $html .= $this->renderCategoryTreeHyva($node['children'], $faqsByCategory, $level + 1);
            }
            
            $html .= '</div>'; // .category-content
            $html .= '</div>'; // .faq-category-item
        }
        return $html;
    }

    /**
     * Render category tree for Multi Page mode with Tailwind CSS (Hyva)
     *
     * @param array $tree
     * @return string
     */
    public function renderCategoryTreeMultiPageHyva(array $tree): string
    {
        $html = '';
        foreach ($tree as $node) {
            $category = $node['category'];
            $categoryUrl = $this->getCategoryUrl($category);
            $categoryName = $category->getData('name');
            $description = $category->getData('description');
            $hasChildren = !empty($node['children']);
            
            $html .= '<div class="card w-full hover:-translate-y-0.5 transition-all duration-200">';
            $html .= '<h3 class="category-name mt-0 mb-4 text-2xl font-bold leading-tight">';
            $html .= '<a href="' . $this->escapeUrl($categoryUrl) . '" class="no-underline text-gray-900 hover:text-blue-600 transition-colors">' . $this->escapeHtml($categoryName) . '</a>';
            $html .= '</h3>';
            
            if ($description) {
                $strippedDesc = strip_tags($description);
                $truncated = substr($strippedDesc, 0, 150);
                $html .= '<div class="category-description text-gray-600 text-base mb-6 leading-relaxed flex-grow">' . $this->escapeHtml($truncated) . (strlen($strippedDesc) > 150 ? '...' : '') . '</div>';
            }
            
            if ($hasChildren) {
                $html .= '<div class="category-subcategories mt-auto pt-5 border-t border-gray-200">';
                $html .= $this->renderSubcategoryTreeHyva($node['children']);
                $html .= '</div>';
            }
            
            $html .= '</div>';
        }
        return $html;
    }

    /**
     * Render subcategory tree recursively with Tailwind CSS (Hyva)
     *
     * @param array $nodes
     * @return string
     */
    public function renderSubcategoryTreeHyva(array $nodes): string
    {
        $html = '<ul class="subcategory-list list-none pl-0 m-0 space-y-2">';
        foreach ($nodes as $node) {
            $category = $node['category'];
            $categoryUrl = $this->getCategoryUrl($category);
            $categoryName = $category->getData('name');
            $hasChildren = !empty($node['children']);

            $html .= '<li class="relative">';
            $html .= '<a href="' . $this->escapeUrl($categoryUrl) . '" class="text-blue-600 no-underline text-base block py-1 hover:text-blue-800 hover:underline transition-colors font-medium">' . $this->escapeHtml($categoryName) . '</a>';
            
            if ($hasChildren) {
                $html .= '<ul class="pl-5 mt-2 border-l-2 border-gray-200 ml-1 space-y-1.5">';
                foreach ($node['children'] as $childNode) {
                    $childCategory = $childNode['category'];
                    $childUrl = $this->getCategoryUrl($childCategory);
                    $childName = $childCategory->getData('name');
                    $html .= '<li><a href="' . $this->escapeUrl($childUrl) . '" class="text-blue-600 no-underline text-sm block py-0.5 hover:text-blue-800 hover:underline transition-colors">' . $this->escapeHtml($childName) . '</a></li>';
                }
                $html .= '</ul>';
            }
            
            $html .= '</li>';
        }
        $html .= '</ul>';
        return $html;
    }
}
