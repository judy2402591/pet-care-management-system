<?php
declare(strict_types=1);

/**
 * Run every minute (Windows Task Scheduler or cron). Creates a notification
 * 30 minutes before each confirmed appointment.
 */
require_once __DIR__ . '/../app/bootstrap.php';

use PetCare\Core\Database;
use PetCare\Repositories\AppointmentRepository;
use PetCare\Repositories\NotificationRepository;
use PetCare\Services\ReminderService;

$pdo = Database::getInstance()->connection();
$service = new ReminderService(new AppointmentRepository($pdo), new NotificationRepository($pdo));

try {
    $reminded = $service->createDueReminders(new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)));
    echo count($reminded) . " reminder(s) created.\n";
} catch (Throwable $e) {
    error_log('PetCare reminder error: ' . $e->getMessage());
    echo "Reminder job failed.\n";
    exit(1);
}
