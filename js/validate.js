document.addEventListener('DOMContentLoaded', () => {
    const loading = (el) => {
        if (!el) return;
        el.textContent = 'Checking…';
        el.className = 'field-error';
    };

    // Live username availability check (server endpoint, not a client guess).
    const username = document.getElementById('username');
    const usernameResult = document.getElementById('username-result');
    let usernameTimer;
    if (username && usernameResult) {
        username.addEventListener('input', () => {
            clearTimeout(usernameTimer);
            usernameTimer = setTimeout(() => {
                const value = username.value.trim();
                if (value.length < 7) {
                    usernameResult.textContent = '';
                    return;
                }
                loading(usernameResult);
                fetch('username_check.php?u=' + encodeURIComponent(value), { credentials: 'same-origin' })
                    .then((r) => r.json())
                    .then((data) => {
                        usernameResult.textContent = data.message || '';
                        usernameResult.className = data.available ? 'field-error text-success' : 'field-error';
                    })
                    .catch(() => { usernameResult.textContent = ''; });
            }, 350);
        });
    }

    // Password strength meter. Weak cannot be submitted (server also refuses).
    const password = document.getElementById('password');
    const strengthText = document.getElementById('strength-text');
    const strengthBar = document.getElementById('strength-bar');
    const passwordMin = parseInt((password && password.dataset.passwordMin) || '8', 10);
    const scorePassword = (value) => {
        let score = 0;
        if (value.length >= passwordMin) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) score++;
        return score;
    };
    if (password && strengthText && strengthBar) {
        const update = () => {
            const score = scorePassword(password.value);
            const labels = ['Weak', 'Weak', 'Medium', 'Strong'];
            strengthText.textContent = password.value ? labels[Math.min(score, 3)] : '';
            strengthBar.style.width = (score * 33.34) + '%';
            strengthBar.className = ['strength-weak', 'strength-medium', 'strength-strong'][Math.max(0, score - 1)];
            password.setCustomValidity(score === 0 && password.value ? 'Password is weak.' : '');
        };
        password.addEventListener('input', update);
        update();
    }

    // Auto-compute age from birthdate; server recalculates independently.
    const birthdate = document.getElementById('birthdate');
    const ageField = document.getElementById('age');
    if (birthdate && ageField) {
        const updateAge = () => {
            const birth = new Date(birthdate.value + 'T00:00:00');
            if (isNaN(birth.getTime())) { ageField.value = ''; return; }
            const today = new Date();
            let age = today.getFullYear() - birth.getFullYear();
            const beforeBirthday = today.getMonth() < birth.getMonth() ||
                (today.getMonth() === birth.getMonth() && today.getDate() < birth.getDate());
            if (beforeBirthday) age--;
            ageField.value = age >= 0 ? age : '';
        };
        birthdate.addEventListener('change', updateAge);
        updateAge();
    }

    // Show / hide password toggle (text button or eye icon).
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        const icon = button.querySelector('i');
        button.addEventListener('click', () => {
            const target = document.getElementById(button.dataset.togglePassword);
            if (!target) return;
            const reveal = target.type === 'password';
            target.type = reveal ? 'text' : 'password';
            if (icon) {
                icon.className = reveal ? 'bi bi-eye-slash' : 'bi bi-eye';
            } else {
                button.textContent = reveal ? 'Hide' : 'Show';
            }
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            button.title = reveal ? 'Hide password' : 'Show password';
        });
    });

    // CAPTCHA refresh.
    document.querySelectorAll('[data-captcha-refresh]').forEach((button) => {
        button.addEventListener('click', () => {
            const img = document.querySelector('[data-captcha-image]');
            if (img) img.src = 'captcha.php?refresh=1&r=' + Date.now();
            const input = document.querySelector('[data-captcha-input]');
            if (input) input.value = '';
        });
    });

    document.querySelectorAll('[data-disabled-link]').forEach((link) => {
        link.addEventListener('click', (event) => event.preventDefault());
    });

    // Server-enforced countdowns: JS only displays what the server calculated.
    document.querySelectorAll('[data-countdown]').forEach((el) => {
        let remaining = parseInt(el.dataset.countdown, 10);
        if (isNaN(remaining)) return;
        const render = () => {
            const m = Math.floor(remaining / 60);
            const s = remaining % 60;
            el.textContent = m + ':' + String(s).padStart(2, '0');
            if (remaining <= 0) {
                const form = el.closest('form');
                if (form) {
                    form.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; });
                }
            } else {
                remaining--;
                setTimeout(render, 1000);
            }
        };
        render();
    });

    // Lockout countdown: keep every visible counter in sync, then reload with a GET.
    const locks = document.querySelectorAll('[data-lock-until]');
    if (locks.length) {
        let remaining = parseInt(locks[0].dataset.lockUntil, 10);
        if (!isNaN(remaining)) {
            const render = () => {
                locks.forEach((el) => { el.textContent = Math.max(0, remaining) + 's'; });
                if (remaining <= 0) {
                    window.location.replace(window.location.pathname);
                    return;
                }
                remaining--;
                setTimeout(render, 1000);
            };
            render();
        }
    }

    // Session countdown. Demo mode closes the session even while the user clicks.
    if (document.body.classList.contains('app-body')) {
        const body = document.body;
        const limit = parseInt(body.dataset.idleSeconds || '900', 10);
        const demo = parseInt(body.dataset.demoSeconds || '0', 10);
        let left = parseInt(body.dataset.sessionLeft || String(limit), 10);
        const logoutUrl = body.dataset.logoutUrl || 'logout.php?timeout=1';
        const banner = document.getElementById('idle-warning');
        const say = (text) => {
            if (!banner) return;
            banner.textContent = text;
            banner.classList.remove('d-none');
        };

        if (demo > 0) {
            const overlay = document.getElementById('session-overlay');
            const secondsEl = document.getElementById('session-seconds');
            const barEl = document.getElementById('session-bar');
            const titleEl = document.getElementById('session-title');
            const logoutBtn = document.getElementById('session-logout');
            const progressEl = document.querySelector('.session-progress');
            const total = Math.max(1, demo);
            let deadline = 0;
            let showAt = Date.now();
            let started = false;
            let visible = false;
            let finished = false;
            const paint = (value) => {
                const safe = Math.max(0, value);
                if (secondsEl) secondsEl.textContent = String(safe);
                const ratio = Math.max(0, Math.min(1, safe / total));
                if (barEl) barEl.style.width = (ratio * 100).toFixed(1) + '%';
                if (progressEl) progressEl.setAttribute('aria-valuenow', String(Math.round(ratio * 100)));
                if (overlay) overlay.classList.toggle('is-urgent', safe > 0 && safe <= 3);
            };
            if (overlay) overlay.classList.add('d-none');
            if (banner) banner.classList.add('d-none');
            paint(left > 0 ? left : total);

            const finish = () => {
                if (finished) return;
                finished = true;
                paint(0);
                if (overlay) {
                    overlay.classList.remove('d-none');
                    overlay.classList.add('is-done');
                }
                if (titleEl) titleEl.textContent = 'Signing you out…';
                window.setTimeout(() => { window.location.href = logoutUrl; }, 850);
            };

            if (logoutBtn) {
                logoutBtn.addEventListener('click', () => { window.location.href = logoutUrl; });
            }

            function tick() {
                /* Wall-clock deadline: clicks and background tabs cannot extend it. */
                if (!visible) return;
                const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
                if (remaining <= 0) { finish(); return; }
                paint(remaining);
                window.setTimeout(tick, 200);
            }

            function show() {
                if (finished) return;
                if (Date.now() >= deadline) { finish(); return; }
                if (visible) return;
                visible = true;
                if (overlay) overlay.classList.remove('d-none');
                tick();
            }

            const schedule = (grace, remaining) => {
                if (started) return;
                started = true;
                const g = Math.max(0, parseInt(grace, 10) || 0);
                const r = Math.max(0, parseInt(remaining, 10) || 0);
                const span = r > 0 ? r : total;
                showAt = Date.now() + g * 1000;
                deadline = showAt + span * 1000;

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden || finished) return;
                    if (Date.now() >= deadline) { finish(); return; }
                    if (!visible && Date.now() >= showAt) show();
                });

                if (g <= 0) show();
                else window.setTimeout(show, g * 1000);
            };

            /* Keep the dashboard clean for the grace period; the card appears
               only after it, then counts down to sign-out. */
            const graceAttr = parseInt(body.dataset.demoGrace || '0', 10);
            const armUrl = body.dataset.demoArmUrl || 'demo_arm.php';
            const fallback = window.setTimeout(() => schedule(graceAttr, left > 0 ? left : total), 3000);
            fetch(armUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            }).then((res) => {
                if (!res.ok) throw new Error('arm failed');
                return res.json();
            }).then((data) => {
                window.clearTimeout(fallback);
                schedule(data.grace, data.remaining);
            }).catch(() => {
                window.clearTimeout(fallback);
                schedule(graceAttr, left > 0 ? left : total);
            });
        } else {
            const warnAt = Math.max(0, limit - 60);
            window.setTimeout(() => say('Your session will expire in one minute. Stay active to continue.'), warnAt * 1000);
            window.setTimeout(() => { window.location.href = logoutUrl; }, limit * 1000);
        }
    }
});

