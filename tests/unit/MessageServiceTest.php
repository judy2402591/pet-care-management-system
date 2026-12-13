<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Models\User;
use PetCare\Repositories\MessageRepository;
use PetCare\Repositories\UserRepository;
use PetCare\Services\MessageService;

final class MessageServiceTest extends TestCase
{
    private MessageService $service;
    private \PDO $pdo;
    private User $admin;
    private User $owner;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        [$this->admin, $this->owner] = TestDatabase::seedUsers($this->pdo);
        $this->service = new MessageService(new MessageRepository($this->pdo), new UserRepository($this->pdo));
    }

    public function testOwnerMessageGoesToAdministrator(): void
    {
        $this->service->send($this->owner, ['subject' => 'Hi', 'body' => 'Question', 'recipient_id' => $this->owner->id]);
        $inbox = $this->service->listFor($this->admin);
        $this->assertCount(1, $inbox);
        $this->assertSame($this->admin->id, $inbox[0]->recipientId);
    }

    public function testAdminMustChooseAnOwner(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->service->send($this->admin, ['subject' => 'S', 'body' => 'B', 'recipient_id' => $this->admin->id]));
        $this->service->send($this->admin, ['subject' => 'S', 'body' => 'B', 'recipient_id' => $this->owner->id]);
        $this->assertCount(1, $this->service->listFor($this->owner));
    }

    public function testValidation(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->service->send($this->owner, ['subject' => '', 'body' => 'B']));
        $this->assertThrows(ValidationException::class, fn () => $this->service->send($this->owner, ['subject' => 'S', 'body' => str_repeat('x', 5001)]));
    }

    public function testOnlyAdminCanListRecipients(): void
    {
        $this->assertCount(1, $this->service->recipientsFor($this->admin));
        $this->assertThrows(AuthorizationException::class, fn () => $this->service->recipientsFor($this->owner));
    }

    public function testMessagesArePrivate(): void
    {
        $this->service->send($this->owner, ['subject' => 'S', 'body' => 'B']);
        $stranger = (new UserRepository($this->pdo))->create('X', 'x@x.com', 'password1');
        $this->assertCount(0, $this->service->listFor($stranger));
    }
}
