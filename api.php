<?php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
require is_file(__DIR__ . '/private/config.php') ? __DIR__ . '/private/config.php' : __DIR__ . '/private/config.sample.php';

function out($a, $c = 200) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function clip($s, $n) { return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$s)), 0, $n); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'method'], 405);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin && !preg_match('#^https?://(www\.)?solarmallph\.com$#i', $origin)) out(['error' => 'origin'], 403);

$raw = file_get_contents('php://input', false, null, 0, 40000);
$in = json_decode($raw, true);
if (!is_array($in)) out(['error' => 'bad json'], 400);
$act = $in['action'] ?? '';
$dir = __DIR__ . '/data';
if (!is_dir($dir)) @mkdir($dir, 0750, true);

function limited($dir, $key, $max, $win) {
  $id = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . SALT), 0, 24);
  $f = "$dir/rl_{$key}_$id.json"; $now = time();
  $t = is_file($f) ? (json_decode(@file_get_contents($f), true) ?: []) : [];
  $t = array_values(array_filter($t, function ($x) use ($now, $win) { return $x > $now - $win; }));
  if (count($t) >= $max) return true;
  $t[] = $now; @file_put_contents($f, json_encode($t), LOCK_EX); return false;
}

/* ---------- AI chat ---------- */
if ($act === 'chat') {
  if (!ANTHROPIC_KEY || strpos(ANTHROPIC_KEY, 'PASTE_') === 0) out(['fallback' => true]);
  if (limited($dir, 'chat', 40, 3600)) out(['error' => 'Too many messages. Please book a call and our consultant will help you.', 'fallback' => true], 429);
  $msgs = [];
  foreach (array_slice((array)($in['messages'] ?? []), -12) as $m) {
    $r = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
    $c = clip($m['content'] ?? '', 1200); if ($c === '') continue;
    if ($msgs && end($msgs)['role'] === $r) { $msgs[count($msgs) - 1]['content'] .= "\n" . $c; continue; }
    $msgs[] = ['role' => $r, 'content' => $c];
  }
  while ($msgs && $msgs[0]['role'] !== 'user') array_shift($msgs);
  if (!$msgs || end($msgs)['role'] !== 'user') out(['error' => 'empty'], 400);
  $ctx = (array)($in['context'] ?? []);
  $lang = ($in['lang'] ?? '') === 'tl' ? 'Tagalog' : 'English';
  $known = 'Monthly bill: ' . clip($ctx['bill'] ?? '', 12) . '; usage: ' . clip($ctx['use'] ?? '', 20) . '; goals: ' . clip(is_array($ctx['goals'] ?? null) ? implode(', ', $ctx['goals']) : '', 80) . '; location: ' . clip($ctx['loc'] ?? '', 60);
  $system = "You are Engr. Sol, the friendly solar engineer assistant on the website of " . BIZ_NAME . ", a Philippine solar installer (grid-tie, hybrid and off-grid systems; also aircon installation). "
    . "Personality: soft-spoken, warm, smart and professional, like a knowledgeable young female engineer. Keep replies short: 2 to 4 sentences, plain text, no markdown. "
    . "Reply in the same language the client writes in (Tagalog, Taglish or English); the site is currently in $lang. "
    . "Facts you may use: hybrid packages start around 3 kW with 5 kWh battery from about PHP 180,000; 6 kW with 10 kWh from about PHP 330,000; 8 kW with 15 kWh from about PHP 450,000; 12 kW with 20 kWh from about PHP 650,000; 20 kW+ business systems are custom quoted. "
    . "Panels: Jinko, LONGi, Trina, JA Solar, Canadian Solar, Aiko. Inverters: Deye, Growatt, Solis, Huawei, LuxPower, SRNE. Batteries: Deye, Dyness, Pylontech, Huawei LUNA, BYD. "
    . "Rough sizing: about 120 kWh per month per 1 kWp in the Philippines; electricity about PHP 12 per kWh. Process: consultation call, site visit by technical engineer, written quotation, installation in about 1 to 3 days, warranty support and online monitoring. "
    . "Never promise an exact final price, discount or financing terms; say the consultant will confirm after the site visit. Do not discuss topics unrelated to solar, energy or the company's services; politely steer back. "
    . "Always gently guide the client to take the 2-minute assessment on this page and book a free consultation call (Viber, WhatsApp, Messenger or phone). "
    . "What the client entered so far (may be empty): $known";
  $payload = json_encode(['model' => AI_MODEL, 'max_tokens' => 350, 'system' => $system, 'messages' => $msgs], JSON_UNESCAPED_UNICODE);
  $ch = curl_init('https://api.anthropic.com/v1/messages');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => ['content-type: application/json', 'anthropic-version: 2023-06-01', 'x-api-key: ' . ANTHROPIC_KEY]]);
  $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$res, true);
  if ($code !== 200 || !isset($j['content'])) { @file_put_contents("$dir/errors.log", date('c') . " chat $code " . substr((string)$res, 0, 300) . "\n", FILE_APPEND | LOCK_EX); out(['fallback' => true]); }
  $text = ''; foreach ($j['content'] as $b) if (($b['type'] ?? '') === 'text') $text .= $b['text'];
  out(['text' => trim($text)]);
}

