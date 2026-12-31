# Access gate — change summary (2026-11-21)

- Added `tfl-gate.php` (login + enforcement) and `tfl-gate.config.php` (user id, bcrypt hash of the access key, cookie secret, exemptions, on/off).
- `inc/bootstrap.php`: `tflg_enforce()` runs first (`api.php` callers get a 401 JSON). `.htaccess` denies the config file.
- The shared top bar shows a **Sign out** button automatically (rule in the main site's `cms/shared-src/topbar.config.json`; nothing to configure in this app).
- Login: user id + access key, 12 h signed cookie, rate-limited (5 fails → 15 min lock). Logout: `tfl-gate.php?_tflg=logout`.
- Switch off: `'enabled' => false` in `tfl-gate.config.php`. Rotate key: `php tfl-gate.php --set-key` and paste the hash.
- **Keep `tfl-gate.config.php` private.** The access key itself is not in this zip.
- Spec: CR-0004 in the main site's `docs/specs/`.
