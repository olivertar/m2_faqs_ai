<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Plugin;

use Magento\Framework\Data\Tree\NodeFactory;
use Magento\Framework\UrlInterface;
use Orangecat\Faqs\Model\Config;

/**
 * Plugin to add FAQ link to top menu
 */
class Topmenu
{
    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var NodeFactory
     */
    private NodeFactory $nodeFactory;

    /**
     * @var UrlInterface
     */
    private UrlInterface $urlBuilder;

    /**
     * @param Config $config
     * @param NodeFactory $nodeFactory
     * @param UrlInterface $urlBuilder
     */
    public function __construct(
        Config $config,
        NodeFactory $nodeFactory,
        UrlInterface $urlBuilder
    ) {
        $this->config = $config;
        $this->nodeFactory = $nodeFactory;
        $this->urlBuilder = $urlBuilder;
    }

    /**
     * Add FAQ link to top menu
     *
     * @param \Magento\Theme\Block\Html\Topmenu $subject
     * @param string $outermostClass
     * @param string $childrenWrapClass
     * @param int $limit
     * @return void
     */
    public function beforeGetHtml(
        \Magento\Theme\Block\Html\Topmenu $subject,
        $outermostClass = '',
        $childrenWrapClass = '',
        $limit = 0
    ): void {
        // Check if FAQ page is enabled and should show in top menu
        if (!$this->config->isFaqPageEnabled() || !$this->config->showTopLinks()) {
            return;
        }

        $menu = $subject->getMenu();
        $tree = $menu->getTree();

        // Create FAQ menu node
        $data = [
            'name' => $this->config->getLinkLabel(),
            'id' => 'faqs-top-link',
            'url' => $this->urlBuilder->getUrl($this->config->getRoute()),
            'has_active' => false,
            'is_active' => $this->isCurrentPage()
        ];

        $faqNode = $this->nodeFactory->create(['data' => $data, 'idField' => 'id', 'tree' => $tree]);
        $menu->addChild($faqNode);
    }

    /**
     * Check if current page is FAQ page
     *
     * @return bool
     */
    private function isCurrentPage(): bool
    {
        $currentUrl = $this->urlBuilder->getCurrentUrl();
        $faqUrl = $this->urlBuilder->getUrl($this->config->getRoute());
        
        return strpos($currentUrl, $faqUrl) !== false;
    }
}
