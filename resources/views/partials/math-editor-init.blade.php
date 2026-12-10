<script>
    (function () {
        // Initialize all math input wrappers
        function initMathInput(wrap) {
            if (!wrap || wrap.dataset.initialized === 'true') return;

            const textarea = wrap.querySelector('[data-math-textarea]');
            const toggleBtn = wrap.querySelector('[data-math-toggle]');
            const toolbar = wrap.querySelector('[data-math-toolbar]');
            const closeBtn = wrap.querySelector('[data-math-close]');
            const preview = wrap.querySelector('[data-math-preview]');

            if (!textarea || !toggleBtn || !toolbar) return;

            if (preview) {
                let previewTimer;
                const updatePreview = () => {
                    const value = textarea.value.trim();
                    const displayStart = value.indexOf('\\[');
                    const displayEnd = displayStart >= 0 ? value.indexOf('\\]', displayStart + 2) : -1;
                    const inlineStart = value.indexOf('\\(');
                    const inlineEnd = inlineStart >= 0 ? value.indexOf('\\)', inlineStart + 2) : -1;
                    let math = '';

                    if (displayStart >= 0 && displayEnd >= 0) {
                        math = value.slice(displayStart, displayEnd + 2);
                    } else if (inlineStart >= 0 && inlineEnd >= 0) {
                        math = value.slice(inlineStart, inlineEnd + 2);
                    } else if (/\\(?:frac|sqrt|sum|int|overline|overrightarrow)\b|[\^_]/.test(value)) {
                        math = '\\[' + value + '\\]';
                    }

                    if (!math) {
                        window.MathJax?.typesetClear?.([preview]);
                        preview.hidden = true;
                        preview.textContent = '';
                        return;
                    }

                    preview.textContent = math;
                    preview.hidden = false;
                    const typeset = (attemptsRemaining) => {
                        if (window.MathJax?.typesetPromise) {
                            window.MathJax.typesetClear?.([preview]);
                            window.MathJax.typesetPromise([preview]).catch(() => {});
                        } else if (attemptsRemaining > 0) {
                            window.setTimeout(() => typeset(attemptsRemaining - 1), 100);
                        }
                    };
                    typeset(80);
                };

                textarea.addEventListener('input', () => {
                    window.clearTimeout(previewTimer);
                    previewTimer = window.setTimeout(updatePreview, 180);
                });
                updatePreview();
            }

            // Toggle toolbar visibility
            toggleBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const isHidden = toolbar.hidden;
                // Close all other toolbars first
                document.querySelectorAll('[data-math-toolbar]').forEach((t) => {
                    if (t !== toolbar) t.hidden = true;
                });
                toolbar.hidden = !isHidden;
                if (!isHidden) textarea.focus();
            });

            // Close button
            closeBtn?.addEventListener('click', () => {
                toolbar.hidden = true;
                textarea.focus();
            });

            // Close when clicking outside
            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target)) {
                    toolbar.hidden = true;
                }
            });

            // Insert math symbol at cursor position
            toolbar.querySelectorAll('[data-math-insert]').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const latex = btn.dataset.mathInsert;
                    const start = textarea.selectionStart;
                    const end = textarea.selectionEnd;
                    const value = textarea.value;
                    textarea.value = value.slice(0, start) + latex + value.slice(end);
                    textarea.selectionStart = textarea.selectionEnd = start + latex.length;
                    textarea.focus();
                    textarea.dispatchEvent(new Event('input', { bubbles: true }));
                });
            });

            wrap.dataset.initialized = 'true';
        }

        // Initialize all existing math inputs
        function initAllMathInputs() {
            document.querySelectorAll('[data-math-input-wrap]').forEach(initMathInput);
        }

        // Watch for dynamically added math inputs (multi-question form)
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) {
                        node.querySelectorAll?.('[data-math-input-wrap]').forEach(initMathInput);
                        if (node.matches?.('[data-math-input-wrap]')) {
                            initMathInput(node);
                        }
                    }
                });
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });

        // Initialize on DOM ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAllMathInputs);
        } else {
            initAllMathInputs();
        }
    })();
</script>
