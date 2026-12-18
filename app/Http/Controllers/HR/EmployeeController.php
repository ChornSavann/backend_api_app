<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Employee::with([
            'department:dept_id,dept_name',
            'position:position_id,title',
            'shift:shift_id,shift_name,start_time,end_time',
            'user:id,name,email',
        ]);

        if ($request->filled('dept_id')) {
            $query->where('dept_id', $request->dept_id);
        }

        if ($request->filled('position_id')) {
            $query->where('position_id', $request->position_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('emp_code', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('full_name_kh', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $employees = $query->orderByDesc('emp_id')->get();

        return response()->json([
            'success' => true,
            'data'    => $employees,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id'      => 'nullable|integer|exists:users,id',
            'emp_code'     => 'nullable|string|max:30|unique:employees,emp_code',
            'full_name_en' => 'required|string|max:150',
            'full_name_kh' => 'required|string|max:150',
            'gender'       => 'nullable|in:male,female,other',
            'dob'          => 'nullable|date',
            'phone'        => 'nullable|string|max:30',
            'national_id'  => 'nullable|string|max:50',
            'address'      => 'nullable|string',
            'photo'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'dept_id'      => 'nullable|integer|exists:departments,dept_id,deleted_at,NULL',
            'position_id'  => 'nullable|integer|exists:positions,position_id,deleted_at,NULL',
            'shift_id'     => 'nullable|integer|exists:shifts,shift_id,deleted_at,NULL',
            'join_date'    => 'required|date',
            'marital_status'  => 'nullable|in:single,married,divorced,widowed',
            'currend_address' => 'nullable|string|max:1000',
            'base_salary'  => 'required|numeric|min:0',
            'status'       => 'nullable|in:active,probation,suspended,resigned',
        ]);

        // Auto-generate emp_code ឧទាហរណ៍ EMP-001
        if (empty($validated['emp_code'])) {
            $lastId = (Employee::withTrashed()->max('emp_id') ?? 0) + 1;
            $validated['emp_code'] = 'EMP-' . str_pad($lastId, 3, '0', STR_PAD_LEFT);
        }
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('employees'), $filename);
            $validated['photo'] = 'employees/' . $filename;
        }

        $employee = Employee::create($validated);
        $employee->load(['department:dept_id,dept_name', 'position:position_id,title', 'shift:shift_id,shift_name']);

        return response()->json([
            'success' => true,
            'message' => 'Employee created successfully',
            'data'    => $employee,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $employee = Employee::with(['department', 'position', 'shift', 'user:id,name,email'])->find($id);

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $employee,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);
        }

        $validated = $request->validate([
            'user_id'      => 'nullable|integer|exists:users,id',
            'emp_code'     => "nullable|string|max:30|unique:employees,emp_code,{$id},emp_id",
            'full_name_en' => 'required|string|max:150',
            'full_name_kh' => 'required|string|max:150',
            'gender'       => 'nullable|in:male,female,other',
            'dob'          => 'nullable|date',
            'phone'        => 'nullable|string|max:30',
            'national_id'  => 'nullable|string|max:50',
            'address'      => 'nullable|string',
            'photo'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'dept_id'      => 'nullable|integer|exists:departments,dept_id,deleted_at,NULL',
            'position_id'  => 'nullable|integer|exists:positions,position_id,deleted_at,NULL',
            'shift_id'     => 'nullable|integer|exists:shifts,shift_id,deleted_at,NULL',
            'join_date'    => 'required|date',
            'base_salary'  => 'required|numeric|min:0',
            'status'       => 'nullable|in:active,probation,suspended,resigned',
            'marital_status'  => 'nullable|in:single,married,divorced,widowed',
            'currend_address' => 'nullable|string|max:1000',
        ]);
        if ($request->hasFile('photo')) {
            if ($employee->photo && File::exists(public_path($employee->photo))) {
                File::delete(public_path($employee->photo));
            }

            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('employees'), $filename);
            $validated['photo'] = 'employees/' . $filename;
        }

        $employee->update($validated);
        $employee->load(['department:dept_id,dept_name', 'position:position_id,title', 'shift:shift_id,shift_name']);

        return response()->json([
            'success' => true,
            'message' => 'Employee updated successfully',
            'data'    => $employee,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);
        }

        $employee->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee deleted successfully',
        ]);
    }
}