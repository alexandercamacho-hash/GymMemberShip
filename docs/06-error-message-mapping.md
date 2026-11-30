# Error Message Mapping — every validation rule with its exact message

Browser rules are in `js/validate.js`; server rules are in `php/validation.php`. The same message is shown directly under the field.

## Core fields

| Field / rule | Exact message |
|---|---|
| ID Number format not `xxxx-xxxx` | ID Number must follow the format xxxx-xxxx. |
| ID Number already exists | This ID Number is already registered. |
| Name shorter than 2 or longer than 50 | First/Middle/Family Name must be 2–50 characters. |
| Name with digits | Numbers are not allowed in First Name. |
| Name with special characters | Special characters are not allowed in First Name. |
| Double space | Double space is not allowed. |
| Three identical letters | Three consecutive identical letters are not allowed. |
| All capitals | Do not use all capital letters. |
| Lowercase first letter | First letter of your name must be capital. |
| Wrong capitalization inside a word | Use capital only for the first letter of each word. |
| Birthdate invalid | Enter a valid birthdate. |
| Birthdate in the future | Birthdate cannot be in the future. |
| Under 18 | You must be at least 18 years old to register. |
| Address length outside 2–50 | Barangay must be 2–50 characters. |
| Address double space | Double space is not allowed. |
| Purok invalid characters | Purok / Street may contain letters, digits and spaces only. |
| Barangay/City/Province/Country invalid characters | Barangay may contain letters and spaces only. |
| Not Title Case | Barangay must be in Title Case. |
| ZIP not 4 digits | ZIP Code must be exactly 4 digits. |
| Email invalid / >100 chars / spaces | Please enter a valid email address. |
| Email already exists | This email is already registered. |
| Username length outside 6–20 | Username must be 6–20 characters. |
| Username bad characters | Username must start with a letter and contain letters and digits only. |
| Username taken (live + submit) | This username is already taken. |
| Password under 8 | Password must be at least 8 characters. |
| Password over 64 | Password must not exceed 64 characters. |
| Password missing uppercase/lowercase/digit/symbol | Password must contain at least one uppercase letter / lowercase letter / digit / special character. |
| Weak password | Password is weak. |
| Re-enter mismatch | Passwords do not match. |
| Answer length outside 2–50 | Answer must be 2–50 characters. |
| Answer with invalid characters | Answer may contain letters and spaces only. |
| Answer double space | Double space is not allowed. |
| Re-enter answer mismatch | Answers do not match. |
| Consent unchecked | You must agree to the Privacy Notice to register. |
| CAPTCHA wrong | CAPTCHA verification failed. Please try again. |

## System fields

| Field / rule | Exact message |
|---|---|
| Emergency Contact not `09` + 9 digits | Contact number must be 11 digits and start with 09. |
| Plan not in allowed dropdown | Please select a valid membership plan. |
| Start Date invalid | Membership Start Date must be a valid date. |
| Medical Notes over 300 chars | Medical Notes must not exceed 300 characters. |
| Fitness Goals over 100 chars | Fitness Goals must not exceed 100 characters. |
| Name Extension not in list | Please select a valid name extension. |

## Auth / recovery

| Situation | Exact message |
|---|---|
| Wrong username or password | Invalid username or password. |
| CAPTCHA fails at login | Invalid username or password. (logged separately) |
| Wrong security answer / repeated failure | Incorrect answer. Please try again. |
| Change Password mismatch | Mismatch Password. |
| Recent password reused | You cannot reuse a recent password. |
| Change Password success | Successfully Change Password. |
| Wrong OTP | Incorrect OTP. Please try again. |
| Expired OTP | This OTP has expired. Request a new one. |
| OTP used up / no active OTP | Too many wrong OTP entries. Request a new one. / No active OTP. Request a new one. |
| Resend too soon | Please wait N seconds before requesting another code. |
| Unauthorized dashboard | Access denied |
