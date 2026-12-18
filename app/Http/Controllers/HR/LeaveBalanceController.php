<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\LeaveBalance;
use Illuminate\Http\Request;

class LeaveBalanceController extends Controller
{
    public function index(Request $request)
    {
        $query = LeaveBalance::with(['employee.department', 'employee.position'])
            ->orderByDesc('year')
            ->orderBy('emp_id');

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        if ($request->filled('emp_id')) {
            $query->where('emp_id', $request->emp_id);
        }

        if ($request->filled('leave_type')) {
            $query->where('leave_type', $request->leave_type);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'emp_id' => 'required|exists:employees,emp_id',
            'year' => 'required|integer|min:2020|max:2100',
            'leave_type' => 'required|in:annual,sick,special,maternity,paternity,marriage,bereavement,unpaid',
            'total_days' => 'required|numeric|min:0',
            'used_days' => 'nullable|numeric|min:0',
        ]);

        $exists = LeaveBalance::where('emp_id', $validated['emp_id'])
            ->where('year', $validated['year'])
            ->where('leave_type', $validated['leave_type'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'សមតុល្យច្បាប់ប្រភេទនេះសម្រាប់ឆ្នាំនេះមានរួចហើយ!',
            ], 422);
        }

        $used = (float) ($validated['used_days'] ?? 0);
        $total = (float) $validated['total_days'];

        $balance = LeaveBalance::create([
            'emp_id' => $validated['emp_id'],
            'year' => $validated['year'],
            'leave_type' => $validated['leave_type'],
            'total_days' => $total,
            'used_days' => $used,
            'remaining_days' => max(0, $total - $used),
        ]);

        $balance->load(['employee.department', 'employee.position']);

        return response()->json([
            'status' => 'success',
            'message' => 'កំណត់សមតុល្យច្បាប់បានជោគជ័យ!',
            'data' => $balance,
        ], 201);
    }

    public function update(Request $request,int $id)
    {
        $balance = LeaveBalance::findOrFail($id);

        $validated = $request->validate([
            'total_days' => 'required|numeric|min:0',
            'used_days' => 'required|numeric|min:0',
        ]);

        $total = (float) $validated['total_days'];
        $used = (float) $validated['used_days'];

        $balance->update([
            'total_days' => $total,
            'used_days' => $used,
            'remaining_days' => max(0, $total - $used),
        ]);

        $balance->load(['employee.department', 'employee.position']);

        return response()->json([
            'status' => 'success',
            'message' => 'កែប្រែសមតុល្យច្បាប់បានជោគជ័យ!',
            'data' => $balance,
        ]);
    }

    public function destroy(int $id)
    {
        $balance = LeaveBalance::findOrFail($id);
        $balance->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'បានលុបសមតុល្យច្បាប់រួចរាល់!',
        ]);
    }
}