<?php
// Copy this file to config.php and change values if needed.
// NEVER commit config.php to GitHub.
return [
    'db_host' => 'localhost',
    'db_name' => 'test_series',
    'db_user' => 'root',
    'db_pass' => '', // Set a unique database password on live hosting.
    'app_name' => 'Test Series',
    // Production: exact HTTPS URL without trailing slash.
    'base_url' => 'http://localhost/my_futre',
    // Sender address authorized by your hosting provider. Configure PHP mail()/SMTP on the server.
    'mail_from' => '',
];
