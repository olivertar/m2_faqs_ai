<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model;

use Exception;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq\Collection;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory;

class Category extends AbstractModel
{
    public const CACHE_TAG = 'faqs_category';
    private const DEFAULT_STORE_ID = '1';
    private const DEFAULT_ENABLED = '1';
    private const FAQ_CATEGORY_TABLE = 'faqs_faq_category';

    public const TRANSLATABLE_FIELDS = [
        'name',
        'url_key',
        'description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'meta_robots'
    ];

    protected string $eventPrefix = 'faqs_category';
    protected string $cacheTag = self::CACHE_TAG;

    private ?Collection $faqCollection = null;
    private ?int $storeId = null;

    public function __construct(
        Context $context,
        Registry $registry,
        private readonly CategoryFactory $categoryFactory,
        private readonly CollectionFactory $faqCollectionFactory,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    protected function _construct(): void
    {
        $this->_init(ResourceModel\Category::class);
    }

    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    public function getDefaultValues(): array
    {
        return [
            'enabled' => self::DEFAULT_ENABLED
        ];
    }

    public function setStoreId(int $storeId): self
    {
        $this->storeId = $storeId;
        return $this;
    }

    public function getStoreId(): int
    {
        if ($this->storeId === null) {
            return 0;
        }
        return $this->storeId;
    }

    public function getParentIds(): array
    {
        return array_diff($this->getPathIds(), [$this->getId()]);
    }

    public function getPathIds(): array
    {
        $ids = $this->getData('path_ids');
        if ($ids === null) {
            $ids = explode('/', (string)$this->getPath());
            $this->setData('path_ids', $ids);
        }
        return $ids;
    }

    public function move(int $parentId, int $afterCategoryId): self
    {
        $parent = $this->validateMoveOperation($parentId);
        $eventParams = $this->prepareEventParams($parent, $parentId);

        return $this->executeMove($parent, $afterCategoryId, $eventParams);
    }

    private function validateMoveOperation(int $parentId): Category
    {
        try {
            $parent = $this->categoryFactory->create()->load($parentId);
        } catch (NoSuchEntityException $e) {
            throw new LocalizedException(
                __('Cannot move the FAQ Category: parent category not found.'),
                $e
            );
        }

        if (!$this->getId()) {
            throw new LocalizedException(
                __('Cannot move the FAQ Category: category not found.')
            );
        }

        if ($parent->getId() == $this->getId()) {
            throw new LocalizedException(
                __('Cannot move the FAQ Category: parent matches child category.')
            );
        }

        return $parent;
    }

    private function prepareEventParams(Category $parent, int $parentId): array
    {
        return [
            $this->_eventObject => $this,
            'parent' => $parent,
            'category_id' => $this->getId(),
            'prev_parent_id' => $this->getParentId(),
            'parent_id' => $parentId,
        ];
    }

    public function executeMove(Category $parent, int $afterCategoryId, array $eventParams): self
    {
        $this->setMovedCategoryId($this->getId());
        $oldParentId = $this->getParentId();
        $this->_getResource()->beginTransaction();
        try {
            $this->_eventManager->dispatch($this->eventPrefix . '_move_before', $eventParams);
            $this->getResource()->changeParent($this, $parent, $afterCategoryId);
            $this->_eventManager->dispatch($this->eventPrefix . '_move_after', $eventParams);
            $this->_getResource()->commit();
            $this->setAffectedCategoryIds([$this->getId(), $oldParentId, $parent->getId()]);
        } catch (Exception $e) {
            $this->_getResource()->rollBack();
            throw $e;
        }

        $this->_eventManager->dispatch($this->eventPrefix . '_move', $eventParams);
        $this->_cacheManager->clean([self::CACHE_TAG]);

        return $this;
    }

    public function getFaqsPosition(): array
    {
        if (!$this->getId()) {
            return [];
        }

        $array = $this->getData('faqs_position');
        if ($array === null) {
            $array = $this->getResource()->getFaqsPosition($this);
            $this->setData('faqs_position', $array);
        }
        return $array;
    }

    public function getSelectedFaqsCollection(): Collection
    {
        if (!$this->faqCollection) {
            $this->faqCollection = $this->faqCollectionFactory->create()
                ->join(
                    ['cat' => $this->getResource()->getTable(self::FAQ_CATEGORY_TABLE)],
                    'main_table.faq_id=cat.faq_id AND cat.category_id=' . (int)$this->getId(),
                    ['position']
                )
                ->setOrder('faq_id', 'DESC');
        }
        return $this->faqCollection;
    }
}
