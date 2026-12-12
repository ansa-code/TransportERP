@extends('layouts.app')

@section('content')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
    .assignment-create-page {
        max-width: 1100px;
        margin: 0 auto;
    }

    .assignment-form-header {
        margin-bottom: 22px;
    }

    .assignment-form-header h1 {
        margin: 0;
        color: #14213d;
        font-size: 28px;
        font-weight: 800;
    }

    .assignment-form-header p {
        margin: 6px 0 0;
        color: #6c757d;
        font-size: 13px;
    }

    .assignment-form-card {
        background: #ffffff;
        border: 1px solid #e5eaf0;
        border-radius: 18px;
        box-shadow: 0 5px 18px rgba(31,62,94,.07);
        overflow: hidden;
    }

    .assignment-section {
        padding: 22px;
        border-bottom: 1px solid #edf0f3;
    }

    .assignment-section:last-child {
        border-bottom: none;
    }

    .assignment-section-title {
        margin: 0 0 17px;
        color: #1d3557;
        font-size: 17px;
        font-weight: 800;
    }

    .assignment-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 17px;
    }

    .assignment-field {
        min-width: 0;
    }

    .assignment-field.full-width {
        grid-column: 1 / -1;
    }

    .assignment-field label {
        display: block;
        margin-bottom: 7px;
        color: #495057;
        font-size: 12px;
        font-weight: 800;
    }

    .required-mark {
        color: #dc3545;
    }

    .assignment-input,
    .assignment-select,
    .assignment-textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #ced4da;
        border-radius: 8px;
        background: #ffffff;
        color: #343a40;
        font-size: 13px;
        outline: none;
    }

    .assignment-input,
    .assignment-select {
        height: 43px;
        padding: 0 13px;
    }

    .assignment-textarea {
        min-height: 100px;
        padding: 11px 13px;
        resize: vertical;
        font-family: inherit;
    }

    .assignment-input:focus,
    .assignment-select:focus,
    .assignment-textarea:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 3px rgba(13,110,253,.10);
    }

    .assignment-readonly {
        background: #f8f9fa;
        color: #6c757d;
        cursor: not-allowed;
    }

    .assignment-help {
        margin-top: 6px;
        color: #8a94a0;
        font-size: 11px;
    }

    .assignment-error {
        margin-top: 5px;
        color: #dc3545;
        font-size: 11px;
        font-weight: 600;
    }

    .assignment-validation-summary {
        margin-bottom: 18px;
        padding: 14px 16px;
        border: 1px solid #f1aeb5;
        border-radius: 8px;
        background: #f8d7da;
        color: #842029;
        font-size: 13px;
    }

    .assignment-validation-summary ul {
        margin: 5px 0 0;
        padding-left: 20px;
    }

    .assignment-workflow-notice {
        margin: 0 22px 20px;
        padding: 14px 16px;
        border: 1px solid #b6d4fe;
        border-radius: 8px;
        background: #e7f1ff;
        color: #084298;
        font-size: 13px;
        line-height: 1.6;
    }

    .assignment-workflow-notice strong {
        display: block;
        margin-bottom: 4px;
    }

    .assignment-form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 9px;
        padding: 20px 22px;
        background: #f8f9fa;
    }

    .assignment-back-btn,
    .assignment-save-btn {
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

    .assignment-back-btn {
        background: #6c757d;
        color: #ffffff;
    }

    .assignment-back-btn:hover {
        background: #5c636a;
        color: #ffffff;
    }

    .assignment-save-btn {
        background: #0d6efd;
        color: #ffffff;
        border: none;
        cursor: pointer;
    }

    .assignment-save-btn:hover {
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

    @media (max-width: 700px) {
        .assignment-grid {
            grid-template-columns: 1fr;
        }

        .assignment-field.full-width {
            grid-column: auto;
        }

        .assignment-section {
            padding: 17px;
        }

        .assignment-workflow-notice {
            margin-left: 17px;
            margin-right: 17px;
        }

        .assignment-form-actions {
            padding: 17px;
            flex-direction: column-reverse;
        }

        .assignment-back-btn,
        .assignment-save-btn {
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

<div class="assignment-create-page">

    {{-- PAGE HEADER --}}

    <div class="assignment-form-header">
        <h1>Create Assignment</h1>
        <p>Create a long-running client allocation for a vehicle and driver</p>
    </div>

    {{-- VALIDATION SUMMARY --}}

    @if ($errors->any())
        <div class="assignment-validation-summary" role="alert">
            <strong>Please fix the following errors:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORM CARD --}}

    <div class="assignment-form-card">

        <form
            id="assignmentCreateForm"
            action="{{ route('assignments.store') }}"
            method="POST"
        >

            @csrf

            <input
                type="hidden"
                name="confirm_pending_sick_leave"
                id="confirm_pending_sick_leave"
                value="0"
            >

            {{-- STATUS IS CONTROLLED BY THE CONTROLLER --}}

            {{-- ASSIGNMENT INFORMATION --}}

            <div class="assignment-section">

                <h2 class="assignment-section-title">
                    Assignment Information
                </h2>

                <div class="assignment-grid">

                    {{-- Assignment Number --}}

                    <div class="assignment-field">

                        <label for="assignment_no_display">
                            Assignment No.
                        </label>

                        <input
                            type="text"
                            id="assignment_no_display"
                            class="assignment-input assignment-readonly"
                            value="Auto Generated"
                            readonly
                        >

                        <div class="assignment-help">
                            Format: AST-ASG-YYYY-#####
                        </div>

                    </div>

                    {{-- Client --}}

                    <div class="assignment-field">

                        <label for="client_id">
                            Client <span class="required-mark">*</span>
                        </label>

                        <select
                            id="client_id"
                            name="client_id"
                            class="assignment-select"
                            required
                        >

                            <option value="">Select Client</option>

                            @foreach($clients as $client)
                                <option
                                    value="{{ $client->id }}"
                                    {{ old('client_id') == $client->id ? 'selected' : '' }}
                                >
                                    {{ $client->client_name }}
                                </option>
                            @endforeach

                        </select>

                        @error('client_id')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Vehicle --}}

                    <div class="assignment-field">

                        <label for="vehicle_id">
                            Vehicle
                        </label>

                        <select
                            id="vehicle_id"
                            name="vehicle_id"
                            class="assignment-select"
                        >

                            <option value="">Select Vehicle (Optional)</option>

                            @foreach($vehicles as $vehicle)
                                <option
                                    value="{{ $vehicle->id }}"
                                    {{ old('vehicle_id') == $vehicle->id ? 'selected' : '' }}
                                >
                                    {{ $vehicle->plate_number ?? 'No Plate' }}
                                </option>
                            @endforeach

                        </select>

                        @error('vehicle_id')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                        <div class="assignment-help">
                            Vehicle can be assigned now or added later.
                        </div>

                    </div>

                    {{-- Driver --}}

                    <div class="assignment-field">

                        <label for="driver_id">
                            Driver
                        </label>

                        <select
                            id="driver_id"
                            name="driver_id"
                            class="assignment-select"
                        >

                            <option value="">Select Driver (Optional)</option>

                            @foreach($drivers as $driver)
                                <option
                                    value="{{ $driver->id }}"
                                    {{ old('driver_id') == $driver->id ? 'selected' : '' }}
                                >
                                    {{ $driver->driver_name }}
                                </option>
                            @endforeach

                        </select>

                        @error('driver_id')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                        <div class="assignment-help">
                            Driver can be assigned now or added later.
                        </div>

                    </div>

                    {{-- Initial Status --}}

                    <div class="assignment-field">

                        <label>
                            Initial Status
                        </label>

                        <input
                            type="text"
                            class="assignment-input assignment-readonly"
                            value="Automatically Determined"
                            readonly
                        >

                        <div class="assignment-help">
                            Both Driver and Vehicle selected: Assigned.
                            If either is missing: Planned.
                        </div>

                    </div>

                </div>

            </div>

            {{-- CONTRACT AND RATE --}}

            <div class="assignment-section">

                <h2 class="assignment-section-title">
                    Contract &amp; Rate
                </h2>

                <div class="assignment-grid">

                    {{-- Start Date --}}

                    <div class="assignment-field">

                        <label for="start_date">
                            Start Date <span class="required-mark">*</span>
                        </label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="{{ old('start_date') }}"
                            class="assignment-input"
                            required
                        >

                        @error('start_date')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- End Date --}}

                    <div class="assignment-field">

                        <label for="end_date">
                            End Date <span class="required-mark">*</span>
                        </label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="{{ old('end_date') }}"
                            class="assignment-input"
                            required
                        >

                        @error('end_date')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Rate --}}

                    <div class="assignment-field">

                        <label for="rate">
                            Rate <span class="required-mark">*</span>
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="99999999.99"
                            id="rate"
                            name="rate"
                            value="{{ old('rate') }}"
                            class="assignment-input"
                            placeholder="0.00"
                            required
                        >

                        @error('rate')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Rate Basis --}}

                    <div class="assignment-field">

                        <label for="rate_basis">
                            Rate Basis <span class="required-mark">*</span>
                        </label>

                        <select
                            id="rate_basis"
                            name="rate_basis"
                            class="assignment-select"
                            required
                        >

                            <option value="">Select Rate Basis</option>

                            <option
                                value="Per Day"
                                {{ old('rate_basis') === 'Per Day' ? 'selected' : '' }}
                            >
                                Per Day
                            </option>

                            <option
                                value="Per Month"
                                {{ old('rate_basis', 'Per Month') === 'Per Month' ? 'selected' : '' }}
                            >
                                Per Month
                            </option>

                            <option
                                value="Per Trip"
                                {{ old('rate_basis') === 'Per Trip' ? 'selected' : '' }}
                            >
                                Per Trip
                            </option>

                            <option
                                value="Fixed"
                                {{ old('rate_basis') === 'Fixed' ? 'selected' : '' }}
                            >
                                Fixed
                            </option>

                            <option
                                value="Custom"
                                {{ old('rate_basis') === 'Custom' ? 'selected' : '' }}
                            >
                                Custom
                            </option>

                        </select>

                        @error('rate_basis')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Fuel Rule --}}

                    <div class="assignment-field full-width">

                        <label for="fuel_rule">Fuel Rule</label>

                        <select
                            id="fuel_rule"
                            name="fuel_rule"
                            class="assignment-select"
                        >

                            <option value="">Select Fuel Rule</option>

                            <option
                                value="Included"
                                {{ old('fuel_rule') === 'Included' ? 'selected' : '' }}
                            >
                                Included
                            </option>

                            <option
                                value="AL SHAQRA Cost"
                                {{ old('fuel_rule') === 'AL SHAQRA Cost' ? 'selected' : '' }}
                            >
                                AL SHAQRA Cost
                            </option>

                            <option
                               value="Client Reimbursable"
                                {{ old('fuel_rule') === 'Client Reimbursable' ? 'selected' : '' }}
                            >
                                Client Reimbursable
                            </option>

                            <option
                                value="Client Direct"
                                {{ old('fuel_rule') === 'Client Direct' ? 'selected' : '' }}
                            >
                                Client Direct
                            </option>

                        </select>

                        @error('fuel_rule')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                </div>

            </div>
            {{-- REMARKS --}}

            <div class="assignment-section">

                <h2 class="assignment-section-title">
                    Remarks
                </h2>

                <div class="assignment-grid">

                    <div class="assignment-field full-width">

                        <label for="remarks">Remarks</label>

                        <textarea
                            id="remarks"
                            name="remarks"
                            class="assignment-textarea"
                            placeholder="Add assignment remarks..."
                        >{{ old('remarks') }}</textarea>

                        @error('remarks')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                </div>

            </div>

            {{-- LOADING, DELIVERY AND FREIGHT --}}

            <div class="assignment-section">

                <h2 class="assignment-section-title">
                    Loading &amp; Delivery
                </h2>

                <div class="assignment-grid">

                    {{-- Loading Date & Time --}}

                    <div class="assignment-field">

                        <label for="loading_date">
                            Loading Date &amp; Time
                            <span class="required-mark">*</span>
                        </label>

                        <input
    type="text"
    id="loading_date"
    name="loading_date"
    value="{{ old('loading_date') }}"
    class="assignment-input assignment-datetime"
    placeholder="Select loading date & time"
    autocomplete="off"
    readonly
    required
