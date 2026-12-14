<?php
require_once __DIR__ . '/includes/auth.php';
$base = '';
$pages = [
    'contact' => ['Contact', [
        'Sawal, payment ya account ka masla ho to site ke andar Support chat se message bhejein — login ke baad upar Support ka link milta hai, screenshot bhi attach kar sakte hain.',
        'JazzCash/Easypaisa payment ke baad screenshot checkout page par upload karein; admin verify karke aapki class activate kar dega.',
    ]],
    'privacy' => ['Privacy Policy', [
        'Hum sirf wohi maloomat rakhte hain jo account aur paper branding ke liye zaroori hai: naam, email, mobile, institute ka naam, shehar, address, phone aur logo.',
        'Payment screenshots sirf payment verify karne ke liye istemal hote hain. Aapka data kisi teesri party ko becha nahi jata.',
        'Account ya data delete karwana ho to Support chat se darkhwast bhejein.',
    ]],
    'terms' => ['Terms of Service', [
        'Free plan mein har subject ke pehle 2 chapters open hain. Pro plan mein muntakhib class(es) ke saray chapters, ready tests aur Word download (rozana had ke saath) shamil hai.',
        'Account sirf apne institute/teaching istemal ke liye hai; login details share karne par account band ho sakta hai.',
        'Sawal aur tests board pattern ki practice ke liye hain; asal board paper ki guarantee nahi di jati.',
    ]],
    'refund' => ['Refund Policy', [
        'Agar Pro lene ke 7 din ke andar koi Pro test ya file download na ki ho to full refund ki darkhwast Support chat se bhejein.',
        'Duplicate payment ya technical kharabi ki surat mein bhi refund/adjustment ho sakta hai. Approved refund aam tor par 7–14 working days mein wapas bheja jata hai.',
        'Pro tests download kar lene ke baad aam tor par refund nahi hota.',
    ]],
];
$key = is_string($_GET['page'] ?? null) && isset($pages[$_GET['page']]) ? $_GET['page'] : 'contact';
[$title, $paras] = $pages[$key];
$pageTitle = $title;
include __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here"><?= e($title) ?></span></nav>
<h1><?= e($title) ?></h1>
<div class="tabs">
<?php foreach ($pages as $k => $v): ?><a class="<?= $k === $key ? 'active' : '' ?>" href="policy.php?page=<?= e($k) ?>"><?= e($v[0]) ?></a><?php endforeach; ?>
</div>
<?php foreach ($paras as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
<p><a class="btn" href="support.php">Support chat kholo</a> <a class="btn ghost" href="plans.php">Pricing dekho</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
