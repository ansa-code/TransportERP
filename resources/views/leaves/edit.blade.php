@extends('layouts.app')

@section('title', 'Edit Leave')

@section('content')

<style>
    .leave-form-page {
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        margin-bottom: 24px;
    }

    .page-title {
        margin: 0;
        font-size: 28px;
        font-weight: 800;
        color: #101d42;
    }

    .page-subtitle {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 14px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border: 1px solid #d8dee8;
        border-radius: 9px;
        background: #fff;
        color: #334155;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
    }

    .back-btn:hover {
        background: #f8fafc;
        color: #101d42;
    }

    .form-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 26px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, .05);
    }

    .section-title {
        margin: 0 0 5px;
        color: #101d42;
        font-size: 18px;
        font-weight: 800;
    }

    .section-subtitle {
        margin: 0 0 22px;
        color: #64748b;
        font-size: 13px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-label {
        margin-bottom: 7px;
        color: #334155;
        font-size: 13px;
        font-weight: 750;
    }

    .required {
        color: #dc2626;
    }

    .form-control,
    .form-select,
    .form-textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #d8dee8;
        border-radius: 8px;
        background: #fff;
        color: #334155;
        font-size: 13px;
        outline: none;
        transition: .2s ease;
    }

    .form-control,
    .form-select {
        height: 42px;
        padding: 0 12px;
    }

    .form-textarea {
        min-height: 110px;
        padding: 11px 12px;
        resize: vertical;
    }

    .form-control:focus,
    .form-select:focus,
    .form-textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
    }

    .readonly-control {
        background: #f8fafc;
        color: #64748b;
        cursor: not-allowed;
    }

    .form-help {
        margin-top: 6px;
        color: #94a3b8;
        font-size: 11px;
    }

    .error-text {
        margin-top: 6px;
        color: #dc2626;
        font-size: 12px;
        font-weight: 600;
    }

    .approval-box {
        margin-top: 24px;
        padding: 18px;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        background: #f8fafc;
    }

    .approval-box-title {
        margin: 0 0 5px;
        color: #101d42;
        font-size: 15px;
        font-weight: 800;
    }

    .approval-box-text {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.7;
    }

    .approval-pending {
        display: inline-flex;
        align-items: center;
        margin-top: 12px;
        padding: 7px 12px;
        border-radius: 6px;
        background: #fff7ed;
        color: #c2410c;
        font-size: 12px;
        font-weight: 750;
    }

    .correction-box {
        margin-bottom: 24px;
        padding: 18px;
        border: 1px solid #fdba74;
        border-left: 4px solid #ea580c;
        border-radius: 11px;
        background: #fff7ed;
    }

    .correction-box-title {
        margin: 0 0 7px;
        color: #9a3412;
        font-size: 16px;
        font-weight: 800;
    }

    .correction-box-text {
        margin: 0;
        color: #9a3412;
        font-size: 13px;
        line-height: 1.7;
    }

    .correction-reason {
        margin-top: 12px;
        padding: 12px;
        border-radius: 8px;
        background: #ffedd5;
        color: #7c2d12;
        font-size: 13px;
        line-height: 1.7;
        white-space: pre-line;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 26px;
        padding-top: 20px;
        border-top: 1px solid #e5e7eb;
    }

    .cancel-btn,
    .save-btn {
        height: 40px;
        padding: 0 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 750;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
    }

    .cancel-btn {
        background: #fff;
        color: #475569;
        border-color: #d8dee8;
    }

    .cancel-btn:hover {
        background: #f8fafc;
    }

    .save-btn {
        background: #101d42;
        color: #fff;
        border-color: #101d42;
    }

    .save-btn:hover {
        background: #193b8f;
        border-color: #193b8f;
    }

    @media (max-width: 700px) {
        .page-header {
            flex-direction: column;
        }

        .back-btn {
            width: 100%;
            justify-content: center;
        }

        .form-card {
            padding: 20px;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-group.full-width {
            grid-column: auto;
        }

        .form-actions {
            flex-direction: column-reverse;
        }

        .cancel-btn,
        .save-btn {
            width: 100%;
        }
    }
</style>

<div class="leave-form-page">

    <div class="page-header">

        <div>
            <h1 class="page-title">Edit Leave</h1>

            <p class="page-subtitle">
                Update driver leave details and submit changes for approval.
            </p>
        </div>

        <a
            href="{{ route('leaves.index') }}"
            class="back-btn"
        >
            ← Back to Leave
        </a>

    </div>

    <div class="form-card">

        @if($returnedRequest)

            <div class="correction-box">

                <h3 class="correction-box-title">
                    Returned for Correction
                </h3>

                <p class="correction-box-text">
                    Your previous Leave request was returned by Admin.
                    Please review the remarks, correct the information
                    and resubmit your request.
                </p>

                @if($returnedRequest->review_notes)

                    <div class="correction-reason">
                        <strong>Admin's Correction Remarks:</strong>

                        <div style="margin-top:5px;">
                            {{ $returnedRequest->review_notes }}
                        </div>
                    </div>

                @endif

            </div>

        @endif

        <h2 class="section-title">
            Leave Information
        </h2>

        <p class="section-subtitle">
            Update the leave record using the fields below.
        </p>

        <form
            method="POST"
            action="{{ route('leaves.update', $leave->id) }}"
        >

            @csrf
            @method('PUT')

            <input
                type="hidden"
                name="approval_status"
                value="{{ $leave->approval_status }}"
            >

            <div class="form-grid">

                {{-- DRIVER --}}

                <div class="form-group">

                    <label class="form-label" for="driver_id">
                        Driver <span class="required">*</span>
                    </label>

                    <select
                        name="driver_id"
                        id="driver_id"
                        class="form-select"
                        required
                    >
                        <option value="">
                            Select Active Driver
                        </option>

                        @foreach($drivers as $driver)

                            <option
                                value="{{ $driver->id }}"
                                {{ old('driver_id', $formValues['driver_id']) == $driver->id ? 'selected' : '' }}
                            >
                                {{ $driver->driver_name }}

                                @if($driver->driver_code)
                                    — {{ $driver->driver_code }}
                                @endif
                            </option>

                        @endforeach

                    </select>

                    @error('driver_id')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

                {{-- LEAVE TYPE --}}

                <div class="form-group">

                    <label class="form-label" for="leave_type">
                        Leave Type <span class="required">*</span>
                    </label>

                    <select
                        name="leave_type"
                        id="leave_type"
                        class="form-select"
                        required
                    >
                        <option value="">Select Leave Type</option>

                        <option value="Annual"
                            {{ old('leave_type', $formValues['leave_type']) === 'Annual' ? 'selected' : '' }}>
                            Annual
                        </option>

                        <option value="Sick"
                            {{ old('leave_type', $formValues['leave_type']) === 'Sick' ? 'selected' : '' }}>
                            Sick
                        </option>

                        <option value="Emergency"
                            {{ old('leave_type', $formValues['leave_type']) === 'Emergency' ? 'selected' : '' }}>
                            Emergency
                        </option>

                        <option value="Unpaid"
                            {{ old('leave_type', $formValues['leave_type']) === 'Unpaid' ? 'selected' : '' }}>
                            Unpaid
                        </option>

                        <option value="Other"
                            {{ old('leave_type', $formValues['leave_type']) === 'Other' ? 'selected' : '' }}>
                            Other
                        </option>

                    </select>

                    @error('leave_type')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

                {{-- START DATE --}}

                <div class="form-group">

                    <label class="form-label" for="start_date">
                        Start Date <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        name="start_date"
                        id="start_date"
                        class="form-control"
                        value="{{ old('start_date', !empty($formValues['start_date']) ? \Illuminate\Support\Carbon::parse($formValues['start_date'])->format('Y-m-d') : '') }}"
                        required
                    >

                    @error('start_date')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

                {{-- END DATE --}}

                <div class="form-group">

                    <label class="form-label" for="end_date">
                        End Date <span class="required">*</span>
                    </label>

                    <input
                        type="date"
                        name="end_date"
                        id="end_date"
                        class="form-control"
                        value="{{ old('end_date', !empty($formValues['end_date']) ? \Illuminate\Support\Carbon::parse($formValues['end_date'])->format('Y-m-d') : '') }}"
                        required
                    >

                    <div class="form-help">
                        End Date must be on or after Start Date.
                    </div>

                    @error('end_date')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

                {{-- APPROVAL STATUS --}}

                <div class="form-group">

                    <label class="form-label" for="approval_status_display">
                        Current Approval Status
                    </label>

                    <input
                        type="text"
                        id="approval_status_display"
                        class="form-control readonly-control"
                        value="{{ $leave->approval_status }}"
                        readonly
                    >

                    <div class="form-help">
                        Only Admin can approve, reject, or change this status.
                    </div>

                    @error('approval_status')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

                {{-- REPLACEMENT DRIVER --}}

                <div class="form-group">

                    <label class="form-label" for="replacement_driver_id">
                        Replacement Driver
                    </label>

                    <select
                        name="replacement_driver_id"
                        id="replacement_driver_id"
                        class="form-select"
                    >
                        <option value="">
                            No Replacement Driver
                        </option>

                        @foreach($drivers as $driver)

                            <option
                                value="{{ $driver->id }}"
                                {{ old('replacement_driver_id', $formValues['replacement_driver_id'] ?? '') == $driver->id ? 'selected' : '' }}
                            >
                                {{ $driver->driver_name }}

                                @if($driver->driver_code)
                                    — {{ $driver->driver_code }}
                                @endif

                            </option>

                        @endforeach

                    </select>

                    <div class="form-help">
                        Replacement driver cannot be the same driver.
                    </div>

                    @error('replacement_driver_id')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

                {{-- ADDITIONAL NOTES --}}

                <div class="form-group full-width">

                    <label class="form-label" for="approval_notes">
                        Additional Notes
                    </label>

                    <textarea
                        name="approval_notes"
                        id="approval_notes"
                        class="form-textarea"
                        placeholder="Enter additional information about these changes..."
                    >{{ old('approval_notes', $formValues['approval_notes'] ?? '') }}</textarea>

                    <div class="form-help">
                        Optional notes for the Admin reviewing this request.
                    </div>

                    @error('approval_notes')
                        <div class="error-text">{{ $message }}</div>
                    @enderror

                </div>

            </div>
            {{-- APPROVAL INFORMATION --}}

            <div class="approval-box">

                @if($returnedRequest)

                    <h3 class="approval-box-title">
                        Resubmit Corrected Leave
                    </h3>

                    <p class="approval-box-text">
                        Your corrected information will be sent back
                        to Admin for review. Your previous rejection
                        history will remain محفوظ in the system.
                    </p>

                    <div class="approval-pending">
                        Resubmission Requires Admin Approval
                    </div>

                @else

                    <h3 class="approval-box-title">
                        Leave Approval
                    </h3>

                    <p class="approval-box-text">
                        Your changes will be submitted to Admin for approval.
                        The existing Leave record will remain unchanged until
                        the Admin approves the request.
                    </p>

                    <div class="approval-pending">
                        Changes Require Admin Approval
                    </div>

                @endif

            </div>

            {{-- FORM ACTIONS --}}

            <div class="form-actions">

                <a
                    href="{{ route('leaves.index') }}"
                    class="cancel-btn"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="save-btn"
                >
                    {{ $returnedRequest ? 'Resubmit Corrected Request' : 'Submit For Approval' }}
                </button>

            </div>

        </form>

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const startDate =
            document.getElementById('start_date');

        const endDate =
            document.getElementById('end_date');

        function updateEndDateMinimum() {

            if (
                startDate &&
                endDate &&
                startDate.value
            ) {
                endDate.min = startDate.value;

                if (
                    endDate.value &&
                    endDate.value < startDate.value
                ) {
                    endDate.value = '';
                }
            }
        }

        if (startDate) {

            startDate.addEventListener(
                'change',
                updateEndDateMinimum
            );

            updateEndDateMinimum();
        }

        // Prevent selecting the same driver as replacement.

        const driverSelect =
            document.getElementById('driver_id');

        const replacementSelect =
            document.getElementById('replacement_driver_id');

        function preventSameDriver() {

            if (
                !driverSelect ||
                !replacementSelect
            ) {
                return;
            }

            const driverId = driverSelect.value;

            Array.from(
                replacementSelect.options
            ).forEach(function (option) {

                if (!option.value) {
                    return;
                }

                option.disabled =
                    option.value === driverId;

            });

            if (
                replacementSelect.value === driverId
            ) {
                replacementSelect.value = '';
            }
        }

        if (driverSelect) {

            driverSelect.addEventListener(
                'change',
                preventSameDriver
            );

            preventSameDriver();
        }

    });
</script>

@endsection