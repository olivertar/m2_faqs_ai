<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\ResourceModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Orangecat\Faqs\Model\Faq as FaqModel;

/**
 * FAQ Resource Model
 */
class Faq extends AbstractDb
{
    /**
     * @var ManagerInterface
     */
    private $eventManager;

    /**
     * @var string
     */
    private $faqCategoryTable;

    /**
     * @var string
     */
    private $faqProductTable;

    /**
     * @var string
     */
    private $faqStoreTable;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @param Context $context
     * @param ManagerInterface $eventManager
     * @param RequestInterface $request
     */
    public function __construct(
        Context $context,
        ManagerInterface $eventManager,
        RequestInterface $request
    ) {
        $this->eventManager = $eventManager;
        $this->request = $request;

        parent::__construct($context);

        $this->faqCategoryTable = $this->getTable('faqs_faq_category');
        $this->faqProductTable = $this->getTable('faqs_faq_product');
        $this->faqStoreTable = $this->getTable('faqs_faq_store');
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('faqs_faq', 'faq_id');
    }

    /**
     * Get FAQ question by ID from store table
     *
     * @param int $id
     * @param int $storeId
     * @return string
     * @throws LocalizedException
     */
    public function getFaqQuestionById($id, $storeId = 0)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->faqStoreTable, 'question')
            ->where('faq_id = :faq_id')
            ->where('store_id = :store_id');
        $binds = ['faq_id' => (int)$id, 'store_id' => (int)$storeId];

        return $connection->fetchOne($select, $binds);
    }

    /**
     * @param AbstractModel|FaqModel $object
     * @return $this
     * @throws LocalizedException
     */
    protected function _afterLoad(AbstractModel $object)
    {
        parent::_afterLoad($object);

        // Load store-specific data
        $faqId = (int)$object->getId();
        $storeId = $object->getStoreId();
        
        // Try to load data for specific store first, then fallback to store_id = 0
        $storeData = null;
        if ($storeId > 0) {
            $storeData = $this->getStoreData($faqId, $storeId);
        }
        
        // If no store-specific data found, load default (store_id = 0)
        if (!$storeData) {
            $storeData = $this->getStoreData($faqId, 0);
        }
        
        if ($storeData) {
            $object->addData($storeData);
        }

        return $this;
    }

    /**
     * @param AbstractModel|FaqModel $object
     * @return $this
     * @throws LocalizedException
     */
    protected function _beforeSave(AbstractModel $object)
    {
        // Store translatable data temporarily and remove from object
        // to prevent parent::save() from trying to save them to faqs_faq table
        $translatableData = [];
        foreach (FaqModel::TRANSLATABLE_FIELDS as $field) {
            if ($object->hasData($field)) {
                $translatableData[$field] = $object->getData($field);
                $object->unsetData($field);
            }
        }
        
        // Store in a temporary place so _afterSave can access it
        if (!empty($translatableData)) {
            $object->setData('_translatable_data_tmp', $translatableData);
        }
        
        return $this;
    }

    /**
     * @param AbstractModel|FaqModel $object
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function _afterSave(AbstractModel $object)
    {
        // Only save category/product relations in "All Store Views"
        // In specific stores, we only update translatable content
        $storeId = $object->getStoreId();
        if ($storeId === 0) {
            $this->saveCategoryRelation($object);
            $this->saveProductRelation($object);
        }
        
        $this->saveStoreData($object);

        return parent::_afterSave($object);
    }

    /**
     * Save FAQ category relations
     *
     * @param FaqModel $faq
     * @return $this
     * @throws LocalizedException
     */
    public function saveCategoryRelation(FaqModel $faq)
    {
        $faq->setIsChangedCategoryList(false);
        $id = $faq->getId();
        $categories = $faq->getCategoriesIds();
        $oldCategoryIds = $faq->getCategoryIds();

        if ($categories === null) {
            return $this;
        }

        $insert = array_diff($categories, $oldCategoryIds);
        $delete = array_diff($oldCategoryIds, $categories);
        $connection = $this->getConnection();

        if (!empty($delete)) {
            $condition = ['category_id IN(?)' => $delete, 'faq_id=?' => $id];
            $connection->delete($this->faqCategoryTable, $condition);
        }

        if (!empty($insert)) {
            $data = [];
            foreach ($insert as $categoryId) {
                $data[] = [
                    'faq_id' => (int)$id,
                    'category_id' => (int)$categoryId,
                    'position' => 1
                ];
            }
            $connection->insertMultiple($this->faqCategoryTable, $data);
        }

        if (!empty($insert) || !empty($delete)) {
            $categoryIds = array_unique(array_merge(array_keys($insert), array_keys($delete)));
            $this->eventManager->dispatch(
                'faqs_faq_change_categories',
                ['faq' => $faq, 'category_ids' => $categoryIds]
            );

            $faq->setIsChangedCategoryList(true);
            $categoryIds = array_keys($insert + $delete);
            $faq->setAffectedCategoryIds($categoryIds);
        }

        return $this;
    }

    /**
     * Get category IDs for FAQ
     *
     * @param FaqModel $faq
     * @return array
     */
    public function getCategoryIds(FaqModel $faq)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->faqCategoryTable, 'category_id')
            ->where('faq_id = ?', (int)$faq->getId());

        return $connection->fetchCol($select);
    }

    /**
     * Save FAQ product relations
     *
     * @param FaqModel $faq
     * @return $this
     */
    public function saveProductRelation(FaqModel $faq)
    {
        $faq->setIsChangedProductList(false);
        $id = $faq->getId();
        $products = $faq->getProductsData();
        $oldProducts = $faq->getProductsPosition();
        $connection = $this->getConnection();

        if ($products === null && $this->request->getActionName() === 'save') {
            foreach (array_keys($oldProducts) as $value) {
                $condition = ['entity_id =?' => (int)$value, 'faq_id=?' => (int)$id];
                $connection->delete($this->faqProductTable, $condition);
            }
            return $this;
        }

        if (is_array($products)) {
            $insert = array_diff_key($products, $oldProducts);
            $delete = array_diff_key($oldProducts, $products);
            $update = $this->getProductsToUpdate($products, $oldProducts);

            $this->deleteProductRelations($delete, (int)$id, $connection);
            $this->insertProductRelations($insert, (int)$id, $connection);
            $this->updateProductRelations($update, (int)$id, $connection);

            $this->processProductRelationChanges($faq, $insert, $update, $delete);
        }

        return $this;
    }

    /**
     * Get products position
     *
     * @param FaqModel $faq
     * @return array
     */
    public function getProductsPosition(FaqModel $faq)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->faqProductTable, ['entity_id', 'position'])
            ->where('faq_id = :faq_id');
        $bind = ['faq_id' => (int)$faq->getId()];

        return $connection->fetchPairs($select, $bind);
    }

    /**
     * Get products that need to be updated
     *
     * @param array $products
     * @param array $oldProducts
     * @return array
     */
    private function getProductsToUpdate(array $products, array $oldProducts): array
    {
        $update = array_intersect_key($products, $oldProducts);
        $result = [];

        foreach ($update as $key => $settings) {
            if (isset($oldProducts[$key]) && $oldProducts[$key] != $settings['position']) {
                $result[$key] = $settings;
            }
        }

        return $result;
    }

    /**
     * Delete product relations
     *
     * @param array $delete
     * @param int $id
     * @param \Magento\Framework\DB\Adapter\AdapterInterface $connection
     * @return void
     */
    private function deleteProductRelations(array $delete, int $id, $connection): void
    {
        if (!empty($delete)) {
            foreach (array_keys($delete) as $value) {
                $condition = ['entity_id =?' => (int)$value, 'faq_id=?' => (int)$id];
                $connection->delete($this->faqProductTable, $condition);
            }
        }
    }

    /**
     * Insert product relations
     *
     * @param array $insert
     * @param int $id
     * @param \Magento\Framework\DB\Adapter\AdapterInterface $connection
     * @return void
     */
    private function insertProductRelations(array $insert, int $id, $connection): void
    {
        if (!empty($insert)) {
            $data = [];
            foreach ($insert as $entityId => $position) {
                $data[] = [
                    'faq_id' => (int)$id,
                    'entity_id' => (int)$entityId,
                    'position' => (int)$position['position']
                ];
            }
            $connection->insertMultiple($this->faqProductTable, $data);
        }
    }

    /**
     * Update product relations
     *
     * @param array $update
     * @param int $id
     * @param \Magento\Framework\DB\Adapter\AdapterInterface $connection
     * @return void
     */
    private function updateProductRelations(array $update, int $id, $connection): void
    {
        if (!empty($update)) {
            foreach ($update as $entityId => $position) {
                $where = ['faq_id = ?' => (int)$id, 'entity_id = ?' => (int)$entityId];
                $bind = ['position' => (int)$position['position']];
                $connection->update($this->faqProductTable, $bind, $where);
            }
        }
    }

    /**
     * Process product relation changes
     *
     * @param FaqModel $faq
     * @param array $insert
     * @param array $update
     * @param array $delete
     * @return void
     */
    private function processProductRelationChanges(FaqModel $faq, array $insert, array $update, array $delete): void
    {
        if (!empty($insert) || !empty($delete)) {
            $entityIds = array_unique(array_merge(array_keys($insert), array_keys($delete)));
            $this->eventManager->dispatch(
                'faqs_faq_change_products',
                ['faq' => $faq, 'entity_ids' => $entityIds]
            );
        }

        if (!empty($insert) || !empty($update) || !empty($delete)) {
            $faq->setIsChangedProductList(true);
            $entityIds = array_keys($insert + $delete + $update);
            $faq->setAffectedEntityIds($entityIds);
        }
    }

    /**
     * Get store-specific data for FAQ
     *
     * @param int $faqId
     * @param int $storeId
     * @return array|false
     */
    public function getStoreData(int $faqId, int $storeId)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->faqStoreTable)
            ->where('faq_id = ?', $faqId)
            ->where('store_id = ?', $storeId);

        return $connection->fetchRow($select);
    }

    /**
     * Save store-specific data for FAQ
     *
     * @param FaqModel $faq
     * @return $this
     */
    public function saveStoreData(FaqModel $faq)
    {
        $storeId = $faq->getStoreId();
        $connection = $this->getConnection();
        $data = [];

        // First, restore translatable data from temp storage (if it exists)
        if ($faq->hasData('_translatable_data_tmp')) {
            $translatableData = $faq->getData('_translatable_data_tmp');
            foreach ($translatableData as $field => $value) {
                $data[$field] = $value;
            }
            // Clean up temp data
            $faq->unsetData('_translatable_data_tmp');
        } else {
            // Fallback: check if translatable fields exist directly in object
            foreach (FaqModel::TRANSLATABLE_FIELDS as $field) {
                if ($faq->hasData($field)) {
                    $data[$field] = $faq->getData($field);
                }
            }
        }

        if (empty($data)) {
            return $this;
        }

        $faqId = (int)$faq->getId();
        
        // ALWAYS ensure default store (store_id=0) exists as fallback
        $defaultStoreData = $this->getStoreData($faqId, 0);
        if (!$defaultStoreData) {
            // Create default store entry first
            $defaultData = $data;
            $defaultData['faq_id'] = $faqId;
            $defaultData['store_id'] = 0;
            $connection->insert($this->faqStoreTable, $defaultData);
        }
        
        // If saving to a specific store (not default), save/update that record too
        if ($storeId > 0) {
            $data['faq_id'] = $faqId;
            $data['store_id'] = $storeId;
            
            $existingData = $this->getStoreData($faqId, $storeId);
            
            if ($existingData) {
                // Update existing store-specific record
                $where = [
                    'faq_id = ?' => $faqId,
                    'store_id = ?' => $storeId
                ];
                $connection->update($this->faqStoreTable, $data, $where);
            } else {
                // Insert new store-specific record
                $connection->insert($this->faqStoreTable, $data);
            }
        } elseif ($defaultStoreData) {
            // If saving to default store (store_id=0) and it already exists, update it
            $data['faq_id'] = $faqId;
            $data['store_id'] = 0;
            $where = [
                'faq_id = ?' => $faqId,
                'store_id = ?' => 0
            ];
            $connection->update($this->faqStoreTable, $data, $where);
        }

        return $this;
    }

    /**
     * Delete store-specific data for FAQ
     *
     * @param int $faqId
     * @param int|null $storeId If null, delete all store data for FAQ
     * @return $this
     */
    public function deleteStoreData(int $faqId, ?int $storeId = null)
    {
        $connection = $this->getConnection();
        $where = ['faq_id = ?' => $faqId];

        if ($storeId !== null) {
            $where['store_id = ?'] = $storeId;
        }

        $connection->delete($this->faqStoreTable, $where);

        return $this;
    }
}
