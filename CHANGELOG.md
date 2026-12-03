# Changelog

All notable changes to FltTrack are recorded here. The project was built as one
consolidated IT 107 laboratory submission on **2026-12-03**; the Git commit
timestamps are the authoritative record, not a backdated week-by-week history.

## [1.0.0] - 2026-12-03

### Added

- Six-step registration with all core and gym-specific fields, placeholder text,
  tab unlocking, CAPTCHA, privacy consent and live username availability.
- Password + email OTP login, registration OTP, Forgot Password with three
  security questions, reset OTP and a one-time Change Password page.
- Fixed 3/6/9 failure lockout with 15/30/60-second countdown, per-IP blocking at
  10 failures in 10 minutes, security alert email on the third failure, and the
  Forgot Password link after two failures.
- Member portal with real check-in/check-out, calories and goal progress, plus
  the read-only FltTrack admin dashboard and Security Monitoring view.
- CLI monitor (`scripts/monitor.php`) for IP thresholds, targeted accounts, OTP
  guessing and off-hours activity; deduplicated flags are written per day.
- AES-256-GCM encryption for medical notes and a last-3-password history check.
- Completed handout appendices A-H with the student details, 13 protections,
  four journal phases, privacy notice, exact error messages and UI evidence.

### Security

- Prepared statements for every query, `password_hash()`/`password_verify()`,
  hashed OTPs and hashed security answers.
- Session ID regeneration on login, HttpOnly/SameSite cookies, no-store on
  authenticated pages, role guards and a 15-minute idle timeout.
- Generic user-facing errors, a private error log outside the web root, and
  security headers including noindex/nofollow.
- `.htaccess` blocks directory listing and the `config/`, `includes/`, `database/`,
  `scripts/` and `secure/` paths.

### Documentation

- Proposal, security settings, threat model, design decisions, privacy note,
  error mapping, journal, test accounts and self-test checklist under `docs/`.
- Demo script, troubleshooting guide, testing guide, security audit and final
  submission checklist.

### Quality

- Validation and lockout-policy test suites.
- Static security checker and GitHub Actions quality workflow.
- Database indexes for the security, OTP and monitoring queries.

### Known limitations

- Live alert-email delivery needs a real Gmail App Password; the demo path shows
  the OTP on screen only when sending fails.
- The Student No. `2023-0147` is the sample used in the handout and must be
  confirmed with the registrar.
- The repository history is consolidated; it does not claim four separate
  calendar weeks or any artificial commits.
