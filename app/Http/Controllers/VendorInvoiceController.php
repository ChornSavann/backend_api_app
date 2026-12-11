<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VendorInvoice;
use Illuminate\Http\JsonResponse;

class VendorInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = VendorInvoice::with('supplier')->orderByDesc('created_at')->get();
        return response()->json(['success' => true, 'data' => $invoices]);
    }

    public function store(Request $request):JsonResponse
    {
        $validated = $request->validate([
            'invoice_number' => 'required|unique:vendor_invoices,invoice_number',
            'supplier_id'    => 'required|exists:suppliers,id',
            'amount'         => 'required|numeric',
            'due_date'       => 'required|date',
            'status'         => 'required|in:pending,paid,cancelled',
        ]);

        $invoice = VendorInvoice::create($validated);

        return response()->json(['success' => true, 'data' => $invoice->load('supplier')], 201);
    }

    public function show(int $id):JsonResponse
    {
        $invoice = VendorInvoice::with('supplier')->find($id);

        if (!$invoice) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញវិក្កយបត្រនេះទេ'], 404);
        }

        return response()->json(['success' => true, 'data' => $invoice]);
    }

    public function update(Request $request, int $id):JsonResponse
    {
        $invoice = VendorInvoice::find($id);

        if (!$invoice) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញវិក្កយបត្រនេះទេ'], 404);
        }

        $validated = $request->validate([
            'invoice_number' => 'required|unique:vendor_invoices,invoice_number,' . $id, 
            'amount'         => 'required|numeric',
            'due_date'       => 'required|date',
            'status'         => 'required|in:pending,paid,cancelled',
        ]);

        $invoice->update($validated);

        return response()->json(['success' => true, 'data' => $invoice->load('supplier')]);
    }

    public function destroy(int $id):JsonResponse
    {
        $invoice = VendorInvoice::find($id);

        if (!$invoice) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញវិក្កយបត្រនេះទេ'], 404);
        }

        $invoice->delete();

        return response()->json(['success' => true, 'message' => 'លុបបានជោគជ័យ']);
    }
}