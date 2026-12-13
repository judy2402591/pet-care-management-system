<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PetCare\Controllers\PageController;
use PetCare\Models\User;
use PetCare\Repositories\MenuRepository;
use PetCare\Services\MenuService;

final class PageControllerTest extends TestCase
{
    private PageController $pages;
    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        $pdo = TestDatabase::create();
        TestDatabase::seedMenu($pdo);
        $this->pages = new PageController(new MenuService(new MenuRepository($pdo)));
        $this->owner = new User(2, 'Owner', 'o@x.com', User::ROLE_USER);
        $this->admin = new User(1, 'Admin', 'a@x.com', User::ROLE_ADMIN);
    }

    public function testGuestsAreSentToLogin(): void
    {
        $this->assertSame('login.php', $this->pages->resolve('pets', null)['redirect']);
        $this->assertSame('login.php', $this->pages->resolve('admin', null)['redirect']);
        $this->assertNull($this->pages->resolve('login', null)['redirect']);
    }

    public function testSignedInUsersSkipTheLoginPage(): void
    {
        $this->assertSame('home.php', $this->pages->resolve('login', $this->owner)['redirect']);
        $this->assertSame('admin.php', $this->pages->resolve('register', $this->admin)['redirect']);
    }

    public function testOwnersCannotOpenAdminPages(): void
    {
        foreach (['admin', 'admin-appointments', 'admin-records'] as $page) {
            $this->assertSame('home.php', $this->pages->resolve($page, $this->owner)['redirect'], $page);
        }
    }

    public function testAdminsAreSentAwayFromOwnerOnlyPages(): void
    {
        $this->assertSame('admin.php', $this->pages->resolve('appointments', $this->admin)['redirect']);
        $this->assertSame('admin.php', $this->pages->resolve('records', $this->admin)['redirect']);
        $this->assertNull($this->pages->resolve('pets', $this->admin)['redirect']);
    }

    public function testOwnerSeesTheirDropDownMenuFromTheDatabase(): void
    {
        $html = $this->pages->resolve('pets', $this->owner)['html'];
        $this->assertContains('My care', $html);
        $this->assertContains('href="appointments.php"', $html);
        $this->assertContains('aria-current="page"', $html);
        $this->assertFalse(str_contains($html, 'admin-records.php'), 'owner must not see admin links');
    }

    public function testAdminSeesAdministrationGroup(): void
    {
        $html = $this->pages->resolve('admin', $this->admin)['html'];
        $this->assertContains('Administration', $html);
        $this->assertContains('href="admin-records.php"', $html);
        $this->assertFalse(str_contains($html, 'href="appointments.php"'));
    }

    public function testLoginPageContainsServerRenderedForm(): void
    {
        $html = $this->pages->resolve('login', null)['html'];
        $this->assertContains('id="loginForm"', $html);
    }

    public function testUserNameIsEscapedInOutput(): void
    {
        $evil = new User(3, '<script>x</script>', 'e@x.com', User::ROLE_USER);
        $this->assertFalse(str_contains($this->pages->resolve('home', $evil)['html'], '<script>x</script>'));
    }
}
