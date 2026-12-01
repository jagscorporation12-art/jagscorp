# Solar Consult — client assessment + Engr. Sol AI assistant

Live at `https://solarmallph.com/consult/` (keep the trailing slash).

- `index.html` — client questionnaire, estimate, packages, brands, call booking, Engr. Sol (voice, live replies, EN/Tagalog)
- `api.php` — AI chat (Claude API, key stays on the server) and booking saves
- `admin.php` — password-protected bookings list
- `private/config.sample.php` — copy to `private/config.php` on the server and add the API key + admin password (never commit config.php)
