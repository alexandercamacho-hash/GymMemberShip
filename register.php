<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/php/captcha.php';

no_store();

$pageTitle = 'Register';
$headerMode = 'register';
$errors = [];

$fields = [
    'id_number','first_name','middle_name','family_name','name_extension','extension_other',
    'birthdate','age','purok','barangay','city','province','country','zip',
    'email','username','emergency_contact','membership_plan','membership_start_date',
    'medical_notes','fitness_goals','question_a','question_b','question_c','answer_a','answer_b','answer_c',
    'confirm_answer_a','confirm_answer_b','confirm_answer_c','privacy_consent','captcha'
];
$values = [];
foreach ($fields as $field) {
    $values[$field] = post($field);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }

    // Honeypot: a filled hidden field is silently refused.
    if (post('website') !== '') {
        log_event('REGISTERED', $values['username'] ?: null, null, 'Honeypot filled — bot refused');
        http_response_code(200);
        echo 'Registration could not be completed.';
        exit;
    }

    if (!captcha_verify(post('captcha'))) {
        $errors['captcha'] = 'CAPTCHA verification failed. Please try again.';
        log_event('CAPTCHA_FAILED', $values['username'] ?: null, null, 'Registration CAPTCHA');
    } else {
        $checks = [
            'id_number'          => id_number_error($values['id_number']),
            'first_name'         => name_rules_error($values['first_name'], 'First Name'),
            'middle_name'        => $values['middle_name'] !== '' ? name_rules_error($values['middle_name'], 'Middle Name') : null,
            'family_name'        => name_rules_error($values['family_name'], 'Family Name'),
            'birthdate'          => birthdate_error($values['birthdate']),
            'purok'              => address_error($values['purok'], 'Purok / Street', 'alnum'),
            'barangay'           => address_error($values['barangay'], 'Barangay', 'words'),
            'city'               => address_error($values['city'], 'Municipality / City', 'words'),
            'province'           => address_error($values['province'], 'Province', 'words'),
            'country'            => address_error($values['country'], 'Country', 'words'),
            'zip'                => zip_error($values['zip']),
            'email'              => email_error($values['email']),
            'username'           => username_rules_error($values['username']),
            'password'           => password_rules_error((string) ($_POST['password'] ?? '')),
            'emergency_contact'  => mobile_error($values['emergency_contact']),
            'membership_plan'    => plan_error($values['membership_plan']),
            'membership_start_date' => start_date_error($values['membership_start_date']),
            'medical_notes'      => medical_notes_error($values['medical_notes']),
            'fitness_goals'      => goals_error($values['fitness_goals']),
            'answer_a'           => answer_error($values['answer_a']),
            'answer_b'           => answer_error($values['answer_b']),
            'answer_c'           => answer_error($values['answer_c']),
        ];

        foreach ($checks as $key => $error) {
            if ($error !== null) {
                $errors[$key] = $error;
            }
        }

        if (!in_array($values['name_extension'], ['', 'Jr.', 'Sr.', 'Other'], true)) {
            $errors['name_extension'] = 'Please select a valid name extension.';
        }
        if ($values['name_extension'] === 'Other') {
            $extError = name_rules_error($values['extension_other'], 'Name Extension');
            if ($extError !== null) {
                $errors['extension_other'] = $extError;
            }
        }
        if ((string) ($_POST['repassword'] ?? '') !== (string) ($_POST['password'] ?? '')) {
            $errors['repassword'] = 'Passwords do not match.';
        }
        foreach (['a', 'b', 'c'] as $q) {
            if ($values['confirm_answer_' . $q] !== $values['answer_' . $q]) {
                $errors['confirm_answer_' . $q] = 'Answers do not match.';
            }
        }

        // Three different questions must be chosen (server-side guard, JS hides duplicates).
        $bank = auth_questions();
        $usedQuestions = [];
        foreach (['a', 'b', 'c'] as $q) {
            $slot = 'question_' . $q;
            $picked = $values[$slot];
            if ($picked === '' || !isset($bank[$picked])) {
                $errors[$slot] = 'Please select a security question.';
            } elseif (isset($usedQuestions[$picked])) {
                $errors[$slot] = 'That question is already used above. Pick a different one.';
            } else {
                $usedQuestions[$picked] = true;
            }
        }
        if (empty($_POST['privacy_consent'])) {
            $errors['privacy_consent'] = 'You must agree to the Privacy Notice to register.';
        }

        $pdo = db();
        foreach ([
            'id_number' => 'This ID Number is already registered.',
            'email'     => 'This email is already registered.',
            'username'  => 'This username is already taken.',
        ] as $column => $message) {
            $stmt = $pdo->prepare("SELECT 1 FROM users WHERE $column = :value LIMIT 1");
            $stmt->execute(['value' => $column === 'email' ? mb_strtolower($values[$column]) : $values[$column]]);
            if ($stmt->fetchColumn()) {
                $errors[$column] = $message;
            }
        }

        if (!$errors) {
            $password = (string) $_POST['password'];
            $extension = $values['name_extension'] === 'Other' ? $values['extension_other'] : $values['name_extension'];
            $fullName = trim($values['first_name'] . ' ' . ($values['middle_name'] !== '' ? $values['middle_name'] . ' ' : '') . $values['family_name'] . ($extension !== '' ? ' ' . $extension : ''));
            $birthdate = $values['birthdate'];

            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'INSERT INTO users (
                        id_number, username, email, password, role,
                        first_name, middle_name, family_name, name_extension, full_name,
                        birthdate, age, address_purok, address_barangay, address_city,
                        address_province, address_country, address_zip, emergency_contact,
                        membership_plan, membership_start_date, medical_notes, fitness_goals,
                        privacy_consent_at, status
                     ) VALUES (
                        :id_number, :username, :email, :password, :member_role,
                        :first_name, :middle_name, :family_name, :extension, :full_name,
                        :birthdate, :age, :purok, :barangay, :city, :province, :country, :zip,
                        :emergency, :plan, :start_date, :medical, :goals, NOW(), :pending
                     )'
                );
                $stmt->execute([
                    'id_number'   => $values['id_number'],
                    'username'    => $values['username'],
                    'email'       => mb_strtolower($values['email']),
                    'password'    => password_hash($password, PASSWORD_DEFAULT),
                    'member_role' => 'member',
                    'first_name'  => $values['first_name'],
                    'middle_name' => $values['middle_name'] !== '' ? $values['middle_name'] : null,
                    'family_name' => $values['family_name'],
                    'extension'   => $extension !== '' ? $extension : null,
                    'full_name'   => $fullName,
                    'birthdate'   => $birthdate,
                    'age'         => age_from_birthdate($birthdate),
                    'purok'       => $values['purok'],
                    'barangay'    => $values['barangay'],
                    'city'        => $values['city'],
                    'province'    => $values['province'],
                    'country'     => $values['country'],
                    'zip'         => $values['zip'],
                    'emergency'   => $values['emergency_contact'],
                    'plan'        => $values['membership_plan'],
                    'start_date'  => $values['membership_start_date'],
                    'medical'     => encrypt_value($values['medical_notes']) ?: null,
                    'goals'       => $values['fitness_goals'] !== '' ? $values['fitness_goals'] : null,
                    'pending'     => 'pending',
                ]);

                $stmt = $pdo->prepare('SELECT id FROM users WHERE id_number = :id');
                $stmt->execute(['id' => $values['id_number']]);
                $newId = (int) $stmt->fetchColumn();

                $bank = auth_questions();
                $stmt = $pdo->prepare(
                    'INSERT INTO security_answers (id_number, question_key, question_text, answer_hash) VALUES (:id, :key, :text, :hash)'
                );
                foreach (['a' => 'A', 'b' => 'B', 'c' => 'C'] as $letter => $key) {
                    $stmt->execute([
                        'id'   => $values['id_number'],
                        'key'  => $key,
                        'text' => $bank[$values['question_' . $letter]],
                        'hash' => password_hash(normalize_answer($values['answer_' . $letter]), PASSWORD_DEFAULT),
                    ]);
                }

                $stmt = $pdo->prepare('INSERT INTO password_history (id_number, password_hash) VALUES (:id, :hash)');
                $stmt->execute(['id' => $values['id_number'], 'hash' => password_hash($password, PASSWORD_DEFAULT)]);

                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Registration failed: ' . $e->getMessage(), 3, ERROR_LOG_PATH);
                $errors['general'] = 'Registration could not be saved. Please try again.';
            }

            if (!$errors) {
                log_event('REGISTERED', $values['username'], $newId, 'ID ' . $values['id_number'] . ' saved, pending verification');
                $otpSent = issue_otp($values['id_number'], 'register', mb_strtolower($values['email']), $values['username'], $newId);
                start_pending_flow($values['id_number'], 'register', $values['username'], $newId);
                clear_old();
                captcha_refresh();
                set_flash($otpSent ? 'success' : 'warning', $otpSent
                    ? 'Account saved. Check your email for the verification OTP.'
                    : 'Account saved, but the OTP email failed. Use Resend OTP on the next page.');
                redirect('verify.php');
            }
        }
    }

    remember_old($values);
    captcha_refresh(); // new image after every attempt
} else {
    captcha_refresh();
}

