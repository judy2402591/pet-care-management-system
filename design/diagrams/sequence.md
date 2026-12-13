# Sequence diagram — appointment request

```mermaid
sequenceDiagram
  actor Owner
  participant UI as js/forms.js
  participant API as api.php + Router
  participant Ctl as AppointmentController
  participant Svc as AppointmentService
  participant Repo as Pet/AppointmentRepository
  participant DB as MySQL
  Owner->>UI: Submit appointment form (HTML5 + date checks)
  UI->>API: POST ?action=appointments_create + X-CSRF-Token
  API->>API: Verb, session, role and CSRF checks
  API->>Ctl: store(request, user)
  Ctl->>Svc: create(owner, data)
  Svc->>Svc: Validator: pet id, date not in past, time, reason
  Svc->>Repo: find pet, verify it belongs to the owner
  Svc->>Repo: create(Pending)
  Repo->>DB: INSERT (prepared statement)
  DB-->>Repo: id
  Repo-->>Svc: Appointment
  Svc-->>Ctl: Appointment
  Ctl-->>API: Response 201 JSON
  API-->>UI: JSON (or 422 / 403 / 419 with message)
  UI-->>Owner: Refresh list and show confirmation
```
