<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\TranslateAi\Model\TranslatorPool;
use Psr\Log\LoggerInterface;

/**
 * AJAX Controller to translate Category content using AI
 */
class Translate extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'Orangecat_Faqs::category';

    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var TranslatorPool
     */
    private $translatorPool;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param TranslatorPool $translatorPool
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        TranslatorPool $translatorPool,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->translatorPool = $translatorPool;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * Translate Category content
     *
     * @return Json
     */
    public function execute(): Json
    {
        $result = $this->resultJsonFactory->create();
        
        try {
            $name = $this->getRequest()->getParam('name');
            $urlKey = $this->getRequest()->getParam('url_key');
            $description = $this->getRequest()->getParam('description');
            $metaTitle = $this->getRequest()->getParam('meta_title');
            $metaDescription = $this->getRequest()->getParam('meta_description');
            $metaKeywords = $this->getRequest()->getParam('meta_keywords');
            $targetStoreId = (int)$this->getRequest()->getParam('store_id', 0);

            if (empty($name) && empty($description) && empty($metaTitle)) {
                return $result->setData([
                    'success' => false,
                    'message' => __('No content to translate.')
                ]);
            }

            if ($targetStoreId === 0) {
                return $result->setData([
                    'success' => false,
                    'message' => __('Cannot translate for "All Store Views". Please select a specific store.')
                ]);
            }

            // Get locales
            $sourceLocale = $this->storeManager->getStore(0)->getConfig('general/locale/code');
            $targetLocale = $this->storeManager->getStore($targetStoreId)->getConfig('general/locale/code');

            if ($sourceLocale === $targetLocale) {
                return $result->setData([
                    'success' => false,
                    'message' => __('Source and target locales are the same.')
                ]);
            }

            // Get active translator
            $translator = $this->translatorPool->getActiveTranslator();

            $translatedData = [];

            // Translate name
            if (!empty($name)) {
                $translatedData['name'] = $translator->translate($name, $sourceLocale, $targetLocale);
            }

            // Translate url_key (convert to lowercase, replace spaces with hyphens)
            if (!empty($urlKey)) {
                $translatedUrlKey = $translator->translate($urlKey, $sourceLocale, $targetLocale);
                $translatedData['url_key'] = strtolower(str_replace(' ', '-', $translatedUrlKey));
            }

            // Translate description
            if (!empty($description)) {
                $plainDescription = strip_tags($description);
                $translatedDescription = $translator->translate($plainDescription, $sourceLocale, $targetLocale);
                
                if ($description !== $plainDescription) {
                    $translatedData['description'] = '<p>' . nl2br($translatedDescription) . '</p>';
                } else {
                    $translatedData['description'] = $translatedDescription;
                }
            }

            // Translate meta fields
            if (!empty($metaTitle)) {
                $translatedData['meta_title'] = $translator->translate($metaTitle, $sourceLocale, $targetLocale);
            }

            if (!empty($metaDescription)) {
                $translatedData['meta_description'] = $translator->translate($metaDescription, $sourceLocale, $targetLocale);
            }

            if (!empty($metaKeywords)) {
                $translatedData['meta_keywords'] = $translator->translate($metaKeywords, $sourceLocale, $targetLocale);
            }

            return $result->setData([
                'success' => true,
                'data' => $translatedData,
                'message' => __('Translation completed successfully using %1.', $translator->getName())
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Category translation failed', [
                'exception' => $e->getMessage()
            ]);

            return $result->setData([
                'success' => false,
                'message' => __('Translation failed: %1', $e->getMessage())
            ]);
        }
    }
}