// Which tab owns each field, so the first server error reopens that tab.
$tabFields = [
    'account'    => ['id_number', 'email', 'username', 'password', 'repassword'],
    'personal'   => ['first_name', 'middle_name', 'family_name', 'name_extension', 'extension_other', 'birthdate'],
    'address'    => ['purok', 'barangay', 'city', 'province', 'country', 'zip'],
    'membership' => ['emergency_contact', 'membership_plan', 'membership_start_date', 'fitness_goals', 'medical_notes'],
    'security'   => ['question_a', 'question_b', 'question_c', 'answer_a', 'answer_b', 'answer_c', 'confirm_answer_a', 'confirm_answer_b', 'confirm_answer_c'],
    'verify'     => ['captcha', 'privacy_consent'],
];
$activeTab = 'account';
$tabErrors = [];
$firstErrorField = null;
foreach ($tabFields as $tab => $keys) {
    foreach ($keys as $key) {
        if (!isset($errors[$key])) {
            continue;
        }
        $tabErrors[$tab] = true;
        if ($firstErrorField === null) {
            $firstErrorField = $key;
            $activeTab = $tab;
        }
    }
}
if (isset($errors['general'])) {
    $activeTab = 'account';
    $firstErrorField = null;
}

include __DIR__ . '/php/layout_head.php';

