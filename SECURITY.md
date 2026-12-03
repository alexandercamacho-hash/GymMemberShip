# Security Policy

## Supported version

FltTrack is a single-branch laboratory project. The `main` branch is the only
supported version; older snapshots are kept for the class journal and are not
maintained.

## Reporting a vulnerability

Please report security problems **privately**:

1. Open the repository on GitHub and use **Security > Report a vulnerability**
   (a private advisory).
2. If the advisory form is unavailable, contact the repository owner through the
   GitHub profile and ask for a private channel before sharing details.

Do **not** open a public issue, pull request or discussion containing:

- a working exploit against a live account;
- a password, OTP, session cookie or security-question answer;
- an SMTP password, Gmail App Password, encryption key or GitHub token;
- real student or member personal data.

Include the affected URL or file, the steps to reproduce, the impact, and any
suggested fix. Redact secrets and use the demo accounts where possible.

## In scope

- Registration, login, CAPTCHA, OTP and password reset flows.
- The 3/6/9 failure lockout, 15/30/60-second countdown and per-IP block.
- Session handling, role checks and access to `admin/` and `member/`.
- Activity logging, security flags and the read-only monitoring dashboard.
- Medical-notes encryption and password history.
- Exposure of `config/`, `php/`, `scripts/`, `database/` or `secure/` files.
- Cross-site scripting, SQL injection, CSRF and open redirects.

## Out of scope

- The intentionally published demo accounts `admin01`, `member01` and `member02`.
- The `@flttrack.local` inboxes, which cannot receive real mail by design.
- Missing Gmail credentials on a fresh checkout; setup is documented in the README.
- Social engineering, phishing pages hosted outside this repository, and physical
  access to an unlocked workstation.
- Denial of service caused only by shutting down Apache, MySQL or the SMTP provider.

## Handling

The maintainer will acknowledge a private report as soon as class obligations
allow, reproduce it on the local XAMPP copy, and keep the reporter informed. A
fix is committed only after the validation and lockout tests pass. There is no
bug bounty.

## Secret handling

Real credentials belong in `C:\xampp\secure\flttrack\config.php`, outside the web
root, and are ignored by Git. If a secret is exposed, rotate it first (Gmail App
Password, database password, encryption key) and then remove it from history; do
not paste the replacement into the issue.
