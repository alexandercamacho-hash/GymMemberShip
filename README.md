# FltTrack — Secure Registration, Authentication and Monitoring System

IT 107 Final Laboratory Project. Native PHP 8 + MySQL/MariaDB + Bootstrap 5, built to run directly in XAMPP without Composer. Implements the attached student handout: registration, email OTP, CAPTCHA, two-step login, lockout, alerts, password recovery, the 13 required protections, an admin monitoring dashboard, and a CLI monitoring script.

## Quick start

1. Start **Apache** and **MySQL** in XAMPP.
2. Import `database/gym_membership.sql` (phpMyAdmin or `C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE C:/xampp/htdocs/GymMembership/database/gym_membership.sql"`).
3. Set the Gmail account used for OTP and alert emails: open **`http://localhost/GymMembership/setup_mail.php`**, enter the Gmail address and its **16-character App Password**, then click **Save & send test**. The page saves `C:\xampp\secure\flttrack\config.php` and sends a real test email before saving, so a wrong password is rejected immediately. Requirements: 2-Step Verification ON, App Password created at myaccount.google.com/apppasswords (never the normal Gmail password); school/Workspace accounts may block App Passwords. The page is loopback-only and can be deleted after setup. **If Gmail is not ready,** the app still works: whenever the email cannot be sent, the OTP page shows the 6-digit code in a yellow **Demo mode** box. Set `DEMO_OTP_ON_SCREEN = false` in `php/bootstrap.php` for the graded run once real email arrives. Demo rows use `@flttrack.local` inboxes that cannot receive mail, so `DEMO_MAIL_REDIRECT` (same file) sends their messages to one real address; set it to `''` to turn that off.
4. Also put the student name in the config; reCAPTCHA keys are **not** used — this build draws its own PNG CAPTCHA in PHP, so those keys can stay empty.
5. Open `http://localhost/GymMembership/`.

## Demo accounts

| Role | Username | Password |
|---|---|---|
| Admin | `admin01` | `AdminPass123!` |
| Member | `member01` | `MemberPass123!` |
| Member | `member02` | `MemberPass2!` |

Security answers (all demo accounts): A = `adobo`, B = `cruz`, C = `sampaguita`.

## Implemented flows

- **Home / Privacy / Register**: tabbed form where a tab only unlocks after the previous steps are filled correctly (clicking a locked tab jumps to the first missing field), all core + 5 gym-specific fields, browser and server validation, server errors reopen the tab, scroll to and highlight the first wrong field, per-field error messages, live username check, password strength meter, required RA 10173 consent with timestamp, honeypot, image CAPTCHA, AES-256-encrypted Medical Notes, registration OTP.
- **Login**: generic error messages, CAPTCHA, Show Password, Forgot Password link after 2 failures, server lockout at 3/6/9 failures (15/30/60 s), email OTP before session creation, session ID regeneration.
- **Forgot / Change Password**: identify → security question (all three registered questions listed at once, hashed answer) → reset OTP → one-time Change Password page; last 3 passwords refused; alert email on success.
- **Member portal**: FltTrack dark UI, hero, `12 Workouts / 842 Calories / Goal Progress`, real check-in/out with calories, progress/membership details, nutrition/settings placeholders.
- **Admin portal**: overview + read-only monitoring dashboard with summary cards, Chart.js 24-hour bar chart, top IPs, script flags, event filters and 60-second JSON auto-refresh. Dashboard opens and denied attempts are logged.
- **CLI monitor**: `php scripts/monitor.php` detects IP threshold, targeted account, OTP guessing and off-hours login; writes deduplicated flags and prints a report. Blocked from the browser (404).

## Security settings (updated handout §2.3)

No seed and no formulas: every value is fixed. Username 6–20, password 8–64, name fields max 50, Forgot Password after 2 failures, lockout 15/30/60 s at 3/6/9 failures (the form warns 2 then 1 attempt left, then shows the lock countdown), OTP 5 minutes, idle timeout 15 minutes, IP block at 10 failures in 10 minutes. The member picks **3 different security questions** from the Q1–Q8 bank. Constants live in `php/bootstrap.php`; the full table is `docs/02-security-settings.md`. **Demo switch:** `DEMO_GRACE_SECONDS = 10` + `DEMO_SESSION_SECONDS = 10`: the dashboard stays clean for 10 seconds, then a centered card counts down 10 → 0 and signs you out (server-enforced); set both to `0` for the graded 15-minute idle timeout.

## Project structure

```text
index.php, login.php, register.php, verify.php, forgot*.php,
change_password.php, logout.php, captcha.php, username_check.php
admin/     member/          pages
php/       bootstrap, db, helpers, encryption, logging, mailer,
           validation, otp, auth, captcha, layout
css/ js/   images/          assets (no inline styles/scripts)
scripts/monitor.php        CLI monitor (blocked from browser)
database/gym_membership.sql
docs/                      proposal, security settings, threat model, decisions,
                           privacy note, error mapping, journal, tests
C:\xampp\secure\flttrack\config.php   real secrets, outside web root
```

## Security notes

- Errors are hidden from users and written to `C:\xampp\secure\flttrack\error.log`.
- `.htaccess` disables directory listing and blocks `config/`, `includes/`, `database/`, `scripts/`, `secure/`.
- Security headers are sent on every PHP page: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`.
- Git: keep `config.php`, `vendor/` and logs ignored; commit only `config.sample.php`.

## Quality checks

These checks need no MySQL and no SMTP:

```powershell
& 'C:\xampp\php\php.exe' tests\validation_test.php
& 'C:\xampp\php\php.exe' tests\lockout_policy_test.php
& 'C:\xampp\php\php.exe' scripts\security_check.php
```

GitHub Actions runs the same three commands on every push (`.github/workflows/quality.yml`). `database/gym_membership.sql` builds the schema from scratch; `database/migrations/001_security_indexes.sql` adds the same indexes to an existing database.

## Submission artifacts

- [Completed handout](IT107_FltTrack_Security_Handout_Completed.docx) and its [docs copy](docs/IT107_FltTrack_Security_Handout_Completed.docx): appendices A-H, filled student details, exact error messages and the UI screenshot page.
- [UI evidence](docs/evidence/README.md): login, registration, admin dashboard, the composite image and SHA-256 checksums.
- [Security audit](docs/14-security-audit.md): checks performed, findings A-01 to A-07, residual risks and the pre-defense checklist.
- [Final submission checklist](docs/10-submission-checklist.md): deliverable status, manual steps, evidence map and known gaps.
- Git: **35 commits on `main`** at this submission pass: the 20 original commits plus 15 real review and hardening commits. The 30-commit target is met; no fake or backdated history was created.

## Before the live demo

- Add real Gmail credentials and real inbox addresses (see `docs/08-test-accounts.md`).
- Keep the 35 real commits on `main`; fill in the journal with your actual work dates, not backdated entries.
- Print/sign the System Proposal and run `docs/09-self-test-checklist.md`.
