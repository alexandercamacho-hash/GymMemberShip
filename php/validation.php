<?php
declare(strict_types=1);

/* ------------------------------------------------------------------
 * Every rule below mirrors the handout exactly. Error messages are
 * returned verbatim so the browser and server agree (P6 mapping).
 * ------------------------------------------------------------------ */

function id_number_error(string $id): ?string
{
    return preg_match('/^\d{4}-\d{4}$/', $id) ? null : 'ID Number must follow the format xxxx-xxxx.';
}

function name_rules_error(string $name, string $label): ?string
{
    if (mb_strlen($name) < 2 || mb_strlen($name) > MAX_NAME_LEN) {
        return "$label must be 2–" . MAX_NAME_LEN . ' characters.';
    }
    if (preg_match('/\d/', $name)) {
        return "Numbers are not allowed in $label.";
    }
    if (preg_match('/[^A-Za-z .-]/u', $name)) {
        return "Special characters are not allowed in $label.";
    }
    if (preg_match('/  /', $name)) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/(.)\1\1/ui', $name)) {
        return 'Three consecutive identical letters are not allowed.';
    }
    if ($name === mb_strtoupper($name) && preg_match('/[A-Z]{2}/', $name)) {
        return 'Do not use all capital letters.';
    }
    foreach (explode(' ', $name) as $word) {
        if ($word === '') {
            continue;
        }
        if ($word[0] !== mb_strtoupper($word[0])) {
            return 'First letter of your name must be capital.';
        }
        if (mb_substr($word, 1) !== mb_strtolower(mb_substr($word, 1))) {
            return 'Use capital only for the first letter of each word.';
        }
    }
    return null;
}

function birthdate_error(string $birthdate): ?string
{
    $parsed = DateTime::createFromFormat('Y-m-d', $birthdate);
    if (!$parsed || $parsed->format('Y-m-d') !== $birthdate) {
        return 'Enter a valid birthdate.';
    }
    if (strtotime($birthdate) > strtotime(date('Y-m-d'))) {
        return 'Birthdate cannot be in the future.';
    }
    if (age_from_birthdate($birthdate) < 18) {
        return 'You must be at least 18 years old to register.';
    }
    return null;
}

function age_from_birthdate(string $birthdate): int
{
    return (new DateTime($birthdate))->diff(new DateTime(date('Y-m-d')))->y;
}

function address_error(string $value, string $label, string $kind): ?string
{
    $len = mb_strlen($value);
    if ($len < 2 || $len > 50) {
        return "$label must be 2–50 characters.";
    }
    if (preg_match('/  /', $value)) {
        return 'Double space is not allowed.';
    }
    if ($kind === 'alnum') {
        if (!preg_match('/^[A-Za-z0-9 ]+$/', $value)) {
            return "$label may contain letters, digits and spaces only.";
        }
    } else {
        if (!preg_match('/^[A-Za-z ]+$/', $value)) {
            return "$label may contain letters and spaces only.";
        }
        foreach (explode(' ', $value) as $word) {
            if ($word === '') {
                continue;
            }
            if ($word !== ucfirst(strtolower($word))) {
                return "$label must be in Title Case.";
            }
        }
    }
    return null;
}

function zip_error(string $zip): ?string
{
    return preg_match('/^\d{4}$/', $zip) ? null : 'ZIP Code must be exactly 4 digits.';
}

