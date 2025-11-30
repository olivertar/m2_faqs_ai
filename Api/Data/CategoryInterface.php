<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Api\Data;

/**
 * Interface for Category entity.
 *
 */
interface CategoryInterface
{
    /**#@+
     * Constants for keys of data array
     */
    public const CATEGORY_ID = 'category_id';
    public const NAME = 'name';
    public const URL_KEY = 'url_key';
    public const DESCRIPTION = 'description';
    public const STORE_IDS = 'store_ids';
    public const ENABLED = 'enabled';
    public const UPDATED_AT = 'updated_at';
    public const CREATED_AT = 'created_at';
    public const META_TITLE = 'meta_title';
    public const META_DESCRIPTION = 'meta_description';
    public const META_KEYWORDS = 'meta_keywords';
    public const META_ROBOTS = 'meta_robots';
    public const PARENT_ID = 'parent_id';
    public const PATH = 'path';
    public const POSITION = 'position';
    public const LEVEL = 'level';
    public const CHILDREN_COUNT = 'children_count';
    /**#@-*/

    /**
     * List of all category attributes.
     */
    public const ATTRIBUTES = [
        self::CATEGORY_ID,
        self::NAME,
        self::DESCRIPTION,
        self::STORE_IDS,
        self::ENABLED,
        self::URL_KEY,
        self::META_TITLE,
        self::META_DESCRIPTION,
        self::META_KEYWORDS,
        self::META_ROBOTS,
        self::PARENT_ID,
        self::PATH,
        self::POSITION,
        self::LEVEL,
        self::CHILDREN_COUNT
    ];

    /**
     * Get Category ID.
     *
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * Set Category ID.
     *
     * @param int $id
     * @return self
     */
    public function setId(int $id): self;

    /**
     * Get Category name.
     *
     * @return string|null
     */
    public function getName(): ?string;

    /**
     * Set Category name.
     *
     * @param string $name
     * @return self
     */
    public function setName(string $name): self;

    /**
     * Get Category description.
     *
     * @return string|null
     */
    public function getDescription(): ?string;

    /**
     * Set Category description.
     *
     * @param string $description
     * @return self
     */
    public function setDescription(string $description): self;

    /**
     * Get Store IDs.
     *
     * @return int[]|null
     */
    public function getStoreIds(): ?array;

    /**
     * Set Store IDs.
     *
     * @param int[] $storeIds
     * @return self
     */
    public function setStoreIds(array $storeIds): self;

    /**
     * Get enabled flag.
     *
     * @return bool|null
     */
    public function getEnabled(): ?bool;

    /**
     * Set enabled flag.
     *
     * @param bool $enabled
     * @return self
     */
    public function setEnabled(bool $enabled): self;

    /**
     * Get URL key.
     *
     * @return string|null
     */
    public function getUrlKey(): ?string;

    /**
     * Set URL key.
     *
     * @param string $urlKey
     * @return self
     */
    public function setUrlKey(string $urlKey): self;

    /**
     * Get meta title.
     *
     * @return string|null
     */
    public function getMetaTitle(): ?string;

    /**
     * Set meta title.
     *
     * @param string $metaTitle
     * @return self
     */
    public function setMetaTitle(string $metaTitle): self;

    /**
     * Get meta description.
     *
     * @return string|null
     */
    public function getMetaDescription(): ?string;

    /**
     * Set meta description.
     *
     * @param string $metaDescription
     * @return self
     */
    public function setMetaDescription(string $metaDescription): self;

    /**
     * Get meta keywords.
     *
     * @return string|null
     */
    public function getMetaKeywords(): ?string;

    /**
     * Set meta keywords.
     *
     * @param string $metaKeywords
     * @return self
     */
    public function setMetaKeywords(string $metaKeywords): self;

    /**
     * Get meta robots.
     *
     * @return string|null
     */
    public function getMetaRobots(): ?string;

    /**
     * Set meta robots.
     *
     * @param string $metaRobots
     * @return self
     */
    public function setMetaRobots(string $metaRobots): self;

    /**
     * Get creation timestamp.
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Set creation timestamp.
     *
     * @param string $createdAt
     * @return self
     */
    public function setCreatedAt(string $createdAt): self;

    /**
     * Get update timestamp.
     *
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * Set update timestamp.
     *
     * @param string $updatedAt
     * @return self
     */
    public function setUpdatedAt(string $updatedAt): self;

    /**
     * Get parent ID.
     *
     * @return int|null
     */
    public function getParentId(): ?int;

    /**
     * Set parent ID.
     *
     * @param int $parentId
     * @return self
     */
    public function setParentId(int $parentId): self;

    /**
     * Get path.
     *
     * @return string|null
     */
    public function getPath(): ?string;

    /**
     * Set path.
     *
     * @param string $path
     * @return self
     */
    public function setPath(string $path): self;

    /**
     * Get position.
     *
     * @return int|null
     */
    public function getPosition(): ?int;

    /**
     * Set position.
     *
     * @param int $position
     * @return self
     */
    public function setPosition(int $position): self;

    /**
     * Get level.
     *
     * @return int|null
     */
    public function getLevel(): ?int;

    /**
     * Set level.
     *
     * @param int $level
     * @return self
     */
    public function setLevel(int $level): self;

    /**
     * Get children count.
     *
     * @return int|null
     */
    public function getChildrenCount(): ?int;

    /**
     * Set children count.
     *
     * @param int $childrenCount
     * @return self
     */
    public function setChildrenCount(int $childrenCount): self;
}
