<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Messages;
use Magento\Framework\View\LayoutFactory;
use Orangecat\Faqs\Controller\Adminhtml\Category;
use Orangecat\Faqs\Model\CategoryFactory;
use Psr\Log\LoggerInterface;

/**
 * Move FAQ category controller
 *
 * Handles the movement of FAQ categories within the admin panel
 */
class Move extends Category
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var LayoutFactory
     */
    private $layoutFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     * @param JsonFactory $resultJsonFactory
     * @param LayoutFactory $layoutFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        JsonFactory $resultJsonFactory,
        LayoutFactory $layoutFactory,
        LoggerInterface $logger
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->layoutFactory = $layoutFactory;
        $this->logger = $logger;

        parent::__construct($context, $coreRegistry, $categoryFactory);
    }

    /**
     * Execute move category action
     *
     * @return Json
     */
    public function execute(): Json
    {
        $parentNodeId = (int) $this->getRequest()->getPost('pid', 0);
        $prevNodeId = (int) $this->getRequest()->getPost('paid', 0);

        /** @var Messages $block */
        $block = $this->layoutFactory->create()->getMessagesBlock();
        $error = false;

        try {
            $category = $this->initCategory();
            if ($category !== false) {
                $category->move($parentNodeId, $prevNodeId);
                $this->messageManager->addSuccessMessage(__('You moved the FAQ category.'));
            } else {
                $error = true;
                $this->messageManager->addErrorMessage(__('FAQ category not found.'));
            }
        } catch (LocalizedException $e) {
            $error = true;
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->logger->error('FAQ category move error: ' . $e->getMessage());
        } catch (Exception $e) {
            $error = true;
            $this->messageManager->addErrorMessage(__('There was a FAQ category move error.'));
            $this->logger->critical('FAQ category move critical error: ' . $e->getMessage(), ['exception' => $e]);
        }

        $block->setMessages($this->messageManager->getMessages(true));

        /** @var Json $resultJson */
        $resultJson = $this->resultJsonFactory->create();

        return $resultJson->setData([
            'messages' => $block->getGroupedHtml(),
            'error' => $error
        ]);
    }
}
