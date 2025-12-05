<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Resolver\Product;

use Magento\Catalog\Api\Data\ProductInterface;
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
        if (!isset($value['model'])) {
            return [];
        }

        /** @var ProductInterface $product */
        $product = $value['model'];
        $productId = (int)$product->getId();

        if (!$productId) {
            return [];
        }

        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        $type = $args['type'] ?? 'ALL';

        $collection = $this->collectionFactory->create();
        $collection->addProductFilter($productId);
        $collection->addStoreData($storeId);
        $collection->addFieldToFilter('enabled', 1);
        
        // Apply type filter
        switch ($type) {
            case 'PDP':
                $collection->addFieldToFilter('pdp', 1);
                break;
            case 'FEED':
                $collection->addFieldToFilter('in_feed', 1);
                break;
            // ALL: no additional filter, just enabled
        }
        
        // Sort by position from the pivot table
        $collection->getSelect()->order('faq_product.position ASC');

        $data = [];
        foreach ($collection as $faq) {
            $data[] = [
                'faq_id' => (int)$faq->getId(),
                'question' => $faq->getQuestion(),
                'answer' => $faq->getAnswer(),
                'position' => (int)$faq->getData('position'),
                'pdp' => (bool)$faq->getData('pdp'),
                'in_feed' => (bool)$faq->getData('in_feed')
            ];
        }

        return $data;
    }
}

