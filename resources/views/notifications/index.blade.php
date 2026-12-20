@extends('layouts.main')

@section('content')
<div class="container my-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-semibold">Notifications</h4>
        @if($notifications->count() > 0)
            <button id="markAllReadBtn" class="btn btn-outline-primary btn-sm">Mark All as Read</button>
        @endif
    </div>

    <!-- Success message container -->
    <div id="successMessage"></div>

    <div id="notificationsContainer">
        @forelse($notifications as $notification)
            <div class="card mb-3 shadow-sm border @if(!$notification->is_read) border-warning @endif" data-id="{{ $notification->id }}">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="fw-bold mb-1">{{ $notification->title }}</h6>
                        <p class="mb-2 text-muted">{{ $notification->message }}</p>
                        @if($notification->order_id)
                            <a href="{{ route('orders.show', $notification->order_id) }}" class="btn btn-sm btn-outline-warning">
                                View
                            </a>
                        @endif
                    </div>

                    <div class="text-end">
                        <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small><br>
                        @if(!$notification->is_read)
                            <a href="{{ route('notifications.read', $notification->id) }}" class="btn btn-sm btn-success mt-1">
                                Mark as Read
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-info">
                No notifications yet.
            </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $notifications->links('pagination::bootstrap-5') }}
    </div>

</div>
<script>
document.getElementById('markAllReadBtn').addEventListener('click', function() {
    fetch("{{ route('notifications.read_all') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({})
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Show success message
            const msgDiv = document.getElementById('successMessage');
            msgDiv.innerHTML = `<div class="alert alert-success alert-dismissible">${data.message}</div>`;

            // Hide or mark all notifications as read
            document.querySelectorAll('#notificationsContainer .card').forEach(card => {
                // Option 1: just remove the "unread" styling
                card.classList.remove('border-warning');

                // Option 2: hide notifications (if you want them gone)
                // card.style.display = 'none';

                // Optional: remove the "Mark as Read" button
                const markBtn = card.querySelector('a.btn-success');
                if(markBtn) markBtn.remove();
            });

            // Hide the "Mark All as Read" button
            document.getElementById('markAllReadBtn').style.display = 'none';
        }
    })
    .catch(err => console.error(err));
});
</script>

@endsection
