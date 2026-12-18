<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\AttendanceLog;
use App\Models\HR\Employee;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceLogController extends Controller
{
    // // ទាញទិន្នន័យវត្តមានទាំងអស់ (អាច Filter តាមថ្ងៃ, ខែ, បុគ្គលិក, ស្ថានភាព)
    // public function index(Request $request): JsonResponse
    // {
    //     $query = AttendanceLog::with(['employee.department', 'employee.position', 'employee.shift'])
    //         ->orderByDesc('work_date')
    //         ->orderByDesc('log_id');

    //     if ($request->filled('work_date')) {
    //         $query->whereDate('work_date', $request->work_date);
    //     }

    //     if ($request->filled('month')) { // format: YYYY-MM
    //         $query->where('work_date', 'like', $request->month . '%');
    //     }

    //     if ($request->filled('emp_id')) {
    //         $query->where('emp_id', $request->emp_id);
    //     }

    //     if ($request->filled('status')) {
    //         $query->where('status', $request->status);
    //     }

    //     return response()->json([
    //         'status' => 'success',
    //         'data' => $query->get(),
    //     ]);
    // }
    
    // ទាញទិន្នន័យវត្តមានទាំងអស់ (អាច Filter តាមថ្ងៃ, ខែ, ឆ្នាំ, ចន្លោះថ្ងៃ, បុគ្គលិក, ស្ថានភាព)
    public function index(Request $request): JsonResponse
    {
        $query = AttendanceLog::with(['employee.department', 'employee.position', 'employee.shift'])
            ->orderByDesc('work_date')
            ->orderByDesc('log_id');

       
        if ($request->filled('work_date')) {
            $query->whereDate('work_date', $request->work_date);
        }

        if ($request->filled('month')) {
            $month = trim((string) $request->month);
            if (str_contains($month, '-')) {
                [$year, $monthNum] = explode('-', $month);
                $query->whereYear('work_date', (int) $year)
                    ->whereMonth('work_date', (int) $monthNum);
            } else {
                $query->whereMonth('work_date', (int) $month);
            }
        }

       
        if ($request->filled('year')) {
            $query->whereYear('work_date', (int) $request->year);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('work_date', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('work_date', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('work_date', '<=', $request->end_date);
        }

        if ($request->filled('emp_id')) {
            $query->where('emp_id', $request->emp_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ]);
    }

    // បង្កើតកំណត់ត្រាវត្តមានថ្មី (Manual Entry ដោយ Admin/HR)
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'emp_id' => 'required|exists:employees,emp_id',
            'work_date' => 'required|date',
            'check_in' => 'nullable|date',
            'check_out' => 'nullable|date|after_or_equal:check_in',
            'status' => 'required|in:present,late,absent,leave,half_day',
            'note' => 'nullable|string|max:255',
        ]);

        // ពិនិត្យកុំឱ្យស្ទួនថ្ងៃតែមួយ
        $exists = AttendanceLog::where('emp_id', $validated['emp_id'])
            ->whereDate('work_date', $validated['work_date'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'បុគ្គលិកនេះមានកំណត់ត្រាវត្តមានសម្រាប់ថ្ងៃនេះរួចហើយ!',
            ], 422);
        }

        $calculated = $this->calculateMetrics(
            $validated['emp_id'],
            $validated['work_date'],
            $validated['check_in'] ?? null,
            $validated['check_out'] ?? null,
            $validated['status']
        );

        $log = AttendanceLog::create(array_merge($validated, $calculated));
        $log->load(['employee.department', 'employee.position', 'employee.shift']);

        return response()->json([
            'status' => 'success',
            'message' => 'កត់ត្រាវត្តមានបានជោគជ័យ!',
            'data' => $log,
        ], 201);
    }

    // មុខងារ Check-In រហ័សសម្រាប់បុគ្គលិក
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'emp_id' => 'required|exists:employees,emp_id',
            'note' => 'nullable|string|max:255',
        ]);

        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        $log = AttendanceLog::where('emp_id', $request->emp_id)
            ->whereDate('work_date', $today)
            ->first();

        if ($log && $log->check_in) {
            return response()->json([
                'status' => 'error',
                'message' => 'បុគ្គលិកបាន Check-in រួចហើយសម្រាប់ថ្ងៃនេះ!',
            ], 422);
        }

        $calculated = $this->calculateMetrics($request->emp_id, $today, $now, null, 'present');

        $log = AttendanceLog::updateOrCreate(
            ['emp_id' => $request->emp_id, 'work_date' => $today],
            array_merge([
                'check_in' => $now,
                'note' => $request->note,
            ], $calculated)
        );

        $log->load(['employee.department', 'employee.shift']);

        return response()->json([
            'status' => 'success',
            'message' => 'Check-in បានជោគជ័យ!',
            'data' => $log,
        ]);
    }

    // មុខងារ Check-Out រហ័សសម្រាប់បុគ្គលិក
    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'emp_id' => 'required|exists:employees,emp_id',
            'note' => 'nullable|string|max:255',
        ]);

        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        $log = AttendanceLog::where('emp_id', $request->emp_id)
            ->whereDate('work_date', $today)
            ->first();

        if (!$log || !$log->check_in) {
            return response()->json([
                'status' => 'error',
                'message' => 'មិនទាន់មានទិន្នន័យ Check-in សម្រាប់ថ្ងៃនេះទេ!',
            ], 422);
        }

        $calculated = $this->calculateMetrics(
            $request->emp_id,
            $today,
            $log->check_in,
            $now,
            $log->status
        );

        $log->update(array_merge([
            'check_out' => $now,
            'note' => $request->note ?? $log->note,
        ], $calculated));

        $log->load(['employee.department', 'employee.shift']);

        return response()->json([
            'status' => 'success',
            'message' => 'Check-out បានជោគជ័យ!',
            'data' => $log,
        ]);
    }

    // កែប្រែទិន្នន័យវត្តមាន
    public function update(Request $request, int $id): JsonResponse
    {
        $log = AttendanceLog::findOrFail($id);

        $validated = $request->validate([
            'emp_id' => 'required|exists:employees,emp_id',
            'work_date' => 'required|date',
            'check_in' => 'nullable|date',
            'check_out' => 'nullable|date|after_or_equal:check_in',
            'status' => 'required|in:present,late,absent,leave,half_day',
            'note' => 'nullable|string|max:255',
        ]);

        $exists = AttendanceLog::where('emp_id', $validated['emp_id'])
            ->whereDate('work_date', $validated['work_date'])
            ->where('log_id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'បុគ្គលិកនេះមានកំណត់ត្រាវត្តមានសម្រាប់ថ្ងៃនេះរួចហើយ!',
            ], 422);
        }

        $calculated = $this->calculateMetrics(
            $validated['emp_id'],
            $validated['work_date'],
            $validated['check_in'] ?? null,
            $validated['check_out'] ?? null,
            $validated['status']
        );

        $log->update(array_merge($validated, $calculated));
        $log->load(['employee.department', 'employee.position', 'employee.shift']);

        return response()->json([
            'status' => 'success',
            'message' => 'កែប្រែកំណត់ត្រាវត្តមានបានជោគជ័យ!',
            'data' => $log,
        ]);
    }

    // លុបកំណត់ត្រាវត្តមាន
    public function destroy(int $id): JsonResponse
    {
        $log = AttendanceLog::findOrFail($id);
        $log->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'បានលុបកំណត់ត្រាវត្តមានរួចរាល់!',
        ]);
    }

    // Helper គណនានាទីមកយឺត ចេញមុន និងម៉ោងធ្វើការសរុប
    private function calculateMetrics(
        int $empId,
        string $workDate,
        string|\DateTimeInterface|null $checkIn,
        string|\DateTimeInterface|null $checkOut,
        string $status
    ): array {
        $lateMinutes = 0;
        $earlyLeaveMinutes = 0;
        $workHours = 0;

        $employee = Employee::with('shift')->find($empId);
        $shift = $employee?->shift;

        $shiftStart = null;
        $shiftEnd = null;

        if ($shift && $shift->start_time) {
            $shiftStart = Carbon::parse($workDate . ' ' . $shift->start_time);
        }

        if ($shift && $shift->end_time) {
            $shiftEnd = Carbon::parse($workDate . ' ' . $shift->end_time);
            // ករណីវេនយប់ឆ្លងថ្ងៃ (ឧ. 22:00 ដល់ 06:00)
            if ($shiftStart && $shiftEnd->lessThanOrEqualTo($shiftStart)) {
                $shiftEnd->addDay();
            }
        }

        if ($checkIn && $shiftStart) {
            $inTime = Carbon::parse($checkIn);

            if ($inTime->greaterThan($shiftStart)) {
                $lateMinutes = (int) $shiftStart->diffInMinutes($inTime);
                if ($status === 'present' && $lateMinutes > 0) {
                    $status = 'late';
                }
            }
        }

        if ($checkOut && $shiftEnd) {
            $outTime = Carbon::parse($checkOut);

            if ($outTime->lessThan($shiftEnd)) {
                $earlyLeaveMinutes = (int) $outTime->diffInMinutes($shiftEnd);
            }
        }

        if ($checkIn && $checkOut) {
            $inTime = Carbon::parse($checkIn);
            $outTime = Carbon::parse($checkOut);
            if ($outTime->greaterThan($inTime)) {
                $workHours = round($inTime->diffInMinutes($outTime) / 60, 2);
            }
        }

        return [
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'work_hours' => $workHours,
            'status' => $status,
        ];
    }
}