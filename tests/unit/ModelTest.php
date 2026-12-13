<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PetCare\Models\Appointment;
use PetCare\Models\MenuItem;
use PetCare\Models\Pet;
use PetCare\Models\User;

final class ModelTest extends TestCase
{
    public function testUserRolesAndPasswordCheck(): void
    {
        $user = new User(1, 'Ann', 'ann@x.com', User::ROLE_ADMIN, password_hash('secret123', PASSWORD_DEFAULT));
        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->verifyPassword('secret123'));
        $this->assertFalse($user->verifyPassword('wrong'));
    }

    public function testUserArrayNeverContainsPasswordHash(): void
    {
        $user = new User(1, 'Ann', 'ann@x.com', User::ROLE_USER, 'hash');
        $this->assertSame(['id' => 1, 'name' => 'Ann', 'email' => 'ann@x.com', 'role' => 'user'], $user->toArray());
    }

    public function testPetOwnershipRules(): void
    {
        $pet = new Pet(5, 10, 'Bella', 'Dog', '', '', '');
        $owner = new User(10, 'O', 'o@x.com', User::ROLE_USER);
        $other = new User(11, 'P', 'p@x.com', User::ROLE_USER);
        $admin = new User(1, 'A', 'a@x.com', User::ROLE_ADMIN);
        $this->assertTrue($pet->canBeManagedBy($owner));
        $this->assertFalse($pet->canBeManagedBy($other));
        $this->assertTrue($pet->canBeManagedBy($admin));
    }

    public function testAppointmentFromRowTrimsSeconds(): void
    {
        $a = Appointment::fromRow(['id' => '3', 'owner_id' => '1', 'pet_id' => '2', 'appointment_date' => '2026-01-01',
            'appointment_time' => '09:30:00', 'reason' => 'Check', 'status' => 'Pending']);
        $this->assertSame('09:30', $a->time);
        $this->assertTrue($a->isPending());
    }

    public function testMenuItemVisibilityAndChildren(): void
    {
        $parent = new MenuItem(1, null, 'Admin', null, 'admin');
        $parent->addChild(new MenuItem(2, 1, 'Dash', 'admin.php', 'admin'));
        $this->assertTrue($parent->hasChildren());
        $this->assertTrue($parent->isVisibleTo('admin'));
        $this->assertFalse($parent->isVisibleTo('user'));
        $this->assertTrue((new MenuItem(3, null, 'Home', 'home.php', 'all'))->isVisibleTo('user'));
    }
}
