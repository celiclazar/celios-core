<script @nonce>
    (() => {
        if (window.__celiosValidationScrollBound) {
            return;
        }
        window.__celiosValidationScrollBound = true;

        window.addEventListener('form-validation-error', (event) => {
            const livewireId = event?.detail?.livewireId;
            const root = livewireId
                ? document.querySelector(`[wire\\:id="${CSS.escape(livewireId)}"]`)
                : document;

            if (!root) {
                return;
            }

            // Wait for Livewire DOM morph + any closing confirmation modal transition
            setTimeout(() => {
                const error = root.querySelector('[data-validation-error]');
                if (!error || !error.isConnected) {
                    return;
                }

                // Expand all concealing ancestors (collapsed Builder blocks, Repeaters, Sections, Tabs)
                let ancestor = error;
                while (ancestor && ancestor !== document) {
                    ancestor.dispatchEvent(new CustomEvent('expand'));
                    ancestor = ancestor.parentNode;
                }

                // Wait for Alpine expand / tab-switch transitions, then center-scroll & focus field
                setTimeout(() => {
                    if (!error.isConnected) {
                        return;
                    }

                    const wrapper = error.closest('[data-field-wrapper]') || error;
                    wrapper.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center',
                        inline: 'nearest',
                    });

                    const focusable = wrapper.querySelector(
                        'input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled]), [contenteditable="true"]'
                    );
                    if (focusable && typeof focusable.focus === 'function') {
                        try {
                            focusable.focus({ preventScroll: true });
                        } catch (_) {
                            focusable.focus();
                        }
                    }
                }, 260);
            }, 80);
        });
    })();
</script>
