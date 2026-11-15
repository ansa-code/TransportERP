@extends('layouts.app')

@section('content')

<div class="invoice-create-page">

    {{-- PAGE HEADER --}}
    <div class="page-header">
        <div>
            <h1>Create Invoice</h1>
            <p>Create a new client invoice and calculate billing totals.</p>
        </div>
        <a href="{{ route('invoices.index') }}" class="back-btn">← Back to Invoices</a>
    </div>

    {{-- VALIDATION ERRORS --}}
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

    <form action="{{ route('invoices.store') }}" method="POST" class="invoice-form">
        @csrf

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
                    <input type="text" value="Auto Generated" class="readonly-input" readonly>
                    <small>Invoice number will be generated automatically.</small>
                </div>

                <div class="form-group">
                    <label for="client_id">Client <span>*</span></label>
                    <select name="client_id" id="client_id" required>
                        <option value="">Select Client</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}"
                                {{ old('client_id') == $client->id ? 'selected' : '' }}>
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
                                <p class="multi-select-empty">Please select a client first.</p>
                            </div>
                        </div>
                    </div>
                    <small>Select one or more assignments for the selected client.</small>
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
                                <p class="multi-select-empty">Please select a client first.</p>
                            </div>
                        </div>
                    </div>
                    <small>Select one or more trips for the selected client.</small>
                </div>

                <div class="form-group">
                    <label for="source">Source</label>
                    <select name="source" id="source">
                        <option value="">Select Source</option>
                        <option value="Assignment" {{ old('source') === 'Assignment' ? 'selected' : '' }}>Assignment</option>
                        <option value="Trips" {{ old('source') === 'Trips' ? 'selected' : '' }}>Trips</option>
                        <option value="Manual" {{ old('source') === 'Manual' ? 'selected' : '' }}>Manual</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="invoice_date">Invoice Date <span>*</span></label>
                    <input type="date" name="invoice_date" id="invoice_date"
                        value="{{ old('invoice_date', now()->format('Y-m-d')) }}" required>
                </div>

                <div class="form-group">
                    <label for="due_date">Due Date <span>*</span></label>
                    <input type="date" name="due_date" id="due_date"
                        value="{{ old('due_date') }}" required>
                    <small>Calculated from invoice date and credit terms.</small>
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
                    <label for="billing_start">Billing Start <span>*</span></label>
                    <input type="date" name="billing_start" id="billing_start"
                        value="{{ old('billing_start') }}" required>
                </div>

                <div class="form-group">
                    <label for="billing_end">Billing End <span>*</span></label>
                    <input type="date" name="billing_end" id="billing_end"
                        value="{{ old('billing_end') }}" required>
                </div>
            </div>
        </div>

        {{-- BILLING AMOUNTS --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Billing Amounts</h2>
                    <p>Enter subtotal and applicable recoveries.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="subtotal">Subtotal (AED) <span>*</span></label>
                    <input type="number" name="subtotal" id="subtotal"
                        value="{{ old('subtotal', '0.00') }}"
                        min="0" max="9999999999.99" step="0.01" required>
                </div>

                <div class="form-group">
                    <label for="vat_percent">VAT % <span>*</span></label>
                    <input type="number" name="vat_percent" id="vat_percent"
                        value="{{ old('vat_percent', '0.00') }}"
                        min="0" max="100" step="0.01" required>
                    <small>VAT amount will be calculated automatically.</small>
                </div>
            </div>

            {{-- FUEL RECOVERY --}}
            <div class="fuel-recovery-section">
                <div class="section-heading">
                    <div>
                        <h3>Fuel Recovery</h3>
                        <p>Select reimbursable fuel entries to recover on this invoice.</p>
                    </div>
                </div>

                <div class="fuel-recovery-table-wrap">
                    <table class="fuel-recovery-table">
                        <thead>
                            <tr>
                                <th>Fuel Entry</th>
                                <th>Vehicle</th>
                                <th>Client</th>
                                <th>Reimbursement</th>
                                <th>Recover</th>
                            </tr>
                        </thead>

                        {{-- Fuel rows are loaded for the selected client by AJAX --}}
                        <tbody id="fuel-recovery-body">
                            <tr>
                                <td colspan="5" class="empty-fuel-message">
                                    Please select a client first.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="fuel-recovery-summary">
                    <span>Selected Fuel Recovery</span>
                    <strong id="fuel-recovery-total">AED 0.00</strong>
                </div>
            </div>

            {{-- HIDDEN FUEL RECOVERY INPUTS --}}
            <div id="fuel-recovery-hidden-inputs"></div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="other_reimbursement">Other Reimbursement (AED) <span>*</span></label>
                    <input type="number" name="other_reimbursement" id="other_reimbursement"
                        value="{{ old('other_reimbursement', '0.00') }}"
                        min="0" max="9999999999.99" step="0.01" required>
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

        {{-- STATUS & NOTES --}}
        <div class="form-card">
            <div class="card-heading">
                <div>
                    <h2>Status & Notes</h2>
                    <p>Set the initial invoice status and add internal notes.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="status">Status <span>*</span></label>
                    <select name="status" id="status" required>
                        <option value="Draft" {{ old('status', 'Draft') === 'Draft' ? 'selected' : '' }}>Draft</option>
                        <option value="Issued" {{ old('status') === 'Issued' ? 'selected' : '' }}>Issued</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="notes" rows="4"
                        placeholder="Enter invoice notes...">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- FORM ACTIONS --}}
        <div class="form-actions">
            <a href="{{ route('invoices.index') }}" class="cancel-btn">Cancel</a>
            <button type="submit" class="save-btn">Create Invoice</button>
        </div>

    </form>
