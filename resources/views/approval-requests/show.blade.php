@extends('layouts.app')

@section('content')

<style>
    .approval-page {
        max-width: 1100px;
        margin: 0 auto;
        padding-bottom: 30px;
    }

    .approval-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 25px;
    }

    .approval-title {
        color: #172b4d;
        font-size: 27px;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .approval-subtitle {
        color: #718096;
        font-size: 14px;
        margin: 0;
    }

    .approval-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0 17px;
        border: 1px solid #dbe3ed;
        border-radius: 8px;
        color: #475569;
        background: white;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }

    .approval-back:hover {
        background: #f1f5f9;
        color: #172b4d;
    }

    .approval-card {
        background: #fff;
        border: 1px solid #e5eaf1;
        border-radius: 14px;
        padding: 25px;
        margin-bottom: 22px;
        box-shadow: 0 4px 15px rgba(18, 38, 63, .05);
    }

    .approval-card-title {
        color: #172b4d;
        font-size: 17px;
        font-weight: 800;
        margin: 0 0 22px;
    }

    .approval-details-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .approval-detail {
        padding: 14px 16px;
        background: #f8fafc;
        border: 1px solid #edf1f5;
        border-radius: 9px;
        min-width: 0;
    }

    .approval-detail-label {
        display: block;
        color: #718096;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .4px;
        margin-bottom: 7px;
    }

    .approval-detail-value {
        color: #26364b;
        font-size: 14px;
        font-weight: 600;
        overflow-wrap: anywhere;
        margin: 0;
    }

    .approval-status {
        display: inline-flex;
        align-items: center;
        padding: 6px 13px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 800;
    }

    .status-pending {
        background: #fff4d6;
        color: #946200;
    }

    .status-approved {
        background: #dcfce7;
        color: #166534;
    }

    .status-rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-returned {
        background: #ffedd5;
        color: #9a3412;
    }

    .approval-reason {
        margin-top: 20px;
        padding: 17px 18px;
        background: #f8fafc;
        border-left: 4px solid #087cff;
        border-radius: 8px;
    }

    .approval-reason p {
        color: #334155;
        font-size: 14px;
        line-height: 1.7;
        margin: 7px 0 0;
        white-space: pre-line;
    }

    .changes-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .changes-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 570px;
    }

    .changes-table th,
    .changes-table td {
        padding: 13px 15px;
        border: 1px solid #e5eaf1;
        text-align: left;
        font-size: 13px;
        vertical-align: top;
    }

    .changes-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 800;
    }

    .changes-table td {
        color: #475569;
        overflow-wrap: anywhere;
    }

    .old-value {
        color: #64748b;
    }

    .new-value {
        color: #166534;
        font-weight: 700;
    }

    .pod-preview {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .pod-preview img {
        display: block;
        max-width: 220px;
        max-height: 160px;
        object-fit: contain;
        padding: 4px;
        background: #fff;
        border: 1px solid #e5eaf1;
        border-radius: 8px;
    }

    .pod-preview a {
        color: #087cff;
        font-size: 12px;
        text-decoration: underline;
    }

    .pod-missing {
        color: #dc3545;
        font-size: 12px;
        font-weight: 700;
    }

    .approval-review-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .review-panel {
        border: 1px solid #e5eaf1;
        border-radius: 12px;
        padding: 20px;
        background: #fff;
    }

    .review-panel.approve-panel {
        border-top: 4px solid #16a34a;
    }

    .review-panel.reject-panel {
        border-top: 4px solid #dc3545;
    }

    .review-panel h5 {
        color: #172b4d;
        font-size: 16px;
        font-weight: 800;
        margin: 0 0 8px;
    }

    .review-description {
        color: #718096;
        font-size: 12px;
        margin-bottom: 17px;
    }

    .review-label {
        display: block;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .review-textarea {
        width: 100%;
        min-height: 115px;
        padding: 11px 13px;
        border: 1px solid #d9e1eb;
        border-radius: 8px;
        font-size: 13px;
        color: #26364b;
        resize: vertical;
        outline: none;
        margin-bottom: 15px;
    }

    .review-textarea:focus {
        border-color: #087cff;
        box-shadow: 0 0 0 3px rgba(8, 124, 255, .10);
    }

    .review-btn {
        width: 100%;
        min-height: 43px;
        border: none;
        border-radius: 8px;
        color: white;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        transition: .2s;
    }

    .approve-btn {
        background: #16a34a;
    }

    .approve-btn:hover {
        background: #15803d;
    }

    .reject-btn {
        background: #dc3545;
    }

    .reject-btn:hover {
        background: #bb2d3b;
    }

    .reviewed-note {
        margin-top: 20px;
        padding: 15px 17px;
        background: #f8fafc;
        border: 1px solid #e5eaf1;
        border-radius: 9px;
    }

    .reviewed-note p {
        margin: 7px 0 0;
        color: #475569;
        font-size: 13px;
    }

    @media (max-width: 700px) {
        .approval-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .approval-details-grid,
        .approval-review-grid {
            grid-template-columns: 1fr;
        }

        .approval-card {
            padding: 18px;
        }

        .approval-title {
            font-size: 23px;
        }

        .approval-back {
            width: 100%;
        }
    }
</style>

<div class="approval-page">

    <div class="approval-header">
        <div>
            <h3 class="approval-title">Approval Request Details</h3>
            <p class="approval-subtitle">
                Review the submitted request and record your decision.
            </p>
        </div>

        <a href="{{ route('approval-requests.index') }}"
           class="approval-back">
            ← Back to Requests
        </a>
    </div>

    <div class="approval-card">

        <h5 class="approval-card-title">Request Information</h5>

        <div class="approval-details-grid">

            <div class="approval-detail">
                <span class="approval-detail-label">Request Type</span>
                <p class="approval-detail-value">
                    {{ $approvalRequest->request_type }}
                </p>
            </div>

            <div class="approval-detail">
                <span class="approval-detail-label">Current Status</span>
                <p class="approval-detail-value">
                    @if($approvalRequest->status === 'Pending')
                        <span class="approval-status status-pending">Pending</span>
                    @elseif($approvalRequest->status === 'Approved')
                        <span class="approval-status status-approved">Approved</span>
                    @elseif($approvalRequest->status === 'Returned for Correction')
                        <span class="approval-status status-returned">
                            Returned for Correction
                        </span>
                    @else
                        <span class="approval-status status-rejected">Rejected</span>
                    @endif
                </p>
            </div>

            <div class="approval-detail">
                <span class="approval-detail-label">Requested By</span>
                <p class="approval-detail-value">
                    {{ $approvalRequest->requester?->name ?? 'N/A' }}
                </p>
            </div>

            <div class="approval-detail">
                <span class="approval-detail-label">Request Date</span>
                <p class="approval-detail-value">
                    {{ $approvalRequest->created_at?->format('d M Y, h:i A') }}
                </p>
            </div>

            <div class="approval-detail">
                <span class="approval-detail-label">Reviewed By</span>
                <p class="approval-detail-value">
                    {{ $approvalRequest->reviewer?->name ?? 'Not reviewed yet' }}
                </p>
            </div>

            <div class="approval-detail">
                <span class="approval-detail-label">Reviewed At</span>
                <p class="approval-detail-value">
                    {{ $approvalRequest->reviewed_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

        </div>

        <div class="approval-reason">
            <span class="approval-detail-label">Request Reason</span>
            <p>{{ $approvalRequest->reason ?: 'No reason provided.' }}</p>
        </div>

        @if($approvalRequest->review_notes)
            <div class="reviewed-note">
                <span class="approval-detail-label">Review Notes</span>
                <p>{{ $approvalRequest->review_notes }}</p>
            </div>
        @endif

    </div>

    {{-- PROPOSED CHANGES --}}
    @if(is_array($approvalRequest->changes) && count($approvalRequest->changes))

        @php
            $changeLabels = [
                'client_id' => 'Client Name',
                'vehicle_id' => 'Vehicle Plate Number',
                'driver_id' => 'Driver Name',
                'start_date' => 'Start Date',
                'end_date' => 'End Date',
                'rate' => 'Rate',
                'rate_basis' => 'Rate Basis',
                'fuel_rule' => 'Fuel Rule',
                'status' => 'Status',
                'remarks' => 'Remarks',
                'pickup_location' => 'Pickup Location',
                'drop_location' => 'Drop Location',
                'loading_date' => 'Loading Date',
                'delivery_date' => 'Delivery Date',
                'freight_amount' => 'Freight Amount',
                'notes' => 'Notes',
                'leave_type' => 'Leave Type',
                'approval_notes' => 'Approval Notes',
                'replacement_driver_id' => 'Replacement Driver Name',
                'approval_status' => 'Approval Status',
                'trip_start' => 'Trip Start',
                'trip_end' => 'Trip End',
                'pod_file' => 'Proof of Delivery (POD)',
                'document_type' => 'Document Type',
                'document_number' => 'Document Number',
                'issue_date' => 'Issue Date',
                'expiry_date' => 'Expiry Date',
                'related_type' => 'Related Type',
                'related_id' => 'Related ID',
            ];
        @endphp

        <div class="approval-card">

            <h5 class="approval-card-title">Proposed Changes</h5>

            <p class="approval-subtitle" style="margin-bottom:18px;">
                Compare the existing values with the values requested for approval.
            </p>

            <div class="changes-table-wrapper">
                <table class="changes-table">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Current Value</th>
                            <th>Requested Value</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($approvalRequest->changes as $field => $newValue)

                            @php
                                $oldValue = $approvalRequest->requestable
                                    ? $approvalRequest->requestable->{$field}
                                    : null;

                                $displayOld = is_null($oldValue) || $oldValue === ''
                                    ? '—'
                                    : (is_scalar($oldValue) ? (string) $oldValue : json_encode($oldValue));

                                $displayNew = is_null($newValue) || $newValue === ''
                                    ? '—'
                                    : (is_scalar($newValue) ? (string) $newValue : json_encode($newValue));

                                if ($field === 'client_id') {
                                    $oldRecord = $oldValue
                                        ? \App\Models\Client::find($oldValue)
                                        : null;

                                    $newRecord = $newValue
                                        ? \App\Models\Client::find($newValue)
                                        : null;

                                    $displayOld = $oldRecord?->client_name ?? '—';
                                    $displayNew = $newRecord?->client_name ?? '—';
                                }

                                if ($field === 'vehicle_id') {
                                    $oldRecord = $oldValue
                                        ? \App\Models\Vehicle::find($oldValue)
                                        : null;

                                    $newRecord = $newValue
                                        ? \App\Models\Vehicle::find($newValue)
                                        : null;

                                    $displayOld = $oldRecord?->plate_number ?? '—';
                                    $displayNew = $newRecord?->plate_number ?? '—';
                                }

                                if (in_array($field, ['driver_id', 'replacement_driver_id'])) {
                                    $oldRecord = $oldValue
                                        ? \App\Models\Driver::find($oldValue)
                                        : null;

                                    $newRecord = $newValue
                                        ? \App\Models\Driver::find($newValue)
                                        : null;

                                    $displayOld = $oldRecord?->driver_name ?? '—';
                                    $displayNew = $newRecord?->driver_name ?? '—';
                                }

                                if (in_array($field, [
                                    'start_date',
                                    'end_date',
                                    'loading_date',
                                    'delivery_date',
                                    'issue_date',
                                    'expiry_date',
                                    'trip_start',
                                    'trip_end',
                                ])) {
                                    $dateOnlyFields = [
                                        'start_date',
                                        'end_date',
                                        'issue_date',
                                        'expiry_date',
                                    ];

                                    $format = in_array($field, $dateOnlyFields)
                                        ? 'd M Y'
                                        : 'd M Y h:i A';

                                    $displayOld = $oldValue
                                        ? \Illuminate\Support\Carbon::parse($oldValue)->format($format)
                                        : '—';

                                    $displayNew = $newValue
                                        ? \Illuminate\Support\Carbon::parse($newValue)->format($format)
                                        : '—';
                                }
                            @endphp

                            <tr>
                                <td>
                                    <strong>
                                        {{ $changeLabels[$field] ?? \Illuminate\Support\Str::headline($field) }}
                                    </strong>
                                </td>

                                <td class="old-value">
                                    {{ $displayOld }}
                                </td>
                                <td class="new-value">

                                    @if($field === 'pod_file' && is_string($newValue) && $newValue !== '')

                                        @php
                                            $podExists = \Illuminate\Support\Facades\Storage::disk('public')
                                                ->exists($newValue);

                                            $podUrl = $podExists
                                                ? \Illuminate\Support\Facades\Storage::disk('public')->url($newValue)
                                                : null;

                                            $podExtension = strtolower(
                                                pathinfo($newValue, PATHINFO_EXTENSION)
                                            );

                                            $isPodImage = in_array(
                                                $podExtension,
                                                ['jpg', 'jpeg', 'png', 'webp'],
                                                true
                                            );

                                            $isPodPdf = $podExtension === 'pdf';
                                        @endphp

                                        @if($podExists)

                                            <div class="pod-preview">

                                                @if($isPodImage)
                                                    <a href="{{ $podUrl }}" target="_blank" rel="noopener noreferrer">
                                                        <img
                                                            src="{{ $podUrl }}"
                                                            alt="Proof of Delivery"
                                                        >
                                                    </a>
                                                @elseif($isPodPdf)
                                                    <a href="{{ $podUrl }}" target="_blank" rel="noopener noreferrer">
                                                        View POD PDF
                                                    </a>
                                                @endif

                                                <a href="{{ $podUrl }}" target="_blank" rel="noopener noreferrer">
                                                    Open / View POD File
                                                </a>

                                                <a href="{{ $podUrl }}" download>
                                                    Download POD
                                                </a>

                                            </div>

                                        @else

                                            <div class="pod-missing">
                                                POD file not found in public storage.
                                            </div>

                                            <div style="font-size:11px;color:#64748b;margin-top:5px;">
                                                {{ $newValue }}
                                            </div>

                                        @endif

                                    @else

                                        {{ $displayNew }}

                                    @endif

                                </td>
                            </tr>

                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>

    @endif

    {{-- REVIEW DECISION --}}
    @if($approvalRequest->status === 'Pending')

        <div class="approval-card">

            <h5 class="approval-card-title">Review Decision</h5>

            <div class="approval-review-grid">

                {{-- APPROVE --}}
                <div class="review-panel approve-panel">

                    <h5>Approve Request</h5>

                    <p class="review-description">
                        Approve this request and authorize the submitted transaction.
                    </p>

                    <form method="POST"
                          action="{{ route('approval-requests.approve', $approvalRequest->id) }}">

                        @csrf
                        @method('PATCH')

                        <label class="review-label">
                            Approval Notes (Optional)
                        </label>

                        <textarea
                            name="review_notes"
                            class="review-textarea"
                            maxlength="2000"
                            placeholder="Enter approval remarks..."
                        >{{ old('review_notes') }}</textarea>

                        <button type="submit"
                                class="review-btn approve-btn"
                                onclick="return confirm('Are you sure you want to approve this request?')">
                            ✓ Approve Request
                        </button>

                    </form>

                </div>

                {{-- REJECT / RETURN --}}
                <div class="review-panel reject-panel">

                    <h5>Reject Request</h5>

                    <p class="review-description">
                        Return this request to the requester with a reason for correction.
                    </p>

                    <form method="POST"
                          action="{{ route('approval-requests.reject', $approvalRequest->id) }}">

                        @csrf
                        @method('PATCH')

                        <label class="review-label">
                            Rejection / Correction Reason
                            <span style="color:#dc3545;">*</span>
                        </label>

                        <textarea
                            name="review_notes"
                            class="review-textarea"
                            maxlength="2000"
                            required
                            placeholder="Explain what needs to be corrected..."
                        >{{ old('review_notes') }}</textarea>

                        <button type="submit"
                                class="review-btn reject-btn"
                                onclick="return confirm('Are you sure you want to return this request?')">
                            ✕ Return for Correction
                        </button>

                    </form>

                </div>

            </div>

        </div>

    @endif

    {{-- APPROVAL HISTORY --}}
    <div class="approval-card">

        <h5 class="approval-card-title">Approval History</h5>

        @forelse($approvalRequest->histories as $history)

            <div style="
                padding: 16px;
                border: 1px solid #e5eaf1;
                border-radius: 10px;
                margin-bottom: 12px;
                background: #f8fafc;
            ">

                <div style="
                    display: flex;
                    justify-content: space-between;
                    flex-wrap: wrap;
                    gap: 10px;
                ">
                    <strong style="color:#172b4d;">
                        {{ $history->action }}
                    </strong>

                    <span style="color:#718096;font-size:12px;">
                        {{ $history->created_at?->format('d M Y, h:i A') }}
                    </span>
                </div>

                <p style="margin:8px 0;color:#475569;font-size:13px;">
                    <strong>Action By:</strong>
                    {{ $history->actor?->name ?? 'User no longer available' }}
                </p>

                @if($history->previous_status || $history->new_status)
                    <p style="margin:5px 0;color:#475569;font-size:13px;">
                        <strong>Status:</strong>
                        {{ $history->previous_status ?? '—' }}
                        →
                        {{ $history->new_status ?? '—' }}
                    </p>
                @endif

                @if($history->notes)
                    <p style="margin:8px 0 0;color:#475569;font-size:13px;">
                        <strong>Remarks:</strong>
                        {{ $history->notes }}
                    </p>
                @endif

            </div>

        @empty

            <p style="color:#94a3b8;font-size:13px;">
                No approval history available yet.
            </p>

        @endforelse

    </div>

</div>

@endsection