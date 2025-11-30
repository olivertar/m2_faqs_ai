<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Container;

/**
 * FAQ admin grid container block
 */
class Faq extends Container
{
    /**
     * Initialize FAQ grid container
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_controller = 'adminhtml_faq';
        $this->_blockGroup = 'Orangecat_Faqs';
        $this->_headerText = __('FAQs');
        $this->_addButtonLabel = __('Create New FAQ');

        parent::_construct();
    }
}
