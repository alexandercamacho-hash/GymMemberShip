<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pageTitle = 'Privacy Notice';
$headerMode = is_logged_in() ? 'user' : 'guest';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold">Privacy Notice</h1>
        <p class="text-secondary">Republic Act No. 10173 — Data Privacy Act of 2012</p>
        <div class="card">
            <div class="card-body">
                <h2 class="h5">What we collect</h2>
                <p>Identity details (ID number, name, birthdate, address), contact details (email, mobile), membership details (plan, start date, goals), medical notes you choose to share, three authentication answers, and security events such as IP address and browser.</p>
                <h2 class="h5">Why we collect it</h2>
                <p>To create and protect your gym membership, verify your identity, record workouts, and detect attacks on your account. Emergency contact is used only if an incident occurs at the gym. Medical notes help staff accommodate health limitations.</p>
                <h2 class="h5">How we protect it</h2>
                <p>Passwords, security answers and one-time codes are hashed. Medical notes are encrypted with AES-256 at rest. All queries use prepared statements, forms use CSRF tokens and CAPTCHA, and access is limited by role. Security events are logged but never erased.</p>
                <h2 class="h5">How long we keep it</h2>
                <p>Membership data is kept while your account is active and for one year after it ends, unless a longer period is required by law. Security logs are retained for monitoring and investigation.</p>
                <h2 class="h5">Who to contact</h2>
                <p><?= e(STUDENT_NAME) ?>, System Owner — <?= e(SMTP_FROM_EMAIL) ?>.</p>
                <p class="small text-secondary mb-0">By registering you agree to the collection and processing of your personal data in accordance with the Data Privacy Act of 2012 (RA 10173).</p>
            </div>
        </div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
