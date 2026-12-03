# Live Demo Script - FltTrack

A 12-minute run for the IT 107 final defense. Keep the browser at
`http://localhost/GymMembership/` and keep `docs/08-test-accounts.md` open on a
second screen. Never open `setup_mail.php` or the real `config.php` during the demo.

## Before the room opens

- [ ] Apache and MySQL are running in XAMPP.
- [ ] `database/gym_membership.sql` is imported and the demo rows exist.
- [ ] The three demo accounts log in once, so you know the current state.
- [ ] The Gmail App Password is configured, or you have agreed to use the demo OTP.
- [ ] The admin dashboard has data and the **Security Monitoring** button works.
- [ ] Screen resolution is at least 1280 x 800; hide the browser bookmarks bar.
- [ ] Close personal tabs, email inboxes and any file containing real secrets.

## Minute 0-1: Home and privacy notice

1. Open the home page and point out the FltTrack hero and the two entry points.
2. Open **Privacy Notice**. State that consent is required under RA 10173 and that
   medical notes are encrypted at rest.
3. Say the Student No. is `2023-0147` and the prospect is the assigned gym.

## Minute 1-4: Registration

1. Open **Register**. Point out the six tabs and the fact that a tab only unlocks
   after the previous one is filled correctly.
2. Show that **every field has a placeholder**; do not type a real person's data.
3. Use the demo values for First Name, Middle Name, Family Name, ID Number,
   birthdate, address and contact number. Show a deliberate error and the exact
   message under the field.
4. Show the **Privacy Notice** checkbox error:
   `You must agree to the Privacy Notice to register.`
5. Show the CAPTCHA refresh control and submit the correct code.
6. Stop before creating another live account unless the instructor asks. The
   database already has the three documented demo accounts.

Expected visible text for the error checks:

```text
ID Number must follow the format xxxx-xxxx.
First Name must be 2-50 characters.
Numbers are not allowed in First Name.
Double space is not allowed.
Contact number must be 11 digits and start with 09.
CAPTCHA verification failed. Please try again.
```

## Minute 4-6: Login lockout

1. Open **Login** in a fresh private window.
2. Enter `admin01` and a wrong password three times. After each failure, point to
   the attempt label: **Attempt 1 of 3**, **Attempt 2 of 3**, **Attempt 3 of 3**.
3. On the third failure, show the live **15-second** countdown. State that the next
   tiers are **30 seconds at 6 failures** and **60 seconds at 9 failures**, and that
   10 failures from one IP in 10 minutes blocks the IP.
4. Show that the Forgot Password link appears after two failures and that the
   password error is generic: `Invalid username or password.`
5. Wait for the countdown to finish before continuing.

If the account is already locked, reset only the demo state:

```sql
UPDATE users SET failed_attempts = 0, locked_until = NULL
WHERE username = 'admin01';
```

## Minute 6-9: Admin login and OTP

1. Enter the correct password for `admin01`.
2. Show the OTP page and say the code expires in **5 minutes**, is single-use and
   is stored only as a hash. Resend is unlimited only in demo mode.
3. Enter the OTP from the real inbox (or the yellow demo box if sending failed).
4. On success, point out that the session ID is regenerated and the dashboard
   opens as the admin.

## Minute 9-11: Dashboard and monitoring

1. Point out the summary cards, recent payments, newest members and expiring
   subscriptions. State that the interface is **read-only** for monitoring; it does
   not edit the member tables.
2. Open **Security Monitoring**. Show the 24-hour chart, top IPs, flags and event
   filters, then let the 60-second auto-refresh run once.
3. Say the same data is available from the CLI:
   `php scripts/monitor.php`.
4. Log out. Reopen the dashboard URL directly to show **Access denied**.

## Minute 11-12: Evidence and close

1. Open `docs/evidence/04-ui-overview.png` and show the same three screens.
2. State that the handout is `IT107_FltTrack_Security_Handout_Completed.docx`
   and the last page contains the login, registration and dashboard captures.
3. Close with the strongest controls: prepared statements, hashed OTPs, fixed
   lockout tiers, encrypted medical notes, append-only activity log and role guard.

## If a step fails

- **OTP not received:** check the spam folder, then use the documented demo mode.
  Do not read the App Password on screen.
- **Countdown looks stuck:** refresh once; the remaining time is server-calculated.
- **Dashboard shows no rows:** re-import the demo SQL, not a production backup.
- **Email alert is slow:** wait up to 15 seconds; do not click the button twice.

See `docs/12-troubleshooting.md` for the full recovery list.
