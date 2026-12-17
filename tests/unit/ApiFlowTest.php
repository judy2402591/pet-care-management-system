<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PDO;
use PetCare\Core\ControllerFactory;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Core\Router;
use PetCare\Core\Session;

/** End-to-end: router -> controller -> service -> repository -> SQLite. */
final class ApiFlowTest extends TestCase
{
    private Router $router;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        TestDatabase::seedUsers($this->pdo);
        $this->router = (require __DIR__ . '/../../app/routes.php')(new Router());
    }

    /** Simulates one browser: its own session store and CSRF token. */
    private function client(): callable
    {
        $store = [];
        $session = new Session($store);
        $factory = new ControllerFactory($this->pdo, $session);
        $token = '';
        return function (string $action, ?array $body = null) use ($session, $factory, &$token): Response {
            $request = new Request($body === null ? 'GET' : 'POST', $action, $body ?? [], ['x-csrf-token' => $token]);
            $response = $this->router->dispatch($request, $session, fn (string $c) => $factory->make($c));
            if (isset($response->body()['csrf'])) {
                $token = $response->body()['csrf'];
            }
            return $response;
        };
    }

    public function testRegisterLoginAndWrongPassword(): void
    {
        $call = $this->client();
        $this->assertSame(201, $call('register', ['name' => 'New User', 'email' => 'new@x.com', 'password' => 'password1'])->status());
        $this->assertSame(409, $call('register', ['name' => 'New User', 'email' => 'new@x.com', 'password' => 'password1'])->status());
        $this->assertSame(422, $call('login', ['email' => 'new@x.com', 'password' => 'bad'])->status());
        $this->assertSame(200, $call('login', ['email' => 'new@x.com', 'password' => 'password1'])->status());
        $this->assertSame('new@x.com', $call('me')->body()['user']['email']);
    }

    public function testPetCrudThroughTheApi(): void
    {
        $call = $this->client();
        $call('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);

        $created = $call('pets_create', ['name' => 'Bella', 'species' => 'Dog']);
        $this->assertSame(201, $created->status());
        $id = $created->body()['id'];

        $this->assertSame(1, count($call('pets_list')->body()['pets']));
        $this->assertSame('Luna', $call('pets_update', ['id' => $id, 'name' => 'Luna', 'species' => 'Cat'])->body()['pet']['name']);
        $this->assertSame(422, $call('pets_create', ['name' => '', 'species' => 'Dog'])->status());
        $this->assertSame(200, $call('pets_delete', ['id' => $id])->status());
        $this->assertSame(0, count($call('pets_list')->body()['pets']));
    }

    public function testAppointmentWorkflowAcrossRoles(): void
    {
        $owner = $this->client();
        $admin = $this->client();
        $owner('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);
        $admin('login', ['email' => 'admin@petcare.test', 'password' => 'Admin123!']);

        $petId = $owner('pets_create', ['name' => 'Bella', 'species' => 'Dog'])->body()['id'];
        $booked = $owner('appointments_create', ['petId' => $petId, 'date' => '2099-01-01', 'time' => '10:00', 'reason' => 'Check-up']);
        $this->assertSame(201, $booked->status());
        $id = $booked->body()['id'];

        $this->assertSame(403, $owner('appointments_review', ['id' => $id, 'status' => 'Confirmed'])->status());
        $this->assertSame('Confirmed', $admin('appointments_review', ['id' => $id, 'status' => 'Confirmed'])->body()['appointment']['status']);
        $this->assertSame(422, $owner('appointments_cancel', ['id' => $id])->status());
    }

    public function testRecordsAreAdminWritableOwnerReadable(): void
    {
        $owner = $this->client();
        $admin = $this->client();
        $owner('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);
        $admin('login', ['email' => 'admin@petcare.test', 'password' => 'Admin123!']);
        $petId = $owner('pets_create', ['name' => 'Bella', 'species' => 'Dog'])->body()['id'];
        $record = ['petId' => $petId, 'type' => 'Vaccination', 'details' => 'Rabies', 'date' => '2020-01-01', 'next' => '2099-01-01'];

        $this->assertSame(403, $owner('records_create', $record)->status());
        $this->assertSame(201, $admin('records_create', $record)->status());
        $this->assertSame(1, count($owner('records_list')->body()['records']));
        $this->assertSame(200, $admin('records_delete', ['id' => $admin('records_list')->body()['records'][0]['id']])->status());
    }

    public function testBootstrapBundlesTheUsersData(): void
    {
        $call = $this->client();
        $call('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);
        $call('pets_create', ['name' => 'Bella', 'species' => 'Dog']);
        $state = $call('bootstrap')->body()['state'];
        $this->assertSame(1, count($state['pets']));
        $this->assertSame([], $state['appointments']);
    }

    public function testChatAndNotificationEndpointsRequireLogin(): void
    {
        $call = $this->client();
        $this->assertSame(401, $call('chat', ['message' => 'hi'])->status());
        $call('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);
        $this->assertContains('PetCare assistant', $call('chat', ['message' => 'hello'])->body()['reply']);
        $this->assertSame([], $call('notifications')->body()['notifications']);
    }

    public function testLogoutEndsTheSession(): void
    {
        $call = $this->client();
        $call('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);
        $call('logout', []);
        $this->assertSame(401, $call('pets_list')->status());
    }

    public function testFeedbackSubmitAndAdminListThroughTheApi(): void
    {
        $owner = $this->client();
        $admin = $this->client();
        $this->assertSame(401, $owner('feedback_submit', ['rating' => 5, 'category' => 'Usability'])->status());

        $owner('login', ['email' => 'owner@petcare.test', 'password' => 'Owner123!']);
        $admin('login', ['email' => 'admin@petcare.test', 'password' => 'Admin123!']);

        $created = $owner('feedback_submit', ['rating' => 5, 'category' => 'Usability', 'comment' => 'Great app']);
        $this->assertSame(201, $created->status());
        $this->assertSame(403, $owner('feedback_list')->status());

        $list = $admin('feedback_list');
        $this->assertSame(200, $list->status());
        $this->assertSame(1, count($list->body()['feedback']));
        $this->assertSame('Great app', $list->body()['feedback'][0]['comment']);
    }
}
