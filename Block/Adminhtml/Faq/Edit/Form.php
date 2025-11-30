<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml\Faq\Edit;

use Magento\Backend\Block\Widget\Form\Generic;

/**
 * FAQ Edit Form Block
 */
class Form extends Generic
{
    /**
     * Prepare form before rendering HTML
     *
     * @return Generic
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function _prepareForm()
    {
        /** @var \Magento\Framework\Data\Form $form */
        $form = $this->_formFactory->create([
            'data' => [
                'id' => 'edit_form',
                'action' => $this->getData('action'),
                'method' => 'post',
                'enctype' => 'multipart/form-data'
            ]
        ]);
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
