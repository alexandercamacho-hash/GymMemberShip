# Testing Guide - FltTrack

This guide separates fast, database-free checks from the manual browser run. Run
the fast checks after every change; run the manual matrix before the defense.

## Automated checks

```powershell
C:\xampp\php\php.exe tests\validation_test.php
C:\xampp\php\php.exe tests\lockout_policy_test.php
C:\xampp\php\php.exe scripts\security_check.php
```

All three exit with code `0` on success and `1` on failure. The validation and
lockout suites do not connect to MySQL and do not send email.

Lint every PHP file (the CI workflow does the same on Ubuntu):

```powershell
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\vendor\\' } | ForEach-Object {
    & 'C:\xampp\php\php.exe' -l $_.FullName
}
```

## What the automated tests cover

| Suite | Coverage |
|---|---|
| `tests/validation_test.php` | ID, three name fields, name extension, birthdate/age, address fields, ZIP, email, username, password strength, contact number, plan, start date, medical notes, goals, security answers, question bank and answer normalization. |
| `tests/lockout_policy_test.php` | The 3/6/9 failure tiers map to 15/30/60 seconds; non-tier counts return `null`. |
| `scripts/security_check.php` | Secret-file placement, `.htaccess`, cookie flags, security headers, schema tables and forbidden weak patterns. |

## Manual browser matrix

Use only the documented demo data. Take a fresh screenshot only when the UI
changes; update `docs/evidence/README.md` and the handbook image if you do.

### Registration

1. Open **Register** and confirm every visible input has placeholder text.
2. Submit an empty form; the first invalid tab must open and scroll to the field.
3. Enter `2023-0147` twice; the duplicate message must be exact.
4. Enter a name with a digit, double space and three identical letters; confirm the
   three exact messages appear one at a time.
5. Leave consent unchecked and confirm `You must agree to the Privacy Notice to register.`
6. Submit a wrong CAPTCHA and confirm the generic CAPTCHA message.
7. Complete the form with a fresh ID only if the instructor asks; then verify the
   registration OTP and confirm the account becomes active.

### Login and lockout

1. Use a private window and enter `admin01` with a wrong password three times.
2. Confirm the labels **Attempt 1 of 3**, **Attempt 2 of 3**, **Attempt 3 of 3**.
3. On the third failure, confirm the 15-second countdown and that the alert email
   is addressed to the account email (check the mail log, not a public inbox).
4. Confirm the Forgot Password link appears after two failures.
5. Wait for the countdown, log in correctly, complete the OTP and confirm the
   dashboard opens.
6. Log out and request the admin URL directly; confirm **Access denied**.

### Session and monitoring

1. Leave the dashboard idle; confirm the 10-second demo warning and countdown.
2. Confirm logout clears the session and the Back button does not restore data.
3. Open **Security Monitoring**; confirm the chart, filters and 60-second refresh.
4. Run `C:\xampp\php\php.exe scripts\monitor.php` and confirm a clean report
   with no duplicate flags for the same day.

### Password reset

1. Request a reset for `member01`; answer all three questions correctly.
2. Confirm the reset OTP is required and expires after 5 minutes.
3. Try one of the last three passwords; confirm it is refused.
4. Set a new password, log in and confirm the success alert is logged.

## Negative checks

- Submit a request with JavaScript disabled; the server messages must still appear.
- Try an ID with lowercase letters, a seven-digit ZIP and a future birthdate.
- Try a username with an underscore, a leading digit and 21 characters.
- Try a password without a symbol and one longer than 64 characters.
- Try to open `config.sample.php`, `database/` and `scripts/` directly; all must
  return 404 or 403, never source code.

## Evidence

Record the date, the browser, the account used and the exact message for each
failure. Never save a real OTP, session cookie or App Password in the evidence.
The summary table is in `docs/09-self-test-checklist.md`; the UI captures are in
`docs/evidence/`.

## Continuous integration

`.github/workflows/quality.yml` runs PHP lint, both test suites and the static
security check on every push and pull request. A red check blocks the submission.