function email_error(string $email): ?string
{
    if (mb_strlen($email) > 100 || preg_match('/\s/', $email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    return null;
}

function username_rules_error(string $username): ?string
{
    $len = strlen($username);
    if ($len < MIN_USERNAME_LEN || $len > MAX_USERNAME_LEN) {
        return 'Username must be ' . MIN_USERNAME_LEN . '–' . MAX_USERNAME_LEN . ' characters.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $username)) {
        return 'Username must start with a letter and contain letters and digits only.';
    }
    return null;
}

/** Password rules. Weak is rejected; MIN_PASSWORD_LEN–64 characters, upper, lower, digit, symbol. */
function password_rules_error(string $password): ?string
{
    $len = strlen($password);
    if ($len < MIN_PASSWORD_LEN) {
        return 'Password must be at least ' . MIN_PASSWORD_LEN . ' characters.';
    }
    if ($len > 64) {
        return 'Password must not exceed 64 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/\d/', $password)) {
        return 'Password must contain at least one digit.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must contain at least one special character.';
    }
    return null;
}

/** 0 = Weak, 1 = Medium, 2 = Strong. */
function password_score(string $password): int
{
    if ($password === '') {
        return 0;
    }
    $score = 0;
    if (strlen($password) >= MIN_PASSWORD_LEN) {
        $score++;
    }
    if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) {
        $score++;
    }
    if (preg_match('/\d/', $password) && preg_match('/[^A-Za-z0-9]/', $password)) {
        $score++;
    }
    return $score;
}

function password_strength_label(string $password): string
{
    return ['Weak', 'Weak', 'Medium', 'Strong'][password_score($password)];
}

function mobile_error(string $number): ?string
{
    return preg_match('/^09\d{9}$/', $number) ? null : 'Contact number must be 11 digits and start with 09.';
}

function plan_error(string $plan): ?string
{
    return in_array($plan, ['Monthly', 'Quarterly', 'Annual'], true) ? null : 'Please select a valid membership plan.';
}

function start_date_error(string $date): ?string
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return 'Membership Start Date must be a valid date.';
    }
    return null;
}

function medical_notes_error(string $notes): ?string
{
    if (mb_strlen($notes) > 300) {
        return 'Medical Notes must not exceed 300 characters.';
    }
    return null;
}

function goals_error(string $goals): ?string
{
    if ($goals !== '' && mb_strlen($goals) > 100) {
        return 'Fitness Goals must not exceed 100 characters.';
    }
    return null;
}

function answer_error(string $answer): ?string
{
    $len = mb_strlen($answer);
    if ($len < 2 || $len > 50) {
        return 'Answer must be 2–50 characters.';
    }
    if (!preg_match('/^[A-Za-z ]+$/', $answer)) {
        return 'Answer may contain letters and spaces only.';
    }
    if (preg_match('/  /', $answer)) {
        return 'Double space is not allowed.';
    }
    return null;
}

function normalize_answer(string $answer): string
{
    return mb_strtolower(trim($answer));
}

function verify_answer_hash(string $answer, string $hash): bool
{
    return password_verify(normalize_answer($answer), $hash);
}

function auth_questions(): array
{
    return [
        'Q1' => 'What was the name of your first pet?',
        'Q2' => 'Who was your best friend in elementary school?',
        'Q3' => 'Who was your favorite teacher in high school?',
        'Q4' => "What is your mother's maiden first name?",
        'Q5' => 'What street did you live on in Grade 1?',
        'Q6' => 'What was the first song you learned by heart?',
        'Q7' => 'What was the name of your elementary school?',
        'Q8' => 'What dish did you cook for the first time?',
    ];
}

/**
 * Placeholder questions for accounts that do not exist, so the Forgot Password
 * page looks the same for every username. Real accounts show their stored text.
 * The member chooses three different questions at registration (handout 2.3).
 */
function sample_auth_questions(): array
{
    $all = auth_questions();
    return [
        'A' => ['key' => 'Q1', 'text' => $all['Q1']],
        'B' => ['key' => 'Q2', 'text' => $all['Q2']],
        'C' => ['key' => 'Q3', 'text' => $all['Q3']],
    ];
}

function password_was_used(string $newPassword, string $idNumber, ?int $excludeId = null): bool
{
    $sql = 'SELECT password_hash FROM password_history WHERE id_number = :id';
    $params = ['id' => $idNumber];
    if ($excludeId !== null) {
        $sql .= ' AND id <> :exclude';
        $params['exclude'] = $excludeId;
    }
    $sql .= ' ORDER BY id DESC LIMIT 3';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $hash) {
        if (password_verify($newPassword, $hash)) {
            return true;
        }
    }
    return false;
}
