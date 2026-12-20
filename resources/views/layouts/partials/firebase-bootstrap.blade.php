<script>
    window.firebaseClientConfig = {
        apiKey: "{{ env('FIREBASE_API_KEY') }}",
        authDomain: "{{ env('FIREBASE_AUTH_DOMAIN') }}",
        projectId: "{{ env('FIREBASE_PROJECT_ID') }}",
        storageBucket: "{{ env('FIREBASE_STORAGE_BUCKET') }}",
        messagingSenderId: "{{ env('FIREBASE_MESSAGING_SENDER_ID') }}",
        appId: "{{ env('FIREBASE_APP_ID') }}"
    };

    let firebaseApp, messaging;

    window.initializeFirebaseAndMessaging = function () {
        if (window.firebaseClientConfig && !firebaseApp) {
            try {
                firebaseApp = firebase.initializeApp(window.firebaseClientConfig);
                messaging = firebase.messaging();

                messaging.onMessage(payload => {
                    const title = payload.notification?.title || 'New Notification';
                    const options = {
                        body: payload.notification?.body || 'You have a new message.',
                        icon: '{{ asset('images/logo.png') }}'
                    };
                    new Notification(title, options);
                });

                // console.log('Firebase initialized.');
            } catch (error) {
                console.error("Error initializing Firebase:", error);
            }
        }
    };
</script>