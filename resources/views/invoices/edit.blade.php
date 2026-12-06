@extends('layouts.app')

@section('content')

@php
    $selectedAssignmentIds = old(
        'assignment_ids',
        $invoice->assignments->pluck('id')->toArray()
    );

    if (empty($selectedAssignmentIds) && $invoice->assignment_id) {
        $selectedAssignmentIds = [$invoice->assignment_id];
    }

    $selectedTripIds = old(
        'trip_ids',
        $invoice->trips->pluck('id')->toArray()
    );

    $originalClientId = old('client_id', $invoice->client_id);
@endphp

<div class="invoice-edit-page">

    <div class="page-header">
        <div>
            <h1>Edit Invoice</h1>
            <p>Update invoice, billing and payment-related details.</p>
        </div>

        <a href="{{ route('invoices.index') }}" class="back-btn">
            ← Back to Invoices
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

    <form
        action="{{ route('invoices.update', $invoice->id) }}"
        method="POST"
        class="invoice-form"
    >
        @csrf
        @method('PUT')

        {{-- INVOICE INFORMATION --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Invoice Information</h2>
                    <p>Basic invoice and client billing details.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label>Invoice No.</label>
                    <input
                        type="text"
                        value="{{ $invoice->invoice_no }}"
                        class="readonly-input"
                        readonly
                    >
                    <small>Invoice number cannot be changed.</small>
                </div>

                <div class="form-group">
                    <label for="client_id">
                        Client <span>*</span>
                    </label>

                    <select name="client_id" id="client_id" required>
                        <option value="">Select Client</option>

                        @foreach($clients as $client)
                            <option
                                value="{{ $client->id }}"
                                {{ $originalClientId == $client->id ? 'selected' : '' }}
                            >
                                {{ $client->client_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- ASSIGNMENTS --}}
                <div class="form-group">
                    <label>Assignments</label>

                    <div class="multi-select" id="assignment-dropdown">
                        <button type="button" class="multi-select-trigger">
                            <span class="multi-select-label">Select Assignments</span>
                            <span class="multi-select-arrow">▼</span>
                        </button>

                        <div class="multi-select-panel">
                            <div class="multi-select-options" id="assignment-options">
                                <p class="multi-select-empty">Loading assignments...</p>
                            </div>
                        </div>
                    </div>

                    <small>
                        Select one or more assignments belonging to the selected client.
                    </small>
                </div>

                {{-- TRIPS --}}
                <div class="form-group">
                    <label>Trips</label>

                    <div class="multi-select" id="trip-dropdown">
                        <button type="button" class="multi-select-trigger">
                            <span class="multi-select-label">Select Trips</span>
                            <span class="multi-select-arrow">▼</span>
                        </button>

                        <div class="multi-select-panel">
                            <div class="multi-select-options" id="trip-options">
                                <p class="multi-select-empty">Loading trips...</p>
                            </div>
                        </div>
                    </div>

                    <small>
                        Select one or more trips belonging to the selected client.
                    </small>
                </div>

                <div class="form-group">
                    <label for="source">Source</label>

                    <select name="source" id="source">
                        <option value="">Select Source</option>
                        <option value="Assignment"
                            {{ old('source', $invoice->source) === 'Assignment' ? 'selected' : '' }}>
                            Assignment
                        </option>
                        <option value="Trips"
                            {{ old('source', $invoice->source) === 'Trips' ? 'selected' : '' }}>
                            Trips
                        </option>
                        <option value="Manual"
                            {{ old('source', $invoice->source) === 'Manual' ? 'selected' : '' }}>
                            Manual
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="invoice_date">
                        Invoice Date <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="invoice_date"
                        id="invoice_date"
                        value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="due_date">
                        Due Date <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="due_date"
                        id="due_date"
                        value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}"
                        required
                    >

                    <small>Due date must be on or after invoice date.</small>
                </div>

            </div>
        </div>

        {{-- BILLING PERIOD --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Billing Period</h2>
                    <p>Define the period covered by this invoice.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label for="billing_start">
                        Billing Start <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="billing_start"
                        id="billing_start"
                        value="{{ old('billing_start', $invoice->billing_start?->format('Y-m-d')) }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="billing_end">
                        Billing End <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="billing_end"
                        id="billing_end"
                        value="{{ old('billing_end', $invoice->billing_end?->format('Y-m-d')) }}"
                        required
                    >
                </div>

            </div>
        </div>

        {{-- BILLING AMOUNTS --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Billing Amounts</h2>
                    <p>Update subtotal, VAT and reimbursable fuel recovery.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label for="subtotal">
                        Subtotal (AED) <span>*</span>
                    </label>

                    <input
                        type="number"
                        name="subtotal"
                        id="subtotal"
                        value="{{ old('subtotal', number_format((float) $invoice->subtotal, 2, '.', '')) }}"
                        min="0"
                        max="9999999999.99"
                        step="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="vat_percent">
                        VAT % <span>*</span>
                    </label>

                    <input
                        type="number"
                        name="vat_percent"
                        id="vat_percent"
                        value="{{ old('vat_percent', number_format((float) $invoice->vat_percent, 2, '.', '')) }}"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                    >

                    <small>VAT amount is calculated from subtotal.</small>
                </div>

            </div>

            {{-- FUEL RECOVERY --}}
            <div class="fuel-recovery-section">
                <div class="section-heading">
                    <div>
                        <h3>Fuel Recovery</h3>
                        <p>
                            Linked reimbursable fuel entries are selected automatically.
                            You can also manually select other eligible fuel entries.
                        </p>
                    </div>
                </div>

                <div class="fuel-recovery-table-wrap">
                    <table class="fuel-recovery-table">
                        <thead>
                            <tr>
                                <th>Fuel Entry</th>
                                <th>Vehicle</th>
                                <th>Client</th>
                                <th>Available</th>
                                <th>Recover</th>
                            </tr>
                        </thead>

                        <tbody id="fuel-recovery-body">
                            @forelse($fuels as $fuel)
                                @php
                                    $currentRecovery = $invoice->fuelRecoveries
                                        ->where('fuel_id', $fuel->id)
                                        ->sum('recovery_amount');

                                    $otherRecovered = $fuel->recoveries
                                        ->where('invoice_id', '!=', $invoice->id)
                                        ->sum('recovery_amount');

                                    $remainingAmount = max(
                                        (float) $fuel->reimbursement_amount
                                        - (float) $otherRecovered,
                                        0
                                    );

                                    $isSelected = (float) $currentRecovery > 0;
                                @endphp

                                @if($remainingAmount > 0)
                                    <tr
                                        class="fuel-row"
                                        data-fuel-id="{{ $fuel->id }}"
                                        data-assignment-id="{{ $fuel->assignment_id ?? '' }}"
                                        data-trip-id="{{ $fuel->trip_id ?? '' }}"
                                        data-remaining="{{ number_format($remainingAmount, 2, '.', '') }}"
                                    >
                                        <td>
                                            <strong>{{ $fuel->fuel_entry_no }}</strong>
                                        </td>

                                        <td>
                                            {{ $fuel->vehicle->plate_number ?? '—' }}
                                        </td>

                                        <td>
                                            {{ $fuel->client->client_name ?? '—' }}
                                        </td>

                                        <td>
                                            AED {{ number_format($remainingAmount, 2) }}
                                        </td>

                                        <td>
                                            <div class="recovery-input-wrap">
                                                <input
                                                    type="checkbox"
                                                    class="fuel-checkbox"
                                                    data-fuel-id="{{ $fuel->id }}"
                                                    {{ $isSelected ? 'checked' : '' }}
                                                >

                                                <input
                                                    type="number"
                                                    class="fuel-amount-input"
                                                    data-fuel-id="{{ $fuel->id }}"
                                                    value="{{ number_format((float) $currentRecovery, 2, '.', '') }}"
                                                    min="0"
                                                    max="{{ number_format($remainingAmount, 2, '.', '') }}"
                                                    step="0.01"
                                                    {{ $isSelected ? '' : 'disabled' }}
                                                >
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="5" class="empty-fuel-message">
                                        No outstanding reimbursable fuel entries available.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="fuel-recovery-summary">
                    <span>Selected Fuel Recovery</span>
                    <strong id="fuel-recovery-total">AED 0.00</strong>
                </div>
            </div>

            <div id="fuel-recovery-hidden-inputs"></div>

            {{-- OTHER REIMBURSEMENT --}}
            <div class="form-grid">
                <div class="form-group">
                    <label for="other_reimbursement">
                        Other Reimbursement (AED) <span>*</span>
                    </label>

                    <input
                        type="number"
                        name="other_reimbursement"
                        id="other_reimbursement"
                        value="{{ old('other_reimbursement', number_format((float) $invoice->other_reimbursement, 2, '.', '')) }}"
                        min="0"
                        max="9999999999.99"
                        step="0.01"
                        required
                    >
                </div>
            </div>

            {{-- CALCULATION PREVIEW --}}
            <div class="calculation-box">
                <div class="calculation-row">
                    <span>Subtotal</span>
                    <strong id="preview-subtotal">AED 0.00</strong>
                </div>

                <div class="calculation-row">
                    <span>VAT Amount</span>
                    <strong id="preview-vat">AED 0.00</strong>
                </div>

                <div class="calculation-row">
                    <span>Fuel Recovery</span>
                    <strong id="preview-fuel">AED 0.00</strong>
                </div>

                <div class="calculation-row">
                    <span>Other Reimbursement</span>
                    <strong id="preview-other">AED 0.00</strong>
                </div>

                <div class="calculation-total">
                    <span>Total Amount</span>
                    <strong id="preview-total">AED 0.00</strong>
                </div>
            </div>
        </div>

        {{-- PAYMENT SUMMARY --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Payment Summary</h2>
                    <p>Current payment and outstanding balance.</p>
                </div>
            </div>

            <div class="summary-grid">
                <div class="summary-item">
                    <span>Current Paid Amount</span>
                    <strong>
                        AED {{ number_format((float) $invoice->paid_amount, 2) }}
                    </strong>
                </div>

                <div class="summary-item">
                    <span>Current Balance</span>
                    <strong>
                        AED {{ number_format((float) $invoice->balance, 2) }}
                    </strong>
                </div>
            </div>
        </div>

        {{-- STATUS & NOTES --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Status & Notes</h2>
                    <p>Update invoice status and relevant notes.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="status">
                        Status <span>*</span>
                    </label>

                    <select name="status" id="status" required>
                        <option value="Draft" {{ old('status', $invoice->status) === 'Draft' ? 'selected' : '' }}>Draft</option>
                        <option value="Issued" {{ old('status', $invoice->status) === 'Issued' ? 'selected' : '' }}>Issued</option>
                        <option value="Partial" {{ old('status', $invoice->status) === 'Partial' ? 'selected' : '' }}>Partial</option>
                        <option value="Paid" {{ old('status', $invoice->status) === 'Paid' ? 'selected' : '' }}>Paid</option>
                        <option value="Overdue" {{ old('status', $invoice->status) === 'Overdue' ? 'selected' : '' }}>Overdue</option>
                        <option value="Cancelled" {{ old('status', $invoice->status) === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Notes</label>

                    <textarea
                        name="notes"
                        id="notes"
                        rows="4"
                        placeholder="Enter any invoice notes..."
                    >{{ old('notes', $invoice->notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- ACTIONS --}}
        <div class="form-actions">
            <a href="{{ route('invoices.index') }}" class="cancel-btn">Cancel</a>
            <button type="submit" class="save-btn">Update Invoice</button>
        </div>

    </form>
</div>
<style>
.invoice-edit-page {
    width: 100%;
    max-width: 1050px;
    margin: 0 auto;
    padding: 10px 0 40px;
    min-width: 0;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 22px;
}

.page-header h1 {
    margin: 0 0 6px;
    color: #101d42;
    font-size: 28px;
    font-weight: 800;
}

.page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 0 16px;
    border-radius: 9px;
    background: #f1f5f9;
    color: #334155;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}

.back-btn:hover {
    background: #e2e8f0;
}

.error-box {
    margin-bottom: 18px;
    padding: 13px 16px;
    border: 1px solid #fecaca;
    border-radius: 10px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 12px;
}

.error-box strong {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
}

.error-box ul {
    margin: 0;
    padding-left: 18px;
}

.error-box li {
    margin-bottom: 3px;
}

.form-card {
    margin-bottom: 18px;
    background: #ffffff;
    border: 1px solid #e7ebf2;
    border-radius: 14px;
    box-shadow: 0 5px 18px rgba(16, 29, 66, .05);
    overflow: hidden;
}

.card-heading {
    padding: 18px 20px;
    border-bottom: 1px solid #edf0f5;
}

.card-heading h2 {
    margin: 0 0 4px;
    color: #101d42;
    font-size: 16px;
    font-weight: 800;
}

.card-heading p {
    margin: 0;
    color: #7a8497;
    font-size: 12px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
    padding: 20px;
}

.form-group {
    min-width: 0;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    color: #334155;
    font-size: 12px;
    font-weight: 800;
}

.form-group label span {
    color: #dc2626;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #d8dee8;
    border-radius: 8px;
    background: #ffffff;
    color: #25324d;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .15s ease, box-shadow .15s ease;
}

.form-group input,
.form-group select {
    height: 40px;
    padding: 0 11px;
}

.form-group textarea {
    min-height: 100px;
    padding: 11px;
    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #94a3b8;
    font-size: 10px;
    line-height: 1.4;
}

.readonly-input {
    background: #f8fafc !important;
    color: #64748b !important;
    cursor: not-allowed;
}

/* ASSIGNMENT AND TRIP MULTI-SELECT */
.multi-select {
    position: relative;
    width: 100%;
}

.multi-select-trigger {
    width: 100%;
    height: 40px;
    padding: 0 11px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border: 1px solid #d8dee8;
    border-radius: 8px;
    background: #ffffff;
    color: #25324d;
    font-family: inherit;
    font-size: 13px;
    text-align: left;
    cursor: pointer;
}

.multi-select-trigger:hover,
.multi-select.open .multi-select-trigger {
    border-color: #2563eb;
}

.multi-select-trigger:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
}

.multi-select-trigger:disabled {
    background: #f8fafc;
    cursor: not-allowed;
    opacity: .7;
}

.multi-select-arrow {
    color: #64748b;
    font-size: 10px;
}

.multi-select-panel {
    display: none;
    position: absolute;
    top: calc(100% + 5px);
    left: 0;
    right: 0;
    z-index: 100;
    max-height: 230px;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #d8dee8;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(15, 23, 42, .12);
}

.multi-select.open .multi-select-panel {
    display: block;
}

.multi-select-options {
    padding: 5px;
}

.multi-select-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    margin: 0;
    border-radius: 5px;
    color: #334155;
    font-size: 12px;
    font-weight: 400;
    cursor: pointer;
}

.multi-select-option:hover {
    background: #f1f5f9;
}

.multi-select-option input {
    flex: 0 0 16px;
    width: 16px;
    height: 16px;
    margin: 0;
    accent-color: #2563eb;
    cursor: pointer;
}

.multi-select-empty {
    margin: 0;
    padding: 12px;
    color: #94a3b8;
    font-size: 12px;
    text-align: center;
}

/* FUEL RECOVERY */
.fuel-recovery-section {
    margin: 0 20px 20px;
    padding-top: 20px;
    border-top: 1px solid #edf0f5;
}

.section-heading {
    margin-bottom: 14px;
}

.section-heading h3 {
    margin: 0 0 4px;
    color: #101d42;
    font-size: 15px;
    font-weight: 800;
}

.section-heading p {
    margin: 0;
    color: #7a8497;
    font-size: 12px;
}

.fuel-recovery-table-wrap {
    overflow-x: auto;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
}

.fuel-recovery-table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
}

.fuel-recovery-table th {
    padding: 11px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
    color: #475569;
    text-align: left;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.fuel-recovery-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #f1f5f9;
    color: #475569;
    font-size: 12px;
    vertical-align: middle;
}

.fuel-recovery-table tbody tr:last-child td {
    border-bottom: none;
}

.fuel-recovery-table strong {
    color: #1e293b;
}

.recovery-input-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
}

.fuel-checkbox {
    width: 16px !important;
    height: 16px !important;
    cursor: pointer;
}

.fuel-amount-input {
    width: 115px !important;
    height: 34px !important;
    padding: 0 8px !important;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 12px !important;
}

.fuel-amount-input:disabled {
    background: #f8fafc !important;
    color: #94a3b8 !important;
    cursor: not-allowed;
}

.empty-fuel-message {
    padding: 22px !important;
    text-align: center;
    color: #94a3b8 !important;
}

.fuel-recovery-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 12px;
    padding: 11px 14px;
    border-radius: 8px;
    background: #f0f6ff;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
}

.fuel-recovery-summary strong {
    color: #193b8f;
    font-size: 14px;
}

/* CALCULATION */
.calculation-box {
    margin: 0 20px 20px;
    padding: 14px 16px;
    border: 1px solid #e5eaf1;
    border-radius: 10px;
    background: #f8fafc;
}

.calculation-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 7px 0;
    color: #64748b;
    font-size: 12px;
}

.calculation-row strong {
    color: #334155;
    font-size: 12px;
    white-space: nowrap;
}

.calculation-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 7px;
    padding-top: 12px;
    border-top: 1px solid #dce3ec;
    color: #101d42;
    font-size: 13px;
    font-weight: 800;
}

.calculation-total strong {
    color: #101d42;
    font-size: 16px;
    font-weight: 800;
    white-space: nowrap;
}

/* PAYMENT SUMMARY */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    padding: 20px;
}

.summary-item {
    padding: 15px;
    border: 1px solid #e5eaf1;
    border-radius: 10px;
    background: #f8fafc;
}

.summary-item span {
    display: block;
    margin-bottom: 6px;
    color: #7a8497;
    font-size: 11px;
    font-weight: 700;
}

.summary-item strong {
    display: block;
    color: #101d42;
    font-size: 17px;
    font-weight: 800;
}

/* ACTIONS */
.form-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 9px;
    margin-top: 5px;
}

.cancel-btn,
.save-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 0 17px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
}

.cancel-btn {
    border: 1px solid #d8dee8;
    background: #ffffff;
    color: #475569;
}

.cancel-btn:hover {
    background: #f8fafc;
}

.save-btn {
    border: none;
    background: #101d42;
    color: #ffffff;
}

.save-btn:hover {
    background: #193b8f;
}

@media (max-width: 700px) {
    .invoice-edit-page {
        padding-left: 0;
        padding-right: 0;
    }

    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .back-btn {
        width: 100%;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 15px;
        padding: 16px;
    }

    .form-group.full-width {
        grid-column: auto;
    }

    .fuel-recovery-section {
        margin-left: 16px;
        margin-right: 16px;
    }

    .calculation-box {
        margin: 0 16px 16px;
    }

    .summary-grid {
        grid-template-columns: 1fr;
        padding: 16px;
    }

    .form-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .cancel-btn,
    .save-btn {
        width: 100%;
    }
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const clientSelect = document.getElementById('client_id');

    const assignmentDropdown = document.getElementById('assignment-dropdown');
    const tripDropdown = document.getElementById('trip-dropdown');

    const assignmentOptions = document.getElementById('assignment-options');
    const tripOptions = document.getElementById('trip-options');

    const fuelBody = document.getElementById('fuel-recovery-body');

    const originalClientId = String(@json($invoice->client_id));

    const oldAssignmentIds = @json($selectedAssignmentIds);
    const oldTripIds = @json($selectedTripIds);

    const subtotalInput = document.getElementById('subtotal');
    const vatPercentInput = document.getElementById('vat_percent');
    const otherReimbursementInput = document.getElementById('other_reimbursement');

    const fuelTotalDisplay = document.getElementById('fuel-recovery-total');
    const hiddenInputs = document.getElementById('fuel-recovery-hidden-inputs');

    let requestNumber = 0;

    // MULTI SELECT DROPDOWNS

    function setupDropdown(dropdown, optionsContainer, fieldName, placeholder) {

        const trigger = dropdown.querySelector('.multi-select-trigger');
        const label = dropdown.querySelector('.multi-select-label');

        trigger.addEventListener('click', function () {

            const isOpen = dropdown.classList.contains('open');

            document.querySelectorAll('.multi-select').forEach(function (item) {
                item.classList.remove('open');
            });

            if (!isOpen) {
                dropdown.classList.add('open');
            }
        });

        function updateLabel() {

            const checked = optionsContainer.querySelectorAll(
                'input[type="checkbox"]:checked'
            );

            if (checked.length === 0) {
                label.textContent = placeholder;
            } else if (checked.length === 1) {
                label.textContent = checked[0].dataset.label;
            } else {
                label.textContent = checked.length + ' records selected';
            }
        }

        function populate(records, selectedIds = []) {

            optionsContainer.innerHTML = '';

            if (!records || records.length === 0) {
                optionsContainer.innerHTML =
                    '<p class="multi-select-empty">No records available for this client.</p>';

                updateLabel();
                return;
            }

            records.forEach(function (record) {

                const recordLabel =
                    record.assignment_no ||
                    record.trip_no ||
                    ('Record #' + record.id);

                const optionLabel = document.createElement('label');
                optionLabel.className = 'multi-select-option';

                const checkbox = document.createElement('input');

                checkbox.type = 'checkbox';
                checkbox.name = fieldName;
                checkbox.value = record.id;
                checkbox.dataset.label = recordLabel;

                checkbox.checked = selectedIds.some(function (id) {
                    return String(id) === String(record.id);
                });

                checkbox.addEventListener('change', function () {
                    updateLabel();
                    updateAutomaticFuelSelection();
                });

                const text = document.createElement('span');
                text.textContent = recordLabel;

                optionLabel.appendChild(checkbox);
                optionLabel.appendChild(text);

                optionsContainer.appendChild(optionLabel);
            });

            updateLabel();
        }

        return {
            populate: populate,
            updateLabel: updateLabel
        };
    }

    const assignmentControl = setupDropdown(
        assignmentDropdown,
        assignmentOptions,
        'assignment_ids[]',
        'Select Assignments'
    );

    const tripControl = setupDropdown(
        tripDropdown,
        tripOptions,
        'trip_ids[]',
        'Select Trips'
    );

    document.addEventListener('click', function (event) {

        if (!event.target.closest('.multi-select')) {
            document.querySelectorAll('.multi-select').forEach(function (item) {
                item.classList.remove('open');
            });
        }
    });

    // MONEY FORMAT

    function money(value) {

        return 'AED ' + Number(value || 0).toLocaleString(
            'en-AE',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    }

    // SELECTED ASSIGNMENT AND TRIP IDS

    function getSelectedIds(container) {

        return Array.from(
            container.querySelectorAll('input[type="checkbox"]:checked')
        ).map(function (checkbox) {
            return String(checkbox.value);
        });
    }

    // FUEL ROW HELPERS

    function getFuelCheckbox(row) {
        return row.querySelector('.fuel-checkbox');
    }

    function getFuelAmountInput(row) {
        return row.querySelector('.fuel-amount-input');
    }

    function isFuelLinkedToSelection(row, assignmentIds, tripIds) {

        const assignmentId = String(row.dataset.assignmentId || '');
        const tripId = String(row.dataset.tripId || '');

        const assignmentMatched =
            assignmentId !== '' && assignmentIds.has(assignmentId);

        const tripMatched =
            tripId !== '' && tripIds.has(tripId);

        return assignmentMatched || tripMatched;
    }

    // AUTOMATIC FUEL SELECTION

    function updateAutomaticFuelSelection() {

        const selectedAssignments = new Set(
            getSelectedIds(assignmentOptions)
        );

        const selectedTrips = new Set(
            getSelectedIds(tripOptions)
        );

        document.querySelectorAll('.fuel-row').forEach(function (row) {

            const checkbox = getFuelCheckbox(row);
            const amountInput = getFuelAmountInput(row);

            if (!checkbox || !amountInput) {
                return;
            }

            const fuelId = String(row.dataset.fuelId);

            const linked = isFuelLinkedToSelection(
                row,
                selectedAssignments,
                selectedTrips
            );

            const isExistingSelection =
                checkbox.dataset.existingSelected === 'true';

            const isManualSelection =
                checkbox.dataset.manualSelected === 'true';

            const isAutoSelected =
                checkbox.dataset.autoSelected === 'true';

            if (linked) {

                if (!checkbox.checked) {

                    checkbox.checked = true;
                    checkbox.dataset.autoSelected = 'true';

                    amountInput.disabled = false;

                    const remaining = parseFloat(row.dataset.remaining) || 0;

                    if ((parseFloat(amountInput.value) || 0) <= 0) {
                        amountInput.value = remaining.toFixed(2);
                    }
                }

                amountInput.disabled = false;

            } else if (isAutoSelected && !isExistingSelection && !isManualSelection) {

                checkbox.checked = false;
                checkbox.dataset.autoSelected = 'false';

                amountInput.value = '0.00';
                amountInput.disabled = true;
            }

            /*
             * Existing invoice selections and manually selected entries
             * are preserved when their assignment/trip is deselected.
             */

            if (checkbox.checked && !amountInput.disabled) {

                const remaining = parseFloat(row.dataset.remaining) || 0;
                const amount = parseFloat(amountInput.value) || 0;

                if (amount > remaining) {
                    amountInput.value = remaining.toFixed(2);
                }
            }
        });

        calculateInvoice();
    }

    // CALCULATE FUEL TOTAL

    function getFuelTotal() {

        let total = 0;

        document.querySelectorAll('.fuel-row').forEach(function (row) {

            const checkbox = getFuelCheckbox(row);
            const input = getFuelAmountInput(row);

            if (!checkbox || !input || !checkbox.checked) {
                return;
            }

            input.disabled = false;

            let value = parseFloat(input.value) || 0;
            const max = parseFloat(input.max) || 0;

            if (value > max) {
                value = max;
                input.value = max.toFixed(2);
            }

            if (value < 0) {
                value = 0;
                input.value = '0.00';
            }

            total += value;
        });

        return total;
    }

    // HIDDEN FUEL RECOVERY INPUTS

    function rebuildFuelInputs() {

        hiddenInputs.innerHTML = '';

        let index = 0;

        document.querySelectorAll('.fuel-row').forEach(function (row) {

            const checkbox = getFuelCheckbox(row);
            const input = getFuelAmountInput(row);

            if (!checkbox || !input || !checkbox.checked) {
                return;
            }

            const amount = parseFloat(input.value) || 0;

            if (amount <= 0) {
                return;
            }

            const fuelId = checkbox.dataset.fuelId;

            const fuelIdInput = document.createElement('input');

            fuelIdInput.type = 'hidden';
            fuelIdInput.name = 'fuel_recoveries[' + index + '][fuel_id]';
            fuelIdInput.value = fuelId;

            const amountInput = document.createElement('input');

            amountInput.type = 'hidden';
            amountInput.name = 'fuel_recoveries[' + index + '][amount]';
            amountInput.value = amount.toFixed(2);

            hiddenInputs.appendChild(fuelIdInput);
            hiddenInputs.appendChild(amountInput);

            index++;
        });
    }

    // INVOICE TOTAL CALCULATION

    function calculateInvoice() {

        const subtotal = parseFloat(subtotalInput.value) || 0;
        const vatPercent = parseFloat(vatPercentInput.value) || 0;
        const other = parseFloat(otherReimbursementInput.value) || 0;

        const vat = subtotal * vatPercent / 100;
        const fuel = getFuelTotal();

        const total = subtotal + vat + fuel + other;

        document.getElementById('preview-subtotal').textContent =
            money(subtotal);

        document.getElementById('preview-vat').textContent =
            money(vat);

        document.getElementById('preview-fuel').textContent =
            money(fuel);

        document.getElementById('preview-other').textContent =
            money(other);

        document.getElementById('preview-total').textContent =
            money(total);

        fuelTotalDisplay.textContent = money(fuel);

        rebuildFuelInputs();
    }

    // EMPTY FUEL MESSAGE

    function showEmptyFuelMessage(message) {

        fuelBody.innerHTML = '';

        const row = document.createElement('tr');
        const cell = document.createElement('td');

        cell.colSpan = 5;
        cell.className = 'empty-fuel-message';
        cell.textContent = message;

        row.appendChild(cell);
        fuelBody.appendChild(row);
    }

    // RENDER AJAX FUEL RECORDS

    function renderFuelRecords(fuels) {

        fuelBody.innerHTML = '';

        const availableFuels = (fuels || []).filter(function (fuel) {

            const recoveries = Array.isArray(fuel.recoveries)
                ? fuel.recoveries
                : [];

            const recoveredAmount = recoveries.reduce(
                function (total, recovery) {
                    return total + (parseFloat(recovery.recovery_amount) || 0);
                },
                0
            );

            const reimbursementAmount =
                parseFloat(fuel.reimbursement_amount) || 0;

            fuel.remainingAmount = Math.max(
                reimbursementAmount - recoveredAmount,
                0
            );

            return fuel.remainingAmount > 0;
        });

        if (availableFuels.length === 0) {
            showEmptyFuelMessage(
                'No outstanding reimbursable fuel entries available for this client.'
            );
            return;
        }

        availableFuels.forEach(function (fuel) {

            const row = document.createElement('tr');

            row.className = 'fuel-row';
            row.dataset.fuelId = fuel.id;

            /*
             * These IDs must be included in the AJAX JSON response.
             */
            row.dataset.assignmentId = fuel.assignment_id || '';
            row.dataset.tripId = fuel.trip_id || '';

            row.dataset.remaining = fuel.remainingAmount.toFixed(2);

            const entryCell = document.createElement('td');
            const entryStrong = document.createElement('strong');

            entryStrong.textContent =
                fuel.fuel_entry_no || ('Fuel #' + fuel.id);

            entryCell.appendChild(entryStrong);

            const vehicleCell = document.createElement('td');
            vehicleCell.textContent =
                fuel.vehicle?.plate_number || '—';

            const clientCell = document.createElement('td');
            clientCell.textContent =
                fuel.client?.client_name || '—';

            const availableCell = document.createElement('td');
            availableCell.textContent =
                'AED ' + fuel.remainingAmount.toFixed(2);

            const recoverCell = document.createElement('td');

            const inputWrap = document.createElement('div');
            inputWrap.className = 'recovery-input-wrap';

            const checkbox = document.createElement('input');

            checkbox.type = 'checkbox';
            checkbox.className = 'fuel-checkbox';
            checkbox.dataset.fuelId = fuel.id;
            checkbox.dataset.autoSelected = 'false';
            checkbox.dataset.manualSelected = 'false';
            checkbox.dataset.existingSelected = 'false';

            const amountInput = document.createElement('input');

            amountInput.type = 'number';
            amountInput.className = 'fuel-amount-input';
            amountInput.dataset.fuelId = fuel.id;
            amountInput.value = '0.00';
            amountInput.min = '0';
            amountInput.max = fuel.remainingAmount.toFixed(2);
            amountInput.step = '0.01';
            amountInput.disabled = true;

            inputWrap.appendChild(checkbox);
            inputWrap.appendChild(amountInput);

            recoverCell.appendChild(inputWrap);

            row.appendChild(entryCell);
            row.appendChild(vehicleCell);
            row.appendChild(clientCell);
            row.appendChild(availableCell);
            row.appendChild(recoverCell);

            fuelBody.appendChild(row);
        });
    }

    // INITIALIZE EXISTING FUEL SELECTIONS

    document.querySelectorAll('.fuel-row').forEach(function (row) {

        const checkbox = getFuelCheckbox(row);
        const amountInput = getFuelAmountInput(row);

        if (!checkbox || !amountInput) {
            return;
        }

        checkbox.dataset.existingSelected =
            checkbox.checked ? 'true' : 'false';

        checkbox.dataset.autoSelected = 'false';
        checkbox.dataset.manualSelected = 'false';
    });

    // MANUAL FUEL CHECKBOX SELECTION

    fuelBody.addEventListener('change', function (event) {

        if (!event.target.classList.contains('fuel-checkbox')) {
            return;
        }

        const checkbox = event.target;

        const row = checkbox.closest('.fuel-row');

        if (!row) {
            return;
        }

        const amountInput = getFuelAmountInput(row);

        if (!amountInput) {
            return;
        }

        /*
         * A user manually changing a checkbox takes ownership
         * of that selection instead of treating it as automatic.
         */
        checkbox.dataset.autoSelected = 'false';

        checkbox.dataset.manualSelected =
            checkbox.checked ? 'true' : 'false';

        amountInput.disabled = !checkbox.checked;

        if (!checkbox.checked) {
            amountInput.value = '0.00';
        } else if ((parseFloat(amountInput.value) || 0) <= 0) {
            amountInput.value = '0.00';
        }

        calculateInvoice();
    });

    fuelBody.addEventListener('input', function (event) {

        if (event.target.classList.contains('fuel-amount-input')) {
            calculateInvoice();
        }
    });

    subtotalInput.addEventListener('input', calculateInvoice);
    vatPercentInput.addEventListener('input', calculateInvoice);
    otherReimbursementInput.addEventListener('input', calculateInvoice);

    // LOAD CLIENT RECORDS

    async function loadClientRecords(restoreOldValues = false) {

        const currentRequest = ++requestNumber;
        const selectedClientId = clientSelect.value;

        assignmentControl.populate([]);
        tripControl.populate([]);

     if (!selectedClientId) {
    showEmptyFuelMessage('Please select a client first.');
} else if (String(selectedClientId) !== originalClientId) {
    showEmptyFuelMessage('Loading fuel records...');
}

        calculateInvoice();

        if (!selectedClientId) {
            return;
        }

        const assignmentTrigger =
            assignmentDropdown.querySelector('.multi-select-trigger');

        const tripTrigger =
            tripDropdown.querySelector('.multi-select-trigger');

        assignmentTrigger.disabled = true;
        tripTrigger.disabled = true;

        try {

            const response = await fetch(
                "{{ url('invoices/client-records') }}/" +
                encodeURIComponent(selectedClientId),
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Unable to load client records.');
            }

            const data = await response.json();

            if (currentRequest !== requestNumber) {
                return;
            }

            assignmentControl.populate(
                data.assignments || [],
                restoreOldValues ? oldAssignmentIds : []
            );

            tripControl.populate(
                data.trips || [],
                restoreOldValues ? oldTripIds : []
            );

            /*
             * Preserve server-rendered fuel rows on initial edit load.
             * Render new rows if the client changes.
             */
            if (
                !restoreOldValues ||
                String(selectedClientId) !== originalClientId
            ) {
                renderFuelRecords(data.fuels || []);
            }

            updateAutomaticFuelSelection();

        } catch (error) {

            console.error('Client records loading error:', error);

            if (currentRequest === requestNumber) {

                assignmentOptions.innerHTML =
                    '<p class="multi-select-empty">Unable to load assignments.</p>';

                tripOptions.innerHTML =
                    '<p class="multi-select-empty">Unable to load trips.</p>';

                showEmptyFuelMessage(
                    'Unable to load fuel records. Please try again.'
                );
            }

        } finally {

            if (currentRequest === requestNumber) {
                assignmentTrigger.disabled = false;
                tripTrigger.disabled = false;
                calculateInvoice();
            }
        }
    }

    clientSelect.addEventListener('change', function () {
        loadClientRecords(false);
    });

    // DATE LIMITS

    const invoiceDate = document.getElementById('invoice_date');
    const dueDate = document.getElementById('due_date');

    const billingStart = document.getElementById('billing_start');
    const billingEnd = document.getElementById('billing_end');

    function updateDateLimits() {

        if (invoiceDate.value) {
            dueDate.min = invoiceDate.value;
        }

        if (billingStart.value) {
            billingEnd.min = billingStart.value;
        }
    }

    invoiceDate.addEventListener('change', updateDateLimits);
    billingStart.addEventListener('change', updateDateLimits);

    updateDateLimits();

    // INITIAL LOAD

    calculateInvoice();

    loadClientRecords(true);

});
</script>
@endsection