/** Render the error directly under its own field. */
function field_error(string $key, array $errors): string
{
    return isset($errors[$key]) ? '<span class="field-error">' . e($errors[$key]) . '</span>' : '';
}
$bank = auth_questions();

$tabs = [
    'account'    => ['Account', 'bi-person-badge'],
    'personal'   => ['Personal', 'bi-person-vcard'],
    'address'    => ['Address', 'bi-geo-alt'],
    'membership' => ['Membership', 'bi-card-checklist'],
    'security'   => ['Security', 'bi-shield-lock'],
    'verify'     => ['Verify', 'bi-check2-circle'],
];
$tabCount = count($tabs);
?>
<main class="reg-page">
    <noscript>
        <style>
            .reg-pane[hidden] { display: block !important; }
            .reg-tabs { display: none; }
            .reg-actions [data-reg-prev], .reg-actions [data-reg-next], .reg-step { display: none !important; }
            .reg-actions [data-reg-submit] { display: inline-block !important; }
        </style>
    </noscript>
    <div class="reg-head">
        <div>
            <h1 class="fw-bold">Create your account</h1>
            <p class="text-secondary mb-0">Fields marked <span class="required">*</span> are required. Move through the sections with the tabs.</p>
        </div>
        <span class="reg-badge"><i class="bi bi-shield-check"></i> Secure registration</span>
    </div>

    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general']) ?></div>
    <?php endif; ?>
    <?php if ($errors && !isset($errors['general'])): ?>
        <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>Please fix the <?= count($errors) ?> highlighted field<?= count($errors) === 1 ? '' : 's' ?>. You were taken to the first one below.</div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register.php')) ?>" autocomplete="off" class="reg-card" data-reg-form
          data-first-error="<?= e($firstErrorField ?? '') ?>"
          data-error-fields="<?= e(implode(',', array_keys($errors))) ?>" novalidate>
        <?= csrf_field() ?>
        <nav class="reg-tabs" role="tablist" aria-label="Registration sections">
            <?php $n = 0; foreach ($tabs as $id => [$label, $icon]): $n++; $isActive = $id === $activeTab; ?>
                <button type="button" class="reg-tab <?= $isActive ? 'active' : '' ?> <?= isset($tabErrors[$id]) ? 'has-error' : '' ?>"
                        role="tab" id="reg-tab-<?= e($id) ?>" data-reg-tab="<?= e($id) ?>"
                        aria-controls="reg-pane-<?= e($id) ?>" aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                        tabindex="<?= $isActive ? '0' : '-1' ?>">
                    <span class="n"><i class="bi <?= e($icon) ?>"></i></span><?= e($label) ?>
                </button>
            <?php endforeach; ?>
        </nav>

        <div class="reg-body">
            <section class="reg-pane" id="reg-pane-account" role="tabpanel" aria-labelledby="reg-tab-account" data-reg-pane="account" <?= $activeTab === 'account' ? '' : 'hidden' ?>>
                <h2>Account details</h2>
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label class="form-label" for="id_number">ID Number <span class="required">*</span></label>
                        <input class="form-control" id="id_number" name="id_number" placeholder="xxxx-xxxx" value="<?= old('id_number') ?>" required>
                        <?= field_error('id_number', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="email">Email <span class="required">*</span></label>
                        <input class="form-control" id="email" name="email" type="email" maxlength="100" placeholder="e.g. juan@email.com" value="<?= old('email') ?>" required>
                        <?= field_error('email', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="username">Username <span class="required">*</span></label>
                        <input class="form-control" id="username" name="username" minlength="<?= MIN_USERNAME_LEN ?>" maxlength="<?= MAX_USERNAME_LEN ?>" placeholder="e.g. juandelacruz01" value="<?= old('username') ?>" required>
                        <small class="form-text"><?= MIN_USERNAME_LEN ?>–<?= MAX_USERNAME_LEN ?> characters, letters and digits, starts with a letter.</small>
                        <span id="username-result" class="field-error"></span>
                        <?= field_error('username', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="password">Password <span class="required">*</span></label>
                        <div class="input-group">
                            <input class="form-control" id="password" name="password" type="password" minlength="<?= MIN_PASSWORD_LEN ?>" maxlength="64" placeholder="Create a strong password" data-password-min="<?= MIN_PASSWORD_LEN ?>" required>
                            <button class="btn btn-outline-light eye-toggle" type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="strength-bar"><span id="strength-bar"></span></div>
                        <span id="strength-text" class="field-error"></span>
                        <small class="form-text"><?= MIN_PASSWORD_LEN ?>–64 characters with uppercase, lowercase, digit and symbol.</small>
                        <?= field_error('password', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="repassword">Re-enter Password <span class="required">*</span></label>
                        <div class="input-group">
                            <input class="form-control" id="repassword" name="repassword" type="password" placeholder="Re-enter your password" required>
                            <button class="btn btn-outline-light eye-toggle" type="button" data-toggle-password="repassword" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                        <?= field_error('repassword', $errors) ?>
                    </div>
                </div>
            </section>

            <section class="reg-pane" id="reg-pane-personal" role="tabpanel" aria-labelledby="reg-tab-personal" data-reg-pane="personal" <?= $activeTab === 'personal' ? '' : 'hidden' ?>>
                <h2>Personal details</h2>
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
                        <input class="form-control" id="first_name" name="first_name" maxlength="<?= MAX_NAME_LEN ?>" placeholder="e.g. Juan" value="<?= old('first_name') ?>" required>
                        <?= field_error('first_name', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="middle_name">Middle Name <span class="optional">optional</span></label>
                        <input class="form-control" id="middle_name" name="middle_name" placeholder="e.g. Cruz or C." maxlength="<?= MAX_NAME_LEN ?>" data-char-count="middle-name-count" value="<?= old('middle_name') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <small class="form-text">Initial like <strong>C.</strong>, or the full name — max <?= MAX_NAME_LEN ?> characters.</small>
                            <small class="form-text text-nowrap" id="middle-name-count">0/<?= MAX_NAME_LEN ?></small>
                        </div>
                        <?= field_error('middle_name', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="family_name">Family Name <span class="required">*</span></label>
                        <input class="form-control" id="family_name" name="family_name" maxlength="<?= MAX_NAME_LEN ?>" placeholder="e.g. Dela Cruz" value="<?= old('family_name') ?>" required>
                        <?= field_error('family_name', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="name_extension">Name Extension <span class="optional">optional</span></label>
                        <select class="form-select" id="name_extension" name="name_extension">
                            <option value="">None</option>
                            <option value="Jr." <?= old_raw('name_extension') === 'Jr.' ? 'selected' : '' ?>>Jr.</option>
                            <option value="Sr." <?= old_raw('name_extension') === 'Sr.' ? 'selected' : '' ?>>Sr.</option>
                            <option value="Other" <?= old_raw('name_extension') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                        <?= field_error('name_extension', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="extension_other">If Other, specify <span class="optional">optional</span></label>
                        <input class="form-control" id="extension_other" name="extension_other" placeholder="e.g. III" value="<?= old('extension_other') ?>">
                        <?= field_error('extension_other', $errors) ?>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label" for="birthdate">Birthdate <span class="required">*</span></label>
                        <input class="form-control" id="birthdate" name="birthdate" type="date" placeholder="YYYY-MM-DD" value="<?= old('birthdate') ?>" required>
                        <?= field_error('birthdate', $errors) ?>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label" for="age">Age <span class="required">*</span></label>
                        <input class="form-control" id="age" name="age" readonly placeholder="Auto-computed" value="<?= old('age') ?>">
                    </div>
                </div>
            </section>

            <section class="reg-pane" id="reg-pane-address" role="tabpanel" aria-labelledby="reg-tab-address" data-reg-pane="address" <?= $activeTab === 'address' ? '' : 'hidden' ?>>
                <h2>Address</h2>
                <div class="row g-3">
                    <div class="col-lg-4">
                        <label class="form-label" for="purok">Purok / Street <span class="required">*</span></label>
                        <input class="form-control" id="purok" name="purok" placeholder="e.g. Purok 3, Mabini St." value="<?= old('purok') ?>" required>
                        <?= field_error('purok', $errors) ?>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="barangay">Barangay <span class="required">*</span></label>
                        <input class="form-control" id="barangay" name="barangay" placeholder="e.g. Barangay Poblacion" value="<?= old('barangay') ?>" required>
                        <?= field_error('barangay', $errors) ?>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="city">Municipality / City <span class="required">*</span></label>
                        <input class="form-control" id="city" name="city" placeholder="e.g. Cabadbaran City" value="<?= old('city') ?>" required>
                        <?= field_error('city', $errors) ?>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="province">Province <span class="required">*</span></label>
                        <input class="form-control" id="province" name="province" placeholder="e.g. Agusan del Norte" value="<?= old('province') ?>" required>
                        <?= field_error('province', $errors) ?>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="country">Country <span class="required">*</span></label>
                        <input class="form-control" id="country" name="country" placeholder="e.g. Philippines" value="<?= old('country') ?>" required>
                        <?= field_error('country', $errors) ?>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="zip">ZIP Code <span class="required">*</span></label>
                        <input class="form-control" id="zip" name="zip" maxlength="4" placeholder="e.g. 8600" value="<?= old('zip') ?>" required>
                        <?= field_error('zip', $errors) ?>
                    </div>
                </div>
            </section>

            <section class="reg-pane" id="reg-pane-membership" role="tabpanel" aria-labelledby="reg-tab-membership" data-reg-pane="membership" <?= $activeTab === 'membership' ? '' : 'hidden' ?>>
                <h2>Membership details</h2>
                <div class="row g-3">
                    <div class="col-lg-6 col-xxl-3">
                        <label class="form-label" for="emergency_contact">Emergency Contact Number <span class="required">*</span></label>
                        <input class="form-control" id="emergency_contact" name="emergency_contact" placeholder="09xxxxxxxxx" value="<?= old('emergency_contact') ?>" required>
                        <?= field_error('emergency_contact', $errors) ?>
                    </div>
                    <div class="col-lg-6 col-xxl-3">
                        <label class="form-label" for="membership_plan">Membership Plan <span class="required">*</span></label>
                        <select class="form-select" id="membership_plan" name="membership_plan" required>
                            <option value="">Select plan</option>
                            <?php foreach (['Monthly', 'Quarterly', 'Annual'] as $plan): ?>
                                <option value="<?= e($plan) ?>" <?= old_raw('membership_plan') === $plan ? 'selected' : '' ?>><?= e($plan) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('membership_plan', $errors) ?>
                    </div>
                    <div class="col-lg-6 col-xxl-3">
                        <label class="form-label" for="membership_start_date">Membership Start Date <span class="required">*</span></label>
                        <input class="form-control" id="membership_start_date" name="membership_start_date" type="date" placeholder="YYYY-MM-DD" value="<?= old('membership_start_date') ?>" required>
                        <?= field_error('membership_start_date', $errors) ?>
                    </div>
                    <div class="col-lg-6 col-xxl-3">
                        <label class="form-label" for="fitness_goals">Fitness Goals <span class="optional">optional</span></label>
                        <input class="form-control" id="fitness_goals" name="fitness_goals" maxlength="100" placeholder="e.g. Weight loss, build strength" value="<?= old('fitness_goals') ?>">
                        <?= field_error('fitness_goals', $errors) ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="medical_notes">Medical Notes <span class="optional">optional</span></label>
                        <textarea class="form-control" id="medical_notes" name="medical_notes" rows="2" maxlength="300" placeholder="e.g. Asthma, knee injury"><?= old('medical_notes') ?></textarea>
                        <small class="text-secondary">Encrypted at rest with AES-256.</small>
                        <?= field_error('medical_notes', $errors) ?>
                    </div>
                </div>
            </section>

            <section class="reg-pane" id="reg-pane-security" role="tabpanel" aria-labelledby="reg-tab-security" data-reg-pane="security" <?= $activeTab === 'security' ? '' : 'hidden' ?>>
                <h2>Authentication questions</h2>
                <p class="text-secondary small mb-3">Pick three different questions — a question you already chose disappears from the other lists. Answers are hashed, never stored as text.</p>
                <?php foreach (['a' => 'A', 'b' => 'B', 'c' => 'C'] as $letter => $key): ?>
                    <div class="row g-3 align-items-start mb-3">
                        <div class="col-lg-4">
                            <label class="form-label" for="question_<?= $letter ?>">Question <?= $key ?> <span class="required">*</span></label>
                            <select class="form-select" id="question_<?= $letter ?>" name="question_<?= $letter ?>" required data-question-select>
                                <option value="">Select a question</option>
                                <?php foreach ($bank as $qKey => $qText): ?>
                                    <option value="<?= e($qKey) ?>" <?= $values['question_' . $letter] === $qKey ? 'selected' : '' ?>><?= e($qText) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error('question_' . $letter, $errors) ?>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label" for="answer_<?= $letter ?>">Your Answer <span class="required">*</span></label>
                            <input class="form-control" id="answer_<?= $letter ?>" name="answer_<?= $letter ?>" placeholder="Your answer" value="<?= old('answer_' . $letter) ?>" required>
                            <?= field_error('answer_' . $letter, $errors) ?>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label" for="confirm_answer_<?= $letter ?>">Re-enter Answer <span class="required">*</span></label>
                            <input class="form-control" id="confirm_answer_<?= $letter ?>" name="confirm_answer_<?= $letter ?>" placeholder="Re-enter your answer" value="<?= old('confirm_answer_' . $letter) ?>" required>
                            <?= field_error('confirm_answer_' . $letter, $errors) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="reg-pane" id="reg-pane-verify" role="tabpanel" aria-labelledby="reg-tab-verify" data-reg-pane="verify" <?= $activeTab === 'verify' ? '' : 'hidden' ?>>
                <h2>Verify and consent</h2>
                <div class="row g-4 align-items-start">
                    <div class="col-lg-6">
                        <div class="captcha-box">
                            <img data-captcha-image src="<?= e(url('captcha.php')) ?>" alt="CAPTCHA image">
                            <div class="flex-grow-1">
                                <label class="form-label" for="captcha">Type the characters <span class="required">*</span></label>
                                <input class="form-control" data-captcha-input id="captcha" name="captcha" placeholder="Enter the characters shown" autocomplete="off" required>
                                <button class="btn btn-link btn-sm p-0 mt-1" type="button" data-captcha-refresh><i class="bi bi-arrow-clockwise"></i> New image</button>
                            </div>
                        </div>
                        <?= field_error('captcha', $errors) ?>
                    </div>
                    <div class="col-lg-6">
                        <div class="reg-consent">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="privacy_consent" name="privacy_consent" value="1" required>
                                <label class="form-check-label" for="privacy_consent">I have read the <a href="<?= e(url('privacy.php')) ?>" target="_blank">Privacy Notice</a> and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173). <span class="required">*</span></label>
                            </div>
                            <?= field_error('privacy_consent', $errors) ?>
                        </div>
                    </div>
                </div>
            </section>

            <div class="honeypot"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
        </div>

        <div class="reg-actions">
            <button type="button" class="btn btn-outline-light" data-reg-prev><i class="bi bi-arrow-left"></i> Back</button>
            <span class="reg-step" data-reg-step>Step 1 of <?= $tabCount ?></span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" data-reg-next <?= $activeTab === 'verify' ? 'hidden' : '' ?>>Next <i class="bi bi-arrow-right"></i></button>
                <button type="submit" class="btn btn-success" data-reg-submit <?= $activeTab === 'verify' ? '' : 'hidden' ?>>Create account</button>
            </div>
        </div>
    </form>
</main>
<?php
clear_old();
include __DIR__ . '/php/layout_foot.php';