</div>

<style>
    .invoice-create-page {
        max-width: 1200px;
        margin: 0 auto;
        padding-bottom: 40px;
    }

    .page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .page-header h1 {
        margin: 0;
        color: #101d42;
        font-size: 28px;
        font-weight: 700;
    }

    .page-header p {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 14px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 0 16px;
        border-radius: 7px;
        background: #eef4ff;
        color: #193b8f;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid #d7e3ff;
    }

    .back-btn:hover {
        background: #e0ebff;
    }

    .error-box {
        margin-bottom: 20px;
        padding: 14px 18px;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
    }

    .error-box ul {
        margin: 8px 0 0;
        padding-left: 20px;
    }

    .form-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 22px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .card-heading {
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid #eef0f4;
    }

    .card-heading h2 {
        margin: 0;
        color: #101d42;
        font-size: 18px;
        font-weight: 700;
    }

    .card-heading p {
        margin: 5px 0 0;
        color: #64748b;
        font-size: 13px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .form-group {
        min-width: 0;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
    }

    .form-group label span {
        color: #dc2626;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        color: #1e293b;
        font-size: 13px;
        outline: none;
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .form-group input,
    .form-group select {
        height: 38px;
        padding: 0 11px;
    }

    .form-group textarea {
        padding: 10px 11px;
        resize: vertical;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
    }

    .form-group small {
        display: block;
        margin-top: 5px;
        color: #94a3b8;
        font-size: 11px;
    }

    .readonly-input {
        background: #f8fafc !important;
        color: #64748b !important;
    }

    /* ASSIGNMENT AND TRIP MULTI-SELECT */
    .multi-select {
        position: relative;
        width: 100%;
    }

    .multi-select-trigger {
        width: 100%;
        height: 38px;
        padding: 0 11px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        color: #1e293b;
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
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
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
        border: 1px solid #cbd5e1;
        border-radius: 7px;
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

    .fuel-recovery-section {
        margin-top: 22px;
        padding-top: 20px;
        border-top: 1px solid #eef0f4;
    }

    .section-heading {
        margin-bottom: 14px;
    }

    .section-heading h3 {
        margin: 0;
        color: #101d42;
        font-size: 15px;
        font-weight: 700;
    }

    .section-heading p {
        margin: 4px 0 0;
        color: #64748b;
        font-size: 12px;
    }

    .fuel-recovery-table-wrap {
        overflow-x: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .fuel-recovery-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 760px;
    }

    .fuel-recovery-table th {
        padding: 11px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #e5e7eb;
        color: #475569;
        text-align: left;
        font-size: 12px;
        font-weight: 700;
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
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .fuel-amount-input {
        width: 110px;
        height: 34px;
        padding: 0 8px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 12px;
    }

    .fuel-amount-input:disabled {
        background: #f8fafc;
        color: #94a3b8;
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
        margin-top: 12px;
        padding: 11px 14px;
        border-radius: 7px;
        background: #f0f6ff;
        color: #475569;
        font-size: 13px;
    }

    .fuel-recovery-summary strong {
        color: #193b8f;
        font-size: 14px;
    }

    .calculation-box {
        margin-top: 22px;
        padding: 16px 18px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .calculation-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 7px 0;
        color: #64748b;
        font-size: 13px;
    }

    .calculation-row strong {
        color: #334155;
        font-weight: 600;
    }

    .calculation-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-top: 8px;
        padding-top: 13px;
        border-top: 1px solid #cbd5e1;
        color: #101d42;
        font-size: 15px;
        font-weight: 700;
    }

    .calculation-total strong {
        color: #193b8f;
        font-size: 17px;
    }

    .form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 8px;
    }

    .cancel-btn,
    .save-btn {
        min-height: 38px;
        padding: 0 18px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
    }

    .cancel-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
    }

    .save-btn {
        border: none;
        background: #2563eb;
        color: #ffffff;
    }

    .save-btn:hover {
        background: #1d4ed8;
    }

    @media (max-width: 768px) {
        .invoice-create-page {
            padding: 0 12px 30px;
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
        }

        .form-group.full-width {
            grid-column: auto;
        }

        .form-card {
            padding: 16px;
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

<script>
document.addEventListener('DOMContentLoaded', function () {

    // CLIENT-BASED ASSIGNMENT AND TRIP DROPDOWNS
    const clientSelect = document.getElementById('client_id');

    const assignmentDropdown = document.getElementById('assignment-dropdown');
    const tripDropdown = document.getElementById('trip-dropdown');

    const assignmentOptions = document.getElementById('assignment-options');
    const tripOptions = document.getElementById('trip-options');
    const fuelBody = document.getElementById('fuel-recovery-body');

    const oldAssignmentIds = @json(old('assignment_ids', []));
    const oldTripIds = @json(old('trip_ids', []));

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

                checkbox.addEventListener('change', updateLabel);

                const text = document.createElement('span');
                text.textContent = recordLabel;

                optionLabel.appendChild(checkbox);
                optionLabel.appendChild(text);

                optionsContainer.appendChild(optionLabel);
            });

            updateLabel();
        }

        return {
            populate: populate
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

    // CLOSE DROPDOWNS WHEN CLICKING OUTSIDE
    document.addEventListener('click', function (event) {

        if (!event.target.closest('.multi-select')) {
            document.querySelectorAll('.multi-select').forEach(function (item) {
                item.classList.remove('open');
            });
        }
    });


    // FUEL RECOVERY — SELECTED CLIENT ONLY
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

            const reimbursementCell = document.createElement('td');
            reimbursementCell.textContent =
                'AED ' + fuel.remainingAmount.toFixed(2);

            const recoverCell = document.createElement('td');

            const inputWrap = document.createElement('div');
            inputWrap.className = 'recovery-input-wrap';

            const checkbox = document.createElement('input');

            checkbox.type = 'checkbox';
            checkbox.className = 'fuel-checkbox';
            checkbox.dataset.fuelId = fuel.id;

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
            row.appendChild(reimbursementCell);
            row.appendChild(recoverCell);

            fuelBody.appendChild(row);
        });
    }


    // INVOICE CALCULATIONS
    const subtotalInput = document.getElementById('subtotal');
    const vatPercentInput = document.getElementById('vat_percent');
    const otherReimbursementInput = document.getElementById('other_reimbursement');

    const fuelTotalDisplay = document.getElementById('fuel-recovery-total');
    const hiddenInputs = document.getElementById('fuel-recovery-hidden-inputs');

    const previewSubtotal = document.getElementById('preview-subtotal');
    const previewVat = document.getElementById('preview-vat');
    const previewFuel = document.getElementById('preview-fuel');
    const previewOther = document.getElementById('preview-other');
    const previewTotal = document.getElementById('preview-total');


    function money(value) {

        return 'AED ' + Number(value || 0).toLocaleString(
            'en-AE',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    }


    function getFuelRecoveryTotal() {

        let total = 0;

        document.querySelectorAll('.fuel-amount-input').forEach(function (input) {

            if (!input.disabled) {

                let value = parseFloat(input.value) || 0;
                let max = parseFloat(input.max) || 0;

                if (value > max) {
                    value = max;
                    input.value = max.toFixed(2);
                }

                if (value < 0) {
                    value = 0;
                    input.value = '0.00';
                }

                total += value;
            }
        });

        return total;
    }


    function rebuildFuelRecoveryInputs() {

        hiddenInputs.innerHTML = '';

        let index = 0;

        document.querySelectorAll('.fuel-amount-input').forEach(function (input) {

            if (input.disabled) {
                return;
            }

            const amount = parseFloat(input.value) || 0;

            if (amount <= 0) {
                return;
            }

            const fuelId = input.dataset.fuelId;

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


    function calculateTotal() {

        const subtotal = parseFloat(subtotalInput.value) || 0;
        const vatPercent = parseFloat(vatPercentInput.value) || 0;
        const other = parseFloat(otherReimbursementInput.value) || 0;

        const vat = subtotal * vatPercent / 100;
        const fuel = getFuelRecoveryTotal();

        const total = subtotal + vat + fuel + other;

        previewSubtotal.textContent = money(subtotal);
        previewVat.textContent = money(vat);
        previewFuel.textContent = money(fuel);
        previewOther.textContent = money(other);
        previewTotal.textContent = money(total);

        fuelTotalDisplay.textContent = money(fuel);

        rebuildFuelRecoveryInputs();
    }


    // FUEL CHECKBOXES — ALSO WORK FOR AJAX-LOADED ROWS
    fuelBody.addEventListener('change', function (event) {

        if (!event.target.classList.contains('fuel-checkbox')) {
            return;
        }

        const checkbox = event.target;
        const fuelId = checkbox.dataset.fuelId;

        const amountInput = fuelBody.querySelector(
            '.fuel-amount-input[data-fuel-id="' + fuelId + '"]'
        );

        if (!amountInput) {
            return;
        }

        amountInput.disabled = !checkbox.checked;

        if (!checkbox.checked) {
            amountInput.value = '0.00';
        }

        calculateTotal();
    });


    fuelBody.addEventListener('input', function (event) {

        if (event.target.classList.contains('fuel-amount-input')) {
            calculateTotal();
        }
    });


    [
        subtotalInput,
        vatPercentInput,
        otherReimbursementInput
    ].forEach(function (input) {
        input.addEventListener('input', calculateTotal);
    });


    // LOAD RECORDS FOR SELECTED CLIENT
    let requestNumber = 0;

    async function loadClientRecords(restoreOldValues = false) {

        const currentRequest = ++requestNumber;
        const selectedClientId = clientSelect.value;

        assignmentControl.populate([]);
        tripControl.populate([]);

        showEmptyFuelMessage(
            selectedClientId
                ? 'Loading fuel records...'
                : 'Please select a client first.'
        );

        if (!selectedClientId) {
            calculateTotal();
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

            renderFuelRecords(data.fuels || []);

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
                calculateTotal();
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

    calculateTotal();

    // RESTORE OLD VALUES AFTER VALIDATION ERROR
    loadClientRecords(true);

});
</script>

@endsection