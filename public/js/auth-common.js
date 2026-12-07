/* =============================================================================
   AUTH PAGES SHARED UI SCRIPT (Login & Register)
   ============================================================================= */

(function (window, document) {
    'use strict';

    const COUNTRIES = [
        { code: 'SA', dial: '966', flag: '🇸🇦', name: 'Saudi Arabia / السعودية' },
        { code: 'AE', dial: '971', flag: '🇦🇪', name: 'UAE / الإمارات' },
        { code: 'KW', dial: '965', flag: '🇰🇼', name: 'Kuwait / الكويت' },
        { code: 'BH', dial: '973', flag: '🇧🇭', name: 'Bahrain / البحرين' },
        { code: 'OM', dial: '968', flag: '🇴🇲', name: 'Oman / عمان' },
        { code: 'QA', dial: '974', flag: '🇶🇦', name: 'Qatar / قطر' },
        { code: 'YE', dial: '967', flag: '🇾🇪', name: 'Yemen / اليمن' },
        { code: 'EG', dial: '20', flag: '🇪🇬', name: 'Egypt / مصر' },
        { code: 'JO', dial: '962', flag: '🇯🇴', name: 'Jordan / الأردن' },
        { code: 'LB', dial: '961', flag: '🇱🇧', name: 'Lebanon / لبنان' },
        { code: 'SY', dial: '963', flag: '🇸🇾', name: 'Syria / سوريا' },
        { code: 'IQ', dial: '964', flag: '🇮🇶', name: 'Iraq / العراق' },
        { code: 'MA', dial: '212', flag: '🇲🇦', name: 'Morocco / المغرب' },
        { code: 'TN', dial: '216', flag: '🇹🇳', name: 'Tunisia / تونس' },
        { code: 'DZ', dial: '213', flag: '🇩🇿', name: 'Algeria / الجزائر' },
        { code: 'LY', dial: '218', flag: '🇱🇾', name: 'Libya / ليبيا' },
        { code: 'SD', dial: '249', flag: '🇸🇩', name: 'Sudan / السودان' },
        { code: 'SO', dial: '252', flag: '🇸🇴', name: 'Somalia / الصومال' },
        { code: 'TR', dial: '90', flag: '🇹🇷', name: 'Turkey / تركيا' },
        { code: 'PK', dial: '92', flag: '🇵🇰', name: 'Pakistan / باكستان' },
        { code: 'IN', dial: '91', flag: '🇮🇳', name: 'India / الهند' },
        { code: 'BD', dial: '880', flag: '🇧🇩', name: 'Bangladesh / بنغلاديش' },
        { code: 'PH', dial: '63', flag: '🇵🇭', name: 'Philippines / الفلبين' },
        { code: 'ID', dial: '62', flag: '🇮🇩', name: 'Indonesia / إندونيسيا' },
        { code: 'MY', dial: '60', flag: '🇲🇾', name: 'Malaysia / ماليزيا' },
        { code: 'SG', dial: '65', flag: '🇸🇬', name: 'Singapore / سنغافورة' },
        { code: 'NG', dial: '234', flag: '🇳🇬', name: 'Nigeria' },
        { code: 'KE', dial: '254', flag: '🇰🇪', name: 'Kenya' },
        { code: 'ET', dial: '251', flag: '🇪🇹', name: 'Ethiopia' },
        { code: 'GH', dial: '233', flag: '🇬🇭', name: 'Ghana' },
        { code: 'TZ', dial: '255', flag: '🇹🇿', name: 'Tanzania' },
        { code: 'ZA', dial: '27', flag: '🇿🇦', name: 'South Africa' },
        { code: 'US', dial: '1', flag: '🇺🇸', name: 'United States / أمريكا' },
        { code: 'GB', dial: '44', flag: '🇬🇧', name: 'United Kingdom / بريطانيا' },
        { code: 'CA', dial: '1', flag: '🇨🇦', name: 'Canada / كندا' },
        { code: 'AU', dial: '61', flag: '🇦🇺', name: 'Australia / أستراليا' },
        { code: 'DE', dial: '49', flag: '🇩🇪', name: 'Germany / ألمانيا' },
        { code: 'FR', dial: '33', flag: '🇫🇷', name: 'France / فرنسا' },
        { code: 'IT', dial: '39', flag: '🇮🇹', name: 'Italy / إيطاليا' },
        { code: 'ES', dial: '34', flag: '🇪🇸', name: 'Spain / إسبانيا' },
        { code: 'RU', dial: '7', flag: '🇷🇺', name: 'Russia / روسيا' },
        { code: 'CN', dial: '86', flag: '🇨🇳', name: 'China / الصين' },
        { code: 'JP', dial: '81', flag: '🇯🇵', name: 'Japan / اليابان' },
        { code: 'KR', dial: '82', flag: '🇰🇷', name: 'South Korea / كوريا' },
        { code: 'BR', dial: '55', flag: '🇧🇷', name: 'Brazil' },
        { code: 'MX', dial: '52', flag: '🇲🇽', name: 'Mexico' },
        { code: 'AR', dial: '54', flag: '🇦🇷', name: 'Argentina' },
        { code: 'NL', dial: '31', flag: '🇳🇱', name: 'Netherlands / هولندا' },
        { code: 'SE', dial: '46', flag: '🇸🇪', name: 'Sweden / السويد' },
        { code: 'NO', dial: '47', flag: '🇳🇴', name: 'Norway / النرويج' },
        { code: 'CH', dial: '41', flag: '🇨🇭', name: 'Switzerland / سويسرا' },
        { code: 'AT', dial: '43', flag: '🇦🇹', name: 'Austria / النمسا' },
        { code: 'BE', dial: '32', flag: '🇧🇪', name: 'Belgium / بلجيكا' }
    ];

    function toggleTheme() {
        const html = document.documentElement;
        const current = html.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        try {
            localStorage.setItem('fe_theme', next);
        } catch (e) {}
    }

    function initTabs(containerSelector) {
        const root = document.querySelector(containerSelector);
        if (!root) return;

        const buttons = root.querySelectorAll('[data-auth-tab]');
        const panes = document.querySelectorAll('[data-auth-pane]');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-auth-tab');
                buttons.forEach(function (b) {
                    const isActive = b === btn;
                    b.classList.toggle('active', isActive);
                    b.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                panes.forEach(function (pane) {
                    const isTarget = pane.getAttribute('data-auth-pane') === target;
                    pane.classList.toggle('active', isTarget);
                });
            });
        });
    }

    function initCountryPicker(cfg) {
        const btn = document.getElementById(cfg.btnId);
        const dropdown = document.getElementById(cfg.dropdownId);
        const search = document.getElementById(cfg.searchId);
        const list = document.getElementById(cfg.listId);
        const flagEl = document.getElementById(cfg.flagId);
        const dialEl = document.getElementById(cfg.dialId);
        const hiddenEl = document.getElementById(cfg.hiddenId);
        const wrapper = document.getElementById(cfg.wrapperId);
        const phoneInput = document.getElementById(cfg.phoneId);

        if (!btn || !dropdown || !list) {
            return;
        }

        function render(filter) {
            const query = (filter || '').trim().toLowerCase();
            list.innerHTML = '';

            COUNTRIES.filter(function (c) {
                return !query ||
                    c.name.toLowerCase().includes(query) ||
                    c.code.toLowerCase().includes(query) ||
                    c.dial.includes(query.replace('+', ''));
            }).forEach(function (c) {
                const item = document.createElement('div');
                item.className = 'auth-country-item';
                item.innerHTML =
                    '<span>' + c.flag + '</span>' +
                    '<span>' + c.name + '</span>' +
                    '<span class="dial">+' + c.dial + '</span>';

                item.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (flagEl) flagEl.textContent = c.flag;
                    if (dialEl) dialEl.textContent = '+' + c.dial;
                    if (hiddenEl) hiddenEl.value = c.dial;
                    close();
                    if (phoneInput) phoneInput.focus();
                });

                list.appendChild(item);
            });
        }

        function close() {
            dropdown.classList.remove('open');
        }

        function open() {
            document.querySelectorAll('.auth-country-dropdown.open').forEach(function (el) {
                if (el !== dropdown) el.classList.remove('open');
            });
            dropdown.classList.add('open');
            if (search) {
                search.value = '';
                render('');
                setTimeout(function () { search.focus(); }, 10);
            }
        }

        render('');

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (dropdown.classList.contains('open')) {
                close();
            } else {
                open();
            }
        });

        dropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        if (search) {
            search.addEventListener('input', function () {
                render(this.value);
            });
            search.addEventListener('click', function (e) {
                e.stopPropagation();
            });
        }

        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && !btn.contains(e.target)) {
                close();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                close();
            }
        });

        if (phoneInput && wrapper) {
            phoneInput.addEventListener('focus', function () {
                wrapper.classList.add('is-focused');
            });
            phoneInput.addEventListener('blur', function () {
                wrapper.classList.remove('is-focused');
            });
        }
    }

    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-toggle-password');
                const input = document.getElementById(targetId);
                if (!input) return;

                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');

                const icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye', !isPassword);
                    icon.classList.toggle('fa-eye-slash', isPassword);
                }
            });
        });
    }

    function initPasswordStrength(cfg) {
        const passInput = document.getElementById(cfg.passwordId);
        const confInput = document.getElementById(cfg.confirmId);
        const meterWrap = document.getElementById(cfg.meterId);
        const strengthText = document.getElementById(cfg.textId);
        const matchHint = document.getElementById(cfg.matchId);
        const labels = cfg.labels || {};

        if (!passInput || !meterWrap) return;

        function evaluateStrength() {
            const val = passInput.value || '';
            let score = 0;

            if (val.length >= 8) score++;
            if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
            if (/\d/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val) || val.length >= 12) score++;

            if (val.length > 0 && score === 0) score = 1;

            meterWrap.setAttribute('data-level', String(score));

            if (strengthText) {
                if (!val.length) {
                    strengthText.textContent = labels.idle || '';
                } else if (score <= 1) {
                    strengthText.textContent = labels.weak || 'Weak';
                } else if (score === 2) {
                    strengthText.textContent = labels.fair || 'Fair';
                } else if (score === 3) {
                    strengthText.textContent = labels.good || 'Good';
                } else {
                    strengthText.textContent = labels.strong || 'Strong';
                }
            }
        }

        function evaluateMatch() {
            if (!confInput || !matchHint) return;
            const passVal = passInput.value || '';
            const confVal = confInput.value || '';

            matchHint.classList.remove('is-match', 'is-mismatch');
            if (!confVal.length) {
                matchHint.textContent = '';
                return;
            }

            if (passVal === confVal) {
                matchHint.classList.add('is-match');
                matchHint.textContent = labels.match || 'Passwords match';
            } else {
                matchHint.classList.add('is-mismatch');
                matchHint.textContent = labels.mismatch || 'Passwords do not match';
            }
        }

        passInput.addEventListener('input', function () {
            evaluateStrength();
            evaluateMatch();
        });

        if (confInput) {
            confInput.addEventListener('input', evaluateMatch);
        }
    }

    function createResendTimer(cfg) {
        const btn = document.getElementById(cfg.btnId);
        const timerEl = document.getElementById(cfg.timerId);
        const duration = cfg.duration || 40;
        let intervalId = null;

        function reset() {
            clearInterval(intervalId);
            intervalId = null;
            if (btn) btn.disabled = false;
            if (timerEl) timerEl.textContent = '';
        }

        function start() {
            if (!btn || !timerEl) return;
            clearInterval(intervalId);
            let seconds = duration;
            btn.disabled = true;
            timerEl.textContent = '(' + seconds + 's)';

            intervalId = setInterval(function () {
                seconds--;
                if (seconds > 0) {
                    timerEl.textContent = '(' + seconds + 's)';
                } else {
                    reset();
                }
            }, 1000);
        }

        return { start: start, reset: reset };
    }

    function initOtpInput(inputId) {
        const input = document.getElementById(inputId);
        if (!input) return;

        input.addEventListener('input', function () {
            const cleaned = this.value.replace(/\D/g, '').slice(0, 6);
            if (this.value !== cleaned) {
                this.value = cleaned;
            }
        });
    }

    function extractAjaxError(err, fallbackMsg) {
        const json = err && err.responseJSON ? err.responseJSON : null;
        if (json && json.errors && typeof json.errors === 'object') {
            const firstKey = Object.keys(json.errors)[0];
            if (firstKey && Array.isArray(json.errors[firstKey]) && json.errors[firstKey][0]) {
                return json.errors[firstKey][0];
            }
        }
        if (json && json.message) {
            return json.message;
        }
        return fallbackMsg;
    }

    window.AuthUI = {
        COUNTRIES: COUNTRIES,
        toggleTheme: toggleTheme,
        initTabs: initTabs,
        initCountryPicker: initCountryPicker,
        initPasswordToggles: initPasswordToggles,
        initPasswordStrength: initPasswordStrength,
        createResendTimer: createResendTimer,
        initOtpInput: initOtpInput,
        extractAjaxError: extractAjaxError
    };
})(window, document);
