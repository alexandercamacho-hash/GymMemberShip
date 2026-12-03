# Contributing to FltTrack

FltTrack is the IT 107 final laboratory project for a gym membership system. Keep
changes small, explain the security impact, and leave the handout artifacts in sync.

## Local setup

1. Start **Apache** and **MySQL** in XAMPP.
2. Import `database/gym_membership.sql`.
3. Copy `config.sample.php` to `C:\xampp\secure\flttrack\config.php` and fill in
   the real database and SMTP values. The real `config.php` must never be committed.
4. Open `http://localhost/GymMembership/`.
5. Run the checks in `docs/13-testing-guide.md` before opening a pull request.

## Coding rules

- PHP 8.4, `declare(strict_types=1);`, four spaces, no closing `?>` in PHP-only files.
- Every SQL statement uses a prepared statement; never concatenate user input.
- Escape output with `e()` and use `url()` for application links.
- Keep CSS and JavaScript in `css/` and `js/`; no inline styles or scripts.
- New rules must update both browser-side and server-side validation, and the exact
  messages in `php/validation.php` and `docs/06-error-message-mapping.md`.
- Do not weaken the fixed values in `php/bootstrap.php`: 3/6/9 failures, 15/30/60
  seconds, 10 failures in 10 minutes, 5-minute OTP, 15-minute idle timeout.

## Secrets and demo data

- Never commit `config.php`, an SMTP password, a Gmail App Password, an encryption
  key, a session cookie, or a GitHub token.
- Never paste a real App Password into an issue, a screenshot or a commit message.
- The three `@flttrack.local` accounts are intentional demo data. Keep their real
  inboxes out of the repository.
- `DEMO_MAIL_REDIRECT` is a real address used only for demo delivery. Treat it as
  contact data, not as a secret.

## Commit style

Write an imperative subject under about 70 characters, for example
`Validate the ZIP code on the server`. One commit should contain one coherent
change. Do not create empty, backdated or duplicate commits to inflate a count;
the journal must describe the real history.

## Pull request checklist

- [ ] `php -l` passes for every changed PHP file.
- [ ] `php tests/validation_test.php` passes.
- [ ] `php tests/lockout_policy_test.php` passes.
- [ ] `php scripts/security_check.php` passes.
- [ ] New screenshots are added under `docs/evidence/` with updated SHA-256 values.
- [ ] The client and server error messages match the handout.
- [ ] No secrets, tokens, personal inboxes or real OTPs are present.

## Reporting a vulnerability

Do not open a public issue for a security problem. Follow `SECURITY.md` and use a
private report. Include the affected page, the steps to reproduce, and the impact.
