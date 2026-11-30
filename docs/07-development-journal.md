# Development Journal

> Replace the placeholder dates with your own checkpoint weeks. Write each entry in your own words — it is read for honesty, not polish.

## Week 1 — Proposal, settings and Git
**Built:** Chose FltTrack Gym Membership System, applied the handout's fixed security settings, wrote System Proposal, created `.gitignore`, `config.sample.php`, secure config outside the web root, and imported the first database schema. Sent a test email through PHPMailer.
**Stuck:** Gmail rejected the normal account password; fixed by using a 16-character App Password.
**Solved:** Moved the real config to `C:\xampp\secure\flttrack\config.php`.
**Learned:** Secrets must never enter the web root or Git history.
**Commits:** ___

## Week 2 — Registration
**Built:** All core fields, five gym fields, Privacy Notice + consent, live username check, password meter, GD image CAPTCHA, honeypot, server-side validation with per-field messages, AES encryption of Medical Notes, registration OTP.
**Stuck:** Registered question text was null because lowercase array keys were used; fixed by using the uppercase A/B/C keys.
**Solved:** Transaction now inserts user, answers and password history together.
**Learned:** Browser validation is convenience; only server validation counts.
**Commits:** ___

## Week 3 — Login, lockout and recovery
**Built:** Two-step login (password then OTP), tiered lockout, alert emails, Forgot Password → question → OTP → Change Password, password history, append-only activity log.
**Stuck:** OTP flow needed a guard so the next URL could not be typed directly. The reset-code page also printed “Trying to access array offset on null” with a blank email because the shared header replaced the page's `$user` row with the logged-out user.
**Solved:** Session `pending` / `reset` stages regenerated at each step and consumed after success. The header now sets `$user` only when the page has not already loaded it, so both reset and log-in OTP pages show the target inbox.
**Learned:** Authentication is a chain; every link must be enforced on the server.
**Commits:** ___

## Week 4 — Monitoring and hardening
**Built:** Admin-only dashboard with summary cards, Chart.js bar chart, top IPs, flags, filters and 60-second JSON refresh; CLI `scripts/monitor.php` detecting four patterns; security headers, CSRF, IP blocks and hidden error log.
**Stuck:** Header duplication from `.htaccess` and PHP; removed the Apache copy.
**Solved:** Verified X-Frame-Options and nosniff once in the network tab.
**Learned:** Monitoring is accountability — even viewing logs is logged.
**Commits:** ___

> **Git requirement:** at least 30 commits across at least 4 weeks with clear messages. Initialise your own repository from this folder and record the real commit counts above.
