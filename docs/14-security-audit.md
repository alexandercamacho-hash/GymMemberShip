# Security Audit Report - FltTrack

**Date:** 03 December 2026  
**Scope:** the PHP 8.4 / MySQL application in this repository, its `.htaccess`
rules, the sample configuration, the SQL schema and the static test evidence.  
**Method:** source review, PHP lint, database-free unit tests and the repository's
static security checker. This was not a third-party penetration test and no live
account was attacked.

## Checks performed

| Check | Command | Result |
|---|---|---|
| PHP syntax | `php -l` on every PHP file | Pass |
| Validation rules | `php tests/validation_test.php` | 72 passed, 0 failed |
| Lockout tiers | `php tests/lockout_policy_test.php` | 12 passed, 0 failed |
| Static security baseline | `php scripts/security_check.php` | 303 passed, 0 failed |
| Response headers | `Invoke-WebRequest .../login.php` | `X-Robots-Tag: noindex, nofollow` present |

## What was verified

- Every SQL statement in the reviewed code uses a prepared statement; user input is
  never concatenated into SQL.
- Registration and login use `password_hash()` / `password_verify()`. OTPs and
  security answers are stored as hashes, not plaintext.
- Medical notes are encrypted with AES-256-GCM through `php/encryption.php`; the
  key is loaded from outside the web root.
- Login regenerates the session ID and the cookie is HttpOnly and SameSite=Lax.
- The fixed tiers are 15 seconds after 3 failures, 30 seconds after 6, and 60
  seconds after 9; the per-IP block is 10 failures in 10 minutes.
- The activity log is append-only in application code and the dashboard is
  read-only; the admin page re-checks the role on every request.
- `.htaccess` disables directory listing, denies direct access to configuration
  and secret files, and returns 404 for `config/`, `includes/`, `database/`,
  `scripts/` and `secure/`.
- The real `config.php`, `secure/`, logs and `vendor/` are ignored by Git.
- The browser and server produce the same field-level error text, including the
  en dash in range messages.
- Responses carry `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`,
  `Referrer-Policy: no-referrer` and `X-Robots-Tag: noindex, nofollow`.

## Findings

| ID | Severity | Finding | Status |
|---|---|---|---|
| A-01 | Low | `get_lockout_seconds()` duplicated the 3/6/9 tier table in more than one place, so a future edit could leave the page and the database disagreeing. | **Fixed** by extracting `lockout_seconds_for_failures()` and adding 12 tests. |
| A-02 | Low | Private pages had no explicit noindex header, so a crawler could ignore `robots.txt` and index a dashboard URL. | **Fixed** with `X-Robots-Tag: noindex, nofollow` on every PHP response and a `robots.txt` policy. |
| A-03 | Medium | The demo switch is on: `DEMO_UNLIMITED_OTP_RESEND` is `true`, both demo timers are 10 seconds, and `DEMO_MAIL_REDIRECT` points at a real inbox. | **Open by design**; the README and submission checklist require setting these to the graded values before the defense. |
| A-04 | Medium | No Content-Security-Policy is sent. A CSP would need a nonce or hash review of every page and asset before it can be enabled without breaking the UI. | **Open**; tracked as the next hardening step. |
| A-05 | Low | The handout and database still use the sample Student No. `2023-0147`. | **Open**; replace it if the registrar issued a different number. |
| A-06 | Low | Alert delivery has not been proven against a live Gmail account in this pass; the demo path and the mailer are present, but the App Password is not configured. | **Open**; run `setup_mail.php` with the real App Password and send one test. |
| A-07 | Info | The suite is database-free, so it does not exercise a real MySQL connection, a live OTP row or the 60-second dashboard refresh. | **Accepted** for the lab; the manual matrix covers these flows. |

No critical or high-severity code-level issue was found in this pass. That is not
proof that none exists; it means the reviewed paths, headers, schema and secret
placement passed the checks above.

## Before the graded run

1. Set `DEMO_UNLIMITED_OTP_RESEND` to `false`.
2. Set `DEMO_GRACE_SECONDS` and `DEMO_SESSION_SECONDS` to `0`.
3. Decide whether `DEMO_MAIL_REDIRECT` should stay; never leave the real address
   in a public screenshot.
4. Confirm `DEMO_OTP_ON_SCREEN` is `false` and the real Gmail App Password is
   outside the web root.
5. Run the three commands at the top of this report after the configuration
   change, then repeat the manual matrix in `docs/13-testing-guide.md`.
6. Replace the sample Student No. and let the instructor sign the handout.

## Evidence handling

Do not attach an OTP, a session cookie, an App Password, an encryption key or a
real member record to this report. The screenshots in `docs/evidence/` use demo
accounts only and show no SMTP secret.

## Limitations

- Static review cannot prove the absence of logic flaws, race conditions or
  authorisation gaps in untested branches.
- No load, fuzzing, dependency-CVE or live penetration testing was performed.
- The OTP and email paths were reviewed and unit-tested, but live delivery depends
  on the Gmail account.
- This report is a student self-audit, not an external certification.
