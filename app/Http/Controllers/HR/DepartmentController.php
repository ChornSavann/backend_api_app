<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    // ទាញបញ្ជី Department ទាំងអស់ (រួមទាំង Search)
    public function index(Request $request):JsonResponse
    {
        $query = Department::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('dept_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $departments = $query->orderByDesc('dept_id')->get();

        return response()->json([
            'success' => true,
            'data' => $departments,
        ]);
    }

    // បង្កើត Department ថ្មី
    public function store(Request $request):JsonResponse
    {
        $validated = $request->validate([
            'dept_name'   => 'required|string|max:100|unique:departments,dept_name,NULL,dept_id,deleted_at,NULL',
            'manager_id'  => 'nullable|integer',
            'description' => 'nullable|string',
        ]);

        $department = Department::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Department created successfully',
            'data'    => $department,
        ], 201);
    }

    // បង្ហាញព័ត៌មានលម្អិត Department មួយ
    public function show(int $id):JsonResponse
    {
        $department = Department::find($id);

        if (!$department) {
            return response()->json([
                'success' => false,
                'message' => 'Department not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $department,
        ]);
    }

    // កែប្រែ Department
    public function update(Request $request,int $id):JsonResponse
    {
        $department = Department::find($id);

        if (!$department) {
            return response()->json([
                'success' => false,
                'message' => 'Department not found',
            ], 404);
        }

        $validated = $request->validate([
            'dept_name'   => "required|string|max:100|unique:departments,dept_name,{$id},dept_id,deleted_at,NULL",
            'manager_id'  => 'nullable|integer',
            'description' => 'nullable|string',
        ]);

        $department->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Department updated successfully',
            'data'    => $department,
        ]);
    }

    // លុប Department (Soft Delete)
    public function destroy(int $id):JsonResponse
    {
        $department = Department::find($id);

        if (!$department) {
            return response()->json([
                'success' => false,
                'message' => 'Department not found',
            ], 404);
        }

        $department->delete();

        return response()->json([
            'success' => true,
            'message' => 'Department deleted successfully',
        ]);
    }
}