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
 * Mass action controller for updating PDP visibility of FAQ items
 */
class MassPdp extends Action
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
     * Constructor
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
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * Execute mass action for updating PDP visibility
     *
     * @return ResponseInterface|ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());
        $pdp = (int)$this->getRequest()->getParam('pdp');

        $faqUpdated = 0;
        foreach ($collection as $faq) {
            try {
                $faq->setPdp($pdp)->save();
                $faqUpdated++;
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    __('Something went wrong while updating PDP visibility for %1.', $faq->getQuestion())
                );
            }
        }

        if ($faqUpdated > 0) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been updated.', $faqUpdated)
            );
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $resultRedirect->setPath('*/*/');
    }
}
