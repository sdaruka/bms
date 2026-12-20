@auth
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.Echo) {
            window.Echo.private('App.Models.User.{{ Auth::user()->id }}')
                .listen('NewNotification', (e) => {
                    console.log('New notification received:', e.notification);
                    
                    // Refresh the notification dropdown if the function exists
                    if (typeof window.fetchNotifications === 'function') {
                        window.fetchNotifications();
                    }
                    
                    // Show browser notification if permission granted
                    if (Notification.permission === 'granted') {
                        new Notification(e.notification.title || 'New Notification', {
                            body: e.notification.message,
                            icon: '{{ asset("images/logo.png") }}',
                            badge: '{{ asset("images/logo.png") }}'
                        });
                    }
                });
        } else {
            console.warn('Laravel Echo not available.');
        }

        // requestPermissionAndGetToken();
    });
</script>
@endauth