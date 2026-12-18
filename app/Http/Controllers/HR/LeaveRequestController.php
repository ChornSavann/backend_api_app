<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\LeaveBalance;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PublicHoliday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LeaveRequest::with([
            'employee.department',
            'employee.position',
            'publicHoliday',
            'approver',
        ])->orderByDesc('leave_id');

        if ($request->filled('emp_id')) {
            $query->where('emp_id', $request->emp_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('leave_type')) {
            $query->where('leave_type', $request->leave_type);
        }

        if ($request->filled('holiday_id')) {
            $query->where('holiday_id', $request->holiday_id);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'emp_id' => 'required|exists:employees,emp_id',
            'holiday_id' => 'nullable|exists:public_holidays,holiday_id',
            'leave_type' => 'required|in:annual,sick,special,maternity,paternity,marriage,bereavement,unpaid,public_holiday',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'nullable|numeric|min:0.5',
            'reason' => 'nullable|string|max:1000',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $totalDays = $validated['total_days']
            ?? $this->calculateWorkingDays($validated['start_date'], $validated['end_date']);

        // ពិនិត្យសមតុល្យច្បាប់ (លើកលែង unpaid, public_holiday ឬសំណើដែលភ្ជាប់ holiday_id)
        $isExemptBalance = in_array($validated['leave_type'], ['unpaid', 'public_holiday'], true)
            || !empty($validated['holiday_id']);

        if (!$isExemptBalance) {
            $balance = LeaveBalance::where('emp_id', $validated['emp_id'])
                ->where('year', $start->year)
                ->where('leave_type', $validated['leave_type'])
                ->first();

            if (!$balance || $balance->remaining_days < $totalDays) {
                $avail = $balance?->remaining_days ?? 0;
                return response()->json([
                    'status' => 'error',
                    'message' => "សមតុល្យច្បាប់មិនគ្រប់គ្រាន់ទេ! (នៅសល់ {$avail} ថ្ងៃ)",
                ], 422);
            }
        }

        $leave = LeaveRequest::create([
            'emp_id' => $validated['emp_id'],
            'holiday_id' => $validated['holiday_id'] ?? null,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        $leave->load(['employee.department', 'employee.position', 'publicHoliday']);

        return response()->json([
            'status' => 'success',
            'message' => 'ដាក់សំណើសុំច្បាប់បានជោគជ័យ!',
            'data' => $leave,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'អាចកែប្រែបានតែសំណើដែលកំពុងរង់ចាំ (Pending) ប៉ុណ្ណោះ!',
            ], 422);
        }

        $validated = $request->validate([
            'holiday_id' => 'nullable|exists:public_holidays,holiday_id',
            'leave_type' => 'required|in:annual,sick,special,maternity,paternity,marriage,bereavement,unpaid,public_holiday',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'nullable|numeric|min:0.5',
            'reason' => 'nullable|string|max:1000',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $totalDays = $validated['total_days']
            ?? $this->calculateWorkingDays($validated['start_date'], $validated['end_date']);

        $isExemptBalance = in_array($validated['leave_type'], ['unpaid', 'public_holiday'], true)
            || !empty($validated['holiday_id']);

        if (!$isExemptBalance) {
            $balance = LeaveBalance::where('emp_id', $leave->emp_id)
                ->where('year', $start->year)
                ->where('leave_type', $validated['leave_type'])
                ->first();

            if (!$balance || $balance->remaining_days < $totalDays) {
                $avail = $balance?->remaining_days ?? 0;
                return response()->json([
                    'status' => 'error',
                    'message' => "សមតុល្យច្បាប់មិនគ្រប់គ្រាន់ទេ! (នៅសល់ {$avail} ថ្ងៃ)",
                ], 422);
            }
        }

        $leave->update([
            'holiday_id' => $validated['holiday_id'] ?? null,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'reason' => $validated['reason'] ?? null,
        ]);

        $leave->load(['employee.department', 'employee.position', 'publicHoliday']);

        return response()->json([
            'status' => 'success',
            'message' => 'កែប្រែសំណើសុំច្បាប់បានជោគជ័យ!',
            'data' => $leave,
        ]);
    }

    // អនុម័ត (Approve) និងកាត់សមតុល្យច្បាប់ស្វ័យប្រវត្តិ
    public function approve(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'សំណើនេះត្រូវបានពិនិត្យរួចហើយ!',
            ], 422);
        }

        return DB::transaction(function () use ($request, $leave) {
            $isExemptBalance = in_array($leave->leave_type, ['unpaid', 'public_holiday'], true)
                || !empty($leave->holiday_id);

            if (!$isExemptBalance) {
                $year = Carbon::parse($leave->start_date)->year;
                $balance = LeaveBalance::where('emp_id', $leave->emp_id)
                    ->where('year', $year)
                    ->where('leave_type', $leave->leave_type)
                    ->lockForUpdate()
                    ->first();

                if (!$balance || $balance->remaining_days < $leave->total_days) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'សមតុល្យច្បាប់របស់បុគ្គលិកមិនគ្រប់គ្រាន់សម្រាប់អនុម័តទេ!',
                    ], 422);
                }

                $balance->used_days += $leave->total_days;
                $balance->remaining_days = max(0, $balance->total_days - $balance->used_days);
                $balance->save();
            }

            $leave->update([
                'status' => 'approved',
                'approved_by' => $request->input('approved_by'),
                'approved_at' => Carbon::now(),
            ]);

            $leave->load(['employee.department', 'employee.position', 'publicHoliday', 'approver']);

            return response()->json([
                'status' => 'success',
                'message' => 'បានអនុម័តសំណើសុំច្បាប់ និងកាត់សមតុល្យរួចរាល់!',
                'data' => $leave,
            ]);
        });
    }

    // បដិសេធសំណើ (Reject)
    public function reject(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'សំណើនេះត្រូវបានពិនិត្យរួចហើយ!',
            ], 422);
        }

        $leave->update([
            'status' => 'rejected',
            'approved_by' => $request->input('approved_by'),
            'approved_at' => Carbon::now(),
            'reject_reason' => $request->input('reject_reason'),
        ]);

        $leave->load(['employee.department', 'employee.position', 'publicHoliday', 'approver']);

        return response()->json([
            'status' => 'success',
            'message' => 'បានបដិសេធសំណើសុំច្បាប់!',
            'data' => $leave,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);

        $isExemptBalance = in_array($leave->leave_type, ['unpaid', 'public_holiday'], true)
            || !empty($leave->holiday_id);

        // ប្រសិនបើលុបសំណើដែលបាន Approved រួច ត្រូវបង្វិលសមតុល្យច្បាប់ជូនបុគ្គលិកវិញ
        if ($leave->status === 'approved' && !$isExemptBalance) {
            $year = Carbon::parse($leave->start_date)->year;
            $balance = LeaveBalance::where('emp_id', $leave->emp_id)
                ->where('year', $year)
                ->where('leave_type', $leave->leave_type)
                ->first();

            if ($balance) {
                $balance->used_days = max(0, $balance->used_days - $leave->total_days);
                $balance->remaining_days = max(0, $balance->total_days - $balance->used_days);
                $balance->save();
            }
        }

        $leave->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'បានលុបសំណើសុំច្បាប់រួចរាល់!',
        ]);
    }

    // Helper គណនាថ្ងៃធ្វើការពិតប្រាកដ (ដកថ្ងៃអាទិត្យ និងថ្ងៃបុណ្យជាតិ PH ចេញ)
    private function calculateWorkingDays(string $startDate, string $endDate): float
    {
        $holidays = PublicHoliday::whereBetween('holiday_date', [$startDate, $endDate])
            ->pluck('holiday_date')
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $period = CarbonPeriod::create($startDate, $endDate);
        $workingDays = 0;

        foreach ($period as $date) {
            if ($date->isSunday() || in_array($date->toDateString(), $holidays, true)) {
                continue;
            }
            $workingDays++;
        }

        return (float) max(0.5, $workingDays);
    }
}