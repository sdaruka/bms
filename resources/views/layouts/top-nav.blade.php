<style>
    .fl {
        text-decoration: underline;

    }
</style>
<nav role="navigation" aria-label="Main topbar" class="navbar navbar-dark bg-dark text-white px-3">
    <div class="d-flex align-items-center w-100 justify-content-between">
        {{-- Sidebar + Logo + Branding --}}
        <div class="d-flex align-items-center gap-2">
            @php
                $activeCompany = auth()->user()->company;
                $systemName = $activeCompany ? $activeCompany->name : 'Bhumis Tailor Management System';
                $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
            @endphp
            <button class="btn btn-outline-light d-md-none me-2" @click="toggle()" aria-label="Open menu">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <img src="{{ $systemLogo }}" alt="Logo" style="height: 32px;" class="me-2">
            <span class="fw-semibold d-none d-md-inline me-3">{{ $systemName }}</span>

            @if(auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                {{-- Shortcut Buttons --}}
                <div class="d-none d-lg-flex gap-1">
                    <a href="{{ route('financial.receipts.create') }}" class="btn btn-sm btn-success"
                        title="New Receipt (Alt+R)">
                        <i class="fas fa-plus-circle"></i> <span class="fl">R</span>CT
                    </a>
                    <a href="{{ route('financial.payments.create') }}" class="btn btn-sm btn-warning text-dark"
                        title="New Payment (Alt+P)">
                        <i class="fas fa-minus-circle"></i> <span class="fl">P</span>MT
                    </a>
                    <a href="{{ route('financial.journal_entries.create') }}" class="btn btn-sm btn-info"
                        title="New Journal (Alt+J)">
                        <i class="fas fa-book"></i> <span class="fl">J</span>RNL
                    </a>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                        data-bs-target="#quickAccountModal" title="New Account (Alt+A / Ctrl+C)">
                        <i class="fas fa-user-plus"></i> <span class="fl">A</span>CC
                    </button>
                </div>
            @endif
        </div>

        {{-- Notification Bell with Dropdown --}}
        <div class="d-flex align-items-center">
            <div class="d-flex align-items-center me-2">
                <div id="connectivity-status-top" class="badge rounded-pill bg-success">
                    <i class="fa fa-circle me-1"></i> Online
                </div>
                <button id="sync-all-btn" onclick="triggerFullSync()" class="btn btn-sm btn-outline-info ms-2"
                    title="Sync All Data for Offline Use">
                    <i class="fas fa-cloud-download-alt"></i>
                    <span id="sync-spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
                <button onclick="clearPWACache()" class="btn btn-sm btn-outline-light ms-2"
                    title="Clear Cache & Refresh">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
            <div class="dropdown px-3">
                <a class="btn btn-link text-white position-relative" href="#" role="button" id="notificationDropdown"
                    aria-expanded="false">
                    <i class="fas fa-bell fs-5"></i>
                    <span class="position-absolute top-0 mt-2 start-8 translate-middle badge rounded-pill bg-danger 
                    @if(empty($notificationCount) || $notificationCount <= 0) d-none @endif"
                        id="notificationCountBadge">
                        {{ $notificationCount ?? 0 }}
                        <span class="visually-hidden">unread notifications</span>
                    </span>
                </a>

                <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="notificationDropdown"
                    style="min-width: 280px;" id="notificationList">
                    <li>
                        <div class="d-flex align-items-center me-3">
                            <span id="connectivity-status" class="badge bg-success">
                                <i class="fa fa-circle me-1"></i> Online
                            </span>
                        </div>
                        <div class="dropdown-item text-muted text-center" id="noNotificationsMessage">No new
                            notifications</div>
                    </li>
                </ul>
            </div>
        </div>
</nav>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const notificationDropdownButton = document.getElementById('notificationDropdown');
        const notificationList = document.getElementById('notificationList');
        const notificationCountBadge = document.getElementById('notificationCountBadge');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const notificationDropdown = new bootstrap.Dropdown(notificationDropdownButton);

        // Toggle dropdown manually
        notificationDropdownButton.addEventListener('click', function (event) {
            event.preventDefault();
            notificationDropdown.toggle();
        });

        // 🔄 Fetch notifications from server (make it globally accessible)
        window.fetchNotifications = async function () {
            try {
                const response = await fetch('{{ route("notifications.api.get") }}', {
                    credentials: 'same-origin'
                });
                const notifications = await response.json();

                updateBadge(notifications);
                renderNotificationList(notifications);
            } catch (error) {
                console.error('Failed to fetch notifications:', error);
            }
        };

        // 🛎️ Update badge count
        function updateBadge(notifications) {
            const unreadCount = notifications.filter(n => !n.is_read).length;
            if (unreadCount > 0) {
                notificationCountBadge.textContent = unreadCount;
                notificationCountBadge.classList.remove('d-none');
            } else {
                notificationCountBadge.textContent = '0';
                notificationCountBadge.classList.add('d-none');
            }
        }

        // 📋 Render dropdown list
        function renderNotificationList(notifications) {
            notificationList.innerHTML = '';

            if (notifications.length === 0) {
                notificationList.innerHTML = `
                <li><div class="dropdown-item text-muted text-center">No new notifications</div></li>
            `;
                return;
            }

            notifications.forEach(notification => {
                const isUnreadClass = notification.is_read ? '' : 'bg-light border-start border-3 border-primary';
                const listItem = document.createElement('li');
                listItem.innerHTML = `
                <a href="${notification.link}" class="dropdown-item ${isUnreadClass}" data-id="${notification.id}">
                    <div class="fw-semibold">${notification.title}</div>
                    <div class="text-muted small">${notification.message}</div>
                </a>
                <hr class="dropdown-divider">
            `;
                notificationList.appendChild(listItem);

                // 🟢 Mark as read on click
                const anchor = listItem.querySelector('a');
                anchor.addEventListener('click', async function () {
                    try {
                        await fetch(`{{ url('/notifications/mark-as-read') }}/${notification.id}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken
                            }
                        });

                        // Update UI immediately
                        anchor.classList.remove('bg-light', 'border-start', 'border-3', 'border-primary');
                        fetchNotifications(); // Refresh badge and list
                    } catch (error) {
                        console.error('Failed to mark notification as read:', error);
                    }
                });
            });

            // 🔗 View all link
            notificationList.insertAdjacentHTML('beforeend', `
            <li>
                <a href="{{ route('notifications') }}" class="dropdown-item text-center text-primary">View all</a>
            </li>
        `);
        }

        // 🔄 Auto-refresh every 30 seconds
        setInterval(fetchNotifications, 30000);

        // 🟢 Initial fetch when dropdown is opened
        notificationDropdownButton.addEventListener('show.bs.dropdown', fetchNotifications);

        // 🚀 Initial load
        fetchNotifications();
    });

    function clearPWACache() {
        if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage({ action: 'clearCache' });
            setTimeout(() => {
                window.location.reload(true);
            }, 500);
        } else {
            window.location.reload(true);
        }
    }

    async function triggerFullSync() {
        const btn = document.getElementById('sync-all-btn');
        const spinner = document.getElementById('sync-spinner');
        const icon = btn.querySelector('i');

        if (!navigator.onLine) {
            alert('You must be online to sync all data.');
            return;
        }

        try {
            btn.disabled = true;
            spinner.classList.remove('d-none');
            icon.classList.add('d-none');

            const result = await OfflineDB.syncAllData();
            if (result.success) {
                alert('Full sync completed successfully!');
            } else {
                alert('Sync failed: ' + result.error);
            }
        } catch (e) {
            console.error('Sync error:', e);
            alert('An unexpected error occurred during sync.');
        } finally {
            btn.disabled = false;
            spinner.classList.add('d-none');
            icon.classList.remove('d-none');
        }
    }
</script>
