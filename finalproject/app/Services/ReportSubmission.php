<?php

namespace App\Services;

use App\Models\BiteReport;
use App\Models\CreatureReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReportSubmission
{
    public function store(User $user, array $fields, bool $bite)
    {
        $model = $bite ? BiteReport::class : CreatureReport::class;
        $type = $bite ? Notification::TYPE_BITE_REPORT : Notification::TYPE_CREATURE_REPORT;
        $name = $bite ? 'Bite' : 'Creature';
        $disk = $bite ? 'bite_reports' : 'public';
        $image = $fields['image'] ?? null;
        $key = $fields['submission_key'] ?? null;
        unset($fields['image'], $fields['submission_key']);
        $dateField = $bite ? 'incident_date' : 'observed_at';
        if (isset($fields[$dateField])) {
            $fields[$dateField] = \Illuminate\Support\Carbon::parse($fields[$dateField], 'UTC')->utc()->format('Y-m-d H:i:s');
        }
        $path = null;
        $replay = false;
        try {
            $report = DB::transaction(function () use ($model, $user, $fields, $type, $name, $disk, $image, $bite, $key, &$path, &$replay) {
                if ($key) {
                    User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                    // Use the same database connection so the receipt commits with the report.
                    $receipts = new DatabaseStore(DB::connection(), config('cache.stores.database.table', 'cache'), config('cache.prefix'));
                    $receiptKey = "report:$type:$user->id:$key";
                    $digest = hash('sha256', serialize([$fields, $image ? hash_file('sha256', $image->getRealPath()) : null]));
                    if ($receipt = $receipts->get($receiptKey)) {
                        if (!hash_equals($receipt['digest'], $digest)) {
                            throw ValidationException::withMessages(['submission_key' => 'تغيّرت بيانات محاولة الإرسال.']);
                        }
                        $replay = true;
                        return $model::where('user_id', $user->id)->findOrFail($receipt['id']);
                    }
                }
                if ($image) {
                    $path = $image->store($bite ? '' : 'creature-reports', $disk);
                    if (!$path) throw new \RuntimeException('Report image could not be stored.');
                }
                $report = $model::create($fields + ['user_id' => $user->id, 'image' => $path, 'status' => 'pending']);
                NotificationService::sendToUser($user->id, 'تم استلام البلاغ', "تم تسجيل بلاغك رقم {$report->id}.", $type);
                NotificationService::sendToAllAdmins("New $name Report", "New $name report #{$report->id}.", $type);
                if ($key) $receipts->put($receiptKey, ['digest' => $digest, 'id' => $report->id], 86400);
                return $report;
            });
        } catch (Throwable $error) {
            if ($path) Storage::disk($disk)->delete($path);
            throw $error;
        }
        return response()->json(['success' => true, 'message' => "$name report submitted successfully", 'data' => $report],
            $replay ? 200 : 201);
    }
}
