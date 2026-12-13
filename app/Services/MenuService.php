<?php
declare(strict_types=1);

namespace PetCare\Services;

use PetCare\Models\MenuItem;
use PetCare\Repositories\MenuRepository;

/** Builds the role-specific navigation tree from the self-referencing menu_items table. */
final class MenuService
{
    public function __construct(private readonly MenuRepository $menu)
    {
    }

    /** @return MenuItem[] top-level items, each with its nested children */
    public function treeFor(string $role): array
    {
        return self::buildTree($this->menu->findActiveFor($role));
    }

    /**
     * Turns a flat list of rows into a tree using parent_id. Rows whose parent
     * is not in the list (hidden for this role) are dropped, and group headings
     * without a link and without visible children are removed.
     *
     * @param  MenuItem[] $items
     * @return MenuItem[]
     */
    public static function buildTree(array $items): array
    {
        $byId = [];
        foreach ($items as $item) {
            $byId[$item->id] = $item;
        }

        $roots = [];
        foreach ($items as $item) {
            if ($item->parentId === null) {
                $roots[] = $item;
            } elseif (isset($byId[$item->parentId])) {
                $byId[$item->parentId]->addChild($item);
            }
        }

        return array_values(array_filter(
            $roots,
            static fn (MenuItem $root): bool => $root->url !== null || $root->hasChildren()
        ));
    }
}
