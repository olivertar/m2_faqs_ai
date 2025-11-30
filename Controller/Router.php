<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Controller;

use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\RouterInterface;
use Orangecat\Faqs\Model\Config;
use Orangecat\Faqs\Service\CategoryService;

/**
 * Custom router for FAQs module with configurable routing
 */
class Router implements RouterInterface
{
    /**
     * @var ActionFactory
     */
    private ActionFactory $actionFactory;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var CategoryService
     */
    private CategoryService $categoryService;

    /**
     * @var HttpResponse
     */
    private HttpResponse $response;

    /**
     * @param ActionFactory $actionFactory
     * @param Config $config
     * @param CategoryService $categoryService
     * @param HttpResponse $response
     */
    public function __construct(
        ActionFactory $actionFactory,
        Config $config,
        CategoryService $categoryService,
        HttpResponse $response
    ) {
        $this->actionFactory = $actionFactory;
        $this->config = $config;
        $this->categoryService = $categoryService;
        $this->response = $response;
    }

    /**
     * Match application action by request
     *
     * @param RequestInterface $request
     * @return ActionInterface|null
     */
    public function match(RequestInterface $request): ?ActionInterface
    {
        // Check if FAQ page is enabled
        if (!$this->config->isFaqPageEnabled()) {
            return null;
        }

        $identifier = $this->processIdentifier($request->getPathInfo());
        $routePath = explode('/', $identifier);

        // Check if this is a FAQ route
        $configuredPath = $this->config->getRoute();
        if (empty($routePath) || $routePath[0] !== $configuredPath) {
            return null;
        }

        array_shift($routePath); // Remove the configured path (e.g., 'faqs')

        // If no additional path segments, this is the index page
        if (empty($routePath) || empty($routePath[0])) {
            $request->setModuleName('faqs')
                ->setControllerName('index')
                ->setActionName('index')
                ->setDispatched(true);
            return $this->actionFactory->create(Forward::class);
        }

        // Get the url_key (first segment after configured path)
        $urlKey = $routePath[0];

        // Get category to verify existence
        $category = $this->categoryService->getCategoryByUrlKey($urlKey);
        if (!$category) {
            return null; // 404
        }

        // Check display mode
        if ($this->config->isSinglePageMode()) {
            // In Single Page mode, redirect category URLs to index with anchor
            $this->response->setRedirect(
                '/' . $configuredPath . $this->getUrlSuffixFormatted() . '#category-' . $urlKey,
                301
            );
            $request->setDispatched(true);
            return $this->actionFactory->create(Forward::class);
        }

        // Multi Page mode: forward to category view
        $request->setModuleName('faqs')
            ->setControllerName('category')
            ->setActionName('view')
            ->setParam('url_key', $urlKey)
            ->setParam('category_id', $category->getId())
            ->setDispatched(true);

        return $this->actionFactory->create(Forward::class);
    }

    /**
     * Process and clean the identifier
     *
     * @param string $pathInfo
     * @return string
     */
    private function processIdentifier(string $pathInfo): string
    {
        $identifier = trim($pathInfo, '/');
        $urlSuffix = $this->config->getUrlSuffix();

        if ($urlSuffix && str_ends_with($identifier, '.' . $urlSuffix)) {
            $identifier = substr($identifier, 0, -(strlen($urlSuffix) + 1));
        }

        return $identifier;
    }

    /**
     * Get URL suffix formatted with dot
     *
     * @return string
     */
    private function getUrlSuffixFormatted(): string
    {
        $suffix = $this->config->getUrlSuffix();
        return $suffix ? '.' . $suffix : '';
    }
}
