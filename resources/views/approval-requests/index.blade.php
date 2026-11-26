@extends('layouts.app')

@section('content')

<style>
    .approval-index-page {
        max-width: 1200px;
        margin: 0 auto;
        padding-bottom: 30px;
    }

    .approval-index-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .approval-index-title {
        color: #172b4d;
        font-size: 27px;
        font-weight: 800;
        margin-bottom: 6px;
    }

    .approval-index-subtitle {
        color: #718096;
        font-size: 14px;
        margin: 0;
    }

    .approval-index-card {
        background: #fff;
        border: 1px solid #e5eaf1;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(18, 38, 63, .05);
    }

    .approval-table-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .approval-table-heading h5 {
        color: #172b4d;
        font-size: 17px;
        font-weight: 800;
        margin: 0;
    }

    .approval-total {
        background: #eff6ff;
        color: #1d4ed8;
        padding: 7px 13px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }

    .approval-table-wrap {
        overflow-x: auto;
        width: 100%;
    }

    .approval-table {
        width: 100%;
        min-width: 850px;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
    }

    .approval-table thead th {
        background: #f4f7fb;
        color: #475569;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .4px;
        padding: 15px 13px;
        border-bottom: 1px solid #e5eaf1;
        white-space: nowrap;
    }

    .approval-table thead th:first-child {
        border-radius: 8px 0 0 0;
    }

    .approval-table thead th:last-child {
        border-radius: 0 8px 0 0;
    }

    .approval-table tbody td {
        color: #334155;
        font-size: 13px;
        padding: 16px 13px;
        border-bottom: 1px solid #edf1f5;
        vertical-align: middle;
    }

    .approval-table tbody tr:hover {
        background: #f9fbfe;
    }

    .approval-request-number {
        color: #64748b;
        font-weight: 700;
    }

    .approval-request-type {
        color: #172b4d;
        font-weight: 800;
    }

    .approval-requester {
        font-weight: 600;
    }

    .approval-date {
        color: #64748b;
        white-space: nowrap;
    }

    .approval-status {
        display: inline-flex;
        align-items: center;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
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

    .approval-view-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 85px;
        min-height: 34px;
        padding: 0 13px;
        background: #087cff;
        color: #fff !important;
        border-radius: 7px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 800;
        transition: .2s;
    }

    .approval-view-btn:hover {
        background: #0668d8;
    }

    .approval-empty {
        text-align: center;
        padding: 45px 15px !important;
        color: #94a3b8 !important;
    }

    .approval-empty strong {
        display: block;
        color: #475569;
        font-size: 15px;
        margin-bottom: 5px;
    }

    .approval-pagination {
        display: flex;
        justify-content: flex-end;
        margin-top: 22px;
    }

    @media (max-width: 700px) {
        .approval-index-header {
            align-items: flex-start;
        }

        .approval-index-title {
            font-size: 23px;
        }

        .approval-index-card {
            padding: 16px;
        }

        .approval-table-heading {
            align-items: flex-start;
        }
    }
</style>

<div class="approval-index-page">

    <div class="approval-index-header">
        <div>
            <h3 class="approval-index-title">Approval Requests</h3>
            <p class="approval-index-subtitle">
                Review and manage submitted approval requests.
            </p>
        </div>
    </div>

    <div class="approval-index-card">

        <div class="approval-table-heading">
            <h5>All Requests</h5>

            <span class="approval-total">
                Total: {{ $requests->total() }}
            </span>
        </div>

        <div class="approval-table-wrap">

            <table class="approval-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Request Type</th>
                        <th>Requested By</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <th>Reviewed By</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($requests as $request)

                        <tr>
                            <td class="approval-request-number">
                                {{ $requests->firstItem() + $loop->index }}
                            </td>

                            <td class="approval-request-type">
                                {{ $request->request_type }}
                            </td>

                            <td class="approval-requester">
                                {{ $request->requester?->name ?? 'N/A' }}
                            </td>

                            <td class="approval-date">
                                {{ $request->created_at?->format('d M Y, h:i A') }}
                            </td>

                            <td>
                                @if($request->status === 'Pending')
                                    <span class="approval-status status-pending">
                                        Pending
                                    </span>
                                @elseif($request->status === 'Approved')
                                    <span class="approval-status status-approved">
                                        Approved
                                    </span>
                                @else
                                    <span class="approval-status status-rejected">
                                        Rejected
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $request->reviewer?->name ?? '—' }}
                            </td>

                            <td>
                                <a href="{{ route('approval-requests.show', $request->id) }}"
                                   class="approval-view-btn">
                                    View Details
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="approval-empty">
                                <strong>No Approval Requests Found</strong>
                                Submitted requests will appear here.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($requests->hasPages())
            <div class="approval-pagination">
                {{ $requests->links() }}
            </div>
        @endif

    </div>

</div>

@endsection