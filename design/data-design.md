# Data design

| Table | Purpose | Main relationships |
|---|---|---|
| users | Accounts, password hashes and role (`admin` / `user`) | Parent of pets, appointments, records, notifications and messages |
| pets | Pet profile and owner | `owner_id` → users |
| appointments | Visit requests and status | `owner_id` → users; `pet_id` → pets |
| medical_records | Care history and next-due dates | `owner_id` → users; `pet_id` → pets |
| notifications | Scheduled and delivered reminders | `user_id` → users; optional `appointment_id` → appointments |
| messages | Private owner/administrator communication | `sender_id`, `recipient_id` → users |
| menu_items | Dynamic navigation menu; **self-referencing**: `parent_id` → menu_items.id (group → child links), `audience` (`all`/`user`/`admin`), `sort_order`, `is_active` | `parent_id` → menu_items (cascade) |

All primary/foreign keys use `BIGINT UNSIGNED`, tables use InnoDB, text uses `utf8mb4`, and SQL uses PDO prepared statements. Foreign keys cascade on account/pet deletion. Unique email prevents duplicate accounts.
