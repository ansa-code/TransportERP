@extends('layouts.app')

@section('content')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
    .assignment-edit-page {
        max-width: 900px;
        margin: 0 auto;
    }

    .assignment-edit-header {
        margin-bottom: 24px;
    }

    .assignment-edit-header h1 {
        margin: 0;
        color: #14213d;
        font-size: 28px;
        font-weight: 800;
    }

    .assignment-edit-header p {
        margin: 6px 0 0;
        color: #6c757d;
        font-size: 13px;
    }

    .assignment-form-card {
        background: #ffffff;
        border: 1px solid #e8edf2;
        border-radius: 14px;
        box-shadow: 0 5px 18px rgba(31,62,94,.07);
        overflow: hidden;
    }

    .assignment-form-body {
        padding: 24px;
    }

    .assignment-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-label {
        margin-bottom: 7px;
        color: #334155;
        font-size: 13px;
        font-weight: 800;
    }

    .required-mark {
        color: #dc3545;
    }

    .form-control,
    .form-select {
        width: 100%;
        min-height: 44px;
        padding: 10px 13px;
        border: 1px solid #ced4da;
        border-radius: 8px;
        background: #ffffff;
        color: #343a40;
        font-size: 13px;
        font-weight: 600;
        outline: none;
        box-sizing: border-box;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 3px rgba(13,110,253,.10);
    }

    textarea.form-control {
        height: 110px;
        padding: 12px 13px;
        resize: vertical;
        font-family: inherit;
    }

    .readonly-field {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
    }

    .form-help {
        margin-top: 5px;
        color: #94a3b8;
        font-size: 11px;
    }

    .validation-error {
        margin-top: 5px;
        color: #dc3545;
        font-size: 11px;
        font-weight: 600;
    }

    .validation-summary {
        margin-bottom: 18px;
        padding: 14px 16px;
        border: 1px solid #f1aeb5;
        border-radius: 8px;
        background: #f8d7da;
        color: #842029;
        font-size: 13px;
    }

    .validation-summary ul {
        margin: 5px 0 0;
        padding-left: 20px;
    }

    .workflow-notice {
        margin-bottom: 20px;
        padding: 14px 16px;
        border: 1px solid #b6d4fe;
        border-radius: 8px;
        background: #e7f1ff;
        color: #084298;
        font-size: 13px;
        line-height: 1.6;
    }

    .workflow-notice strong {
        display: block;
        margin-bottom: 4px;
    }

    .status-display {
        min-height: 44px;
        display: flex;
        align-items: center;
        padding: 0 13px;
        border: 1px solid #ced4da;
        border-radius: 8px;
        background: #f1f5f9;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        box-sizing: border-box;
    }

    .current-pod {
        margin-top: 8px;
        font-size: 12px;
        color: #64748b;
    }

    .current-pod strong {
        color: #334155;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 24px;
        padding-top: 20px;
        border-top: 1px solid #edf0f3;
    }

    .back-btn,
    .update-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0 17px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-sizing: border-box;
    }

    .back-btn {
        background: #6c757d;
        color: #ffffff;
    }

    .back-btn:hover {
        background: #5c636a;
        color: #ffffff;
    }

    .update-btn {
        background: #0d6efd;
        color: #ffffff;
        border: none;
        cursor: pointer;
    }

    .update-btn:hover {
        background: #0b5ed7;
    }

    .reason-group {
        display: none;
    }

    .flatpickr-calendar {
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(15,23,42,.15);
    }

    .flatpickr-done-btn {
        display: block;
        width: calc(100% - 16px);
        margin: 8px;
        padding: 9px;
        border: none;
        border-radius: 6px;
        background: #0d6efd;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .flatpickr-done-btn:hover {
        background: #0b5ed7;
    }

    .assignment-datetime:not(.flatpickr-input) {
        padding-right: 38px !important;
    }

    /* Pending Leave Confirmation Modal */

    .sick-leave-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background: rgba(15, 23, 42, .58);
    }

    .sick-leave-modal {
        width: 100%;
        max-width: 470px;
        padding: 25px;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 15px 45px rgba(0, 0, 0, .2);
    }

    .sick-leave-modal h3 {
        margin: 0 0 10px;
        color: #856404;
        font-size: 19px;
        font-weight: 800;
    }

    .sick-leave-modal p {
        margin: 0 0 12px;
        color: #495057;
        font-size: 13px;
        line-height: 1.6;
    }

    .sick-leave-date-list {
        margin: 10px 0 18px;
        padding: 12px 14px 12px 32px;
        border: 1px solid #ffe69c;
        border-radius: 8px;
        background: #fff3cd;
        color: #664d03;
        font-size: 12px;
    }

    .sick-leave-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
    }

    .sick-leave-modal-actions button {
        min-height: 39px;
        padding: 0 17px;
        border: none;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .sick-leave-no-btn {
        background: #6c757d;
        color: #ffffff;
    }

    .sick-leave-yes-btn {
        background: #0d6efd;
        color: #ffffff;
    }

    @media (max-width: 650px) {
        .assignment-grid {
            grid-template-columns: 1fr;
        }

        .form-group.full-width {
            grid-column: auto;
        }

        .assignment-form-body {
            padding: 18px;
        }

        .form-actions {
            flex-direction: column;
        }

        .back-btn,
        .update-btn {
            width: 100%;
        }

        .sick-leave-modal {
            padding: 20px;
        }

        .sick-leave-modal-actions {
            flex-direction: column-reverse;
        }

        .sick-leave-modal-actions button {
            width: 100%;
        }
    }
</style>

<div class="assignment-edit-page">

    {{-- HEADER --}}

    <div class="assignment-edit-header">
        <h1>Edit Assignment</h1>
        <p>Update assignment allocation, dates and billing information</p>
    </div>

    {{-- VALIDATION SUMMARY --}}

    @if ($errors->any())
        <div class="validation-summary" role="alert">
            <strong>Please fix the following errors:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- WORKFLOW NOTICE --}}

    <div class="workflow-notice">
        <strong>Assignment Workflow</strong>

        Normal assignment edits are saved directly without Admin approval.
        Delivered, Cancelled and Suspended status requests require Admin approval.
        Planned and Assigned transitions are handled automatically.
    </div>

    {{-- FORM --}}

    <div class="assignment-form-card">

        <div class="assignment-form-body">

            <form
                id="assignmentEditForm"
                action="{{ route('assignments.update', $assignment->id) }}"
                method="POST"
                enctype="multipart/form-data"
            >

                @csrf
                @method('PUT')

                <input
                    type="hidden"
                    name="confirm_pending_sick_leave"
                    id="confirm_pending_sick_leave"
                    value="0"
                >

                <div class="assignment-grid">

                    {{-- Assignment Number --}}

                    <div class="form-group">

                        <label class="form-label" for="assignment_no_display">
                            Assignment No.
                        </label>

                        <input
                            type="text"
                            id="assignment_no_display"
                            class="form-control readonly-field"
                            value="{{ $assignment->assignment_no ?? '-' }}"
                            readonly
                        >

                        <div class="form-help">
                            Auto-generated assignment number
                        </div>

                    </div>

                    {{-- Client --}}

                    <div class="form-group">

                        <label for="client_id" class="form-label">
                            Client <span class="required-mark">*</span>
                        </label>

                        <select
                            name="client_id"
                            id="client_id"
                            class="form-select"
                            required
                        >

                            <option value="">Select Client</option>

                            @foreach($clients as $client)
                                <option
                                    value="{{ $client->id }}"
                                    {{ old('client_id', $assignment->client_id) == $client->id ? 'selected' : '' }}
                                >
                                    {{ $client->client_name }}
                                </option>
                            @endforeach

                        </select>

                        @error('client_id')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Vehicle --}}

                    <div class="form-group">

                        <label for="vehicle_id" class="form-label">
                            Vehicle / Truck
                        </label>

                        <select
                            name="vehicle_id"
                            id="vehicle_id"
                            class="form-select"
                        >

                            <option value="">Select Vehicle (Optional)</option>

                            @foreach($vehicles as $vehicle)
                                <option
                                    value="{{ $vehicle->id }}"
                                    {{ old('vehicle_id', $assignment->vehicle_id) == $vehicle->id ? 'selected' : '' }}
                                >
                                    {{ $vehicle->plate_number ?? 'No Plate' }}
                                </option>
                            @endforeach

                        </select>

                        @error('vehicle_id')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                        <div class="form-help">
                            Vehicle can be assigned now or later.
                        </div>

                    </div>

                    {{-- Driver --}}

                    <div class="form-group">

                        <label for="driver_id" class="form-label">
                            Driver
                        </label>

                        <select
                            name="driver_id"
                            id="driver_id"
                            class="form-select"
                        >

                            <option value="">Select Driver (Optional)</option>

                            @foreach($drivers as $driver)
                                <option
                                    value="{{ $driver->id }}"
                                    {{ old('driver_id', $assignment->driver_id) == $driver->id ? 'selected' : '' }}
                                >
                                    {{ $driver->driver_name }}
                                </option>
                            @endforeach

                        </select>

                        @error('driver_id')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                        <div class="form-help">
                            Driver can be assigned now or later.
                        </div>

                    </div>

                    {{-- Current Status --}}

                    <div class="form-group">

                        <label class="form-label">
                            Current Status
                        </label>

                        <div class="status-display">
                            {{ $assignment->status }}
                        </div>

                        <div class="form-help">
                            Planned, Assigned and In Transit statuses are managed by the system.
                        </div>

                    </div>

                    {{-- Start Date --}}

                    <div class="form-group">

                        <label for="start_date" class="form-label">
                            Start Date <span class="required-mark">*</span>
                        </label>

                        <input
                            type="date"
                            name="start_date"
                            id="start_date"
                            class="form-control"
                            value="{{ old('start_date', $assignment->start_date ? \Illuminate\Support\Carbon::parse($assignment->start_date)->format('Y-m-d') : '') }}"
                            required
                        >

                        @error('start_date')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- End Date --}}

                    <div class="form-group">

                        <label for="end_date" class="form-label">
                            End Date <span class="required-mark">*</span>
                        </label>

                        <input
                            type="date"
                            name="end_date"
                            id="end_date"
                            class="form-control"
                            value="{{ old('end_date', $assignment->end_date ? \Illuminate\Support\Carbon::parse($assignment->end_date)->format('Y-m-d') : '') }}"
                            required
                        >

                        @error('end_date')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Rate --}}

                    <div class="form-group">

                        <label for="rate" class="form-label">
                            Rate <span class="required-mark">*</span>
                        </label>

                        <input
                            type="number"
                            name="rate"
                            id="rate"
                            class="form-control"
                            value="{{ old('rate', $assignment->rate) }}"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            required
                        >

                        @error('rate')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Rate Basis --}}

                    <div class="form-group">

                        <label for="rate_basis" class="form-label">
                            Rate Basis <span class="required-mark">*</span>
                        </label>

                        <select
                            name="rate_basis"
                            id="rate_basis"
                            class="form-select"
                            required
                        >

                            <option value="">Select Rate Basis</option>

                            @foreach(['Per Day', 'Per Month', 'Per Trip', 'Fixed', 'Custom'] as $basis)
                                <option
                                    value="{{ $basis }}"
                                    {{ old('rate_basis', $assignment->rate_basis) === $basis ? 'selected' : '' }}
                                >
                                    {{ $basis }}
                                </option>
                            @endforeach

                        </select>

                        @error('rate_basis')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Fuel Rule --}}

                    <div class="form-group">

                        <label for="fuel_rule" class="form-label">
                            Fuel Rule
                        </label>

                        <select
                            name="fuel_rule"
                            id="fuel_rule"
                            class="form-select"
                        >

                            <option value="">Select Fuel Rule</option>

                            @foreach(['Included', 'AL SHAQRA Cost', 'Client Reimbursable', 'Client Direct'] as $fuelRule)
                                <option
                                    value="{{ $fuelRule }}"
                                    {{ old('fuel_rule', $assignment->fuel_rule) === $fuelRule ? 'selected' : '' }}
                                >
                                    {{ $fuelRule }}
                                </option>
                            @endforeach

                        </select>

                        @error('fuel_rule')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Loading Date & Time --}}

                    <div class="form-group">

                        <label for="loading_date" class="form-label">
                            Loading Date &amp; Time
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            name="loading_date"
                            id="loading_date"
                            class="form-control assignment-datetime"
                            value="{{ old('loading_date', $assignment->loading_date ? \Illuminate\Support\Carbon::parse($assignment->loading_date)->format('Y-m-d H:i') : '') }}"
                            placeholder="Select loading date & time"
                            autocomplete="off"
                            required
                        >

                       @error('loading_date')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Delivery Date & Time --}}

                    <div class="form-group">

                        <label for="delivery_date" class="form-label">
                            Delivery Date &amp; Time
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            name="delivery_date"
                            id="delivery_date"
                            class="form-control assignment-datetime"
                            value="{{ old('delivery_date', $assignment->delivery_date ? \Illuminate\Support\Carbon::parse($assignment->delivery_date)->format('Y-m-d H:i') : '') }}"
                            placeholder="Select delivery date & time"
                            autocomplete="off"
                            required
                        >

                        <div class="form-help">
                            Delivery can be at the loading time or a later date and time.
                        </div>

                        @error('delivery_date')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>
                    {{-- Freight Amount --}}

                    <div class="form-group">

                        <label for="freight_amount" class="form-label">
                            Freight Amount
                        </label>

                        <input
                            type="number"
                            name="freight_amount"
                            id="freight_amount"
                            class="form-control"
                            value="{{ old('freight_amount', $assignment->freight_amount) }}"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                        >

                        @error('freight_amount')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Notes --}}

                    <div class="form-group">

                        <label for="notes" class="form-label">
                            Notes
                        </label>

                        <input
                            type="text"
                            name="notes"
                            id="notes"
                            class="form-control"
                            value="{{ old('notes', $assignment->notes) }}"
                        >

                        @error('notes')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- POD FILE --}}

                    <div class="form-group full-width">

                        <label for="pod_file" class="form-label">
                            Proof of Delivery (POD)
                        </label>

                        <input
                            type="file"
                            name="pod_file"
                            id="pod_file"
                            class="form-control"
                            accept=".pdf,.jpg,.jpeg,.png"
                        >

                        @if($assignment->pod_file)
                            <div class="current-pod">
                                <strong>Current POD:</strong>

                                <a
                                    href="{{ asset('storage/' . $assignment->pod_file) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View Current File
                                </a>
                            </div>
                        @endif

                        <div class="form-help">
                            Accepted formats: PDF, JPG, JPEG, PNG.
                            Maximum size: 5 MB. Upload a file when submitting
                            a Delivered request.
                        </div>

                        @error('pod_file')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- SPECIAL STATUS REQUEST --}}

                    <div class="form-group full-width">

                        <label for="status" class="form-label">
                            Request Status Change
                        </label>

                        <select
                            name="status"
                            id="status"
                            class="form-select"
                        >

                            <option value="">
                                No status change — Save normal edits
                            </option>

                            <option
                                value="Delivered"
                                {{ old('status') === 'Delivered' ? 'selected' : '' }}
                            >
                                Delivered — Admin Approval Required
                            </option>

                            <option
                                value="Cancelled"
                                {{ old('status') === 'Cancelled' ? 'selected' : '' }}
                            >
                                Cancelled — Admin Approval Required
                            </option>

                            <option
                                value="Suspended"
                                {{ old('status') === 'Suspended' ? 'selected' : '' }}
                            >
                                Suspended — Admin Approval Required
                            </option>

                        </select>

                        <div class="form-help">
                            Only select a status when requesting delivery,
                            cancellation or suspension.
                        </div>

                        @error('status')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- REASON --}}

                    <div
                        class="form-group full-width reason-group"
                        id="assignment_reason_group"
                    >

                        <label for="reason" class="form-label">
                            Reason <span class="required-mark">*</span>
                        </label>

                        <textarea
                            name="reason"
                            id="reason"
                            class="form-control"
                            maxlength="2000"
                            placeholder="Enter the reason for cancellation or suspension..."
                        >{{ old('reason') }}</textarea>

                        <div class="form-help">
                            Reason is required for Cancelled and Suspended requests.
                        </div>

                        @error('reason')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- DELIVERY INFORMATION --}}

                    <div
                        class="form-group full-width"
                        id="assignment_delivery_help"
                        style="display:none;"
                    >

                        <div class="workflow-notice" style="margin-bottom:0;">
                            A POD file is required when submitting a Delivered request.
                            The assignment will become Delivered only after Admin approval.
                        </div>

                    </div>

                </div>

                {{-- ACTIONS --}}

                <div class="form-actions">

                    <a
                        href="{{ route('assignments.index') }}"
                        class="back-btn"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="update-btn"
                        id="assignment_submit_button"
                    >
                        Save Changes
                    </button>

                </div>

            </form>

        </div>

    </div>

    {{-- PENDING LEAVE CONFIRMATION MODAL --}}

    @if(session('pending_sick_leave_warning'))

        <div
            class="sick-leave-modal-overlay"
            id="pendingSickLeaveModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sickLeaveModalTitle"
        >

            <div class="sick-leave-modal">

                <h3 id="sickLeaveModalTitle">
                    Pending Leave Warning
                </h3>

                <p>
                    This driver has a Pending Leave request
                    that overlaps with the assignment's operational period
                    (Loading Date to Delivery Date).
                </p>

                <p>
                    The following leave request(s) were found:
                </p>

                <ul class="sick-leave-date-list">

                    @foreach(session('pending_sick_leave_warning') as $leave)

                        <li>
                            <strong>{{ $leave['leave_type'] }} Leave:</strong>
                            {{ $leave['start_date'] }}
                            to
                            {{ $leave['end_date'] }}
                        </li>

                    @endforeach

                </ul>

                <p>
                    Do you want to proceed with this assignment change
                    despite the pending leave request?
                </p>

                <p>
                    Selecting <strong>Yes</strong> confirms that you have
                    reviewed this warning. The decision will be recorded
                    in the Activity Log.
                </p>

                <div class="sick-leave-modal-actions">

                    <button
                        type="button"
                        class="sick-leave-no-btn"
                        id="cancelSickLeaveConfirmation"
                    >
                        No, Go Back
                    </button>

                    <button
                        type="button"
                        class="sick-leave-yes-btn"
                        id="confirmSickLeaveAssignment"
                    >
                        Yes, Proceed
                    </button>

                </div>

            </div>

        </div>

    @endif

