<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use Orangecat\Faqs\Model\Config;

/**
 * FAQ Index Page Controller
 */
class Index implements HttpGetActionInterface
{
    /**
     * @var PageFactory
     */
    private PageFactory $resultPageFactory;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @param PageFactory $resultPageFactory
     * @param Config $config
     */
    public function __construct(
        PageFactory $resultPageFactory,
        Config $config
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->config = $config;
    }

    /**
     * Execute action
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $resultPage = $this->resultPageFactory->create();
        
        // Set page title
        $title = $this->config->getFaqsTitle();
        $resultPage->getConfig()->getTitle()->set($title);
        
        // Set meta description
        $resultPage->getConfig()->setDescription(
            __('Browse our frequently asked questions to find answers to common inquiries.')
        );
        
        return $resultPage;
    }
}
