<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\MenuItem;

final class MenuRepository extends Repository
{
    /**
     * Active menu rows (flat list, parents and children together) that the
     * given role may see.
     *
     * @return MenuItem[]
     */
    public function findActiveFor(string $role): array
    {
        $rows = $this->run(
            'SELECT id, parent_id, title, url, audience, sort_order
             FROM menu_items
             WHERE is_active = 1 AND audience IN (?, ?)
             ORDER BY sort_order, id',
            [MenuItem::AUDIENCE_ALL, $role]
        )->fetchAll();
        return array_map([MenuItem::class, 'fromRow'], $rows);
    }
}
