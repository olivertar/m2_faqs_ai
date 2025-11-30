<?php
declare(strict_types=1);

namespace Orangecat\Faqs\Ui\Component\Faq\Form\Categories;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Framework\Data\OptionSourceInterface;
use Orangecat\Faqs\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;

/**
 * Options tree for "Categories" field
 */
class Options implements OptionSourceInterface
{
    /**
     * @var CategoryCollectionFactory
     */
    private $categoryCollectionFactory;

    /**
     * @var array|null
     */
    private $categoriesTree;

    /**
     * Constructor
     *
     * @param CategoryCollectionFactory $categoryCollectionFactory
     */
    public function __construct(CategoryCollectionFactory $categoryCollectionFactory)
    {
        $this->categoryCollectionFactory = $categoryCollectionFactory;
    }

    /**
     * Return array of options as value-label pairs
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return $this->getCategoriesTree();
    }

    /**
     * Retrieve categories tree
     *
     * @return array
     */
    public function getCategoriesTree(): array
    {
        if ($this->categoriesTree === null) {
            /** @var Collection $collection */
            $collection = $this->categoryCollectionFactory->create();

            $categoryById = [
                Category::TREE_ROOT_ID => [
                    'value' => Category::TREE_ROOT_ID,
                    'optgroup' => []
                ],
            ];

            /** @var Category $category */
            foreach ($collection as $category) {
                $categoryId = $category->getId();
                $parentId = $category->getParentId();

                foreach ([$categoryId, $parentId] as $id) {
                    if (!isset($categoryById[$id])) {
                        $categoryById[$id] = ['value' => $id];
                    }
                }

                $categoryById[$categoryId]['is_active'] = 1;
                $categoryById[$categoryId]['label'] = $category->getName();
                $categoryById[$parentId]['optgroup'][] = &$categoryById[$categoryId];
            }

            $this->categoriesTree = $categoryById[Category::TREE_ROOT_ID]['optgroup'];
        }

        return $this->categoriesTree;
    }
}
