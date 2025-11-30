<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Api;

/**
 * Interface for module configuration access.
 *
 */
interface ConfigInterface
{
    /**
     * Check if the module is enabled.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool;

    /**
     * Check if the FAQ page is enabled.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isFaqPageEnabled(?int $storeId = null): bool;

    /**
     * Check if the FAQ feed is enabled.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isFaqFeedEnabled(?int $storeId = null): bool;

    /**
     * Check if the FAQ block is enabled on the product page.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isFaqPdpEnabled(?int $storeId = null): bool;

    /**
     * Get the title for the FAQs section.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getFaqsTitle(?int $storeId = null): string;

    /**
     * Get the FAQ route.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getRoute(?int $storeId = null): string;

    /**
     * Get the URL suffix for FAQ pages.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getUrlSuffix(?int $storeId = null): string;

    /**
     * Check if the FAQ link should be shown in top links.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function showTopLinks(?int $storeId = null): bool;

    /**
     * Check if the FAQ link should be shown in the footer.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function showFooterLinks(?int $storeId = null): bool;
}
