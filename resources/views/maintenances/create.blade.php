@extends('layouts.app')
@section('content')

<div class="maintenance-form-page">

    {{-- PAGE HEADER --}}
    <div class="maintenance-form-header">
        <div>
            <div class="maintenance-back">
                <a href="{{ route('maintenances.index') }}">
                    ← Back to Maintenance
                </a>
            </div>

            <h1>Add Maintenance Record</h1>

            <p>
                Create a new repair, workshop and maintenance record for a vehicle.
            </p>
        </div>

        <a href="{{ route('maintenances.index') }}"
           class="maintenance-cancel-top">
            Cancel
        </a>
    </div>

    {{-- VALIDATION ERRORS --}}
    @if ($errors->any())
        <div class="maintenance-error-box">
            <div class="maintenance-error-title">
                Please fix the following errors:
            </div>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- MAIN FORM --}}
    <form
        action="{{ route('maintenances.store') }}"
        method="POST"
        enctype="multipart/form-data"
        id="maintenanceForm"
    >
        @csrf

        {{-- BASIC INFORMATION --}}
        <div class="maintenance-form-card">

            <div class="maintenance-form-card-header">
                <div>
                    <h2>Maintenance Information</h2>
                    <p>
                        Enter the basic details of the maintenance job.
                    </p>
                </div>

                <span class="maintenance-required-note">
                    * Required
                </span>
            </div>

            <div class="maintenance-form-grid">

                {{-- VEHICLE --}}
                <div class="maintenance-field">
                    <label for="vehicle_id">
                        Vehicle <span>*</span>
                    </label>

                    <select
                        name="vehicle_id"
                        id="vehicle_id"
                        class="maintenance-input"
                        required
                    >
                        <option value="">Select Vehicle</option>

                        @foreach ($vehicles as $vehicle)
                            <option
                                value="{{ $vehicle->id }}"
                                {{ old('vehicle_id') == $vehicle->id ? 'selected' : '' }}
                            >
                                {{ $vehicle->plate_number }}
                            </option>
                        @endforeach
                    </select>

                    @error('vehicle_id')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- MAINTENANCE DATE --}}
                <div class="maintenance-field">
                    <label for="maintenance_date">
                        Maintenance Date <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="maintenance_date"
                        id="maintenance_date"
                        class="maintenance-input"
                        value="{{ old('maintenance_date', date('Y-m-d')) }}"
                        required
                    >

                    @error('maintenance_date')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- REPAIR TYPE --}}
                <div class="maintenance-field">

                    <label>
                        Repair Type <span>*</span>
                    </label>

                    @php
                        $repairTypes = [
                            'Preventive',
                            'Corrective',
                            'Breakdown',
                            'Tyre',
                            'Battery',
                            'Washing',
                            'Brake',
                            'Oil Change',
                            'AC Repair',
                            'Electrical',
                            'Other',
                        ];

                        $oldRepairTypes = old('repair_type', []);

                        if (!is_array($oldRepairTypes)) {
                            $oldRepairTypes = [];
                        }
                    @endphp

                    <div
                        class="repair-type-select"
                        id="repairTypeSelect"
                    >
                        <button
                            type="button"
                            class="repair-type-trigger"
                            id="repairTypeTrigger"
                        >
                            <span id="repairTypeText">
                                Select Repair Types
                            </span>

                            <span class="repair-type-arrow">
                                ▼
                            </span>
                        </button>

                        <div
                            class="repair-type-dropdown"
                            id="repairTypeDropdown"
                        >
                            @foreach ($repairTypes as $type)
                                <label class="repair-type-option">
                                    <input
                                        type="checkbox"
                                        name="repair_type[]"
                                        value="{{ $type }}"
                                        {{ in_array($type, $oldRepairTypes) ? 'checked' : '' }}
                                    >

                                    <span class="repair-type-check"></span>

                                    <span class="repair-type-option-text">
                                        {{ $type }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div
                        class="repair-type-selected"
                        id="repairTypeSelected"
                    ></div>

                    <small class="maintenance-help-text">
                        Select one or more repair types.
                    </small>

                    @error('repair_type')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror

                    @error('repair_type.*')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- VENDOR DROPDOWN --}}
                <div class="maintenance-field vendor-field">

                    <label for="vendor_id">
                        Workshop / Vendor
                    </label>

                    <input
                        type="text"
                        id="vendorSearch"
                        class="maintenance-input vendor-search-input"
                        placeholder="Search existing vendors..."
                        autocomplete="off"
                    >

                    <select
                        name="vendor_id"
                        id="vendor_id"
                        class="maintenance-input vendor-select"
                    >
                        <option value="">Select Vendor</option>

                        @foreach ($vendors as $vendor)
                            <option
                                value="{{ $vendor->id }}"
                                data-vendor-name="{{ $vendor->vendor_name }}"
                                data-company-name="{{ $vendor->company_name }}"
                                {{ old('vendor_id') == $vendor->id ? 'selected' : '' }}
                            >
                                {{ $vendor->vendor_name }} — {{ $vendor->company_name }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Legacy workshop field retained --}}
                    <input
                        type="hidden"
                        name="workshop"
                        id="workshop"
                        value="{{ old('workshop') }}"
                    >

                    <button
                        type="button"
                        class="vendor-add-button"
                        id="openVendorModal"
                    >
                        + Add New Vendor
                    </button>

                    <small class="maintenance-help-text">
                        Search and select an existing vendor, or add a new one.
                    </small>

                    @error('vendor_id')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror

                    @error('workshop')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- ODOMETER --}}
                <div class="maintenance-field">
                    <label for="odometer">Odometer</label>

                    <input
                        type="number"
                        name="odometer"
                        id="odometer"
                        class="maintenance-input"
                        value="{{ old('odometer') }}"
                        min="0"
                        placeholder="Current odometer"
                    >

                    @error('odometer')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- STATUS --}}
                <div class="maintenance-field">
                    <label for="status">
                        Status <span>*</span>
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="maintenance-input"
                        required
                    >
                        <option value="Open"
                            {{ old('status', 'Open') == 'Open' ? 'selected' : '' }}>
                            Open
                        </option>

                        <option value="In Progress"
                            {{ old('status') == 'In Progress' ? 'selected' : '' }}>
                            In Progress
                        </option>

                        <option value="Completed"
                            {{ old('status') == 'Completed' ? 'selected' : '' }}>
                            Completed
                        </option>

                        <option value="Cancelled"
                            {{ old('status') == 'Cancelled' ? 'selected' : '' }}>
                            Cancelled
                        </option>
                    </select>

                    @error('status')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

            </div>
        </div>

        {{-- COST INFORMATION --}}
        <div class="maintenance-form-card">

            <div class="maintenance-form-card-header">
                <div>
                    <h2>Cost Details</h2>
                    <p>
                        Record parts, labour and other maintenance costs separately.
                    </p>
                </div>
            </div>

            <div class="maintenance-cost-grid">

                {{-- PARTS COST --}}
                <div class="maintenance-field">
                    <label for="parts_cost">
                        Parts Cost <span>*</span>
                    </label>

                    <div class="maintenance-money-input">
                        <span>AED</span>

                        <input
                            type="number"
                            name="parts_cost"
                            id="parts_cost"
                            class="maintenance-input"
                            value="{{ old('parts_cost', '0') }}"
                            min="0"
                            max="99999.99"
                            step="0.01"
                            placeholder="0.00"
                            required
                        >
                    </div>

                    @error('parts_cost')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- LABOUR COST --}}
                <div class="maintenance-field">
                    <label for="labour_cost">
                        Labour Cost <span>*</span>
                    </label>

                    <div class="maintenance-money-input">
                        <span>AED</span>

                        <input
                            type="number"
                            name="labour_cost"
                            id="labour_cost"
                            class="maintenance-input"
                            value="{{ old('labour_cost', '0') }}"
                            min="0"
                            max="99999.99"
                            step="0.01"
                            placeholder="0.00"
                            required
                        >
                    </div>

                    @error('labour_cost')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- OTHER COST --}}
                <div class="maintenance-field">
                    <label for="other_cost">
                        Other Cost <span>*</span>
                    </label>

                    <div class="maintenance-money-input">
                        <span>AED</span>

                        <input
                            type="number"
                            name="other_cost"
                            id="other_cost"
                            class="maintenance-input"
                            value="{{ old('other_cost', '0') }}"
                            min="0"
                            max="99999.99"
                            step="0.01"
                            placeholder="0.00"
                            required
                        >
                    </div>

                    @error('other_cost')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- TOTAL COST --}}
                <div class="maintenance-field">
                    <label for="total_cost">Total Cost</label>

                    <div class="maintenance-money-input total">
                        <span>AED</span>

                        <input
                            type="number"
                            name="total_cost"
                            id="total_cost"
                            class="maintenance-input maintenance-total-input"
                            value="{{ old('total_cost', '0.00') }}"
                            step="0.01"
                            readonly
                        >
                    </div>

                    <small class="maintenance-help-text">
                        Automatically calculated from Parts + Labour + Other.
                    </small>
                </div>

            </div>
        </div>

        {{-- SERVICE SCHEDULE --}}
        <div class="maintenance-form-card">

            <div class="maintenance-form-card-header">
                <div>
                    <h2>Service Schedule & Downtime</h2>
                    <p>
                        Record downtime and the next planned service date.
                    </p>
                </div>
            </div>

            <div class="maintenance-form-grid">

                {{-- OUT OF SERVICE START --}}
                <div class="maintenance-field">
                    <label for="out_of_service_start">
                        Out-of-Service Start
                    </label>

                    <input
                        type="date"
                        name="out_of_service_start"
                        id="out_of_service_start"
                        min="{{ date('Y-m-d') }}"
                        class="maintenance-input"
                        value="{{ old('out_of_service_start') }}"
                    >

                    @error('out_of_service_start')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- OUT OF SERVICE END --}}
                <div class="maintenance-field">
                    <label for="out_of_service_end">
                        Out-of-Service End
                    </label>

                    <input
                        type="date"
                        name="out_of_service_end"
                        id="out_of_service_end"
                        min="{{ date('Y-m-d') }}"
                        class="maintenance-input"
                        value="{{ old('out_of_service_end') }}"
                    >

                    @error('out_of_service_end')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- NEXT SERVICE DATE --}}
                <div class="maintenance-field">
                    <label for="next_service_date">
                        Next Service Date
                    </label>

                    <input
                        type="date"
                        name="next_service_date"
                        id="next_service_date"
                        min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                        class="maintenance-input"
                        value="{{ old('next_service_date') }}"
                    >

                    @error('next_service_date')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                {{-- INVOICE / RECEIPT --}}
                <div class="maintenance-field">
                    <label for="invoice_receipt">
                        Invoice / Receipt
                    </label>

                    <input
                        type="file"
                        name="invoice_receipt"
                        id="invoice_receipt"
                        class="maintenance-input"
                        accept=".jpg,.jpeg,.png,.pdf"
                    >

                    <small class="maintenance-help-text">
                        JPG, JPEG, PNG or PDF. Maximum 5 MB.
                    </small>

                    @error('invoice_receipt')
                        <small class="maintenance-field-error">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

            </div>
        </div>

        {{-- REMARKS --}}
        <div class="maintenance-form-card">

            <div class="maintenance-form-card-header">
                <div>
                    <h2>Remarks</h2>
                    <p>
                        Add any additional notes about this maintenance job.
                    </p>
                </div>
            </div>

            <div class="maintenance-field">
                <label for="remarks">Remarks</label>

                <textarea
                    name="remarks"
                    id="remarks"
                    class="maintenance-textarea"
                    rows="5"
                    placeholder="Enter maintenance remarks..."
                >{{ old('remarks') }}</textarea>

                @error('remarks')
                    <small class="maintenance-field-error">
                        {{ $message }}
                    </small>
                @enderror
            </div>
        </div>

        {{-- FORM ACTIONS --}}
        <div class="maintenance-form-actions">

            <a
                href="{{ route('maintenances.index') }}"
                class="maintenance-cancel-btn"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="maintenance-save-btn"
            >
                Save Maintenance
            </button>

        </div>

    </form>
