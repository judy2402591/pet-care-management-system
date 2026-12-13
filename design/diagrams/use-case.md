# Use-case diagram

```mermaid
flowchart LR
  Owner[Pet owner] --- UC1((Register / sign in))
  Owner --- UC2((Manage pet profiles))
  Owner --- UC3((Request / cancel appointment))
  Owner --- UC4((View care records))
  Owner --- UC5((Message clinic))
  Owner --- UC6((View reminders))
  Admin[Administrator] --- UC1
  Admin --- UC7((View all pets and owners))
  Admin --- UC8((Confirm / reject appointments))
  Admin --- UC9((Manage care records))
  Admin --- UC10((Reply to messages))
  UC1 --> Auth[(Authentication and role checks)]
```
