@extends('layouts.main')

@section('title', 'System Logs')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h5 text-dark fw-bold mb-1"><i class="fa-solid fa-file-circle-info me-2"></i>System Logs</h1>
            <p class="text-muted small mb-0">Monitor application events and errors.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <select id="logFileSelect" class="form-select form-select-sm bg-dark text-white border-secondary" style="width: auto; max-width: 200px;">
                <option value="laravel.log" {{ $logFile ?? 'laravel.log' === 'laravel.log' ? 'selected' : '' }}>laravel.log</option>
            </select>
            <button id="clearLogsBtn" class="btn btn-outline-danger btn-sm px-3">
                <i class="fa-solid fa-trash me-1"></i> CLEAR
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="small text-muted fw-bold">FILTER:</span>
                <form method="GET" action="{{ route('super_admin.logs') }}" class="d-flex gap-2 flex-wrap align-items-center" id="levelFilterForm">
                    <button type="button" class="btn btn-outline-{{ $levelFilter === 'all' ? 'warning' : 'secondary' }} btn-sm level-btn px-3" data-level="all" onclick="setLevel(this, 'all')">ALL</button>
                    <button type="button" class="btn btn-outline-{{ $levelFilter === 'error' ? 'danger' : 'secondary' }} btn-sm level-btn px-3" data-level="error" onclick="setLevel(this, 'error')">ERROR</button>
                    <button type="button" class="btn btn-outline-{{ $levelFilter === 'warning' ? 'warning' : 'secondary' }} btn-sm level-btn px-3" data-level="warning" onclick="setLevel(this, 'warning')">WARNING</button>
                    <button type="button" class="btn btn-outline-{{ $levelFilter === 'info' ? 'info' : 'secondary' }} btn-sm level-btn px-3" data-level="info" onclick="setLevel(this, 'info')">INFO</button>
                    <button type="button" class="btn btn-outline-{{ $levelFilter === 'debug' ? 'primary' : 'secondary' }} btn-sm level-btn px-3" data-level="debug" onclick="setLevel(this, 'debug')">DEBUG</button>
                    <input type="hidden" name="level" id="levelInput" value="{{ $levelFilter }}">
                    @if ($search)
                        <input type="hidden" name="search" value="{{ $search }}">
                    @endif
                </form>
                <div class="ms-auto d-flex gap-2">
                    <input type="text" name="search" id="searchInput" value="{{ $search ?? '' }}" placeholder="Search logs..." class="form-control form-control-sm" style="max-width: 260px;">
                    <button type="submit" form="levelFilterForm" class="btn btn-primary btn-sm px-3"><i class="fa-solid fa-search me-1"></i></button>
                </div>
            </div>
        </div>
    </div>

    @if (empty($logs))
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">No logs found.</p>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 19%;">TIMESTAMP</th>
                            <th style="width: 12%;">LEVEL</th>
                            <th>MESSAGE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr class="log-row {{ strtolower($log['level']) }}">
                                <td>
                                    <div class="text-muted small">{{ $log['timestamp'] }}</div>
                                    <div class="text-muted smaller">{{ $log['env'] }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $badgeClass = [
                                        'error' => 'danger',
                                        'warning' => 'warning',
                                        'info' => 'info',
                                        'debug' => 'primary',
                                    ][strtolower($log['level'])] ?? 'secondary' }}">{{ $log['level'] }}</span>
                                </td>
                                <td>
                                    <div class="log-message">{{ $log['message'] }}</div>
                                    <a href="#" class="text-decoration-none view-trace" data-raw="{{ addslashes($log['raw']) }}" onclick="return showTrace(this);">
                                        <i class="fa-solid fa-eye text-primary me-1"></i> View Full Trace
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@endsection

<!-- Trace Modal -->
<div class="modal fade" id="traceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-file-code me-2"></i>Full Trace</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-dark text-light p-3">
                <pre id="traceContent" class="mb-0 small"></pre>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<style>
    .log-message {
        font-size: 0.82rem;
        word-break: break-all;
        white-space: pre-wrap;
        max-width: 100%;
    }
    .table td, .table th {
        font-size: 0.85rem;
        padding: 0.5rem 0.75rem;
        vertical-align: middle;
    }
    .badge {
        font-size: 0.75rem;
        white-space: nowrap;
    }
    .text-muted.smaller {
        font-size: 0.7rem;
    }
    .view-trace {
        font-size: 0.8rem;
    }
</style>
<script>
function setLevel(btn, level) {
    document.getElementById('levelInput').value = level;
    document.querySelectorAll('.level-btn').forEach(b => {
        b.classList.remove('btn-outline-danger', 'btn-outline-warning', 'btn-outline-info', 'btn-outline-primary', 'btn-outline-secondary');
        b.classList.add('btn-outline-secondary');
    });
    btn.classList.remove('btn-outline-secondary');
    const map = { 'all': 'warning', 'error': 'danger', 'warning': 'warning', 'info': 'info', 'debug': 'primary' };
    btn.classList.add('btn-outline-' + map[level]);
    document.getElementById('levelFilterForm').submit();
}

function showTrace(el) {
    const raw = el.getAttribute('data-raw');
    document.getElementById('traceContent').textContent = raw;
    new bootstrap.Modal(document.getElementById('traceModal')).show();
    return false;
}

document.getElementById('clearLogsBtn').addEventListener('click', function () {
    if (!confirm('Are you sure you want to clear all logs? This cannot be undone.')) {
        return;
    }
    fetch('{{ route('super_admin.logs.clear') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    }).then(async res => {
        if (res.ok) {
            location.reload();
        } else {
            alert('Failed to clear logs.');
        }
    }).catch(() => alert('Failed to clear logs.'));
});
</script>
@endpush