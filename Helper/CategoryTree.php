<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Helper;

use Orangecat\Faqs\Model\Category;
use Orangecat\Faqs\Model\ResourceModel\Category\Collection;

/**
 * Helper for building and managing category tree structure
 */
class CategoryTree
{
    /**
     * Build hierarchical tree from flat category collection
     *
     * @param Collection $categories
     * @param int|null $parentId
     * @return array
     */
    public function buildTree(Collection $categories, ?int $parentId = null): array
    {
        $tree = [];
        
        foreach ($categories as $category) {
            if ((int)$category->getParentId() === $parentId) {
                $node = [
                    'category' => $category,
                    'children' => $this->buildTree($categories, (int)$category->getId())
                ];
                $tree[] = $node;
            }
        }
        
        return $tree;
    }

    /**
     * Get category path (breadcrumb trail)
     *
     * @param Category $category
     * @return array
     */
    public function getCategoryPath(Category $category): array
    {
        $path = [];
        $pathIds = $category->getPathIds();
        
        if (empty($pathIds)) {
            return $path;
        }
        
        // Remove root category (ID 0 or 1)
        $pathIds = array_filter($pathIds, function ($id) {
            return (int)$id > 0;
        });
        
        return $pathIds;
    }

    /**
     * Get all children IDs recursively
     *
     * @param int $categoryId
     * @param Collection $categories
     * @return array
     */
    public function getChildrenIds(int $categoryId, Collection $categories): array
    {
        $childrenIds = [];
        
        foreach ($categories as $category) {
            if ((int)$category->getParentId() === $categoryId) {
                $childrenIds[] = (int)$category->getId();
                // Recursively get children of this category
                $childrenIds = array_merge(
                    $childrenIds,
                    $this->getChildrenIds((int)$category->getId(), $categories)
                );
            }
        }
        
        return $childrenIds;
    }

    /**
     * Check if category has children
     *
     * @param int $categoryId
     * @param Collection $categories
     * @return bool
     */
    public function hasChildren(int $categoryId, Collection $categories): bool
    {
        foreach ($categories as $category) {
            if ((int)$category->getParentId() === $categoryId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Flatten tree structure back to array
     *
     * @param array $tree
     * @return array
     */
    public function flattenTree(array $tree): array
    {
        $flat = [];
        
        foreach ($tree as $node) {
            $flat[] = $node['category'];
            if (!empty($node['children'])) {
                $flat = array_merge($flat, $this->flattenTree($node['children']));
            }
        }
        
        return $flat;
    }
}