</div>

{{-- ADD NEW VENDOR MODAL --}}
<div class="vendor-modal-overlay" id="vendorModal">
    <div class="vendor-modal">

        <div class="vendor-modal-header">
            <div>
                <h2>Add New Vendor</h2>
                <p>Create a vendor record without leaving this page.</p>
            </div>

            <button
                type="button"
                class="vendor-modal-close"
                id="closeVendorModal"
                aria-label="Close"
            >
                ×
            </button>
        </div>

        <div class="vendor-modal-body">

            <div
                class="vendor-modal-alert"
                id="vendorModalAlert"
                role="alert"
                style="display:none;"
            ></div>

            <form id="quickVendorForm">

                <div class="vendor-modal-grid">

                    <div class="vendor-modal-field">
                        <label for="quick_vendor_name">
                            Vendor Name <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="quick_vendor_name"
                            name="vendor_name"
                            maxlength="255"
                            required
                            placeholder="Enter vendor name"
                        >

                        <small class="vendor-modal-error" data-error="vendor_name"></small>
                    </div>

                    <div class="vendor-modal-field">
                        <label for="quick_company_name">
                            Company Name <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="quick_company_name"
                            name="company_name"
                            maxlength="255"
                            required
                            placeholder="Enter company name"
                        >

                        <small class="vendor-modal-error" data-error="company_name"></small>
                    </div>

                    <div class="vendor-modal-field">
                        <label for="quick_phone">Phone</label>

                        <input
                            type="text"
                            id="quick_phone"
                            name="phone"
                            maxlength="50"
                            placeholder="Enter phone number"
                        >

                        <small class="vendor-modal-error" data-error="phone"></small>
                    </div>

                    <div class="vendor-modal-field">
                        <label for="quick_contact">Contact Person</label>

                        <input
                            type="text"
                            id="quick_contact"
                            name="contact"
                            maxlength="255"
                            placeholder="Enter contact person"
                        >

                        <small class="vendor-modal-error" data-error="contact"></small>
                    </div>

                    <div class="vendor-modal-field">
                        <label for="quick_email">Email</label>

                        <input
                            type="email"
                            id="quick_email"
                            name="email"
                            maxlength="255"
                            placeholder="example@gmail.com"
                        >

                        <small class="vendor-modal-error" data-error="email"></small>
                    </div>

                    <div class="vendor-modal-field">
                        <label for="quick_status">
                            Status <span>*</span>
                        </label>

                        <select
                            id="quick_status"
                            name="status"
                            required
                        >
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Archived">Archived</option>
                        </select>

                        <small class="vendor-modal-error" data-error="status"></small>
                    </div>

                    <div class="vendor-modal-field vendor-modal-field-full">
                        <label for="quick_address">Address</label>

                        <textarea
                            id="quick_address"
                            name="address"
                            rows="2"
                            placeholder="Enter vendor address"
                        ></textarea>

                        <small class="vendor-modal-error" data-error="address"></small>
                    </div>

                    <div class="vendor-modal-field vendor-modal-field-full">
                        <label>
                            Service Type <span>*</span>
                        </label>

                        <div class="vendor-service-options">
                            @foreach ([
                                'Vehicle Maintenance',
                                'Tyre Services',
                                'Towing & Recovery',
                                'Spare Parts',
                                'Fuel Supply',
                                'Insurance Services'
                            ] as $service)
                                <label>
                                    <input
                                        type="checkbox"
                                        name="service_type[]"
                                        value="{{ $service }}"
                                    >
                                    <span>{{ $service }}</span>
                                </label>
                            @endforeach
                        </div>

                        <small class="vendor-modal-error" data-error="service_type"></small>
                    </div>

                </div>

                <div class="vendor-modal-actions">
                    <button
                        type="button"
                        class="vendor-modal-cancel"
                        id="cancelVendorModal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="vendor-modal-save"
                        id="saveQuickVendor"
                    >
                        Save Vendor
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
<style>

