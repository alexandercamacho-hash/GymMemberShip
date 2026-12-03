# Security Settings — handout section 2.3

The updated handout removed the student-number formulas. Every project uses the same fixed values; there is **no seed table** to compute or document.

| Setting | Value | Code constant |
|---|---|---|
| Minimum username length | 6 characters | `MIN_USERNAME_LEN` |
| Maximum username length | 20 characters | `MAX_USERNAME_LEN` |
| Minimum password length | 8 characters | `MIN_PASSWORD_LEN` |
| Maximum length of each name field | 50 characters | `MAX_NAME_LEN` |
| Failed log-ins before "Forgot Password?" appears | 2 | `FORGOT_LINK_FAILURES` |
| Lockout tier 1 (after 3 failed log-ins) | 15 seconds | `LOCKOUT_T1` |
| Lockout tier 2 (3 more) | 30 seconds | `LOCKOUT_T2` |
| Lockout tier 3 (3 more) | 60 seconds | `LOCKOUT_T3` |
| OTP expiry | 5 minutes | `OTP_EXPIRY_MIN` |
| OTP resend limit | 60-second cooldown, 3 per 15 minutes; demo build: unlimited | `DEMO_UNLIMITED_OTP_RESEND` |
| Idle session timeout | 15 minutes | `IDLE_TIMEOUT_MIN` |
| Demo session limit (this build only) | 10 s dashboard + 10 s countdown, clicks included | `DEMO_GRACE_SECONDS` + `DEMO_SESSION_SECONDS` |
| OTP shown on screen when email fails (this build only) | off; set `true` only without mail | `DEMO_OTP_ON_SCREEN` |
| Redirect for demo `@flttrack.local` inboxes (this build only) | one real inbox; `''` disables | `DEMO_MAIL_REDIRECT` |
| IP block threshold (failures in 10 minutes, any account) | 10 | `IP_BLOCK_THRESHOLD` |
| Authentication questions | the member picks 3 different questions from the bank | `auth_questions()` |

**Attempt warning:** after one wrong password the form says “Attempt 1 of 3”, after two “Attempt 2 of 3”, and the third failure locks the account with a live countdown and a disabled Log-in button. Unknown usernames only get the generic message, so the counter never confirms whether an account exists. After the countdown ends, a fresh three-attempt window starts.

**Failed-login alert:** on the third failed password attempt, the account's email address receives a security alert naming the number of failures, the lock duration, the IP address and the device. Demo `@flttrack.local` inboxes follow `DEMO_MAIL_REDIRECT`; real accounts receive it at their own email.

**Where the values live:** `php/bootstrap.php`. They are plain constants — nothing is derived from a student number, and no re-computation is needed when the student number changes.

**Demo/test switch:** `DEMO_GRACE_SECONDS = 10` and `DEMO_SESSION_SECONDS = 10` in `php/bootstrap.php`. The dashboard is usable and **shows no card for the first 10 seconds**; then the centered "Session ending" card appears at **10** and counts down to 0 before sign-out. The whole 20-second window is server-enforced, clicks and refreshes included, so the timeout can be demonstrated quickly. Set both to `0` to restore the graded 15-minute idle timeout. The clock is **armed when the first dashboard is displayed** (`demo_arm.php`), so a slow page load cannot eat the grace period. It survives refreshes and navigation. The browser uses wall-clock deadlines, so clicking around or leaving the tab in the background cannot extend it; every dashboard request re-checks the remaining time. Without JavaScript, a fallback starts the clock from the first dashboard view.

**Demo OTP resends:** `DEMO_UNLIMITED_OTP_RESEND = true` in `php/bootstrap.php` removes the 60-second cooldown and the 3-per-15-minute cap so the same email can be used repeatedly during the demo. Set it to `false` for the graded run to restore the documented limits.

**Demo mail redirect:** the seeded accounts keep their documented `@flttrack.local` addresses, but those domains cannot receive mail. `DEMO_MAIL_REDIRECT` in `php/bootstrap.php` sends every message addressed to `@flttrack.local` to one real inbox; the OTP pages show the real destination marked “(demo inbox)”. Set it to `''` when the accounts use real addresses.

**OTP fallback:** `DEMO_OTP_ON_SCREEN = true` in `php/bootstrap.php` shows the 6-digit code on the verify/login/reset page **only when the email could not be sent** (for example Gmail is still a placeholder). The code is kept in the session, expires with the OTP, and disappears as soon as an email is delivered. Set it to `false` for the graded run once `setup_mail.php` sends real mail.

**Question bank:** `auth_questions()` in `php/validation.php` holds Q1–Q8. Registration shows all eight in three dropdowns; a question chosen in one slot disappears from the other two.
