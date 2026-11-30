document.addEventListener('DOMContentLoaded', () => {
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const menuToggle = document.querySelector('.public-header .menu-toggle');
    const scrim = document.querySelector('.sidebar-scrim');

    const setSidebar = (open) => {
        document.body.classList.toggle('sidebar-open', open);
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', String(open));
    };

    sidebarToggle?.addEventListener('click', () => {
        setSidebar(!document.body.classList.contains('sidebar-open'));
    });
    scrim?.addEventListener('click', () => setSidebar(false));
    document.querySelectorAll('.sidebar-nav a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 820px)').matches) setSidebar(false);
        });
    });

    menuToggle?.addEventListener('click', () => {
        const nav = document.querySelector('.public-nav');
        const open = nav?.classList.toggle('is-open') ?? false;
        menuToggle.setAttribute('aria-expanded', String(open));
    });

    const fileInput = document.querySelector('[data-image-input]');
    const preview = document.querySelector('[data-image-preview]');
    const dropZone = document.querySelector('[data-drop-zone]');
    if (fileInput && preview) {
        let previewUrl = '';
        const allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const showPreview = (file) => {
            if (!file) return;
            if (!allowedImageTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
                fileInput.setCustomValidity(file.size > 5 * 1024 * 1024 ? 'Choose an image smaller than 5 MB.' : 'Use a valid JPG, PNG, or WEBP image.');
                fileInput.value = '';
                preview.hidden = true;
                document.querySelector('[data-preview-placeholder]')?.removeAttribute('hidden');
                fileInput.reportValidity();
                return;
            }
            fileInput.setCustomValidity('');
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
            document.querySelector('[data-preview-placeholder]')?.setAttribute('hidden', '');
        };
        fileInput.addEventListener('change', () => showPreview(fileInput.files?.[0]));
        dropZone?.addEventListener('dragover', (event) => {
            event.preventDefault();
            dropZone.classList.add('is-dragging');
        });
        dropZone?.addEventListener('dragleave', () => dropZone.classList.remove('is-dragging'));
        dropZone?.addEventListener('drop', (event) => {
            event.preventDefault();
            dropZone.classList.remove('is-dragging');
            const file = event.dataTransfer?.files?.[0];
            if (file && fileInput instanceof HTMLInputElement) {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                fileInput.files = transfer.files;
                showPreview(file);
            }
        });
        window.addEventListener('pagehide', () => { if (previewUrl) URL.revokeObjectURL(previewUrl); }, { once: true });
    }

    document.querySelector('[data-prediction-form]')?.addEventListener('submit', () => {
        const button = document.querySelector('[data-submit-prediction]');
        if (button instanceof HTMLButtonElement) {
            window.setTimeout(() => {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.textContent = 'Analyzing image…';
            }, 0);
        }
    });

    document.querySelectorAll('[data-password-strength]').forEach((meter) => {
        const input = document.getElementById(meter.getAttribute('data-password-strength') || '');
        if (!(input instanceof HTMLInputElement)) return;
        const updateStrength = () => {
            const value = input.value;
            const classes = [/[a-z]/.test(value), /[A-Z]/.test(value), /[0-9]/.test(value), /[^A-Za-z0-9]/.test(value)].filter(Boolean).length;
            let strength = 'Weak';
            if ([...value].length >= 8 && classes >= 2) strength = classes >= 3 && [...value].length >= 12 ? 'Strong' : 'Medium';
            meter.textContent = `Strength: ${value.length ? strength : '—'}`;
            meter.dataset.strength = value.length ? strength.toLowerCase() : 'empty';
        };
        input.addEventListener('input', updateStrength);
        updateStrength();
    });

    const availabilityUsernameInput = document.querySelector('[data-username-availability]');
    const availabilityUsernameStatus = document.querySelector('[data-username-status]');
    if (availabilityUsernameInput && availabilityUsernameStatus) {
        let availabilityTimer = 0;
        let requestController = null;
        availabilityUsernameInput.addEventListener('input', () => {
            window.clearTimeout(availabilityTimer);
            requestController?.abort();
            const value = availabilityUsernameInput.value.trim();
            availabilityUsernameStatus.textContent = '';
            availabilityUsernameStatus.removeAttribute('data-state');
            if (value.length < Number(availabilityUsernameInput.minLength) || !/^[A-Za-z][A-Za-z0-9]*$/.test(value)) return;
            availabilityUsernameStatus.textContent = 'Checking username…';
            availabilityTimer = window.setTimeout(async () => {
                requestController = new AbortController();
                try {
                    const response = await fetch(`index.php?page=username-availability&username=${encodeURIComponent(value)}`, { credentials: 'same-origin', cache: 'no-store', signal: requestController.signal });
                    const result = await response.json();
                    if (availabilityUsernameInput.value.trim() !== value) return;
                    availabilityUsernameStatus.textContent = result.message || 'Username availability could not be checked.';
                    availabilityUsernameStatus.dataset.state = result.available ? 'available' : 'unavailable';
                } catch (error) {
                    if (error.name !== 'AbortError') availabilityUsernameStatus.textContent = 'Username availability could not be checked right now.';
                }
            }, 300);
        });
    }

    const birthdateInput = document.querySelector('[data-birthdate]');
    const ageOutput = document.querySelector('[data-calculated-age]');
    if (birthdateInput && ageOutput) {
        const updateAge = () => {
            if (!birthdateInput.value) { ageOutput.value = ''; return; }
            const birth = new Date(`${birthdateInput.value}T00:00:00`);
            const today = new Date();
            let age = today.getFullYear() - birth.getFullYear();
            if (today.getMonth() < birth.getMonth() || (today.getMonth() === birth.getMonth() && today.getDate() < birth.getDate())) age--;
            ageOutput.value = Number.isFinite(age) && age >= 0 ? String(age) : '';
        };
        birthdateInput.addEventListener('input', updateAge);
        birthdateInput.addEventListener('change', updateAge);
        updateAge();
    }

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls') || '');
            if (!(input instanceof HTMLInputElement)) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(input.type === 'text'));
            button.textContent = input.type === 'text' ? 'Hide' : 'Show';
        });
    });

    const registrationForm = document.querySelector('[data-registration-form]');
    if (registrationForm instanceof HTMLFormElement) {
        const usernameInput = registrationForm.querySelector('input[name="username"]');
        const passwordInput = registrationForm.querySelector('input[name="password"]');
        const confirmPasswordInput = registrationForm.querySelector('input[name="confirm_password"]');
        const categoryInput = registrationForm.querySelector('[data-user-category]');
        const mobileInput = registrationForm.querySelector('[data-mobile-number]');
        const establishmentInput = registrationForm.querySelector('[data-food-establishment]');
        const allergiesInput = registrationForm.querySelector('[data-food-allergies]');
        const allowedCategories = ['Consumer', 'Food Vendor', 'Food Handler'];
        const establishmentPattern = /^[\p{L}\p{N} .,'&()\/#-]+$/u;
        const allergiesPattern = /^[\p{L} ,\-]*$/u;
        const messages = {
            username: 'Username must be 6–20 characters and start with a letter.',
            password: 'Password must be at least 8 characters.',
            confirmPassword: 'Password confirmation does not match.',
            category: 'Please select a valid user category.',
            mobile: 'Mobile Number must be 11 digits and start with 09.',
            establishmentRequired: 'Please enter your food establishment or organization name.',
            establishmentLength: 'Food Establishment Name must be 100 characters or fewer.',
            establishmentCharacters: 'Food Establishment Name contains invalid characters.',
            allergies: 'Known Food Allergies may contain only letters, spaces, commas, and hyphens (maximum 200 characters).',
        };

        const validateRegistrationFields = () => {
            if (!(categoryInput instanceof HTMLSelectElement)
                || !(mobileInput instanceof HTMLInputElement)
                || !(establishmentInput instanceof HTMLInputElement)
                || !(allergiesInput instanceof HTMLTextAreaElement)) return;

            // Username validation
            if (usernameInput instanceof HTMLInputElement) {
                const username = usernameInput.value.trim();
                const usernameOk = username.length >= 6 && username.length <= 20 && /^[A-Za-z][A-Za-z0-9]*$/.test(username);
                usernameInput.setCustomValidity(usernameOk ? '' : messages.username);
            }

            // Password validation
            if (passwordInput instanceof HTMLInputElement && confirmPasswordInput instanceof HTMLInputElement) {
                const passwordLength = [...passwordInput.value].length;
                const passwordOk = passwordLength >= 8 && passwordLength <= 64;
                passwordInput.setCustomValidity(passwordOk ? '' : messages.password);

                const confirmOk = passwordInput.value === confirmPasswordInput.value && confirmPasswordInput.value.length > 0;
                confirmPasswordInput.setCustomValidity(confirmOk ? '' : messages.confirmPassword);
            }

            categoryInput.setCustomValidity(allowedCategories.includes(categoryInput.value) ? '' : messages.category);
            mobileInput.setCustomValidity(/^09[0-9]{9}$/.test(mobileInput.value) ? '' : messages.mobile);

            const requiresEstablishment = ['Food Vendor', 'Food Handler'].includes(categoryInput.value);
            establishmentInput.required = requiresEstablishment;
            if (requiresEstablishment && establishmentInput.value.trim() === '') {
                establishmentInput.setCustomValidity(messages.establishmentRequired);
            } else if (establishmentInput.value.length > 100) {
                establishmentInput.setCustomValidity(messages.establishmentLength);
            } else if (establishmentInput.value !== '' && !establishmentPattern.test(establishmentInput.value)) {
                establishmentInput.setCustomValidity(messages.establishmentCharacters);
            } else {
                establishmentInput.setCustomValidity('');
            }

            allergiesInput.setCustomValidity(
                allergiesInput.value.length > 200 || !allergiesPattern.test(allergiesInput.value)
                    ? messages.allergies
                    : ''
            );

            const questionCheckboxes = [...registrationForm.querySelectorAll('input[name="security_questions[]"]')];
            const selectedQuestions = questionCheckboxes.filter((checkbox) => checkbox.checked);
            questionCheckboxes.forEach((checkbox) => {
                checkbox.disabled = !checkbox.checked && selectedQuestions.length >= 3;
            });
            questionCheckboxes.forEach((checkbox) => {
                const answer = registrationForm.querySelector(`[name="security_answer_${checkbox.value}"]`);
                if (answer instanceof HTMLInputElement) {
                    answer.required = checkbox.checked;
                    answer.disabled = !checkbox.checked;
                }
            });

            const questionSelectionValid = selectedQuestions.length === 3;
            questionCheckboxes.forEach((checkbox) => {
                checkbox.setCustomValidity(questionSelectionValid ? '' : 'Please select exactly 3 different security questions.');
            });
        };

        registrationForm.addEventListener('input', validateRegistrationFields);
        registrationForm.addEventListener('change', validateRegistrationFields);
        registrationForm.addEventListener('submit', (event) => {
            validateRegistrationFields();
            if (!registrationForm.checkValidity()) {
                event.preventDefault();
                registrationForm.reportValidity();
            }
        });
        validateRegistrationFields();
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-confirm') || 'Continue?')) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-captcha-refresh]').forEach((button) => {
        button.addEventListener('click', () => {
            const panel = button.closest('.captcha-panel');
            const image = panel?.querySelector('[data-captcha-image]');
            const answer = panel?.querySelector('input[name="captcha_answer"]');
            if (image instanceof HTMLImageElement) {
                const url = new URL(image.src, window.location.href);
                url.searchParams.set('refresh', String(Date.now()));
                image.src = url.toString();
            }
            if (answer instanceof HTMLInputElement) { answer.value = ''; answer.focus(); }
        });
    });

    const lockoutNotice = document.querySelector('[data-lockout-countdown]');
    if (lockoutNotice) {
        const deadline = Number(lockoutNotice.getAttribute('data-lockout-countdown')) * 1000;
        const output = lockoutNotice.querySelector('[data-countdown-value]');
        const loginButton = document.querySelector('[data-login-form] button[name="login"]');
        const registerLink = document.querySelector('[data-register-link]');
        const tick = () => {
            const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            if (output) output.textContent = String(remaining);
            if (remaining === 0) {
                loginButton?.removeAttribute('disabled');
                registerLink?.removeAttribute('aria-disabled');
                registerLink?.removeAttribute('tabindex');
                if (registerLink) registerLink.setAttribute('href', registerLink.getAttribute('data-register-href') || 'index.php?page=register');
                lockoutNotice.remove();
            } else window.setTimeout(tick, 250);
        };
        tick();
    }

    const resendCountdown = document.querySelector('[data-otp-resend-countdown]');
    if (resendCountdown) {
        const resendButton = document.querySelector('[data-otp-resend]');
        let seconds = Math.max(0, Number(resendCountdown.dataset.seconds || 0));
        const remaining = Number(resendCountdown.dataset.remaining || 0);
        const renderResendState = () => {
            resendButton?.toggleAttribute('disabled', seconds > 0 || remaining < 1);
            if (seconds > 0) resendCountdown.textContent = `Resend available in ${seconds} seconds.`;
            else if (remaining < 1) resendCountdown.textContent = 'You have used all resends for this 15-minute period.';
            else resendCountdown.textContent = `You may resend up to ${remaining} more time(s) in this 15-minute period.`;
            if (seconds > 0) { seconds--; window.setTimeout(renderResendState, 1000); }
        };
        renderResendState();
    }

    const idleWarning = document.querySelector('[data-idle-warning]');
    const stayButton = document.querySelector('[data-stay-signed-in]');
    const logoutForm = document.querySelector('[data-idle-logout]');
    const csrfMeta = idleWarning;
    if (idleWarning && logoutForm) {
        const warningAfter = 14 * 60 * 1000;
        const timeoutAfter = 15 * 60 * 1000;
        let lastActivity = Date.now();
        let warned = false;
        const markActive = () => { lastActivity = Date.now(); warned = false; idleWarning.hidden = true; };
        ['pointerdown','keydown','input','scroll','touchstart'].forEach((eventName) => document.addEventListener(eventName, markActive, { passive: true }));
        stayButton?.addEventListener('click', async () => {
            markActive();
            const token = csrfMeta?.getAttribute('data-csrf') || '';
            try { await fetch('session-ping.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({csrf:token}) }); } catch (_) { /* Server still enforces the timeout. */ }
        });
        window.setInterval(() => {
            const idleFor = Date.now() - lastActivity;
            if (idleFor >= timeoutAfter) { logoutForm.requestSubmit(); return; }
            if (idleFor >= warningAfter && !warned) { warned = true; idleWarning.hidden = false; }
        }, 1000);
        window.setInterval(async () => {
            if (Date.now() - lastActivity > 60000) return;
            const token = csrfMeta?.getAttribute('data-csrf') || '';
            try { await fetch('session-ping.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({csrf:token}) }); } catch (_) { /* Ignore transient keep-alive failures. */ }
        }, 60000);
    }

    const securityMetrics = document.querySelector('[data-security-refresh]');
    if (securityMetrics) {
        const metricMap = {
            'failed_logins_today': 'failed_logins',
            'successful_logins_today': 'successful_logins',
            'locked_accounts_now': 'locked_accounts',
            'blocked_ips_now': 'blocked_ips',
            'flags_today': 'flags',
            'otp_sent_today': 'otp_sent',
            'otp_failed_today': 'otp_failed',
            'alert_emails_today': 'alerts_sent'
        };
        const refreshSecurity = async () => {
            try {
                const response = await fetch('security-data.php', { credentials: 'same-origin', cache: 'no-store' });
                if (!response.ok) return;
                const payload = await response.json();
                document.querySelectorAll('[data-security-metric]').forEach((node) => {
                    const key = metricMap[node.getAttribute('data-security-metric') || ''];
                    if (key && Number.isFinite(Number(payload.summary?.[key]))) node.textContent = String(payload.summary[key]);
                });
                const updated = document.querySelector('[data-security-updated]');
                if (updated && payload.updated_at) updated.textContent = `Last refreshed: ${new Date(payload.updated_at).toLocaleString()}`;
            } catch (_) { /* Keep the last server-rendered snapshot visible. */ }
        };
        window.setInterval(refreshSecurity, 60000);
    }

    // Register service worker for PWA support
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('./sw.js')
                .then((registration) => {
                    console.log('FoodGuard SW registered:', registration.scope);
                })
                .catch((error) => {
                    console.log('FoodGuard SW registration failed:', error);
                });
        });
    }

    // PWA install prompt handling
    let deferredPrompt;
    const installHint = document.getElementById('pwa-install-hint');
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (installHint) installHint.style.display = 'block';
    });
});
