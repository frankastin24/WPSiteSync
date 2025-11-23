<?php 

/**
 * Push: create export on current site and ask target to import using URLs we host.
 * $opts = [url, username, password, compression, incremental]
 */
function tss_perform_push() {
     $url = rtrim($_POST['site_url'], "/");
    $username = $_POST['site_username'];
    $password = $_POST['site_password'];
    $incremental = $_POST['incremental']  == 'true' ? true : false;

    $syncDB = $_POST['sync_db'] == 'true' ? true : false;
    $syncThemes = $_POST['sync_themes']  == 'true' ? true : false;
    $syncPlugins = $_POST['sync_plugins']  == 'true' ? true : false;
    $syncUploads = $_POST['sync_uploads']  == 'true' ? true : false;


    // 1) Create export package on THIS site
    $export = tss_create_export_package([
        'compression' => $compression,
        'incremental' => $incremental ? 1 : 0,
        
    ]);

    // export will return URLs accessible via content_url(...)
    if (empty($export) || empty($export['ok'])) {
     
     $message = [];
                    $message['type'] = 'error';
                    $message['text'] = 'Failed to create export on this site: ' . ($export['error'] ?? '');
                    echo json_encode($message);
                    exit;
    }
    // 2) Call target import endpoint with our URLs
    $resp = wp_remote_post($url . '/wp-json/tss/v1/import', [
        'timeout' => 300,
        'body' => [
            'secret' => TSS_SECRET,
            'username' => $username,
            'password' => $password,
            'db' => $export['db'] ?? '',
            'uploads' => $export['uploads'] ?? '',
            'plugins' => $export['plugins'] ?? '',
            'themes' => $export['themes'] ?? '',
            'manifest' => $export['manifest'] ?? '',
            'sync_db' => $syncDB,
            'sync_themes' => $syncThemes,
            'sync_plugins' => $syncPlugins,
            'sync_uploads' => $syncUploads,
            'sync_url' => home_url(  )
        ]
    ]);

   

    if (is_wp_error($resp)) {
        $message = [];
                    $message['type'] = 'error';
                    $message['text'] = 'Could not contact target import endpoint: ' . $resp->get_error_message();
                    echo json_encode($message);
                    exit;
    };

    $json = json_decode(wp_remote_retrieve_body($resp), true);
    if (!$json || empty($json['ok'])) {

         $message = [];
                    $message['type'] = 'error';
                    $message['text'] =  'Target import failed: ' . ($json['error'] ?? 'unknown');;
                    echo json_encode($message);
                    exit;

       

    }

   
     $message = [];
    $message['type'] = 'success';
    $message['text'] = 'Push export requested and processed by target successfully.';
    echo json_encode($message);
    exit;
}