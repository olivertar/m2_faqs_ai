<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory;

class Categories implements ResolverInterface
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        CollectionFactory $collectionFactory
    ) {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
    ) {
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        $parentId = $args['parent_id'] ?? null;

        $collection = $this->collectionFactory->create();
        $collection->setTranslationStoreId($storeId);
        $collection->addFieldToFilter('enabled', 1);
        
        // Filter by parent_id if provided
        if ($parentId !== null) {
            $collection->addFieldToFilter('parent_id', $parentId);
        }
        
        // Order by position
        $collection->setOrder('position', 'ASC');

        $data = [];
        foreach ($collection as $category) {
            $data[] = [
                'category_id' => (int)$category->getId(),
                'name' => $category->getData('name'),
                'description' => $category->getData('description'),
                'url_key' => $category->getData('url_key'),
                'position' => (int)$category->getData('position'),
                'level' => (int)$category->getData('level'),
                'parent_id' => (int)$category->getData('parent_id'),
                'model' => $category
            ];
        }

        return $data;
    }
}
