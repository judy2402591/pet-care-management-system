# Architecture and design patterns

## MVC structure
| Layer | Where | Responsibility |
|---|---|---|
| **Model** | `app/Models/` (`User`, `Pet`, `Appointment`, `MedicalRecord`, `Message`, `Notification`, `MenuItem`) | Entities and their own rules (`Pet::canBeManagedBy`, `Appointment::isPending`, `User::verifyPassword`) |
| **View** | `app/Views/` (`layout`, `partials/header`, `partials/menu`, `partials/footer`, `auth/*`) and `js/views.js` | Server-rendered layout, dynamic menu and sign-in forms; browser-rendered page content from JSON |
| **Controller** | `app/Controllers/` | `PageController` serves HTML pages; `Auth/Pet/Appointment/Record/Message/Notification/Chat/DashboardController` serve the JSON API |
| Service | `app/Services/` | Business rules and validation (`AuthService`, `PetService`, `AppointmentService`, `MedicalRecordService`, `MessageService`, `ReminderService`, `ChatbotService`, `MenuService`) |
| Repository | `app/Repositories/` | All SQL (PDO prepared statements) |
| Core | `app/Core/` | `Router`, `Request`, `Response`, `Session`, `Validator`, `Database`, `ControllerFactory`, `View`, exceptions |

Request flow: `api.php` → `Router` (verb, login, role and CSRF checks from `app/routes.php`) → Controller → Service (validation, authorization) → Repository → MySQL, and back as a `Response`. HTML pages: `home.php` … → `PageController` (role guard) → `View::render('layout')`.

## Design patterns
1. **Singleton** – `Core\Database` has a private constructor/clone and `getInstance()`; one PDO connection per request.
2. **Repository** – one repository class per aggregate, all extending `Repository`; services never contain SQL.
3. **Front Controller** – `api.php` + `Core\Router` is the single entry point for the API; routes are data in `app/routes.php`.
4. **Strategy** – `Services\Chat\ChatRule` is a strategy interface; `KeywordRule` instances are interchangeable answer strategies used by `ChatbotService`.
5. **Factory** – `Core\ControllerFactory` builds controllers with their injected services and repositories.

## OOP principles
Encapsulation (private/readonly state, models expose behaviour), inheritance (`Controller`, `Repository`, `HttpException` subclasses), abstraction/polymorphism (`ChatRule`), dependency injection (constructor injection everywhere, enabling the unit tests).

## Authentication and roles
Passwords use `password_hash`/`password_verify`; PHP sessions (HttpOnly, SameSite) hold the user; roles are `admin` and `user`. Route access is declared in `app/routes.php` (`PUBLIC`, `AUTH`, `ADMIN`) and page access in `PageController`; services re-check ownership (an owner can only touch their own pets/appointments).

## Dynamic menu (self reference)
Table `menu_items` has `parent_id` referencing `menu_items.id`. `MenuRepository` loads the active rows visible to a role, `MenuService::buildTree()` nests children under parents, and `partials/menu.php` renders it recursively (a parent becomes a drop-down group). Adding a row to the table adds a menu entry with no code change.
