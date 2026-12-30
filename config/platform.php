<?php

return [
    'name' => env('PLATFORM_NAME', 'Studio'),

    // The address phones use to open published apps. Must be reachable from the internet.
    'public_url' => rtrim(env('PLATFORM_PUBLIC_URL', env('APP_URL', 'http://localhost')), '/'),

    'payment_methods' => ['bank', 'instapay', 'wallet'],

    'fonts' => ['Cairo', 'Tajawal', 'Almarai', 'Montserrat', 'Poppins', 'Inter', 'Playfair Display', 'Cormorant Garamond'],

    // Android APK building. See app/Helper/ApkBuilder.php
    'android' => [
        'sdk' => env('ANDROID_SDK_ROOT'),
        'java' => env('JAVA_BIN', 'java'),
        'javac' => env('JAVAC_BIN', 'javac'),
        'keytool' => env('KEYTOOL_BIN', 'keytool'),
        'package_prefix' => env('APP_PACKAGE_PREFIX', 'com.studio.apps'),
        // Signs every app. Keep it and storage/app/studio/platform.keystore safe: without them apps cannot be updated.
        'keystore_password' => env('STUDIO_KEYSTORE_PASSWORD'),
    ],
];
