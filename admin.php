<?php
require is_file(__DIR__ . '/private/config.php') ? __DIR__ . '/private/config.php' : __DIR__ . '/private/config.sample.php';
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Strict']);
session_start();
header('X-Frame-Options: DENY'); header('Cache-Control: no-store');
$PK=['s3'=>'Starter 3 kW','h6'=>'Home 6 kW','p8'=>'Plus 8 kW','m12'=>'Max 12 kW','c20'=>'Business 20 kW+'];
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$file = __DIR__ . '/data/bookings.jsonl';
$err = '';
if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
if (!empty($_POST['pw'])) {
  if (ADMIN_PASSWORD !== 'CHANGE_ME' && strlen(ADMIN_PASSWORD) >= 8 && hash_equals(ADMIN_PASSWORD, (string)$_POST['pw'])) { session_regenerate_id(true); $_SESSION['ok'] = 1; $_SESSION['csrf'] = bin2hex(random_bytes(16)); header('Location: admin.php'); exit; }
  sleep(1); $err = (ADMIN_PASSWORD === 'CHANGE_ME' || strlen(ADMIN_PASSWORD) < 8) ? 'Set ADMIN_PASSWORD (8+ characters) in consult/private/config.php first.' : 'Wrong password.';
}
$rows = [];
if (!empty($_SESSION['ok']) && is_file($file)) {
  foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $r = json_decode($l, true); if ($r) $rows[$r['id']] = $r; }
  if (!empty($_POST['status']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '') && isset($rows[$_POST['id'] ?? ''])) {
    $rows[$_POST['id']]['status'] = in_array($_POST['status'], ['new','called','site visit','quoted','closed','no answer'], true) ? $_POST['status'] : 'new';
    file_put_contents($file, implode("\n", array_map(function ($r) { return json_encode($r, JSON_UNESCAPED_UNICODE); }, $rows)) . "\n", LOCK_EX);
    header('Location: admin.php'); exit;
  }
  if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="bookings.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, ['ID','Created','Name','Phone','App','Day','Time','Location','Bill','Package','Status','Summary']);
    foreach (array_reverse($rows) as $r) { $cells = [$r['id'],$r['created'],$r['name'],$r['phone'],$r['app'],$r['day'],$r['time'],$r['loc'],$r['bill'],$PK[$r['pack']] ?? $r['pack'],$r['status'],$r['summary']]; fputcsv($o, array_map(function ($c) { $c = (string)$c; return preg_match('/^[=+\-@]/', $c) ? "'" . $c : $c; }, $cells)); }
    exit;
  }
  $rows = array_reverse($rows);
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Consultation bookings</title>
<style>body{margin:0;font:15px/1.5 system-ui,sans-serif;background:#f2f5fc;color:#111a2e}header{background:#1846c9;color:#fff;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}header a{color:#fff}
main{max-width:900px;margin:0 auto;padding:16px}.card{background:#fff;border-radius:16px;padding:14px 16px;margin-bottom:12px;box-shadow:0 2px 8px #0001}.top{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
.st{display:inline-block;border-radius:20px;padding:2px 10px;font-size:13px;background:#ffc93c}.st.called,.st.quoted{background:#cfe0ff}.st.closed{background:#c9f2d6}
pre{white-space:pre-wrap;background:#f6f8fc;border-radius:10px;padding:10px;font-size:13px;margin:8px 0 0}a.b,button,select,input{font:inherit;border-radius:10px;border:1px solid #cfd7e8;padding:8px 12px;min-height:40px;background:#fff;color:#111a2e;text-decoration:none}
a.b{display:inline-block;margin:6px 6px 0 0}.login{max-width:340px;margin:12vh auto}.login input{width:100%;box-sizing:border-box;margin:8px 0}.login button{background:#1846c9;color:#fff;border:0;width:100%}</style></head><body>
<?php if (empty($_SESSION['ok'])): ?>
<form class="card login" method="post"><h2>Bookings login</h2><input type="password" name="pw" placeholder="Admin password" autofocus><button>Log in</button><?php if ($err) echo '<p style="color:#c22">' . e($err) . '</p>'; ?></form>
<?php else: ?>
<header><b>Consultation bookings (<?= count($rows) ?>)</b><span><a href="?csv=1">Download CSV</a> · <a href="?logout=1">Log out</a></span></header><main>
<?php if (!$rows) echo '<p>No bookings yet.</p>'; foreach ($rows as $r): $d = preg_replace('/\D/', '', $r['phone']); $intl = substr($d, 0, 1) === '0' ? '63' . substr($d, 1) : $d; ?>
<div class="card"><div class="top"><div><b><?= e($r['name']) ?></b> · <?= e($r['phone']) ?> · <span class="st <?= e($r['status']) ?>"><?= e($r['status']) ?></span><br>
<small><?= e($r['id']) ?> · booked <?= e(date('M j, g:i A', strtotime($r['created']))) ?></small></div>
<div><b>Call via <?= e($r['app']) ?></b><br><?= e($r['day']) ?>, <?= e($r['time']) ?><br><small><?= e($r['loc']) ?> · bill ₱<?= e(number_format((float)$r['bill'])) ?> · <?= e($PK[$r['pack']] ?? $r['pack']) ?></small></div></div>
<a class="b" href="tel:+<?= e($intl) ?>">📞 Call</a><a class="b" href="viber://chat?number=%2B<?= e($intl) ?>">Viber</a><a class="b" href="https://wa.me/<?= e($intl) ?>">WhatsApp</a>
<form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>"><select name="status" onchange="this.form.submit()"><?php foreach (['new','called','no answer','site visit','quoted','closed'] as $s) echo '<option' . ($s === $r['status'] ? ' selected' : '') . '>' . e($s) . '</option>'; ?></select></form>
<details><summary>Full details</summary><pre><?= e($r['summary']) ?></pre></details></div>
<?php endforeach; ?></main><?php endif; ?></body></html>
