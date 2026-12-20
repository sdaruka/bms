// public/firebase-messaging-sw.js

// Import the Firebase SDKs
importScripts('https://www.gstatic.com/firebasejs/9.22.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.22.2/firebase-messaging-compat.js');

// Initialize the Firebase app in the service worker by passing in
// your app's Firebase config object.
// IMPORTANT: This configuration must match the one used in your main app.
firebase.initializeApp({
    apiKey: "AIzaSyBPssJPHm4knXylMEuAHFT73nBFv6RYakw",
    authDomain: "btms-76c04.firebaseapp.com",
    projectId: "btms-76c04",
    storageBucket: "btms-76c04.appspot.com",
    messagingSenderId: "904869945123",
    appId: "1:904869945123:web:eb552fd8d16d552c38f696",
    measurementId: "G-NNY3G47WN4" // Ensure this matches your Firebase config
});

// Retrieve Firebase Messaging object.
const messaging = firebase.messaging();

// Handle background messages (when the app is not in focus)
messaging.onBackgroundMessage((payload) => {
    const notificationTitle = payload.notification?.title || 'New Message';
    const notificationBody = payload.notification?.body || 'You have a new notification.';
    const notificationIcon = 'images/logo.png';

    self.registration.showNotification(notificationTitle, {
        body: notificationBody,
        icon: notificationIcon,
        data: payload.data
    })
        .catch((error) => {
            console.error('[Firebase] Error displaying notification:', error);
        });

    // Optional: Handle notification click event
    self.addEventListener('notificationclick', (event) => {
        event.notification.close(); // Close the notification

        const clickActionUrl = event.notification.data?.click_action;
        if (clickActionUrl) {
            event.waitUntil(
                clients.openWindow(clickActionUrl) // Open the URL when notification is clicked
            );
        }
    });
});

// Handle errors during Firebase initialization in the service worker
if (typeof firebase === 'undefined') {
    console.error("Firebase not initialized in service worker.");
}
self.addEventListener('error', (event) => {
    console.error('Service worker global error:', event);
});
