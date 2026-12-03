# Troubleshooting - FltTrack on XAMPP

Run all commands from `C:\xampp\htdocs\GymMembership`. Use the PHP bundled with
XAMPP: `C:\xampp\php\php.exe`.

## The page is blank or shows "A system error occurred"

1. Open `C:\xampp\secure\flttrack\error.log` and read the newest line.
2. Confirm Apache and MySQL are running in the XAMPP Control Panel.
3. Run `C:\xampp\php\php.exe -l` on the file you last changed.
4. Do not enable `display_errors` on the live demo; the generic message is
   deliberate. Fix the cause, not the message.

## "A database connection failed" / unknown database

Import the schema again:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE C:/xampp/htdocs/GymMembership/database/gym_membership.sql"
```

This drops and recreates the `gym_membership` tables; do not run it against a
database you need to keep.

## Access denied for user 'root'

The sample config uses an empty MySQL root password, which is the default for
XAMPP. If your MySQL root account has a password, put the real value only in
`C:\xampp\secure\flttrack\config.php`, never in `config.sample.php`.

## Login succeeds but the dashboard immediately signs out

The demo clock is intentionally short. Check the two constants in
`php/bootstrap.php`:

```php
define('DEMO_GRACE_SECONDS', 10);
define('DEMO_SESSION_SECONDS', 10);
```

Set both to `0` for the graded 15-minute idle timeout. Also confirm the machine
clock and time zone are correct; the countdown is server-calculated.

## The OTP page says the email failed

1. Run `http://localhost/GymMembership/setup_mail.php` on localhost only and
   re-enter the Gmail address and 16-character App Password.
2. Confirm 2-Step Verification is on and the App Password is for **Mail**.
3. School or Workspace accounts often block App Passwords; use a personal Gmail
   account for the demo, or use the documented demo OTP box.
4. Never paste the App Password into a chat, a screenshot or a commit.

## The OTP code never arrives

- Check spam and the exact address shown on the account.
- Demo rows end in `@flttrack.local`; those inboxes cannot receive mail. Use
  `DEMO_MAIL_REDIRECT` in `php/bootstrap.php` for a real inbox.
- Confirm the code has not expired (5 minutes) and has not already been used.
- Resend is unlimited only while `DEMO_UNLIMITED_OTP_RESEND` is `true`.

## CAPTCHA image is broken or unreadable

Enable the GD extension in `C:\xampp\php\php.ini` (remove the leading `;` from
`extension=gd`), restart Apache, and refresh the page. If GD is unavailable, the
project still has a text fallback, but the image is the graded experience.

## CSS or JavaScript is not loading

Check that you opened the app through `http://localhost/GymMembership/`, not by
double-clicking a PHP file. Confirm `css/app.css` and `js/app.js` exist and that
`.htaccess` does not block `assets/`, `css/`, `js/` or `images/`.

## The lockout countdown seems stuck

The value comes from `users.locked_until` on the server. Refresh once and compare
the database clock with the browser clock. To reset only a demo account:

```sql
UPDATE users SET failed_attempts = 0, locked_until = NULL
WHERE username = 'admin01';
```

## Git push fails with `schannel: AcquireCredentialsHandle`

This host has a schannel credential problem. Use the installed Git Credential
Manager and the OpenSSL backend for the push:

```powershell
git -c http.sslBackend=openssl push origin main
```

If Git asks for credentials, sign in through Git Credential Manager. Never put a
token in the remote URL, a script, a screenshot or the handout.

## The handout's page numbers or Table of Contents are stale

Open the `.docx` in Word, right-click the Table of Contents and choose
**Update Field > Update entire table**. The screenshots and appendices are already
in the document; only the page references need recalculating.

## The handout says 35 commits, but GitHub shows fewer

The count in the handout is regenerated after the final push. Fetch and check:

```powershell
git fetch origin
git rev-list --count origin/main
```

If the number is lower, the latest push did not reach GitHub. Fix authentication
and push again; do not edit the handout to claim a count that is not there.

## Still stuck?

Write down the exact URL, the visible message, the newest error-log line (redact
secrets) and the last command you ran. That makes the problem reproducible.
