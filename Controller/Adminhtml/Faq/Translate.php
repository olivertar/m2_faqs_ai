<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\TranslateAi\Model\TranslatorPool;
use Psr\Log\LoggerInterface;

/**
 * AJAX Controller to translate FAQ content using AI
 */
class Translate extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'Orangecat_Faqs::faq';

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
     * Translate FAQ content
     *
     * @return Json
     */
    public function execute(): Json
    {
        $result = $this->resultJsonFactory->create();
        
        try {
            $question = $this->getRequest()->getParam('question');
            $answer = $this->getRequest()->getParam('answer');
            $targetStoreId = (int)$this->getRequest()->getParam('store_id', 0);

            if (empty($question) && empty($answer)) {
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

            // Translate question if provided
            if (!empty($question)) {
                $translatedData['question'] = $translator->translate($question, $sourceLocale, $targetLocale);
            }

            // Translate answer if provided
            if (!empty($answer)) {
                // Strip HTML tags for translation, then restore structure
                $plainAnswer = strip_tags($answer);
                $translatedAnswer = $translator->translate($plainAnswer, $sourceLocale, $targetLocale);
                
                // Keep basic HTML structure if original had it
                if ($answer !== $plainAnswer) {
                    $translatedData['answer'] = '<p>' . nl2br($translatedAnswer) . '</p>';
                } else {
                    $translatedData['answer'] = $translatedAnswer;
                }
            }

            return $result->setData([
                'success' => true,
                'data' => $translatedData,
                'message' => __('Translation completed successfully using %1.', $translator->getName())
            ]);

        } catch (\Exception $e) {
            $this->logger->error('FAQ translation failed', [
                'exception' => $e->getMessage()
            ]);

            return $result->setData([
                'success' => false,
                'message' => __('Translation failed: %1', $e->getMessage())
            ]);
        }
    }
}
