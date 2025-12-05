<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Resolver\Category;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory;

class Children implements ResolverInterface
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
        if (!isset($value['category_id'])) {
            return [];
        }

        $parentCategoryId = (int)$value['category_id'];
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();

        $collection = $this->collectionFactory->create();
        $collection->setTranslationStoreId($storeId);
        $collection->addFieldToFilter('enabled', 1);
        $collection->addFieldToFilter('parent_id', $parentCategoryId);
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
