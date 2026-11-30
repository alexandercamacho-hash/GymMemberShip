<?php
/**
 * SAMPLE CONFIGURATION — safe to commit.
 * Copy to the secure location outside the web root as config.php and fill in real values.
 * The real config.php is listed in .gitignore and must never be committed.
 */

return [
    'app' => [
        'name'          => 'FltTrack',
        'prospect_name' => 'FltTrack Gym Membership System',
        'student_name'  => 'YOUR FULL NAME',
        'copyright_year' => 2026,
    ],

    'db' => [
        'host' => '127.0.0.1',
        'name' => 'gym_membership',
        'user' => 'root',
        'pass' => '',
    ],

    'smtp' => [
        'host'     => 'smtp.gmail.com',
        'port'     => 587,
        'encryption' => 'tls',
        'username' => 'your.account@gmail.com',
        'password' => 'YOUR_16_CHAR_APP_PASSWORD',
        'from_email' => 'your.account@gmail.com',
        'from_name'  => 'FltTrack Security',
    ],

    'recaptcha' => [
        'site_key'   => '',
        'secret_key' => '',
    ],

    'encryption' => [
        // 32-byte key, base64 encoded. Generate with:
        // php -r "echo base64_encode(random_bytes(32));"
        'key' => 'BASE64_32_BYTE_KEY_HERE',
    ],
];
