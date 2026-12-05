<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\IdentifySpeciesRequest;
use App\Services\AI\SpeciesIdentificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class IdentificationController extends Controller
{
    public function __construct(
        private SpeciesIdentificationService $identificationService
    ) {}

    public function identify(IdentifySpeciesRequest $request): JsonResponse
    {
        try {
            $result = $this->identificationService->identify(
                $request->file('image')
            );

            return response()->json([
                'success' => true,
                'message' => 'تم تحليل الصورة بنجاح.',
                'data' => $result
            ], 200);

        } catch (Throwable $exception) {
            Log::error('Species identification failed', [
                'exception_type' => get_class($exception),
                'user_id' => $request->user()?->id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'تعذر تحليل الصورة حاليًا، يرجى المحاولة لاحقًا.'
            ], 500);
        }
    }
}
