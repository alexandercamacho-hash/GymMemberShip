# Privacy Note (RA 10173)

The in-app copy is `privacy.php`, linked from the required unchecked consent checkbox on `register.php`. Consent is refused if not ticked and the exact timestamp is stored in `users.privacy_consent_at`.

| Data | Classification | Why it is needed |
|---|---|---|
| ID Number, full name, birthdate, age | Personal information | Unique account identity and age eligibility (18+) |
| Six-field address | Personal information | Gym membership record and emergency response |
| Email | Personal information | OTP delivery, alert emails, account recovery |
| Emergency Contact Number | Personal information | Contact someone if an incident occurs at the gym |
| Membership Plan, Start Date, Fitness Goals | Personal information | Deliver and track the subscribed service |
| Medical Notes | **Sensitive personal information** (health) | Let staff accommodate limitations; AES-256 encrypted, shown only to the owner |
| Security answers, password and OTP hashes | Personal information / authentication data | Verify identity; stored hashed only |
| IP address, browser, timestamps, event type | Personal information (security logs) | Detect, investigate and prove attacks; append-only |

Collected only for the purposes above. Kept while the account is active and for one year after it ends; security logs are retained for investigation. Access is role-limited and protected by hashing, encryption, prepared statements, CSRF, CAPTCHA, lockout and monitoring. Contact: **YOUR FULL NAME**, `your.account@gmail.com` (update in the secure config).
