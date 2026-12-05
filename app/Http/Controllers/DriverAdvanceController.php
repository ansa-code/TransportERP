<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverAdvance;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverAdvanceController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;

        $advances = DriverAdvance::with(['driver', 'approvedBy'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('advance_no', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('driver', function ($driverQuery) use ($search) {
                            $driverQuery->where('driver_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest('advance_date')
            ->paginate(10)
            ->withQueryString();

        return view('driver_advances.index', compact(
            'advances',
            'search',
            'status'
        ));
    }

    public function create()
    {
        $drivers = Driver::where('status', 'Active')
            ->orderBy('driver_name')
            ->get();

        $users = User::orderBy('name')->get();

        return view('driver_advances.create', compact(
            'drivers',
            'users'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'driver_id' => [
                'required',
                'exists:drivers,id',
            ],
            'advance_date' => [
                'required',
                'date',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'reason' => [
                'required',
                'string',
                'max:1000',
            ],
            'remarks' => [
                'nullable',
                'string',
            ],
        ], [
            'reason.required' => 'Advance reason is required. Please explain why the driver needs this advance.',
            'reason.string' => 'Please enter a valid advance reason.',
            'reason.max' => 'Advance reason cannot exceed 1000 characters.',
        ]);

        DB::transaction(function () use ($validated, &$advance) {

            // New advances must always wait for approval.
            $validated['status'] = 'Pending';
            $validated['approved_by'] = null;

            // New advance starts with zero deduction.
            $validated['deducted_amount'] = 0;
            $validated['remaining_amount'] = $validated['amount'];

            // Generate advance number.
            $validated['advance_no'] = $this->generateAdvanceNumber();

            // Create Driver Advance.
            $advance = DriverAdvance::create($validated);

            // Create linked Approval Request.
            ApprovalRequest::create([
                'request_type' => 'Driver Advance',
                'requestable_id' => $advance->id,
                'requestable_type' => DriverAdvance::class,
                'requested_by' => auth()->id(),
                'reason' => $validated['reason'],
                'status' => 'Pending',
            ]);
        });

        $this->activityLogService->created(
            module: 'Driver Advances',
            subject: $advance,
            description: "Created driver advance {$advance->advance_no} and submitted it for approval."
        );

        return redirect()
            ->route('driver-advances.index')
            ->with('success', 'Driver Advance submitted for approval successfully!');
    }

    public function show($id)
    {
        $advance = DriverAdvance::with([
            'driver',
            'approvedBy',
        ])->findOrFail($id);

        return view('driver_advances.show', compact('advance'));
    }

    public function edit($id)
    {
        $advance = DriverAdvance::findOrFail($id);

        $drivers = Driver::where('status', 'Active')
            ->orderBy('driver_name')
            ->get();

        $users = User::orderBy('name')->get();

        return view('driver_advances.edit', compact(
            'advance',
            'drivers',
            'users'
        ));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'driver_id' => [
                'required',
                'exists:drivers,id',
            ],
            'advance_date' => [
                'required',
                'date',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'reason' => [
                'required',
                'string',
                'max:1000',
            ],
            'remarks' => [
                'nullable',
                'string',
            ],
        ], [
            'reason.required' => 'Advance reason is required. Please explain why the driver needs this advance.',
            'reason.string' => 'Please enter a valid advance reason.',
            'reason.max' => 'Advance reason cannot exceed 1000 characters.',
        ]);

        $approvalRequest = null;

        DB::transaction(function () use (
            $validated,
            $id,
            &$approvalRequest
        ) {
            $advance = DriverAdvance::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            // Do not allow editing while a new advance is awaiting approval.
            if ($advance->status === 'Pending') {
                abort(
                    422,
                    'This Driver Advance is already pending approval. It cannot be edited until it is reviewed.'
                );
            }

            // Prevent multiple pending edit requests for the same advance.
            $hasPendingRequest = ApprovalRequest::where(
                'requestable_type',
                DriverAdvance::class
            )
                ->where('requestable_id', $advance->id)
                ->where('status', 'Pending')
                ->lockForUpdate()
                ->exists();

            if ($hasPendingRequest) {
                abort(
                    422,
                    'A pending approval request already exists for this Driver Advance.'
                );
            }

            // Amount cannot be less than the amount already deducted.
            $existingDeducted = (float) $advance->deducted_amount;
            $newAmount = (float) $validated['amount'];

            if ($existingDeducted > $newAmount) {
                abort(
                    422,
                    'Advance amount cannot be less than the amount already deducted.'
                );
            }

            // Only editable business fields are submitted for approval.
            // Status, approved_by and payroll deduction fields are excluded.
            $proposedChanges = [
                'driver_id' => (int) $validated['driver_id'],
                'advance_date' => $validated['advance_date'],
                'amount' => number_format($newAmount, 2, '.', ''),
                'reason' => $validated['reason'],
                'remarks' => $validated['remarks'] ?? null,
            ];

            // Compare proposed values with the current record.
            $currentValues = [
                'driver_id' => (int) $advance->driver_id,
                'advance_date' => $advance->advance_date
                    ? $advance->advance_date->format('Y-m-d')
                    : null,
                'amount' => number_format(
                    (float) $advance->amount,
                    2,
                    '.',
                    ''
                ),
                'reason' => $advance->reason,
                'remarks' => $advance->remarks,
            ];

            $changes = [];

            foreach ($proposedChanges as $field => $value) {
                if ($currentValues[$field] !== $value) {
                    $changes[$field] = $value;
                }
            }

            if (empty($changes)) {
                abort(
                    422,
                    'No changes detected. Please update at least one field before submitting.'
                );
            }

            // Create an edit approval request.
            // The original Driver Advance remains unchanged.
            $approvalRequest = ApprovalRequest::create([
                'request_type' => 'Driver Advance',
                'requestable_id' => $advance->id,
                'requestable_type' => DriverAdvance::class,
                'requested_by' => auth()->id(),
                'reason' => 'Driver Advance edit request: ' . $validated['reason'],
                'changes' => $changes,
                'status' => 'Pending',
            ]);
        });

        $this->activityLogService->created(
            module: 'Driver Advances',
            subject: $approvalRequest,
            description: "Submitted edit request for Driver Advance ID {$id} for approval."
        );

        return redirect()
            ->route('driver-advances.index')
            ->with(
                'success',
                'Driver Advance changes submitted for approval successfully. The original record remains unchanged until approval.'
            );
    }
    public function destroy($id)
    {
        $advance = DriverAdvance::findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | Protect Payroll History
        |--------------------------------------------------------------------------
        */

        if ((float) $advance->deducted_amount > 0) {
            return redirect()
                ->route('driver-advances.index')
                ->withErrors([
                    'delete' => 'A driver advance with payroll deductions cannot be deleted because it is part of payroll history.',
                ]);
        }

        $oldValues = $advance->getAttributes();

        $advanceNo = $advance->advance_no;

        $this->activityLogService->deleted(
            module: 'Driver Advances',
            subject: $advance,
            oldValues: $oldValues,
            description: "Deleted driver advance {$advanceNo}."
        );

        $advance->delete();

        return redirect()
            ->route('driver-advances.index')
            ->with('success', 'Driver Advance Deleted Successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Advance Number
    |--------------------------------------------------------------------------
    */

    private function generateAdvanceNumber()
    {
        $year = date('Y');

        $lastAdvance = DriverAdvance::whereYear('created_at', $year)
            ->orderByDesc('id')
            ->first();

        $nextNumber = $lastAdvance
            ? ((int) substr($lastAdvance->advance_no, -5)) + 1
            : 1;

        return 'AST-ADV-' . $year . '-' .
            str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }
}