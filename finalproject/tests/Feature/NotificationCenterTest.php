<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|notifications)_table|add_admin_id_to_notifications|make_user_id_nullable_in_notifications|add_read_and_dismissal_timestamps/',basename($file))) (require $file)->up();
        }
    }

    public function test_search_and_pagination_use_the_complete_recipient_collection(): void
    {
        $owner=User::factory()->create();$other=User::factory()->create();
        foreach (range(1,12) as $index) Notification::create(['user_id'=>$owner->id,'title'=>"Owner $index",'message'=>$index===1?'Needle outside first page':'Message','type'=>'order','is_read'=>$index===2]);
        Notification::create(['user_id'=>$other->id,'title'=>'Foreign needle','message'=>'Needle outside first page','type'=>'order']);
        Sanctum::actingAs($owner);
        $this->getJson('/api/user/notifications?per_page=10')->assertOk()->assertJsonPath('data.total',12)->assertJsonPath('data.last_page',2)->assertJsonCount(10,'data.data');
        $this->getJson('/api/user/notifications?search=Needle&type=order&is_read=0')->assertOk()->assertJsonPath('data.total',1)->assertJsonPath('data.data.0.user_id',$owner->id)->assertJsonPath('data.data.0.title','Owner 1');
        $this->getJson('/api/user/notifications?is_read=1')->assertJsonPath('data.total',1);
        $this->getJson('/api/user/notifications?type=unsupported')->assertUnprocessable();
        $this->getJson('/api/user/notifications?search='.str_repeat('x',256))->assertUnprocessable();
    }

    public function test_global_actions_keep_unread_and_other_recipient_notifications(): void
    {
        $owner=User::factory()->create();$other=User::factory()->create();
        $unread=Notification::create(['user_id'=>$owner->id,'title'=>'Unread','message'=>'Message','type'=>'system']);
        $read=Notification::create(['user_id'=>$owner->id,'title'=>'Read','message'=>'Message','type'=>'system','is_read'=>true]);
        $foreign=Notification::create(['user_id'=>$other->id,'title'=>'Other','message'=>'Message','type'=>'system','is_read'=>true]);
        Sanctum::actingAs($owner);
        $this->deleteJson('/api/user/notifications/clear-read')->assertOk()->assertJsonPath('data.deleted_count',1);
        $this->assertSoftDeleted($read);$this->assertModelExists($unread);$this->assertModelExists($foreign);
        $this->deleteJson('/api/user/notifications/'.$unread->id)->assertConflict();
        $this->patchJson('/api/user/notifications/mark-all-as-read')->assertOk()->assertJsonPath('data.updated_count',1);
        $this->getJson('/api/user/notifications/unread-count')->assertJsonPath('data.unread_count',0);
        $this->patchJson('/api/user/notifications/mark-all-as-read')->assertJsonPath('data.updated_count',0);
        $this->deleteJson('/api/user/notifications/'.$unread->id)->assertNoContent();
        $this->deleteJson('/api/user/notifications/'.$unread->id)->assertNoContent();
        $this->getJson('/api/user/notifications/'.$foreign->id)->assertNotFound();
        $this->assertModelExists($foreign);
    }
}
