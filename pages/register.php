<?php
$registrationFieldError ??= null;
$renderFieldError = static function (string $field) use ($registrationFieldError): string {
    if (!is_array($registrationFieldError) || ($registrationFieldError['field'] ?? '') !== $field) return '';
    return '<small class="field-error" role="alert">' . h($registrationFieldError['message'] ?? '') . '</small>';
};
?>
<main class="auth-page">
    <section class="auth-card auth-card-wide">
        <a class="brand auth-brand" href="index.php"><span class="brand-mark">F</span>FoodGuard</a>
        <h1>Create Account</h1><p class="muted">Join FoodGuard today!</p>
        <form method="post" action="index.php?page=register" class="form-stack" data-registration-form>
            <?= csrf_field() ?>
            <div class="visually-hidden" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
            <label>ID Number <span class="required-indicator">*</span><input name="id_number" placeholder="xxxx-xxxx" pattern="[0-9]{4}-[0-9]{4}" required><?= $renderFieldError('id_number') ?></label>
            <label>First Name <span class="required-indicator">*</span><input name="first_name" maxlength="50" required><?= $renderFieldError('first_name') ?></label>
            <label>Middle Name <span class="optional-indicator">optional</span><input name="middle_name" maxlength="50"><?= $renderFieldError('middle_name') ?></label>
            <label>Family Name <span class="required-indicator">*</span><input name="family_name" maxlength="50" required><?= $renderFieldError('family_name') ?></label>
            <label>Name Extension <span class="optional-indicator">optional</span><select name="name_extension"><option value="">None</option><option>Jr.</option><option>Sr.</option><option>Other</option></select><?= $renderFieldError('name_extension') ?></label>
            <label>Other Name Extension <span class="optional-indicator">optional</span><input name="name_extension_other" maxlength="3" pattern="I|II|III|IV|IX|X" placeholder="I, II, III, IV, IX, or X"></label>
            <label>Birthdate <span class="required-indicator">*</span><input type="date" name="birthdate" required data-birthdate><?= $renderFieldError('birthdate') ?></label>
            <label>Age <small class="muted">calculated from birthdate</small><input type="number" readonly aria-readonly="true" data-calculated-age tabindex="-1"></label>
            <label>Purok / Street <span class="required-indicator">*</span><input name="purok_street" maxlength="50" required><?= $renderFieldError('purok_street') ?></label>
            <label>Barangay <span class="required-indicator">*</span><input name="barangay" maxlength="50" required><?= $renderFieldError('barangay') ?></label>
            <label>Municipality / City <span class="required-indicator">*</span><input name="municipality_city" maxlength="50" required><?= $renderFieldError('municipality_city') ?></label>
            <label>Province <span class="required-indicator">*</span><input name="province" maxlength="50" required><?= $renderFieldError('province') ?></label>
            <label>Country <span class="required-indicator">*</span><input name="country" maxlength="80" required value="Philippines"><?= $renderFieldError('country') ?></label>
            <label>ZIP Code <span class="required-indicator">*</span><input name="zip_code" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" required><?= $renderFieldError('zip_code') ?></label>
            <label>Username <span class="required-indicator">*</span><input name="username" autocomplete="username" minlength="6" maxlength="20" pattern="[A-Za-z][A-Za-z0-9]{5,19}" required placeholder="6-20 letters and digits" data-username-availability><small class="availability-status" data-username-status aria-live="polite"></small><?= $renderFieldError('username') ?></label>
            <label>Email <span class="required-indicator">*</span><input type="email" name="email" autocomplete="email" maxlength="100" required placeholder="you@example.com"><?= $renderFieldError('email') ?></label>
            <label>User Category <span class="required-indicator">*</span>
                <select name="user_category" required data-user-category>
                    <option value="">Select a user category</option>
                    <option value="Consumer">Consumer</option>
                    <option value="Food Vendor">Food Vendor</option>
                    <option value="Food Handler">Food Handler</option>
                </select><?= $renderFieldError('user_category') ?>
            </label>
            <label>Mobile Number
                <input type="tel" name="mobile_number" autocomplete="tel" inputmode="numeric" minlength="11" maxlength="11" pattern="09[0-9]{9}" required data-mobile-number><?= $renderFieldError('mobile_number') ?>
            </label>
            <label>Food Establishment / Organization Name
                <input type="text" name="food_establishment_name" maxlength="100" data-food-establishment><?= $renderFieldError('food_establishment_name') ?>
            </label>
            <label>Known Food Allergies
                <textarea name="known_food_allergies" maxlength="200" data-food-allergies></textarea><?= $renderFieldError('known_food_allergies') ?>
            </label>
            <fieldset class="security-questions">
            <legend>Security Questions (select 3)</legend>
            <p class="muted">Choose exactly 3 questions and provide an answer for each.</p>
            <?php foreach (IT107_SECURITY_QUESTIONS as $qNum => $qText): ?>
            <div class="security-question-item">
                <input type="checkbox" name="security_questions[]" value="<?= $qNum ?>" id="sq_<?= $qNum ?>">
                <label for="sq_<?= $qNum ?>"><?= h($qText) ?></label>
                <label for="security-answer-<?= $qNum ?>">Answer <span class="required-indicator">*</span></label>
                <input id="security-answer-<?= $qNum ?>" type="text" name="security_answer_<?= $qNum ?>" placeholder="Your answer" maxlength="50" autocomplete="off">
            </div>
            <?php endforeach; ?>
            <?= $renderFieldError('security_questions') ?>
        </fieldset>
            <label>Password <span class="required-indicator">*</span><span class="password-field"><input id="register-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="64" required placeholder="At least 8 characters"><button class="password-toggle" type="button" data-password-toggle aria-controls="register-password" aria-pressed="false">Show</button></span><small class="password-strength" data-password-strength="register-password">Strength: —</small><?= $renderFieldError('password') ?></label>
            <label>Confirm Password <span class="required-indicator">*</span><input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="64" required placeholder="Enter your password again"><?= $renderFieldError('confirm_password') ?></label>
            <section class="captcha-panel" aria-labelledby="registration-captcha-heading">
                <h2 id="registration-captcha-heading">Human verification</h2>
                <p id="registration-captcha-help" class="muted">Enter the 6 characters shown. The code is case-insensitive and expires after 5 minutes.</p>
                <div class="captcha-challenge">
                    <img class="captcha-image" data-captcha-image src="captcha.php" alt="CAPTCHA image showing six characters">
                    <button class="button button-outline button-small" type="button" data-captcha-refresh aria-label="Refresh CAPTCHA">Refresh code</button>
                </div>
                <label for="registration-captcha-answer">CAPTCHA code
                    <input id="registration-captcha-answer" name="captcha_answer" type="text" inputmode="text" autocomplete="off" autocapitalize="characters" maxlength="6" required aria-describedby="registration-captcha-help">
                    <?= $renderFieldError('captcha_answer') ?>
                </label>
            </section>
            <label class="checkbox-label"><input type="checkbox" name="privacy" value="1" required><span>I have read the <a href="index.php?page=privacy">Privacy Notice</a> and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173).</span></label><?= $renderFieldError('privacy') ?>
            <button type="submit" class="button button-primary button-wide" name="register" value="1">Register</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="index.php?page=login">Login</a></p>
    </section>
</main>
