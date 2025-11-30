<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filter\TranslitUrl;
use Orangecat\Faqs\Model\Config;

/**
 * Faqs Helper for URL utilities
 */
class Data extends AbstractHelper
{
    /**
     * @var TranslitUrl
     */
    private $translitUrl;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @param Context $context
     * @param TranslitUrl $translitUrl
     * @param Config $config
     */
    public function __construct(
        Context $context,
        TranslitUrl $translitUrl,
        Config $config
    ) {
        $this->translitUrl = $translitUrl;
        $this->config = $config;
        parent::__construct($context);
    }

    /**
     * Generate URL key for FAQ, Category
     *
     * @param mixed $resource
     * @param mixed $object
     * @param string $name
     * @return string
     * @throws LocalizedException
     */
    public function generateUrlKey($resource, $object, string $name): string
    {
        $attempt = -1;
        do {
            if ($attempt++ >= 10) {
                throw new LocalizedException(
                    __('Unable to generate url key. Please check the setting and try again.')
                );
            }

            $urlKey = $this->translitUrl->filter($name);
            if ($urlKey && $attempt > 0) {
                $urlKey .= $attempt;
            }
        } while ($this->checkUrlKey($resource, $object, $urlKey));

        return $urlKey;
    }

    /**
     * Check URL Key
     *
     * @param mixed $resource
     * @param mixed $object
     * @param string $urlKey
     * @return bool
     */
    public function checkUrlKey($resource, $object, string $urlKey): bool
    {
        if (empty($urlKey)) {
            return true;
        }

        $adapter = $resource->getConnection();
        $mainTable = $resource->getMainTable();
        
        // Check if this is a Category (multi-store support)
        if ($object instanceof \Orangecat\Faqs\Model\Category) {
            $storeId = $object->getStoreId();
            $storeTable = $resource->getTable('faqs_category_store');
            
            $select = $adapter->select()
                ->from($storeTable, 'category_id')
                ->where('url_key = :url_key')
                ->where('store_id = :store_id');

            $binds = [
                'url_key' => $urlKey,
                'store_id' => $storeId
            ];

            if ($id = $object->getId()) {
                $select->where('category_id != :object_id');
                $binds['object_id'] = (int)$id;
            }
        } else {
            // For FAQ or other models without multi-store
            $select = $adapter->select()
                ->from($mainTable, '*')
                ->where('url_key = :url_key');

            $binds = ['url_key' => $urlKey];

            if ($id = $object->getId()) {
                $select->where($resource->getIdFieldName() . ' != :object_id');
                $binds['object_id'] = (int)$id;
            }
        }

        return (bool)$adapter->fetchOne($select, $binds);
    }

    /**
     * Get FAQ route for footer link
     *
     * @return string
     */
    public function getRoute(): string
    {
        return $this->config->getRoute();
    }

    /**
     * Get link label for footer link
     *
     * @return string
     */
    public function getLinkLabel(): string
    {
        return $this->config->getLinkLabel();
    }
}