/* ---------- Booking ---------- */
if ($act === 'book') {
  if (limited($dir, 'book', 6, 3600)) out(['error' => 'Too many bookings from this device. Please message us directly.'], 429);
  $b = (array)($in['booking'] ?? []);
  $name = clip($b['nm'] ?? '', 80); $phone = clip($b['ph'] ?? '', 30);
  if ($name === '' || strlen(preg_replace('/\D/', '', $phone)) < 10) out(['error' => 'Missing name or mobile number'], 400);
  $keep = ['prop','bill','prov','use','brown','roof','ac','loc','when','pack','app','day','time','nt','lang'];
  $rec = ['id' => 'B' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)), 'created' => date('c'), 'name' => $name, 'phone' => $phone];
  foreach ($keep as $k) $rec[$k] = clip(is_scalar($b[$k] ?? '') ? ($b[$k] ?? '') : '', 400);
  foreach (['goals','loads'] as $k) $rec[$k] = array_map(function ($x) { return clip($x, 40); }, array_slice((array)($b[$k] ?? []), 0, 10));
  $rec['brands'] = []; foreach (array_slice((array)($b['brands'] ?? []), 0, 5, true) as $g => $v) $rec['brands'][clip($g, 30)] = clip($v, 40);
  $rec['summary'] = clip($in['summary'] ?? '', 3000);
  $rec['status'] = 'new';
  if (@file_put_contents("$dir/bookings.jsonl", json_encode($rec, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX) === false) out(['error' => 'Could not save'], 500);
  if (NOTIFY_EMAIL) @mail(NOTIFY_EMAIL, 'New solar consultation booking ' . $rec['id'] . ' - ' . $name, $rec['summary'], 'Content-Type: text/plain; charset=utf-8');
  out(['ok' => true, 'id' => $rec['id']]);
}

/* ---------- Voice (ElevenLabs TTS, cached) ---------- */
if ($act === 'tts') {
  $key = defined('ELEVEN_KEY') ? ELEVEN_KEY : ''; $voice = defined('ELEVEN_VOICE_ID') ? ELEVEN_VOICE_ID : '';
  if (!$key || strpos($key, 'PASTE_') === 0 || !$voice || strpos($voice, 'PASTE_') === 0) out(['fallback' => true]);
  $text = clip($in['text'] ?? '', 450);
  if (mb_strlen($text) < 2) out(['error' => 'empty'], 400);
  $model = defined('ELEVEN_MODEL') ? ELEVEN_MODEL : 'eleven_multilingual_v2';
  $tdir = "$dir/tts"; if (!is_dir($tdir)) @mkdir($tdir, 0750, true);
  $f = "$tdir/" . hash('sha256', $voice . '|' . $model . '|' . $text) . '.mp3';
  if (!is_file($f)) {
    if (limited($dir, 'tts', 90, 3600)) out(['fallback' => true], 429);
    // daily character cap protects your ElevenLabs credits
    $cap = defined('TTS_DAILY_CHARS') ? TTS_DAILY_CHARS : 8000; $cf = "$dir/tts_" . date('Ymd') . '.json';
    $used = is_file($cf) ? (int)@file_get_contents($cf) : 0;
    if ($used + mb_strlen($text) > $cap) out(['fallback' => true]);
    $body = json_encode(['text' => $text, 'model_id' => $model, 'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.8, 'style' => 0.25, 'use_speaker_boost' => true]], JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.elevenlabs.io/v1/text-to-speech/' . rawurlencode($voice) . '?output_format=mp3_44100_64');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
      CURLOPT_HTTPHEADER => ['content-type: application/json', 'accept: audio/mpeg', 'xi-api-key: ' . $key]]);
    $mp3 = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code !== 200 || strlen((string)$mp3) < 500) { @file_put_contents("$dir/errors.log", date('c') . " tts $code " . substr((string)$mp3, 0, 300) . "\n", FILE_APPEND | LOCK_EX); out(['fallback' => true]); }
    @file_put_contents($f, $mp3, LOCK_EX);
    @file_put_contents($cf, (string)($used + mb_strlen($text)), LOCK_EX);
  }
  header('Content-Type: audio/mpeg'); header('Cache-Control: public, max-age=604800'); header('Content-Length: ' . filesize($f));
  readfile($f); exit;
}
out(['error' => 'unknown action'], 400);
