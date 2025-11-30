<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory;

/**
 * Mass delete FAQ controller
 */
class MassDelete extends Action
{
    /**
     * @var Filter
     */
    private Filter $filter;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * MassDelete constructor
     *
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory
    ) {
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context);
    }

    /**
     * Execute mass delete action
     *
     * @return ResponseInterface|ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());
        $deletedItems = 0;

        try {
            $deletedItems = $collection->getSize();
            $collection->walk('delete');
            $this->messageManager->addSuccessMessage(
                __('A total of %1 FAQ(s) have been deleted.', $deletedItems)
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(
                __('An error occurred while deleting FAQ(s). Please try again.')
            );
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $resultRedirect->setPath('*/*/');
    }
}
