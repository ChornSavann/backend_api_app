<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Employee;
use App\Models\HR\AttendanceLog;
use App\Models\HR\LeaveRequest;
use App\Models\HR\LeaveBalance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramHrController extends Controller
{
    private function botApi(string $method, array $params = [])
    {
        $token = config('services.telegram_hr.token');
        return Http::post("https://api.telegram.org/bot{$token}/{$method}", $params)->json();
    }

    /**
     * 1. Telegram Bot Webhook (ទទួល /start, Share Contact, និង Inline Button Approve/Reject)
     */
    public function webhook(Request $request)
    {
        $update = $request->all();

        // A. ករណីប្រធានផ្នែក ឬ HR ចុចប៊ូតុង Approve / Reject សំណើសុំច្បាប់លើ Telegram
        if (isset($update['callback_query'])) {
            return $this->handleCallbackQuery($update['callback_query']);
        }

        if (!isset($update['message'])) {
            return response()->json(['ok' => true]);
        }

        $message = $update['message'];
        $chatId = (string) $message['chat']['id'];
        $text = trim($message['text'] ?? '');

        // B. ករណីបុគ្គលិកចុច Share Contact (ផ្ញើលេខទូរស័ព្ទមកភ្ជាប់គណនី)
        if (isset($message['contact'])) {
            $rawPhone = preg_replace('/\D+/', '', $message['contact']['phone_number']);
            $localPhone = str_starts_with($rawPhone, '855') ? '0' . substr($rawPhone, 3) : $rawPhone;

            $emp = Employee::where('phone', 'LIKE', "%{$localPhone}%")
                ->orWhere('phone', 'LIKE', "%{$rawPhone}%")
                ->first();

            if (!$emp) {
                $this->botApi('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => "❌ រកមិនឃើញលេខទូរស័ព្ទ ({$localPhone}) នៅក្នុងប្រព័ន្ធបុគ្គលិកទេ។ សូមទាក់ទង HR ឬវាយកូដបុគ្គលិករបស់អ្នក (ឧ. EMP-001)។",
                ]);
                return response()->json(['ok' => true]);
            }

            $emp->update(['telegram_chat_id' => $chatId]);
            $this->sendOpenAppButton($chatId, $emp);
            return response()->json(['ok' => true]);
        }

        // C. ករណីវាយ /start
        if ($text === '/start') {
            $emp = Employee::where('telegram_chat_id', $chatId)->first();
            if ($emp) {
                $this->sendOpenAppButton($chatId, $emp);
            } else {
                $this->botApi('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => "សួស្តី! សូមស្វាគមន៍មកកាន់ប្រព័ន្ធ HR របស់ក្រុមហ៊ុន។\n\nសូមចុចប៊ូតុង **«ផ្ញើលេខទូរស័ព្ទ»** ខាងក្រោម ឬវាយ **កូដបុគ្គលិក** របស់អ្នក (ឧ. `EMP-001`) ដើម្បីភ្ជាប់គណនី៖",
                    'parse_mode' => 'Markdown',
                    'reply_markup' => [
                        'keyboard' => [
                            [['text' => '📱 ផ្ញើលេខទូរស័ព្ទដើម្បីភ្ជាប់គណនី', 'request_contact' => true]],
                        ],
                        'resize_keyboard' => true,
                        'one_time_keyboard' => true,
                    ],
                ]);
            }
            return response()->json(['ok' => true]);
        }

        // D. ករណីបុគ្គលិកវាយកូដបុគ្គលិក (ឧ. EMP-001) ដើម្បីភ្ជាប់គណនី
        if (preg_match('/^EMP-\d+$/i', $text)) {
            $emp = Employee::where('emp_code', strtoupper($text))->first();
            if ($emp) {
                $emp->update(['telegram_chat_id' => $chatId]);
                $this->sendOpenAppButton($chatId, $emp);
            } else {
                $this->botApi('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => "❌ មិនមានកូដបុគ្គលិក `{$text}` ក្នុងប្រព័ន្ធទេ។ សូមពិនិត្យម្តងទៀត!",
                    'parse_mode' => 'Markdown',
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }

    private function sendOpenAppButton(string $chatId, Employee $emp)
    {
        $webAppUrl = config('services.telegram_hr.webapp_url') . '?chat_id=' . $chatId;

        $this->botApi('sendMessage', [
            'chat_id' => $chatId,
            'text' => "✅ បានភ្ជាប់គណនីជោគជ័យ!\n👤 បុគ្គលិក៖ *{$emp->full_name_kh}* ({$emp->emp_code})\n\nចុចប៊ូតុងខាងក្រោមដើម្បី **Check-In / Check-Out** ឬ **សុំច្បាប់**៖",
            'parse_mode' => 'Markdown',
            'reply_markup' => [
                'remove_keyboard' => true,
                'inline_keyboard' => [
                    [['text' => '🚀 បើកកម្មវិធី HR (Check-In / សុំច្បាប់)', 'web_app' => ['url' => $webAppUrl]]],
                ],
            ],
        ]);
    }

    /**
     * 2. ទាញយកទិន្នន័យបុគ្គលិកសម្រាប់ Mini App (GET /api/telegram/me)
     */
    public function me(Request $request)
    {
        $chatId = $request->query('chat_id');
        $emp = Employee::with('department')->where('telegram_chat_id', $chatId)->first();

        if (!$emp) {
            return response()->json(['message' => 'គណនី Telegram នេះមិនទាន់បានភ្ជាប់ជាមួយបុគ្គលិកទេ'], 404);
        }

        $today = Carbon::today()->toDateString();
        $todayLog = AttendanceLog::where('emp_id', $emp->emp_id)
            ->whereDate('work_date', $today)
            ->first();

        $balances = LeaveBalance::where('emp_id', $emp->emp_id)
            ->where('year', date('Y'))
            ->get();

        $recentLogs = AttendanceLog::where('emp_id', $emp->emp_id)
            ->orderByDesc('work_date')
            ->limit(10)
            ->get();

        $recentLeaves = LeaveRequest::where('emp_id', $emp->emp_id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'employee' => $emp,
                'today_log' => $todayLog,
                'balances' => $balances,
                'recent_logs' => $recentLogs,
                'recent_leaves' => $recentLeaves,
                'office' => [
                    'lat' => config('services.telegram_hr.office_lat'),
                    'lng' => config('services.telegram_hr.office_lng'),
                    'radius' => config('services.telegram_hr.allowed_radius'),
                ],
            ],
        ]);
    }

    /**
     * 3. Check-In តាម Telegram ជាមួយការផ្ទៀងផ្ទាត់ GPS (POST /api/telegram/check-in)
     */
    public function checkIn(Request $request)
    {
        $request->validate([
            'chat_id' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'note' => 'nullable|string|max:255',
        ]);

        $emp = Employee::where('telegram_chat_id', $request->chat_id)->firstOrFail();

        // ផ្ទៀងផ្ទាត់ចម្ងាយ GPS
        $distance = $this->calculateDistanceMeters(
            (float) $request->latitude,
            (float) $request->longitude,
            config('services.telegram_hr.office_lat'),
            config('services.telegram_hr.office_lng')
        );

        $allowed = config('services.telegram_hr.allowed_radius');
        if ($distance > $allowed) {
            return response()->json([
                'message' => "អ្នកនៅក្រៅតំបន់អនុញ្ញាត (ចម្ងាយ " . round($distance) . "m លើសពី {$allowed}m)!",
            ], 422);
        }

        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        $existing = AttendanceLog::where('emp_id', $emp->emp_id)->whereDate('work_date', $today)->first();
        if ($existing && $existing->check_in) {
            return response()->json(['message' => 'អ្នកបាន Check-In រួចរាល់ហើយសម្រាប់ថ្ងៃនេះ!'], 422);
        }

        // គណនាការមកយឺត (ឧ. ម៉ោងចូលធ្វើការ 08:00)
        $shiftStart = Carbon::parse("{$today} 08:00:00");
        $lateMinutes = $now->gt($shiftStart) ? $shiftStart->diffInMinutes($now) : 0;
        $status = $lateMinutes > 0 ? 'late' : 'present';

        $log = AttendanceLog::updateOrCreate(
            ['emp_id' => $emp->emp_id, 'work_date' => $today],
            [
                'check_in' => $now->toDateTimeString(),
                'late_minutes' => $lateMinutes,
                'status' => $status,
                'note' => $request->note ?: "Telegram GPS (" . round($distance) . "m)",
            ]
        );

        return response()->json(['message' => 'Check-In បានជោគជ័យ!', 'data' => $log]);
    }

    /**
     * 4. Check-Out តាម Telegram ជាមួយការផ្ទៀងផ្ទាត់ GPS (POST /api/telegram/check-out)
     */
    public function checkOut(Request $request)
    {
        $request->validate([
            'chat_id' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'note' => 'nullable|string|max:255',
        ]);

        $emp = Employee::where('telegram_chat_id', $request->chat_id)->firstOrFail();

        $distance = $this->calculateDistanceMeters(
            (float) $request->latitude,
            (float) $request->longitude,
            config('services.telegram_hr.office_lat'),
            config('services.telegram_hr.office_lng')
        );

        $allowed = config('services.telegram_hr.allowed_radius');
        if ($distance > $allowed) {
            return response()->json([
                'message' => "អ្នកនៅក្រៅតំបន់អនុញ្ញាត (ចម្ងាយ " . round($distance) . "m លើសពី {$allowed}m)!",
            ], 422);
        }

        $today = Carbon::today()->toDateString();
        $log = AttendanceLog::where('emp_id', $emp->emp_id)->whereDate('work_date', $today)->first();

        if (!$log || !$log->check_in) {
            return response()->json(['message' => 'សូមធ្វើការ Check-In ជាមុនសិន!'], 422);
        }
        if ($log->check_out) {
            return response()->json(['message' => 'អ្នកបាន Check-Out រួចរាល់ហើយសម្រាប់ថ្ងៃនេះ!'], 422);
        }

        $now = Carbon::now();
        $checkInTime = Carbon::parse($log->check_in);
        $workHours = round($checkInTime->diffInMinutes($now) / 60, 2);

        $log->update([
            'check_out' => $now->toDateTimeString(),
            'work_hours' => $workHours,
            'note' => $request->note ?: $log->note,
        ]);

        return response()->json(['message' => 'Check-Out បានជោគជ័យ!', 'data' => $log]);
    }

    /**
     * 5. ដាក់សំណើសុំច្បាប់ និងផ្ញើសារទៅប្រធានផ្នែក/HR (POST /api/telegram/leave-request)
     */
    public function requestLeave(Request $request)
    {
        $request->validate([
            'chat_id' => 'required|string',
            'leave_type' => 'required|in:annual,sick,special,unpaid,maternity',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason' => 'required|string|max:500',
        ]);

        $emp = Employee::with('department.manager')->where('telegram_chat_id', $request->chat_id)->firstOrFail();

        $leave = LeaveRequest::create([
            'emp_id' => $emp->emp_id,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_days' => $request->total_days,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        // ផ្ញើសារជូនដំណឹងទៅប្រធានផ្នែក (Manager) ប្រសិនបើមានភ្ជាប់ Telegram
        $manager = $emp->department?->manager;
        if ($manager && $manager->telegram_chat_id) {
            $msg = "📩 *សំណើសុំច្បាប់ឈប់សម្រាកថ្មី*\n"
                 . "👤 បុគ្គលិក៖ *{$emp->full_name_kh}* ({$emp->emp_code})\n"
                 . "🏢 ផ្នែក៖ " . ($emp->department?->dept_name ?? '—') . "\n"
                 . "📋 ប្រភេទ៖ *" . strtoupper($leave->leave_type) . "* ({$leave->total_days} ថ្ងៃ)\n"
                 . "📅 កាលបរិច្ឆេទ៖ {$leave->start_date} ដល់ {$leave->end_date}\n"
                 . "📝 មូលហេតុ៖ {$leave->reason}";

            $this->botApi('sendMessage', [
                'chat_id' => $manager->telegram_chat_id,
                'text' => $msg,
                'parse_mode' => 'Markdown',
                'reply_markup' => [
                    'inline_keyboard' => [[
                        ['text' => '✅ អនុម័ត (Approve)', 'callback_data' => "leave_approve:{$leave->leave_id}"],
                        ['text' => '❌ បដិសេធ (Reject)', 'callback_data' => "leave_reject:{$leave->leave_id}"],
                    ]],
                ],
            ]);
        }

        return response()->json(['message' => 'បានបញ្ជូនសំណើសុំច្បាប់រួចរាល់!', 'data' => $leave]);
    }

    /**
     * 6. ដោះស្រាយពេលប្រធានផ្នែកចុច Approve / Reject លើ Telegram
     */
    private function handleCallbackQuery(array $callback)
    {
        $callbackId = $callback['id'];
        $chatId = (string) $callback['message']['chat']['id'];
        $messageId = $callback['message']['message_id'];
        $data = $callback['data'] ?? '';

        if (!str_starts_with($data, 'leave_')) {
            return response()->json(['ok' => true]);
        }

        [$action, $leaveId] = explode(':', $data);
        $leave = LeaveRequest::with('employee')->find($leaveId);

        if (!$leave || $leave->status !== 'pending') {
            $this->botApi('answerCallbackQuery', [
                'callback_query_id' => $callbackId,
                'text' => 'សំណើនេះត្រូវបានពិនិត្យរួចហើយ!',
                'show_alert' => true,
            ]);
            return response()->json(['ok' => true]);
        }

        $newStatus = $action === 'leave_approve' ? 'approved' : 'rejected';
        $leave->update(['status' => $newStatus]);

        $statusText = $newStatus === 'approved' ? '✅ បានអនុម័ត (APPROVED)' : '❌ បានបដិសេធ (REJECTED)';

        // កែប្រែសាររបស់ប្រធានផ្នែក (ដកប៊ូតុងចេញ)
        $this->botApi('editMessageText', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $callback['message']['text'] . "\n\n━━━━━━━━━━━━━━\nលទ្ធផល៖ *{$statusText}*",
            'parse_mode' => 'Markdown',
        ]);

        // ផ្ញើសារជូនដំណឹងត្រឡប់ទៅបុគ្គលិកវិញ
        if ($leave->employee?->telegram_chat_id) {
            $this->botApi('sendMessage', [
                'chat_id' => $leave->employee->telegram_chat_id,
                'text' => "🔔 *ដំណឹងអំពីសំណើសុំច្បាប់របស់អ្នក*\n📅 ថ្ងៃទី {$leave->start_date} ដល់ {$leave->end_date}\n📌 ស្ថានភាព៖ *{$statusText}*",
                'parse_mode' => 'Markdown',
            ]);
        }

        $this->botApi('answerCallbackQuery', ['callback_query_id' => $callbackId, 'text' => 'រួចរាល់!']);
        return response()->json(['ok' => true]);
    }

    /**
     * រូបមន្ត Haversine គណនាចម្ងាយរវាងកូអរដោនេ GPS ពីរ (គិតជាម៉ែត្រ)
     */
    private function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
           * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}