@extends('layouts.app')
@section('content')

@php
    $expenseTypes = [
        'Fuel' => ['Fuel Purchase', 'Diesel', 'Petrol', 'Other'],
        'Maintenance' => [
            'Tyre', 'Battery', 'Washing', 'Oil Change',
            'AC Repair', 'Brake', 'Electrical', 'Spare Parts', 'Other',
        ],
        'Visa' => ['Visa Fee', 'Medical', 'Emirates ID', 'Other'],
        'Fine' => ['Traffic Fine', 'Other'],
        'Registration' => ['Registration Fee', 'Renewal', 'Inspection', 'Other'],
        'Insurance' => ['Insurance Premium', 'Renewal', 'Other'],
        'Admin' => ['Office', 'Stationery', 'Other'],
        'Other' => ['Other'],
    ];

    $selectedExpenseTypes = old(
        'expense_type',
        is_array($expense->expense_type)
            ? $expense->expense_type
            : ($expense->expense_type ? [$expense->expense_type] : [])
    );

    if (!is_array($selectedExpenseTypes)) {
        $selectedExpenseTypes = [];
    }

    $insuranceForValue = old('insurance_for', $expense->insurance_for);
    $salaryRecoveryValue = old(
        'salary_recovery_approved',
        $expense->salary_recovery_approved ? '1' : '0'
    );
@endphp

