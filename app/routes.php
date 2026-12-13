<?php
declare(strict_types=1);

use PetCare\Controllers\AppointmentController;
use PetCare\Controllers\AuthController;
use PetCare\Controllers\ChatController;
use PetCare\Controllers\DashboardController;
use PetCare\Controllers\FeedbackController;
use PetCare\Controllers\MessageController;
use PetCare\Controllers\NotificationController;
use PetCare\Controllers\PetController;
use PetCare\Controllers\RecordController;
use PetCare\Core\Router;

/** Route table: action => controller method, who may call it, and which HTTP verb. */
return static function (Router $r): Router {
    $get = 'GET';
    $post = 'POST';

    return $r
        // Authentication
        ->add('login', AuthController::class, 'login', Router::PUBLIC, $post)
        ->add('register', AuthController::class, 'register', Router::PUBLIC, $post)
        ->add('logout', AuthController::class, 'logout', Router::PUBLIC, $post)
        ->add('me', AuthController::class, 'me', Router::PUBLIC, $get)
        ->add('bootstrap', DashboardController::class, 'bootstrap', Router::AUTH, $get)
        // Pets (CRUD)
        ->add('pets_list', PetController::class, 'index', Router::AUTH, $get)
        ->add('pets_create', PetController::class, 'store', Router::AUTH, $post)
        ->add('pets_update', PetController::class, 'update', Router::AUTH, $post)
        ->add('pets_delete', PetController::class, 'destroy', Router::AUTH, $post)
        // Appointments
        ->add('appointments_list', AppointmentController::class, 'index', Router::AUTH, $get)
        ->add('appointments_create', AppointmentController::class, 'store', Router::AUTH, $post)
        ->add('appointments_update', AppointmentController::class, 'update', Router::AUTH, $post)
        ->add('appointments_cancel', AppointmentController::class, 'cancel', Router::AUTH, $post)
        ->add('appointments_review', AppointmentController::class, 'review', Router::ADMIN, $post)
        // Medical records (administrators write, owners read their own)
        ->add('records_list', RecordController::class, 'index', Router::AUTH, $get)
        ->add('records_create', RecordController::class, 'store', Router::ADMIN, $post)
        ->add('records_update', RecordController::class, 'update', Router::ADMIN, $post)
        ->add('records_delete', RecordController::class, 'destroy', Router::ADMIN, $post)
        // Messages
        ->add('messages_list', MessageController::class, 'index', Router::AUTH, $get)
        ->add('messages_users', MessageController::class, 'recipients', Router::ADMIN, $get)
        ->add('messages_send', MessageController::class, 'store', Router::AUTH, $post)
        ->add('messages_read', MessageController::class, 'markRead', Router::AUTH, $post)
        // Notifications and chatbot
        ->add('notifications', NotificationController::class, 'index', Router::AUTH, $get)
        ->add('read_notification', NotificationController::class, 'markRead', Router::AUTH, $post)
        ->add('chat', ChatController::class, 'reply', Router::AUTH, $post)
        ->add('feedback_submit', FeedbackController::class, 'store', Router::AUTH, $post)
        ->add('feedback_list', FeedbackController::class, 'index', Router::ADMIN, $get);
};
