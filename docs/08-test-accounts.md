# Test Accounts and Demo Data

| Role | Username | Password | Email | Notes |
|---|---|---|---|---|
| Admin | `admin01` | `AdminPass123!` | `admin@flttrack.local` | Created directly in SQL, never through registration |
| Member | `member01` | `MemberPass123!` | `member@flttrack.local` | Alexander — 12 workouts, **842 calories**, active plan |
| Member | `member02` | `MemberPass2!` | `member2@flttrack.local` | Maria — second normal user |

The `.local` inboxes cannot receive real mail. For the demo, `DEMO_MAIL_REDIRECT` in `php/bootstrap.php` sends their OTPs and alerts to one real inbox (currently the student's own address); the OTP page shows that address with “(demo inbox)”.

Security answers for all demo accounts:
- A (Q8) — `adobo`
- B (Q3) — `cruz`
- C (Q5) — `sampaguita`

**Important for demo day:** use real inboxes you can open. Replace the `.local` demo emails, then run **`http://localhost/GymMembership/setup_mail.php`** with the real Gmail address and its 16-character App Password (2-Step Verification ON). The page tests the SMTP login and sends a test email before saving. The instructor will ask for OTP and alert emails to arrive live.

`database/gym_membership.sql` contains sample rows in every security table: users, security_answers, otps, otp_resends, password_history, activity_log, security_flags and ip_blocks.
