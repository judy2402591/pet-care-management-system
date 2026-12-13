<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\View;
use PetCare\Models\User;
use PetCare\Services\MenuService;

/**
 * Serves the HTML pages. It applies the role guard for each page, loads the
 * dynamic menu and renders the layout view.
 */
final class PageController
{
    private const GUEST = 'guest';
    private const ANY = 'any';

    /** page => [title, who may open it] */
    private const PAGES = [
        'login'              => ['Sign in', self::GUEST],
        'register'           => ['Create account', self::GUEST],
        'home'               => ['Home', self::ANY],
        'messages'           => ['Messages', self::ANY],
        'pets'               => ['Pets', self::ANY],
        'appointments'       => ['Appointments', User::ROLE_USER],
        'records'            => ['Care Records', User::ROLE_USER],
        'admin'              => ['Admin Dashboard', User::ROLE_ADMIN],
        'admin-appointments' => ['Appointment Requests', User::ROLE_ADMIN],
        'admin-records'      => ['Medical Records', User::ROLE_ADMIN],
    ];

    public function __construct(private readonly MenuService $menu)
    {
    }

    /**
     * @return array{redirect:?string,html:?string}
     */
    public function resolve(string $page, ?User $user): array
    {
        if (!isset(self::PAGES[$page])) {
            return ['redirect' => $user ? 'home.php' : 'login.php', 'html' => null];
        }
        [$title, $access] = self::PAGES[$page];

        if ($access === self::GUEST) {
            if ($user !== null) {
                return ['redirect' => $this->homeFor($user), 'html' => null];
            }
        } elseif ($user === null) {
            return ['redirect' => 'login.php', 'html' => null];
        } elseif ($access !== self::ANY && $access !== $user->role) {
            return ['redirect' => $this->homeFor($user), 'html' => null];
        }

        return ['redirect' => null, 'html' => $this->render($page, $title, $user)];
    }

    /** Sends the page (or a redirect) to the browser. */
    public function show(string $page, ?User $user): void
    {
        $result = $this->resolve($page, $user);
        if ($result['redirect'] !== null) {
            header('Location: ' . $result['redirect']);
            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        echo $result['html'];
    }

    private function homeFor(User $user): string
    {
        return $user->isAdmin() ? 'admin.php' : 'home.php';
    }

    private function render(string $page, string $title, ?User $user): string
    {
        $content = in_array($page, ['login', 'register'], true)
            ? View::render('auth/' . $page)
            : '';

        return View::render('layout', [
            'title'   => $title,
            'page'    => $page,
            'user'    => $user,
            'menu'    => $user ? $this->loadMenu($user) : [],
            'content' => $content,
        ]);
    }

    private function loadMenu(User $user): array
    {
        try {
            return $this->menu->treeFor($user->role);
        } catch (\Throwable $e) {
            error_log('PetCare menu error: ' . $e->getMessage());
            return [];
        }
    }
}
