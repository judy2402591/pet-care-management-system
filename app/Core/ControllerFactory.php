<?php
declare(strict_types=1);

namespace PetCare\Core;

use InvalidArgumentException;
use PDO;
use PetCare\Controllers\AppointmentController;
use PetCare\Controllers\AuthController;
use PetCare\Controllers\ChatController;
use PetCare\Controllers\DashboardController;
use PetCare\Controllers\FeedbackController;
use PetCare\Controllers\MessageController;
use PetCare\Controllers\NotificationController;
use PetCare\Controllers\PetController;
use PetCare\Controllers\RecordController;
use PetCare\Repositories\AppointmentRepository;
use PetCare\Repositories\MedicalRecordRepository;
use PetCare\Repositories\MessageRepository;
use PetCare\Repositories\NotificationRepository;
use PetCare\Repositories\PetRepository;
use PetCare\Repositories\UserRepository;
use PetCare\Services\AppointmentService;
use PetCare\Services\AuthService;
use PetCare\Services\ChatbotService;
use PetCare\Services\MedicalRecordService;
use PetCare\Services\MessageService;
use PetCare\Services\PetService;
use PetCare\Services\FeedbackService;

/**
 * Factory pattern: the single place that knows how to wire a controller with
 * its services and repositories (constructor injection).
 */
final class ControllerFactory
{
    public function __construct(private readonly PDO $pdo, private readonly Session $session)
    {
    }

    public function make(string $class): Controller
    {
        $users = new UserRepository($this->pdo);
        $pets = new PetRepository($this->pdo);
        $appointments = new AppointmentRepository($this->pdo);
        $records = new MedicalRecordRepository($this->pdo);

        return match ($class) {
            AuthController::class         => new AuthController(new AuthService($users), $this->session),
            PetController::class          => new PetController(new PetService($pets)),
            AppointmentController::class  => new AppointmentController(new AppointmentService($appointments, $pets)),
            RecordController::class       => new RecordController(new MedicalRecordService($records, $pets)),
            MessageController::class      => new MessageController(new MessageService(new MessageRepository($this->pdo), $users)),
            NotificationController::class => new NotificationController(new NotificationRepository($this->pdo)),
            ChatController::class         => new ChatController(new ChatbotService()),
            FeedbackController::class     => new FeedbackController(new FeedbackService($this->pdo)),
            DashboardController::class    => new DashboardController(
                new PetService($pets),
                new AppointmentService($appointments, $pets),
                new MedicalRecordService($records, $pets),
                $this->session
            ),
            default => throw new InvalidArgumentException("Unknown controller: $class"),
        };
    }
}
