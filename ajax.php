<?php

function encode_password($password, $hash) {
    // Derive a strong key from the provided hash
    $key = hash('sha256', $hash, true); // 32 bytes for AES-256
    $ivLen = openssl_cipher_iv_length('AES-256-CBC');
    $iv = openssl_random_pseudo_bytes($ivLen);

    $encrypted = openssl_encrypt($password, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    $encoded = base64_encode($iv . $encrypted); // Store IV with ciphertext

    return $encoded;
}

function decode_password($encoded, $hash) {
    $key = hash('sha256', $hash, true);
    $data = base64_decode($encoded);

    $ivLen = openssl_cipher_iv_length('AES-256-CBC');
    $iv = substr($data, 0, $ivLen);
    $encrypted = substr($data, $ivLen);

    $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

    return $decrypted;
}

add_action('wp_ajax_wpss_get_sites', 'wpss_get_sites');
function wpss_get_sites() {

    $wpss_hash = 'cbfdac6008f9cab4083784cbd1874f76618d2a97';
    $sites = json_decode(get_option('wpss_stored_sites','[]'));
    foreach($sites as &$site) {
       $site->site_password = decode_password($site->site_password,$wpss_hash);
    }
    echo json_encode($sites);
    exit;
}

add_action('wp_ajax_wpss_delete_site', 'wpss_delete_site');

function wpss_delete_site() {
    $sites = json_decode(get_option('wpss_stored_sites','[]'));
    array_splice($sites,intval($_GET['index']),1);
    update_option('wpss_stored_sites',json_encode($sites));
}


add_action('wp_ajax_wpss_store_new_site', 'wpss_store_new_site');

function wpss_store_new_site() {

    $wpss_hash = 'cbfdac6008f9cab4083784cbd1874f76618d2a97';

    $sites = get_option( 'wpss_stored_sites', false );

    if(!$sites) {
       $sites = '[]';
    }

    $sites = json_decode($sites);

    $new_site = [];
    $new_site['site_title'] = $_POST['site_title'];
    $new_site['site_url'] = $_POST['site_url'];
    $new_site['site_username'] = $_POST['site_username'];
    $new_site['site_store_password'] = $_POST['site_store_password'];
    if(!empty($_POST['site_password'])) {
        $password = encode_password($_POST['site_password'], $wpss_hash);
    } else {
        $password = '';
    }

    $new_site['site_password'] = $password;

    array_push($sites,$new_site);

    update_option('wpss_stored_sites',json_encode($sites));


}
add_action('wp_ajax_wpss_update_site', 'wpss_update_site');

function wpss_update_site() {

    $wpss_hash = 'cbfdac6008f9cab4083784cbd1874f76618d2a97';

    $sites = get_option( 'wpss_stored_sites', '[]' );

    $sites = json_decode($sites);
    $index = intval($_POST['index']);

    $sites[$index]->site_title = $_POST['site_title'];
    $sites[$index]->site_url = $_POST['site_url'];
    $sites[$index]->site_username = $_POST['site_username'];
    $sites[$index]->site_store_password = $_POST['site_store_password'];

    if(!empty($_POST['site_password'])) {
        $password = encode_password($_POST['site_password'], $wpss_hash);
    } else {
        $password = '';
    }

    $sites[$index]->site_password = $password;

    update_option('wpss_stored_sites',json_encode($sites));


}

add_action('wp_ajax_wpss_get_backups', 'wpss_get_backups');

function wpss_get_backups() {
    $files = scandir(TSS_BACKUP_DIR);
    array_splice($files,0,2);
    $length = count($files) - 1;
    array_splice($files,$length,1);
    foreach($files as &$file) {
        $split = explode('_',$file);
        $time = $split[1];
        $datetime = date('D M j G:i',intval($time));
        $array = array();
        $array['dateTime'] = $datetime;
        $array['file'] = $file;
        $file = $array;

    }

    echo json_encode($files);
    exit;
}

add_action('wp_ajax_wpss_push', 'wpss_push');

function wpss_pull() {
    tss_perform_pull();
}

function wpss_push() {
    tss_perform_push();
}