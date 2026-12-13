<?php
declare(strict_types=1);

namespace PetCare\Core;

use Closure;
use PetCare\Core\Exceptions\AuthenticationException;
use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\HttpException;
use Throwable;

/**
 * Front controller for api.php. It maps `?action=` to a controller method and
 * enforces the HTTP verb, authentication, role and CSRF rules for that route.
 */
final class Router
{
    public const PUBLIC = 'public';   // anyone
    public const AUTH = 'auth';       // any signed-in user
    public const ADMIN = 'admin';     // administrators only

    /** @var array<string,array{controller:string,method:string,access:string,verb:string}> */
    private array $routes = [];

    public function add(string $action, string $controller, string $method, string $access, string $verb): self
    {
        $this->routes[$action] = compact('controller', 'method', 'access', 'verb');
        return $this;
    }

    public function has(string $action): bool
    {
        return isset($this->routes[$action]);
    }

    /** @param Closure(string):Controller $controllers resolves a controller class to an instance */
    public function dispatch(Request $request, Session $session, Closure $controllers): Response
    {
        try {
            $route = $this->routes[$request->action()] ?? null;
            if ($route === null) {
                return Response::error('Unknown action.', 404);
            }
            if ($request->method() !== $route['verb']) {
                return Response::error('Method not allowed.', 405);
            }

            $user = $session->user();
            if ($route['access'] !== self::PUBLIC) {
                if ($user === null) {
                    throw new AuthenticationException();
                }
                if ($route['access'] === self::ADMIN && !$user->isAdmin()) {
                    throw new AuthorizationException('Administrator access required.');
                }
                if ($request->isPost() && !$session->isValidCsrf($request->header('X-CSRF-Token'))) {
                    return Response::error('Security token expired. Refresh the page and try again.', 419);
                }
            }

            $controller = $controllers($route['controller']);
            return $controller->{$route['method']}($request, $user);
        } catch (HttpException $e) {
            return Response::error($e->getMessage(), $e->status());
        } catch (Throwable $e) {
            error_log('PetCare error: ' . $e->getMessage());
            return Response::error('The request could not be completed.', 500);
        }
    }
}
