<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Requests\StoreBankRequest;
use App\Requests\UpdateBankRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Bank::query()->orderBy('name');

        if ($request->boolean('active_only')) {
            $query->active();
        }

        return response()->json([
            'message' => 'Banks retrieved successfully',
            'data'    => $query->get(),
        ]);
    }

    public function store(StoreBankRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $bank = Bank::create([
            ...$validated,
            'status' => $validated['status'] ?? true,
        ]);

        return response()->json([
            'message' => 'Bank created successfully',
            'data'    => $bank,
        ], 201);
    }

    public function show(Bank $bank): JsonResponse
    {
        return response()->json([
            'data' => $bank,
        ]);
    }

    public function update(UpdateBankRequest $request, Bank $bank): JsonResponse
    {
        $validated = $request->validated();

        $bank->update($validated);

        return response()->json([
            'message' => 'Bank updated successfully',
            'data'    => $bank->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $bank = Bank::findOrFail($id);
        $bank->delete();

        return response()->json([
            'message' => 'Bank deleted successfully',
        ]);
    }
}