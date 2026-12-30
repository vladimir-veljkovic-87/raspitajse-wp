<?php
defined('ABSPATH') || exit;
$job = get_queried_object();
if (!is_singular('job_listing') || !Raspitajse_Public_Jobs::active($job)) {
    status_header(404);
    exit;
}
wp_enqueue_style('rs-detail',plugins_url('raspitajse-home/home.css'));
?>
<!doctype html><html lang="sr-Latn"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc_html($job->post_title) ?> · Demo</title><?php wp_head() ?></head>
<body <?php body_class('rs-home') ?>><?php wp_body_open() ?>
<header><nav class="wrap"><a href="<?= esc_url(home_url('/')) ?>">RASPITAJSE</a>
<a href="<?= esc_url(get_permalink(RS_PREVIEW_JOBS_ID)) ?>">Poslovi</a></nav></header>
<main class="wrap results"><h1><?= esc_html($job->post_title) ?></h1>
<?= wp_kses($job->post_content,['p'=>[],'strong'=>[]]) ?></main>
<?php wp_footer() ?></body></html>
