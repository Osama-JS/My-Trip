<script>
(function () {
    const DOMAIN_REGEX = /^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i;

    function normalizeDomain(raw) {
        return String(raw || '').trim().toLowerCase().replace(/^@+/, '');
    }

    function parseInitialDomains(raw) {
        if (!raw) return [];
        const trimmed = String(raw).trim();
        if (!trimmed) return [];
        if (trimmed.startsWith('[')) {
            try {
                const parsed = JSON.parse(trimmed);
                if (Array.isArray(parsed)) {
                    return parsed.map(normalizeDomain).filter(Boolean);
                }
            } catch (e) {}
        }
        return trimmed.split(/[\s,;]+/).map(normalizeDomain).filter(Boolean);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const hiddenInput = document.getElementById('email_whitelist_domains_input');
        const textInput = document.getElementById('email_whitelist_domain_entry');
        const addBtn = document.getElementById('btn_add_whitelist_domain');
        const chipsContainer = document.getElementById('email_whitelist_chips');
        const emptyHint = document.getElementById('email_whitelist_empty_hint');
        const errorBox = document.getElementById('email_whitelist_client_error');
        const form = document.getElementById('settings-form');

        if (!hiddenInput || !textInput || !addBtn || !chipsContainer) {
            return;
        }

        let domains = Array.from(new Set(parseInitialDomains(hiddenInput.value)));

        function showError(msg) {
            if (!errorBox) return;
            errorBox.textContent = msg;
            errorBox.style.display = msg ? 'block' : 'none';
        }

        function syncHidden() {
            hiddenInput.value = JSON.stringify(domains);
        }

        function renderChips() {
            chipsContainer.innerHTML = '';

            if (domains.length === 0) {
                if (emptyHint) emptyHint.style.display = 'inline-block';
            } else {
                if (emptyHint) emptyHint.style.display = 'none';
            }

            domains.forEach(function (domain) {
                const chip = document.createElement('span');
                chip.className = 'whitelist-domain-chip';
                chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:rgba(4,23,65,0.08);color:#041741;font-size:13px;font-weight:600;border:1px solid rgba(4,23,65,0.16);direction:ltr;';

                const label = document.createElement('span');
                label.textContent = '@' + domain;

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.setAttribute('aria-label', 'Remove ' + domain);
                removeBtn.innerHTML = '&times;';
                removeBtn.style.cssText = 'border:none;background:transparent;color:#dc2626;font-size:16px;line-height:1;cursor:pointer;padding:0 2px;font-weight:700;';
                removeBtn.addEventListener('click', function () {
                    domains = domains.filter(function (d) { return d !== domain; });
                    syncHidden();
                    renderChips();
                    showError('');
                });

                chip.appendChild(label);
                chip.appendChild(removeBtn);
                chipsContainer.appendChild(chip);
            });

            syncHidden();
        }

        function addDomainsFromInput(rawValue) {
            const parts = String(rawValue || '').split(/[\s,;]+/).map(normalizeDomain).filter(Boolean);
            if (parts.length === 0) {
                return false;
            }

            const invalid = [];
            parts.forEach(function (domain) {
                if (!DOMAIN_REGEX.test(domain)) {
                    invalid.push(domain);
                } else if (!domains.includes(domain)) {
                    domains.push(domain);
                }
            });

            renderChips();

            if (invalid.length > 0) {
                showError(@json(__('Invalid email domain format: :domains', ['domains' => '__DOMAINS__'])).replace('__DOMAINS__', invalid.join(', ')));
                return false;
            }

            showError('');
            textInput.value = '';
            return true;
        }

        addBtn.addEventListener('click', function () {
            addDomainsFromInput(textInput.value);
        });

        textInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                addDomainsFromInput(textInput.value);
            }
        });

        document.querySelectorAll('.js-whitelist-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const domain = normalizeDomain(btn.getAttribute('data-domain'));
                if (domain && DOMAIN_REGEX.test(domain) && !domains.includes(domain)) {
                    domains.push(domain);
                    renderChips();
                    showError('');
                }
            });
        });

        if (form) {
            form.addEventListener('submit', function () {
                if (textInput.value.trim() !== '') {
                    addDomainsFromInput(textInput.value);
                }
                syncHidden();
            }, true);
        }

        renderChips();
    });
})();
</script>
