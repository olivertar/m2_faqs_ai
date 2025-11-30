<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Category\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Button;
use Magento\Catalog\Block\Adminhtml\Category\AbstractCategory;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category\Tree;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\BlockInterface;
use Orangecat\Faqs\Model\CategoryFactory as FaqCategoryFactory;
use Orangecat\Faqs\Model\ResourceModel\Category\Tree as FaqResourceTree;

/**
 * FAQ Category Edit Form Block
 *
 * Handles the rendering and functionality of the FAQ category edit form
 * in the admin panel.
 */
class Form extends AbstractCategory
{
    /**
     * Additional buttons configuration
     *
     * @var array
     */
    private array $additionalButtons = [];

    /**
     * JSON encoder for data serialization
     *
     * @var EncoderInterface
     */
    private EncoderInterface $jsonEncoder;

    /**
     * Block template path
     *
     * @var string
     */
    protected $_template = 'category/edit/form.phtml';

    /**
     * Form constructor
     *
     * @param Context $context
     * @param Tree $categoryTree
     * @param Registry $registry
     * @param CategoryFactory $categoryFactory
     * @param FaqResourceTree $faqCategoryTree
     * @param FaqCategoryFactory $faqCategoryFactory
     * @param EncoderInterface $jsonEncoder
     * @param array $data
     */
    public function __construct(
        Context $context,
        Tree $categoryTree,
        Registry $registry,
        CategoryFactory $categoryFactory,
        FaqResourceTree $faqCategoryTree,
        FaqCategoryFactory $faqCategoryFactory,
        EncoderInterface $jsonEncoder,
        array $data = []
    ) {
        parent::__construct($context, $categoryTree, $registry, $categoryFactory, $data);
        $this->jsonEncoder = $jsonEncoder;
        $this->_categoryTree = $faqCategoryTree;
        $this->_categoryFactory = $faqCategoryFactory;
    }

    /**
     * Retrieve additional buttons HTML
     *
     * @return string
     */
    public function getAdditionalButtonsHtml(): string
    {
        $html = '';
        foreach ($this->additionalButtons as $childName) {
            $html .= $this->getChildHtml($childName);
        }

        return $html;
    }

    /**
     * Check if the current request is an AJAX request
     *
     * @return bool
     */
    public function isAjax(): bool
    {
        return $this->getRequest()->isAjax();
    }

    /**
     * Get edit URL for category
     *
     * @return string
     */
    public function getEditUrl(): string
    {
        return $this->getUrl('faqs/category/edit', ['_query' => false, 'id' => null, 'parent' => null]);
    }

    /**
     * Add additional button to the form
     *
     * @param string $alias
     * @param array $config
     * @return $this
     * @throws LocalizedException
     */
    public function addAdditionalButton(string $alias, array $config): self
    {
        if (isset($config['name'])) {
            $config['element_name'] = $config['name'];
        }

        if ($this->hasToolbarBlock()) {
            $this->addButton($alias, $config);
        } else {
            $this->setChild(
                $alias . '_button',
                $this->getLayout()->createBlock(Button::class)->addData($config)
            );
            $this->additionalButtons[$alias] = $alias . '_button';
        }

        return $this;
    }

    /**
     * Check if toolbar block exists
     *
     * @return bool
     * @throws LocalizedException
     */
    public function hasToolbarBlock(): bool
    {
        return $this->getLayout()->isBlock('page.actions.toolbar');
    }

    /**
     * Remove additional button from the form
     *
     * @param string $alias
     * @return $this
     */
    public function removeAdditionalButton(string $alias): self
    {
        if (isset($this->additionalButtons[$alias])) {
            $this->unsetChild($this->additionalButtons[$alias]);
            unset($this->additionalButtons[$alias]);
        }

        return $this;
    }

    /**
     * Get tabs HTML content
     *
     * @return string
     */
    public function getTabsHtml(): string
    {
        return $this->getChildHtml('tabs');
    }

