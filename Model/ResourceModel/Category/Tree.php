<?php

namespace Orangecat\Faqs\Model\ResourceModel\Category;

use Exception;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\Tree\Dbp;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\DB\Select;
use Magento\Framework\Event\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Faqs\Model\Category as CategoryModel;
use Orangecat\Faqs\Model\ResourceModel\Category;

class Tree extends Dbp
{
    /**
     * ID field
     *
     * @var string
     */
    const ID_FIELD = 'id';
    /**
     * Path field
     *
     * @var string
     */
    const PATH_FIELD = 'path';
    /**
     * Order field
     *
     * @var string
     */
    const ORDER_FIELD = 'order';
    /**
     * Level field
     *
     * @var string
     */
    const LEVEL_FIELD = 'level';

    /**
     * Event manager
     *
     * @var ManagerInterface
     */
    public $eventManager;

    /**
     * Collection factory
     *
     * @var CollectionFactory
     */
    public $collectionFactory;

    /**
     * FAQ Category Resource instance
     *
     * @var Category
     */
    public $categoryResource;

    /**
     * Cache instance
     *
     * @var CacheInterface
     */
    public $cache;

    /**
     * Store Manager instance
     *
     * @var StoreManagerInterface
     */
    public $storeManager;

    /**
     * App resource
     *
     * @var ResourceConnection
     */
    public $coreResource;

    /**
     * FAQ Category Collection
     *
     * @var Collection
     */
    public $collection;

    /**
     * Inactive FAQ Category Ids
     *
     * @var array
     */
    public $inactiveCategoryIds;

    /**
     * Tree constructor.
     *
     * @param ManagerInterface $eventManager
     * @param CollectionFactory $collectionFactory
     * @param Category $categoryResource
     * @param CacheInterface $cache
     * @param StoreManagerInterface $storeManager
     * @param ResourceConnection $coreResource
     *
     * @throws Exception
     */
    public function __construct(
        ManagerInterface      $eventManager,
        CollectionFactory     $collectionFactory,
        Category              $categoryResource,
        CacheInterface        $cache,
        StoreManagerInterface $storeManager,
        ResourceConnection    $coreResource
    ) {
        $this->eventManager = $eventManager;
        $this->collectionFactory = $collectionFactory;
        $this->categoryResource = $categoryResource;
        $this->cache = $cache;
        $this->storeManager = $storeManager;
        $this->coreResource = $coreResource;

        parent::__construct(
            $coreResource->getConnection('faqs_write'),
            $coreResource->getTableName('faqs_category'),
            [
                Dbp::ID_FIELD => 'category_id',
                Dbp::PATH_FIELD => 'path',
                Dbp::ORDER_FIELD => 'position',
                Dbp::LEVEL_FIELD => 'level'
            ]
        );
    }

    /**
     * Add data to collection
     *
     * @param null $collection
     * @param bool $sorted
     * @param array $exclude
     * @param bool $toLoad
     * @param bool $onlyActive
     *
     * @return $this
     */
    public function addCollectionData(
        $collection = null,
        $sorted = false,
        $exclude = [],
        $toLoad = true,
        $onlyActive = false
    ) {
        if ($collection === null) {
            $collection = $this->getCollection($sorted);
        } else {
            $this->setCollection($collection);
            // If collection is provided externally, also set the store ID
            if ($this->currentStoreId !== null) {
                $collection->setTranslationStoreId($this->currentStoreId);
            }
        }

        if (!is_array($exclude)) {
            $exclude = [$exclude];
        }

        $nodeIds = [];
        foreach ($this->getNodes() as $node) {
            if (!in_array($node->getId(), $exclude)) {
                $nodeIds[] = $node->getId();
            }
        }
        $collection->addIdFilter($nodeIds);
        if ($onlyActive) {
            $disabledIds = $this->getDisabledIds();
            if ($disabledIds) {
                $collection->addFieldToFilter('category_id', ['nin' => $disabledIds]);
            }
        }

        if ($toLoad) {
            $collection->load();

            foreach ($collection as $category) {
                if ($this->getNodeById($category->getId())) {
                    $this->getNodeById($category->getId())->addData($category->getData());
                }
            }

            foreach ($this->getNodes() as $node) {
                if (!$collection->getItemById($node->getId()) && $node->getParent()) {
                    $this->removeNode($node);
                }
            }
        }

        return $this;
    }

