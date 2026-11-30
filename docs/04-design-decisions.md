# Design Decisions — every “Your call” answered

## Password hashing algorithm and settings
`password_hash()` with `PASSWORD_DEFAULT` (currently bcrypt, cost 12). It is adaptive, salted per password, and the hash embeds its own settings, so increasing the cost later does not break old logins. Plain text or fast general-purpose hashes (MD5/SHA) are not acceptable.

## What makes a password Weak / Medium / Strong
- **Weak:** fewer than 8 characters, or missing mixed case, or missing both a digit and a symbol. Weak is rejected by browser and server.
- **Medium:** at least 8 characters and mixed case, but missing a digit or symbol.
- **Strong:** at least 8 characters with uppercase, lowercase, digit and symbol. Maximum 64 characters.
The minimum (8) is the fixed handout value. The browser meter reads it from a data attribute and the server repeats the same rule in `password_rules_error()`, so JavaScript-off submissions cannot cheat.

## Why hash security answers
An answer is a password the owner cannot change easily. If the database leaks, a plaintext answer can be used for recovery and reused on other sites. Hashing with lowercase-normalized input makes “Bantay” and “bantay” match without keeping the readable answer.

## Does a failed CAPTCHA count as a failed log-in?
No. A bot or a careless user can fail the image check without guessing a credential. It is logged as `CAPTCHA_FAILED` separately, so the lockout counters remain meaningful for real password/OTP/answer guesses.

## Is disabling the back button enough?
No. The back button only affects the browser’s display. Protection is server-side: every protected page calls `require_login()`, which checks a server session and idle timestamp before sending any HTML. Logout destroys the session cookie and data, so a cached back-button request has no valid session to present.

## How the verified user reaches Change Password
After password → question → OTP all succeed, the server stores a one-time `reset` stage in the session and regenerates the session ID. `change_password.php` refuses direct access unless that stage exists; after success the stage and OTP are consumed, so reload/back cannot replay the flow.

## Protecting the log itself
The application database user should have `SELECT` and `INSERT` only on `activity_log` — no `UPDATE`, no `DELETE`. The dashboard is read-only and the code never issues a modifying query against the log. In this XAMPP build the root user is used for convenience; in production a dedicated least-privilege account must replace it.

## Hashing vs encryption
Passwords, answers and OTPs are **hashed** because the app only ever compares them — reversal is neither needed nor safe. Medical Notes are **encrypted** because the owner must see the original text again; AES-256-CBC with a random IV and a key stored outside the web root provides reversible protection.

## Running the monitoring script automatically
On Windows, Task Scheduler → Basic Task → trigger “Every 15 minutes” → action `Start a program`: `C:\xampp\php\php.exe`, arguments `C:\xampp\htdocs\GymMembership\scripts\monitor.php`. On Linux cron: `*/15 * * * * /usr/bin/php /path/to/scripts/monitor.php`. During the demo it is run by hand from a terminal.

## Can a JavaScript file really be hidden?
No. A `<script src>` request and a typed address are the same HTTP request; blocking the file would break the page. `scripts/monitor.php` *is* blocked because no page loads it through the browser — it is CLI-only. The real protections are server-side validation, CSRF, CAPTCHA, session checks and role guards, never the visibility of a JS file.
