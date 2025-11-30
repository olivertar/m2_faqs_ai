<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Api\Data\SearchResult;

use Magento\Framework\Api\SearchResultsInterface;
use Orangecat\Faqs\Api\Data\CategoryInterface;

/**
 * Category search result interface.
 *
 * Represents a search result containing a list of FAQ categories.
 */
interface CategorySearchResultInterface extends SearchResultsInterface
{
    /**
     * Get list of categories.
     *
     * @return CategoryInterface[]
     */
    public function getItems();

    /**
     * Set list of categories.
     *
     * @param CategoryInterface[] $items
     * @return $this
     */
    public function setItems(array $items = null);
}
