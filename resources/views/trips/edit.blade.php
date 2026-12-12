@extends('layouts.app')

@section('content')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
.trip-form-page {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
}

.trip-form-header {
    margin-bottom: 24px;
}

.trip-form-header h1 {
    margin: 0;
    color: #14213d;
    font-size: 28px;
    font-weight: 800;
}

.trip-form-header p {
    margin: 6px 0 0;
    color: #6c757d;
    font-size: 13px;
}

.trip-form-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 10px 24px rgba(15,23,42,.06);
}

.trip-form-section {
    margin-bottom: 26px;
}

.trip-form-section:last-child {
    margin-bottom: 0;
}

.trip-form-section-title {
    margin-bottom: 16px;
    color: #1e293b;
    font-size: 15px;
    font-weight: 800;
    padding-bottom: 9px;
    border-bottom: 1px solid #edf1f5;
}

.trip-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.trip-form-group {
    display: flex;
    flex-direction: column;
}

.trip-form-group.full-width {
    grid-column: 1 / -1;
}

.trip-form-label {
    margin-bottom: 7px;
    color: #334155;
    font-size: 12px;
    font-weight: 800;
}

.trip-form-input,
.trip-form-select,
.trip-form-textarea {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #dbe3ef;
    border-radius: 9px;
    background: #ffffff;
    color: #334155;
    font-size: 13px;
    outline: none;
    box-sizing: border-box;
}

.trip-form-input:focus,
.trip-form-select:focus,
.trip-form-textarea:focus {
    border-color: #0d6efd;
    box-shadow: 0 0 0 3px rgba(13,110,253,.10);
}

.trip-form-textarea {
    min-height: 100px;
    resize: vertical;
}

.trip-form-help {
    margin-top: 5px;
    color: #94a3b8;
    font-size: 11px;
}

.trip-current-pod {
    margin-top: 8px;
    font-size: 11px;
    color: #64748b;
}

.trip-current-pod strong {
    color: #334155;
}

.trip-form-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 26px;
    padding-top: 20px;
    border-top: 1px solid #edf1f5;
}

.trip-cancel-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 17px;
    background: #e2e8f0;
    color: #334155;
    text-decoration: none;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
}

.trip-cancel-btn:hover {
    background: #cbd5e1;
    color: #334155;
}

.trip-save-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 18px;
    background: #0d6efd;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.trip-save-btn:hover {
    background: #0b5ed7;
}

.trip-error-box {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 20px;
    font-size: 12px;
}

.trip-error-box ul {
    margin: 0;
    padding-left: 18px;
}

.trip-closed-box {
    background: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 20px;
    font-size: 12px;
}

.trip-info-box {
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 20px;
    font-size: 12px;
    line-height: 1.5;
}

.trip-status-box {
    background: #f8fafc;
    color: #334155;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 11px 12px;
    font-size: 13px;
    font-weight: 700;
}

.trip-reason-group {
    display: none;
}

.flatpickr-calendar {
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(15,23,42,.15);
}

.flatpickr-day.selected,
.flatpickr-day.startRange,
.flatpickr-day.endRange {
    background: #0d6efd;
    border-color: #0d6efd;
}

.flatpickr-day.today {
    border-color: #0d6efd;
}

.trip-datetime:not(.flatpickr-input) {
    padding-right: 38px !important;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M16 3v4M8 3v4M3 10h18'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 17px 17px;
    cursor: pointer;
}

