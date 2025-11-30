<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Faq\Edit;

use Magento\Backend\Block\Widget\Tabs as WidgetTabs;

/**
 * FAQ Edit Tabs Block
 *
 * Provides tab navigation for FAQ edit form in admin panel
 */
class Tabs extends WidgetTabs
{
    /**
     * Initialize tabs configuration
     *
     * @return void
     */
    protected function _construct(): void
    {
        parent::_construct();

        $this->setId('faq_tabs');
        $this->setDestElementId('edit_form');
        $this->setTitle(__('FAQ Information'));
    }
}
