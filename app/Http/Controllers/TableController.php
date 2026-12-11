<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(Request $request)
    {
        $query = Table::query()->orderBy('id', 'asc');

        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('zone', 'like', "%{$s}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:tables,name'],
            'zone' => ['nullable', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'status' => ['nullable', Rule::in(['available', 'occupied', 'reserved', 'inactive'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $table = Table::create([
            'name' => trim($validated['name']),
            'zone' => $validated['zone'] ?? 'Main',
            'capacity' => $validated['capacity'] ?? 4,
            'status' => $validated['status'] ?? 'available',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Table created successfully',
            'data' => $table,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $table = Table::find($id);
        if (!$table) {
            return response()->json([
                'success' => false,
                'message' => 'Table not found',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('tables', 'name')->ignore($id)],
            'zone' => ['nullable', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'status' => ['nullable', Rule::in(['available', 'occupied', 'reserved', 'inactive'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $table->update([
            'name' => array_key_exists('name', $validated) ? trim($validated['name']) : $table->name,
            'zone' => $validated['zone'] ?? $table->zone,
            'capacity' => $validated['capacity'] ?? $table->capacity,
            'status' => $validated['status'] ?? $table->status,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $table->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Table updated successfully',
            'data' => $table->fresh(),
        ]);
    }

    public function destroy(int $id)
    {
        $table = Table::find($id);
        if (!$table) {
            return response()->json([
                'success' => false,
                'message' => 'Table not found',
            ], 404);
        }

        $table->delete();

        return response()->json([
            'success' => true,
            'message' => 'Table deleted successfully',
        ]);
    }
}