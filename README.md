# FoodGuard

**FoodGuard: Machine Learning-Based Food Freshness Classification and Community Food Safety Information System**

PHP 8.2 + MariaDB/MySQL + Python FastAPI + PyTorch MobileNetV2.

> The ML prediction feature returns a visual estimate only. It cannot prove that food is safe to eat.

## 1. Safe installation on Windows/XAMPP

1. Back up the current `foodguard_db` database and the current project folder.
2. Copy this project into `C:\xampp_new\htdocs\FoodGuard` (or your own XAMPP `htdocs` path).
3. Create `C:\xampp_new\foodguard_private\.env` (outside `htdocs`) by copying `.env.example`, then enter the database/SMTP settings. Set `FG_ENV_FILE` in Apache configuration (for example, `SetEnv FG_ENV_FILE "C:/xampp_new/foodguard_private/.env"`) and restart Apache. **Never create or upload a secret-bearing `.env` inside the project or commit this file.** Keep the existing `FG_ALLERGY_ENCRYPTION_KEY` from the working installation; do not generate a new one if the database already contains encrypted allergy records. PHP CLI uses the same external path by default; set `FG_ENV_FILE` explicitly when using another installation location.
4. Start Apache and MySQL in XAMPP. Enable PHP extensions `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, and `curl` in the active `php.ini`, then restart Apache.
5. Import `database/schema.sql` only for a brand-new empty database. For an existing FoodGuard database, back it up and run `database/migrations/20261124_add_security_flags.sql` and `database/migrations/20261127_add_community_comments.sql` in phpMyAdmin, checking each before applying. Do not re-import the full schema over an existing database.
6. Open `http://localhost/FoodGuard/`.

## 2. Python ML service

Use your installed Python 3.13 if its PyTorch/Torchvision wheels install successfully; otherwise use Python 3.11. Keep the virtual environment separate from PHP/XAMPP:

```powershell
cd C:\xampp_new\htdocs\FoodGuard\ml_service
py -3.13 -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
pip install -r requirements.txt
```

Place the extracted AgriFreshNET and FoodClass folders inside `ml_service\datasets\raw\`. The training loader recognizes folder names containing `Fresh`, `Semi Fresh`/`Near Expiry`, or `Rotten`/`Spoiled`. It skips folders whose freshness label cannot be inferred. Inspect the printed class counts before training.

```powershell
python train.py --data datasets/raw --epochs 8 --batch-size 8
```

The script creates `models/foodguard_mobilenetv2.pth` and a `.metrics.json` report. It uses a stratified train/validation/test split and prints independent test metrics. Do not present the model as validated if the dataset labels, class counts, or test performance are poor. On an 8 GB RAM CPU-only laptop, use batch size 4 or 8 and reduce epochs if needed. The first run may download pretrained MobileNetV2 weights.

Start the local API in a second terminal:

```powershell
cd C:\xampp_new\htdocs\FoodGuard\ml_service
.\.venv\Scripts\Activate.ps1
python -m uvicorn src.api:app --host 127.0.0.1 --port 8002
```

Check `http://127.0.0.1:8002/health`. `model_loaded` must be `true`. The PHP Food Checker calls this local API. PHP `curl` must be enabled. If no trained weights exist, the API returns HTTP 503 and the checker shows an error instead of inventing an AI result.

## 3. Security monitoring

Apply the security-flags migration before opening Admin → Security Monitoring. Run the monitor from PowerShell in the project root:

```powershell
C:\xampp_new\php\php.exe scripts\monitor.php
```

The script is CLI-only and `scripts/.htaccess` blocks browser access. For periodic execution, configure Windows Task Scheduler to run that command every 15 minutes. The admin dashboard is read-only; `security-data.php` requires an authenticated admin session.

## 4. Secret and data handling

- `.env`, `config/config.php`, `vendor/`, local logs, uploaded images, datasets and trained weights must not be committed.
- Never regenerate the allergy encryption key for an existing database. Losing it makes existing encrypted allergy records unreadable.
- Keep the SQL dump private if it contains real users, hashes, IP addresses, or encrypted personal data. Create a separate sanitized demo dump for submission.
- Only grant the `admin` role through a controlled database operation. Public registration never grants admin privileges. The Food Library scans the existing `ml_service/datasets/raw/AgriFreshNET/Processed Data` folders and displays only foods with real image files; freshness labels are dataset classes, not shelf-life values.

## 5. Verification still required on the target XAMPP machine

Run the project against a backup copy of the real database and verify SMTP delivery, OTP expiry/resend limits, lockout tiers, IP blocking, session timeout, password history, recovery flow, the CLI monitor, JSON endpoint authorization, and ML predictions. PHP syntax checks alone do not prove these flows work. Keep evidence of real test results; do not mark untested checklist items as passed.
