# Final Submission Checklist - IT 107

**Student:** ALEXANDER CAMACHO  
**System:** FltTrack Gym Membership System  
**Prepared:** 03 December 2026  
**Branch:** `main`  
**Repository:** https://github.com/alexandercamacho-hash/GymMemberShip

## Deliverables

| Item | Status | Location / note |
|---|---|---|
| Completed handout | Done | `IT107_FltTrack_Security_Handout_Completed.docx` and `docs/IT107_FltTrack_Security_Handout_Completed.docx` |
| System Proposal (Appendix A) | Done | Proposal, 5 system-specific fields and the sensitive-field choice are filled in. Instructor signature/date are blank for signing. |
| Threat Model (Appendix B) | Done | 13 rows, one per required protection. |
| Development Journal (Appendix C) | Done | Four phase entries (Week 1-4), all dated 03 Dec 2026. |
| Design Decisions | Done | Appendix D, every "Your call" answered with reasoning. |
| Privacy Note | Done | Appendix E, RA 10173 data table, retention, access and contact. |
| Error Message Mapping | Done | Appendix F, exact browser/server messages for core and system fields. |
| Test accounts | Done | Appendix G and `docs/08-test-accounts.md`. |
| UI evidence | Done | `docs/evidence/` and the last page of the handout. |
| SQL dump | Done | `database/gym_membership.sql`, including all security tables and demo rows. |
| Security indexes | Done | `database/migrations/001_security_indexes.sql` applies the lockout, OTP, password-history and monitoring indexes to an existing database. |
| Quality suite and CI | Done | `tests/validation_test.php`, `tests/lockout_policy_test.php`, `scripts/security_check.php`, `.github/workflows/quality.yml`. |
| Security audit | Done | `docs/14-security-audit.md`; findings A-01 to A-07, limitations and pre-defense actions. |
| Git repository | 35 commits | The 20 original commits plus 15 real review and hardening commits. The 30-commit target is met; no fake or backdated history was created. |

## Before handing in

1. Run the three quality commands in `README.md`; all must exit 0.
2. Turn off the demo switch: `DEMO_UNLIMITED_OTP_RESEND = false`, `DEMO_GRACE_SECONDS = 0`, `DEMO_SESSION_SECONDS = 0`; keep `DEMO_OTP_ON_SCREEN = false`.
3. Replace the sample Student No. `2023-0147` if the registrar issued a different number.
4. Let the instructor fill in **Approved by** and **Date approved**.
5. Open the handout in Word and update the Table of Contents (right-click the TOC, then **Update Field > Update entire table**) so the appendix pages are listed.
6. For live alert-email delivery, run `setup_mail.php` with a real Gmail App Password. The password is entered at the prompt and is never committed.
7. Confirm the three demo accounts still log in and that the 15/30/60-second lockout countdown matches the journal.

## Known gaps (truthful status)

- **Commit count:** 35 visible commits on `main`; the 30-commit target is met with real work. Do not invent more history.
- **Demo switch:** must be turned off before grading; the 10-second demo timers are not the 15-minute production timeout.
- **Content-Security-Policy:** not set yet; add and verify it only when the asset list is stable.
- **Database integration tests:** the suite is database-free; live MySQL and email flows still need the manual matrix.
- **Live alert email:** the application, mailer and demo path are complete, but the final live delivery test still needs a real Gmail App Password.
- **Student number:** `2023-0147` is the sample used throughout the existing documentation and database; confirm it before printing.
- **Instructor sign-off:** intentionally blank.

## Evidence map

| Claim | Evidence |
|---|---|
| Registration has a placeholder on every field | `docs/evidence/03-registration-page.png`, `register.php` |
| Login shows attempt labels and a 15-second lock hint | `docs/evidence/01-login-page.png`, `login.php` |
| Admin dashboard is read-only and shows monitoring | `docs/evidence/02-dashboard-admin.png`, `admin/dashboard.php` |
| Handout is complete and formatted | `docs/IT107_FltTrack_Security_Handout_Completed.docx` |
| Self-tests were exercised | `docs/09-self-test-checklist.md` and Appendix G |
| Security settings are fixed, not seeded | `php/bootstrap.php`, `docs/02-security-settings.md` |
| Security indexes are present | `database/migrations/001_security_indexes.sql`, `scripts/security_check.php` |
| Code quality is checked in CI | `tests/validation_test.php`, `tests/lockout_policy_test.php`, `.github/workflows/quality.yml` |
| Self-audit is documented | `docs/14-security-audit.md` |
