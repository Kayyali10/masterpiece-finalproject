<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileOverviewTest extends TestCase
{
    public function test_profile_shell_localizes_navigation_and_keeps_editor_fields(): void
    {
        foreach(['ar'=>'الملف الشخصي','en'=>'Profile Overview'] as $locale=>$title){
            $page=$this->withCookie('user_locale',$locale)->get(route('user.profile'));
            $page->assertOk()->assertSee($title)
                ->assertSee('id="pf-overview" hidden',false)
                ->assertSee('id="pf-editor" hidden',false)
                ->assertSee('id="pf-count-orders"',false)
                ->assertSee('name="current_password"',false)
                ->assertSee(route('user.store.orders.index'),false)
                ->assertSee(route('user.reports.history'),false)
                ->assertDontSee('type="file"',false)
                ->assertDontSee('data-lucide="camera"',false);
        }
    }

    public function test_profile_data_and_updates_are_scoped_to_the_authenticated_account(): void
    {
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        foreach(glob(database_path('migrations/*.php')) as $file){
            if(preg_match('/create_users_table/',basename($file)))(require $file)->up();
        }
        $owner=User::factory()->create(['name'=>'Owner','phone'=>'0790000000']);
        $other=User::factory()->create(['name'=>'Other','phone'=>null]);
        $this->getJson('/api/user/profile')->assertUnauthorized();
        Sanctum::actingAs($owner);
        $this->getJson('/api/user/profile')->assertOk()->assertJsonPath('data.id',$owner->id)->assertJsonPath('data.phone','0790000000')->assertJsonMissingPath('data.password');
        Sanctum::actingAs($other);
        $this->getJson('/api/user/profile')->assertJsonPath('data.id',$other->id)->assertJsonPath('data.phone',null);
        $this->patchJson('/api/user/profile',['id'=>$owner->id,'name'=>'Changed other','phone'=>'0780000000'])->assertOk()->assertJsonPath('data.id',$other->id);
        $this->assertSame('Owner',$owner->fresh()->name);
        $this->assertSame('Changed other',$other->fresh()->name);
    }
}
