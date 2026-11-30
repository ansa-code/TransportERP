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
        height: 44px;
        padding: 0 13px;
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

    .approval-notice {
        margin-bottom: 20px;
        padding: 14px 16px;
        border: 1px solid #b6d4fe;
        border-radius: 8px;
        background: #e7f1ff;
        color: #084298;
        font-size: 13px;
        line-height: 1.6;
    }

    .approval-notice strong {
        display: block;
        margin-bottom: 4px;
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

    /* Assignment Date & Time Picker */
    .assignment-datetime:not(.flatpickr-input) {
        padding-right: 38px !important;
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
        <p>Update assignment allocation, dates, billing and status</p>
    </div>

    {{-- TOP VALIDATION SUMMARY --}}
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

    {{-- APPROVAL NOTICE --}}
    <div class="approval-notice">
        <strong>Admin Approval Required</strong>
        Your assignment changes, including status changes, will be
        submitted for Admin/Super Admin approval. The existing assignment
        will remain unchanged until the request is approved.
    </div>

    {{-- FORM --}}
    <div class="assignment-form-card">
        <div class="assignment-form-body">

            <form
                id="assignmentEditForm"
                action="{{ route('assignments.update', $assignment->id) }}"
                method="POST"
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
                        <div class="form-help">Auto-generated assignment number</div>
                    </div>

                    {{-- Client --}}
                    <div class="form-group">
                        <label for="client_id" class="form-label">
                            Client <span class="required-mark">*</span>
                        </label>
                        <select name="client_id" id="client_id" class="form-select" required>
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
                            Vehicle / Truck <span class="required-mark">*</span>
                        </label>
                        <select name="vehicle_id" id="vehicle_id" class="form-select" required>
                            <option value="">Select Vehicle</option>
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
                    </div>

                    {{-- Driver --}}
                    <div class="form-group">
                        <label for="driver_id" class="form-label">
                            Driver <span class="required-mark">*</span>
                        </label>
                        <select name="driver_id" id="driver_id" class="form-select" required>
                            <option value="">Select Driver</option>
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
                        <select name="rate_basis" id="rate_basis" class="form-select" required>
                            <option value="">Select Rate Basis</option>
                            <option value="Per Day" {{ old('rate_basis', $assignment->rate_basis) === 'Per Day' ? 'selected' : '' }}>Per Day</option>
                            <option value="Per Month" {{ old('rate_basis', $assignment->rate_basis) === 'Per Month' ? 'selected' : '' }}>Per Month</option>
                            <option value="Per Trip" {{ old('rate_basis', $assignment->rate_basis) === 'Per Trip' ? 'selected' : '' }}>Per Trip</option>
                            <option value="Fixed" {{ old('rate_basis', $assignment->rate_basis) === 'Fixed' ? 'selected' : '' }}>Fixed</option>
                            <option value="Custom" {{ old('rate_basis', $assignment->rate_basis) === 'Custom' ? 'selected' : '' }}>Custom</option>
                        </select>
                        @error('rate_basis')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- Fuel Rule --}}
                    <div class="form-group">
                        <label for="fuel_rule" class="form-label">
                            Fuel Rule <span class="required-mark">*</span>
                        </label>

                        <select name="fuel_rule" id="fuel_rule" class="form-select" required>
                            <option value="">Select Fuel Rule</option>

                            <option value="Included"
                                {{ old('fuel_rule', $assignment->fuel_rule) === 'Included' ? 'selected' : '' }}>
                                Included
                            </option>

                            <option value="AL SHAQRA Cost"
                                {{ old('fuel_rule', $assignment->fuel_rule) === 'AL SHAQRA Cost' ? 'selected' : '' }}>
                                AL SHAQRA Cost
                            </option>

                            <option value="Client Reimbursable"
                                {{ old('fuel_rule', $assignment->fuel_rule) === 'Client Reimbursable' ? 'selected' : '' }}>
                                Client Reimbursable
                            </option>

                            <option value="Client Direct"
                                {{ old('fuel_rule', $assignment->fuel_rule) === 'Client Direct' ? 'selected' : '' }}>
                                Client Direct
                            </option>
                        </select>

                        @error('fuel_rule')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Status --}}
                    <div class="form-group">
                        <label for="status" class="form-label">
                            Status <span class="required-mark">*</span>
                        </label>

                        <select name="status" id="status" class="form-select" required>
                            <option value="">Select Status</option>

                            @foreach([
                                'Planned',
                                'Assigned',
                                'In Transit',
                                'Delivered',
                                'Closed',
                                'Cancelled',
                                'Suspended'
                            ] as $status)
                                <option
                                    value="{{ $status }}"
                                    {{ old('status', $assignment->status) === $status ? 'selected' : '' }}
                                >
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>

                        <div class="form-help">
                            Status changes will also require Admin approval.
                        </div>

                        @error('status')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Loading Date & Time --}}
                    <div class="form-group">
                        <label for="loading_date" class="form-label">
                            Loading Date &amp; Time <span class="required-mark">*</span>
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
                            Delivery Date &amp; Time <span class="required-mark">*</span>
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

                    {{-- Notes --}}
                    <div class="form-group full-width">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea
                            name="notes"
                            id="notes"
                            class="form-control"
                        >{{ old('notes', $assignment->notes) }}</textarea>
                        @error('notes')
                            <div class="validation-error">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                {{-- ACTIONS --}}
                <div class="form-actions">
                    <a href="{{ route('assignments.index') }}" class="back-btn">
                        Cancel
                    </a>

                    <button type="submit" class="update-btn">
                        Submit For Approval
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
                    Do you want to submit this assignment change for approval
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

});
</script>

{{-- EXISTING PENDING LEAVE CONFIRMATION SCRIPT --}}
@if(session('pending_sick_leave_warning'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('pendingSickLeaveModal');
            const form = document.getElementById('assignmentEditForm');
            const confirmButton = document.getElementById('confirmSickLeaveAssignment');
            const cancelButton = document.getElementById('cancelSickLeaveConfirmation');
            const confirmationInput = document.getElementById('confirm_pending_sick_leave');

            if (!modal || !form || !confirmButton || !cancelButton || !confirmationInput) {
                return;
            }

            // No: close the warning without submitting the approval request.
            cancelButton.addEventListener('click', function () {
                modal.remove();
                confirmationInput.value = '0';
            });

            // Yes: explicitly confirm and submit the original form again.
            confirmButton.addEventListener('click', function () {
                confirmationInput.value = '1';
                confirmButton.disabled = true;
                confirmButton.textContent = 'Processing...';

                form.requestSubmit();
            });
        });
    </script>
@endif

@endsection