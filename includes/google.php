<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Google Sign-In helpers (Google Identity Services, ID-token flow).
 *
 * - Client ID Admin > Settings (`google_client_id`) se aata hai. Ye public
 *   value hai; client secret is flow mein chahiye hi nahi aur kahin save
 *   nahi hota.
 * - Button sirf tab render hota hai jab Client ID set ho AUR
 *   database/update-google-signin.sql import ho chuka ho (google_id /
 *   avatar_url columns). Warna login/register pages bilkul pehle jaise.
 * - Browser se aaya ID token kabhi trust nahi hota: google-auth.php use
 *   Google ke tokeninfo endpoint se server-side verify karta hai
 *   (aud / iss / exp / email_verified / sub / nonce).
 */

function google_columns_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo->query('SELECT google_id, avatar_url FROM users LIMIT 1');
        return $ready = true;
    } catch (Throwable $ex) {
        return $ready = false;
    }
}

function google_client_id(): string {
    return trim(setting('google_client_id', ''));
}

function google_enabled(?PDO $pdo): bool {
    return google_client_id() !== '' && google_columns_ready($pdo);
}

/**
 * Login/register page par Google button ka HTML.
 * $context = 'login' | 'register' (error par wapas usi page par bhejne ke liye).
 * Enabled na ho to khaali string — page bilkul unchanged rehta hai.
 *
 * Flow: GIS popup se credential (ID token) milta hai, JS use chhupe hue
 * form mein daal kar same-origin POST google-auth.php bhejta hai, form mein
 * hamara CSRF token bhi hai. Saath session nonce GIS ko diya jata hai jo
 * ID token ke nonce claim mein wapas aata hai aur server par match hota hai.
 */
function google_button_html(?PDO $pdo, string $context): string {
    if (!google_enabled($pdo)) return '';
    $context = $context === 'register' ? 'register' : 'login';
    if (empty($_SESSION['google_nonce'])) {
        $_SESSION['google_nonce'] = bin2hex(random_bytes(16));
    }
    $clientId = google_client_id();
    $nonce = (string)$_SESSION['google_nonce'];
    $text = $context === 'register' ? 'signup_with' : 'continue_with';
    ob_start();
    ?>
<div class="auth-divider" aria-hidden="true"><span>ya</span></div>
<div class="google-signin">
  <div id="google-btn-<?= e($context) ?>" class="google-btn"></div>
  <p class="google-note">Google se ek click mein <?= $context === 'register' ? 'account banao' : 'login karo' ?> — password yaad rakhne ki tension nahi.</p>
</div>
<form id="google-form-<?= e($context) ?>" method="post" action="google-auth.php" hidden>
  <?= csrf_field() ?>
  <input type="hidden" name="credential" value="">
  <input type="hidden" name="context" value="<?= e($context) ?>">
  <input type="hidden" name="institute_code" value="">
</form>
<script>
(function () {
  var form = document.getElementById('google-form-<?= e($context) ?>');
  function onCredential(response) {
    if (!response || !response.credential) return;
    form.querySelector('[name="credential"]').value = response.credential;
    // Register page par institute join code likha ho to woh bhi saath bhejo.
    var codeInput = document.querySelector('[name="institute_code"]');
    if (codeInput) form.querySelector('[name="institute_code"]').value = codeInput.value || '';
    form.submit();
  }
  function initGoogle() {
    if (!window.google || !google.accounts || !google.accounts.id) return;
    google.accounts.id.initialize({
      client_id: <?= json_encode($clientId) ?>,
      callback: onCredential,
      nonce: <?= json_encode($nonce) ?>,
      ux_mode: 'popup',
      auto_select: false
    });
    google.accounts.id.renderButton(
      document.getElementById('google-btn-<?= e($context) ?>'),
      { theme: 'outline', size: 'large', text: <?= json_encode($text) ?>, shape: 'rectangular', logo_alignment: 'left', width: 300 }
    );
  }
  if (window.google && google.accounts && google.accounts.id) {
    initGoogle();
  } else {
    var s = document.createElement('script');
    s.src = 'https://accounts.google.com/gsi/client';
    s.async = true;
    s.defer = true;
    s.onload = initGoogle;
    document.head.appendChild(s);
  }
})();
</script>
    <?php
    return (string)ob_get_clean();
}

/**
 * ID token ko Google se server-side verify karo.
 * Success par claims array, warna null + $error (Roman Urdu, user ko dikhane
 * ke qabil). Token kahin store/log nahi hota.
 */
function google_verify_id_token(string $idToken, string $clientId, ?string &$error): ?array {
    $error = null;
    $idToken = trim($idToken);
    if ($idToken === '' || strlen($idToken) > 8192) {
        $error = 'Google login mukammal nahi hua. Dobara try karo.';
        return null;
    }
    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
    $body = null;
    $httpCode = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($body === false) $body = null;
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "Accept: application/json\r\n",
        ]]);
        $body = @file_get_contents($url, false, $ctx);
        foreach (($http_response_header ?? []) as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) $httpCode = (int)$m[1];
        }
        if ($body === false) $body = null;
    }
    if ($body === null) {
        $error = 'Google se rabta nahi ho saka. Internet check karke dobara try karo, ya email/password se login karo.';
        return null;
    }
    $claims = json_decode((string)$body, true);
    if ($httpCode !== 200 || !is_array($claims)) {
        $error = 'Google login verify nahi hua. Dobara try karo.';
        return null;
    }
    if (!hash_equals($clientId, (string)($claims['aud'] ?? ''))) {
        $error = 'Google login is site ke liye nahi hai. Dobara try karo.';
        return null;
    }
    $iss = (string)($claims['iss'] ?? '');
    if ($iss !== 'accounts.google.com' && $iss !== 'https://accounts.google.com') {
        $error = 'Google login verify nahi hua. Dobara try karo.';
        return null;
    }
    if ((int)($claims['exp'] ?? 0) <= time()) {
        $error = 'Google login ki muddat khatam ho gayi thi. Dobara try karo.';
        return null;
    }
    $emailVerified = $claims['email_verified'] ?? false;
    if ($emailVerified !== true && $emailVerified !== 'true') {
        $error = 'Is Google account ka email verified nahi hai, is liye login nahi ho sakta.';
        return null;
    }
    $sub = trim((string)($claims['sub'] ?? ''));
    $email = trim((string)($claims['email'] ?? ''));
    if ($sub === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Google account se email nahi mila. Email/password se login karo.';
        return null;
    }
    // Nonce: button render karte waqt session mein rakha tha; token mein
    // wahi wapas aana chahiye (replay / doosri site ka token rokne ke liye).
    $expectedNonce = (string)($_SESSION['google_nonce'] ?? '');
    if ($expectedNonce !== '' && !hash_equals($expectedNonce, (string)($claims['nonce'] ?? ''))) {
        $error = 'Google login verify nahi hua. Page refresh karke dobara try karo.';
        return null;
    }
    return $claims;
}

/** Avatar URL sirf Google ke https host se qabool karo, warna null. */
function google_safe_avatar_url($url): ?string {
    $url = trim((string)($url ?? ''));
    if ($url === '' || strlen($url) > 500) return null;
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https') return null;
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($host !== 'googleusercontent.com' && !str_ends_with($host, '.googleusercontent.com')) return null;
    return $url;
}
