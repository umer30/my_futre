<?php
// Copy this file to config.php and change values if needed.
// NEVER commit config.php to GitHub.
return [
    'db_host' => 'localhost',
    'db_name' => 'test_series',
    'db_user' => 'root',
    'db_pass' => '', // Set a unique database password on live hosting.
    'app_name' => 'PaperSetter.pk',
    'timezone' => 'Asia/Karachi', // PHP aur DB NOW() dono isi waqt par chalte hain
    // Production: exact HTTPS URL without trailing slash.
    'base_url' => 'http://localhost/my_futre',
    // Sender address authorized by your hosting provider. Configure PHP mail()/SMTP on the server.
    'mail_from' => '',
    // Sirf jab live server Cloudflare/reverse proxy ke peeche ho: asal visitor IP wala header,
    // maslan 'HTTP_CF_CONNECTING_IP'. Local XAMPP par khaali rakho (warna IP jaali ho sakta hai).
    'trusted_ip_header' => '',
];
