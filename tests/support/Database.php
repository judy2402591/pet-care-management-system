<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PDO;
use PetCare\Models\User;
use PetCare\Repositories\UserRepository;

/** Builds a throw-away in-memory SQLite database with the PetCare tables. */
final class TestDatabase
{
    public static function create(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec("
            CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
              password_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'user', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
            CREATE TABLE pets (id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
              name TEXT NOT NULL, species TEXT NOT NULL, breed TEXT NOT NULL DEFAULT '', age TEXT NOT NULL DEFAULT '',
              notes TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
            CREATE TABLE appointments (id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
              pet_id INTEGER NOT NULL REFERENCES pets(id) ON DELETE CASCADE, reason TEXT NOT NULL,
              appointment_date TEXT NOT NULL, appointment_time TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'Pending',
              reminder_sent INTEGER NOT NULL DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
            CREATE TABLE medical_records (id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
              pet_id INTEGER NOT NULL REFERENCES pets(id) ON DELETE CASCADE, record_type TEXT NOT NULL, details TEXT,
              record_date TEXT NOT NULL, next_due TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
            CREATE TABLE notifications (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
              appointment_id INTEGER REFERENCES appointments(id) ON DELETE CASCADE, title TEXT NOT NULL, message TEXT NOT NULL,
              scheduled_for TEXT NOT NULL, sent_at TEXT, is_read INTEGER NOT NULL DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP,
              UNIQUE (appointment_id, title));
            CREATE TABLE messages (id INTEGER PRIMARY KEY AUTOINCREMENT, sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
              recipient_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, subject TEXT NOT NULL, body TEXT NOT NULL,
              is_read INTEGER NOT NULL DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
            CREATE TABLE feedback (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, rating INTEGER NOT NULL, category TEXT NOT NULL, comment TEXT NOT NULL DEFAULT '', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
            CREATE TABLE menu_items (id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER REFERENCES menu_items(id) ON DELETE CASCADE,
              title TEXT NOT NULL, url TEXT, audience TEXT NOT NULL DEFAULT 'all', sort_order INTEGER NOT NULL DEFAULT 0,
              is_active INTEGER NOT NULL DEFAULT 1);
        ");
        return $pdo;
    }

    /** Seeds the same menu rows as database/schema.sql. */
    public static function seedMenu(PDO $pdo): void
    {
        $pdo->exec("INSERT INTO menu_items (id, parent_id, title, url, audience, sort_order) VALUES
          (1, NULL, 'Home', 'home.php', 'all', 10),
          (2, NULL, 'My care', NULL, 'user', 20),
          (3, 2, 'My pets', 'pets.php', 'user', 1),
          (4, 2, 'Appointments', 'appointments.php', 'user', 2),
          (5, 2, 'Care records', 'records.php', 'user', 3),
          (6, NULL, 'Administration', NULL, 'admin', 20),
          (7, 6, 'Admin dashboard', 'admin.php', 'admin', 1),
          (8, 6, 'Appointment requests', 'admin-appointments.php', 'admin', 2),
          (9, 6, 'Medical records', 'admin-records.php', 'admin', 3),
          (11, 6, 'Pet directory', 'pets.php', 'admin', 4),
          (10, NULL, 'Messages', 'messages.php', 'all', 30)");
    }

    /** @return array{0:User,1:User} [admin, owner] */
    public static function seedUsers(PDO $pdo): array
    {
        $users = new UserRepository($pdo);
        return [
            $users->create('Admin', 'admin@petcare.test', 'Admin123!', User::ROLE_ADMIN),
            $users->create('Owner One', 'owner@petcare.test', 'Owner123!'),
        ];
    }
}
