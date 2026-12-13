<?php
declare(strict_types=1);

namespace PetCare\Models;

/**
 * A node of the dynamic navigation menu. The `menu_items` table references
 * itself through `parent_id`, so an item can own any number of child items.
 */
final class MenuItem
{
    /** Visible to every signed-in user. */
    public const AUDIENCE_ALL = 'all';

    /** @var MenuItem[] */
    private array $children = [];

    public function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly string $title,
        public readonly ?string $url,
        public readonly string $audience,
        public readonly int $sortOrder = 0
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            isset($row['parent_id']) ? (int) $row['parent_id'] : null,
            $row['title'],
            $row['url'] ?? null,
            $row['audience'],
            (int) ($row['sort_order'] ?? 0)
        );
    }

    public function isVisibleTo(string $role): bool
    {
        return $this->audience === self::AUDIENCE_ALL || $this->audience === $role;
    }

    public function addChild(self $child): void
    {
        $this->children[] = $child;
    }

    /** @return MenuItem[] */
    public function children(): array
    {
        return $this->children;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }
}
