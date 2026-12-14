<?php
/** Plugin Name: Raspitajse team membership */
defined('ABSPATH') || exit;

final class Raspitajse_Team {
    private static function eligible($owner, $company, $employee) {
        $target = get_userdata($employee);
        if (!$owner || !$company || !$target || $owner === $employee || !class_exists('WP_Job_Board_Pro_User')
            || !current_user_can('read') || !in_array('wp_job_board_pro_employer', wp_get_current_user()->roles, true)
            || WP_Job_Board_Pro_User::is_employee($owner)
            || Raspitajse_Account_Access::profile('employer') !== $company
            || !WP_Job_Board_Pro_User::is_employee($employee)
            || get_user_meta($employee,'employer_id',true) || is_super_admin($employee)
            || array_diff($target->roles,['wp_job_board_pro_employee','subscriber','wp_job_board_pro_candidate'])
            || array_diff(array_keys(array_filter($target->caps)),$target->roles)) {
            return false;
        }
        foreach (['manage_options','edit_users','promote_users','delete_users','manage_woocommerce','edit_others_posts','install_plugins'] as $cap) {
            if (user_can($target,$cap)) return false;
        }
        return true;
    }

    // WPJB resolves the company from postmeta, but other readers use the reverse usermeta.
    // Both row IDs identify this generation of the membership.
    private static function generation($owner,$company,$employee,$lock=false) {
        global $wpdb;
        $suffix = $lock ? ' FOR UPDATE' : '';
        $author = $wpdb->get_var($wpdb->prepare(
            "SELECT post_author FROM $wpdb->posts WHERE ID=%d AND post_type='employer' AND post_status='publish'".$suffix,$company));
        if ((int)$author !== $owner) return false;
        // A missing reverse owner link must not make another company's owner removable.
        $owned = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_employer_user_id' AND meta_value=%s LIMIT 1".$suffix,
            (string)$employee));
        if ($owned || $wpdb->last_error) return false;
        $checks = [
            [$wpdb->postmeta,'post_id','meta_id','_employer_user_id',$company,$owner],
            [$wpdb->usermeta,'user_id','umeta_id','employer_id',$owner,$company],
            [$wpdb->postmeta,'post_id','meta_id','_employer_employees',$company,$employee],
            [$wpdb->usermeta,'user_id','umeta_id','employee_employer_id',$employee,$company],
        ];
        $ids = [];
        foreach ($checks as $i=>[$table,$column,$pk,$key,$object,$value]) {
            // A company may have several employees. Each employee may resolve to only one company.
            $where = match ($i) {
                2 => 'meta_value=%s',
                3 => "$column=%d",
                default => "($column=%d OR meta_value=%s)",
            };
            $args = match ($i) { 2=>[$value], 3=>[$object], default=>[$object,$value] };
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT $pk AS row_id,$column AS object_id,meta_value FROM $table WHERE meta_key=%s AND $where LIMIT 2".$suffix,
                $key,...$args));
            if (!is_array($rows) || count($rows)!==1 || (int)$rows[0]->object_id !== $object || $rows[0]->meta_value !== (string)$value) return false;
            $ids[] = (int)$rows[0]->row_id;
        }
        return $ids;
    }

    public static function control($employee) {
        $owner = get_current_user_id();
        $company = Raspitajse_Account_Access::profile('employer');
        if (!self::eligible($owner,$company,$employee)) return;
        $ids = self::generation($owner,$company,$employee);
        if (!$ids) return;
        ?>
        <form method="post" class="rs-team-remove" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="rs_team_remove">
            <input type="hidden" name="company" value="<?php echo (int)$company; ?>">
            <input type="hidden" name="employee" value="<?php echo (int)$employee; ?>">
            <?php wp_nonce_field('rs_team_remove:'.implode(':',$ids)); ?>
            <label><input type="checkbox" name="confirm" value="yes" required>
                <?php esc_html_e('Ukidam pristup ovoj firmi. Nalog zaposlenog ostaje aktivan.', 'raspitajse'); ?>
            </label>
            <button type="submit" class="btn btn-danger"><?php esc_html_e('Ukloni iz firme','raspitajse'); ?></button>
        </form>
        <?php
    }

    public static function remove() {
        global $wpdb;
        nocache_headers();
        $owner = get_current_user_id();
        $company = filter_var($_POST['company'] ?? null,FILTER_VALIDATE_INT);
        $employee = filter_var($_POST['employee'] ?? null,FILTER_VALIDATE_INT);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$owner || $company < 1 || $employee < 1
            || (int)wp_validate_auth_cookie('', 'logged_in') !== $owner
            || ($_POST['confirm'] ?? '') !== 'yes' || !is_string($_POST['_wpnonce'] ?? null)
            || !self::eligible($owner,$company,$employee)) Raspitajse_Account_Access::deny();
        $ids = self::generation($owner,$company,$employee);
        if (!$ids || !wp_verify_nonce($_POST['_wpnonce'],'rs_team_remove:'.implode(':',$ids))) Raspitajse_Account_Access::deny();

        $tables = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND engine='InnoDB' AND table_name IN (%s,%s,%s)",
            $wpdb->posts,$wpdb->postmeta,$wpdb->usermeta));
        $ok = false;
        if ((int)$tables === 3 && false !== $wpdb->query('START TRANSACTION')) {
            try {
                if (self::generation($owner,$company,$employee,true) === $ids
                    && 1 === $wpdb->delete($wpdb->postmeta,['meta_id'=>$ids[2],'post_id'=>$company,'meta_key'=>'_employer_employees','meta_value'=>$employee])
                    && 1 === $wpdb->delete($wpdb->usermeta,['umeta_id'=>$ids[3],'user_id'=>$employee,'meta_key'=>'employee_employer_id','meta_value'=>$company])) {
                    $ok = false !== $wpdb->query('COMMIT');
                }
            } finally {
                if (!$ok) $wpdb->query('ROLLBACK');
            }
        }
        if (!$ok) wp_die(esc_html__('Uklanjanje nije potvrđeno. Osvežite spisak članova.', 'raspitajse'),'', ['response'=>409]);
        clean_post_cache($company);
        clean_user_cache($employee);
        wp_cache_set_posts_last_changed();
        wp_die(esc_html__('Pristup firmi je ukinut. Nalog zaposlenog ostaje aktivan.', 'raspitajse'),'', ['response'=>200,'back_link'=>true]);
    }
}

add_action('admin_post_rs_team_remove',[Raspitajse_Team::class,'remove']);
add_action('admin_post_nopriv_rs_team_remove',[Raspitajse_Account_Access::class,'deny']);
