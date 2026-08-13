<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $invoices = Invoice::with('pesanan')->get();

        return response()->json($invoices);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pesanan_id' => ['required', 'exists:pesanans,id'],
            'total' => ['required', 'numeric'],
            'tanggal_invoice' => ['required', 'date'],
        ]);

        $tanggal = date('Ymd', strtotime($validated['tanggal_invoice']));
        $nomorInvoice = sprintf('INV-%s-%04d', $tanggal, random_int(0, 9999));

        $invoice = Invoice::create([
            'pesanan_id' => $validated['pesanan_id'],
            'total' => $validated['total'],
            'tanggal_invoice' => $validated['tanggal_invoice'],
            'nomor_invoice' => $nomorInvoice,
        ]);

        return response()->json($invoice, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $invoice = Invoice::with('pesanan')->findOrFail($id);

        return response()->json($invoice);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
