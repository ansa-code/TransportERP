<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Client;
use App\Models\Assignment;
use App\Models\Trip;
use App\Models\Fuel;
use App\Models\FuelRecovery;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Mail\InvoiceMail;
use Illuminate\Support\Facades\Mail;

class InvoiceController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Listing
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = $request->search;

        $invoiceQuery = Invoice::with([
            'client',
            'assignment',
        ])
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQuery) use ($search) {
                        $clientQuery->where(
                            'client_name',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        });

        $totalInvoices = (clone $invoiceQuery)->count();
        $totalAmount = (clone $invoiceQuery)->sum('total_amount');
        $totalPaid = (clone $invoiceQuery)->sum('paid_amount');
        $totalBalance = (clone $invoiceQuery)->sum('balance');

        $invoices = (clone $invoiceQuery)
    ->latest()
    ->paginate(max($totalInvoices, 1))
    ->withQueryString();

        return view(
            'invoices.index',
            compact(
                'invoices',
                'search',
                'totalInvoices',
                'totalAmount',
                'totalPaid',
                'totalBalance'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Get Client-Specific Assignments, Trips And Fuel Records
    |--------------------------------------------------------------------------
    */

    public function getClientRecords($clientId)
    {
        $client = Client::findOrFail($clientId);

        $assignments = Assignment::where('client_id', $client->id)
            ->orderByDesc('id')
            ->get(['id', 'assignment_no']);

        $trips = Trip::where(function ($query) use ($client) {
            $query->where('client_id', $client->id)
                ->orWhere(function ($q) use ($client) {
                    $q->whereNull('client_id')
                        ->whereHas('assignment', function ($assignmentQuery) use ($client) {
                            $assignmentQuery->where('client_id', $client->id);
                        });
                });
        })
        ->orderByDesc('id')
        ->get(['id', 'trip_no']);

        $fuels = $this->eligibleFuelsQuery($client->id)
            ->get()
            ->filter(function ($fuel) {
                $recoveredAmount = (float) $fuel->recoveries()
                    ->sum('recovery_amount');

                return $recoveredAmount <
                    (float) $fuel->reimbursement_amount;
            })
            ->values();

        return response()->json([
            'assignments' => $assignments,
            'trips' => $trips,
            'fuels' => $fuels,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Invoice Form
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $assignments = Assignment::with(['client'])
            ->latest()
            ->get();

        $trips = Trip::with(['client', 'assignment'])
            ->latest()
            ->get();

        // Fuel records load after selecting a client through AJAX.
        $fuels = collect();

        return view(
            'invoices.create',
            compact(
                'clients',
                'assignments',
                'trips',
                'fuels'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Store Invoice
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],

            'assignment_ids' => ['nullable', 'array'],
            'assignment_ids.*' => ['required', 'integer', 'distinct', 'exists:assignments,id'],

            'trip_ids' => ['nullable', 'array'],
            'trip_ids.*' => ['required', 'integer', 'distinct', 'exists:trips,id'],

            'billing_start' => ['required', 'date'],
            'billing_end' => ['required', 'date', 'after_or_equal:billing_start'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],

            'source' => ['nullable', 'string', 'in:Assignment,Trips,Manual', 'max:100'],

            'subtotal' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'vat_percent' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],

            'fuel_recoveries' => ['nullable', 'array'],
            'fuel_recoveries.*.fuel_id' => ['required', 'integer', 'distinct', 'exists:fuels,id'],
            'fuel_recoveries.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],

            'other_reimbursement' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],

            'status' => ['required', 'in:Draft,Issued,Partial,Paid,Overdue,Cancelled'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'billing_start.required' => 'Please select a billing start date.',
            'billing_end.required' => 'Please select a billing end date.',
            'billing_end.after_or_equal' => 'Billing End date cannot be earlier than Billing Start date.',
            'source.in' => 'Please select a valid invoice source.',
            'subtotal.required' => 'Please enter the subtotal amount.',
            'subtotal.max' => 'Subtotal cannot exceed AED 9,999,999,999.99.',
            'subtotal.regex' => 'Subtotal can have a maximum of 10 whole-number digits and 2 decimal places.',
            'vat_percent.max' => 'VAT percentage cannot exceed 100%.',
            'vat_percent.regex' => 'VAT percentage can have a maximum of 2 decimal places.',
            'assignment_ids.*.distinct' => 'The same assignment cannot be selected more than once.',
            'trip_ids.*.distinct' => 'The same trip cannot be selected more than once.',
            'fuel_recoveries.*.fuel_id.distinct' => 'The same fuel entry cannot be selected more than once.',
            'fuel_recoveries.*.amount.gt' => 'Fuel recovery amount must be greater than zero.',
            'fuel_recoveries.*.amount.max' => 'Fuel recovery amount exceeds the maximum allowed amount.',
            'fuel_recoveries.*.amount.regex' => 'Fuel recovery amount can have a maximum of 2 decimal places.',
            'other_reimbursement.required' => 'Please enter the other reimbursement amount.',
            'other_reimbursement.max' => 'Other reimbursement cannot exceed AED 9,999,999,999.99.',
            'other_reimbursement.regex' => 'Other reimbursement can have a maximum of 10 whole-number digits and 2 decimal places.',
            'notes.max' => 'Invoice notes cannot exceed 5000 characters.',
        ]);

        $assignmentIds = $validated['assignment_ids'] ?? [];
        $tripIds = $validated['trip_ids'] ?? [];

        if (
            count($assignmentIds) > 0
            && Assignment::where('client_id', $validated['client_id'])
                ->whereIn('id', $assignmentIds)
                ->count() !== count($assignmentIds)
        ) {
            return back()->withInput()->withErrors([
                'assignment_ids' => 'One or more selected assignments do not belong to the selected client.',
            ]);
        }

        if (
            count($tripIds) > 0
            && Trip::whereIn('id', $tripIds)
                ->where(function ($query) use ($validated) {
                    $query->where('client_id', $validated['client_id'])
                        ->orWhere(function ($q) use ($validated) {
                            $q->whereNull('client_id')
                                ->whereHas('assignment', function ($assignmentQuery) use ($validated) {
                                    $assignmentQuery->where('client_id', $validated['client_id']);
                                });
                        });
                })
                ->count() !== count($tripIds)
        ) {
            return back()->withInput()->withErrors([
                'trip_ids' => 'One or more selected trips do not belong to the selected client.',
            ]);
        }

        $fuelRecoveries = $validated['fuel_recoveries'] ?? [];

        $fuelRecoveryTotal = $this->validateFuelRecoveries(
            $fuelRecoveries,
            (int) $validated['client_id']
        );

        $invoiceNo = $this->generateInvoiceNumber();

        $subtotal = (float) $validated['subtotal'];
        $vatPercent = (float) $validated['vat_percent'];
        $vatAmount = round(($subtotal * $vatPercent) / 100, 2);
        $otherReimbursement = (float) $validated['other_reimbursement'];

        $totalAmount = round(
            $subtotal + $vatAmount + $fuelRecoveryTotal + $otherReimbursement,
            2
        );

        $paidAmount = 0;
        $balance = $totalAmount;

        $invoice = DB::transaction(function () use (
            $validated,
            $invoiceNo,
            $subtotal,
            $vatPercent,
            $vatAmount,
            $fuelRecoveryTotal,
            $otherReimbursement,
            $totalAmount,
            $paidAmount,
            $balance,
            $fuelRecoveries,
            $assignmentIds,
            $tripIds
        ) {
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNo,
                'invoice_no' => $invoiceNo,
                'client_id' => $validated['client_id'],
                'assignment_id' => $assignmentIds[0] ?? null,
                'billing_start' => $validated['billing_start'],
                'billing_end' => $validated['billing_end'],
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'source' => $validated['source'] ?? null,
                'amount' => $totalAmount,
                'subtotal' => $subtotal,
                'vat_percent' => $vatPercent,
                'vat_amount' => $vatAmount,
                'fuel_reimbursement' => $fuelRecoveryTotal,
                'other_reimbursement' => $otherReimbursement,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->assignments()->sync($assignmentIds);
            $invoice->trips()->sync($tripIds);

            foreach ($fuelRecoveries as $recovery) {
                FuelRecovery::create([
                    'fuel_id' => $recovery['fuel_id'],
                    'invoice_id' => $invoice->id,
                    'recovery_amount' => $recovery['amount'],
                ]);
            }

            return $invoice;
        });

        $this->activityLogService->created(
            module: 'Invoice',
            subject: $invoice,
            description: "Created invoice {$invoice->invoice_no}.",
            newValues: $invoice->toArray()
        );

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Invoice Added Successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Show Invoice
    |--------------------------------------------------------------------------
    */

    public function show(string $id)
    {
        $invoice = Invoice::with([
            'client',
            'assignment',
            'assignments',
            'trips',
            'fuelRecoveries.fuel.vehicle',
            'fuelRecoveries.fuel.driver',
        ])->findOrFail($id);

        if (
            $invoice->status !== 'Cancelled'
            && (float) $invoice->balance > 0
            && $invoice->due_date
            && $invoice->due_date->isPast()
            && $invoice->status !== 'Paid'
        ) {
            $invoice->status = 'Overdue';
        }

        return view('invoices.show', compact('invoice'));
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Invoice PDF
    |--------------------------------------------------------------------------
    */

    public function pdf(string $id)
    {
        $invoice = Invoice::with([
            'client',
            'assignment',
            'assignments',
            'trips',
            'fuelRecoveries.fuel.vehicle',
            'fuelRecoveries.fuel.driver',
        ])->findOrFail($id);

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice'));

        $fileName = ($invoice->invoice_no ?? $invoice->invoice_number) . '.pdf';

        return $pdf->stream($fileName);
    }

    /*
    |--------------------------------------------------------------------------
    | Email Invoice
    |--------------------------------------------------------------------------
    */

    public function email(Request $request, string $id)
    {
        $validated = $request->validate([
            'recipient_email' => ['required', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $invoice = Invoice::with([
            'client',
            'assignment',
            'assignments',
            'trips',
            'fuelRecoveries.fuel.vehicle',
            'fuelRecoveries.fuel.driver',
        ])->findOrFail($id);

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice'));
        $pdfContent = $pdf->output();

        $fileName = ($invoice->invoice_no ?? $invoice->invoice_number) . '.pdf';

        Mail::to($validated['recipient_email'])->send(
            new InvoiceMail(
                invoice: $invoice,
                messageText: $validated['message'] ?? '',
                pdfContent: $pdfContent,
                pdfFileName: $fileName
            )
        );

        $this->activityLogService->custom(
            action: 'emailed',
            module: 'Invoice',
            description: "Emailed invoice {$invoice->invoice_no} to {$validated['recipient_email']}.",
            subject: $invoice
        );

        return redirect()
            ->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice emailed successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Invoice Form
    |--------------------------------------------------------------------------
    */

    public function edit(string $id)
    {
        $invoice = Invoice::with([
            'fuelRecoveries',
            'assignments',
            'trips',
        ])->findOrFail($id);

        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $assignments = Assignment::with(['client'])
            ->latest()
            ->get();

        $trips = Trip::with(['client', 'assignment'])
            ->latest()
            ->get();

        $existingFuelIds = $invoice->fuelRecoveries
            ->pluck('fuel_id')
            ->toArray();

        $fuels = $this->eligibleFuelsQuery((int) $invoice->client_id)
            ->get()
            ->filter(function ($fuel) use ($existingFuelIds) {
                if (in_array($fuel->id, $existingFuelIds)) {
                    return true;
                }

                $recoveredAmount = (float) $fuel->recoveries()
                    ->sum('recovery_amount');

                return $recoveredAmount <
                    (float) $fuel->reimbursement_amount;
            })
            ->values();

        return view(
            'invoices.edit',
            compact(
                'invoice',
                'clients',
                'assignments',
                'trips',
                'fuels'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Invoice
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, string $id)
    {
        $invoice = Invoice::with([
            'fuelRecoveries',
            'assignments',
            'trips',
        ])->findOrFail($id);

        $oldValues = $invoice->getAttributes();

        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],

            'assignment_ids' => ['nullable', 'array'],
            'assignment_ids.*' => ['required', 'integer', 'distinct', 'exists:assignments,id'],

            'trip_ids' => ['nullable', 'array'],
            'trip_ids.*' => ['required', 'integer', 'distinct', 'exists:trips,id'],

            'billing_start' => ['required', 'date'],
            'billing_end' => ['required', 'date', 'after_or_equal:billing_start'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],

            'source' => ['nullable', 'string', 'in:Assignment,Trips,Manual', 'max:100'],

            'subtotal' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'vat_percent' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],

            'fuel_recoveries' => ['nullable', 'array'],
            'fuel_recoveries.*.fuel_id' => ['required', 'integer', 'distinct', 'exists:fuels,id'],
            'fuel_recoveries.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],

            'other_reimbursement' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],

            'status' => ['required', 'in:Draft,Issued,Partial,Paid,Overdue,Cancelled'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'billing_start.required' => 'Please select a billing start date.',
            'billing_end.required' => 'Please select a billing end date.',
            'billing_end.after_or_equal' => 'Billing End date cannot be earlier than Billing Start date.',
            'source.in' => 'Please select a valid invoice source.',
            'subtotal.required' => 'Please enter the subtotal amount.',
            'subtotal.max' => 'Subtotal cannot exceed AED 9,999,999,999.99.',
            'subtotal.regex' => 'Subtotal can have a maximum of 10 whole-number digits and 2 decimal places.',
            'vat_percent.max' => 'VAT percentage cannot exceed 100%.',
            'vat_percent.regex' => 'VAT percentage can have a maximum of 2 decimal places.',
            'assignment_ids.*.distinct' => 'The same assignment cannot be selected more than once.',
            'trip_ids.*.distinct' => 'The same trip cannot be selected more than once.',
            'fuel_recoveries.*.fuel_id.distinct' => 'The same fuel entry cannot be selected more than once.',
            'fuel_recoveries.*.amount.gt' => 'Fuel recovery amount must be greater than zero.',
            'fuel_recoveries.*.amount.max' => 'Fuel recovery amount exceeds the maximum allowed amount.',
            'fuel_recoveries.*.amount.regex' => 'Fuel recovery amount can have a maximum of 2 decimal places.',
            'other_reimbursement.required' => 'Please enter the other reimbursement amount.',
            'other_reimbursement.max' => 'Other reimbursement cannot exceed AED 9,999,999,999.99.',
            'other_reimbursement.regex' => 'Other reimbursement can have a maximum of 10 whole-number digits and 2 decimal places.',
            'notes.max' => 'Invoice notes cannot exceed 5000 characters.',
        ]);

        $assignmentIds = $validated['assignment_ids'] ?? [];
        $tripIds = $validated['trip_ids'] ?? [];

        if (
            count($assignmentIds) > 0
            && Assignment::where('client_id', $validated['client_id'])
                ->whereIn('id', $assignmentIds)
                ->count() !== count($assignmentIds)
        ) {
            return back()->withInput()->withErrors([
                'assignment_ids' => 'One or more selected assignments do not belong to the selected client.',
            ]);
        }

        if (
            count($tripIds) > 0
            && Trip::whereIn('id', $tripIds)
                ->where(function ($query) use ($validated) {
                    $query->where('client_id', $validated['client_id'])
                        ->orWhere(function ($q) use ($validated) {
                            $q->whereNull('client_id')
                                ->whereHas('assignment', function ($assignmentQuery) use ($validated) {
                                    $assignmentQuery->where('client_id', $validated['client_id']);
                                });
                        });
                })
                ->count() !== count($tripIds)
        ) {
            return back()->withInput()->withErrors([
                'trip_ids' => 'One or more selected trips do not belong to the selected client.',
            ]);
        }

        $fuelRecoveries = $validated['fuel_recoveries'] ?? [];

        $fuelRecoveryTotal = $this->validateFuelRecoveries(
            $fuelRecoveries,
            (int) $validated['client_id'],
            $invoice->id
        );

        $subtotal = (float) $validated['subtotal'];
        $vatPercent = (float) $validated['vat_percent'];
        $vatAmount = round(($subtotal * $vatPercent) / 100, 2);
        $otherReimbursement = (float) $validated['other_reimbursement'];

        $totalAmount = round(
            $subtotal + $vatAmount + $fuelRecoveryTotal + $otherReimbursement,
            2
        );

        $paidAmount = (float) $invoice->paid_amount;
        $balance = max($totalAmount - $paidAmount, 0);
        $status = $validated['status'];

        if ($status !== 'Cancelled') {
            if ($paidAmount <= 0) {
                if ($status === 'Paid' || $status === 'Partial') {
                    $status = 'Issued';
                }
            } elseif ($paidAmount >= $totalAmount) {
                $status = 'Paid';
            } else {
                $status = 'Partial';
            }

            if (
                $balance > 0
                && $validated['due_date']
                && now()->startOfDay()->gt(
                    \Carbon\Carbon::parse($validated['due_date'])->startOfDay()
                )
            ) {
                $status = 'Overdue';
            }
        }

        DB::transaction(function () use (
            $invoice,
            $validated,
            $subtotal,
            $vatPercent,
            $vatAmount,
            $fuelRecoveryTotal,
            $otherReimbursement,
            $totalAmount,
            $paidAmount,
            $balance,
            $status,
            $fuelRecoveries,
            $assignmentIds,
            $tripIds
        ) {
            $invoice->update([
                'client_id' => $validated['client_id'],
                'assignment_id' => $assignmentIds[0] ?? null,
                'billing_start' => $validated['billing_start'],
                'billing_end' => $validated['billing_end'],
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'source' => $validated['source'] ?? null,
                'amount' => $totalAmount,
                'subtotal' => $subtotal,
                'vat_percent' => $vatPercent,
                'vat_amount' => $vatAmount,
                'fuel_reimbursement' => $fuelRecoveryTotal,
                'other_reimbursement' => $otherReimbursement,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'status' => $status,
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->assignments()->sync($assignmentIds);
            $invoice->trips()->sync($tripIds);

            FuelRecovery::where('invoice_id', $invoice->id)->delete();

            foreach ($fuelRecoveries as $recovery) {
                FuelRecovery::create([
                    'fuel_id' => $recovery['fuel_id'],
                    'invoice_id' => $invoice->id,
                    'recovery_amount' => $recovery['amount'],
                ]);
            }
        });

        $this->activityLogService->updated(
            module: 'Invoice',
            subject: $invoice,
            oldValues: $oldValues,
            newValues: $invoice->getAttributes(),
            description: "Updated invoice {$invoice->invoice_no}."
        );

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Invoice Updated Successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Invoice
    |--------------------------------------------------------------------------
    */

    public function destroy(string $id)
    {
        $invoice = Invoice::with(['fuelRecoveries'])->findOrFail($id);

        if ($invoice->fuelRecoveries()->exists()) {
            return redirect()
                ->route('invoices.index')
                ->with('error', 'Invoice cannot be deleted because fuel recovery records are linked to it.');
        }

        if ($invoice->payments()->exists()) {
            return redirect()
                ->route('invoices.index')
                ->with('error', 'Invoice cannot be deleted because payment records are linked to it.');
        }

        $oldValues = $invoice->getAttributes();
        $invoiceNo = $invoice->invoice_no;

        $this->activityLogService->deleted(
            module: 'Invoice',
            subject: $invoice,
            oldValues: $oldValues,
            description: "Deleted invoice {$invoiceNo}."
        );

        $invoice->delete();

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Invoice Deleted Successfully!');
    }
    /*
    |--------------------------------------------------------------------------
    | Client-Specific Eligible Fuel Query
    |--------------------------------------------------------------------------
    */

    private function eligibleFuelsQuery(int $clientId)
    {
        return Fuel::with([
            'vehicle',
            'driver',
            'client',
            'assignment',
            'trip',
            'recoveries',
        ])
        ->where('reimbursable', true)
        ->whereNotNull('reimbursement_amount')
        ->where('reimbursement_amount', '>', 0)

        // Fuel must belong to the selected client directly
        // or through a linked Assignment/Trip.
        ->where(function ($query) use ($clientId) {
            $query->where('client_id', $clientId)
                ->orWhere(function ($q) use ($clientId) {
                    $q->whereNull('client_id')
                        ->where(function ($linkedQuery) use ($clientId) {
                            $linkedQuery
                                ->whereHas('assignment', function ($assignmentQuery) use ($clientId) {
                                    $assignmentQuery->where('client_id', $clientId);
                                })
                                ->orWhereHas('trip', function ($tripQuery) use ($clientId) {
                                    $tripQuery->where(function ($t) use ($clientId) {
                                        $t->where('client_id', $clientId)
                                            ->orWhere(function ($parentQuery) use ($clientId) {
                                                $parentQuery->whereNull('client_id')
                                                    ->whereHas('assignment', function ($assignmentQuery) use ($clientId) {
                                                        $assignmentQuery->where('client_id', $clientId);
                                                    });
                                            });
                                    });
                                });
                        });
                });
        })

        // A linked Assignment must belong to the selected client.
        ->where(function ($query) use ($clientId) {
            $query->whereNull('assignment_id')
                ->orWhereHas('assignment', function ($assignmentQuery) use ($clientId) {
                    $assignmentQuery->where('client_id', $clientId);
                });
        })

        // A linked Trip must belong to the selected client.
        ->where(function ($query) use ($clientId) {
            $query->whereNull('trip_id')
                ->orWhereHas('trip', function ($tripQuery) use ($clientId) {
                    $tripQuery->where(function ($t) use ($clientId) {
                        $t->where('client_id', $clientId)
                            ->orWhere(function ($parentQuery) use ($clientId) {
                                $parentQuery->whereNull('client_id')
                                    ->whereHas('assignment', function ($assignmentQuery) use ($clientId) {
                                        $assignmentQuery->where('client_id', $clientId);
                                    });
                            });
                    });
                });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Fuel Recoveries
    |--------------------------------------------------------------------------
    */

    private function validateFuelRecoveries(
        array $recoveries,
        int $clientId,
        ?int $invoiceId = null
    ): float {

        $totalRecovery = 0;
        $fuelIds = [];

        foreach ($recoveries as $recovery) {

            $fuelId = (int) $recovery['fuel_id'];
            $amount = (float) $recovery['amount'];

            if (in_array($fuelId, $fuelIds, true)) {
                abort(422, 'The same fuel entry cannot be added more than once to an invoice.');
            }

            $fuelIds[] = $fuelId;

            $fuel = Fuel::with(['recoveries'])->find($fuelId);

            if (!$fuel) {
                abort(422, 'Selected fuel entry was not found.');
            }

            if (!$fuel->reimbursable) {
                abort(422, 'Selected fuel entry is not marked as reimbursable.');
            }

            // Verify linked Assignment ownership.
            $belongsToAssignment = $fuel->assignment_id !== null
                && Assignment::where('id', $fuel->assignment_id)
                    ->where('client_id', $clientId)
                    ->exists();

            // Verify linked Trip ownership.
            $belongsToTrip = $fuel->trip_id !== null
                && Trip::where('id', $fuel->trip_id)
                    ->where(function ($query) use ($clientId) {
                        $query->where('client_id', $clientId)
                            ->orWhere(function ($q) use ($clientId) {
                                $q->whereNull('client_id')
                                    ->whereHas('assignment', function ($assignmentQuery) use ($clientId) {
                                        $assignmentQuery->where('client_id', $clientId);
                                    });
                            });
                    })
                    ->exists();

            // Every linked record must belong to the selected client.
            $assignmentIsValid = $fuel->assignment_id === null
                || $belongsToAssignment;

            $tripIsValid = $fuel->trip_id === null
                || $belongsToTrip;

            // Fuel without a direct client must have a valid linked record.
            $hasValidClientLink = $belongsToAssignment || $belongsToTrip;

            $directClientMatch = $fuel->client_id !== null
                && (int) $fuel->client_id === $clientId;

            $belongsToClient = $assignmentIsValid
                && $tripIsValid
                && (
                    $directClientMatch
                    || (
                        $fuel->client_id === null
                        && $hasValidClientLink
                    )
                );

            if (!$belongsToClient) {
                abort(422, 'Selected fuel entry does not belong to the selected client.');
            }

            $alreadyRecovered = (float) $fuel->recoveries
                ->when(
                    $invoiceId !== null,
                    function ($collection) use ($invoiceId) {
                        return $collection->where('invoice_id', '!=', $invoiceId);
                    }
                )
                ->sum('recovery_amount');

            $reimbursementAmount = (float) $fuel->reimbursement_amount;

            $remainingAmount = round(
                $reimbursementAmount - $alreadyRecovered,
                2
            );

           if ($amount > $remainingAmount) {
    throw \Illuminate\Validation\ValidationException::withMessages([
        'fuel_recoveries' =>
            "Fuel entry {$fuel->fuel_entry_no} has only AED "
            . number_format($remainingAmount, 2)
            . " available for recovery."
    ]);
}

            $totalRecovery = round($totalRecovery + $amount, 2);
        }

        return $totalRecovery;
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Invoice Number
    |--------------------------------------------------------------------------
    */

    private function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');

        $prefix = "AST-INV-{$year}.";

        $lastInvoice = Invoice::where('invoice_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        if (!$lastInvoice) {
            $sequence = 1;
        } else {
            $lastNumber = (int) str_replace(
                $prefix,
                '',
                $lastInvoice->invoice_no
            );

            $sequence = $lastNumber + 1;
        }

        return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
}