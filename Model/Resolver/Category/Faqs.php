<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Resolver\Category;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory;

class Faqs implements ResolverInterface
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

        $categoryId = (int)$value['category_id'];
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();

        $collection = $this->collectionFactory->create();
        $collection->addCategoryFilter($categoryId);
        $collection->addStoreData($storeId);
        $collection->addFieldToFilter('enabled', 1);
        
        // Sort by position from the pivot table
        $collection->getSelect()->order('faq_category.position ASC');

        $data = [];
        foreach ($collection as $faq) {
            $data[] = [
                'faq_id' => (int)$faq->getId(),
                'question' => $faq->getQuestion(),
                'answer' => $faq->getAnswer(),
                'position' => (int)$faq->getData('position')
            ];
        }

        return $data;
    }
}
