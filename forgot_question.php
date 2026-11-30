<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$reset = $_SESSION['reset'] ?? null;
if (!is_array($reset) || ($reset['stage'] ?? '') !== 'question') {
    set_flash('warning', 'Start Forgot Password first.');
    redirect('forgot.php');
}

$questions = sample_auth_questions();
$real = $reset['exists'] && !empty($reset['id_number']);
$stored = [];

if ($real) {
    $stmt = db()->prepare('SELECT question_key, question_text, answer_hash FROM security_answers WHERE id_number = :id ORDER BY question_key');
    $stmt->execute(['id' => $reset['id_number']]);
    foreach ($stmt->fetchAll() as $row) {
        $stored[$row['question_key']] = $row;
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }

    $chosen = post('question_key');
    $answer = post('answer');
    $confirm = post('confirm_answer');

    if (!in_array($chosen, ['A', 'B', 'C'], true)) {
        $error = 'Choose one of your registered questions.';
    } elseif ($answer === '' || $confirm === '') {
        $error = 'Enter and re-enter your answer.';
    } elseif ($answer !== $confirm) {
        $error = 'Answers do not match.';
    } else {
        $answerError = answer_error($answer);
        if ($answerError !== null) {
            $error = $answerError;
        } else {
            $hash = $stored[$chosen]['answer_hash'] ?? null;
            $user = $real ? find_user($reset['username']) : null;

            if ($user && lock_remaining($user) > 0) {
                $error = 'Too many failed attempts. Please try again later.';
            } elseif ($hash && verify_answer_hash($answer, $hash)) {
                issue_otp($reset['id_number'], 'reset', $user['email'], $user['username'], (int) $user['id']);
                start_pending_flow($reset['id_number'], 'reset', $user['username'], (int) $user['id']);
                $_SESSION['reset']['stage'] = 'otp';
                redirect('forgot_otp.php');
            } else {
                record_failed_login($reset['username'], $user ?: null);
                bump_session_failures();
                $error = 'Incorrect answer. Please try again.';
            }
        }
    }
}

$pageTitle = 'Security Question';
$headerMode = 'login';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold">Answer one of your questions</h1>
        <p class="text-secondary">These are the three questions you registered. Pick any one and answer it.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="card"><div class="card-body">
            <form method="post" action="<?= e(url('forgot_question.php')) ?>">
                <?= csrf_field() ?>
                <?php $chosen = post('question_key'); ?>
                <fieldset class="mb-3">
                    <legend class="form-label">Your question <span class="required">*</span></legend>
                    <div class="question-list">
                        <?php foreach ($questions as $letter => $question): ?>
                            <?php $text = $stored[$letter]['question_text'] ?? $question['text']; ?>
                            <label class="question-option">
                                <input class="form-check-input" type="radio" name="question_key" value="<?= e($letter) ?>" <?= $chosen === $letter ? 'checked' : '' ?> required>
                                <span><?= e($text) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div class="mb-3">
                    <label class="form-label" for="answer">Your Answer <span class="required">*</span></label>
                    <input class="form-control" id="answer" name="answer" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="confirm_answer">Re-enter Answer <span class="required">*</span></label>
                    <input class="form-control" id="confirm_answer" name="confirm_answer" required>
                </div>
                <button class="btn btn-primary" type="submit">Continue</button>
            </form>
        </div></div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
