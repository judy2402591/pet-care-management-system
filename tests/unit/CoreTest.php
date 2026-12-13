<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PetCare\Core\Controller;
use PetCare\Core\Database;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Core\Router;
use PetCare\Core\Session;
use PetCare\Models\User;
use ReflectionClass;

/** A controller used only to exercise the router. */
final class EchoController extends Controller
{
    public function hello(Request $request, ?User $user): Response
    {
        return $this->ok(['who' => $user?->name ?? 'guest']);
    }

    public function boom(Request $request, ?User $user): Response
    {
        throw new \RuntimeException('secret internal detail');
    }
}

final class CoreTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = (new Router())
            ->add('open', EchoController::class, 'hello', Router::PUBLIC, 'GET')
            ->add('private', EchoController::class, 'hello', Router::AUTH, 'GET')
            ->add('save', EchoController::class, 'hello', Router::AUTH, 'POST')
            ->add('adminonly', EchoController::class, 'hello', Router::ADMIN, 'GET')
            ->add('boom', EchoController::class, 'boom', Router::PUBLIC, 'GET');
    }

    private function dispatch(string $action, string $method, ?User $user, array $headers = []): Response
    {
        $store = $user ? ['user' => $user->toArray(), 'csrf' => 'tok'] : [];
        $session = new Session($store);
        return $this->router->dispatch(new Request($method, $action, [], $headers), $session, fn (string $c) => new $c());
    }

    public function testDatabaseIsASingleton(): void
    {
        $this->assertTrue(Database::getInstance() === Database::getInstance());
        $constructor = (new ReflectionClass(Database::class))->getConstructor();
        $this->assertTrue($constructor->isPrivate(), 'constructor must be private');
    }

    public function testUnknownActionAndWrongVerb(): void
    {
        $this->assertSame(404, $this->dispatch('nope', 'GET', null)->status());
        $this->assertSame(405, $this->dispatch('open', 'POST', null)->status());
    }

    public function testPublicRouteWorksForGuests(): void
    {
        $this->assertSame('guest', $this->dispatch('open', 'GET', null)->body()['who']);
    }

    public function testAuthenticationIsRequired(): void
    {
        $this->assertSame(401, $this->dispatch('private', 'GET', null)->status());
    }

    public function testRoleIsEnforced(): void
    {
        $owner = new User(2, 'Owner', 'o@x.com', User::ROLE_USER);
        $admin = new User(1, 'Admin', 'a@x.com', User::ROLE_ADMIN);
        $this->assertSame(403, $this->dispatch('adminonly', 'GET', $owner)->status());
        $this->assertSame(200, $this->dispatch('adminonly', 'GET', $admin)->status());
    }

    public function testCsrfTokenIsRequiredForPost(): void
    {
        $owner = new User(2, 'Owner', 'o@x.com', User::ROLE_USER);
        $this->assertSame(419, $this->dispatch('save', 'POST', $owner)->status());
        $this->assertSame(419, $this->dispatch('save', 'POST', $owner, ['x-csrf-token' => 'wrong'])->status());
        $this->assertSame(200, $this->dispatch('save', 'POST', $owner, ['x-csrf-token' => 'tok'])->status());
    }

    public function testUnexpectedErrorsDoNotLeakDetails(): void
    {
        $previous = ini_set('error_log', '/dev/null');
        $response = $this->dispatch('boom', 'GET', null);
        ini_set('error_log', (string) $previous);
        $this->assertSame(500, $response->status());
        $this->assertFalse(str_contains(json_encode($response->body()), 'secret'));
    }

    public function testSessionLoginAndLogout(): void
    {
        $store = [];
        $session = new Session($store);
        $this->assertNull($session->user());
        $csrf = $session->login(new User(3, 'Zed', 'z@x.com', User::ROLE_USER));
        $this->assertSame('Zed', $session->user()->name);
        $this->assertTrue($session->isValidCsrf($csrf));
        $this->assertFalse($session->isValidCsrf(''));
        $session->logout();
        $this->assertNull($session->user());
    }
}
