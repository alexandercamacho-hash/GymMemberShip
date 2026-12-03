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
| Git repository | 20 commits | Five new commits were added on top of the 15-commit history. The course target of 30 commits across four weeks is still pending; no fake or backdated commits were created. |

## Before handing in

1. Replace the sample Student No. `2023-0147` if the registrar issued a different number.
2. Let the instructor fill in **Approved by** and **Date approved**.
3. Open the handout in Word and update the Table of Contents (right-click the TOC, then **Update Field > Update entire table**) so the new appendix pages are listed.
4. For live alert-email delivery, run `setup_mail.php` with a real Gmail App Password. The password is entered at the prompt and is never committed.
5. Confirm the three demo accounts still log in and that the 15-second lockout countdown matches the journal.

## Known gaps (truthful status)

- **Commit count:** 20 visible commits after this submission pass. The handout asks for at least 30 commits across at least four weeks; the remaining ten must be real, dated work, not invented history.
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
