<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PDO;
use PetCare\Models\MenuItem;
use PetCare\Repositories\MenuRepository;
use PetCare\Services\MenuService;

final class MenuServiceTest extends TestCase
{
    private PDO $pdo;
    private MenuService $service;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        TestDatabase::seedMenu($this->pdo);
        $this->service = new MenuService(new MenuRepository($this->pdo));
    }

    private function titles(array $items): array
    {
        return array_map(static fn (MenuItem $i): string => $i->title, $items);
    }

    public function testOwnerMenuIsBuiltFromSelfReferencingRows(): void
    {
        $tree = $this->service->treeFor('user');
        $this->assertSame(['Home', 'My care', 'Messages'], $this->titles($tree));
        $this->assertSame(['My pets', 'Appointments', 'Care records'], $this->titles($tree[1]->children()));
    }

    public function testAdminMenuHasItsOwnGroup(): void
    {
        $tree = $this->service->treeFor('admin');
        $this->assertSame(['Home', 'Administration', 'Messages'], $this->titles($tree));
        $this->assertSame(['Admin dashboard', 'Appointment requests', 'Medical records', 'Pet directory'], $this->titles($tree[1]->children()));
    }

    public function testInactiveItemsAreHidden(): void
    {
        $this->pdo->exec('UPDATE menu_items SET is_active = 0 WHERE id = 4');
        $group = $this->service->treeFor('user')[1];
        $this->assertSame(['My pets', 'Care records'], $this->titles($group->children()));
    }

    public function testEmptyGroupIsRemoved(): void
    {
        $this->pdo->exec('UPDATE menu_items SET is_active = 0 WHERE parent_id = 2');
        $this->assertSame(['Home', 'Messages'], $this->titles($this->service->treeFor('user')));
    }

    public function testNewRowsAppearWithoutCodeChanges(): void
    {
        $this->pdo->exec("INSERT INTO menu_items (parent_id, title, url, audience, sort_order) VALUES (2, 'Reports', 'reports.php', 'user', 9)");
        $children = $this->service->treeFor('user')[1]->children();
        $this->assertSame('Reports', end($children)->title);
    }

    public function testBuildTreeDropsChildrenWhoseParentIsNotVisible(): void
    {
        $orphan = new MenuItem(2, 99, 'Orphan', 'x.php', 'all');
        $this->assertSame([], MenuService::buildTree([$orphan]));
    }

    public function testDeletingAParentCascadesToChildren(): void
    {
        $this->pdo->exec('DELETE FROM menu_items WHERE id = 2');
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM menu_items WHERE parent_id = 2')->fetchColumn());
    }
}
