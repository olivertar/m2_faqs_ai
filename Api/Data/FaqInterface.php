<?php

declare(strict_types=1);

namespace Orangecat\Faqs\Api\Data;

/**
 * FAQ entity interface.
 *
 * Represents a Frequently Asked Question with metadata and store/category context.
 */
interface FaqInterface
{
    /**#@+
     * Constants for data array keys
     */
    public const FAQ_ID        = 'faq_id';
    public const QUESTION      = 'question';
    public const ANSWER        = 'answer';
    public const STORE_ID      = 'store_id';
    public const ENABLED       = 'enabled';
    public const PDP           = 'pdp';
    public const IN_FEED       = 'in_feed';
    public const UPDATED_AT    = 'updated_at';
    public const CREATED_AT    = 'created_at';
    public const CATEGORY_IDS  = 'category_ids';
    /**#@-*/

    public const ATTRIBUTES = [
        self::FAQ_ID,
        self::QUESTION,
        self::ANSWER,
        self::STORE_ID,
        self::ENABLED,
        self::PDP,
        self::IN_FEED,
        self::CATEGORY_IDS,
    ];

    /**
     * Store-specific translatable fields
     */
    public const TRANSLATABLE_FIELDS = [
        self::QUESTION,
        self::ANSWER,
    ];

    public function getId(): ?int;
    public function setId(int $id): self;

    public function getQuestion(): ?string;
    public function setQuestion(string $question): self;

    public function getAnswer(): ?string;
    public function setAnswer(string $answer): self;

    /**
     * Get current store ID context for loading/saving store-specific data.
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * Set store ID context for loading/saving store-specific data.
     *
     * @param int $storeId
     * @return $this
     */
    public function setStoreId(int $storeId): self;

    public function getEnabled(): ?int;
    public function setEnabled(int $enabled): self;

    public function getPdp(): ?int;
    public function setPdp(int $pdp): self;

    public function getInFeed(): ?int;
    public function setInFeed(int $inFeed): self;

    public function getCreatedAt(): ?string;
    public function setCreatedAt(string $createdAt): self;

    public function getUpdatedAt(): ?string;
    public function setUpdatedAt(string $updatedAt): self;

    /**
     * Get category IDs associated with this FAQ.
     *
     * @return int[]|null
     */
    public function getCategoryIds(): ?array;

    /**
     * Set category IDs.
     *
     * @param int[] $categories
     * @return $this
     */
    public function setCategoryIds(array $categories): self;
}
