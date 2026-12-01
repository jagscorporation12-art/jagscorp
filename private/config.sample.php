<?php
// ===== Solar Consult settings =====
// In Hostinger File Manager: copy this file to config.php (same folder) and edit THAT copy.
// config.php is never stored in GitHub, so your key stays private and survives updates.
// 1) Paste your Claude API key (from platform.claude.com > API keys) between the quotes:
define('ANTHROPIC_KEY', 'PASTE_YOUR_CLAUDE_API_KEY_HERE');
// 2) Choose a password for the bookings page (consult/admin.php):
define('ADMIN_PASSWORD', 'CHANGE_ME');
// 3) Optional: email address to notify on every new booking (leave empty to skip):
define('NOTIFY_EMAIL', '');
define('AI_MODEL', 'claude-haiku-5-5');
define('BIZ_NAME', 'Solar Consult');
date_default_timezone_set('Asia/Manila');
define('SALT', 'change-this-to-any-random-text');
