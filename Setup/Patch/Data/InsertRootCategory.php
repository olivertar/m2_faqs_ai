<?php
/**
 * Copyright © Orangecat. All rights reserved.
 */
declare(strict_types=1);

namespace Orangecat\Faqs\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Orangecat\Faqs\Model\CategoryFactory;

/**
 * Insert Root Category data patch
 *
 * Creates a root category in the faqs_category table if no categories exist
 */
class InsertRootCategory implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private ModuleDataSetupInterface $moduleDataSetup;

    /**
     * @var CategoryFactory
     */
    private CategoryFactory $categoryFactory;

    /**
     * Constructor
     *
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        CategoryFactory $categoryFactory
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->categoryFactory = $categoryFactory;
    }

    /**
     * Get array of patches that have to be executed prior to this
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Apply patch
     *
     * @return void
     */
    public function apply(): void
    {
        $connection = $this->moduleDataSetup->getConnection();
        $categoryTable = $this->moduleDataSetup->getTable('faqs_category');
        $categoryStoreTable = $this->moduleDataSetup->getTable('faqs_category_store');

        // Check if categories already exist
        if ($this->categoryFactory->create()->getCollection()->getSize()) {
            return;
        }

        // Start transaction
        $connection->beginTransaction();

        try {
            // Insert ROOT category (ID 1) - only global fields
            $rootData = [
                'category_id' => 1,
                'parent_id' => null,
                'path' => '1',
                'position' => 0,
                'children_count' => 1,
                'level' => 0,
                'enabled' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $connection->insertOnDuplicate($categoryTable, $rootData);

            // Insert ROOT category store data (store_id = 0)
            $rootStoreData = [
                'category_id' => 1,
                'store_id' => 0,
                'name' => 'ROOT',
                'url_key' => 'root',
                'description' => null,
                'meta_title' => null,
                'meta_description' => null,
                'meta_keywords' => null,
                'meta_robots' => null
            ];
            $connection->insertOnDuplicate($categoryStoreTable, $rootStoreData);

            // Insert Default Category (ID 2) - only global fields
            $defaultData = [
                'category_id' => 2,
                'parent_id' => 1,
                'path' => '1/2',
                'position' => 1,
                'children_count' => 0,
                'level' => 1,
                'enabled' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $connection->insertOnDuplicate($categoryTable, $defaultData);

            // Insert Default Category store data (store_id = 0)
            $defaultStoreData = [
                'category_id' => 2,
                'store_id' => 0,
                'name' => 'Default Category',
                'url_key' => 'default',
                'description' => null,
                'meta_title' => null,
                'meta_description' => null,
                'meta_keywords' => null,
                'meta_robots' => null
            ];
            $connection->insertOnDuplicate($categoryStoreTable, $defaultStoreData);

            $connection->commit();
        } catch (\Exception $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    /**
     * Revert patch
     *
     * @return void
     */
    public function revert(): void
    {
        // Implementation for reverting the patch would go here if needed
    }

    /**
     * Get aliases (previous names) for the patch
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
