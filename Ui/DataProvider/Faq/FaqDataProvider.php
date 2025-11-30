<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Orangecat\Faqs\Ui\DataProvider\Faq;

use Magento\Framework\App\RequestInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use Orangecat\Faqs\Model\FaqFactory;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory;

/**
 * FAQ data provider for UI component grids and forms
 */
class FaqDataProvider extends AbstractDataProvider
{
    /**
     * Loaded data cache
     *
     * @var array
     */
    protected array $loadedData = [];

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var FaqFactory
     */
    protected $faqFactory;

    /**
     * Constructor
     *
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param RequestInterface $request
     * @param FaqFactory $faqFactory
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        RequestInterface $request,
        FaqFactory $faqFactory,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();
        $this->request = $request;
        $this->faqFactory = $faqFactory;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * Get data for UI component
     *
     * @return array
     */
    public function getData(): array
    {
        if (!empty($this->loadedData)) {
            return $this->loadedData;
        }

        // Get store ID from request
        $storeId = (int)$this->request->getParam('store', 0);
        $faqId = (int)$this->request->getParam('id');

        // If editing existing FAQ, load with store context
        if ($faqId) {
            $faq = $this->faqFactory->create();
            $faq->setStoreId($storeId);
            $faq->load($faqId);
            
            if ($faq->getId()) {
                $this->loadedData[$faq->getId()] = $faq->getData();
            }
        }

        return $this->loadedData;
    }
}