<style>
    .expense-page {
        max-width: 1400px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 24px;
    }

    .page-title {
        margin: 0;
        font-size: 28px;
        font-weight: 700;
        color: #172033;
    }

    .page-subtitle {
        margin: 6px 0 0;
        color: #6b7280;
        font-size: 14px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 16px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #374151;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
    }

    .back-btn:hover {
        background: #f9fafb;
    }

    .form-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 26px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        margin-bottom: 20px;
    }

    .section-title {
        margin: 0 0 18px;
        font-size: 18px;
        font-weight: 700;
        color: #172033;
    }

    .section-subtitle {
        margin: -10px 0 20px;
        color: #6b7280;
        font-size: 13px;
    }

    .form-section {
        margin-bottom: 30px;
    }

    .form-section:last-child {
        margin-bottom: 0;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 22px;
    }

    .form-group {
        min-width: 0;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-label {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        font-weight: 600;
        color: #374151;
    }

    .required {
        color: #dc2626;
    }

    .form-control {
        width: 100%;
        height: 40px;
        padding: 0 12px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
    }

    textarea.form-control {
        height: 105px;
        padding: 11px 12px;
        resize: vertical;
    }

    .form-control:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.10);
    }

    .form-control[readonly] {
        background: #f3f4f6;
        color: #6b7280;
        cursor: not-allowed;
    }

    .help-text {
        margin-top: 6px;
        font-size: 12px;
        color: #6b7280;
    }

    .error-box {
        margin-bottom: 22px;
        padding: 14px 16px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #991b1b;
    }

    .error-box strong {
        display: block;
        margin-bottom: 7px;
    }

    .error-box ul {
        margin: 0;
        padding-left: 18px;
    }

    .expense-type-box {
        position: relative;
    }

    .expense-type-select {
        min-height: 40px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        padding: 7px 38px 7px 10px;
        cursor: pointer;
        position: relative;
        box-sizing: border-box;
    }

    .expense-type-select::after {
        content: '▼';
        position: absolute;
        right: 13px;
        top: 12px;
        font-size: 10px;
        color: #6b7280;
    }

    .selected-types {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        min-height: 24px;
        align-items: center;
    }

    .selected-placeholder {
        color: #9ca3af;
        font-size: 14px;
    }

    .type-chip {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border-radius: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
    }

    .expense-type-options {
        display: none;
        position: absolute;
        z-index: 30;
        left: 0;
        right: 0;
        top: calc(100% + 5px);
        max-height: 220px;
        overflow-y: auto;
        padding: 8px;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 9px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
    }

    .expense-type-options.open {
        display: block;
    }

    .type-option {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 9px 8px;
        border-radius: 7px;
        cursor: pointer;
        font-size: 13px;
        color: #374151;
    }

    .type-option:hover {
        background: #f3f4f6;
    }

    .type-option input {
        width: 15px;
        height: 15px;
        accent-color: #2563eb;
    }

    .cost-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .cost-box {
        padding: 16px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #f9fafb;
    }

    .cost-box.total-box {
        background: #eff6ff;
        border-color: #bfdbfe;
    }

    .cost-label {
        display: block;
        margin-bottom: 7px;
        font-size: 12px;
        font-weight: 700;
        color: #4b5563;
    }

    .cost-input {
        width: 100%;
        height: 40px;
        padding: 0 10px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #fff;
        box-sizing: border-box;
        font-size: 14px;
        outline: none;
    }

    .cost-input:focus {
        border-color: #2563eb;
    }

    .cost-input[readonly] {
        background: #f3f4f6;
        font-weight: 700;
        color: #1d4ed8;
    }

    .salary-recovery-option {
        display: flex;
        align-items: center;
        gap: 9px;
        margin-top: 10px;
        color: #374151;
        font-size: 14px;
        cursor: pointer;
    }

    .salary-recovery-option input {
        width: 17px;
        height: 17px;
        accent-color: #2563eb;
        cursor: pointer;
    }

    .action-row {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 28px;
        padding-top: 22px;
        border-top: 1px solid #e5e7eb;
    }

    .cancel-btn,
    .save-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 120px;
        height: 40px;
        padding: 0 16px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
    }

    .cancel-btn {
        border: 1px solid #d1d5db;
        background: #fff;
        color: #374151;
    }

    .cancel-btn:hover {
        background: #f9fafb;
    }

    .save-btn {
        border: 1px solid #2563eb;
        background: #2563eb;
        color: #fff;
    }

    .save-btn:hover {
        background: #1d4ed8;
    }

    @media (max-width: 900px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-group.full-width {
            grid-column: auto;
        }

        .cost-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .form-card {
            padding: 18px;
        }

        .cost-grid {
            grid-template-columns: 1fr;
        }

        .action-row {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .cancel-btn,
        .save-btn {
            width: 100%;
        }
    }
</style>

<div class="expense-page">

    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Expense</h1>
            <p class="page-subtitle">
                Update expense details, cost breakdown and payment information
            </p>
        </div>

        <a href="{{ route('expenses.index') }}" class="back-btn">
            ← Back to Expenses
        </a>
    </div>

    @if($errors->any())
        <div class="error-box">
            <strong>Please fix the following errors:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-card">

        <form
            action="{{ route('expenses.update', $expense->id) }}"
            method="POST"
            enctype="multipart/form-data"
            id="expenseEditForm"
        >
            @csrf
            @method('PUT')

            <div class="form-section">
                <h2 class="section-title">Expense Information</h2>
                <p class="section-subtitle">
                    Update the basic expense record and operational references.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label class="form-label">Expense No.</label>
                        <input
                            type="text"
                            class="form-control"
                            value="{{ $expense->expense_no }}"
                            readonly
                        >
                        <div class="help-text">
                            Expense number is system generated and cannot be changed.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Expense Date <span class="required">*</span>
                        </label>
                        <input
                            type="date"
                            name="expense_date"
                            class="form-control"
                            value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d')) }}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Category <span class="required">*</span>
                        </label>

                        <select
                            name="category"
                            id="category"
                            class="form-control"
                            required
                        >
                            <option value="">Select Category</option>

                            @foreach(array_keys($expenseTypes) as $categoryOption)
                                <option
                                    value="{{ $categoryOption }}"
                                    {{ old('category', $expense->category) === $categoryOption ? 'selected' : '' }}
                                >
                                    {{ $categoryOption }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Expense Type <span class="required">*</span>
                        </label>

                        <div class="expense-type-box">
                            <div class="expense-type-select" id="expenseTypeSelect">
                                <div class="selected-types" id="selectedTypes"></div>
                            </div>

                            <div
                                class="expense-type-options"
                                id="expenseTypeOptions"
                            ></div>
                        </div>

                        <div class="help-text">
                            Select one or multiple expense types.
                        </div>
                    </div>

                    <div
                        class="form-group"
                        id="insuranceForGroup"
                        style="display: none;"
                    >
                        <label class="form-label" for="insurance_for">
                            Insurance For <span class="required">*</span>
                        </label>

                        <select
                            name="insurance_for"
                            id="insurance_for"
                            class="form-control"
                        >
                            <option value="">Select Insurance For</option>
                            <option
                                value="Vehicle"
                                {{ $insuranceForValue === 'Vehicle' ? 'selected' : '' }}
                            >Vehicle</option>
                            <option
                                value="Driver/Staff"
                                {{ $insuranceForValue === 'Driver/Staff' ? 'selected' : '' }}
                            >Driver/Staff</option>
                        </select>
                    </div>

                    <div class="form-group" id="vehicleGroup">
                        <label class="form-label" for="vehicle_id">
                            Vehicle
                            <span
                                class="required"
                                id="vehicleRequiredStar"
                                style="display: none;"
                            >*</span>
                        </label>

                        <select name="vehicle_id" id="vehicle_id" class="form-control">
                            <option value="">Select Vehicle</option>

                            @foreach($vehicles as $vehicle)
                                <option
                                    value="{{ $vehicle->id }}"
                                    {{ (string) old('vehicle_id', $expense->vehicle_id) === (string) $vehicle->id ? 'selected' : '' }}
                                >
                                    {{ $vehicle->plate_number }}
                                </option>
                            @endforeach
                        </select>

                        <div class="help-text">
                            Vehicle is required for Fuel, Maintenance, Registration and vehicle insurance.
                        </div>
                    </div>

                    <div class="form-group" id="driverGroup">
                        <label class="form-label" for="driver_id">
                            Driver
                            <span
                                class="required"
                                id="driverRequiredStar"
                                style="display: none;"
                            >*</span>
                        </label>

                        <select name="driver_id" id="driver_id" class="form-control">
                            <option value="">Select Driver</option>

                            @foreach($drivers as $driver)
                                <option
                                    value="{{ $driver->id }}"
                                    {{ (string) old('driver_id', $expense->driver_id) === (string) $driver->id ? 'selected' : '' }}
                                >
                                    {{ $driver->driver_name }}
                                </option>
                            @endforeach
                        </select>

                        <div class="help-text">
                            Driver is required for Visa and driver/staff insurance.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="client_id">Client</label>

                        <select name="client_id" id="client_id" class="form-control">
                            <option value="">Select Client</option>

                            @foreach($clients as $client)
                                <option
                                    value="{{ $client->id }}"
                                    {{ (string) old('client_id', $expense->client_id) === (string) $client->id ? 'selected' : '' }}
                                >
                                    {{ $client->client_name }}
                                </option>
                            @endforeach
                        </select>

                        <div class="help-text">
                            Optional client reference for recovery/invoicing.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="assignment_id">Assignment</label>

                        <select name="assignment_id" id="assignment_id" class="form-control">
                            <option value="">Select Assignment</option>

                            @foreach($assignments as $assignment)
                                <option
                                    value="{{ $assignment->id }}"
                                    {{ (string) old('assignment_id', $expense->assignment_id) === (string) $assignment->id ? 'selected' : '' }}
                                >
                                    Assignment #{{ $assignment->id }}
                                </option>
                            @endforeach
                        </select>

                        <div class="help-text">
                            Optional operational reference; recommended where applicable.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="trip_id">Trip</label>

                        <select name="trip_id" id="trip_id" class="form-control">
                            <option value="">Select Trip</option>

                            @foreach($trips as $trip)
                                <option
                                    value="{{ $trip->id }}"
                                    {{ (string) old('trip_id', $expense->trip_id) === (string) $trip->id ? 'selected' : '' }}
                                >
                                    Trip #{{ $trip->id }}
                                </option>
                            @endforeach
                        </select>

                        <div class="help-text">
                            Optional trip reference for operational reporting.
                        </div>
                    </div>

                </div>
            </div>
            {{-- COST BREAKDOWN --}}
            <div class="form-section">
                <h2 class="section-title">Cost Breakdown</h2>
                <p class="section-subtitle">
                    Update individual costs. Total Amount is calculated automatically.
                </p>

                <div class="cost-grid">

                    <div class="cost-box">
                        <label class="cost-label" for="parts_cost">
                            Parts / Base Cost
                        </label>
                        <input
                            type="number"
                            name="parts_cost"
                            id="parts_cost"
                            class="cost-input"
                            step="0.01"
                            min="0"
                            max="99999999.99"
                            value="{{ old('parts_cost', $expense->parts_cost ?? '0.00') }}"
                        >
                    </div>

                    <div class="cost-box">
                        <label class="cost-label" for="labour_cost">
                            Labour Cost
                        </label>
                        <input
                            type="number"
                            name="labour_cost"
                            id="labour_cost"
                            class="cost-input"
                            step="0.01"
                            min="0"
                            max="99999999.99"
                            value="{{ old('labour_cost', $expense->labour_cost ?? '0.00') }}"
                        >
                    </div>

                    <div class="cost-box">
                        <label class="cost-label" for="other_cost">
                            Other Cost
                        </label>
                        <input
                            type="number"
                            name="other_cost"
                            id="other_cost"
                            class="cost-input"
                            step="0.01"
                            min="0"
                            max="99999999.99"
                            value="{{ old('other_cost', $expense->other_cost ?? '0.00') }}"
                        >
                    </div>

                    <div class="cost-box total-box">
                        <label class="cost-label" for="amount">
                            Total Amount
                        </label>
                        <input
                            type="number"
                            name="amount"
                            id="amount"
                            class="cost-input"
                            step="0.01"
                            min="0.01"
                            value="{{ old('amount', $expense->amount ?? '0.00') }}"
                            readonly
                            required
                        >
                    </div>

                </div>
            </div>

            {{-- PAYMENT & RECOVERY --}}
            <div class="form-section">
                <h2 class="section-title">Payment & Recovery</h2>
                <p class="section-subtitle">
                    Update payment status and client recovery information.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label class="form-label" for="payment_status">
                            Payment Status <span class="required">*</span>
                        </label>

                        <select
                            name="payment_status"
                            id="payment_status"
                            class="form-control"
                            required
                        >
                            <option
                                value="Pending"
                                {{ old('payment_status', $expense->payment_status) === 'Pending' ? 'selected' : '' }}
                            >
                                Pending
                            </option>

                            <option
                                value="Paid"
                                {{ old('payment_status', $expense->payment_status) === 'Paid' ? 'selected' : '' }}
                            >
                                Paid
                            </option>

                            <option
                                value="Cancelled"
                                {{ old('payment_status', $expense->payment_status) === 'Cancelled' ? 'selected' : '' }}
                            >
                                Cancelled
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="payment_method_reference">
                            Payment Method / Reference
                        </label>

                        <input
                            type="text"
                            name="payment_method_reference"
                            id="payment_method_reference"
                            class="form-control"
                            value="{{ old('payment_method_reference', $expense->payment_method_reference) }}"
                            placeholder="e.g. Bank Transfer / Ref #"
                        >

                        <div class="help-text">
                            Required when Payment Status is Paid.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="reimbursable">
                            Reimbursable <span class="required">*</span>
                        </label>

                        <select
                            name="reimbursable"
                            id="reimbursable"
                            class="form-control"
                            required
                        >
                            <option
                                value="0"
                                {{ (string) old('reimbursable', $expense->reimbursable ? '1' : '0') === '0' ? 'selected' : '' }}
                            >
                                No
                            </option>

                            <option
                                value="1"
                                {{ (string) old('reimbursable', $expense->reimbursable ? '1' : '0') === '1' ? 'selected' : '' }}
                            >
                                Yes
                            </option>
                        </select>

                        <div class="help-text">
                            Yes means the expense may be recovered from the client.
                        </div>
                    </div>

                    {{-- EMPLOYEE SALARY RECOVERY --}}
                    <div
                        class="form-group"
                        id="salaryRecoveryGroup"
                        style="display: none;"
                    >
                        <label class="form-label">
                            Employee Salary Recovery
                        </label>

                        <input
                            type="hidden"
                            name="salary_recovery_approved"
                            value="0"
                        >

                        <label class="salary-recovery-option">
                            <input
                                type="checkbox"
                                name="salary_recovery_approved"
                                id="salary_recovery_approved"
                                value="1"
                                {{ (string) $salaryRecoveryValue === '1' ? 'checked' : '' }}
                            >

                            <span>
                                Recover this Visa expense from employee salary
                            </span>
                        </label>

                        <div class="help-text">
                            Select only when employee salary recovery has been explicitly approved.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="receipt">
                            Receipt
                        </label>

                        <input
                            type="file"
                            name="receipt"
                            id="receipt"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.pdf"
                        >

                        <div class="help-text">
                            Optional JPG, JPEG, PNG or PDF. Leave blank to retain the existing receipt.
                        </div>
                    </div>

                </div>
            </div>

            {{-- REMARKS --}}
            <div class="form-section">
                <h2 class="section-title">Remarks</h2>
                <p class="section-subtitle">
                    Additional information for audit and record keeping.
                </p>

                <div class="form-group full-width">
                    <label class="form-label" for="remarks">
                        Remarks
                    </label>

                    <textarea
                        name="remarks"
                        id="remarks"
                        class="form-control"
                        rows="5"
                        placeholder="Enter any additional remarks..."
                    >{{ old('remarks', $expense->remarks) }}</textarea>
                </div>
            </div>

            {{-- ACTIONS --}}
            <div class="action-row">
                <a
                    href="{{ route('expenses.index') }}"
                    class="cancel-btn"
                >
                    Cancel
                </a>

                <button type="submit" class="save-btn">
                    Update Expense
                </button>
            </div>

        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const expenseTypes = @json($expenseTypes);
    const initialExpenseTypes = @json(array_values($selectedExpenseTypes));

    const categorySelect = document.getElementById('category');

    const expenseTypeSelect = document.getElementById('expenseTypeSelect');
    const expenseTypeOptions = document.getElementById('expenseTypeOptions');
    const selectedTypes = document.getElementById('selectedTypes');

    const insuranceForGroup = document.getElementById('insuranceForGroup');
    const insuranceForSelect = document.getElementById('insurance_for');

    const vehicleGroup = document.getElementById('vehicleGroup');
    const driverGroup = document.getElementById('driverGroup');

    const vehicleSelect = document.getElementById('vehicle_id');
    const driverSelect = document.getElementById('driver_id');

    const vehicleRequiredStar = document.getElementById('vehicleRequiredStar');
    const driverRequiredStar = document.getElementById('driverRequiredStar');

    const salaryRecoveryGroup = document.getElementById('salaryRecoveryGroup');
    const salaryRecoveryCheckbox = document.getElementById('salary_recovery_approved');

    const partsCost = document.getElementById('parts_cost');
    const labourCost = document.getElementById('labour_cost');
    const otherCost = document.getElementById('other_cost');
    const amount = document.getElementById('amount');

    const paymentStatus = document.getElementById('payment_status');
    const paymentReference = document.getElementById('payment_method_reference');
    const paymentReferenceRequired = document.getElementById('paymentReferenceRequired');

    const expenseEditForm = document.getElementById('expenseEditForm');

    const costLimit = 99999999.99;
    const costErrorMessage = 'Please enter a cost figure of up to 8 digits.';

    const costFields = [partsCost, labourCost, otherCost].filter(Boolean);

    /*
     * Render selected Expense Type chips.
     */
    function renderSelectedTypes() {

        selectedTypes.innerHTML = '';

        const checked = expenseTypeOptions.querySelectorAll(
            'input[name="expense_type[]"]:checked'
        );

        if (checked.length === 0) {
            const placeholder = document.createElement('span');

            placeholder.className = 'selected-placeholder';
            placeholder.textContent = 'Select Expense Type';

            selectedTypes.appendChild(placeholder);
            return;
        }

        checked.forEach(function (checkbox) {

            const chip = document.createElement('span');

            chip.className = 'type-chip';
            chip.textContent = checkbox.value;

            selectedTypes.appendChild(chip);
        });
    }

    /*
     * Build Expense Type checkboxes.
     */
    function renderExpenseTypes(typesToSelect = []) {

        const category = categorySelect.value;

        expenseTypeOptions.innerHTML = '';

        if (!category || !expenseTypes[category]) {
            renderSelectedTypes();
            return;
        }

        expenseTypes[category].forEach(function (type) {

            const label = document.createElement('label');
            label.className = 'type-option';

            const checkbox = document.createElement('input');

            checkbox.type = 'checkbox';
            checkbox.name = 'expense_type[]';
            checkbox.value = type;
            checkbox.checked = typesToSelect.includes(type);

            checkbox.addEventListener('change', renderSelectedTypes);

            const text = document.createElement('span');
            text.textContent = type;

            label.appendChild(checkbox);
            label.appendChild(text);

            expenseTypeOptions.appendChild(label);
        });

        renderSelectedTypes();
    }

    /*
     * Category-specific Vehicle, Driver, Insurance
     * and Salary Recovery rules.
     */
    function updateCategoryFields() {

        const category = categorySelect.value;
        const insuranceFor = insuranceForSelect.value;

        vehicleSelect.required = false;
        driverSelect.required = false;
        insuranceForSelect.required = false;

        vehicleRequiredStar.style.display = 'none';
        driverRequiredStar.style.display = 'none';

        vehicleGroup.style.display = '';
        driverGroup.style.display = '';
        insuranceForGroup.style.display = 'none';

        /*
         * Show salary recovery only for Visa expenses.
         * Do not reset the checkbox on initial page load
         * when the saved category is already Visa.
         */
        salaryRecoveryGroup.style.display =
            category === 'Visa' ? '' : 'none';

        if (category !== 'Visa') {
            salaryRecoveryCheckbox.checked = false;
        }

        if (category === 'Fuel') {

            vehicleSelect.required = true;
            vehicleRequiredStar.style.display = '';

        } else if (
            category === 'Maintenance' ||
            category === 'Registration'
        ) {

            vehicleSelect.required = true;
            vehicleRequiredStar.style.display = '';

            driverGroup.style.display = 'none';
            driverSelect.value = '';

        } else if (category === 'Visa') {

            driverSelect.required = true;
            driverRequiredStar.style.display = '';

            vehicleGroup.style.display = 'none';
            vehicleSelect.value = '';

        } else if (category === 'Insurance') {

            insuranceForGroup.style.display = '';
            insuranceForSelect.required = true;

            if (insuranceFor === 'Vehicle') {

                vehicleGroup.style.display = '';
                vehicleSelect.required = true;
                vehicleRequiredStar.style.display = '';

                driverGroup.style.display = 'none';
                driverSelect.value = '';

            } else if (insuranceFor === 'Driver/Staff') {

                driverGroup.style.display = '';
                driverSelect.required = true;
                driverRequiredStar.style.display = '';

                vehicleGroup.style.display = 'none';
                vehicleSelect.value = '';

            } else {

                vehicleGroup.style.display = 'none';
                driverGroup.style.display = 'none';

                vehicleSelect.value = '';
                driverSelect.value = '';
            }

        } else if (category === 'Admin') {

            vehicleGroup.style.display = 'none';
            driverGroup.style.display = 'none';

            vehicleSelect.value = '';
            driverSelect.value = '';
        }
    }

    /*
     * Calculate total cost.
     */
    function calculateTotal() {

        if (!partsCost || !labourCost || !otherCost || !amount) {
            return;
        }

        const parts = parseFloat(partsCost.value) || 0;
        const labour = parseFloat(labourCost.value) || 0;
        const other = parseFloat(otherCost.value) || 0;

        amount.value = (parts + labour + other).toFixed(2);
    }

    /*
     * Paid status requires payment reference.
     */
    function updatePaymentReference() {

        if (!paymentStatus || !paymentReference) {
            return;
        }

        if (paymentStatus.value === 'Paid') {
            paymentReference.required = true;

            if (paymentReferenceRequired) {
                paymentReferenceRequired.style.display = 'inline';
            }

        } else {
            paymentReference.required = false;

            if (paymentReferenceRequired) {
                paymentReferenceRequired.style.display = 'none';
            }
        }
    }

    /*
     * Open/close Expense Type dropdown.
     */
    expenseTypeSelect.addEventListener('click', function (event) {

        event.stopPropagation();
        expenseTypeOptions.classList.toggle('open');
    });

    expenseTypeOptions.addEventListener('click', function (event) {
        event.stopPropagation();
    });

    document.addEventListener('click', function () {
        expenseTypeOptions.classList.remove('open');
    });

    /*
     * When category changes, reset old category selections.
     */
    categorySelect.addEventListener('change', function () {

        insuranceForSelect.value = '';
        vehicleSelect.value = '';
        driverSelect.value = '';

        renderExpenseTypes([]);
        updateCategoryFields();
    });

    /*
     * Update fields when Insurance For changes.
     */
    insuranceForSelect.addEventListener('change', function () {

        vehicleSelect.value = '';
        driverSelect.value = '';

        updateCategoryFields();
    });

    /*
     * Cost input listeners.
     */
    costFields.forEach(function (field) {

        field.addEventListener('input', function () {

            const value = parseFloat(field.value);

            if (field.value !== '' && value > costLimit) {
                field.setCustomValidity(costErrorMessage);
            } else {
                field.setCustomValidity('');
            }

            calculateTotal();
        });
    });

    /*
     * Initial page load: preserve saved values.
     */
    renderExpenseTypes(initialExpenseTypes);
    updateCategoryFields();
    calculateTotal();
    updatePaymentReference();

    if (paymentStatus) {
        paymentStatus.addEventListener('change', updatePaymentReference);
    }

    /*
     * Final form validation.
     */
    expenseEditForm.addEventListener('submit', function (event) {

        for (const field of costFields) {

            const value = parseFloat(field.value);

            if (field.value !== '' && value > costLimit) {

                event.preventDefault();
                field.setCustomValidity(costErrorMessage);
                field.reportValidity();
                field.focus();

                return;
            }

            field.setCustomValidity('');
        }

        const category = categorySelect.value;
        const insuranceFor = insuranceForSelect.value;

        const checkedTypes = expenseTypeOptions.querySelectorAll(
            'input[name="expense_type[]"]:checked'
        );

        if (!category) {
            event.preventDefault();
            alert('Please select an Expense Category.');
            categorySelect.focus();
            return;
        }

        if (checkedTypes.length === 0) {
            event.preventDefault();
            alert('Please select at least one Expense Type.');
            expenseTypeSelect.focus();
            return;
        }

        if (category === 'Insurance' && !insuranceFor) {
            event.preventDefault();
            alert('Please select whether this insurance is for a Vehicle or Driver/Staff.');
            insuranceForSelect.focus();
            return;
        }

        if (
            ['Fuel', 'Maintenance', 'Registration'].includes(category) &&
            !vehicleSelect.value
        ) {
            event.preventDefault();
            alert('Please select a Vehicle for this expense.');
            vehicleSelect.focus();
            return;
        }

        if (category === 'Visa' && !driverSelect.value) {
            event.preventDefault();
            alert('Please select a Driver for this Visa expense.');
            driverSelect.focus();
            return;
        }

        if (
            category === 'Insurance' &&
            insuranceFor === 'Vehicle' &&
            !vehicleSelect.value
        ) {
            event.preventDefault();
            alert('Please select a Vehicle for this insurance expense.');
            vehicleSelect.focus();
            return;
        }

        if (
            category === 'Insurance' &&
            insuranceFor === 'Driver/Staff' &&
            !driverSelect.value
        ) {
            event.preventDefault();
            alert('Please select a Driver for this insurance expense.');
            driverSelect.focus();
            return;
        }

        calculateTotal();

        const total = parseFloat(amount.value) || 0;

        if (total <= 0) {
            event.preventDefault();
            alert('Total Amount must be greater than 0.');
            partsCost.focus();
            return;
        }

        if (
            paymentStatus.value === 'Paid' &&
            !paymentReference.value.trim()
        ) {
            event.preventDefault();
            alert('Payment Method / Reference is required when Payment Status is Paid.');
            paymentReference.focus();
        }
    });

});
</script>

@endsection