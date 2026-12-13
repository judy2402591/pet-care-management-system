# Project plan and task distribution

| Work package | Tasks | Deliverable |
|---|---|---|
| Requirements | Confirm user/admin workflows and data fields | Feature checklist |
| Design | Use-case, context, sequence, class and architecture diagrams | `design/diagrams/` |
| Data design | Define entities, keys, constraints and indexes | `database/schema.sql` |
| UI design | Shared layout, dynamic menu, forms and feedback | `app/Views`, `style.css`, `js/` |
| Backend | Authentication, sessions, CSRF, role checks, validation and CRUD (MVC + services + repositories) | `api.php`, `app/` |
| Communication | Owner/admin inbox and message persistence | `messages.php`, `messages` table |
| Quality | Automated unit tests (`php tests/run.php`) and PHP/JS syntax checks | `tests/`, `VALIDATION_REPORT.txt` |
| Deployment | XAMPP setup and database installation | `README_SETUP.txt` |

Suggested team split: UI developer (pages/CSS/JS), backend developer (controllers/services/repositories/API), database & QA developer (schema, test cases, installation verification). For an individual project, complete the packages in the order above. No SDD document is included, as requested.
