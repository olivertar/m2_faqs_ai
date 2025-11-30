<?php
/**
 * Copyright © Orangecat. All rights reserved.
 */
declare(strict_types=1);

namespace Orangecat\Faqs\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Actions column for UI grid listing
 */
class Actions extends Column
{
    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare data source for actions column
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            $actions = $this->getData('action_list');
            if (!is_array($actions)) {
                continue;
            }

            foreach ($actions as $key => $action) {
                if (!$this->isValidAction($action)) {
                    continue;
                }

                $params = $this->prepareActionParams($action['params'], $item);

                $item[$this->getData('name')][$key] = [
                    'href' => $this->urlBuilder->getUrl($action['path'], $params),
                    'label' => $action['label'],
                    'hidden' => false,
                ];
            }
        }

        return $dataSource;
    }

    /**
     * Validate action configuration
     *
     * @param array $action
     * @return bool
     */
    private function isValidAction(array $action): bool
    {
        return isset($action['path'], $action['label'], $action['params'])
            && is_array($action['params']);
    }

    /**
     * Prepare action parameters
     *
     * @param array $params
     * @param array $item
     * @return array
     */
    private function prepareActionParams(array $params, array $item): array
    {
        $preparedParams = [];
        foreach ($params as $field => $param) {
            if (isset($item[$param])) {
                $preparedParams[$field] = $item[$param];
            }
        }

        return $preparedParams;
    }
}
