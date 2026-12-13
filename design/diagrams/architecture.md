# Architecture diagram

```mermaid
flowchart TB
  Browser[Browser: PHP layout + js/views.js, forms.js] -->|HTML pages| Page[home.php, pets.php ... -> PageController]
  Browser -->|JSON fetch| Api[api.php front controller]
  Page --> Menu[MenuService -> MenuRepository]
  Page --> Views[app/Views layout, header, recursive menu]
  Api --> Router[Router: verb, role, CSRF]
  Router --> Factory[ControllerFactory]
  Factory --> Controllers[Controllers]
  Controllers --> Services[Services: validation + business rules]
  Services --> Repos[Repositories: PDO prepared statements]
  Menu --> Repos
  Repos --> DBS[Database singleton]
  DBS --> DB[(MySQL petcare_db)]
  Scheduler[Task Scheduler] --> Cron[cron/send_reminders.php -> ReminderService]
  Cron --> Repos
```

MVC with a service and repository layer: controllers stay thin, services hold the rules, repositories hold the SQL, models carry data and entity behaviour, and views render the layout and dynamic menu.
