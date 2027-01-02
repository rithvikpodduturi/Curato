<?php
/**
 * Claim Listing Modal (Domain Email, HTML Meta Tag, DNS TXT)
 *
 * Params:
 * - $post_id (int)
 */
$post_id = (int) ($post_id ?? get_the_ID());
if (!Curato\Extensions\Claims::is_claimable($post_id)) {
    return;
}

$domain      = Curato\Extensions\Claims::get_domain($post_id);
$is_logged   = is_user_logged_in();
$user_id     = get_current_user_id();
$token       = $is_logged ? Curato\Extensions\Claims::get_verification_token($post_id, $user_id) : '';
$nonce       = wp_create_nonce('curato_claim_listing');
$login_url   = add_query_arg('redirect_to', rawurlencode(get_permalink($post_id)), wp_login_url());
$current_user = $is_logged ? wp_get_current_user() : null;
$prefill_email = ($current_user && !empty($current_user->user_email) && stripos($current_user->user_email, '@' . $domain) !== false)
    ? $current_user->user_email
    : '';
?>

<div class="c-claim-modal" id="curato-claim-modal" hidden role="dialog" aria-modal="true" aria-labelledby="curato-claim-title" data-claim-modal data-post-id="<?php echo (int) $post_id; ?>" data-nonce="<?php echo esc_attr($nonce); ?>">
    <div class="c-claim-modal__backdrop" data-claim-close></div>
    <div class="c-claim-modal__dialog">
        <button type="button" class="c-claim-modal__close" data-claim-close aria-label="<?php esc_attr_e('Close', 'curato'); ?>">&times;</button>

        <h3 class="c-claim-modal__title" id="curato-claim-title">
            <?php printf(esc_html__('Claim %s', 'curato'), esc_html(get_the_title($post_id))); ?>
        </h3>
        <p class="c-claim-modal__subtitle">
            <?php printf(esc_html__('Verify you own %s to unlock the verified Maker badge and edit this listing.', 'curato'), '<strong>' . esc_html($domain) . '</strong>'); ?>
        </p>

        <?php if (!$is_logged) : ?>
            <div class="c-claim-modal__auth">
                <p><?php esc_html_e('Please sign in or create an account first so we can link this listing to your Maker profile.', 'curato'); ?></p>
                <a href="<?php echo esc_url($login_url); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                    <?php esc_html_e('Sign in to Claim →', 'curato'); ?>
                </a>
            </div>
        <?php else : ?>
            <div class="c-claim-modal__tabs" role="tablist">
                <button type="button" class="c-claim-modal__tab is-active" data-claim-tab="email"><?php esc_html_e('Domain Email', 'curato'); ?></button>
                <button type="button" class="c-claim-modal__tab" data-claim-tab="meta"><?php esc_html_e('HTML Meta Tag', 'curato'); ?></button>
                <button type="button" class="c-claim-modal__tab" data-claim-tab="dns"><?php esc_html_e('DNS TXT', 'curato'); ?></button>
            </div>

            <div class="c-claim-modal__status" data-claim-status hidden></div>

            <!-- Method 1: Domain Email -->
            <div class="c-claim-modal__panel is-active" data-claim-panel="email">
                <p class="c-claim-modal__hint">
                    <?php printf(esc_html__('Enter an email address at %s to receive a 6-digit verification code.', 'curato'), '<code>@' . esc_html($domain) . '</code>'); ?>
                </p>
                <div class="c-claim-modal__row">
                    <input type="email" class="c-submit-form__input" placeholder="<?php echo esc_attr('founder@' . $domain); ?>" value="<?php echo esc_attr($prefill_email); ?>" data-claim-email>
                    <button type="button" class="c-ds-btn c-ds-btn--outline c-ds-btn--always" data-claim-send-code><?php esc_html_e('Send Code', 'curato'); ?></button>
                </div>
                <div class="c-claim-modal__row" style="margin-top:10px;">
                    <input type="text" inputmode="numeric" maxlength="6" class="c-submit-form__input" placeholder="<?php esc_attr_e('6-digit code', 'curato'); ?>" data-claim-code>
                    <button type="button" class="c-ds-btn c-ds-btn--primary c-ds-btn--always" data-claim-verify="email"><?php esc_html_e('Verify & Claim', 'curato'); ?></button>
                </div>
            </div>

            <!-- Method 2: HTML Meta Tag -->
            <div class="c-claim-modal__panel" data-claim-panel="meta" hidden>
                <p class="c-claim-modal__hint">
                    <?php printf(esc_html__('Add this meta tag inside the %1$s of %2$s:', 'curato'), '<code>&lt;head&gt;</code>', '<strong>' . esc_html($domain) . '</strong>'); ?>
                </p>
                <pre class="c-claim-modal__code"><code>&lt;meta name="curato-verify" content="<?php echo esc_html($token); ?>" /&gt;</code></pre>
                <button type="button" class="c-ds-btn c-ds-btn--primary c-ds-btn--always" data-claim-verify="meta"><?php esc_html_e('Verify Meta Tag', 'curato'); ?></button>
            </div>

            <!-- Method 3: DNS TXT -->
            <div class="c-claim-modal__panel" data-claim-panel="dns" hidden>
                <p class="c-claim-modal__hint">
                    <?php printf(esc_html__('Add this TXT record to the DNS settings for %s:', 'curato'), '<strong>' . esc_html($domain) . '</strong>'); ?>
                </p>
                <pre class="c-claim-modal__code"><code>curato-verify=<?php echo esc_html($token); ?></code></pre>
                <button type="button" class="c-ds-btn c-ds-btn--primary c-ds-btn--always" data-claim-verify="dns"><?php esc_html_e('Verify DNS TXT', 'curato'); ?></button>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('curato-claim-modal');
    if (!modal) return;

    const ajaxUrl = document.body.dataset.ajaxSource || '<?php echo esc_js(admin_url('admin-ajax.php')); ?>';
    const postId = modal.dataset.postId;
    const nonce = modal.dataset.nonce;
    const statusEl = modal.querySelector('[data-claim-status]');

    const setStatus = (msg, ok) => {
        if (!statusEl) return;
        statusEl.textContent = msg;
        statusEl.dataset.state = ok ? 'success' : 'error';
        statusEl.hidden = false;
    };

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-claim-open]')) {
            modal.hidden = false;
        }
        if (e.target.closest('[data-claim-close]')) {
            modal.hidden = true;
        }
    });

    modal.querySelectorAll('[data-claim-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.claimTab;
            modal.querySelectorAll('[data-claim-tab]').forEach((t) => t.classList.toggle('is-active', t === tab));
            modal.querySelectorAll('[data-claim-panel]').forEach((p) => {
                const active = p.dataset.claimPanel === target;
                p.classList.toggle('is-active', active);
                p.hidden = !active;
            });
            if (statusEl) statusEl.hidden = true;
        });
    });

    const sendBtn = modal.querySelector('[data-claim-send-code]');
    if (sendBtn) {
        sendBtn.addEventListener('click', async () => {
            const emailInput = modal.querySelector('[data-claim-email]');
            const email = emailInput ? emailInput.value.trim() : '';
            const orig = sendBtn.textContent;
            sendBtn.disabled = true;
            sendBtn.textContent = 'Sending...';

            try {
                const body = new URLSearchParams({ action: 'curato_claim_send_code', post_id: postId, email, nonce });
                const res = await fetch(ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString(),
                    credentials: 'same-origin'
                });
                const json = await res.json();
                setStatus((json && json.data && json.data.message) ? json.data.message : (typeof json.data === 'string' ? json.data : 'Done.'), Boolean(json && json.success));
            } catch (_err) {
                setStatus('Could not send code right now. Please try again.', false);
            } finally {
                sendBtn.disabled = false;
                sendBtn.textContent = orig;
            }
        });
    }

    modal.querySelectorAll('[data-claim-verify]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const method = btn.dataset.claimVerify;
            const codeInput = modal.querySelector('[data-claim-code]');
            const code = codeInput ? codeInput.value.trim() : '';
            const orig = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Verifying...';

            try {
                const body = new URLSearchParams({ action: 'curato_claim_verify', post_id: postId, method, code, nonce });
                const res = await fetch(ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString(),
                    credentials: 'same-origin'
                });
                const json = await res.json();
                const ok = Boolean(json && json.success);
                const msg = (json && json.data && json.data.message) ? json.data.message : (typeof json.data === 'string' ? json.data : 'Verification failed.');
                setStatus(msg, ok);
                if (ok) {
                    setTimeout(() => window.location.reload(), 1200);
                }
            } catch (_err) {
                setStatus('Verification failed. Please try again.', false);
            } finally {
                btn.disabled = false;
                btn.textContent = orig;
            }
        });
    });
})();
</script>
