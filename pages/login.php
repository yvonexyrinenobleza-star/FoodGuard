<main class="auth-page">
    <section class="auth-card">
        <a class="brand auth-brand" href="index.php"><span class="brand-mark">F</span>FoodGuard</a>
        <h1>Welcome Back!</h1><p class="muted">Sign in to your account</p>
        <form method="post" action="index.php?page=login" class="form-stack" data-login-form>
            <?= csrf_field() ?>
            <label>Username or Email<input name="identity" autocomplete="username" minlength="6" maxlength="190" required placeholder="Enter your username or email"></label>
            <label>Password<span class="password-field"><input id="login-password" type="password" name="password" autocomplete="current-password" required placeholder="Enter your password"><button class="password-toggle" type="button" data-password-toggle aria-controls="login-password" aria-pressed="false">Show</button></span></label>
            <section class="captcha-panel" aria-labelledby="login-captcha-heading">
                <h2 id="login-captcha-heading">Human verification</h2>
                <div class="captcha-challenge"><img class="captcha-image" data-captcha-image src="captcha.php" alt="CAPTCHA image"><button class="button button-outline button-small" type="button" data-captcha-refresh>Refresh code</button></div>
                <label>CAPTCHA code<input name="captcha_answer" maxlength="6" required autocomplete="off"></label>
            </section>
            <?php $lockoutUntil = (int)($_SESSION['login_lockout_until'] ?? 0); $lockoutRemaining = max(0, $lockoutUntil - time()); ?>
            <?php if ($lockoutRemaining > 0): ?><p class="notice-panel" data-lockout-countdown="<?= $lockoutUntil ?>">Account temporarily locked. Try again in <strong data-countdown-value><?= $lockoutRemaining ?></strong> seconds.</p><?php endif; ?>
            <div class="form-meta"><?php if ((int) ($_SESSION['login_failures'] ?? 0) >= IT107_FAILED_LOGINS_FOR_FORGOT_PASSWORD): ?><a href="index.php?page=forgot-password">Forgot Password?</a><?php endif; ?></div>
            <button type="submit" class="button button-primary button-wide" name="login" value="1" <?= $lockoutRemaining > 0 ? 'disabled' : '' ?>>Login</button>
        </form>
        <p class="auth-switch">Don't have an account? <a data-register-link href="<?= $lockoutRemaining > 0 ? '#' : 'index.php?page=register' ?>" data-register-href="index.php?page=register" <?= $lockoutRemaining > 0 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Register</a></p>
    </section>
</main>
