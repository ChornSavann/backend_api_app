<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\PublicHoliday;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PublicHolidayController extends Controller
{
    public function index(Request $request)
    {
        $query = PublicHoliday::orderBy('holiday_date', 'asc');

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title_kh' => 'required|string|max:150',
            'title_en' => 'nullable|string|max:150',
            'holiday_date' => 'required|date|unique:public_holidays,holiday_date',
            'is_paid' => 'nullable|boolean',
            'note' => 'nullable|string|max:255',
        ]);

        $date = Carbon::parse($validated['holiday_date']);

        $holiday = PublicHoliday::create([
            'title_kh' => $validated['title_kh'],
            'title_en' => $validated['title_en'] ?? null,
            'holiday_date' => $date->toDateString(),
            'year' => $date->year,
            'is_paid' => $validated['is_paid'] ?? true,
            'note' => $validated['note'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'បន្ថែមថ្ងៃឈប់សម្រាកបុណ្យជាតិបានជោគជ័យ!',
            'data' => $holiday,
        ], 201);
    }

    public function update(Request $request,int $id)
    {
        $holiday = PublicHoliday::findOrFail($id);

        $validated = $request->validate([
            'title_kh' => 'required|string|max:150',
            'title_en' => 'nullable|string|max:150',
            'holiday_date' => 'required|date|unique:public_holidays,holiday_date,' . $id . ',holiday_id',
            'is_paid' => 'nullable|boolean',
            'note' => 'nullable|string|max:255',
        ]);

        $date = Carbon::parse($validated['holiday_date']);

        $holiday->update([
            'title_kh' => $validated['title_kh'],
            'title_en' => $validated['title_en'] ?? null,
            'holiday_date' => $date->toDateString(),
            'year' => $date->year,
            'is_paid' => $validated['is_paid'] ?? $holiday->is_paid,
            'note' => $validated['note'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'កែប្រែថ្ងៃឈប់សម្រាកបុណ្យជាតិបានជោគជ័យ!',
            'data' => $holiday,
        ]);
    }

    public function destroy($id)
    {
        $holiday = PublicHoliday::findOrFail($id);
        $holiday->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'បានលុបថ្ងៃឈប់សម្រាកបុណ្យជាតិរួចរាល់!',
        ]);
    }
}