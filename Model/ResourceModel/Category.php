<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\ResourceModel;

use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Orangecat\Faqs\Helper\Data;
use Orangecat\Faqs\Model\Category as CategoryModel;
use Zend_Db_Expr;

/**
 * Category FAQ Model
 */
class Category extends AbstractDb
{
    /**
     * Date model
     *
     * @var DateTime
     */
    protected $date;

    /**
     * Event Manager
     *
     * @var ManagerInterface
     */
    protected $eventManager;

    /**
     * FAQ relation model
     *
     * @var string
     */
    protected $categoryFaqTable;

    /**
     * @var Data
     */
    protected $helperData;

    /**
     * Category constructor.
     *
     * @param Context $context
     * @param DateTime $date
     * @param ManagerInterface $eventManager
     * @param Data $helperData
     */
    public function __construct(
        Context          $context,
        DateTime         $date,
        ManagerInterface $eventManager,
        Data             $helperData
    ) {
        $this->helperData = $helperData;
        $this->date = $date;
        $this->eventManager = $eventManager;

        parent::__construct($context);

        $this->categoryFaqTable = $this->getTable('faqs_faq_category');
    }

    /**
     * @param CategoryModel $category
     * @param CategoryModel $newParent
     * @param null $afterCategoryId
     *
     * @return $this
     * @throws LocalizedException
     */
    public function changeParent(
        CategoryModel $category,
        CategoryModel $newParent,
        $afterCategoryId = null
    ) {
        $childrenCount = (int)$this->getChildrenCount($category->getId()) + 1;
        $table = $this->getMainTable();
        $adapter = $this->getConnection();
        $levelField = $adapter->quoteIdentifier('level');
        $pathField = $adapter->quoteIdentifier('path');

        /**
         * Decrease children count for all old FAQ Category parent Categories
         */
        $adapter->update(
            $table,
            ['children_count' => new Zend_Db_Expr('children_count - ' . $childrenCount)],
            ['category_id IN(?)' => $category->getParentIds()]
        );

        /**
         * Increase children count for new FAQ Category parents
         */
        $adapter->update(
            $table,
            ['children_count' => new Zend_Db_Expr('children_count + ' . $childrenCount)],
            ['category_id IN(?)' => $newParent->getPathIds()]
        );

        $position = $this->processPositions($category, $newParent, $afterCategoryId);
        $newPath = sprintf('%s/%s', $newParent->getPath(), $category->getId());
        $newLevel = $newParent->getLevel() + 1;
        $levelDisposition = $newLevel - $category->getLevel();

        /**
         * Update children nodes path
         */
        $adapter->update(
            $table,
            [
                'path' => new Zend_Db_Expr(
                    'REPLACE(' . $pathField . ',' . $adapter->quote(
                        $category->getPath() . '/'
                    ) . ', ' . $adapter->quote(
                        $newPath . '/'
                    ) . ')'
                ),
                'level' => new Zend_Db_Expr($levelField . ' + ' . $levelDisposition)
            ],
            [$pathField . ' LIKE ?' => $category->getPath() . '/%']
        );
        /**
         * Update moved FAQ Category data
         */
        $data = [
            'path' => $newPath,
            'level' => $newLevel,
            'position' => $position,
            'parent_id' => $newParent->getId(),
        ];
        $adapter->update($table, $data, ['category_id = ?' => $category->getId()]);

        /** Update FAQ Category object to new data */
        $category->addData($data);
        $category->unsetData('path_ids');

        return $this;
    }