/* =========================
   PAGE
========================= */

.maintenance-form-page {
    max-width: 1200px;
    margin: 0 auto;
    padding-bottom: 30px;
}

/* =========================
   HEADER
========================= */

.maintenance-form-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.maintenance-back {
    margin-bottom: 8px;
}

.maintenance-back a {
    color: #2563eb;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.maintenance-back a:hover {
    color: #1d4ed8;
}

.maintenance-form-header h1 {
    margin: 0;
    color: #0f172a;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -0.03em;
}

.maintenance-form-header p {
    margin: 7px 0 0;
    color: #64748b;
    font-size: 14px;
}

.maintenance-cancel-top {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 40px;
    padding: 0 16px;
    border: 1px solid #dbe3ef;
    border-radius: 11px;
    background: #ffffff;
    color: #475569;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}

.maintenance-cancel-top:hover {
    background: #f8fafc;
    color: #334155;
}

/* =========================
   ERROR BOX
========================= */

.maintenance-error-box {
    margin-bottom: 20px;
    padding: 15px 18px;
    border: 1px solid #fecaca;
    border-radius: 14px;
    background: #fef2f2;
    color: #991b1b;
}

.maintenance-error-title {
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 800;
}

.maintenance-error-box ul {
    margin: 0;
    padding-left: 20px;
    font-size: 12px;
}

.maintenance-error-box li {
    margin-bottom: 3px;
}

/* =========================
   FORM CARD
========================= */

.maintenance-form-card {
    margin-bottom: 18px;
    padding: 22px;
    background: #ffffff;
    border: 1px solid #e4eaf3;
    border-radius: 18px;
    box-shadow: 0 14px 35px rgba(15, 23, 42, .05);
}

.maintenance-form-card-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #edf1f7;
}

