# Class diagram

```mermaid
classDiagram
  class Controller { <<abstract>> #ok() #toArrays() #id() }
  class Repository { <<abstract>> #run() #insertedId() }
  class Router { +add() +dispatch() }
  class Database { <<singleton>> -instance +getInstance() +connection() }
  class ControllerFactory { +make(class) }
  class Validator { +requiredString() +email() +password() +oneOf() +date() +time() +positiveInt() }
  class User { +id +name +email +role +isAdmin() +verifyPassword() }
  class Pet { +canBeManagedBy(user) +isOwnedBy(user) }
  class Appointment { +isPending() }
  class MedicalRecord
  class Message
  class MenuItem { +parentId +children() +addChild() +isVisibleTo(role) }
  class PetController
  class AppointmentController
  class RecordController
  class AuthController
  class MessageController
  class PageController { +resolve(page,user) +show() }
  class PetService { +listFor() +create() +update() +delete() }
  class AppointmentService { +create() +update() +cancel() +review() }
  class MedicalRecordService { +create() +update() +delete() }
  class AuthService { +register() +authenticate() }
  class MessageService { +send() +listFor() }
  class ReminderService { +createDueReminders(now) }
  class MenuService { +treeFor(role) +buildTree() }
  class ChatbotService { +reply() }
  class ChatRule { <<interface>> +matches() +answer() }
  class KeywordRule
  class PetRepository
  class AppointmentRepository
  class MedicalRecordRepository
  class UserRepository
  class MessageRepository
  class MenuRepository
  Controller <|-- PetController
  Controller <|-- AppointmentController
  Controller <|-- RecordController
  Controller <|-- AuthController
  Controller <|-- MessageController
  Repository <|-- PetRepository
  Repository <|-- AppointmentRepository
  Repository <|-- MedicalRecordRepository
  Repository <|-- UserRepository
  Repository <|-- MessageRepository
  Repository <|-- MenuRepository
  ChatRule <|.. KeywordRule
  ChatbotService o-- ChatRule
  Router --> Controller
  ControllerFactory ..> Controller : creates
  Database ..> Repository : PDO
  PetController --> PetService
  AppointmentController --> AppointmentService
  RecordController --> MedicalRecordService
  AuthController --> AuthService
  MessageController --> MessageService
  PageController --> MenuService
  PetService --> PetRepository
  PetService --> Validator
  AppointmentService --> AppointmentRepository
  AppointmentService --> PetRepository
  MedicalRecordService --> MedicalRecordRepository
  AuthService --> UserRepository
  MessageService --> MessageRepository
  ReminderService --> AppointmentRepository
  MenuService --> MenuRepository
  MenuItem "0..*" --> "0..1" MenuItem : parent
  PetRepository ..> Pet
  AppointmentRepository ..> Appointment
  UserRepository ..> User
  MenuRepository ..> MenuItem
```
