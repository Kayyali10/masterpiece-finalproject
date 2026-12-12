<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotificationContactWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|notifications|contact_messages|personal_access_tokens)_table|add_admin_id_to_notifications|make_user_id_nullable_in_notifications|add_read_and_dismissal_timestamps/', basename($file))) {
                (require $file)->up();
            }
        }
    }

    private function admin(string $email): Admin
    {
        return Admin::create(['name' => 'Fixture', 'email' => $email, 'password' => 'fixture-password']);
    }

    public static function roles(): array
    {
        return [['user'], ['admin']];
    }

    #[DataProvider('roles')]
    public function test_recipient_workflow(string $role): void
    {
        $user = User::factory()->create();
        $admin = $this->admin('admin@example.test');
        $other = $role === 'user' ? User::factory()->create() : $this->admin('other@example.test');
        $owner = $role === 'user' ? $user : $admin;
        $send = $role === 'user' ? 'sendToUser' : 'sendToAdmin';
        $opposite = $role === 'user' ? 'sendToAdmin' : 'sendToUser';
        $item = NotificationService::$send($owner->id, 'Title', 'Message', 'system');
        $foreign = NotificationService::$send($other->id, 'Title', 'Message', 'system');
        $cross = NotificationService::$opposite(($role === 'user' ? $admin : $user)->id, 'Title', 'Message', 'system');
        $url = "/api/$role/notifications";
        $path = "$url/$item->id";
        $this->deleteJson($path)->assertUnauthorized();
        Sanctum::actingAs($owner);
        $this->getJson($url)->assertOk()->assertJsonPath('data.total', 1);
        foreach ([$foreign, $cross] as $hidden) {
            $this->getJson("$url/$hidden->id")->assertNotFound();
            $this->patchJson("$url/$hidden->id/read")->assertNotFound();
            $this->deleteJson("$url/$hidden->id")->assertNotFound();
        }
        $this->deleteJson($path)->assertConflict();
        $this->patchJson("$path/read")->assertOk();
        $time = $item->fresh()->read_at;
        $this->assertNotNull($time);
        $this->travel(2)->seconds();
        $this->patchJson("$path/read")->assertOk();
        $this->assertTrue($time->equalTo($item->fresh()->read_at));
        $this->patchJson("$path/unread")->assertOk()->assertJsonPath('data.read_at', null);
        $this->getJson("$url/unread-count")->assertJsonPath('data.unread_count', 1);
        $this->patchJson("$url/mark-all-as-read")->assertOk()->assertJsonPath('data.updated_count', 1);
        $time = $item->fresh()->read_at;
        $this->deleteJson($path)->assertNoContent();
        Sanctum::actingAs($owner->fresh());
        $this->deleteJson($path)->assertNoContent();
        $this->patchJson("$path/unread")->assertNotFound();
        $this->patchJson("$path/read")->assertNotFound();
        $this->getJson($path)->assertNotFound();
        $this->getJson($url)->assertJsonPath('data.total', 0);
        $this->getJson("$url/latest")->assertJsonCount(0, 'data.notifications')->assertJsonPath('data.unread_count', 0);
        $stored = Notification::withTrashed()->findOrFail($item->id);
        $this->assertTrue($stored->trashed() && $stored->read_at->equalTo($time));
        $this->assertSame('Message', $stored->message);
        $this->assertTrue($stored->created_at->equalTo($item->created_at));
        $legacy = NotificationService::$send($owner->id, 'Old', 'Old', 'system');
        $legacy->update(['is_read' => true]);
        $this->patchJson("$url/$legacy->id/read")->assertJsonPath('data.read_at', null);
        $unread = NotificationService::$send($owner->id, 'New', 'New', 'system');
        foreach ([$foreign, $cross] as $hidden) $hidden->update(['is_read' => true]);
        $this->deleteJson("$url/clear-read")->assertOk()->assertJsonPath('data.deleted_count', 1);
        $this->deleteJson("$url/clear-read")->assertJsonPath('data.deleted_count', 0);
        $this->assertSoftDeleted($legacy);
        $this->assertModelExists($unread);
        $this->assertSame(3, Notification::count());
        $this->getJson("$url/unread-count")->assertJsonPath('data.unread_count', 1);
    }

    public function test_contact_submission_and_replies(): void
    {
        $url = '/api/user/contact-messages';
        $owner = User::factory()->create();
        $admin = $this->admin('admin@example.test');
        $this->postJson($url)->assertUnauthorized();
        Sanctum::actingAs($owner);
        $this->postJson($url, ['message' => ''])->assertJsonValidationErrors('message');
        $body = str_repeat('ع', 10000);
        $this->postJson($url, ['message' => $body.'a'])->assertJsonValidationErrors('message');
        $id = $this->postJson($url, ['message' => $body, 'name' => 'other'])->assertCreated()
            ->assertJsonPath('data.name', $owner->name)->assertJsonPath('data.email', $owner->email)->json('data.id');
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("$url/$id")->assertNotFound();
        $reply = "/api/admin/contact-messages/$id/reply";
        $this->postJson($reply)->assertForbidden();
        Sanctum::actingAs($admin);
        $payload = ['admin_reply' => '<b>Fixture</b>'];
        $this->postJson($reply, $payload)->assertOk();
        $this->postJson($reply, $payload)->assertConflict();
        $this->patchJson($reply, $payload)->assertOk();
        $this->assertSame(1, Notification::where('user_id', $owner->id)->count());
        Sanctum::actingAs($owner);
        $this->getJson("$url/$id")->assertOk()->assertJsonPath('data.admin_reply', $payload['admin_reply'])
            ->assertJsonPath('data.status', 'replied')->assertJsonPath('data.message', $body);
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/admin/contact-messages/$id")->assertSuccessful();
        Sanctum::actingAs($owner);
        $this->getJson("$url/$id")->assertNotFound();
    }

    public function test_contact_failure_rolls_back_and_submissions_are_limited(): void
    {
        $this->admin('admin@example.test');
        Sanctum::actingAs(User::factory()->create());
        DB::statement("CREATE TRIGGER reject_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $url = '/api/user/contact-messages';
        $this->postJson($url, ['message' => 'fixture'])->assertStatus(500);
        $this->assertDatabaseCount('contact_messages', 0);
        for ($i = 1; $i < 10; $i++) $this->postJson($url)->assertUnprocessable();
        $this->postJson($url)->assertTooManyRequests();
    }
}

