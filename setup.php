<?php
// One-time setup: writes private/config.php, then disables itself.
define('SETUP_HASH', 'abce07e7cfbee3b9e40a7de19b4174658db3c99281966e3f783a6d67141fae16');
header('X-Frame-Options: DENY'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$cfg = __DIR__ . '/private/config.php';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$done = is_file($cfg); $msg = ''; $ok = false;
if (!$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $code = strtoupper(trim((string)($_POST['code'] ?? '')));
  if (!hash_equals(SETUP_HASH, hash('sha256', $code))) { sleep(3); $msg = 'Wrong setup code.'; }
  else {
    $f = [];
    foreach (['claude','eleven','voice','pw','email'] as $k) $f[$k] = trim(str_replace(["\r", "\n", "\0"], '', (string)($_POST[$k] ?? '')));
    if (strlen($f['pw']) < 8) $msg = 'Bookings password must be at least 8 characters.';
    elseif ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $msg = 'That email address does not look right.';
    else {
      $q = function ($v, $def) { return var_export($v !== '' ? $v : $def, true); };
      $salt = bin2hex(random_bytes(16));
      $php = "<?php\n// Created by setup.php on " . date('Y-m-d H:i') . ". Edit in File Manager to change keys.\n"
        . "define('ANTHROPIC_KEY', " . $q($f['claude'], 'PASTE_YOUR_CLAUDE_API_KEY_HERE') . ");\n"
        . "define('ADMIN_PASSWORD', " . var_export($f['pw'], true) . ");\n"
        . "define('NOTIFY_EMAIL', " . var_export($f['email'], true) . ");\n"
        . "define('ELEVEN_KEY', " . $q($f['eleven'], 'PASTE_YOUR_ELEVENLABS_KEY_HERE') . ");\n"
        . "define('ELEVEN_VOICE_ID', " . $q($f['voice'], 'PASTE_VOICE_ID_HERE') . ");\n"
        . "define('ELEVEN_MODEL', 'eleven_multilingual_v2');\n"
        . "define('TTS_DAILY_CHARS', 8000);\n"
        . "define('AI_MODEL', 'claude-haiku-5-5');\n"
        . "define('BIZ_NAME', 'Solar Consult');\n"
        . "date_default_timezone_set('Asia/Manila');\n"
        . "define('SALT', '$salt');\n";
      if (@file_put_contents($cfg, $php, LOCK_EX) !== false) { @chmod($cfg, 0640); $ok = true; $done = true; }
      else $msg = 'Could not save the file. Check folder permissions for consult/private.';
    }
  }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Engr. Sol setup</title>
<style>body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#041027;color:#e6f7ff}main{max-width:460px;margin:0 auto;padding:22px 18px 40px}h1{font-size:24px;margin:6px 0 4px;color:#7fe6ff}
label{display:block;font-weight:600;margin:16px 0 6px}small{display:block;color:#9fb6d6;font-weight:400}input{width:100%;box-sizing:border-box;font:16px system-ui;padding:12px 14px;border-radius:12px;border:1px solid #2a4c7a;background:#0b1d3d;color:#fff;min-height:48px}
button{width:100%;margin-top:22px;min-height:52px;border:0;border-radius:14px;background:#ffc93c;color:#1a1300;font:700 17px system-ui}.err{background:#5a1420;padding:10px 12px;border-radius:10px;margin-top:14px}.ok{background:#0f4a2c;padding:14px;border-radius:12px;margin-top:14px}
.t{background:#0b1d3d;border:1px solid #2a4c7a;border-radius:12px;padding:12px;margin-top:12px}.t button{margin-top:8px;min-height:44px;font-size:15px}</style></head><body><main>
<h1>Engr. Sol setup</h1>
<?php if ($done && !$ok): ?>
<p class="ok">Setup is already done and this page is now locked. To change a key, edit <b>consult/private/config.php</b> in Hostinger File Manager.</p>
<?php elseif ($ok): ?>
<p class="ok"><b>Saved!</b> Your keys are now stored privately on your server. This page is locked from now on.</p>
<div class="t"><b>Test Engr. Sol's voice</b><button id="tv">▶ Play test voice</button><div id="tvr"></div></div>
<div class="t"><b>Test Engr. Sol's AI chat</b><button id="tc">Ask a test question</button><div id="tcr"></div></div>
<p style="margin-top:18px"><a style="color:#7fe6ff" href="./">Open the site →</a> · <a style="color:#7fe6ff" href="admin.php">Bookings →</a></p>
<script>
document.getElementById('tv').onclick=async()=>{const o=document.getElementById('tvr');o.textContent='Loading…';try{const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'tts',text:'Hello po! Ako si Engineer Sol. Ready na ako tumulong sa mga clients mo.'})});
 if(!(r.headers.get('content-type')||'').includes('audio')){o.textContent='Voice did not work yet — check the ElevenLabs key and Voice ID. (The site still uses the phone voice.)';return}
 const a=new Audio(URL.createObjectURL(await r.blob()));await a.play();o.textContent='✓ Voice works!'}catch(e){o.textContent='Could not play: '+e}};
document.getElementById('tc').onclick=async()=>{const o=document.getElementById('tcr');o.textContent='Thinking…';try{const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'chat',messages:[{role:'user',content:'Magkano po ang 6kW hybrid?'}]})});const j=await r.json();
 o.textContent=j.text?('✓ '+j.text):'AI chat did not work yet — check the Claude API key. (Sol still uses her built-in answers.)'}catch(e){o.textContent='Error: '+e}};
</script>
<?php else: ?>
<p>Enter your keys once. They are saved only on your server, never in GitHub or chat.</p>
<?php if ($msg) echo '<p class="err">' . e($msg) . '</p>'; ?>
<form method="post" autocomplete="off">
<label>Setup code<small>The code Claude gave you in chat</small><input name="code" required placeholder="SOL-XXXX-XXXX-XXXX" autocapitalize="characters"></label>
<label>ElevenLabs API key<small>ElevenLabs → Developers → API Keys</small><input name="eleven" placeholder="sk_…"></label>
<label>ElevenLabs Voice ID<small>Voices → your chosen voice → Copy Voice ID</small><input name="voice"></label>
<label>Claude API key (optional now)<small>platform.claude.com → API Keys. Leave empty to add later.</small><input name="claude" placeholder="sk-ant-…"></label>
<label>Bookings page password<small>At least 8 characters — for consult/admin.php</small><input name="pw" type="password" required minlength="8"></label>
<label>Email for new bookings (optional)<input name="email" type="email" placeholder="you@example.com"></label>
<button>Save settings</button>
</form>
<?php endif; ?>
</main></body></html>
