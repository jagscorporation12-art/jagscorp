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
$rows = []; $vmsg = ''; $verr = ''; $voices = [];
if (!empty($_SESSION['ok'])) {
  // ---- Engr. Sol voice settings ----
  $cfgFile = __DIR__ . '/private/config.php'; $vmsg = '';
  if (($_POST['act'] ?? '') === 'voice' && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    $vid = trim((string)($_POST['voice_id'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9]{10,40}$/', $vid)) $vmsg = 'That is not a Voice ID. It should be about 20 letters and numbers, no spaces or @.';
    elseif (!is_file($cfgFile) || !is_writable($cfgFile)) $vmsg = 'Cannot write config.php.';
    else {
      $c = file_get_contents($cfgFile);
      $c2 = preg_replace("/define\\('ELEVEN_VOICE_ID',\\s*'[^']*'\\);/", "define('ELEVEN_VOICE_ID', '" . $vid . "');", $c, 1, $n);
      if (!$n) $c2 = rtrim($c) . "\ndefine('ELEVEN_VOICE_ID', '" . $vid . "');\n";
      file_put_contents($cfgFile, $c2, LOCK_EX); header('Location: admin.php?voice=saved#voice'); exit;
    }
  }
  if (($_POST['act'] ?? '') === 'elkey' && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    $nk = preg_replace('/\s+/', '', str_replace(["'", '\\', '"'], '', (string)($_POST['el_key'] ?? '')));
    if (!preg_match('/^sk_[A-Za-z0-9_\-]{16,250}$/', $nk) && (@file_put_contents(__DIR__ . '/data/errors.log', date('c') . ' keyformat len' . strlen($nk) . ' starts:' . preg_replace('/[^A-Za-z_]/', '#', substr($nk, 0, 3)) . "\n", FILE_APPEND | LOCK_EX) || true)) $vmsg = 'Not saved: that does not look like an ElevenLabs API key (it must start with sk_ and have no spaces). Copy it from the pop-up right after Create Key.';
    else {
      // live check with ElevenLabs before saving (says "Hi" = 2 credits)
      $vid = defined('ELEVEN_VOICE_ID') ? ELEVEN_VOICE_ID : '';
      $ch = curl_init('https://api.elevenlabs.io/v1/text-to-speech/' . rawurlencode($vid) . '?output_format=mp3_22050_32');
      curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['text' => 'Hi', 'model_id' => (defined('ELEVEN_MODEL') ? ELEVEN_MODEL : 'eleven_multilingual_v2')]), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => ['content-type: application/json', 'xi-api-key: ' . $nk]]);
      $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
      $ej = json_decode((string)$res, true); $st = $ej['detail']['status'] ?? ''; $em = $ej['detail']['message'] ?? '';
      @file_put_contents(__DIR__ . '/data/errors.log', date('c') . ' keycheck ' . $code . ' key…' . substr($nk, -4) . ' len' . strlen($nk) . ' ' . substr((string)$res, 0, 300) . "\n", FILE_APPEND | LOCK_EX);
      if ($code !== 200) {
        if ($st === 'api_key_id_used_as_api_key') $vmsg = 'Not saved: you pasted the key ID, not the key. Create a new key and copy the long value from the pop-up that appears right after "Create Key".';
        elseif ($code === 401) $vmsg = 'Not saved: ElevenLabs says this key is not valid or has no "Text to Speech" access. (' . $em . ')';
        elseif ($st === 'invalid_uid' || $code === 404) $vmsg = 'The key looks OK but the Voice ID is wrong — pick a voice below first, then save the key again.';
        else $vmsg = 'Not saved: ElevenLabs answered ' . $code . ' ' . $em;
      }
    }
    if ($vmsg) {}
    elseif (!is_file($cfgFile) || !is_writable($cfgFile)) $vmsg = 'Cannot write config.php.';
    else {
      $c = file_get_contents($cfgFile);
      $c2 = preg_replace("/define\\('ELEVEN_KEY',\\s*'[^']*'\\);/", "define('ELEVEN_KEY', '" . $nk . "');", $c, 1, $n);
      if (!$n) $c2 = rtrim($c) . "\ndefine('ELEVEN_KEY', '" . $nk . "');\n";
      file_put_contents($cfgFile, $c2, LOCK_EX); header('Location: admin.php?key=saved#voice'); exit;
    }
  }
  $voices = []; $verr = '';
  if (isset($_GET['voices'])) {
    $k = defined('ELEVEN_KEY') ? ELEVEN_KEY : '';
    if (!$k || strpos($k, 'PASTE_') === 0) $verr = 'No ElevenLabs key saved yet.';
    else {
      $ch = curl_init('https://api.elevenlabs.io/v1/voices');
      curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['xi-api-key: ' . $k]]);
      $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
      $j = json_decode((string)$res, true);
      if ($code === 200 && isset($j['voices'])) foreach ($j['voices'] as $v) $voices[] = ['id' => (string)($v['voice_id'] ?? ''), 'name' => (string)($v['name'] ?? ''), 'cat' => (string)($v['category'] ?? ''), 'prev' => (string)($v['preview_url'] ?? ''), 'labels' => implode(', ', array_map('strval', array_slice((array)($v['labels'] ?? []), 0, 4)))];
      else $verr = 'ElevenLabs did not return your voices (' . $code . '). Your key may not have "Voices" permission — you can still paste a Voice ID below.';
    }
  }
}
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
<section class="card" id="voice"><h3 style="margin:0 0 6px">Engr. Sol voice</h3>
<p style="margin:0 0 8px">Current Voice ID: <b><?= e(defined('ELEVEN_VOICE_ID') ? ELEVEN_VOICE_ID : '—') ?></b><?php if (isset($_GET['voice'])) echo ' <span class="st closed">saved ✓</span>'; ?></p>
<?php if ($vmsg) echo '<p style="color:#c22">' . e($vmsg) . '</p>'; ?>
<button id="tv" type="button">▶ Test Sol's voice</button> <a class="b" href="?voices=1#voice">Show my ElevenLabs voices</a> <span id="tvr"></span>
<?php if ($verr) echo '<p style="color:#c22">' . e($verr) . '</p>'; ?>
<?php foreach ($voices as $v): ?><div style="border-top:1px solid #e6ebf5;padding:10px 0;display:flex;gap:8px;align-items:center;flex-wrap:wrap"><div style="flex:1;min-width:160px"><b><?= e($v['name']) ?></b><br><small><?= e($v['cat'] . ($v['labels'] ? ' · ' . $v['labels'] : '')) ?></small></div>
<?php if (preg_match('#^https://#', $v['prev'])): ?><audio controls preload="none" src="<?= e($v['prev']) ?>" style="height:36px;max-width:180px"></audio><?php endif; ?>
<form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="act" value="voice"><input type="hidden" name="voice_id" value="<?= e($v['id']) ?>"><button>Use this voice</button></form></div><?php endforeach; ?>
<form method="post" autocomplete="off" style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="act" value="elkey"><input name="el_key" type="password" autocomplete="new-password" placeholder="Replace ElevenLabs API key (starts with sk_)" style="flex:1;min-width:180px"><button>Save API key</button></form>
<p style="margin:6px 0 0;font-size:13px;color:#5b6478">ElevenLabs key: <?= (defined('ELEVEN_KEY') && strpos(ELEVEN_KEY, 'sk_') === 0) ? 'set ✓ (ends …' . e(substr(ELEVEN_KEY, -4)) . ')' : '<b style="color:#c22">not valid — paste the real key that starts with sk_</b>' ?><?php if (isset($_GET['key'])) echo ' · <span class="st closed">key saved &amp; tested with ElevenLabs ✓</span>'; ?></p>
<form method="post" autocomplete="off" style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="act" value="voice"><input name="voice_id" placeholder="or paste a Voice ID" autocomplete="off" style="flex:1;min-width:180px"><button>Save Voice ID</button></form>
<script>document.getElementById('tv').onclick=async()=>{const o=document.getElementById('tvr');o.textContent='Loading…';try{const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'tts',text:'Hello po! Ako si Engineer Sol. Ready na ako tumulong sa mga clients ninyo.'})});if(!(r.headers.get('content-type')||'').includes('audio')){o.textContent='Voice not working yet — pick a voice above.';return}const a=new Audio(URL.createObjectURL(await r.blob()));await a.play();o.textContent='✓ Playing'}catch(e){o.textContent='Could not play'}}</script>
</section>
<?php if (!$rows) echo '<p>No bookings yet.</p>'; foreach ($rows as $r): $d = preg_replace('/\D/', '', $r['phone']); $intl = substr($d, 0, 1) === '0' ? '63' . substr($d, 1) : $d; ?>
<div class="card"><div class="top"><div><b><?= e($r['name']) ?></b> · <?= e($r['phone']) ?> · <span class="st <?= e($r['status']) ?>"><?= e($r['status']) ?></span><br>
<small><?= e($r['id']) ?> · booked <?= e(date('M j, g:i A', strtotime($r['created']))) ?></small></div>
<div><b>Call via <?= e($r['app']) ?></b><br><?= e($r['day']) ?>, <?= e($r['time']) ?><br><small><?= e($r['loc']) ?> · bill ₱<?= e(number_format((float)$r['bill'])) ?> · <?= e($PK[$r['pack']] ?? $r['pack']) ?><?= !empty($r['pack']) ? ' (ID ' . e($r['pack']) . ')' : '' ?><?= !empty($r['goal']) ? ' · goal: ' . e($r['goal']) : '' ?><?= ($r['intent'] ?? '') === 'buy' ? ' · <b>ASK TO BUY</b>' : '' ?></small></div></div>
<a class="b" href="tel:+<?= e($intl) ?>">📞 Call</a><a class="b" href="viber://chat?number=%2B<?= e($intl) ?>">Viber</a><a class="b" href="https://wa.me/<?= e($intl) ?>">WhatsApp</a>
<form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>"><select name="status" onchange="this.form.submit()"><?php foreach (['new','called','no answer','site visit','quoted','closed'] as $s) echo '<option' . ($s === $r['status'] ? ' selected' : '') . '>' . e($s) . '</option>'; ?></select></form>
<details><summary>Full details</summary><pre><?= e($r['summary']) ?></pre></details></div>
<?php endforeach; ?></main><?php endif; ?></body></html>