.maintenance-form-card-header h2 {
    margin: 0;
    color: #172033;
    font-size: 16px;
    font-weight: 800;
}

.maintenance-form-card-header p {
    margin: 5px 0 0;
    color: #7b8798;
    font-size: 12px;
}

.maintenance-required-note {
    color: #94a3b8;
    font-size: 11px;
    font-weight: 700;
}

/* =========================
   FORM GRID
========================= */

.maintenance-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.maintenance-cost-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.maintenance-field {
    min-width: 0;
}

.maintenance-field label {
    display: block;
    margin-bottom: 7px;
    color: #334155;
    font-size: 12px;
    font-weight: 800;
}

.maintenance-field label span {
    color: #dc2626;
}

.maintenance-input {
    width: 100%;
    height: 42px;
    box-sizing: border-box;
    padding: 0 12px;
    border: 1px solid #dbe3ef;
    border-radius: 10px;
    outline: none;
    background: #ffffff;
    color: #172033;
    font-family: inherit;
    font-size: 13px;
    transition: .2s ease;
}

.maintenance-input:focus {
    border-color: #93c5fd;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
}

.maintenance-input::placeholder {
    color: #a0aec0;
}

.maintenance-textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    border: 1px solid #dbe3ef;
    border-radius: 10px;
    outline: none;
    resize: vertical;
    background: #ffffff;
    color: #172033;
    font-family: inherit;
    font-size: 13px;
    transition: .2s ease;
}

