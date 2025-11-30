<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Source model for FAQ display mode configuration
 */
class DisplayMode implements OptionSourceInterface
{
    /**
     * Display mode: Single Page
     */
    public const MODE_SINGLE_PAGE = 'singlepage';

    /**
     * Display mode: Multi Page
     */
    public const MODE_MULTI_PAGE = 'multipage';

    /**
     * Get options for display mode select field
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => self::MODE_SINGLE_PAGE,
                'label' => __('Single Page')
            ],
            [
                'value' => self::MODE_MULTI_PAGE,
                'label' => __('Multi Page')
            ]
        ];
    }
}
