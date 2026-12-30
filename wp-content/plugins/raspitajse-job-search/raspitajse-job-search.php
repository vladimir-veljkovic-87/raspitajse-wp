<?php
/**
 * Plugin Name: Raspitajse — Poslovi
 * Requires PHP: 8.1
 */
namespace Raspitajse\Search;

defined('ABSPATH') || exit;
require_once __DIR__.'/Search.php';
require_once __DIR__.'/WordPressReader.php';

require_once __DIR__.'/Preview.php';

function localPage(): int {
    return wp_get_environment_type() === 'local' ? (int)get_option('rs_jobs_local_page') : 0;
}

add_filter('the_content', static function ($content) {
    if (is_front_page() && is_main_query() && in_the_loop() && localPage()) {
        $url = get_post_status(localPage()) === 'publish' ? get_permalink(localPage()) : home_url('/?post_type=job_listing');
        return preg_replace_callback('~<nav>~', static fn() => '<nav><a href="'.esc_url($url).'">Poslovi</a> · ', $content, 1);
    }
    return $content;
}, 9);

add_action('template_redirect', static function () {
    global $wpdb;
    $id = localPage();
    if (!$id || !is_page($id)) {
        return;
    }
    $status = 200;
    $url = home_url('/');
    $catalog = [];
    $criteria = $page = null;
    try {
        $reader = new WordPressReader($wpdb);
        $catalog = $reader->catalog();
        $criteria = new Criteria(wp_unslash($_GET['naslov'] ?? ''), wp_unslash($_GET['grad'] ?? ''),
            wp_unslash($_GET['strana'] ?? '1'), array_keys($catalog));
        $page = $reader->find($criteria, current_datetime()->format('Y-m-d'));
        foreach ($page->items as $item) {
            if (!\Raspitajse_Public_Jobs::active(get_post($item['id'])) || !get_permalink($item['id'])) {
                throw new \RuntimeException();
            }
        }
    } catch (\InvalidArgumentException $e) {
        $status = 400;
    } catch (\OutOfRangeException $e) {
        $status = 404;
    } catch (\Throwable $e) {
        $status = 503;
    }
    status_header($status);
    nocache_headers();
    add_shortcode('rs_jobs', static function () use ($status, $url, $id, $catalog, $criteria, $page) {
        ob_start();
        require __DIR__.'/view.php';
        return ob_get_clean();
    });
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="sr-Latn"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Poslovi · Raspitajse</title><link rel="stylesheet" href="',
        esc_url(plugins_url('jobs.css', __FILE__)), '"></head><body>', do_shortcode('[rs_jobs]'), '</body></html>';
    exit;
}, 2);