.maintenance-textarea:focus {
    border-color: #93c5fd;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
}

/* =========================
   VENDOR DROPDOWN
========================= */

.vendor-field {
    position: relative;
}

.vendor-search-input {
    margin-bottom: 7px;
}

.vendor-select {
    cursor: pointer;
}

.vendor-add-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 9px;
    padding: 7px 12px;
    border: 1px solid #bfdbfe;
    border-radius: 7px;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.vendor-add-button:hover {
    background: #dbeafe;
}

/* =========================
   MULTIPLE REPAIR TYPE
========================= */

.repair-type-select {
    position: relative;
    width: 100%;
}

.repair-type-trigger {
    width: 100%;
    min-height: 42px;
    padding: 0 13px;
    border: 1px solid #dbe3ef;
    border-radius: 10px;
    background: #ffffff;
    color: #475569;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-align: left;
    transition: .2s ease;
}

.repair-type-trigger:hover {
    border-color: #93c5fd;
}

.repair-type-trigger:focus {
    outline: none;
    border-color: #93c5fd;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
}

.repair-type-arrow {
    color: #64748b;
    font-size: 9px;
    transition: transform .2s ease;
}

.repair-type-select.open .repair-type-arrow {
    transform: rotate(180deg);
}

.repair-type-dropdown {
    display: none;
    position: absolute;
    z-index: 100;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    max-height: 250px;
    overflow-y: auto;
    padding: 7px;
    background: #ffffff;
    border: 1px solid #dbe3ef;
    border-radius: 12px;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .15);
}

.repair-type-select.open .repair-type-dropdown {
    display: block;
}

.repair-type-option {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 38px;
    padding: 7px 9px;
    border-radius: 8px;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.repair-type-option:hover {
    background: #f1f5f9;
}

.repair-type-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.repair-type-check {
    width: 17px;
    height: 17px;
    flex: 0 0 17px;
    box-sizing: border-box;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    background: #ffffff;
    position: relative;
}

.repair-type-option input:checked + .repair-type-check {
    background: #2563eb;
    border-color: #2563eb;
}

.repair-type-option input:checked + .repair-type-check::after {
    content: "✓";
    position: absolute;
    left: 3px;
    top: -1px;
    color: #ffffff;
    font-size: 12px;
    font-weight: 800;
}

.repair-type-option-text {
    flex: 1;
}

.repair-type-selected {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}

.repair-type-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border: 1px solid #bfdbfe;
    border-radius: 7px;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 700;
}

.repair-type-chip button {
    border: 0;
    padding: 0;
    background: transparent;
    color: #1d4ed8;
    font-size: 14px;
    font-weight: 800;
    line-height: 1;
    cursor: pointer;
}

.repair-type-chip button:hover {
    color: #1e40af;
}

/* =========================
   MONEY INPUT
========================= */

.maintenance-money-input {
    position: relative;
}

.maintenance-money-input > span {
    position: absolute;
    left: 12px;
    top: 50%;
    z-index: 2;
    transform: translateY(-50%);
    color: #64748b;
    font-size: 10px;
    font-weight: 800;
    pointer-events: none;
}

.maintenance-money-input .maintenance-input {
    padding-left: 43px;
}

.maintenance-total-input {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
    font-weight: 800;
}

.maintenance-help-text {
    display: block;
    margin-top: 6px;
    color: #94a3b8;
    font-size: 10px;
    line-height: 1.4;
}

/* =========================
   FIELD ERRORS
========================= */

.maintenance-field-error {
    display: block;
    margin-top: 6px;
    color: #dc2626;
    font-size: 11px;
    font-weight: 600;
}

/* =========================
   FORM ACTIONS
========================= */

.maintenance-form-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    margin-top: 6px;
}

.maintenance-cancel-btn,
.maintenance-save-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 42px;
    padding: 0 18px;
    border-radius: 10px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
    box-sizing: border-box;
}

.maintenance-cancel-btn {
    border: 1px solid #dbe3ef;
    background: #ffffff;
    color: #475569;
}

.maintenance-cancel-btn:hover {
    background: #f8fafc;
    color: #334155;
}

.maintenance-save-btn {
    border: 1px solid #2563eb;
    background: #2563eb;
    color: #ffffff;
}

.maintenance-save-btn:hover {
    background: #1d4ed8;
    border-color: #1d4ed8;
}

/* =========================
   VENDOR MODAL
========================= */

.vendor-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background: rgba(15, 23, 42, .60);
}

.vendor-modal-overlay.show {
    display: flex;
}

