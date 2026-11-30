# Threat Model — Appendix B

One row per protection in section 12. **C, I or A** shows which part of the CIA triad the protection mainly defends: Confidentiality, Integrity or Availability. The last column records how the defence was actually tested.

| # | Threat | Vulnerability | Countermeasure | CIA | How I tested it |
|---|---|---|---|---|---|
| 1 | Attacker injects SQL: `' OR '1'='1` | User input joined into an SQL string | Prepared statements for every query; no string concatenation | C, I | `' OR '1'='1` rejected, no SQL error shown |
| 2 | Attacker injects `<script>alert(1)</script>` into a field that the dashboard prints | Raw log or user data displayed | `e()` / `htmlspecialchars()` on every displayed value, including dashboard log rows | C, I | Script shown as text on the dashboard, never executed |
| 3 | Attacker forges a POST from another site | No per-form token | CSRF token in every POST form, compared with `hash_equals()` | I | Token deleted with browser tools → request rejected and `CSRF_REJECTED` logged |
| 4 | Attacker probes which usernames exist | Different message when the user is missing | Identical "Invalid username or password." and "Incorrect answer." everywhere | C | Wrong username vs. wrong password compared side by side |
| 5 | One machine floods many accounts | No per-IP limit | `ip_failure_count()` + `ip_blocks`; the 10-failure threshold blocks the IP for 10 minutes | A | 10 failures from one IP → blocked, `IP_BLOCKED` logged |
| 6 | Attacker steals or replays a session | Predictable or unchanged session ID | `session_regenerate_id(true)` after login and reset; HttpOnly + SameSite cookies; 15-minute idle timeout; logout destroys the session | C | Idle past 15 minutes → login page; back button shows nothing |
| 7 | Attacker reuses an old password | No reuse check | Hashes of the last 3 passwords kept and compared | C | Current password refused with "You cannot reuse a recent password." |
| 8 | Bot submits the registration form | Registration open to scripts | Hidden "Website" field; when filled the request is refused silently | I | Honeypot filled with browser tools → account not created |
| 9 | Attack goes unnoticed | No record of events | Append-only `activity_log`: event, time, IP, browser | I, A | Dashboard shows every event type required by section 13.4 |
| 10 | Attacker reads PHP or SQL errors | Raw errors shown to users | `display_errors` off; real errors go to `C:\xampp\secure\flttrack\error.log` | C | Broken input → generic message only, nothing leaked |
| 11 | Attacker reads secrets from the web root or Git | Config committed with real values | Real config outside the web root, `.gitignore`, fake `config.sample.php` | C | Searched the repository and its history for passwords and keys |
| 12 | Attacker clicks a framing overlay, or the browser MIME-sniffs a file | Page can be framed; content type guessed | `X-Frame-Options: DENY` and `X-Content-Type-Options: nosniff` on every page | C | Network tab shows both headers on every response |
| 13 | DBA reads the health notes | Sensitive field stored as plain text | AES-256-CBC with a random IV; key stored outside the web root | C | Database shows unreadable base64; owner still reads the note |

## Additional defences required by other sections

| Threat | Vulnerability | Countermeasure | CIA | How I tested it |
|---|---|---|---|---|
| Attacker guesses passwords | Unlimited log-in attempts | Lockout at 3 / 6 / 9 failures for 15 / 30 / 60 seconds, shown as a countdown | C, A | Failed 3, 6 and 9 times; countdown matched exactly |
| Bot submits a form | Visible form only | Server-verified image CAPTCHA on registration, log-in and Forgot Password | I | Removed the CAPTCHA value and submitted → refused |
| Attacker skips OTP or reset steps | Pages trust the URL | `pending_flow()` and reset-stage guards; Change Password and dashboard JSON refuse direct access | C | Typed the next page's URL → redirected |
| Attacker deletes evidence | Dashboard with edit/delete controls | Read-only dashboard; app code never runs UPDATE or DELETE on `activity_log` | I | Searched the code for `DELETE FROM activity_log`; none found |
