<?php

// -------------------------
// ADMIN UI
// -------------------------

function tss_admin_page() {
    if (!current_user_can('manage_options')) return;

    // load saved options (keeps ephemeral choices out of DB; adjust if you want persistent settings)
    $saved_compression = get_option('tss_compression', 'deflate'); // 'deflate' or 'store'
    $saved_incremental  = get_option('tss_incremental', '1');

    $message = '';

    if (isset($_POST['tss_action'])) {
        // nonce check could be added in production
        $action = sanitize_text_field($_POST['tss_action']);
        $direction = sanitize_text_field($_POST['direction']); // 'pull' or 'push'
        $target_url = esc_url_raw($_POST['target_url']);
        $target_user = sanitize_text_field($_POST['target_username']);
        $target_pass = sanitize_text_field($_POST['target_password']);
        $compression = in_array($_POST['compression'] ?? '', ['store','deflate']) ? $_POST['compression'] : 'deflate';
        $incremental = !empty($_POST['incremental']) ? 1 : 0;
        update_option('tss_compression', $compression);
        update_option('tss_incremental', $incremental);

        // store for use
        $GLOBALS['tss_admin_target'] = [
            'url' => $target_url,
            'username' => $target_user,
            'password' => $target_pass,
            'compression' => $compression,
            'incremental' => $incremental,
        ];

        try {
            if ($direction === 'pull') {
                // live pulls from production (target_url is production)
                $message = tss_perform_pull($GLOBALS['tss_admin_target']);
            } else {
                // push: live (this site) pushes to target (target_url)
                $message = tss_perform_push($GLOBALS['tss_admin_target']);
            }
        } catch (Exception $e) {
            $message = "Exception: " . $e->getMessage();
        }
    }

    include __DIR__ . '/admin_page.php';
}