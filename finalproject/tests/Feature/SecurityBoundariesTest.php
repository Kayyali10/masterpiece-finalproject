<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BiteReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class SecurityBoundariesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'cache.default' => 'array', 'session.driver' => 'array']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|personal_access_tokens|bite_reports|addresses)_table|add_google_id_to_users/', basename($file))) {
                (require $file)->up();
            }
        }
    }

    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($token);
    }

    public function test_registration_login_revocation_and_expiry(): void
    {
        $credentials = ['email' => ' Test@Example.test ', 'password' => 'fixture-password'];
        $registered = $this->postJson('/api/user/register', $credentials + ['name' => 'Fixture',
            'password_confirmation' => $credentials['password'], 'role' => 'admin', 'email_verified_at' => now()])
            ->assertCreated()->assertJsonPath('user.email', 'test@example.test')->assertJsonPath('user.email_verified_at', null)
            ->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.google_id');
        $this->assertStringContainsString('no-store', $registered->headers->get('Cache-Control'));
        $user = User::firstOrFail();
        $this->assertTrue(Hash::check($credentials['password'], $user->password));
        $this->postJson('/api/user/register', $credentials + ['name' => 'Again', 'password_confirmation' => $credentials['password']])
            ->assertJsonValidationErrors('email');
        $this->postJson('/api/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
        $second = $this->postJson('/api/user/login', $credentials)->assertOk()->json('token');
        $this->bearer($registered->json('token'))->postJson('/api/user/logout')->assertOk();
        $this->bearer($registered->json('token'))->getJson('/api/user/profile')->assertUnauthorized();
        $this->bearer($second)->getJson('/api/user/profile')->assertOk();
        $this->travel(config('sanctum.expiration') + 1)->minutes();
        $this->bearer($second)->getJson('/api/user/profile')->assertUnauthorized();
    }

    public function test_account_deletion_and_role_boundaries(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('fixture')->plainTextToken;
        $admin = Admin::create(['email' => 'admin@example.test', 'password' => 'admin-password', 'name' => 'Admin']);
        $adminToken = $this->postJson('/api/admin/login', ['email' => 'ADMIN@example.test', 'password' => 'admin-password'])
            ->assertOk()->assertJsonMissingPath('admin.password')->json('token');
        $this->bearer($token)->getJson('/api/admin/users')->assertForbidden();
        $this->bearer($adminToken)->getJson('/api/user/profile')->assertForbidden();
        $this->bearer($adminToken)->deleteJson('/api/admin/users/'.$owner->id)->assertOk();
        $this->bearer($token)->getJson('/api/user/profile')->assertUnauthorized();
        $this->postJson('/api/user/login', ['email' => $owner->email, 'password' => 'password'])->assertUnauthorized();
        $this->bearer($adminToken)->patchJson('/api/admin/users/'.$owner->id.'/restore')->assertOk();
        $this->bearer($token)->getJson('/api/user/profile')->assertUnauthorized();
        $this->bearer('invalid')->get('/api/admin/me')->assertUnauthorized();
    }

    public function test_private_reports_attachments_and_address_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $address = $owner->addresses()->create(['label'=>'Home','city'=>'A','area'=>'A','street'=>'A','governorate'=>'A']);
        $fields = ['creature_type'=>'test','incident_date'=>'2025-01-01','area'=>'A','governorate'=>'A','description'=>'fixture'];
        $report = BiteReport::create($fields + ['user_id' => $owner->id, 'image' => 'fixture.jpg']);
        $this->bearer($other->createToken('fixture')->plainTextToken)->getJson('/api/user/bite-reports/'.$report->id)->assertNotFound();
        $this->getJson('/api/user/bite-reports/'.$report->id.'/image')->assertNotFound();
        $this->patchJson('/api/user/addresses/'.$address->id, ['area' => 'B'])->assertNotFound();
        $this->deleteJson('/api/user/addresses/'.$address->id)->assertNotFound();
        $this->assertDatabaseHas('addresses', ['id'=>$address->id,'area'=>'A']);
        $this->postJson('/api/user/bite-reports', $fields + ['image'=>UploadedFile::fake()->createWithContent('sample.jpg', 'plain text')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('bite_reports', 1);
    }

    public function test_authentication_rate_limit_and_malformed_input(): void
    {
        $this->postJson('/api/user/login', ['email'=>[], 'password'=>[]])->assertUnprocessable();
        for ($i = 0; $i < 9; $i++) {
            $this->postJson('/api/user/login', ['email'=>'fixture@example.test','password'=>'incorrect'])->assertUnauthorized();
        }
        $this->postJson('/api/user/login', ['email'=>'fixture@example.test','password'=>'incorrect'])->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_google_identity_requires_verified_email_and_distinct_subject(): void
    {
        $account = User::factory()->create();
        $google = new \Laravel\Socialite\Two\User();
        $google->map(['id'=>null,'name'=>'Fixture','email'=>$account->email]);
        $google->setRaw(['email_verified'=>true]);
        Socialite::shouldReceive('driver->user')->andReturn($google);
        $this->get('/auth/google/callback')->assertForbidden();
        $google->id = '123';
        $google->setRaw(['email_verified'=>'false']);
        $this->get('/auth/google/callback')->assertForbidden();
        $google->setRaw(['email_verified'=>true]);
        $this->get('/auth/google/callback')->assertStatus(409);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $account->update(['google_id'=>'123']);
        $this->get('/auth/google/callback')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $account->delete();
        $this->get('/auth/google/callback')->assertForbidden();
    }

    public function test_google_callback_without_matching_session_state_is_rejected(): void
    {
        config(['services.google.client_id'=>'fixture', 'services.google.client_secret'=>'fixture',
            'services.google.redirect'=>'http://localhost/auth/google/callback']);
        $this->withSession(['state'=>Str::random(32)])->get('/auth/google/callback?state=expired')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
