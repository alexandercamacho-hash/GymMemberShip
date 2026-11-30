# System Proposal — FltTrack Gym Membership System

**System name (prospect name):** FltTrack Gym Membership System  
**Student:** YOUR FULL NAME (replace in `C:\xampp\secure\flttrack\config.php`)  
**Student number:** 2023-00147 *(sample — replace with your real number; no seed values are derived from it, see §02)*

## Who uses it
- **Members** register, verify their email, log in with OTP, check in/out of workouts, and view membership progress.
- **Admin** is created directly in the database (never through registration) and uses a read-only security monitoring dashboard.

## What it stores
Identity (ID number, full name, birthdate, six-field address), contact (email, emergency mobile), membership (plan, start date, goals), health note (encrypted medical notes), three hashed security answers, password/OTP hashes, and an append-only activity log with IP and browser.

## Why accounts need protecting
The system holds personal and health information plus payment/workout history. Unauthorized access would expose sensitive data and let an attacker falsify attendance or change passwords.

## Sensitive field to encrypt (protection 13)
**Medical Notes** — AES-256-CBC with a random IV; decrypted only for the account owner on the Settings/Progress page.

## System fields (5 fields, 4 kinds)

| Field | Kind | Required? | Rule | Error message |
|---|---|---|---|---|
| Emergency Contact Number | Formatted number | Required | 11 digits starting `09` | Contact number must be 11 digits and start with 09. |
| Membership Plan | Dropdown | Required | `Monthly`, `Quarterly`, `Annual` only | Please select a valid membership plan. |
| Membership Start Date | Date | Required | Real calendar date `YYYY-MM-DD` | Membership Start Date must be a valid date. |
| Medical Notes | Free text (encrypted) | Optional | Max 300 characters; AES-256 at rest | Medical Notes must not exceed 300 characters. |
| Fitness Goals | Free text | Optional | Max 100 characters | Fitness Goals must not exceed 100 characters. |

## Instructor decision
☐ Approved ☐ Revise and resubmit — Signature / date: ______________________

> This proposal must be signed at Checkpoint 1 before the registration form is used for grading.
