# Automated unit tests

From the project root:

```bash
C:\xampp\php\php.exe tests\run.php
```

The tests need the `pdo_sqlite` extension (enabled by default in XAMPP) and **no MySQL**: each test builds a fresh in-memory SQLite copy of the schema, so repositories, services, the router and the page controller are exercised with real SQL.

Covered: Validator, models, AuthService (register/login), PetService, AppointmentService, MedicalRecordService, MessageService, ReminderService, MenuService (self-referencing menu), ChatbotService (strategies), Router (404/405/401/403/419/500), Session, Database singleton, PageController role guards and menu output, and API flows through router → controller → service → repository.
