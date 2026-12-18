<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    // ទាញបញ្ជី Position ទាំងអស់ (រួមទាំង Department, Search និង Filter តាម dept_id)
    public function index(Request $request):JsonResponse
    {
        $query = Position::with('department:dept_id,dept_name');

        if ($request->filled('dept_id')) {
            $query->where('dept_id', $request->dept_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('title', 'like', "%{$search}%");
        }

        $positions = $query->orderByDesc('position_id')->get();

        return response()->json([
            'success' => true,
            'data'    => $positions,
        ]);
    }

    // បង្កើត Position ថ្មី
    public function store(Request $request):JsonResponse
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:100',
            'dept_id'    => 'required|integer|exists:departments,dept_id,deleted_at,NULL',
            'min_salary' => 'nullable|numeric|min:0',
            'max_salary' => 'nullable|numeric|gte:min_salary',
            'description' => 'nullable|string',
        ]);

        $position = Position::create($validated);
        $position->load('department:dept_id,dept_name');

        return response()->json([
            'success' => true,
            'message' => 'Position created successfully',
            'data'    => $position,
        ], 201);
    }

    // បង្ហាញព័ត៌មានលម្អិត Position មួយ
    public function show(int $id):JsonResponse
    {
        $position = Position::with('department:dept_id,dept_name')->find($id);

        if (!$position) {
            return response()->json([
                'success' => false,
                'message' => 'Position not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $position,
        ]);
    }

    // កែប្រែ Position
    public function update(Request $request,int $id):JsonResponse
    {
        $position = Position::find($id);

        if (!$position) {
            return response()->json([
                'success' => false,
                'message' => 'Position not found',
            ], 404);
        }

        $validated = $request->validate([
            'title'      => 'required|string|max:100',
            'dept_id'    => 'required|integer|exists:departments,dept_id,deleted_at,NULL',
            'min_salary' => 'nullable|numeric|min:0',
            'max_salary' => 'nullable|numeric|gte:min_salary',
            'description' => 'nullable|string',
        ]);

        $position->update($validated);
        $position->load('department:dept_id,dept_name');

        return response()->json([
            'success' => true,
            'message' => 'Position updated successfully',
            'data'    => $position,
        ]);
    }

    // លុប Position (Soft Delete)
    public function destroy(int $id):JsonResponse
    {
        $position = Position::find($id);

        if (!$position) {
            return response()->json([
                'success' => false,
                'message' => 'Position not found',
            ], 404);
        }

        $position->delete();

        return response()->json([
            'success' => true,
            'message' => 'Position deleted successfully',
        ]);
    }
}