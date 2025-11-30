<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Faqs\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Filesystem;

/**
 * Manual Block
 */
class Manual extends Template
{
    /**
     * @var Session
     */
    private Session $authSession;

    /**
     * @var Filesystem
     */
    private Filesystem $filesystem;

    /**
     * @param Context $context
     * @param Session $authSession
     * @param Filesystem $filesystem
     * @param array $data
     */
    public function __construct(
        Context $context,
        Session $authSession,
        Filesystem $filesystem,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->authSession = $authSession;
        $this->filesystem = $filesystem;
    }

    /**
     * Get template based on admin locale
     *
     * @return string
     */
    public function getTemplate()
    {
        $user = $this->authSession->getUser();
        $locale = $user ? $user->getInterfaceLocale() : 'en_US';
        
        // Check if specific language template exists
        $templateName = "Orangecat_Faqs::manual_{$locale}.phtml";
        
        if ($this->getTemplateFile($templateName)) {
            return $templateName;
        }

        // Fallback to English
        return 'Orangecat_Faqs::manual_en_US.phtml';
    }
}
