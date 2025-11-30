<?php
declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\Layout;
use Magento\Framework\View\Result\LayoutFactory;
use Orangecat\Faqs\Controller\Adminhtml\Category;
use Orangecat\Faqs\Model\CategoryFactory;

/**
 * Controller for handling FAQ category administration
 */
class Faqs extends Category
{
    /**
     * @var LayoutFactory
     */
    private $resultLayoutFactory;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     * @param LayoutFactory $resultLayoutFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        LayoutFactory $resultLayoutFactory
    ) {
        $this->resultLayoutFactory = $resultLayoutFactory;
        parent::__construct($context, $coreRegistry, $categoryFactory);
    }

    /**
     * Execute FAQ category action
     *
     * @return Layout
     */
    public function execute(): Layout
    {
        $this->initCategory(true);

        return $this->resultLayoutFactory->create();
    }
}
