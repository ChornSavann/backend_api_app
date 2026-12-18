<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    // ទាញបញ្ជីវេនធ្វើការទាំងអស់
    public function index(Request $request): JsonResponse
    {
        $query = Shift::query();

        if ($request->filled('search')) {
            $query->where('shift_name', 'like', "%{$request->search}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $shifts = $query->orderByDesc('shift_id')->get();

        return response()->json([
            'success' => true,
            'data'    => $shifts,
        ]);
    }

    // ១. បង្កើតវេនធ្វើការថ្មី
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shift_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('shifts', 'shift_name')->where(function ($query) use ($request) {
                    return $query->where('shift_type', $request->shift_type)
                        ->where('start_time', $request->start_time)
                        ->where('end_time', $request->end_time)
                        ->whereNull('deleted_at');
                }),
            ],
            'shift_type'    => 'required|in:day,night',
            'start_time'    => 'required|date_format:H:i',
            'end_time'      => 'required|date_format:H:i',
            'grace_minutes' => 'nullable|integer|min:0|max:120',
            'break_minutes' => 'nullable|integer|min:0|max:240',
            'is_active'     => 'nullable|boolean',
        ], [
            'shift_name.unique' => 'វេនធ្វើការដែលមានឈ្មោះ និងម៉ោងនេះមានរួចហើយ!',
        ]);

        $shift = Shift::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Shift created successfully',
            'data'    => $shift,
        ], 201);
    }



    // បង្ហាញព័ត៌មានលម្អិតវេនធ្វើការមួយ
    public function show(int $id): JsonResponse
    {
        $shift = Shift::find($id);

        if (!$shift) {
            return response()->json([
                'success' => false,
                'message' => 'Shift not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $shift,
        ]);
    }

    // ២. កែប្រែវេនធ្វើការ (Update)
    public function update(Request $request, int $id): JsonResponse
    {
        $shift = Shift::findOrFail($id);

        $validated = $request->validate([
            'shift_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('shifts', 'shift_name')
                    ->ignore($shift->shift_id, 'shift_id')
                    ->where(function ($query) use ($request) {
                        return $query->where('shift_type', $request->shift_type)
                            ->where('start_time', $request->start_time)
                            ->where('end_time', $request->end_time)
                            ->whereNull('deleted_at');
                    }),
            ],
            'shift_type'    => 'required|in:day,night',
            'start_time'    => 'required|date_format:H:i',
            'end_time'      => 'required|date_format:H:i',
            'grace_minutes' => 'nullable|integer|min:0|max:120',
            'break_minutes' => 'nullable|integer|min:0|max:240',
            'is_active'     => 'nullable|boolean',
        ], [
            'shift_name.unique' => 'វេនធ្វើការដែលមានឈ្មោះ និងម៉ោងនេះមានរួចហើយ!',
        ]);

        $shift->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Shift updated successfully',
            'data'    => $shift,
        ]);
    }

    // លុបវេនធ្វើការ (Soft Delete)
    public function destroy(int $id): JsonResponse
    {
        $shift = Shift::find($id);

        if (!$shift) {
            return response()->json([
                'success' => false,
                'message' => 'Shift not found',
            ], 404);
        }

        $shift->delete();

        return response()->json([
            'success' => true,
            'message' => 'Shift deleted successfully',
        ]);
    }
}