.vendor-modal {
    width: 100%;
    max-width: 720px;
    max-height: 90vh;
    overflow-y: auto;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 20px 60px rgba(15, 23, 42, .25);
}

.vendor-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}

.vendor-modal-header h2 {
    margin: 0;
    color: #0f172a;
    font-size: 19px;
    font-weight: 800;
}

.vendor-modal-header p {
    margin: 5px 0 0;
    color: #64748b;
    font-size: 12px;
}

.vendor-modal-close {
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 7px;
    background: #e2e8f0;
    color: #334155;
    font-size: 22px;
    cursor: pointer;
}

.vendor-modal-body {
    padding: 22px;
}

.vendor-modal-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.vendor-modal-field {
    min-width: 0;
}

.vendor-modal-field-full {
    grid-column: 1 / -1;
}

.vendor-modal-field label {
    display: block;
    margin-bottom: 7px;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
}

.vendor-modal-field label span {
    color: #dc2626;
}

.vendor-modal-field input:not([type="checkbox"]),
.vendor-modal-field select,
.vendor-modal-field textarea {
    width: 100%;
    min-height: 39px;
    box-sizing: border-box;
    padding: 9px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
    color: #0f172a;
    font: inherit;
    font-size: 13px;
    outline: none;
}

.vendor-modal-field textarea {
    min-height: 65px;
    resize: vertical;
}

.vendor-modal-field input:focus,
.vendor-modal-field select:focus,
.vendor-modal-field textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
}

.vendor-service-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 9px;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.vendor-service-options label {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    color: #475569;
    font-size: 12px;
    font-weight: 500;
}

.vendor-service-options input {
    accent-color: #2563eb;
}

.vendor-modal-error {
    display: block;
    min-height: 0;
    margin-top: 5px;
    color: #dc2626;
    font-size: 11px;
    font-weight: 600;
}

.vendor-modal-alert {
    margin-bottom: 15px;
    padding: 11px 13px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 12px;
}

.vendor-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
    margin-top: 22px;
    padding-top: 17px;
    border-top: 1px solid #e2e8f0;
}

