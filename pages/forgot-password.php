<main class="auth-page"><section class="auth-card auth-card-wide"><a class="brand auth-brand" href="index.php"><span class="brand-mark">F</span>FoodGuard</a><h1>Password recovery</h1>
<?php if (($_SESSION['recovery_stage'] ?? '') === 'answer'): ?>
<p class="muted">Choose and answer the security questions you registered. Your answer must match the re-entered answer.</p>
<?php $qids = $_SESSION['recovery_questions'] ?? []; ?>
<form method="post" class="form-stack"><?= csrf_field() ?>
<label>Choose the following question<select name="question_number" required><?php foreach ($qids as $qid): ?><option value="<?= (int)$qid ?>"><?= h(IT107_SECURITY_QUESTIONS[$qid] ?? 'Security question') ?></option><?php endforeach; ?></select></label>
<label>Your Answer<input name="answer" maxlength="50" required></label><label>Re-enter Answer<input name="answer_confirm" maxlength="50" required></label>
<button class="button button-primary button-wide" name="forgot_answer" value="1">Verify answer and send OTP</button></form>
<?php else: ?>
<p class="muted">Enter your username and complete the CAPTCHA to begin account recovery.</p>
<form method="post" class="form-stack"><?= csrf_field() ?><label>Username<input name="identity" minlength="6" maxlength="20" required autocomplete="username"></label>
<section class="captcha-panel"><h2>Human verification</h2><div class="captcha-challenge"><img class="captcha-image" data-captcha-image src="captcha.php" alt="CAPTCHA image"><button class="button button-outline button-small" type="button" data-captcha-refresh>Refresh code</button></div><label>CAPTCHA code<input name="captcha_answer" maxlength="6" required autocomplete="off"></label></section>
<button class="button button-primary button-wide" name="forgot_identify" value="1">Continue</button></form>
<?php endif; ?><p class="auth-switch"><a href="index.php?page=login">Return to login</a></p></section></main>