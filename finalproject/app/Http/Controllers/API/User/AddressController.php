<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Addresses retrieved successfully',
            'data' => $addresses,
        ], 200);
    }

    public function show(Request $request, $id)
    {
        $address = $request->user()->addresses()->find($id);

        if (!$address) return $this->notFound();

        return response()->json([
            'success' => true,
            'message' => 'Address retrieved successfully',
            'data' => $address,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        return DB::transaction(function () use ($request, $validated) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $addresses = $user->addresses();

            $validated['is_default'] = ($validated['is_default'] ?? false)
                || !$addresses->exists();

            if ($validated['is_default']) {
                $user->addresses()->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $address = $user->addresses()->create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Address created successfully',
                'data' => $address,
            ], 201);
        });
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate($this->rules(true));

        return DB::transaction(function () use ($request, $id, $validated) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $address = $user->addresses()->find($id);

            if (!$address) return $this->notFound();

            if (!empty($validated['is_default'])) {
                $user->addresses()->where('id', '!=', $id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            } elseif ($address->is_default) {
                unset($validated['is_default']);
            }

            $address->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Address updated successfully',
                'data' => $address,
            ], 200);
        });
    }

    public function destroy(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $address = $user->addresses()->find($id);

            if (!$address) return $this->notFound();

            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $nextAddress = $user->addresses()->orderByDesc('id')->first();
                $nextAddress?->update(['is_default' => true]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Address deleted successfully',
                'data' => null,
            ], 200);
        });
    }

    public function setDefault(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $address = $user->addresses()->find($id);

            if (!$address) return $this->notFound();

            if (!$address->is_default) {
                $user->addresses()->where('is_default', true)
                    ->update(['is_default' => false]);

                $address->update(['is_default' => true]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Default address updated successfully',
                'data' => $address,
            ], 200);
        });
    }

    private function rules(bool $update = false): array
    {
        $required = $update ? 'sometimes|required' : 'required';

        return [
            'label' => "$required|string|max:50",
            'governorate' => "$required|string|max:100",
            'city' => "$required|string|max:100",
            'area' => "$required|string|max:150",
            'street' => "$required|string|max:255",
            'building_number' => 'nullable|string|max:50',
            'additional_details' => 'nullable|string|max:2000',
            'is_default' => 'sometimes|boolean',
        ];
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Address not found',
            'data' => null,
        ], 404);
    }
}
