<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model;

use Orangecat\Faqs\Api\ConfigInterface;
use Orangecat\Faqs\Model\Config\Source\DisplayMode;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * FAQ Configuration Model
 */
class Config implements ConfigInterface
{
    /**
     * Configuration paths for general settings
     */
    public const XML_PATH_ENABLED          = 'faqs/general/enabled';
    public const XML_PATH_ENABLE_FAQ_PAGE  = 'faqs/general/enabled_faqpage';
    public const XML_PATH_ENABLE_FAQ_FEED  = 'faqs/general/enabled_faqfeed';
    public const XML_PATH_ENABLE_FAQ_PDP   = 'faqs/general/enabled_faqpdp';

    /**
     * Configuration paths for FAQ page settings
     */
    public const XML_PATH_FAQ_TITLE        = 'faqs/faqpage/name';
    public const XML_PATH_URL_PATH         = 'faqs/faqpage/path';
    public const XML_PATH_URL_SUFFIX       = 'faqs/faqpage/url_suffix';
    public const XML_PATH_DISPLAY_MODE     = 'faqs/faqpage/display_mode';
    public const XML_PATH_FAQS_PER_PAGE    = 'faqs/faqpage/faqs_per_page';
    public const XML_PATH_INTRO_CMS_BLOCK  = 'faqs/faqpage/intro_cms_block';
    public const XML_PATH_LINK_LABEL       = 'faqs/faqpage/link_label';
    public const XML_PATH_TOP_LINKS        = 'faqs/faqpage/toplinks';
    public const XML_PATH_FOOTER_LINKS     = 'faqs/faqpage/footer';

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Check if FAQ page is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isFaqPageEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLE_FAQ_PAGE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Check if FAQ feed is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isFaqFeedEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLE_FAQ_FEED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Check if FAQ on PDP is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isFaqPdpEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLE_FAQ_PDP,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get FAQ page title
     *
     * @param int|null $storeId
     * @return string
     */
    public function getFaqsTitle(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_FAQ_TITLE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }



    /**
     * Get intro CMS block identifier
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getIntroCmsBlock(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_INTRO_CMS_BLOCK,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        
        return $value ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->getFlag(self::XML_PATH_ENABLED, $storeId);
    }

    /**
     * Get FAQ URL route
     *
     * @param int|null $storeId
     * @return string
     */
    public function getRoute(?int $storeId = null): string
    {
        return $this->getValue(self::XML_PATH_URL_PATH, $storeId);
    }

    /**
     * @inheritdoc
     */
    public function getUrlSuffix(?int $storeId = null): string
    {
        return $this->getValue(self::XML_PATH_URL_SUFFIX, $storeId);
    }

    /**
     * Get display mode (singlepage or multipage)
     *
     * @param int|null $storeId
     * @return string
     */
    public function getDisplayMode(?int $storeId = null): string
    {
        return $this->getValue(self::XML_PATH_DISPLAY_MODE, $storeId);
    }

    /**
     * Get number of FAQs per page for Multi Page mode
     *
     * @param int|null $storeId
     * @return int
     */
    public function getFaqsPerPage(?int $storeId = null): int
    {
        $value = $this->getValue(self::XML_PATH_FAQS_PER_PAGE, $storeId);
        return $value ? (int)$value : 10; // Default to 10 if not set
    }

    /**
     * Check if Single Page mode
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSinglePageMode(?int $storeId = null): bool
    {
        return $this->getDisplayMode($storeId) === DisplayMode::MODE_SINGLE_PAGE;
    }

    /**
     * Check if Multi Page mode
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isMultiPageMode(?int $storeId = null): bool
    {
        return $this->getDisplayMode($storeId) === DisplayMode::MODE_MULTI_PAGE;
    }

    /**
     * Check if top links are enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function showTopLinks(?int $storeId = null): bool
    {
        return $this->getFlag(self::XML_PATH_TOP_LINKS, $storeId);
    }

    /**
     * Check if footer links are enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function showFooterLinks(?int $storeId = null): bool
    {
        return $this->getFlag(self::XML_PATH_FOOTER_LINKS, $storeId);
    }

    /**
     * Get link label for header/footer
     * Falls back to FAQ title if not set
     *
     * @param int|null $storeId
     * @return string
     */
    public function getLinkLabel(?int $storeId = null): string
    {
        $label = $this->getValue(self::XML_PATH_LINK_LABEL, $storeId);
        return $label ?: $this->getFaqsTitle($storeId);
    }

    /**
     * Get configuration value
     *
     * @param string $path
     * @param int|null $storeId
     * @return string
     */
    private function getValue(string $path, ?int $storeId): string
    {
        return (string) $this->scopeConfig->getValue(
            $path,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get configuration flag
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    private function getFlag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(
            $path,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
