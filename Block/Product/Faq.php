<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Block\Product\View\Details;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Faqs\Model\Config;
use Orangecat\Faqs\Model\ResourceModel\Faq\Collection;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory;

/**
 * Product FAQ Tab Block
 */
class Faq extends Details
{
    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $faqCollectionFactory;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var Collection|null
     */
    private ?Collection $faqCollection = null;

    /**
     * @param Context $context
     * @param Config $config
     * @param Registry $registry
     * @param CollectionFactory $faqCollectionFactory
     * @param StoreManagerInterface $storeManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        Registry $registry,
        CollectionFactory $faqCollectionFactory,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->config = $config;
        $this->registry = $registry;
        $this->faqCollectionFactory = $faqCollectionFactory;
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);
    }

    /**
     * Get current product
     *
     * @return ProductInterface|null
     */
    public function getProduct(): ?ProductInterface
    {
        return $this->registry->registry('current_product');
    }

    /**
     * Get FAQs related to current product
     *
     * @return Collection
     */
    public function getFaqs(): Collection
    {
        if ($this->faqCollection === null) {
            $product = $this->getProduct();
            
            if (!$product) {
                $this->faqCollection = $this->faqCollectionFactory->create();
                return $this->faqCollection;
            }

            $storeId = (int)$this->storeManager->getStore()->getId();
            
            $this->faqCollection = $this->faqCollectionFactory->create();
            $this->faqCollection->addFieldToFilter('enabled', 1)
                ->addFieldToFilter('pdp', 1)
                ->addProductFilter((int)$product->getId())
                ->setTranslationStoreId($storeId)
                ->setOrder('position', 'ASC');
        }

        return $this->faqCollection;
    }

    /**
     * Check if tab should be displayed
     *
     * @return bool
     */
    public function canShowTab(): bool
    {
        if (!$this->config->isFaqPdpEnabled()) {
            return false;
        }

        return $this->getFaqs()->getSize() > 0;
    }

    /**
     * Get tab label
     *
     * @return string
     */
    public function getTabLabel(): string
    {
        return $this->config->getLinkLabel();
    }

    /**
     * Get tab title (same as label)
     *
     * @return string
     */
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    /**
     * Get Config instance
     *
     * @return Config
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * Get structured data for AI crawlers (JSON-LD)
     *
     * @return string
     */
    public function getStructuredData(): string
    {
        // Check if FAQ feed is enabled
        if (!$this->config->isFaqFeedEnabled()) {
            return '';
        }

        $product = $this->getProduct();
        if (!$product) {
            return '';
        }

        // Get FAQs for structured data (different filter than visible FAQs)
        $storeId = (int)$this->storeManager->getStore()->getId();
        $faqCollection = $this->faqCollectionFactory->create();
        $faqCollection->addFieldToFilter('enabled', 1)
            ->addFieldToFilter('in_feed', 1)
            ->addProductFilter((int)$product->getId())
            ->setTranslationStoreId($storeId)
            ->setOrder('position', 'ASC');

        if ($faqCollection->getSize() === 0) {
            return '';
        }

        // Build mainEntity array
        $mainEntity = [];
        foreach ($faqCollection as $faq) {
            $mainEntity[] = [
                '@type' => 'Question',
                'name' => $faq->getQuestion(),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($faq->getData('answer'))
                ]
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity
        ];

        return json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