    /**
     * Get form header text
     *
     * @return Phrase|string
     */
    public function getHeader()
    {
        if ($this->getCategoryId()) {
            return $this->getCategoryName();
        }

        $parentId = (int)$this->getRequest()->getParam('parent');
        if ($parentId && $parentId !== Category::TREE_ROOT_ID) {
            return __('New Child Category');
        }

        return __('New Root Category');
    }

    /**
     * Get FAQ category ID
     *
     * @return int
     */
    public function getCategoryId(): int
    {
        return (int)$this->getRequest()->getParam('id');
    }

    /**
     * Get delete URL for category
     *
     * @param array $args
     * @return string
     */
    public function getDeleteUrl(array $args = []): string
    {
        $params = array_merge(['_current' => true], $args);
        return $this->getUrl('faqs/*/delete', $params);
    }

    /**
     * Get refresh path URL
     *
     * Return URL for refresh input element 'path' in form
     *
     * @param array $args
     * @return string
     */
    public function getRefreshPathUrl(array $args = []): string
    {
        $params = array_merge(['_current' => true], $args);
        return $this->getUrl('faqs/*/refreshPath', $params);
    }

    /**
     * Get parent FAQ category ID
     *
     * @return int
     */
    public function getParentCategoryId(): int
    {
        return (int)$this->getRequest()->getParam('parent');
    }

    /**
     * Get FAQs data as JSON string
     *
     * @return string
     */
    public function getFaqsJson(): string
    {
        $faqs = $this->getCategory()->getFaqsPosition();
        if (!empty($faqs)) {
            return $this->jsonEncoder->encode($faqs);
        }

        return '{}';
    }

    /**
     * Prepare layout for the form
     *
     * @return AbstractCategory
     * @throws LocalizedException
     */
    protected function _prepareLayout()
    {
        $category = $this->getCategory();
        $categoryId = (int)$category->getId();

        $this->setChild(
            'tabs',
            $this->getLayout()->createBlock(Tabs::class, 'tabs')
        );

        // Add save button
        $this->addButton('save', [
            'id' => 'save',
            'label' => __('Save Category'),
            'class' => 'save primary save-category',
            'data_attribute' => [
                'mage-init' => [
                    'Orangecat_Faqs/category/edit' => [
                        'url' => $this->getSaveUrl(),
                        'ajax' => true
                    ]
                ]
            ]
        ]);

        // Add delete button if category exists and is not root
        if ($categoryId && $categoryId !== 1) {
            $deleteUrl = $this->escapeJs($this->getUrl('faqs/*/delete', ['_current' => true]));
            $this->addButton('delete', [
                'id' => 'delete',
                'label' => __('Delete Category'),
                'onclick' => "categoryDelete('{$deleteUrl}')",
                'class' => 'delete'
            ]);
        }

        return parent::_prepareLayout();
    }

    /**
     * Add button to the form
     *
     * @param string $buttonId
     * @param array $data
     * @return void
     * @throws LocalizedException
     */
    public function addButton(string $buttonId, array $data): void
    {
        $childBlockId = $buttonId . '_button';
        $button = $this->getButtonChildBlock($childBlockId);
        $button->setData($data);

        $block = $this->getLayout()->getBlock('page.actions.toolbar');
        if ($block) {
            $block->setChild($childBlockId, $button);
        } else {
            $this->setChild($childBlockId, $button);
        }
    }

    /**
     * Get button child block
     *
     * @param string $childId
     * @param string|null $blockClassName
     * @return BlockInterface
     * @throws LocalizedException
     */
    public function getButtonChildBlock(string $childId, ?string $blockClassName = null): BlockInterface
    {
        if ($blockClassName === null) {
            $blockClassName = Button::class;
        }

        return $this->getLayout()->createBlock($blockClassName, $this->getNameInLayout() . '-' . $childId);
    }

    /**
     * Get save URL for category
     *
     * @param array $args
     * @return string
     */
    public function getSaveUrl(array $args = []): string
    {
        $params = array_merge(['_current' => false, '_query' => false], $args);
        return $this->getUrl('faqs/*/save', $params);
    }
}