    /**
     * Get Categories collection
     *
     * @param boolean $sorted
     *
     * @return Collection
     */
    public function getCollection($sorted = false)
    {
        if ($this->collection === null) {
            $this->collection = $this->getDefaultCollection($sorted);
        }

        return $this->collection;
    }

    /**
     * Set collection
     *
     * @param Collection $collection
     *
     * @return $this
     */
    public function setCollection($collection)
    {
        if ($this->collection !== null) {
            $this->clean($this->collection);
        }
        $this->collection = $collection;

        return $this;
    }

    /**
     * Current store ID for translations
     *
     * @var int|null
     */
    private $currentStoreId = null;

    /**
     * Set current store ID for loading translations
     *
     * @param int $storeId
     * @return void
     */
    public function setCurrentStoreId($storeId)
    {
        $this->currentStoreId = $storeId;
    }

    /**
     * Get default collection
     *
     * @param boolean $sorted
     *
     * @return Collection
     */
    public function getDefaultCollection($sorted = false)
    {
        $collection = $this->collectionFactory->create();
        
        // Set store ID for loading translations
        $storeId = $this->currentStoreId;
        if ($storeId === null) {
            try {
                $storeId = (int)$this->storeManager->getStore()->getId();
            } catch (\Exception $e) {
                $storeId = 0;
            }
        }
        
        $collection->setTranslationStoreId($storeId);
        
        if ($sorted) {
            if (is_string($sorted)) {
                // $sorted is supposed to be attribute name
                $collection->addFieldToSort($sorted);
            } else {
                $collection->addFieldToSort('name');
            }
        }

        return $collection;
    }

    /**
     * @return array
     */
    public function getDisabledIds()
    {
        /* implement this for frontend */
        return [];
    }

    /**
     * Add inactive categories ids
     *
     * @param mixed $ids
     *
     * @return $this
     */
    public function addInactiveCategoryIds($ids)
    {
        if (!is_array($this->inactiveCategoryIds)) {
            $this->initInactiveCategoryIds();
        }
        $this->inactiveCategoryIds = array_merge($ids, $this->inactiveCategoryIds);

        return $this;
    }

    /**
     * Retrieve inactive Categories ids
     *
     * @return $this
     */
    public function initInactiveCategoryIds()
    {
        $this->inactiveCategoryIds = [];
        $this->eventManager->dispatch('faqs_category_tree_init_inactive_category_ids', ['tree' => $this]);

        return $this;
    }

    /**
     * Retrieve inactive Categories ids
     *
     * @return array
     */
    public function getInactiveCategoryIds()
    {
        if (!is_array($this->inactiveCategoryIds)) {
            $this->initInactiveCategoryIds();
        }

        return $this->inactiveCategoryIds;
    }

    /**
     * Retrieve inactive FAQ Category item ids
     *
     * @return array
     */
    public function getInactiveItemIds()
    {
        /* implement this for frontend */
        return [];
    }

    /**
     * Check is FAQ Category items active
     *
     * @return bool
     */
    public function getItemIsActive()
    {
        //implement this for frontend
        return false;
    }

    /**
     * Executing parents move method and cleaning cache after it
     *
     * @param Node $category
     * @param Node $newParent
     * @param null $prevNode
     *
     * @throws Exception
     */
    public function move($category, $newParent, $prevNode = null)
    {
        $this->categoryResource->move($category->getId(), $newParent->getId());
        parent::move($category, $newParent, $prevNode);

        $this->afterMove();
    }

    /**
     * Move tree after
     *
     * @return $this
     */
    public function afterMove()
    {
        $this->cache->clean([CategoryModel::CACHE_TAG]);

        return $this;
    }

