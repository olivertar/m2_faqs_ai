<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Import;

use Exception;
use Magento\Framework\App\ResourceConnection;
use Magento\Eav\Model\Config;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Json\Helper\Data as JsonHelper;
use Magento\ImportExport\Helper\Data as ImportHelper;
use Magento\ImportExport\Model\Import;
use Magento\ImportExport\Model\Import\Entity\AbstractEntity;
use Magento\ImportExport\Model\Import\ErrorProcessing\ProcessingErrorAggregatorInterface;
use Magento\Framework\Stdlib\StringUtils;
use Magento\ImportExport\Model\ResourceModel\Helper;
use Magento\ImportExport\Model\ResourceModel\Import\Data;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * FAQ Import Model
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
     * Entity ID column name
     */
    public const ENTITY_ID_COLUMN = 'faq_id';

    /**
     * @var bool
     */
    protected $needColumnCheck = true;

    /**
     * @var bool
     */
    protected $logInHistory = true;

    /**
     * @var array
     */
    protected $_permanentAttributes = [
        'faq_id'
    ];

    /**
     * @var array
     */
    protected $validColumnNames = [
        'faq_id',
        'store_ids',
        'store_id',
        'enabled',
        'pdp',
        'in_feed',
        'question',
        'answer',
        'skus'
    ];

    /**
     * @var AdapterInterface
     */
    protected $connection;

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @var CollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var DateTime
     */
    private $date;

    /**
     * @param JsonHelper $jsonHelper
     * @param ImportHelper $importExportData
     * @param Data $importData
     * @param Config $config
     * @param ResourceConnection $resource
     * @param Helper $resourceHelper
     * @param ProcessingErrorAggregatorInterface $errorAggregator
     * @param StringUtils $string
     * @param CollectionFactory $productCollection
     * @param DateTime $date
     */
    public function __construct(
        JsonHelper $jsonHelper,
        ImportHelper $importExportData,
        Data $importData,
        Config $config,
        ResourceConnection $resource,
        Helper $resourceHelper,
        ProcessingErrorAggregatorInterface $errorAggregator,
        StringUtils $string,
        CollectionFactory $productCollection,
        DateTime $date
    ) {
        $this->jsonHelper = $jsonHelper;
        $this->_importExportData = $importExportData;
        $this->_resourceHelper = $resourceHelper;
        $this->_dataSourceModel = $importData;
        $this->string = $string;
        $this->errorAggregator = $errorAggregator;

        $this->resource = $resource;
        $this->connection = $resource->getConnection(ResourceConnection::DEFAULT_CONNECTION);
        $this->_connection = $this->connection;
        $this->productCollectionFactory = $productCollection;
        $this->date = $date;

        $this->initMessageTemplates();
        
        foreach ($this->errorMessageTemplates as $errorCode => $message) {
            $this->getErrorAggregator()->addErrorMessageTemplate($errorCode, $message);
        }
    }

    /**
     * Get entity type code
     *
     * @return string
     */
    public function getEntityTypeCode(): string
    {
        return static::ENTITY_CODE;
    }

    /**
     * Get available columns
     *
     * @return array
     */
    public function getValidColumnNames(): array
    {
        return $this->validColumnNames;
    }

    /**
     * Validate data row
     *
     * @param array $rowData
     * @param int $rowNum
     * @return bool
     */
    public function validateRow(array $rowData, $rowNum): bool
    {
        if (isset($this->_validatedRows[$rowNum])) {
            return !$this->getErrorAggregator()->isRowInvalid($rowNum);
        }

        if (empty($rowData['question'])) {
            $this->addRowError('QuestionIsRequired', $rowNum);
        }

        if (empty($rowData['answer'])) {
            $this->addRowError('AnswerIsRequired', $rowNum);
        }

        $this->_validatedRows[$rowNum] = true;

        return !$this->getErrorAggregator()->isRowInvalid($rowNum);
    }

    /**
     * Initialize error message templates
     *
     * @return void
     */
    private function initMessageTemplates(): void
    {
        $this->addMessageTemplate(
            'QuestionIsRequired',
            __('The question cannot be empty.')
        );
        $this->addMessageTemplate(
            'AnswerIsRequired',
            __('The answer cannot be empty.')
        );
    }

    /**
     * Import data
     *
     * @return bool
     * @throws Exception
     */
    protected function _importData(): bool
    {
        switch ($this->getBehavior()) {
            case Import::BEHAVIOR_DELETE:
                $this->deleteEntity();
                break;
            case Import::BEHAVIOR_REPLACE:
            case Import::BEHAVIOR_APPEND:
                $this->saveAndReplaceEntity();
                break;
        }

        return true;
    }

    /**
     * Delete entities
     *
     * @return bool
     */
    private function deleteEntity(): bool
    {
        $rows = [];
        while ($bunch = $this->_dataSourceModel->getNextBunch()) {
            foreach ($bunch as $rowNum => $rowData) {
                if ($this->validateRow($rowData, $rowNum)
                    && !$this->getErrorAggregator()->isRowInvalid($rowNum)
                ) {
                    $rows[] = $rowData[static::ENTITY_ID_COLUMN];
                }

                if ($this->getErrorAggregator()->hasToBeTerminated()) {
                    $this->getErrorAggregator()->addRowToSkip($rowNum);
                }
            }
        }

        return !empty($rows) && $this->deleteEntityFinish(array_unique($rows));
    }

    /**
     * Save and replace entities
     *
     * @return void
     */
    private function saveAndReplaceEntity(): void
    {
        $behavior = $this->getBehavior();
        $rows = [];

        while ($bunch = $this->_dataSourceModel->getNextBunch()) {
            $entityList = [];

            foreach ($bunch as $rowNum => $row) {
                if (!$this->validateRow($row, $rowNum)
                    || $this->getErrorAggregator()->hasToBeTerminated()
                ) {
                    $this->getErrorAggregator()->addRowToSkip($rowNum);
                    continue;
                }

                $rowId = $row[static::ENTITY_ID_COLUMN];
                $rows[] = $rowId;
                $columnValues = array_intersect_key($row, array_flip($this->getAvailableColumns()));
                $entityList[$rowId][] = $columnValues;

                $this->countItemsCreated += (int)!isset($row[static::ENTITY_ID_COLUMN]);
                $this->countItemsUpdated += (int)isset($row[static::ENTITY_ID_COLUMN]);
            }

            if ($behavior === Import::BEHAVIOR_REPLACE) {
                if ($rows && $this->deleteEntityFinish(array_unique($rows))) {
                    $this->saveEntityFinish($entityList);
                }
            } elseif ($behavior === Import::BEHAVIOR_APPEND) {
                $this->saveEntityFinish($entityList);
            }
        }
    }

    /**
     * Save entities
     *
     * @param array $entityData
     * @return bool
     */
    private function saveEntityFinish(array $entityData): bool
    {
        if (empty($entityData)) {
            return false;
        }

        $faqTable = $this->connection->getTableName(static::TABLE_FAQS);
        $storeTable = $this->connection->getTableName(static::TABLE_STORE);
        $productTable = $this->connection->getTableName(static::TABLE_PRODUCTS);
        $relationRows = [];
        $storeRows = [];
        $faqIdsToClearRelations = [];
        $date = $this->date->date();

        $columns = array_diff($this->getAvailableColumns(), ['skus', 'store_ids', 'store_id', 'question', 'answer']);
        $columns[] = 'updated_at';

        foreach ($entityData as $entityRows) {
            foreach ($entityRows as $row) {
                $hasSkus = array_key_exists('skus', $row);
                $skus = $row['skus'] ?? null;
                $storeIds = $row['store_ids'] ?? ($row['store_id'] ?? '0');
                $question = $row['question'] ?? null;
                $answer = $row['answer'] ?? null;

                // Remove non-main-table columns
                unset($row['skus'], $row['store_ids'], $row['store_id'], $row['question'], $row['answer']);
                
                $row['updated_at'] = $date;

                if (!empty($row['faq_id'])) {
                    $this->connection->insertOnDuplicate($faqTable, $row, $columns);
                    $faqId = $row['faq_id'];
                } else {
                    $row['created_at'] = $date;
                    $this->connection->insert($faqTable, $row);
                    $faqId = $this->connection->lastInsertId();
                }

                if ($hasSkus) {
                    $faqIdsToClearRelations[] = $faqId;
                }

                // Handle Store Views
                $storeIdArray = explode(',', (string)$storeIds);
                foreach ($storeIdArray as $storeId) {
                    $storeRows[] = [
                        'faq_id' => $faqId,
                        'store_id' => (int)$storeId,
                        'question' => $question,
                        'answer' => $answer
                    ];
                }

                if (!empty($skus)) {
                    $skuArray = array_map('trim', explode(',', $skus));
                    $productIds = $this->getProductIdsBySkus($skus);
                    
                    $position = 1;
                    foreach ($skuArray as $sku) {
                        if (isset($productIds[$sku])) {
                            $relationRows[] = [
                                'faq_id' => $faqId,
                                'entity_id' => $productIds[$sku],
                                'position' => $position
                            ];
                            $position++;
                        }
                    }
                }
            }
        }

        if (!empty($storeRows)) {
            $this->connection->insertOnDuplicate(
                $storeTable,
                $storeRows,
                ['question', 'answer']
            );
        }

        if (!empty($faqIdsToClearRelations)) {
            $this->connection->delete(
                $productTable,
                $this->connection->quoteInto('faq_id IN (?)', array_unique($faqIdsToClearRelations))
            );
        }

        if (!empty($relationRows)) {
            $this->connection->insertOnDuplicate(
                $productTable,
                $relationRows,
                ['faq_id', 'entity_id', 'position']
            );
        }

        return true;
    }

    /**
     * Get product IDs by SKUs
     *
     * @param string $skuString
     * @return array
     */
    public function getProductIdsBySkus(string $skuString): array
    {
        $skuArray = array_map('trim', explode(',', $skuString));

        /** @var \Magento\Catalog\Model\ResourceModel\Product\Collection $collection */
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect('sku')
            ->addFieldToFilter('sku', ['in' => $skuArray]);

        $result = [];
        foreach ($collection as $product) {
            $result[$product->getSku()] = (int)$product->getId();
        }

        return $result;
    }

    /**
     * Delete entities
     *
     * @param array $entityIds
     * @return bool
     */
    private function deleteEntityFinish(array $entityIds): bool
    {
        if (empty($entityIds)) {
            return false;
        }

        try {
            $this->countItemsDeleted += $this->connection->delete(
                $this->connection->getTableName(static::TABLE_FAQS),
                $this->connection->quoteInto(static::ENTITY_ID_COLUMN . ' IN (?)', $entityIds)
            );
            return true;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Get available columns
     *
     * @return array
     */
    private function getAvailableColumns(): array
    {
        return $this->validColumnNames;
    }
}
