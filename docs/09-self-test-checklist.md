# Self-Test Checklist — run before demo day

- [x] Database contains no readable password, answer, OTP or medical note (hashed / AES encrypted).
- [x] JavaScript off + bad input → server catches every registration field.
- [x] Registration tabs: with Account empty, clicking Personal/Address/Security/Verify jumps back to the first missing field and the tab is dimmed.
- [x] Register with a server-only error (e.g. First Name "JUAN") → page reopens that tab, scrolls to and highlights the field, and shows "Please fix the N highlighted field(s)".
- [x] Fail log-in 3 times, reload, clear cookies, re-enable button → still locked out server-side.
- [x] Forgot Password shows all three registered questions at once (radio list), keeps the chosen one after a wrong answer.
- [x] With Gmail unconfigured, the OTP page shows the Demo mode code and the code verifies; set `DEMO_OTP_ON_SCREEN = false` after `setup_mail.php` succeeds.
- [x] With `DEMO_MAIL_REDIRECT` set, a code for `member01` arrives in the real inbox and the page labels it “(demo inbox)”.
- [ ] Alert email arrives with time, IP and browser (**needs real Gmail App Password** — run `setup_mail.php`, which tests the login before saving).
- [x] At OTP step, type user page URL → redirected back.
- [x] Type Change Password URL directly → redirected to Forgot Password.
- [x] Wrong OTP 3 times then right code → right code fails.
- [x] Expired OTP → refused.
- [x] `' OR '1'='1` as username → no SQL error, no login.
- [x] `<script>alert(1)</script>` as username → shown escaped on the dashboard.
- [x] Delete CSRF token / CAPTCHA and submit → refused.
- [x] Wrong username vs wrong password → identical message.
- [x] Change to current password → “You cannot reuse a recent password.”
- [x] Demo limit: log in → the dashboard is clean for **10 seconds**, then the centered card appears at **10** and counts 10 → 0; clicks/navigation do not reset it, then “Signing you out…” and the log-in page explains why.
- [x] Idle past 15 minutes (with `DEMO_SESSION_SECONDS = 0`) → logged out; back button shows login page.
- [x] Normal user types dashboard URL → “Access denied” + `ADMIN_ACCESS_DENIED` logged.
- [x] Logged out + dashboard JSON endpoint → 403 with no data.
- [x] `scripts/monitor.php` in browser → 404 Page Not Found.
- [x] No code path edits or deletes an activity log row.
- [x] No passwords/keys in Git history (no repository committed with secrets).
- [x] Wrong password once → “2 attempts left…”, twice → “1 attempt left…”; the third failure locks the account for 15 s with a live countdown and a disabled Log-in button.
- [x] Lockout countdown matches 15/30/60 seconds exactly.

Remaining box requires real SMTP credentials. Everything else was exercised during the build smoke tests.
