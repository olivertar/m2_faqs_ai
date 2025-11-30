<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Faq;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\LayoutFactory;
use Orangecat\Faqs\Controller\Adminhtml\Faq;
use Orangecat\Faqs\Model\FaqFactory;

/**
 * Controller for handling FAQ products in admin panel
 */
class Products extends Faq
{
    /**
     * @var LayoutFactory
     */
    private $resultLayoutFactory;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param FaqFactory $faqFactory
     * @param LayoutFactory $resultLayoutFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FaqFactory $faqFactory,
        LayoutFactory $resultLayoutFactory
    ) {
        parent::__construct($faqFactory, $registry, $context);
        $this->resultLayoutFactory = $resultLayoutFactory;
    }

    /**
     * Execute action to display FAQ products layout
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $this->initFaq(true);

        return $this->resultLayoutFactory->create();
    }
}
