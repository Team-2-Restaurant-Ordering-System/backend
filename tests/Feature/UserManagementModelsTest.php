<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_permission_many_to_many_and_pivot_relationships(): void
    {
        $role = Role::create([
            'name' => 'cashier',
            'description' => 'Handles customer payments',
        ]);

        $permission = Permission::create([
            'name' => 'payments.process',
            'description' => 'Can process payments',
        ]);

        $role->permissions()->attach($permission->id);

        $this->assertCount(1, $role->permissions);
        $this->assertTrue($role->permissions->first()->is($permission));
        $this->assertCount(1, $permission->roles);
        $this->assertTrue($permission->roles->first()->is($role));
        $this->assertCount(1, $role->rolePermissions);
        $this->assertCount(1, $permission->rolePermissions);

        $pivot = RolePermission::query()->firstOrFail();
        $this->assertTrue($pivot->role->is($role));
        $this->assertTrue($pivot->permission->is($permission));
    }

    public function test_user_and_role_relation_definitions(): void
    {
        $role = new Role;
        $user = new User;

        $this->assertInstanceOf(HasMany::class, $role->users());
        $this->assertInstanceOf(BelongsTo::class, $user->role());
    }

    public function test_user_casts_audit_logs_payments_and_notifications_relationships(): void
    {
        $user = User::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'secret123',
        ]);

        $this->assertTrue(Hash::check('secret123', $user->password));

        $log = AuditLog::create([
            'user_id' => $user->id,
            'action' => 'login',
            'description' => 'User logged in',
            'ip_address' => '127.0.0.1',
        ]);

        $order = Order::query()->forceCreate([]);
        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'user_id' => $user->id,
        ]);

        $unread = Notification::factory()->unread()->create([
            'user_id' => $user->id,
            'type' => NotificationType::OrderPlaced,
        ]);
        $read = Notification::factory()->read()->create([
            'user_id' => $user->id,
            'type' => NotificationType::PaymentReceived,
        ]);

        $this->assertTrue($log->user->is($user));
        $this->assertCount(1, $user->auditLogs);
        $this->assertTrue($user->auditLogs->first()->is($log));
        $this->assertCount(1, $user->payments);
        $this->assertTrue($user->payments->first()->is($payment));
        $this->assertCount(2, $user->notifications);
        $this->assertCount(1, $user->unreadNotifications);
        $this->assertTrue($user->unreadNotifications->first()->is($unread));
        $this->assertCount(1, $user->readNotifications);
        $this->assertTrue($user->readNotifications->first()->is($read));
    }
}
