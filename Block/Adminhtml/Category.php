<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Container;

/**
 * Admin grid container for FAQ categories
 */
class Category extends Container
{
    /**
     * Initialize grid container
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_controller = 'adminhtml_category';
        $this->_blockGroup = 'Orangecat_Faqs';
        $this->_headerText = __('Categories');
        $this->_addButtonLabel = __('Create New FAQ Category');

        parent::_construct();
    }
}