    /**
     * Clean unneeded collection
     *
     * @param Collection|array $object
     *
     * @return void
     */
    public function clean($object)
    {
        if (is_array($object)) {
            foreach ($object as $obj) {
                $this->clean($obj);
            }
        }
        unset($object);
    }

    /**
     * Load whole FAQ Category tree, that will include specified Categories ids.
     *
     * @param array $ids
     * @param bool $addCollectionData
     *
     * @return $this|bool
     */
    public function loadByIds($ids, $addCollectionData = true)
    {
        $levelField = $this->_conn->quoteIdentifier('level');
        $pathField = $this->_conn->quoteIdentifier('path');
        // load first two levels, if no ids specified
        if (empty($ids)) {
            $select = $this->_conn
                ->select()
                ->from($this->_table, 'category_id')
                ->where($levelField . ' <= 2');
            $ids = $this->_conn->fetchCol($select);
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        foreach ($ids as $key => $id) {
            $ids[$key] = (int)$id;
        }

        // collect paths of specified IDs and prepare to collect all their parents and neighbours
        $select = $this->_conn
            ->select()
            ->from($this->_table, ['path', 'level'])
            ->where('category_id IN (?)', $ids);
        $where = [$levelField . '=0' => true];

        foreach ($this->_conn->fetchAll($select) as $item) {
            $pathIds = explode('/', $item['path']);
            $level = (int)$item['level'];
            while ($level > 0) {
                $lastId = end($pathIds);
                $lastIndex = key($lastId);
                $pathIds[$lastIndex] = '%';
                $path = implode('/', $pathIds);
                $where["{$levelField}={$level} AND {$pathField} LIKE '{$path}'"] = true;
                array_pop($pathIds);
                $level--;
            }
        }
        $where = array_keys($where);

        // get all required records
        if ($addCollectionData) {
            $select = $this->createCollectionDataSelect();
        } else {
            $select = clone $this->_select;
            $select->order($this->_orderField . ' ' . Select::SQL_ASC);
        }
        $select->where(implode(' OR ', $where));

        // get array of records and add them as nodes to the tree
        $arrNodes = $this->_conn->fetchAll($select);
        if (!$arrNodes) {
            return false;
        }
        $childrenItems = [];
        foreach ($arrNodes as $key => $nodeInfo) {
            $pathToParent = explode('/', $nodeInfo[$this->_pathField]);
            array_pop($pathToParent);
            $pathToParent = implode('/', $pathToParent);
            $childrenItems[$pathToParent][] = $nodeInfo;
        }
        $this->addChildNodes($childrenItems, '', null);

        return $this;
    }

    /**
     * @param bool $sorted
     * @return Select
     */
    public function createCollectionDataSelect($sorted = true)
    {
        $select = $this->getDefaultCollection($sorted ? $this->_orderField : false)->getSelect();

        return $select;
    }

    /**
     * Load array of category parents
     *
     * @param string $path
     * @param bool $addCollectionData
     * @param bool $withRootNode
     *
     * @return array
     */
    public function loadBreadcrumbsArray($path, $addCollectionData = true, $withRootNode = false)
    {
        $pathIds = explode('/', $path);
        if (!$withRootNode) {
            array_shift($pathIds);
        }
        $result = [];
        if (!empty($pathIds)) {
            if ($addCollectionData) {
                $select = $this->createCollectionDataSelect(false);
            } else {
                $select = clone $this->_select;
            }
            $select->where(
                'e.category_id IN(?)',
                $pathIds
            )->order(
                $this->_conn->getLengthSql('e.path') . ' ' . Select::SQL_ASC
            );
            $result = $this->_conn->fetchAll($select);
        }

        return $result;
    }

    /**
     * Get real existing FAQ Category ids by specified ids
     *
     * @param array $ids
     *
     * @return array
     */
    public function getExistingCategoryIdsBySpecifiedIds($ids)
    {
        if (empty($ids)) {
            return [];
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        $select = $this->_conn
            ->select()
            ->from($this->_table, ['category_id'])
            ->where('category_id IN (?)', $ids);

        return $this->_conn->fetchCol($select);
    }
}
