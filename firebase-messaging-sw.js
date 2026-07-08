// firebase-messaging-sw.js
importScripts('https://www.gstatic.com/firebasejs/10.7.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.7.1/firebase-messaging-compat.js');

const firebaseConfig = {
  apiKey: "AIzaSyApiSox4QLFsYJcm6t2F2NoBA_GSpKHl3E",
  authDomain: "schoolos-push.firebaseapp.com",
  projectId: "schoolos-push",
  storageBucket: "schoolos-push.firebasestorage.app",
  messagingSenderId: "647854170470",
  appId: "1:647854170470:web:48f592aff0f158c94268a7",
  measurementId: "G-557Z237CDJ"
};

firebase.initializeApp(firebaseConfig); 
const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
  console.log('[firebase-messaging-sw.js] Received background message ', payload);
  // Firebase SDK will automatically display the notification because we are sending 'notification' payload.
});
