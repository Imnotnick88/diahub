<?php

return [

    // Firebase web configuration (public IDs, kept in .env per NFR06).

    'firebase_web' => [
        'apiKey' => env('FIREBASE_WEB_API_KEY'),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN'),
        'projectId' => env('FIREBASE_PROJECT_ID'),
        'storageBucket' => env('FIREBASE_STORAGE_BUCKET'),
        'messagingSenderId' => env('FIREBASE_MESSAGING_SENDER_ID'),
        'appId' => env('FIREBASE_APP_ID'),
    ],

    // Firebase JavaScript SDK version, pinned.

    'firebase_sdk_version' => '12.19.0',

    // Three.js version, pinned (OrbitControls must match).

    'three_version' => '0.186.1',

    // YouTube Data API, used by tutorials:import-youtube.

    'youtube' => [
        'api_key' => env('YOUTUBE_API_KEY'),
        'channel_handle' => env('YOUTUBE_CHANNEL_HANDLE', '@diaboloclassroom'),
    ],

];