.flatpickr-done-btn {
    display: block;
    width: calc(100% - 16px);
    margin: 8px;
    padding: 8px 12px;
    background: #0d6efd;
    color: #ffffff;
    border: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.flatpickr-done-btn:hover {
    background: #0b5ed7;
}

@media (max-width: 700px) {
    .trip-form-grid {
        grid-template-columns: 1fr;
    }

    .trip-form-group.full-width {
        grid-column: auto;
    }

    .trip-form-card {
        padding: 18px;
    }

    .trip-form-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .trip-cancel-btn,
    .trip-save-btn {
        width: 100%;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<div class="trip-form-page">

    <div class="trip-form-header">
        <h1>Edit Trip</h1>
        <p>Update trip details, route, resources and billing information.</p>
    </div>

    @if($errors->any())
        <div class="trip-error-box">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($trip->status === 'Closed')
        <div class="trip-closed-box">
            This trip is currently closed. Editing is restricted.
        </div>
    @endif

    <div class="trip-info-box">
        Normal trip details are saved directly without Admin approval.
        Delivered, Cancelled and Suspended status requests require Admin approval.
        Planned and Assigned trips move automatically according to the workflow.
    </div>

    <div class="trip-form-card">

        <form
            action="{{ route('trips.update', $trip->id) }}"
            method="POST"
            enctype="multipart/form-data"
        >

            @csrf
            @method('PUT')

            {{-- TRIP INFORMATION --}}

            <div class="trip-form-section">

                <div class="trip-form-section-title">
                    Trip Information
                </div>

                <div class="trip-form-grid">

                    <div class="trip-form-group">

                        <label class="trip-form-label">Trip Number</label>

                        <input
                            type="text"
                            value="{{ $trip->trip_no }}"
                            class="trip-form-input"
                            readonly
                        >

                        <div class="trip-form-help">
                            Trip number is generated automatically.
                        </div>

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Assignment</label>

                        <select
                            name="assignment_id"
                            id="assignment_id"
                            class="trip-form-select"
                        >
                            <option value="">Direct Trip — No Assignment</option>

                            @foreach($assignments as $assignment)
                                <option
                                    value="{{ $assignment->id }}"
                                    data-client="{{ $assignment->client_id }}"
                                    data-vehicle="{{ $assignment->vehicle_id }}"
                                    data-driver="{{ $assignment->driver_id }}"
                                    data-rate="{{ $assignment->rate ?? '' }}"
                                    {{ old('assignment_id', $trip->assignment_id) == $assignment->id ? 'selected' : '' }}
                                >
                                    {{ $assignment->assignment_no }}
                                    — {{ $assignment->client?->client_name ?? 'Client' }}
                                    — {{ $assignment->vehicle?->plate_number ?? $assignment->vehicle?->vehicle_number ?? 'Vehicle' }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Client *</label>

                        <select
                            name="client_id"
                            id="client_id"
                            class="trip-form-select"
                            required
                        >
                            <option value="">Select Client</option>

                            @foreach($clients as $client)
                                <option
                                    value="{{ $client->id }}"
                                    {{ old('client_id', $trip->client_id) == $client->id ? 'selected' : '' }}
                                >
                                    {{ $client->client_name }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Vehicle / Number Plate</label>

                        <select
                            name="vehicle_id"
                            id="vehicle_id"
                            class="trip-form-select"
                        >
                            <option value="">Select Vehicle</option>

                            @foreach($vehicles as $vehicle)
                                <option
                                    value="{{ $vehicle->id }}"
                                    {{ old('vehicle_id', $trip->vehicle_id) == $vehicle->id ? 'selected' : '' }}
                                >
                                    {{ $vehicle->plate_number ?? $vehicle->vehicle_number ?? 'Vehicle #' . $vehicle->id }}
                                </option>
                            @endforeach

                        </select>

                        @error('vehicle_id')
                            <div style="color:#dc3545; font-size:12px; margin-top:5px;">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Driver</label>

                        <select
                            name="driver_id"
                            id="driver_id"
                            class="trip-form-select"
                        >
                            <option value="">Select Driver</option>

                            @foreach($drivers as $driver)
                                <option
                                    value="{{ $driver->id }}"
                                    {{ old('driver_id', $trip->driver_id) == $driver->id ? 'selected' : '' }}
                                >
                                    {{ $driver->driver_name }}
                                </option>
                            @endforeach

                        </select>

                        @error('driver_id')
                            <div style="color:#dc3545; font-size:12px; margin-top:5px;">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Current Status</label>

                        <div class="trip-status-box">
                            {{ $trip->status }}
                        </div>

                        <div class="trip-form-help">
                            Planned, Assigned and In Transit status changes are handled automatically.
                        </div>

                    </div>

                </div>

            </div>

            {{-- TRIP DATE & ROUTE --}}

            <div class="trip-form-section">

                <div class="trip-form-section-title">
                    Trip Date & Route
                </div>

                <div class="trip-form-grid">

                    <div class="trip-form-group">

                        <label class="trip-form-label">Trip Start *</label>

                        <input
                            type="text"
                            name="trip_start"
                            id="trip_start"
                            value="{{ old('trip_start', $trip->trip_start ? \Carbon\Carbon::parse($trip->trip_start)->format('Y-m-d H:i') : '') }}"
                            class="trip-form-input trip-datetime"
                            placeholder="Select trip start date & time"
                            autocomplete="off"
                            required
                        >

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Trip End</label>

                        <input
                            type="text"
                            name="trip_end"
                            id="trip_end"
                            value="{{ old('trip_end', $trip->trip_end ? \Carbon\Carbon::parse($trip->trip_end)->format('Y-m-d H:i') : '') }}"
                            class="trip-form-input trip-datetime"
                            placeholder="Select trip end date & time"
                            autocomplete="off"
                        >

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Loading Point *</label>

                        <input
                            type="text"
                            name="loading_point"
                            value="{{ old('loading_point', $trip->loading_point) }}"
                            class="trip-form-input"
                            placeholder="Enter loading location"
                            maxlength="255"
                            required
                        >

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Unloading Point *</label>

                        <input
                            type="text"
                            name="unloading_point"
                            value="{{ old('unloading_point', $trip->unloading_point) }}"
                            class="trip-form-input"
                            placeholder="Enter unloading location"
                            maxlength="255"
                            required
                        >

                    </div>

                </div>

            </div>
            {{-- BILLING --}}

            <div class="trip-form-section">

                <div class="trip-form-section-title">
                    Billing
                </div>

                <div class="trip-form-grid">

                    <div class="trip-form-group">

                        <label class="trip-form-label">Rate *</label>

                        <input
                            type="number"
                            name="rate"
                            id="rate"
                            value="{{ old('rate', $trip->rate) }}"
                            class="trip-form-input"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            required
                        >

                    </div>

                    <div class="trip-form-group">

                        <label class="trip-form-label">Freight Amount *</label>

                        <input
                            type="number"
                            name="freight_amount"
                            id="freight_amount"
                            value="{{ old('freight_amount', $trip->freight_amount) }}"
                            class="trip-form-input"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            required
                        >

                    </div>

                    <div class="trip-form-group full-width">

                        <label class="trip-form-label">POD File</label>

                        <input
                            type="file"
                            name="pod_file"
                            id="pod_file"
                            class="trip-form-input"
                            accept=".pdf,.jpg,.jpeg,.png"
                        >

                        @if($trip->pod_file)
                            <div class="trip-current-pod">
                                <strong>Current POD:</strong>

                                <a
                                    href="{{ asset('storage/' . $trip->pod_file) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View Current File
                                </a>
                            </div>
                        @endif

                        <div class="trip-form-help">
                            Upload a new file only if you want to replace the existing POD.
                            Accepted formats: PDF, JPG, JPEG, PNG. Maximum size: 5 MB.
                        </div>

                    </div>

                    <div class="trip-form-group full-width">

                        <label class="trip-form-label">Remarks</label>

                        <textarea
                            name="remarks"
                            class="trip-form-textarea"
                            placeholder="Enter any additional remarks..."
                        >{{ old('remarks', $trip->remarks) }}</textarea>

                    </div>

                </div>

            </div>

            {{-- SPECIAL STATUS REQUEST --}}

            <div class="trip-form-section">

                <div class="trip-form-section-title">
                    Special Status Request
                </div>

                <div class="trip-form-grid">

                    <div class="trip-form-group full-width">

                        <label class="trip-form-label">
                            Request Status Change
                        </label>

                        <select
                            name="status"
                            id="status"
                            class="trip-form-select"
                        >
                            <option value="">No status change — Save normal edits</option>

                            <option
                                value="Delivered"
                                {{ old('status') === 'Delivered' ? 'selected' : '' }}
                            >
                                Delivered — Requires Admin Approval
                            </option>

                            <option
                                value="Cancelled"
                                {{ old('status') === 'Cancelled' ? 'selected' : '' }}
                            >
                                Cancelled — Requires Admin Approval
                            </option>

                            <option
                                value="Suspended"
                                {{ old('status') === 'Suspended' ? 'selected' : '' }}
                            >
                                Suspended — Requires Admin Approval
                            </option>
                        </select>

                        <div class="trip-form-help">
                            Only select a status when requesting delivery, cancellation or suspension.
                            These requests will be sent for Admin approval.
                        </div>

                    </div>

                    <div
                        class="trip-form-group full-width trip-reason-group"
                        id="trip_reason_group"
                    >

                        <label class="trip-form-label">
                            Reason *
                        </label>

                        <textarea
                            name="reason"
                            id="reason"
                            class="trip-form-textarea"
                            maxlength="2000"
                            placeholder="Enter the reason for cancellation or suspension..."
                        >{{ old('reason') }}</textarea>

                        <div class="trip-form-help">
                            A reason is required for Cancelled and Suspended requests.
                        </div>

                    </div>

                    <div
                        class="trip-form-group full-width"
                        id="trip_delivery_help"
                        style="display:none;"
                    >

                        <div class="trip-info-box" style="margin-bottom:0;">
                            A POD file is required when submitting a Delivered request.
                            The Trip will become Delivered only after Admin approval.
                        </div>

                    </div>

                </div>

            </div>

            {{-- FORM ACTIONS --}}

            <div class="trip-form-actions">

                <a
                    href="{{ route('trips.index') }}"
                    class="trip-cancel-btn"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="trip-save-btn"
                    id="trip_submit_button"
                >
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

{{-- ASSIGNMENT AUTO-FILL, CALENDAR AND STATUS REQUEST HANDLING --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | FLATPICKR DATE & TIME PICKER
    |--------------------------------------------------------------------------
    */

    if (typeof flatpickr !== 'undefined') {

        flatpickr(".trip-datetime", {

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
    | ASSIGNMENT AUTO-FILL
    |--------------------------------------------------------------------------
    */

    const assignmentSelect =
        document.getElementById('assignment_id');

    const clientSelect =
        document.getElementById('client_id');

    const vehicleSelect =
        document.getElementById('vehicle_id');

    const driverSelect =
        document.getElementById('driver_id');

    const rateInput =
        document.getElementById('rate');

    const freightInput =
        document.getElementById('freight_amount');

    if (assignmentSelect) {

        assignmentSelect.addEventListener('change', function () {

            const selectedOption =
                this.options[this.selectedIndex];

            if (!this.value) {
                return;
            }

            const clientId =
                selectedOption.dataset.client;

            const vehicleId =
                selectedOption.dataset.vehicle;

            const driverId =
                selectedOption.dataset.driver;

            const rate =
                selectedOption.dataset.rate;

            if (clientId && clientSelect) {
                clientSelect.value = clientId;
            }

            if (vehicleId && vehicleSelect) {
                vehicleSelect.value = vehicleId;
            }

            if (driverId && driverSelect) {
                driverSelect.value = driverId;
            }

            if (rate && rateInput) {
                rateInput.value = rate;
            }

            if (rate && freightInput) {
                freightInput.value = rate;
            }

        });

    }

    /*
    |--------------------------------------------------------------------------
    | SPECIAL STATUS REQUEST FIELDS
    |--------------------------------------------------------------------------
    */

    const statusSelect =
        document.getElementById('status');

    const reasonGroup =
        document.getElementById('trip_reason_group');

    const reasonInput =
        document.getElementById('reason');

    const deliveryHelp =
        document.getElementById('trip_delivery_help');

    const podInput =
        document.getElementById('pod_file');

    const submitButton =
        document.getElementById('trip_submit_button');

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
            podInput.required = requiresDelivery;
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

});

</script>

@endsection