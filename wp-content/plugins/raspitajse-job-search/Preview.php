<?php
namespace Raspitajse\Search;

defined('ABSPATH') || exit;

// Preview constants belong in trusted bootstrap configuration, never in request data.
// This selects a renderer. Authentication must already have happened before PHP.
function previewPage(): int {
    $origin = 'https://stage.raspitajse.com';
    if (wp_get_environment_type() !== 'staging'
        || !defined('RS_PRIVATE_PREVIEW') || RS_PRIVATE_PREVIEW !== true
        || !defined('RS_PREVIEW_HOME_ID') || !defined('RS_PREVIEW_JOBS_ID')
        || !is_int(RS_PREVIEW_HOME_ID) || !is_int(RS_PREVIEW_JOBS_ID)
        || RS_PREVIEW_HOME_ID < 1 || RS_PREVIEW_JOBS_ID < 1 || RS_PREVIEW_HOME_ID === RS_PREVIEW_JOBS_ID
        || !defined('WP_HOME') || WP_HOME !== $origin || !defined('WP_SITEURL') || WP_SITEURL !== $origin
        || get_option('home') !== $origin || get_option('siteurl') !== $origin
        || home_url() !== $origin || site_url() !== $origin || !is_ssl()
        || ($_SERVER['HTTP_HOST'] ?? '') !== 'stage.raspitajse.com'
        || get_option('show_on_front') !== 'page'
        || (int)get_option('page_on_front') !== RS_PREVIEW_HOME_ID) {
        return 0;
    }
    foreach ([RS_PREVIEW_HOME_ID=>'pocetna', RS_PREVIEW_JOBS_ID=>'poslovi'] as $id=>$slug) {
        $page = get_post($id);
        if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish'
            || $page->post_name !== $slug || $page->post_parent || $page->post_password !== ''
            || !str_starts_with((string)get_permalink($page), $origin.'/')) {
            return 0;
        }
    }
    return RS_PREVIEW_JOBS_ID;
}
