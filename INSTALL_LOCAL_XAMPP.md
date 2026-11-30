# FoodGuard local setup (XAMPP / Windows)

## Important safety notes

- Work on a copy of your current project. Keep your existing `FoodGuard_Security` folder and database backup untouched until the new copy passes the checks below.
- Never upload `.env`, `config/config.php`, real SMTP credentials, encryption keys, database dumps containing real users, or trained private model data to GitHub.
- Keep the existing `FG_ALLERGY_ENCRYPTION_KEY`. Do not generate a replacement while existing encrypted allergy records are in the database.
- This working copy includes `config/config.php`. Keep database, SMTP, and encryption settings in protected runtime configuration outside the document root; never replace an existing allergy-encryption key for a database that already contains encrypted records.

## 1. Install / copy the project

1. The current working copy is `C:\xampp_new\htdocs\FoodGuard`; keep this copy separate from the original project.
2. Keep runtime credentials in `C:\xampp_new\foodguard_private\.env`, outside `htdocs` and outside the project. Use `.env.example` only as the key-name reference.
3. Set Apache's `FG_ENV_FILE` to `C:/xampp_new/foodguard_private/.env` and restart Apache. PHP CLI uses this same path by default; set `FG_ENV_FILE` explicitly if this installation is elsewhere.
4. The application rejects environment files located inside Apache's document root. Do not restore a project-local `.env` fallback or put credentials in `config\config.php`.
5. Keep database, SMTP, CAPTCHA, and encryption secrets in the private file. Do not paste credentials into chat or documentation.

## 2. Database

1. Start Apache and MySQL in XAMPP.
2. Back up the existing `foodguard_db` database in phpMyAdmin before changing anything.
3. Keep the existing database name, users, and allergy-encryption key. Do not import a fresh dump over the live database.
4. Review and apply `database/migrations/20261124_add_security_flags.sql` and `database/migrations/20261127_add_community_comments.sql` to the backed-up working database. The first migration adds monitoring flags and the second adds community comments. Inspect each and confirm it has not already been applied. Both are additive and preserve existing records.
5. Confirm the expected tables exist: `users`, `user_security_answers`, `auth_otps`, `security_activity_log`, `password_history`, `ip_blocks`, `security_flags`, plus the FoodGuard content tables.

## 3. PHP requirements

Enable PHP extensions used by the project in `php.ini`: `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `curl`, and `gd` (CAPTCHA image support). Restart Apache after changes. Check `php -m` in the same PHP installation used by XAMPP.

## 4. ML API (only after training)

1. Install Python 3.11 or 3.12 in a dedicated virtual environment under `ml_service\.venv`.
2. Open PowerShell in `ml_service` and run:

   ```powershell
   py -3.11 -m venv .venv
   .\.venv\Scripts\Activate.ps1
   python -m pip install --upgrade pip
   pip install -r requirements.txt
   ```

3. Put extracted, unmodified dataset folders under `ml_service\datasets\raw`. Do not merge or rename the original folders before checking the dataset's own label documentation.
4. Run the dataset audit / label inspection before training. The training script intentionally skips folders without an explicit freshness label and stops if there are not enough samples in all three classes.
5. Train only after confirming the class mapping is correct:

   ```powershell
   python train.py --data datasets/raw --epochs 8 --batch-size 8
   ```

6. Confirm `models\foodguard_mobilenetv2.pth` and its metrics JSON exist. Review class counts, confusion matrix, per-class precision/recall, and independent test metrics. Do not claim the model is trained or accurate before this step.
7. Start the API with `run_api.bat` and confirm `http://127.0.0.1:8002/health` reports `model_loaded: true`.

## 5. Functional checks before demo

- Register a new test user; verify the OTP email arrives and the code expires after five minutes.
- Confirm login requires password + CAPTCHA + OTP, and a PHP session is not authenticated before OTP success.
- Test wrong OTP attempts, resend cooldown, and one-time use.
- Test account lockout at 3, 6, and 9 failures (15/30/60 seconds), then successful login reset.
- Test IP block at 10 failures within 10 minutes, using a controlled test environment.
- Test forgot-password security questions, reset OTP, password history, and password-change notification.
- Test 15-minute idle timeout and session ID regeneration.
- Test all user pages, admin-only routes, read-only security monitoring, and the CLI monitor.
- Test image upload validation, API availability, real model prediction, and persistence of prediction history.
- Verify all 13 required protections against the handout and save genuine screenshots/log evidence.

## 6. Monitoring script

Run the monitor only from a command prompt, not through a browser:

```powershell
cd C:\xampp_new\htdocs\FoodGuard
C:\xampp_new\php\php.exe scripts\monitor.php
```

Adjust the PHP executable path to the actual XAMPP installation. Verify the resulting security flags and admin dashboard with a non-production test account.

## 7. Submission honesty checklist

The package cannot create a real instructor signature, actual historical weekly journal, accessible test inboxes, or four weeks of Git history. Complete these from genuine project work. Keep the GitHub repository private if it contains anything beyond sanitized demo data. Export a sanitized SQL dump with test records; do not publish the live database dump.
