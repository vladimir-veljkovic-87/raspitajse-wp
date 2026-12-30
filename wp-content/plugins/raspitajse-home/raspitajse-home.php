<?php
/**
 * Plugin Name: Raspitajse — Početna
 * Requires PHP: 8.1
 */
namespace Raspitajse\Home;

use Raspitajse\Search\Criteria;
use Raspitajse\Search\WordPressReader;

defined('ABSPATH') || exit;

function searchId(): int {
    if (!function_exists('Raspitajse\Search\localPage') || !class_exists(WordPressReader::class)) {
        return 0;
    }
    $id = \Raspitajse\Search\localPage();
    return $id && get_post_status($id) === 'publish' && !post_password_required($id) ? $id : 0;
}

function destinations(): array {
    $routes = is_user_logged_in() ? [
        'objavi'=>['Objavi oglas','submission'], 'prijave'=>['Prijave','job_applicants'],
        'poruke'=>['Poruke','user_dashboard'], 'user-dashboard'=>['Nalog','user_dashboard'],
        'odjava'=>['Odjava',''],
    ] : ['pristup'=>['Prijavite se','']];
    $links = [];
    foreach ($routes as $slug => [$label,$permission]) {
        if ($permission && (!class_exists('Raspitajse_Account_Access')
            || !\Raspitajse_Account_Access::allowed($permission))) {
            continue;
        }
        $post = get_page_by_path($slug);
        if ($post && $post->post_status === 'publish' && !$post->post_password) {
            $links[$label] = get_permalink($post);
        }
    }
    return $links;
}

function results(int $id, bool $front): array {
    global $wpdb;
    $reader = new WordPressReader($wpdb);
    $catalog = $reader->catalog();
    $input = $front ? [] : wp_unslash($_GET);
    $criteria = new Criteria($input['naslov'] ?? '', $input['grad'] ?? '',
        $input['strana'] ?? '1', array_map('strval',array_keys($catalog)));
    $page = $reader->find($criteria,current_datetime()->format('Y-m-d'));
    $items = $front ? array_slice($page->items,0,6) : $page->items;
    if ($items) {
        _prime_post_caches(array_column($items,'id'),false,true);
        foreach ($items as $key=>$item) {
            if (!\Raspitajse_Public_Jobs::active(get_post($item['id']))) {
                throw new \RuntimeException();
            }
            $items[$key]['url'] = add_query_arg(['post_type'=>'job_listing','p'=>$item['reference']],home_url('/'));
        }
    }
    return compact('catalog','criteria','page','items');
}

// Only these two verified views own their document. The original jobs renderer runs at 2.
add_action('template_redirect', static function () {
    if (is_feed() || is_preview() || is_embed()) {
        return;
    }
    $local = wp_get_environment_type() === 'local';
    if ($local) {
        $id = searchId();
    } else {
        if (!function_exists('Raspitajse\Search\previewPage') || !class_exists(WordPressReader::class)) {
            return;
        }
        $id = \Raspitajse\Search\previewPage();
        if (!$id) {
            return;
        }
    }
    $front = is_front_page() && is_page() && !post_password_required();
    if (!$front && (!$id || !is_page($id) || is_front_page())) {
        return;
    }
    $archive = home_url('/?post_type=job_listing');
    $jobs = $id ? get_permalink($id) : $archive;
    $links = $local ? destinations() : [];
    $status = 200;
    $data = null;
    if ($id) {
        try {
            $data = results($id,$front);
        } catch (\InvalidArgumentException $e) {
            $status = 400;
        } catch (\OutOfRangeException $e) {
            $status = 404;
        } catch (\Throwable $e) {
            $status = 503;
        }
    }
    status_header($status);
    nocache_headers();
    add_filter('pre_get_document_title',static fn()=>($front ? 'Sezonski poslovi i rad u inostranstvu' : 'Poslovi').' | Raspitajse');
    // Keep WP head/body/footer events and the toolbar. Do not load theme bundles on our views.
    $assets = static function () {
        foreach ([wp_styles(),wp_scripts()] as $registry) {
            foreach ($registry->queue as $handle) {
                if (!in_array($handle,['admin-bar','dashicons','rs-home'],true)) {
                    $registry->dequeue($handle);
                }
            }
        }
    };
    add_action('wp_enqueue_scripts',static function () use ($assets) {
        $assets();
        wp_enqueue_style('rs-home',plugins_url('home.css',__FILE__),[],'1.0');
    },PHP_INT_MAX);
    add_action('wp_print_footer_scripts',$assets,0);
    remove_action('wp_head','wp_resource_hints',2);
    remove_action('wp_head','print_emoji_detection_script',7);
    require __DIR__.'/screen.php';
    exit;
},1);
