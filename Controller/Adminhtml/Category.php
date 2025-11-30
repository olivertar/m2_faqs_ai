<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Orangecat\Faqs\Model\CategoryFactory;
use Orangecat\Faqs\Model\Category as CategoryModel;

/**
 * Abstract Category Controller for Admin Panel
 */
abstract class Category extends Action
{
    /**
     * Authorization level of a basic admin session
     */
    public const ADMIN_RESOURCE = 'Orangecat_Faqs::category';

    /**
     * @var CategoryFactory
     */
    protected $categoryFactory;

    /**
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * Category constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory
    ) {
        $this->categoryFactory = $categoryFactory;
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context);
    }

    /**
     * Initialize category model
     *
     * @param bool $register
     * @param bool $isSave
     * @return bool|CategoryModel
     */
    public function initCategory(bool $register = false, bool $isSave = false)
    {
        $categoryId = $this->getCategoryId();
        $storeId = (int) $this->getRequest()->getParam('store', 0);

        /** @var CategoryModel $category */
        $category = $this->categoryFactory->create();
        $category->setStoreId($storeId);

        if (!$isSave || $categoryId !== null) {
            if ($categoryId) {
                $category->load($categoryId);
                if (!$category->getId()) {
                    $this->messageManager->addErrorMessage(__('This category no longer exists.'));
                    return false;
                }
            }
        }

        if ($register) {
            $this->coreRegistry->register('category', $category);
        }

        return $category;
    }

    /**
     * Get category ID from request parameters
     *
     * @return int|null
     */
    private function getCategoryId(): ?int
    {
        $categoryId = $this->getRequest()->getParam('id')
            ?: $this->getRequest()->getParam('category_id');

        return $categoryId ? (int)$categoryId : null;
    }
}
