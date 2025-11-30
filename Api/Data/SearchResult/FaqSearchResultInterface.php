<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Api\Data\SearchResult;

use Magento\Framework\Api\SearchResultsInterface;
use Orangecat\Faqs\Api\Data\FaqInterface;

/**
 * FAQ search result interface.
 *
 * Represents a search result containing a list of FAQs.
 *
 * @api
 */
interface FaqSearchResultInterface extends SearchResultsInterface
{
    /**
     * Get list of FAQ items.
     *
     * @return FaqInterface[]
     */
    public function getItems();

    /**
     * Set list of FAQ items.
     *
     * @param FaqInterface[] $items
     * @return $this
     */
    public function setItems(array $items = null);
}
