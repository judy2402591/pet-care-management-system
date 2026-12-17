# Commented Pet Care Management System — Guide

This copy adds concise, function-and-section-level comments while keeping the original application logic unchanged. The comments are intended to help you study the project and explain its structure during a university discussion.

## Project structure

- `app/Controllers/` — receives requests and coordinates the response.
- `app/Core/` — reusable framework pieces such as routing, requests, responses, sessions, validation, views, and database access.
- `app/Models/` — represents application data and its behavior.
- `app/Repositories/` — reads and writes application data in the database.
- `app/Services/` — contains business rules, including authentication, appointments, reminders, chatbot, pets, records, and messages.
- `app/Views/` — PHP templates rendered for the user interface.
- `js/` — browser-side behavior, API calls, page rendering, forms, and widgets.
- `database/` — MySQL schema and reset scripts.
- `cron/` — scheduled reminder processing.
- `tests/` — automated tests for application behavior.
- `design/` — architecture, data, and UI documentation.

## Comment convention

Comments explain the purpose of a class or function and the intent of important code sections. They do not repeat every individual line. For exact behavior, always follow the method body and its calls to other classes.

## Important

The original code is preserved apart from added comments. This commented copy has not been executed against your local XAMPP/MySQL setup, so test it in a separate folder before replacing your working project.