    /**
     * @param CategoryModel $category
     * @param CategoryModel $newParent
     * @param int|null $afterCategoryId
     *
     * @return int|string
     * @throws LocalizedException
     */
    public function processPositions(
        CategoryModel $category,
        CategoryModel $newParent,
        $afterCategoryId
    ): int {
        $table = $this->getMainTable();
        $connect = $this->getConnection();
        /** Get old category position */
        $positionOld = $category->getPosition();
        /** Get new category position */
        if (empty($afterCategoryId)) {
            $positionNew = 1;
        } else {
            $select = $connect->select()->from($table, 'position')->where('category_id = :category_id');
            $positionNew = $connect->fetchOne($select, ['category_id' => $afterCategoryId]);
            if (!$positionNew) {
                $positionNew = 0;
            }
        }

        /** Update position when the item is moved */
        /** Move to other category parent */
        if ($category->getParentId() != $newParent->getId()) {
            if ($afterCategoryId == 0) {
                $positionNew = 0;
            }
            $positionNew++;
            // phpcs:disable Magento2.SQL.RawQuery
            $sql = "UPDATE `" . $table . "` SET `position`= (`position`-1) WHERE `parent_id`= "
                . $category->getParentId() . " AND `position` >= " . $positionOld;
            $connect->query($sql);
            $sql = "UPDATE `" . $table . "` SET `position`= (`position`+1) WHERE `parent_id`= " . $newParent->getId()
                . " AND `position` >= " . $positionNew;
            $connect->query($sql);
        } else {
            /** Move in the same parent */
            /** Move down */
            if ($positionNew > $positionOld) {
                $sql = "UPDATE `" . $table . "` SET `position`= (`position`-1) WHERE `parent_id`= "
                    . $newParent->getId() . " AND `position` <= " . $positionNew;
                $connect->query($sql);
                $sql = "UPDATE `" . $table . "` SET `position`= (`position`+1) WHERE `parent_id`= "
                    . $newParent->getId() . " AND `position` < " . $positionOld;
                $connect->query($sql);
            } else {
                /** Move up */
                $positionNew++;
                if (empty($afterCategoryId)) {
                    $positionNew = 1;
                }
                $sql = "UPDATE `" . $table . "` SET `position`= (`position`+1) WHERE `parent_id`= "
                    . $newParent->getId() . " AND `position` >= " . $positionNew;
                $connect->query($sql);
                $sql = "UPDATE `" . $table . "` SET `position`= (`position`-1) WHERE `parent_id`= "
                    . $newParent->getId() . " AND `position` > " . $positionOld;
                $connect->query($sql);
            }
        }

        return $positionNew;
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('faqs_category', 'category_id');
    }

    /**
     * Before save call back
     *
     * @param AbstractModel $object
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $currentDate = $this->date->date();
        $object->setUpdatedAt($currentDate);
        if ($object->isObjectNew()) {
            $object->setCreatedAt($currentDate);
        }

        /** @var CategoryModel $object */
        parent::_beforeSave($object);

        if (!$object->getChildrenCount()) {
            $object->setChildrenCount(0);
        }

        if ($object->isObjectNew()) {
            if ($object->getPosition() === null) {
                $object->setPosition($this->getMaxPosition($object->getPath()) + 1);
            }
            $path = explode('/', $object->getPath());
            $level = count($path) - ($object->getId() ? 1 : 0);
            $toUpdateChild = array_diff($path, [$object->getId()]);

            if (!$object->hasPosition()) {
                $object->setPosition($this->getMaxPosition(implode('/', $toUpdateChild)) + 1);
            }
            if (!$object->hasLevel()) {
                $object->setLevel($level);
            }
            if (!$object->hasParentId() && $level) {
                $object->setParentId($path[$level - 1]);
            }
            if (!$object->getId()) {
                $object->setPath($object->getPath() . '/');
            }

            $this->getConnection()->update(
                $this->getMainTable(),
                ['children_count' => 'children_count+1'],
                ['category_id IN(?)' => $toUpdateChild]
            );
        }

        // Extract translatable fields before save
        $storeData = [];
        foreach (CategoryModel::TRANSLATABLE_FIELDS as $field) {
            if ($object->hasData($field)) {
                $storeData[$field] = $object->getData($field);
                $object->unsetData($field);
            }
        }

        // Generate URL key if name is present in store data
        if (isset($storeData['name']) && empty($storeData['url_key'])) {
            $storeData['url_key'] = $this->helperData->generateUrlKey($this, $object, $storeData['name']);
        }

        $object->setData('_store_data', $storeData);

