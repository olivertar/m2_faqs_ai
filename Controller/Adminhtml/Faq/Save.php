<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Helper\Js;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Orangecat\Faqs\Controller\Adminhtml\Faq;
use Orangecat\Faqs\Model\Faq as FaqModel;
use Orangecat\Faqs\Model\FaqFactory;
use RuntimeException;

/**
 * Controller for saving FAQ entries in admin panel
 */
class Save extends Faq
{
    /**
     * @var Js
     */
    private $jsHelper;

    /**
     * @var DateTime
     */
    private $date;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param FaqFactory $faqFactory
     * @param Js $jsHelper
     * @param DateTime $date
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FaqFactory $faqFactory,
        Js $jsHelper,
        DateTime $date
    ) {
        $this->jsHelper = $jsHelper;
        $this->date = $date;
        parent::__construct($faqFactory, $registry, $context);
    }

    /**
     * Execute save action
     *
     * @return ResponseInterface|Redirect|ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPost('faq');

        if (!$data) {
            return $resultRedirect->setPath('faqs/*/');
        }

        // Get store ID from request
        $storeId = (int)$this->getRequest()->getParam('store', 0);
        
        $action = $this->getRequest()->getParam('action');
        /** @var FaqModel $faq */
        $faq = $this->initFaq(false, false);
        
        // Set store ID for proper save handling
        $faq->setStoreId($storeId);
        
        $this->prepareData($faq, $data, $storeId);

        try {
            if (empty($action) || $action === 'add') {
                $faq->save();
                $this->_eventManager->dispatch(
                    'faqs_faq_prepare_save',
                    ['faq' => $faq, 'request' => $this->getRequest()]
                );
                $this->messageManager->addSuccessMessage(__('The FAQ has been saved.'));
            }

            $this->_getSession()->setData('faqs_faq_data', false);

            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath(
                    'faqs/*/edit',
                    ['id' => $faq->getId(), 'store' => $storeId, '_current' => true]
                );
            }

            return $resultRedirect->setPath('faqs/*/');
        } catch (RuntimeException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the FAQ.'));
        }

        $this->_getSession()->setData('faqs_faq_data', $data);
        return $resultRedirect->setPath(
            'faq/*/edit',
            ['id' => $faq->getId(), 'store' => $storeId, '_current' => true]
        );
    }

    /**
     * Prepare FAQ data before saving
     *
     * @param FaqModel $faq
     * @param array $data
     * @param int $storeId
     * @return $this
     * @throws LocalizedException
     */
    private function prepareData(FaqModel $faq, array $data = [], int $storeId = 0): self
    {
        // Only process global fields when in "All Store Views" (store_id = 0)
        if ($storeId === 0) {
            $data['categories_ids'] = $this->prepareCategoryIds($data['categories_ids'] ?? '');
        } else {
            // In specific store views, remove global fields from data to prevent overwriting
            unset($data['enabled'], $data['pdp'], $data['in_feed'], $data['categories_ids']);
        }

        if ($faq->getCreatedAt() === null) {
            $data['created_at'] = $this->date->date();
        }
        $data['updated_at'] = $this->date->date();

        $faq->addData($data);
        
        // Only update product relations in "All Store Views"
        if ($storeId === 0) {
            $this->setProductsData($faq);
        }

        return $this;
    }

    /**
     * Prepare category IDs from string
     *
     * @param string $categoryIds
     * @return array
     */
    private function prepareCategoryIds(string $categoryIds): array
    {
        return !empty($categoryIds) ? explode(',', $categoryIds) : [];
    }

    /**
     * Set products data for FAQ
     *
     * @param FaqModel $faq
     * @return void
     */
    private function setProductsData(FaqModel $faq): void
    {
        $products = $this->getRequest()->getPost('products', false);

        if ($products !== false) {
            $faq->setProductsData(
                $this->jsHelper->decodeGridSerializedInput($products)
            );
        } else {
            $productData = [];
            foreach ($faq->getProductsPosition() as $key => $value) {
                $productData[$key] = ['position' => $value];
            }
            $faq->setProductsData($productData);
        }
    }
}