// ---------------- Tabbed landscape registration ----------------
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-reg-form]');
    if (!form) return;

    const tabs = Array.from(form.querySelectorAll('[data-reg-tab]'));
    const panes = Array.from(form.querySelectorAll('[data-reg-pane]'));
    const prevBtn = form.querySelector('[data-reg-prev]');
    const nextBtn = form.querySelector('[data-reg-next]');
    const submitBtn = form.querySelector('[data-reg-submit]');
    const stepLabel = form.querySelector('[data-reg-step]');
    if (!tabs.length || !panes.length) return;

    let current = panes.findIndex((pane) => !pane.hidden);
    if (current < 0) current = 0;

    const controls = (pane) => Array.from(pane.querySelectorAll('input, select, textarea'))
        .filter((el) => el.type !== 'hidden' && el.name !== 'website' && !el.disabled);

    const firstInvalid = (pane) => controls(pane).find((el) => !el.checkValidity()) || null;
    const paneComplete = (index) => firstInvalid(panes[index]) === null;

    // A tab is locked while any earlier step still has an invalid field.
    const isLocked = (index) => panes.slice(0, index).some((pane, k) => !paneComplete(k));

    const updateLocks = () => {
        tabs.forEach((tab, i) => {
            const locked = i > 0 && isLocked(i);
            tab.classList.toggle('is-locked', locked);
            tab.setAttribute('aria-disabled', locked ? 'true' : 'false');
            if (locked) tab.tabIndex = -1;
        });
    };

    const show = (index) => {
        current = Math.max(0, Math.min(index, panes.length - 1));
        tabs.forEach((tab, i) => {
            const on = i === current;
            tab.classList.toggle('active', on);
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;
        });
        panes.forEach((pane, i) => { pane.hidden = i !== current; });
        prevBtn.disabled = current === 0;
        nextBtn.hidden = current === panes.length - 1;
        submitBtn.hidden = current !== panes.length - 1;
        if (stepLabel) stepLabel.textContent = 'Step ' + (current + 1) + ' of ' + panes.length;
        updateLocks();
        try { history.replaceState(null, '', '#' + tabs[current].dataset.regTab); } catch (e) { /* ignore */ }
    };

    const checkPane = (pane) => {
        const bad = firstInvalid(pane);
        if (!bad) return true;
        bad.reportValidity();
        bad.focus();
        return false;
    };

    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => {
            if (i > 0 && isLocked(i)) {
                // Not allowed to skip ahead: go to the first incomplete step instead.
                const blocker = panes.findIndex((pane, k) => k < i && !paneComplete(k));
                show(blocker);
                checkPane(panes[blocker]);
                return;
            }
            show(i);
        });
        tab.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
            event.preventDefault();
            const target = event.key === 'ArrowRight' ? Math.min(i + 1, tabs.length - 1) : Math.max(i - 1, 0);
            if (target > 0 && isLocked(target)) return;
            show(target);
            tabs[target].focus();
        });
    });

    // Re-check the locks while the member types.
    let lockTimer;
    const refreshLocks = () => {
        window.clearTimeout(lockTimer);
        lockTimer = window.setTimeout(updateLocks, 120);
    };
    form.addEventListener('input', refreshLocks);
    form.addEventListener('change', refreshLocks);

    prevBtn.addEventListener('click', () => show(current - 1));
    nextBtn.addEventListener('click', () => { if (checkPane(panes[current])) show(current + 1); });

    form.addEventListener('submit', (event) => {
        for (let i = 0; i < panes.length; i++) {
            if (firstInvalid(panes[i])) {
                event.preventDefault();
                show(i);
                checkPane(panes[i]);
                return;
            }
        }
    });

    const fromHash = window.location.hash.replace('#', '');
    const hashIndex = tabs.findIndex((tab) => tab.dataset.regTab === fromHash);
    let start = hashIndex >= 0 ? hashIndex : current;
    if (start > 0 && isLocked(start)) {
        start = panes.findIndex((pane, k) => k < start && !paneComplete(k));
    }
    show(start);

    // Server-side errors: mark every wrong field and jump to the first one.
    const errorFields = (form.dataset.errorFields || '').split(',').filter(Boolean);
    errorFields.forEach((name) => {
        form.querySelectorAll('[name="' + name + '"]').forEach((el) => {
            if (el.type === 'hidden') return;
            el.classList.add('is-invalid');
            const clear = () => el.classList.remove('is-invalid');
            el.addEventListener('input', clear, { once: true });
            el.addEventListener('change', clear, { once: true });
        });
    });

    const firstError = form.dataset.firstError;
    if (firstError) {
        const field = form.querySelector('[name="' + firstError + '"]');
        const pane = field && field.closest('[data-reg-pane]');
        const index = pane ? panes.indexOf(pane) : -1;
        if (index >= 0) show(index);
        if (field) {
            window.setTimeout(() => {
                field.scrollIntoView({ block: 'center', behavior: 'smooth' });
                field.focus({ preventScroll: true });
            }, 120);
        }
    }
});

document.addEventListener('DOMContentLoaded', () => {
    // Security questions: a question picked in one slot disappears from the others.
    const selects = Array.from(document.querySelectorAll('[data-question-select]'));
    if (!selects.length) return;

    const sync = () => {
        const taken = new Map();
        selects.forEach((select) => {
            if (select.value) taken.set(select.value, select);
        });
        selects.forEach((select) => {
            Array.from(select.options).forEach((option) => {
                if (!option.value) return;
                const owner = taken.get(option.value);
                const unavailable = owner !== undefined && owner !== select;
                option.hidden = unavailable;
                option.disabled = unavailable;
            });
        });
    };

    selects.forEach((select) => select.addEventListener('change', sync));
    sync();
});

document.addEventListener('DOMContentLoaded', () => {
    // Live "used / max" counter for fields with data-char-count.
    document.querySelectorAll('[data-char-count]').forEach((input) => {
        const output = document.getElementById(input.dataset.charCount);
        if (!output) return;
        const max = input.getAttribute('maxlength') || '';
        const update = () => {
            output.textContent = input.value.length + '/' + max;
        };
        input.addEventListener('input', update);
        update();
    });
});