.vendor-modal-cancel,
.vendor-modal-save {
    min-height: 39px;
    padding: 0 16px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.vendor-modal-cancel {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
}

.vendor-modal-save {
    border: 1px solid #2563eb;
    background: #2563eb;
    color: #ffffff;
}

.vendor-modal-save:disabled {
    opacity: .6;
    cursor: not-allowed;
}

/* =========================
   RESPONSIVE
========================= */

@media (max-width: 1000px) {
    .maintenance-cost-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {

    .maintenance-form-page {
        padding: 0 4px 25px;
    }

    .maintenance-form-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .maintenance-cancel-top {
        display: none;
    }

    .maintenance-form-header h1 {
        font-size: 23px;
    }

    .maintenance-form-card {
        padding: 17px;
        border-radius: 14px;
    }

    .maintenance-form-grid,
    .maintenance-cost-grid {
        grid-template-columns: 1fr;
    }

    .maintenance-form-card-header {
        flex-direction: column;
        gap: 8px;
    }

    .maintenance-form-actions {
        justify-content: stretch;
    }

    .maintenance-cancel-btn,
    .maintenance-save-btn {
        flex: 1;
    }

    .vendor-modal-grid {
        grid-template-columns: 1fr;
    }

    .vendor-modal-field-full {
        grid-column: auto;
    }

    .vendor-service-options {
        grid-template-columns: 1fr;
    }

    .vendor-modal-body {
        padding: 16px;
    }
}

/* =========================
   SMALL MOBILE
========================= */

@media (max-width: 420px) {

    .maintenance-form-actions {
        flex-direction: column;
    }

    .maintenance-cancel-btn,
    .maintenance-save-btn {
        width: 100%;
    }
}

</style>
<script>
document.addEventListener('DOMContentLoaded', function () {

    /* =========================
       REPAIR TYPE MULTI SELECT
    ========================== */

    const selectBox = document.getElementById('repairTypeSelect');
    const trigger = document.getElementById('repairTypeTrigger');
    const text = document.getElementById('repairTypeText');
    const selectedBox = document.getElementById('repairTypeSelected');

    if (selectBox && trigger && text && selectedBox) {

        const checkboxes = selectBox.querySelectorAll(
            'input[name="repair_type[]"]'
        );

        function updateRepairTypes() {

            const selected = [];

            checkboxes.forEach(function (checkbox) {
                if (checkbox.checked) {
                    selected.push(checkbox.value);
                }
            });

            if (selected.length === 0) {
                text.textContent = 'Select Repair Types';
            } else {
                text.textContent =
                    selected.length +
                    ' Repair Type' +
                    (selected.length > 1 ? 's' : '') +
                    ' Selected';
            }

            selectedBox.innerHTML = '';

            selected.forEach(function (type) {

                const chip = document.createElement('span');
                chip.className = 'repair-type-chip';

                const label = document.createElement('span');
                label.textContent = type;

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.dataset.type = type;
                removeButton.textContent = '×';

                chip.appendChild(label);
                chip.appendChild(removeButton);

                selectedBox.appendChild(chip);
            });
        }

        trigger.addEventListener('click', function () {
            selectBox.classList.toggle('open');
        });

        checkboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', updateRepairTypes);
        });

        selectedBox.addEventListener('click', function (event) {

            if (event.target.tagName.toLowerCase() === 'button') {

                const type = event.target.dataset.type;

                checkboxes.forEach(function (checkbox) {
                    if (checkbox.value === type) {
                        checkbox.checked = false;
                    }
                });

                updateRepairTypes();
            }
        });

        document.addEventListener('click', function (event) {

            if (!selectBox.contains(event.target)) {
                selectBox.classList.remove('open');
            }
        });

        updateRepairTypes();
    }


    /* =========================
       TOTAL COST CALCULATION
    ========================== */

    const partsCost = document.getElementById('parts_cost');
    const labourCost = document.getElementById('labour_cost');
    const otherCost = document.getElementById('other_cost');
    const totalCost = document.getElementById('total_cost');

    function calculateTotalCost() {

        const parts = parseFloat(partsCost?.value) || 0;
        const labour = parseFloat(labourCost?.value) || 0;
        const other = parseFloat(otherCost?.value) || 0;

        const total = parts + labour + other;

        if (totalCost) {
            totalCost.value = total.toFixed(2);
        }
    }

    if (partsCost) {
        partsCost.addEventListener('input', calculateTotalCost);
    }

    if (labourCost) {
        labourCost.addEventListener('input', calculateTotalCost);
    }

    if (otherCost) {
        otherCost.addEventListener('input', calculateTotalCost);
    }

    calculateTotalCost();


    /* =========================
       OUT OF SERVICE DATE CHECK
    ========================== */

    const serviceStart = document.getElementById('out_of_service_start');
    const serviceEnd = document.getElementById('out_of_service_end');

    if (serviceStart && serviceEnd) {

        serviceStart.addEventListener('change', function () {

            if (serviceStart.value) {
                serviceEnd.min = serviceStart.value;
            }

            if (
                serviceEnd.value &&
                serviceStart.value &&
                serviceEnd.value < serviceStart.value
            ) {
                serviceEnd.value = '';
            }
        });
    }


    /* =========================
       VENDOR SEARCH & SELECTION
    ========================== */

    const vendorSelect = document.getElementById('vendor_id');
    const vendorSearch = document.getElementById('vendorSearch');
    const workshopInput = document.getElementById('workshop');

    function updateWorkshopFromVendor() {

        if (!vendorSelect || !workshopInput) {
            return;
        }

        const selectedOption =
            vendorSelect.options[vendorSelect.selectedIndex];

        if (selectedOption && selectedOption.value) {
            workshopInput.value =
                selectedOption.dataset.vendorName || '';
        } else {
            workshopInput.value = '';
        }
    }

    if (vendorSelect) {
        vendorSelect.addEventListener('change', updateWorkshopFromVendor);

        // Restore workshop value for an old selected vendor.
        if (vendorSelect.value) {
            updateWorkshopFromVendor();
        }
    }

    if (vendorSearch && vendorSelect) {

        vendorSearch.addEventListener('input', function () {

            const searchValue = this.value.trim().toLowerCase();

            Array.from(vendorSelect.options).forEach(function (option, index) {

                if (index === 0) {
                    option.hidden = false;
                    return;
                }

                const optionText = option.textContent.toLowerCase();

                option.hidden = !optionText.includes(searchValue);
            });
        });

        vendorSearch.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });
    }


    /* =========================
       VENDOR MODAL OPEN / CLOSE
    ========================== */

    const vendorModal = document.getElementById('vendorModal');
    const openVendorModal = document.getElementById('openVendorModal');
    const closeVendorModal = document.getElementById('closeVendorModal');
    const cancelVendorModal = document.getElementById('cancelVendorModal');

    const quickVendorForm = document.getElementById('quickVendorForm');
    const saveQuickVendor = document.getElementById('saveQuickVendor');
    const vendorModalAlert = document.getElementById('vendorModalAlert');

    function showVendorModal() {

        if (!vendorModal) {
            return;
        }

        vendorModal.classList.add('show');
        document.body.style.overflow = 'hidden';

        document.getElementById('quick_vendor_name')?.focus();
    }

    function hideVendorModal() {

        if (!vendorModal) {
            return;
        }

        vendorModal.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (openVendorModal) {
        openVendorModal.addEventListener('click', showVendorModal);
    }

    if (closeVendorModal) {
        closeVendorModal.addEventListener('click', hideVendorModal);
    }

    if (cancelVendorModal) {
        cancelVendorModal.addEventListener('click', hideVendorModal);
    }

    if (vendorModal) {

        vendorModal.addEventListener('click', function (event) {

            if (event.target === vendorModal) {
                hideVendorModal();
            }
        });
    }

    document.addEventListener('keydown', function (event) {

        if (
            event.key === 'Escape' &&
            vendorModal?.classList.contains('show')
        ) {
            hideVendorModal();
        }
    });


    /* =========================
       VENDOR MODAL VALIDATION UI
    ========================== */

    function clearVendorErrors() {

        if (!quickVendorForm) {
            return;
        }

        quickVendorForm
            .querySelectorAll('.vendor-modal-error')
            .forEach(function (element) {
                element.textContent = '';
            });

        quickVendorForm
            .querySelectorAll('[aria-invalid="true"]')
            .forEach(function (element) {
                element.removeAttribute('aria-invalid');
            });

        if (vendorModalAlert) {
            vendorModalAlert.style.display = 'none';
            vendorModalAlert.textContent = '';
        }
    }

    function showVendorErrors(errors) {

        if (!quickVendorForm) {
            return;
        }

        Object.keys(errors).forEach(function (field) {

            const errorElement = quickVendorForm.querySelector(
                '[data-error="' + field + '"]'
            );

            if (errorElement) {
                errorElement.textContent = errors[field][0];
            }

            const inputElement = quickVendorForm.querySelector(
                '[name="' + field + '"], [name="' + field + '[]"]'
            );

            if (inputElement) {
                inputElement.setAttribute('aria-invalid', 'true');
            }
        });

        if (vendorModalAlert) {
            vendorModalAlert.textContent =
                'Please correct the highlighted vendor information.';

            vendorModalAlert.style.display = 'block';
        }
    }

    if (quickVendorForm) {
        quickVendorForm.addEventListener('input', clearVendorErrors);
        quickVendorForm.addEventListener('change', clearVendorErrors);
    }


    /* =========================
       SAVE NEW VENDOR VIA AJAX
    ========================== */

    if (quickVendorForm) {

        quickVendorForm.addEventListener('submit', async function (event) {

            event.preventDefault();

            clearVendorErrors();

            if (!quickVendorForm.reportValidity()) {
                return;
            }

            const formData = new FormData(quickVendorForm);

            const csrfMeta = document.querySelector(
                'meta[name="csrf-token"]'
            );

            const csrfInput = document.querySelector(
                '#maintenanceForm input[name="_token"]'
            );

            const csrfToken = csrfMeta?.content || csrfInput?.value;

            if (!csrfToken) {

                if (vendorModalAlert) {
                    vendorModalAlert.textContent =
                        'Security token not found. Please refresh the page and try again.';

                    vendorModalAlert.style.display = 'block';
                }

                return;
            }

            saveQuickVendor.disabled = true;
            saveQuickVendor.textContent = 'Saving...';

            try {

                const response = await fetch(
                    @json(route('vendors.quick-store')),
                    {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: formData
                    }
                );

                const result = await response.json();

                if (!response.ok) {

                    if (response.status === 422 && result.errors) {
                        showVendorErrors(result.errors);
                    } else if (vendorModalAlert) {

                        vendorModalAlert.textContent =
                            result.message ||
                            'Unable to save vendor. Please try again.';

                        vendorModalAlert.style.display = 'block';
                    }

                    return;
                }

                const newVendor = result.vendor;

                if (!newVendor || !newVendor.id) {
                    throw new Error(
                        'Vendor was saved, but its details were not returned.'
                    );
                }

                /*
                 * Add newly created vendor to dropdown.
                 */

                const option = document.createElement('option');

                option.value = newVendor.id;

                option.textContent =
                    newVendor.vendor_name +
                    ' — ' +
                    newVendor.company_name;

                option.dataset.vendorName = newVendor.vendor_name;
                option.dataset.companyName = newVendor.company_name;

                vendorSelect.appendChild(option);

                /*
                 * Automatically select new vendor.
                 */

                vendorSelect.value = newVendor.id;

                if (vendorSearch) {
                    vendorSearch.value = '';
                }

                Array.from(vendorSelect.options).forEach(function (item) {
                    item.hidden = false;
                });

                updateWorkshopFromVendor();

                /*
                 * Reset and close modal.
                 */

                quickVendorForm.reset();

                clearVendorErrors();

                hideVendorModal();

                alert('Vendor Added Successfully!');

            } catch (error) {

                if (vendorModalAlert) {
                    vendorModalAlert.textContent =
                        error.message ||
                        'Something went wrong while saving the vendor.';

                    vendorModalAlert.style.display = 'block';
                }

            } finally {

                saveQuickVendor.disabled = false;
                saveQuickVendor.textContent = 'Save Vendor';
            }
        });
    }

});

</script>

@endsection