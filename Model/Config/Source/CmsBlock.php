<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Config\Source;

use Magento\Cms\Model\Config\Source\Block;

/**
 * Custom source model for CMS blocks with empty option
 */
class CmsBlock extends Block
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = parent::toOptionArray();
        
        // Prepend empty option
        array_unshift($options, [
            'value' => '',
            'label' => __('-- Please Select --')
        ]);

        return $options;
    }
}