</div>

{{-- FLATPICKR DATE & TIME PICKER --}}

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | FLATPICKR
    |--------------------------------------------------------------------------
    */

    if (typeof flatpickr !== 'undefined') {

        flatpickr(".assignment-datetime", {

            enableTime: true,
            dateFormat: "Y-m-d H:i",
            altInput: true,
            altFormat: "d-m-Y h:i K",
            time_24hr: false,
            minuteIncrement: 5,
            allowInput: true,
            disableMobile: true,
            clickOpens: true,

            onReady: function (selectedDates, dateStr, instance) {

                const doneButton = document.createElement('button');

                doneButton.type = 'button';
                doneButton.className = 'flatpickr-done-btn';
                doneButton.textContent = 'Done';

                doneButton.addEventListener('click', function () {
                    instance.close();
                });

                instance.calendarContainer.appendChild(doneButton);

            }

        });

    } else {

        console.error('Flatpickr library failed to load.');

    }

    /*
    |--------------------------------------------------------------------------
    | SPECIAL STATUS REQUEST FIELDS
    |--------------------------------------------------------------------------
    */

    const statusSelect =
        document.getElementById('status');

    const reasonGroup =
        document.getElementById('assignment_reason_group');

    const reasonInput =
        document.getElementById('reason');

    const deliveryHelp =
        document.getElementById('assignment_delivery_help');

    const podInput =
        document.getElementById('pod_file');

    const submitButton =
        document.getElementById('assignment_submit_button');

    const hasExistingPod =
        {{ $assignment->pod_file ? 'true' : 'false' }};

    function updateStatusFields() {

        if (!statusSelect) {
            return;
        }

        const selectedStatus = statusSelect.value;

        const requiresReason =
            selectedStatus === 'Cancelled' ||
            selectedStatus === 'Suspended';

        const requiresDelivery =
            selectedStatus === 'Delivered';

        if (reasonGroup) {
            reasonGroup.style.display =
                requiresReason ? 'flex' : 'none';
        }

        if (reasonInput) {
            reasonInput.required = requiresReason;
        }

        if (deliveryHelp) {
            deliveryHelp.style.display =
                requiresDelivery ? 'block' : 'none';
        }

        if (podInput) {
            podInput.required =
                requiresDelivery && !hasExistingPod;
        }

        if (submitButton) {

            if (requiresDelivery) {
                submitButton.textContent = 'Submit Delivered Request';
            } else if (requiresReason) {
                submitButton.textContent = 'Submit Status Request';
            } else {
                submitButton.textContent = 'Save Changes';
            }

        }

    }

    if (statusSelect) {

        statusSelect.addEventListener('change', updateStatusFields);

        updateStatusFields();

    }

    /*
    |--------------------------------------------------------------------------
    | PENDING LEAVE CONFIRMATION
    |--------------------------------------------------------------------------
    */

    const modal =
        document.getElementById('pendingSickLeaveModal');

    const form =
        document.getElementById('assignmentEditForm');

    const confirmButton =
        document.getElementById('confirmSickLeaveAssignment');

    const cancelButton =
        document.getElementById('cancelSickLeaveConfirmation');

    const confirmationInput =
        document.getElementById('confirm_pending_sick_leave');

    if (
        modal &&
        form &&
        confirmButton &&
        cancelButton &&
        confirmationInput
    ) {

        cancelButton.addEventListener('click', function () {

            modal.remove();

            confirmationInput.value = '0';

        });

        confirmButton.addEventListener('click', function () {

            confirmationInput.value = '1';

            confirmButton.disabled = true;

            confirmButton.textContent = 'Processing...';

            form.requestSubmit();

        });

    }

});
</script>

@endsection