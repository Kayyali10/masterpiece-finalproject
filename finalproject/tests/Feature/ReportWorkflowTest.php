<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|personal_access_tokens|notifications|cache|creature_reports|bite_reports)_table|add_admin_id_to_notifications|make_user_id_nullable_in_notifications|add_location_and_incident_fields/', basename($file))) {
                (require $file)->up();
            }
        }
        $this->directory = sys_get_temp_dir().'/wildguard-report-test-'.Str::uuid();
        foreach (['public', 'bite_reports'] as $disk) {
            config(["filesystems.disks.$disk.root" => $this->directory.'/'.$disk]);
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->directory)) {
            File::deleteDirectory($this->directory);
        }
        parent::tearDown();
    }

    private function fields(): array
    {
        return ['creature_type' => 'Unknown', 'description' => 'Fixture', 'area' => 'Area',
            'governorate' => 'Test', 'submission_key' => (string) Str::uuid()];
    }

    public function test_submission_replay_statistics_and_administrative_conflicts(): void
    {
        $user = User::factory()->create();
        $admin = Admin::create(['name' => 'Fixture', 'email' => 'fixture@example.test', 'password' => 'fixture-password']);
        foreach (['creature' => 'confirmed', 'bite' => 'reviewed'] as $kind => $next) {
            Sanctum::actingAs($user);
            $date = $kind === 'bite' ? 'incident_date' : 'observed_at';
            $fields = $this->fields() + [$date => '2025-01-01T12:00:00+03:00', 'latitude' => 0, 'longitude' => 0];
            $url = "/api/user/$kind-reports";
            $id = $this->postJson($url, $fields)->assertCreated()->json('data.id');
            $this->assertDatabaseHas($kind.'_reports', ['id' => $id, $date => '2025-01-01 09:00:00']);
            $this->postJson($url, $fields)->assertOk()->assertJsonPath('data.id', $id);
            $this->postJson($url, array_merge($fields, ['description' => 'Changed']))->assertJsonValidationErrors('submission_key');
            $this->assertDatabaseCount($kind.'_reports', 1);
            $this->getJson($url.'/statistics?status=pending')->assertOk()->assertJsonPath('data.total_reports', 1);
            $this->getJson($url.'/statistics?governorate=Missing')->assertOk()->assertJsonPath('data.total_reports', 0);
            Sanctum::actingAs(User::factory()->create());
            $this->getJson($url.'/'.$id)->assertNotFound();
            $this->getJson($url.'/statistics')->assertOk()->assertJsonPath('data.total_reports', 0);
            Sanctum::actingAs($admin);
            $adminUrl = "/api/admin/$kind-reports";
            $change = ['expected_status' => 'pending', 'status' => $next];
            $this->patchJson("$adminUrl/$id/status", $change)->assertOk();
            $this->patchJson("$adminUrl/$id/status", $change)->assertOk();
            $this->patchJson("$adminUrl/$id/status", ['expected_status' => 'pending', 'status' => 'under_review'])->assertConflict();
            $this->patchJson("$adminUrl/$id/status", ['status' => 'invalid'])->assertJsonValidationErrors('status');
            $this->getJson("$adminUrl/statistics?status=pending")->assertOk()->assertJsonPath('data.total_reports', 0);
            $this->getJson("$adminUrl/statistics?status=$next")->assertOk()->assertJsonPath('data.total_reports', 1);
        }
        $this->assertSame(4, DB::table('notifications')->where('user_id', $user->id)->count());
        $this->assertSame(2, DB::table('notifications')->where('admin_id', $admin->id)->count());
    }

    public function test_invalid_fields_and_failed_image_submission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $fields = $this->fields();
        $this->postJson('/api/user/creature-reports', [])->assertJsonValidationErrors(['creature_type', 'description', 'area', 'governorate']);
        $this->postJson('/api/user/creature-reports', $fields + ['quantity' => 0, 'latitude' => 91, 'observed_at' => now()->addDay()])
            ->assertJsonValidationErrors(['quantity', 'latitude', 'longitude', 'observed_at']);
        $this->postJson('/api/user/bite-reports', $fields + ['incident_date' => now()->addDay(), 'longitude' => 181, 'received_medical_care' => 'invalid'])
            ->assertJsonValidationErrors(['latitude', 'longitude', 'incident_date', 'received_medical_care']);
        DB::statement("CREATE TRIGGER reject_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $image = UploadedFile::fake()->createWithContent('fixture.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aFxkAAAAASUVORK5CYII='));
        foreach (['creature' => 'public', 'bite' => 'bite_reports'] as $kind => $disk) {
            $this->postJson("/api/user/$kind-reports", $fields + ['incident_date' => '2025-01-01', 'image' => $image])->assertStatus(500);
            $this->assertDatabaseCount($kind.'_reports', 0);
            $this->assertSame([], Storage::disk($disk)->allFiles());
        }
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('cache', 0);
    }
}
