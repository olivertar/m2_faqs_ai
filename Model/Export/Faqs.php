<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Export;

use Magento\ImportExport\Model\Export\AbstractEntity;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\ImportExport\Model\Export\Factory as ExportFactory;
use Magento\ImportExport\Model\ResourceModel\CollectionByPagesIteratorFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Eav\Model\Entity\AttributeFactory;
use Magento\Framework\Data\Collection;

/**
 * FAQ Export Model
 */
class Faqs extends AbstractEntity
{
    /**
     * Entity code
     */
    public const ENTITY_CODE = 'faqs';

    /**
     * FAQ table name
     */
    public const TABLE_FAQS = 'faqs_faq';

    /**
     * FAQ product relation table name
     */
    public const TABLE_PRODUCTS = 'faqs_faq_product';

    /**
     * FAQ store table name
     */
    public const TABLE_STORE = 'faqs_faq_store';

    /**
     * Permanent entity columns
     *
     * @var string[]
     */
    protected $_permanentAttributes = ['faq_id'];

    /**
     * @var ResourceConnection
     */
    protected $resource;

    /**
     * @var ProductCollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * @var AttributeFactory
     */
    protected $attributeFactory;

    /**
     * @var ExportFactory
     */
    protected $_collectionFactory;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param ExportFactory $collectionFactory
     * @param CollectionByPagesIteratorFactory $resourceColFactory
     * @param ResourceConnection $resource
     * @param ProductCollectionFactory $productCollectionFactory
     * @param AttributeFactory $attributeFactory
     * @param array $data
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        ExportFactory $collectionFactory,
        CollectionByPagesIteratorFactory $resourceColFactory,
        ResourceConnection $resource,
        ProductCollectionFactory $productCollectionFactory,
        AttributeFactory $attributeFactory,
        array $data = []
    ) {
        $this->resource = $resource;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->attributeFactory = $attributeFactory;
        $this->_collectionFactory = $collectionFactory;
        parent::__construct($scopeConfig, $storeManager, $collectionFactory, $resourceColFactory, $data);
    }

    /**
     * Export process
     *
     * @return string
     */
    public function export()
    {
        $writer = $this->getWriter();
        $writer->setHeaderCols($this->_getHeaderColumns());

        $connection = $this->resource->getConnection();
        $faqTable = $this->resource->getTableName('faqs_faq');
        $storeTable = $this->resource->getTableName('faqs_faq_store');
        $productTable = $this->resource->getTableName('faqs_faq_product');

        // Get all FAQs with their store-specific data
        $select = $connection->select()
            ->from(['main' => $faqTable], [
                'faq_id',
                'enabled',
                'pdp',
                'in_feed'
            ])
            ->joinLeft(
                ['store' => $storeTable],
                'main.faq_id = store.faq_id',
                ['store_id', 'question', 'answer']
            )
            ->order('main.faq_id ASC')
            ->order('store.store_id ASC');

        $faqs = $connection->fetchAll($select);

        // Get product SKUs for each FAQ
        $productSelect = $connection->select()
            ->from(['fp' => $productTable], ['faq_id'])
            ->joinLeft(
                ['cpe' => $this->resource->getTableName('catalog_product_entity')],
                'fp.entity_id = cpe.entity_id',
                ['sku']
            )
            ->order('fp.faq_id ASC')
            ->order('fp.position ASC');

        $productData = $connection->fetchAll($productSelect);

        // Group SKUs by FAQ ID
        $faqSkus = [];
        foreach ($productData as $product) {
            $faqId = $product['faq_id'];
            if (!isset($faqSkus[$faqId])) {
                $faqSkus[$faqId] = [];
            }
            if (!empty($product['sku'])) {
                $faqSkus[$faqId][] = $product['sku'];
            }
        }

        // Write rows - one per store
        foreach ($faqs as $faq) {
            $faqId = $faq['faq_id'];
            $skus = isset($faqSkus[$faqId]) ? implode(',', $faqSkus[$faqId]) : '';

            $row = [
                'faq_id' => $faqId,
                'store_id' => $faq['store_id'] ?? '0',
                'enabled' => $faq['enabled'],
                'pdp' => $faq['pdp'],
                'in_feed' => $faq['in_feed'],
                'question' => $faq['question'] ?? '',
                'answer' => $faq['answer'] ?? '',
                'skus' => $skus
            ];

            $exportRow = [];
            foreach ($this->_getHeaderColumns() as $col) {
                $exportRow[$col] = $row[$col] ?? '';
            }
            $writer->writeRow($exportRow);
        }

        return $writer->getContents();
    }

    /**
     * Get header columns
     *
     * @return array
     */
    protected function _getHeaderColumns()
    {
        return $this->_getExportAttributeCodes();
    }

    /**
     * Get attribute collection
     *
     * @return Collection
     */
    public function getAttributeCollection()
    {
        /** @var Collection $collection */
        $collection = $this->_collectionFactory->create(Collection::class);

        $attributes = [
            'faq_id' => 'int',
            'store_id' => 'int',
            'enabled' => 'int',
            'pdp' => 'int',
            'in_feed' => 'int',
            'question' => 'varchar',
            'answer' => 'varchar',
            'skus' => 'varchar'
        ];

        foreach ($attributes as $code => $type) {
            $attribute = $this->attributeFactory->create();
            $attribute->setId($code);
            $attribute->setAttributeCode($code);
            $attribute->setBackendType($type);
            $attribute->setDefaultFrontendLabel($code);
            $collection->addItem($attribute);
        }

        return $collection;
    }

    /**
     * Entity type code getter
     *
     * @return string
     */
    public function getEntityTypeCode()
    {
        return self::ENTITY_CODE;
    }

    /**
     * Get entity collection
     *
     * @return \Magento\Framework\Data\Collection\AbstractDb
     */
    protected function _getEntityCollection()
    {
        // Not used in this custom implementation
        return null;
    }

    /**
     * Export one item
     *
     * @param \Magento\Framework\Model\AbstractModel $item
     * @return void
     */
    public function exportItem($item)
    {
        // Not used in this custom implementation
    }
}
