# Context diagram

```mermaid
flowchart TB
  Owner[Pet owner] -->|Profile, pet, appointment, message data| System((PetCare Management System))
  System -->|Appointments, records, reminders, replies| Owner
  Admin[Clinic administrator] -->|Appointment decisions, care records, replies| System
  System -->|Owner and pet information, requests, inbox| Admin
  System <--> DB[(MySQL petcare_db)]
  Scheduler[Windows Task Scheduler] -->|Runs reminder job| System
```
