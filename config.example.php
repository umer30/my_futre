<?php
// Copy this file to config.php and change values if needed.
// NEVER commit config.php to GitHub.
return [
    'db_host' => 'localhost',
    'db_name' => 'test_series',
    'db_user' => 'root',
    'db_pass' => '', // Set a unique database password on live hosting.
    'app_name' => 'Test Series',

    // Production: set the exact HTTPS URL, without a trailing slash.
    // Example: https://example.com
    'base_url' => 'http://localhost/my_futre',

    // Use an address allowed by your hosting provider.
    // PHP mail() must be configured on the server; local XAMPP usually cannot send email by default.
    'mail_from' => '',
];
