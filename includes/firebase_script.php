<!-- Firebase Notifications Setup -->
<script type="module">
  // Import the functions you need from the SDKs you need
  import { initializeApp } from "https://www.gstatic.com/firebasejs/10.9.0/firebase-app.js";
  import { getMessaging, getToken, onMessage } from "https://www.gstatic.com/firebasejs/10.9.0/firebase-messaging.js";

  // REPLACE THESE VALUES WITH YOUR FIREBASE PROJECT CONFIGURATION
  // You can find these in Firebase Console -> Project Settings -> General -> Web App
  const firebaseConfig = {
    apiKey: "AIzaSyApiSox4QLFsYJcm6t2F2NoBA_GSpKHl3E",
    authDomain: "schoolos-push.firebaseapp.com",
    projectId: "schoolos-push",
    storageBucket: "schoolos-push.firebasestorage.app",
    messagingSenderId: "647854170470",
    appId: "1:647854170470:web:48f592aff0f158c94268a7",
    measurementId: "G-557Z237CDJ"
  };

  // REPLACE WITH YOUR VAPID KEY (Project Settings -> Cloud Messaging -> Web Push certificates)
  const vapidKey = "BMhVmwKctUV3A-CSvircTFnQ6tSlYROXX14whursLYLiM0bUoAauS9pfmvw_IWYLhUNJ-u5ZJ_RRPTlPW1Xzz_M";

  let messaging;
  try {
    // Initialize Firebase
    const app = initializeApp(firebaseConfig);
    messaging = getMessaging(app);

    // Request Permission and Get Token
    Notification.requestPermission().then((permission) => {
        if (permission === 'granted') {
            console.log('Notification permission granted.');
            // Note: serviceWorkerRegistration is explicitly required if the file is not at the root level /firebase-messaging-sw.js
            navigator.serviceWorker.register('/schoolos/firebase-messaging-sw.js')
            .then((registration) => {
                getToken(messaging, { 
                    vapidKey: vapidKey,
                    serviceWorkerRegistration: registration 
                }).then((currentToken) => {
                    if (currentToken) {
                        saveTokenToServer(currentToken);
                    } else {
                        console.log('No registration token available.');
                    }
                }).catch((err) => {
                    console.log('An error occurred while retrieving token. ', err);
                });
            });
        }
    });

    // Handle incoming messages while the app is in the foreground
    onMessage(messaging, (payload) => {
        console.log('Message received. ', payload);
        // You can customize foreground notification UI here
        if (Notification.permission === 'granted') {
            new Notification(payload.notification.title, {
                body: payload.notification.body,
                icon: '/schoolos/assets/images/default-logo.png'
            });
        }
    });

  } catch (error) {
      console.error('Firebase initialization error', error);
  }

  function saveTokenToServer(token) {
    fetch('/schoolos/includes/save_fcm_token.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ fcm_token: token })
    })
    .then(response => response.json())
    .then(data => {
        console.log('FCM Token saved:', data);
    })
    .catch(error => {
        console.error('Error saving FCM Token:', error);
    });
  }
</script>