        return $this;
    }

    /**
     * @param int $categoryId
     *
     * @return string
     * @throws LocalizedException
     */
    public function getChildrenCount($categoryId)
    {
        $select = $this->getConnection()->select()->from(
            $this->getMainTable(),
            'children_count'
        )->where(
            'category_id = :category_id'
        );
        $bind = ['category_id' => $categoryId];

        return $this->getConnection()->fetchOne($select, $bind);
    }

    /**
     * @param string $path
     *
     * @return int|string
     */
    protected function getMaxPosition($path)
    {
        $adapter = $this->getConnection();
        $positionField = $adapter->quoteIdentifier('position');
        $level = count(explode('/', $path));
        $bind = ['c_level' => $level, 'c_path' => $path . '/%'];
        $select = $adapter->select()->from(
            $this->getTable('faqs_category'),
            'MAX(' . $positionField . ')'
        )->where(
            $adapter->quoteIdentifier('path') . ' LIKE :c_path'
        )->where(
            $adapter->quoteIdentifier('level') . ' = :c_level'
        );

        $position = $adapter->fetchOne($select, $bind);
        if (!$position) {
            $position = 0;
        }

        return $position;
    }

    /**
     * @param AbstractModel $object
     *
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function _afterSave(AbstractModel $object)
    {
        /** @var CategoryModel $object */
        if (substr($object->getPath(), -1) === '/') {
            $object->setPath($object->getPath() . $object->getId());
            $this->savePath($object);
        }

        // Save store-specific data
        $this->saveStoreData($object);

        // Only save FAQ relations for store_id = 0 to avoid duplicates
        if ($object->getStoreId() === 0) {
            $this->saveFaqRelation($object);
        }

        return parent::_afterSave($object);
    }

    /**
     * Save store-specific data
     *
     * @param CategoryModel $category
     * @return void
     * @throws LocalizedException
     */
    protected function saveStoreData(CategoryModel $category): void
    {
        $storeData = $category->getData('_store_data');
        if (empty($storeData)) {
            return;
        }

        $storeId = $category->getStoreId();
        $categoryId = $category->getId();
        $storeTable = $this->getTable('faqs_category_store');
        $connection = $this->getConnection();

        // Ensure store_id = 0 exists
        $defaultExists = $connection->fetchOne(
            $connection->select()
                ->from($storeTable, 'COUNT(*)')
                ->where('category_id = ?', $categoryId)
                ->where('store_id = ?', 0)
        );

        if (!$defaultExists) {
            $defaultData = ['category_id' => $categoryId, 'store_id' => 0];
            foreach (CategoryModel::TRANSLATABLE_FIELDS as $field) {
                $defaultData[$field] = $storeData[$field] ?? null;
            }
            $connection->insert($storeTable, $defaultData);
        }

        // Save for current store if not default
        if ($storeId > 0) {
            $storeData['category_id'] = $categoryId;
            $storeData['store_id'] = $storeId;

            $connection->insertOnDuplicate(
                $storeTable,
                $storeData,
                array_keys($storeData)
            );
        } else {
            // Update store_id = 0 with new data
            $connection->update(
                $storeTable,
                $storeData,
                ['category_id = ?' => $categoryId, 'store_id = ?' => 0]
            );
        }
    }

    /**
     * Load category by url_key from store table
     *
     * @param AbstractModel $object
     * @param string $value
     * @param string|null $field
     * @return $this
     */
    public function load(AbstractModel $object, $value, $field = null)
    {
        // If loading by url_key, search in faqs_category_store table first
        if ($field === 'url_key') {
            $storeId = $object->getStoreId();
            if ($storeId === null || $storeId === '') {
                $storeId = 0;
            }
            
            $connection = $this->getConnection();
            $storeTable = $this->getTable('faqs_category_store');
            
            // Try to find in current store
            $select = $connection->select()
                ->from($storeTable, ['category_id'])
                ->where('url_key = ?', $value)
                ->where('store_id = ?', $storeId)
                ->limit(1);
            
            $categoryId = $connection->fetchOne($select);
            
            // Fallback to default store if not found
            if (!$categoryId && $storeId > 0) {
                $select = $connection->select()
                    ->from($storeTable, ['category_id'])
                    ->where('url_key = ?', $value)
                    ->where('store_id = ?', 0)
                    ->limit(1);
                
                $categoryId = $connection->fetchOne($select);
            }
            
            if ($categoryId) {
                // Load by category_id from main table
                return parent::load($object, $categoryId, null);
            }
            
            // Not found
            return $this;
        }
        
        // Default load behavior
        return parent::load($object, $value, $field);
    }

    /**
     * Load store-specific data after loading main record
     *
     * @param AbstractModel $object
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function _afterLoad(AbstractModel $object)
    {
        /** @var CategoryModel $object */
        if ($object->getId()) {
            $storeId = $object->getStoreId();
            if ($storeId === null || $storeId === '') {
                $storeId = 0;
            }
            
            $storeTable = $this->getTable('faqs_category_store');
            $connection = $this->getConnection();

            // Try to load store-specific data
            $select = $connection->select()
                ->from($storeTable)
                ->where('category_id = ?', $object->getId())
                ->where('store_id = ?', $storeId);

            $storeData = $connection->fetchRow($select);

            // Fallback to store_id = 0 if not found
            if (!$storeData && $storeId > 0) {
                $select = $connection->select()
                    ->from($storeTable)
                    ->where('category_id = ?', $object->getId())
                    ->where('store_id = ?', 0);

                $storeData = $connection->fetchRow($select);
            }

            if ($storeData) {
                foreach (CategoryModel::TRANSLATABLE_FIELDS as $field) {
                    if (isset($storeData[$field])) {
                        $object->setData($field, $storeData[$field]);
                    }
                }
            }
        }

        return parent::_afterLoad($object);
    }

    /**
     * Update path field
     *
     * @param Object $object
     *
     * @return $this
     * @throws LocalizedException
     */
    public function savePath($object)
    {
        if ($object->getId()) {
            $this->getConnection()->update(
                $this->getMainTable(),
                ['path' => $object->getPath()],
                ['category_id = ?' => $object->getId()]
            );
            $object->unsetData('path_ids');
        }

        return $this;
    }

    /**
     * @param CategoryModel $category
     *
     * @return $this
     */
    public function saveFaqRelation(CategoryModel $category): self
    {
        $category->setIsChangedFaqList(false);
        $id = $category->getId();
        $faqs = $category->getFaqsData();
        if ($faqs === null) {
            return $this;
        }
        $oldFaqs = $category->getFaqsPosition();
        $insert = array_diff_key($faqs, $oldFaqs);
        $delete = array_diff_key($oldFaqs, $faqs);
        $update = array_intersect_key($faqs, $oldFaqs);
        $_update = [];
        foreach ($update as $key => $position) {
            if (isset($oldFaqs[$key]) && $oldFaqs[$key] != $position) {
                $_update[$key] = $position;
            }
        }
        $update = $_update;
        $adapter = $this->getConnection();
        if (!empty($delete)) {
            $condition = ['faq_id IN(?)' => array_keys($delete), 'category_id=?' => $id];
            $adapter->delete($this->categoryFaqTable, $condition);
        }
        if (!empty($insert)) {
            $data = [];
            foreach ($insert as $faqId => $position) {
                $data[] = [
                    'category_id' => (int)$id,
                    'faq_id' => (int)$faqId,
                    'position' => (int)$position
                ];
            }
            $adapter->insertMultiple($this->categoryFaqTable, $data);
        }
        if (!empty($update)) {
            foreach ($update as $faqId => $position) {
                $where = ['category_id = ?' => (int)$id, 'faq_id = ?' => (int)$faqId];
                $bind = ['position' => (int)$position];
                $adapter->update($this->categoryFaqTable, $bind, $where);
            }
        }
        if (!empty($insert) || !empty($delete)) {
            $faqIds = array_unique(array_merge(array_keys($insert), array_keys($delete)));
            $this->eventManager->dispatch(
                'faqs_category_change_faqs',
                ['category' => $category, 'faq_ids' => $faqIds]
            );
        }
        if (!empty($insert) || !empty($update) || !empty($delete)) {
            $category->setIsChangedFaqList(true);
            $faqIds = array_keys($insert + $delete + $update);
            $category->setAffectedFaqIds($faqIds);
        }

        return $this;
    }

    /**
     * @param CategoryModel $category
     *
     * @return array
     */
    public function getFaqsPosition(CategoryModel $category): array
    {
        $select = $this->getConnection()->select()->from(
            $this->categoryFaqTable,
            ['faq_id', 'position']
        )
            ->where(
                'category_id = :category_id'
            );
        $bind = ['category_id' => (int)$category->getId()];

        return $this->getConnection()->fetchPairs($select, $bind);
    }

    /**
     * @param AbstractModel $object
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _beforeDelete(AbstractModel $object)
    {
        parent::_beforeDelete($object);

        /**
         * Update children count for all parent Categories
         */
        $parentIds = $object->getParentIds();
        if ($parentIds) {
            $childDecrease = $object->getChildrenCount() + 1;
            // +1 is itself
            $data = ['children_count' => 'children_count - ' . $childDecrease];
            $where = ['category_id IN(?)' => $parentIds];
            $this->getConnection()->update($this->getMainTable(), $data, $where);
        }
        $this->deleteChildren($object);

        return $this;
    }

    /**
     * @param DataObject $object
     *
     * @return $this
     * @throws LocalizedException
     */
    public function deleteChildren(DataObject $object)
    {
        $adapter = $this->getConnection();
        $pathField = $adapter->quoteIdentifier('path');

        $select = $adapter->select()->from(
            $this->getMainTable(),
            ['category_id']
        )->where(
            $pathField . ' LIKE :c_path'
        );

        $childrenIds = $adapter->fetchCol($select, ['c_path' => $object->getPath() . '/%']);

        if (!empty($childrenIds)) {
            $adapter->delete($this->getMainTable(), ['category_id IN (?)' => $childrenIds]);
        }

        /**
         * Add deleted children ids to object
         * This data can be used in after delete event
         */
        $object->setDeletedChildrenIds($childrenIds);

        return $this;
    }
}
