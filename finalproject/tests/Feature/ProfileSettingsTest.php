<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|notifications|personal_access_tokens)_table|add_admin_id_to_notifications/', basename($file))) {
                (require $file)->up();
            }
        }
    }

    public function test_profile_validation_preserves_saved_values_and_ignores_identity_fields(): void
    {
        $owner = User::factory()->create(['name' => 'Saved name', 'phone' => '0790000000']);
        $other = User::factory()->create();
        Sanctum::actingAs($owner);
        $this->patchJson('/api/user/profile', ['name' => '', 'phone' => str_repeat('1', 21)])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone']);
        $this->assertSame('Saved name', $owner->fresh()->name);
        $this->assertSame('0790000000', $owner->fresh()->phone);
        $this->patchJson('/api/user/profile', ['id' => $other->id, 'email' => $other->email, 'name' => 'New name', 'phone' => null])
            ->assertOk()->assertJsonPath('data.id', $owner->id)->assertJsonPath('data.email', $owner->email)->assertJsonPath('data.phone', null);
        $this->assertSame($other->name, $other->fresh()->name);
    }

    public function test_password_errors_keep_the_current_password_and_tokens(): void
    {
        $owner = User::factory()->create(['password' => 'Settings-original!']);
        $owner->createToken('retained');
        Sanctum::actingAs($owner);
        foreach ([
            ['current_password' => 'wrong', 'password' => 'Settings-updated!', 'password_confirmation' => 'Settings-updated!'],
            ['current_password' => 'Settings-original!', 'password' => 'short', 'password_confirmation' => 'short'],
            ['current_password' => 'Settings-original!', 'password' => 'Settings-updated!', 'password_confirmation' => 'mismatch'],
            ['current_password' => 'Settings-original!', 'password' => 'Settings-original!', 'password_confirmation' => 'Settings-original!'],
        ] as $payload) {
            $this->patchJson('/api/user/profile/password', $payload)->assertUnprocessable();
        }
        $this->assertTrue(Hash::check('Settings-original!', $owner->fresh()->password));
        $this->assertSame(1, $owner->tokens()->count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_confirmed_password_change_revokes_only_owner_tokens_and_notifies_owner(): void
    {
        $owner = User::factory()->create(['password' => 'Settings-original!']);
        $other = User::factory()->create(['password' => 'Other-original!']);
        $owner->createToken('first');
        $owner->createToken('second');
        $other->createToken('other');
        Sanctum::actingAs($owner);
        $this->patchJson('/api/user/profile/password', [
            'current_password' => 'Settings-original!', 'password' => 'Settings-updated!', 'password_confirmation' => 'Settings-updated!',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertTrue(Hash::check('Settings-updated!', $owner->fresh()->password));
        $this->assertSame(0, $owner->tokens()->count());
        $this->assertSame(1, $other->tokens()->count());
        $this->assertTrue(Hash::check('Other-original!', $other->fresh()->password));
        $this->assertSame(1, DB::table('notifications')->where('user_id', $owner->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('user_id', $other->id)->count());
    }
}
