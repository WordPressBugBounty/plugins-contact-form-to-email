(function () {
    'use strict';

    function generateSessionId() {
        var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        var out = 'cs_';
        if (window.crypto && window.crypto.getRandomValues) {
            var arr = new Uint8Array(18);
            window.crypto.getRandomValues(arr);
            for (var i = 0; i < arr.length; i++) {
                out += chars.charAt(arr[i] % chars.length);
            }
            return out;
        }
        for (var j = 0; j < 18; j++) {
            out += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return out;
    }

    /**
     * Render plain AI response safely using DOM nodes (never raw innerHTML).
     * Supports line breaks, **bold** segments, and clickable same-origin https:// links.
     */
    function renderSafeMessage(container, text, allowedHost) {
        var normalized = String(text || '').replace(/\r\n/g, '\n');
        var lines = normalized.split('\n');

        for (var i = 0; i < lines.length; i++) {
            if (i > 0) {
                container.appendChild(document.createElement('br'));
            }
            appendFormattedLine(container, lines[i], allowedHost);
        }
    }

    function appendFormattedLine(parent, line, allowedHost) {
        var tokenRegex = /(\*\*[^*]+\*\*|https?:\/\/[^\s<>()]+[^\s<>().,!?;:])/g;
        var lastIndex = 0;
        var match;

        while ((match = tokenRegex.exec(line)) !== null) {
            if (match.index > lastIndex) {
                parent.appendChild(document.createTextNode(line.slice(lastIndex, match.index)));
            }

            var token = match[0];
            if (token.indexOf('**') === 0 && token.lastIndexOf('**') === token.length - 2 && token.length > 4) {
                var strong = document.createElement('strong');
                strong.textContent = token.slice(2, -2);
                parent.appendChild(strong);
            } else if (/^https?:\/\//i.test(token)) {
                var isSafeHost = false;
                try {
                    var parsed = new URL(token);
                    if (
                        (parsed.protocol === 'https:' || parsed.protocol === 'http:') &&
                        allowedHost &&
                        parsed.hostname.toLowerCase() === allowedHost.toLowerCase()
                    ) {
                        isSafeHost = true;
                    }
                } catch (e) {
                    isSafeHost = false;
                }

                if (isSafeHost) {
                    var link = document.createElement('a');
                    link.href = token;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = token;
                    parent.appendChild(link);
                } else {
                    parent.appendChild(document.createTextNode(token));
                }
            } else {
                parent.appendChild(document.createTextNode(token));
            }

            lastIndex = tokenRegex.lastIndex;
        }

        if (lastIndex < line.length) {
            parent.appendChild(document.createTextNode(line.slice(lastIndex)));
        }
    }

    function initWidget(root) {
        if (!root || root.getAttribute('data-cfte-ai-init') === '1') {
            return;
        }

        var rawConfig = root.getAttribute('data-cfte-ai-config');
        if (!rawConfig) {
            return;
        }

        var cfg;
        try {
            cfg = JSON.parse(rawConfig);
        } catch (e) {
            return;
        }

        root.setAttribute('data-cfte-ai-init', '1');

        var panel         = root.querySelector('.cfte-ai-chat-panel');
        var launcher      = root.querySelector('.cfte-ai-chat-launcher');
        var closeBtn      = root.querySelector('.cfte-ai-chat-close');
        var chatView      = root.querySelector('.cfte-ai-chat-view');
        var handoffView   = root.querySelector('.cfte-ai-chat-handoff-view');
        var backBtn       = root.querySelector('.cfte-ai-chat-back-btn');
        var messagesEl    = root.querySelector('.cfte-ai-chat-messages');
        var inputEl       = root.querySelector('.cfte-ai-chat-input');
        var sendBtn       = root.querySelector('.cfte-ai-chat-send');
        var handoffBtn    = root.querySelector('.cfte-ai-chat-handoff-btn');
        var consentCb     = root.querySelector('.cfte-ai-chat-consent-cb');
        var errorEl       = root.querySelector('.cfte-ai-chat-error');
        var hpInput       = root.querySelector('.cfte-ai-chat-hp');

        var hNameEl       = root.querySelector('.cfte-ai-handoff-name');
        var hEmailEl      = root.querySelector('.cfte-ai-handoff-email');
        var hSubjectEl    = root.querySelector('.cfte-ai-handoff-subject');
        var hMessageEl    = root.querySelector('.cfte-ai-handoff-message');
        var hAcceptEl     = root.querySelector('.cfte-ai-handoff-acceptance');
        var hHpEl         = root.querySelector('.cfte-ai-chat-handoff-hp');
        var hErrorEl      = root.querySelector('.cfte-ai-chat-handoff-error');
        var hSuccessEl    = root.querySelector('.cfte-ai-chat-handoff-success');
        var hSubmitBtn    = root.querySelector('.cfte-ai-handoff-submit');

        var state = {
            sessionId: generateSessionId(),
            nonce: cfg.nonce || '',
            busy: false,
            useAjax: !cfg.restUrl,
            history: [],
            lastDraftQuestion: ''
        };

        function showError(msg) {
            if (!errorEl) return;
            errorEl.textContent = msg;
            errorEl.style.display = 'block';
        }

        function clearError() {
            if (!errorEl) return;
            errorEl.textContent = '';
            errorEl.style.display = 'none';
        }

        function scrollMessagesBottom() {
            if (messagesEl) {
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }
        }

        function appendMessage(role, text, options) {
            options = options || {};
            var row = document.createElement('div');
            row.className = 'cfte-ai-chat-msg cfte-ai-chat-msg--' + (role === 'user' ? 'user' : 'assistant');

            var bubble = document.createElement('div');
            bubble.className = 'cfte-ai-chat-bubble';
            if (options.isTyping) {
                bubble.className += ' is-typing';
                bubble.textContent = text;
            } else if (role === 'user') {
                bubble.textContent = text;
            } else {
                renderSafeMessage(bubble, text, cfg.siteHost || window.location.hostname);
            }
            row.appendChild(bubble);

            if (options.suggestHandoff) {
                var ctaWrap = document.createElement('div');
                ctaWrap.className = 'cfte-ai-chat-inline-handoff';

                var ctaBtn = document.createElement('button');
                ctaBtn.type = 'button';
                ctaBtn.className = 'cfte-ai-chat-inline-handoff-btn';
                ctaBtn.textContent = (cfg.handoffLabel || 'Send message to a human') + ' →';
                ctaBtn.addEventListener('click', function () {
                    performHandoff();
                });

                ctaWrap.appendChild(ctaBtn);
                row.appendChild(ctaWrap);
            }

            messagesEl.appendChild(row);
            scrollMessagesBottom();
            return row;
        }

        function setBusy(isBusy) {
            state.busy = isBusy;
            if (sendBtn) sendBtn.disabled = isBusy;
            if (inputEl) inputEl.disabled = isBusy;
        }

        function openFloatingPanel() {
            if (!panel) return;
            panel.classList.remove('is-collapsed');
            if (launcher) launcher.setAttribute('aria-expanded', 'true');
            if (inputEl) {
                setTimeout(function () { inputEl.focus(); }, 60);
            }
        }

        function closeFloatingPanel() {
            if (!panel) return;
            panel.classList.add('is-collapsed');
            if (launcher) launcher.setAttribute('aria-expanded', 'false');
        }

        if (launcher) {
            launcher.addEventListener('click', function () {
                if (panel && panel.classList.contains('is-collapsed')) {
                    openFloatingPanel();
                } else {
                    closeFloatingPanel();
                }
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                closeFloatingPanel();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && cfg.displayMode === 'floating' && panel && !panel.classList.contains('is-collapsed')) {
                closeFloatingPanel();
            }
        });

        function refreshNonceAndRetry(question, typingRow) {
            if (!cfg.ajaxUrl) {
                return Promise.reject(new Error('No AJAX endpoint'));
            }
            var body = new URLSearchParams();
            body.append('action', 'cfte_get_nonce');
            body.append('form_id', String(cfg.formId || 0));

            return fetch(cfg.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            })
                .then(function (r) { return r.json(); })
                .then(function (resp) {
                    if (resp && resp.success && resp.data && resp.data.chat_nonce) {
                        state.nonce = resp.data.chat_nonce;
                        return sendChatRequest(question, true, typingRow, false);
                    }
                    throw new Error('Could not refresh chat token');
                });
        }

        function postViaTransport(payload, forceAjax) {
            if ((state.useAjax || forceAjax) && cfg.ajaxUrl) {
                var ajaxBody = new URLSearchParams();
                ajaxBody.append('action', 'cfte_ai_chat');
                ajaxBody.append('payload', JSON.stringify(payload));

                return fetch(cfg.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: ajaxBody.toString()
                }).then(function (res) {
                    return res.json().catch(function () {
                        return { success: false, message: cfg.strings.networkError };
                    }).then(function (data) {
                        return { status: res.status, data: data };
                    });
                });
            }

            return fetch(cfg.restUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (res) {
                return res.json().catch(function () {
                    return { success: false, message: cfg.strings.networkError };
                }).then(function (data) {
                    return { status: res.status, data: data };
                });
            });
        }

        function sendChatRequest(question, hasRetried, typingRow, ajaxFallbackTried) {
            var payload = {
                form_id: cfg.formId,
                message: question,
                session_id: state.sessionId,
                nonce: state.nonce,
                consent: consentCb ? !!consentCb.checked : true,
                hp_check: hpInput ? hpInput.value : '',
                history: state.history.slice(-6)
            };

            return postViaTransport(payload, !!ajaxFallbackTried)
                .then(function (result) {
                    var data = result.data || {};

                    // If REST route is unavailable/redirected (404 rest_no_route), automatically fall back to admin-ajax.php
                    if (
                        !state.useAjax &&
                        !ajaxFallbackTried &&
                        cfg.ajaxUrl &&
                        (result.status === 404 || data.code === 'rest_no_route' || data.code === 'rest_disabled')
                    ) {
                        state.useAjax = true;
                        return sendChatRequest(question, hasRetried, typingRow, true);
                    }

                    if (data.code === 'cfte_nonce_expired' && !hasRetried) {
                        return refreshNonceAndRetry(question, typingRow);
                    }

                    if (typingRow && typingRow.parentNode) {
                        typingRow.parentNode.removeChild(typingRow);
                    }

                    if (data && data.success) {
                        var replyText = data.reply || '';
                        state.history.push({ role: 'user', text: question });
                        state.history.push({ role: 'assistant', text: replyText });

                        appendMessage('assistant', replyText, {
                            suggestHandoff: !!data.suggest_handoff
                        });

                        if (data.fallback_to_form) {
                            performHandoff(question);
                        }
                    } else {
                        showError(data.message || cfg.strings.networkError);
                    }
                });
        }

        function handleSend() {
            if (state.busy || !inputEl) return;
            clearError();

            if (cfg.requireConsent && consentCb && !consentCb.checked) {
                showError(cfg.strings.consentError);
                consentCb.focus();
                return;
            }

            var question = (inputEl.value || '').trim();
            if (!question) {
                inputEl.focus();
                return;
            }
            if (cfg.maxChars && question.length > cfg.maxChars) {
                question = question.slice(0, cfg.maxChars);
            }

            state.lastDraftQuestion = question;
            inputEl.value = '';
            appendMessage('user', question);

            var typingRow = appendMessage('assistant', cfg.strings.sending || 'Thinking...', { isTyping: true });
            setBusy(true);

            sendChatRequest(question, false, typingRow, false)
                .catch(function () {
                    if (typingRow && typingRow.parentNode) {
                        typingRow.parentNode.removeChild(typingRow);
                    }
                    showError(cfg.strings.networkError);
                })
                .finally(function () {
                    setBusy(false);
                    if (inputEl && !inputEl.disabled) {
                        inputEl.focus();
                    }
                });
        }

        if (sendBtn) {
            sendBtn.addEventListener('click', handleSend);
        }

        if (inputEl) {
            inputEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    handleSend();
                }
            });
        }

        function buildHandoffContent(extraQuestion) {
            var userMessages = [];
            for (var i = 0; i < state.history.length; i++) {
                if (state.history[i].role === 'user') {
                    userMessages.push(state.history[i].text);
                }
            }
            if (extraQuestion && (!userMessages.length || userMessages[userMessages.length - 1] !== extraQuestion)) {
                userMessages.push(extraQuestion);
            }
            var draftVal = inputEl ? (inputEl.value || '').trim() : '';
            if (draftVal && (!userMessages.length || userMessages[userMessages.length - 1] !== draftVal)) {
                userMessages.push(draftVal);
            }

            var subjectSummary = '';
            if (userMessages.length > 0) {
                subjectSummary = userMessages[0].replace(/\s+/g, ' ').trim();
                if (subjectSummary.length > 90) {
                    subjectSummary = subjectSummary.slice(0, 87) + '...';
                }
            }

            var messageParts = [];
            if (userMessages.length > 0) {
                messageParts.push(userMessages[userMessages.length - 1]);
            }

            if (cfg.attachTranscript && state.history.length > 0) {
                var lines = [cfg.strings.transcriptTitle || '--- AI Assistant Chat Summary ---'];
                var startIdx = Math.max(0, state.history.length - 8);
                for (var j = startIdx; j < state.history.length; j++) {
                    var turn = state.history[j];
                    var who = (turn.role === 'assistant')
                        ? (cfg.strings.assistantLabel || 'Assistant')
                        : (cfg.strings.visitorLabel || 'Visitor');
                    lines.push(who + ': ' + turn.text);
                }
                messageParts.push(lines.join('\n'));
            }

            return {
                subject: subjectSummary,
                message: messageParts.join('\n\n')
            };
        }

        function setFieldValue(el, value) {
            if (!el || !value) return;
            el.value = value;
            try {
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            } catch (e) {
                // IE/legacy fallback no-op
            }
        }

        function findFormInput(formEl, fieldName, fallbackType) {
            if (!formEl) return null;
            var seq = cfg.sequence || '';

            if (fieldName) {
                var exact = formEl.querySelector('[name="' + fieldName + seq + '"], [name="' + fieldName + '"]');
                if (exact) return exact;
            }

            if (fallbackType === 'textarea') {
                return formEl.querySelector('textarea:not([name="cftecontrolmessage"])');
            }

            if (fallbackType === 'subject') {
                var textInputs = formEl.querySelectorAll('input[type="text"]');
                for (var i = 0; i < textInputs.length; i++) {
                    var n = (textInputs[i].name || '').toLowerCase();
                    if (n !== 'cftecontrolmessage' && n.indexOf('hdcaptcha_') === -1 && (n.indexOf('subject') !== -1 || n.indexOf('topic') !== -1 || n.indexOf('asunto') !== -1)) {
                        return textInputs[i];
                    }
                }
            }
            return null;
        }

        function showHandoffError(msg) {
            if (!hErrorEl) return;
            hErrorEl.textContent = msg;
            hErrorEl.style.display = 'block';
        }

        function clearHandoffMessages() {
            if (hErrorEl) {
                hErrorEl.textContent = '';
                hErrorEl.style.display = 'none';
            }
            if (hSuccessEl) {
                hSuccessEl.textContent = '';
                hSuccessEl.style.display = 'none';
            }
        }

        function showChatView() {
            if (handoffView) handoffView.style.display = 'none';
            if (chatView) chatView.style.display = '';
        }

        function openDrawerHandoff(content) {
            if (!handoffView) return;
            clearHandoffMessages();
            if (chatView) chatView.style.display = 'none';
            handoffView.style.display = '';
            if (hSubmitBtn) {
                hSubmitBtn.disabled = false;
                hSubmitBtn.style.display = '';
                hSubmitBtn.textContent = (cfg.strings && cfg.strings.sendMessageBtn) ? cfg.strings.sendMessageBtn : 'Send Message';
            }
            if (hSubjectEl && content.subject && !hSubjectEl.value.trim()) {
                hSubjectEl.value = content.subject;
            }
            if (hMessageEl && content.message) {
                hMessageEl.value = content.message;
            }
            if (cfg.displayMode === 'floating' && panel && panel.classList.contains('is-collapsed')) {
                openFloatingPanel();
            }
            setTimeout(function () {
                if (hNameEl && !hNameEl.value.trim()) {
                    hNameEl.focus();
                } else if (hEmailEl && !hEmailEl.value.trim()) {
                    hEmailEl.focus();
                } else if (hMessageEl) {
                    hMessageEl.focus();
                }
            }, 80);
        }

        function postHandoffViaTransport(payload, forceAjax) {
            if ((state.useAjax || forceAjax || !cfg.handoffRestUrl) && cfg.ajaxUrl) {
                var ajaxBody = new URLSearchParams();
                ajaxBody.append('action', 'cfte_ai_handoff');
                ajaxBody.append('payload', JSON.stringify(payload));

                return fetch(cfg.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: ajaxBody.toString()
                }).then(function (res) {
                    return res.json().catch(function () {
                        return { success: false, message: cfg.strings.networkError };
                    }).then(function (data) {
                        return { status: res.status, data: data };
                    });
                });
            }

            return fetch(cfg.handoffRestUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (res) {
                return res.json().catch(function () {
                    return { success: false, message: cfg.strings.networkError };
                }).then(function (data) {
                    return { status: res.status, data: data };
                });
            });
        }

        function submitDrawerHandoff(hasRetried, ajaxFallbackTried) {
            if (!hSubmitBtn) return;
            clearHandoffMessages();

            var nameVal    = hNameEl ? (hNameEl.value || '').trim() : '';
            var emailVal   = hEmailEl ? (hEmailEl.value || '').trim() : '';
            var subjectVal = hSubjectEl ? (hSubjectEl.value || '').trim() : '';
            var messageVal = hMessageEl ? (hMessageEl.value || '').trim() : '';

            if (!nameVal) {
                showHandoffError(cfg.strings.missingName || 'Please enter your name.');
                if (hNameEl) hNameEl.focus();
                return;
            }
            if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                showHandoffError(cfg.strings.invalidEmail || 'Please enter a valid email address.');
                if (hEmailEl) hEmailEl.focus();
                return;
            }
            if (!messageVal) {
                showHandoffError(cfg.strings.missingMessage || 'Please enter your message.');
                if (hMessageEl) hMessageEl.focus();
                return;
            }
            if (cfg.requireAcceptance && hAcceptEl && !hAcceptEl.checked) {
                showHandoffError(cfg.strings.missingAcceptance || 'Please accept the required checkbox.');
                hAcceptEl.focus();
                return;
            }

            hSubmitBtn.disabled = true;
            hSubmitBtn.textContent = cfg.strings.sendingMessage || 'Sending...';

            var payload = {
                form_id: cfg.formId,
                nonce: state.nonce,
                hp_check: hHpEl ? hHpEl.value : '',
                name: nameVal,
                email: emailVal,
                subject: subjectVal,
                message: messageVal,
                acceptance: hAcceptEl ? !!hAcceptEl.checked : false,
                referrer: window.location.href
            };

            postHandoffViaTransport(payload, !!ajaxFallbackTried)
                .then(function (result) {
                    var data = result.data || {};
                    if (
                        !state.useAjax &&
                        !ajaxFallbackTried &&
                        cfg.ajaxUrl &&
                        (result.status === 404 || data.code === 'rest_no_route' || data.code === 'rest_disabled')
                    ) {
                        state.useAjax = true;
                        return submitDrawerHandoff(hasRetried, true);
                    }

                    if (data.code === 'cfte_nonce_expired' && !hasRetried && cfg.ajaxUrl) {
                        var body = new URLSearchParams();
                        body.append('action', 'cfte_get_nonce');
                        body.append('form_id', String(cfg.formId || 0));
                        return fetch(cfg.ajaxUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                            body: body.toString()
                        })
                            .then(function (r) { return r.json(); })
                            .then(function (resp) {
                                if (resp && resp.success && resp.data && resp.data.chat_nonce) {
                                    state.nonce = resp.data.chat_nonce;
                                    return submitDrawerHandoff(true, !!ajaxFallbackTried);
                                }
                                showHandoffError(data.message || cfg.strings.networkError);
                                hSubmitBtn.disabled = false;
                                hSubmitBtn.textContent = cfg.strings.sendMessageBtn || 'Send Message';
                            });
                    }

                    if (data && data.success) {
                        if (hSuccessEl) {
                            hSuccessEl.textContent = data.message || 'Your message has been sent. Thank you!';
                            hSuccessEl.style.display = 'block';
                        }
                        if (hMessageEl) hMessageEl.value = '';
                        if (hSubjectEl) hSubjectEl.value = '';
                        hSubmitBtn.style.display = 'none';
                    } else {
                        showHandoffError(data.message || cfg.strings.networkError);
                        hSubmitBtn.disabled = false;
                        hSubmitBtn.textContent = cfg.strings.sendMessageBtn || 'Send Message';
                    }
                })
                .catch(function () {
                    showHandoffError(cfg.strings.networkError);
                    hSubmitBtn.disabled = false;
                    hSubmitBtn.textContent = cfg.strings.sendMessageBtn || 'Send Message';
                });
        }

        if (backBtn) {
            backBtn.addEventListener('click', function () {
                showChatView();
            });
        }

        if (hSubmitBtn) {
            hSubmitBtn.addEventListener('click', function () {
                submitDrawerHandoff(false, false);
            });
        }

        function fillAndFocusPageForm(formEl, content, subjectField, messageField, sequence, bannerText) {
            var subjInput = findFormInput(formEl, subjectField, 'subject');
            var msgInput  = findFormInput(formEl, messageField, 'textarea');

            if (subjInput && content.subject && !subjInput.value.trim()) {
                setFieldValue(subjInput, content.subject);
            }
            if (msgInput && content.message) {
                setFieldValue(msgInput, content.message);
            }

            var metaInput = formEl.querySelector('input[name="cfte_ai_handoff_meta"]');
            if (metaInput) {
                metaInput.value = '1';
            }

            var banner = formEl.querySelector('.cfte-ai-handoff-banner');
            if (!banner) {
                banner = document.createElement('div');
                banner.className = 'cfte-ai-handoff-banner';
                banner.setAttribute('role', 'status');
                formEl.insertBefore(banner, formEl.firstChild);
            }
            banner.textContent = bannerText;

            if (cfg.displayMode === 'floating') {
                closeFloatingPanel();
            }

            try {
                formEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (e) {
                formEl.scrollIntoView();
            }

            setTimeout(function () {
                var candidates = formEl.querySelectorAll('input[type="text"], input[type="email"], textarea');
                for (var i = 0; i < candidates.length; i++) {
                    var el = candidates[i];
                    if (
                        el.offsetParent !== null &&
                        !el.disabled &&
                        el.name !== 'cftecontrolmessage' &&
                        el.name.indexOf('hdcaptcha_') === -1 &&
                        !(el.value || '').trim()
                    ) {
                        el.focus();
                        break;
                    }
                }
            }, 250);
        }

        function performHandoff(extraQuestion) {
            var content = buildHandoffContent(extraQuestion || '');
            var formEl  = cfg.formDomId ? document.getElementById(cfg.formDomId) : null;

            // 1. If the linked contact form exists on this page, pre-fill & scroll to it directly
            if (formEl) {
                fillAndFocusPageForm(formEl, content, cfg.subjectField, cfg.messageField, cfg.sequence, cfg.strings.handoffBanner);
                return;
            }

            // 2. If configured for Contact Page Redirect (with valid URL), persist in sessionStorage (zero cookies) & navigate
            if (cfg.handoffMode === 'redirect' && cfg.contactPageUrl) {
                try {
                    window.sessionStorage.setItem('cfte_ai_pending_handoff', JSON.stringify({
                        formId: cfg.formId,
                        subject: content.subject,
                        message: content.message,
                        subjectField: cfg.subjectField || '',
                        messageField: cfg.messageField || '',
                        bannerText: cfg.strings.handoffBanner || '',
                        ts: Date.now()
                    }));
                } catch (e) {
                    // Ignore storage quota / private-mode restrictions
                }
                window.location.href = cfg.contactPageUrl;
                return;
            }

            // 3. Default on pages without the contact form: open the built-in In-Drawer Handoff Form
            openDrawerHandoff(content);
        }

        if (handoffBtn) {
            handoffBtn.addEventListener('click', function () {
                performHandoff();
            });
        }
    }

    /**
     * When a visitor arrives on a Contact page after clicking "Send message to a human"
     * from another page in Redirect mode, auto-fill the form once fbuilder renders its inputs.
     */
    function applyPendingRedirectHandoff() {
        var raw = '';
        try {
            raw = window.sessionStorage.getItem('cfte_ai_pending_handoff') || '';
        } catch (e) {
            return;
        }
        if (!raw) return;

        var pending;
        try {
            pending = JSON.parse(raw);
        } catch (e) {
            try { window.sessionStorage.removeItem('cfte_ai_pending_handoff'); } catch (ex) {}
            return;
        }

        // Expire after 15 minutes
        if (!pending || !pending.ts || (Date.now() - pending.ts) > 900000) {
            try { window.sessionStorage.removeItem('cfte_ai_pending_handoff'); } catch (ex) {}
            return;
        }

        var forms = document.querySelectorAll('form.cpp_form');
        if (!forms.length) {
            return;
        }

        var targetForm = forms[0];
        if (pending.formId) {
            for (var i = 0; i < forms.length; i++) {
                var idInput = forms[i].querySelector('input[name="cp_contactformtoemail_id"]');
                if (idInput && parseInt(idInput.value, 10) === parseInt(pending.formId, 10)) {
                    targetForm = forms[i];
                    break;
                }
            }
        }

        var seqInput = targetForm.querySelector('input[name="cp_pform_psequence"]');
        var seq = seqInput ? seqInput.value : '';
        var attempts = 0;

        function tryFill() {
            attempts++;
            var msgEl = null;
            if (pending.messageField) {
                msgEl = targetForm.querySelector('[name="' + pending.messageField + seq + '"], [name="' + pending.messageField + '"]');
            }
            if (!msgEl) {
                msgEl = targetForm.querySelector('textarea:not([name="cftecontrolmessage"])');
            }

            if (!msgEl && attempts < 25) {
                setTimeout(tryFill, 150);
                return;
            }

            try { window.sessionStorage.removeItem('cfte_ai_pending_handoff'); } catch (ex) {}

            var subjEl = null;
            if (pending.subjectField) {
                subjEl = targetForm.querySelector('[name="' + pending.subjectField + seq + '"], [name="' + pending.subjectField + '"]');
            }
            if (!subjEl) {
                var texts = targetForm.querySelectorAll('input[type="text"]');
                for (var j = 0; j < texts.length; j++) {
                    var nm = (texts[j].name || '').toLowerCase();
                    if (nm !== 'cftecontrolmessage' && nm.indexOf('hdcaptcha_') === -1 && (nm.indexOf('subject') !== -1 || nm.indexOf('topic') !== -1 || nm.indexOf('asunto') !== -1)) {
                        subjEl = texts[j];
                        break;
                    }
                }
            }

            if (subjEl && pending.subject && !subjEl.value.trim()) {
                subjEl.value = pending.subject;
                try { subjEl.dispatchEvent(new Event('input', { bubbles: true })); } catch (e) {}
            }
            if (msgEl && pending.message) {
                msgEl.value = pending.message;
                try { msgEl.dispatchEvent(new Event('input', { bubbles: true })); } catch (e) {}
            }

            var metaInput = targetForm.querySelector('input[name="cfte_ai_handoff_meta"]');
            if (metaInput) metaInput.value = '1';

            var banner = targetForm.querySelector('.cfte-ai-handoff-banner');
            if (!banner) {
                banner = document.createElement('div');
                banner.className = 'cfte-ai-handoff-banner';
                banner.setAttribute('role', 'status');
                targetForm.insertBefore(banner, targetForm.firstChild);
            }
            banner.textContent = pending.bannerText || 'Your chat summary has been filled into the form below. Add your contact details and submit to reach our team.';

            try {
                targetForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (e) {
                targetForm.scrollIntoView();
            }
        }

        tryFill();
    }

    function bootAll() {
        var widgets = document.querySelectorAll('.cfte-ai-chat[data-cfte-ai-config]');
        for (var i = 0; i < widgets.length; i++) {
            initWidget(widgets[i]);
        }
        applyPendingRedirectHandoff();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
})();