>

                        @error('loading_date')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Delivery Date & Time --}}

                    <div class="assignment-field">

                        <label for="delivery_date">
                            Delivery Date &amp; Time
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            id="delivery_date"
                            name="delivery_date"
                            value="{{ old('delivery_date') }}"
                            class="assignment-input assignment-datetime"
                            placeholder="Select delivery date & time"
                            autocomplete="off"
                            required
                        >

                        <div class="assignment-help">
                            Delivery can be at the loading time or a later date and time.
                        </div>

                        @error('delivery_date')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Freight Amount --}}

                    <div class="assignment-field">

                        <label for="freight_amount">
                            Freight Amount
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="99999999.99"
                            id="freight_amount"
                            name="freight_amount"
                            value="{{ old('freight_amount') }}"
                            class="assignment-input"
                            placeholder="0.00"
                        >

                        @error('freight_amount')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Notes --}}

                    <div class="assignment-field">

                        <label for="notes">Notes</label>

                        <input
                            type="text"
                            id="notes"
                            name="notes"
                            value="{{ old('notes') }}"
                            class="assignment-input"
                            placeholder="Additional notes"
                        >

                        @error('notes')
                            <div class="assignment-error">{{ $message }}</div>
                        @enderror

                    </div>

                </div>

            </div>

            {{-- AUTOMATIC WORKFLOW NOTICE --}}

            <div class="assignment-workflow-notice">

                <strong>Automatic Assignment Workflow</strong>

                This assignment will be created without Admin approval.

                If both Driver and Vehicle are selected, its initial status
                will automatically be Assigned.

                If either Driver or Vehicle is missing, its initial status
                will automatically be Planned.

                The status will be updated automatically according to
                the assignment workflow.

            </div>

            {{-- FORM ACTIONS --}}

            <div class="assignment-form-actions">

                <a
                    href="{{ route('assignments.index') }}"
                    class="assignment-back-btn"
                >
                    ← Back
                </a>

                <button
                    type="submit"
                    class="assignment-save-btn"
                >
                    Create Assignment
                </button>

            </div>

        </form>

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
                    The selected driver has a Pending Leave request
                    that overlaps with this assignment's operational period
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
                    Do you want to proceed with creating this assignment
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
            allowInput: false,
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

{{-- PENDING LEAVE CONFIRMATION SCRIPT --}}

@if(session('pending_sick_leave_warning'))

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const modal =
                document.getElementById('pendingSickLeaveModal');

            const form =
                document.getElementById('assignmentCreateForm');

            const confirmButton =
                document.getElementById('confirmSickLeaveAssignment');

            const cancelButton =
                document.getElementById('cancelSickLeaveConfirmation');

            const confirmationInput =
                document.getElementById('confirm_pending_sick_leave');

            if (
                !modal ||
                !form ||
                !confirmButton ||
                !cancelButton ||
                !confirmationInput
            ) {
                return;
            }

            // No: close the warning without submitting the assignment.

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