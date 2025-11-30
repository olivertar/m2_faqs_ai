<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Category;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory as CatalogCategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category\Tree as TreeResource;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\DataObject;
use Magento\Framework\DB\Helper;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\CategoryFactory;
use Orangecat\Faqs\Model\ResourceModel\Category\Tree as FaqTreeResource;

/**
 * Admin category tree block for Faqs module
 *
 * @method Tree setUseAjax($useAjax)
 * @method bool getUseAjax()
 */
class Tree extends \Magento\Catalog\Block\Adminhtml\Category\Tree
{
    /**
     * Store filter for frontend
     *
     * @var int|null
     */
    private $faqsStore;

    /**
     * Constructor
     *
     * @param Context $context
     * @param TreeResource $categoryTree
     * @param Registry $registry
     * @param CatalogCategoryFactory $categoryFactory
     * @param EncoderInterface $jsonEncoder
     * @param Helper $resourceHelper
     * @param Session $backendSession
     * @param FaqTreeResource $faqCategoryTree
     * @param CategoryFactory $faqCategoryFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        TreeResource $categoryTree,
        Registry $registry,
        CatalogCategoryFactory $categoryFactory,
        EncoderInterface $jsonEncoder,
        Helper $resourceHelper,
        Session $backendSession,
        FaqTreeResource $faqCategoryTree,
        CategoryFactory $faqCategoryFactory,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $categoryTree,
            $registry,
            $categoryFactory,
            $jsonEncoder,
            $resourceHelper,
            $backendSession,
            $data
        );

        $this->_categoryTree = $faqCategoryTree;
        $this->_categoryFactory = $faqCategoryFactory;
        $this->_withProductCount = false;
    }

    /**
     * Before rendering, set store ID for translations
     *
     * @return $this
     */
    protected function _beforeToHtml()
    {
        // Get store_id from request and pass it to Tree resource
        $storeId = (int) $this->getRequest()->getParam('store', 0);
        $this->_categoryTree->setCurrentStoreId($storeId);
        
        return parent::_beforeToHtml();
    }

    /**
     * Get nodes URL
     *
     * @return string
     */
    public function getNodesUrl(): string
    {
        $storeId = (int) $this->getRequest()->getParam('store', 0);
        return $this->getUrl('faqs/category/categoriesjson', ['store' => $storeId]);
    }

    /**
     * Get move URL
     *
     * @return string
     */
    public function getMoveUrl(): string
    {
        return $this->getUrl('faqs/category/move');
    }

    /**
     * Get save URL
     *
     * @param array $args
     * @return string
     */
    public function getSaveUrl(array $args = []): string
    {
        $params = [
            '_current' => false,
            '_query' => false
        ];
        $params = array_merge($params, $args);

        return $this->getUrl('faqs/*/save', $params);
    }

    /**
     * Get edit URL
     *
     * @return string
     */
    public function getEditUrl(): string
    {
        return $this->getUrl(
            'faqs/category/edit',
            [
                'store' => null,
                '_query' => false,
                'id' => null,
                'parent' => null
            ]
        );
    }

    /**
     * Get tree
     *
     * @param mixed $parentNodeCategory
     * @param int|null $store
     * @return array
     */
    public function getTree($parentNodeCategory = null, $store = null): array
    {
        $this->faqsStore = $store;
        
        // Pass store_id to Tree resource model if set
        $storeId = $this->getData('current_store_id');
        if ($storeId !== null) {
            $this->_categoryTree->setCurrentStoreId((int)$storeId);
        }

        return parent::getTree($parentNodeCategory);
    }

    /**
     * Build node name
     *
     * @param DataObject $node
     * @return string
     */
    public function buildNodeName($node): string
    {
        $result = $this->escapeHtml($node->getName());

        if ($this->_withProductCount) {
            $result .= ' (' . $node->getProductCount() . ')';
        }

        return $result;
    }

    /**
     * Return ids of root categories as array
     *
     * @return array
     */
    public function getRootIds(): array
    {
        $ids = $this->getData('root_ids');
        if ($ids === null) {
            $ids = [Category::TREE_ROOT_ID];
            $this->setData('root_ids', $ids);
        }

        return $ids;
    }

    /**
     * Get JSON of a tree node or an associative array
     *
     * @param Node|array $node
     * @param int $level
     * @return array|null
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    protected function _getNodeJson($node, $level = 0): ?array
    {
        if (is_array($node)) {
            $node = new Node($node, 'category_id', new \Magento\Framework\Data\Tree());
        }

        if (!$this->isNodeVisible($node)) {
            return null;
        }

        $node->setIsActive(true);
        $item = parent::_getNodeJson($node, $level);

        if ($item) {
            $item['url'] = $node->getData('url_key');
            $item['allowDrag'] = $this->_isCategoryMoveable($node) && $node->getLevel() > 0;
            $item['enabled'] = $node->getData('enabled');
        }

        return $item;
    }

    /**
     * Check if node is visible based on store filter
     *
     * @param Node $node
     * @return bool
     */
    private function isNodeVisible(Node $node): bool
    {
        // All categories are visible in all stores with multi-store translation support
        // Only the translations change per store, not the visibility
        return true;
    }
}
