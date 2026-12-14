<?php
defined('ABSPATH') || exit;
if (empty($userdata->ID)) return;
do_action('wp_job_board_pro_before_employee_content',$userdata);
?>
<article class="employee-team-wrapper">
    <div class="employee-team">
        <div class="employee-thumbnail"><?php echo get_avatar($userdata->ID,96); ?></div>
        <div class="employee-information flex-middle">
            <h2 class="entry-title employee-title"><?php echo esc_html($userdata->display_name); ?></h2>
            <div class="ali-right">
                <?php if (class_exists('Raspitajse_Team')) Raspitajse_Team::control((int)$userdata->ID); ?>
            </div>
        </div>
    </div>
</article>
<?php do_action('wp_job_board_pro_after_employee_content',$userdata); ?>
