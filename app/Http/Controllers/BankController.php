<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Requests\StoreBankRequest;
use App\Requests\UpdateBankRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BankController extends Controller
{
    /**
     * រក្សាទុករូបភាពក្នុង public/bank/...
     */
    private function storePublicBankFile(UploadedFile $file, string $type): string
    {
        $targetDir = public_path('bank');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $type . '_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.' . $ext;
        $file->move($targetDir, $filename);

        return "bank/{$filename}";
    }

    /**
     * លុបរូបភាពចាស់ពី public/bank (និង fallback ទៅ storage disk បើជា file ចាស់)
     */
    private function deletePublicBankFile(?string $path): void
    {
        if (!$path) {
            return;
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return;
        }

        $fullPath = public_path($clean);
        if (is_file($fullPath)) {
            @unlink($fullPath);
            return;
        }

        $storagePath = str_starts_with($clean, 'storage/')
            ? substr($clean, strlen('storage/'))
            : $clean;

        if (Storage::disk('public')->exists($storagePath)) {
            Storage::disk('public')->delete($storagePath);
        }
    }

    /**
     * ទាញបញ្ជីគណនីធនាគារ (គាំទ្រ Filter សម្រាប់ Admin និង POS Checkout)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Bank::with('branchInfo:id,name')->ordered();

        if ($request->boolean('active_only')) {
            $query->active();
        }

        if ($request->boolean('for_pos')) {
            $query->forPos();
        }

        if ($request->boolean('for_receipt')) {
            $query->forReceipt();
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->integer('branch_id'));
        }

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->string('payment_type'));
        }

        if ($request->filled('currency')) {
            $query->where('currency', $request->string('currency'));
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('account_name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%")
                    ->orWhere('bakong_id', 'like', "%{$search}%")
                    ->orWhere('branch', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'message' => 'Banks retrieved successfully',
            'data'    => $query->get(),
        ]);
    }

    /**
     * បង្កើតគណនីធនាគារថ្មី (គាំទ្រ Upload Logo & Static KHQR Image)
     */
    public function store(StoreBankRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // កុំឱ្យ store() យក object file ទៅដាក់ផ្ទាល់ក្នុង DB
        unset($validated['logo'], $validated['qr_image']);

        $data = [
            ...$validated,
            'status'            => $validated['status'] ?? true,
            'currency'          => $validated['currency'] ?? 'USD',
            'payment_type'      => $validated['payment_type'] ?? 'khqr',
            'is_default'        => $validated['is_default'] ?? false,
            'show_on_pos'       => $validated['show_on_pos'] ?? true,
            'show_on_receipt'   => $validated['show_on_receipt'] ?? true,
            'require_reference' => $validated['require_reference'] ?? false,
            'sort_order'        => $validated['sort_order'] ?? 0,
        ];

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->storePublicBankFile($request->file('logo'), 'logo');
        }

        if ($request->hasFile('qr_image')) {
            $data['qr_image'] = $this->storePublicBankFile($request->file('qr_image'), 'qr');
        }

        $bank = Bank::create($data);

        return response()->json([
            'message' => 'Bank created successfully',
            'data'    => $bank->load('branchInfo:id,name'),
        ], 201);
    }

    /**
     * មើលព័ត៌មានលម្អិត + Summary ប្រាក់ទទួលតាមធនាគារនោះ
     */
    public function show(Bank $bank): JsonResponse
    {
        $bank->load('branchInfo:id,name');

        // បើតារាង payments របស់អ្នកប្រើឈ្មោះ column ផ្សេងពី 'amount' សូមប្តូរត្រង់នេះ
        $summary = [
            'today_count'      => $bank->payments()->whereDate('created_at', today())->count(),
            'today_amount'     => (float) $bank->payments()->whereDate('created_at', today())->sum('amount'),
            'this_month_count' => $bank->payments()
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
            'this_month_amount' => (float) $bank->payments()
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->sum('amount'),
            'total_count'      => $bank->payments()->count(),
            'total_amount'     => (float) $bank->payments()->sum('amount'),
        ];

        return response()->json([
            'data'    => $bank,
            'summary' => $summary,
        ]);
    }

    /**
     * កែប្រែព័ត៌មានគណនីធនាគារ (លុបរូបចាស់ដោយស្វ័យប្រវត្តិពេល Upload ថ្មី)
     */
    public function update(UpdateBankRequest $request, Bank $bank): JsonResponse
    {
        $validated = $request->validated();
        unset($validated['logo'], $validated['qr_image']);

        // ដោះស្រាយ Logo
        if ($request->boolean('remove_logo')) {
            $this->deletePublicBankFile($bank->logo);
            $validated['logo'] = null;
        }
        if ($request->hasFile('logo')) {
            $this->deletePublicBankFile($bank->logo);
            $validated['logo'] = $this->storePublicBankFile($request->file('logo'), 'logo');
        }

        // ដោះស្រាយ Static QR Image
        if ($request->boolean('remove_qr_image')) {
            $this->deletePublicBankFile($bank->qr_image);
            $validated['qr_image'] = null;
        }
        if ($request->hasFile('qr_image')) {
            $this->deletePublicBankFile($bank->qr_image);
            $validated['qr_image'] = $this->storePublicBankFile($request->file('qr_image'), 'qr');
        }

        $bank->update($validated);

        return response()->json([
            'message' => 'Bank updated successfully',
            'data'    => $bank->fresh()->load('branchInfo:id,name'),
        ]);
    }

    /**
     * Soft Delete (មិនបាត់ទិន្នន័យភ្ជាប់ជាមួយវិក្កយបត្រចាស់ៗទេ)
     */
    public function destroy(int $id): JsonResponse
    {
        $bank = Bank::findOrFail($id);

        if ($bank->is_default) {
            $bank->is_default = false;
            $bank->save();
        }

        $bank->delete();

        return response()->json([
            'message' => 'Bank deleted successfully',
        ]);
    }

    /**
     * បិទ/បើក Status (Active/Inactive) ភ្លាមៗពីលើតារាង
     */
    public function toggleStatus(Bank $bank): JsonResponse
    {
        $bank->status = !$bank->status;
        $bank->save();

        return response()->json([
            'message' => 'Bank status updated successfully',
            'data'    => $bank->fresh()->load('branchInfo:id,name'),
        ]);
    }

    /**
     * កំណត់ជាគណនី Default (Model booted() នឹងដោះ Default ពីគណនីផ្សេងឱ្យស្វ័យប្រវត្តិ)
     */
    public function setDefault(Bank $bank): JsonResponse
    {
        $bank->is_default = true;
        $bank->status = true;
        $bank->save();

        return response()->json([
            'message' => 'Default bank updated successfully',
            'data'    => $bank->fresh()->load('branchInfo:id,name'),
        ]);
    }
}