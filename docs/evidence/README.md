# FltTrack UI Evidence

Screenshots captured from the running FltTrack system on **03 December 2026** at
`http://127.0.0.1:8080/GymMembership/`. The application was served by PHP 8.4 on
XAMPP with the `gym_membership` MySQL database.

| File | Screen | What it shows | Size |
|---|---|---|---|
| `01-login-page.png` | Login | FltTrack sign-in card, username and password fields, CAPTCHA, demo account hint, and the note that three failed attempts lock the account for 15 seconds. | 1280 x 800 |
| `02-dashboard-admin.png` | Admin dashboard | Overview cards, recent payments, newest members, expiring subscriptions, and the **Security Monitoring** button. The session overlay was hidden before capture. | 1280 x 800 |
| `03-registration-page.png` | Registration | Six-step form (Account, Personal, Address, Membership, Security, Verify), including the ID Number, Email, Username and Password placeholders. | 1280 x 800 |
| `04-ui-overview.png` | Composite | Login, registration and admin dashboard arranged on one page. This is the image embedded on the last page of the completed handout. | 1800 x 1125 |

## Integrity

```text
8C407DEE7D483CE1544431255281E47BC21149846C7F050D8C63F9DED2777C34  01-login-page.png
6810ABEE0888192536A815050DA4E4E785E680D4324101C71E63A4B0B00555C9  02-dashboard-admin.png
AA8017558D84B07E54705947C2EAE6022CF3FC7F8851E89725ECEF6390EA1F4F  03-registration-page.png
3F12AAB3BC91E852E98011818AC74185C09740EFB225808808EB9109197A5B4F  04-ui-overview.png
```

Verify a file on Windows with:

```powershell
Get-FileHash .\docs\evidence\01-login-page.png -Algorithm SHA256
```

## Capture notes

- The admin session was created with the seeded demo account `admin01`; the
  password and OTP are documented in `docs/08-test-accounts.md`, not in this file.
- The dashboard screenshot uses seeded demo members and payments only.
- The session-countdown overlay was hidden with its own `d-none` class before
  the dashboard capture so the monitoring screen stays readable.
- No SMTP password, app password, encryption key, session cookie or one-time
  code appears in any screenshot.
- These are real browser captures, not mockups. The same screens are reachable
  from the local application.
