<?php
/** Plugin Name: Raspitajse account access */
defined( 'ABSPATH' ) || exit;

final class Raspitajse_Account_Access {
    private const PAGES = [
        'user_dashboard_page_id' => 'user_dashboard',
        'user_dashboard_employer_page_id' => 'my_jobs',
        'edit_profile_page_id' => 'change_profile',
        'my_jobs_page_id' => 'my_jobs',
        'submit_job_form_page_id' => 'submission',
        'candidates_page_id' => 'candidates',
    ];

    public static function profile( $type ) {
        $id = get_current_user_id();
        if ( ! $id || ! current_user_can( 'read' ) || ! class_exists( 'WP_Job_Board_Pro_User' ) ) {
            return 0;
        }
        if ( 'approved' !== WP_Job_Board_Pro_User::get_user_status( $id ) ) {
            return 0;
        }
        if ( 'candidate' === $type ) {
            $post = WP_Job_Board_Pro_User::get_candidate_by_user_id( $id );
            $owner = $post && $id === (int) WP_Job_Board_Pro_User::get_user_by_candidate_id( $post );
        } elseif ( 'employer' === $type ) {
            $post = WP_Job_Board_Pro_User::get_employer_by_user_id( $id );
            $owner = $post && $id === (int) WP_Job_Board_Pro_User::get_user_by_employer_id( $post );
        } else {
            return 0;
        }
        return $owner && get_post_type( $post ) === $type && 'trash' !== get_post_status( $post ) ? (int) $post : 0;
    }

    public static function directory( $candidate = null ) {
        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }
        return self::profile( 'employer' )
            && is_callable( [ 'WP_Job_Board_Pro_Wc_Paid_Listings_Mixes', 'get_cv_packages_by_user' ] )
            && (bool) WP_Job_Board_Pro_Wc_Paid_Listings_Mixes::get_cv_packages_by_user( get_current_user_id(), true, $candidate );
    }

    public static function job( $allowed, $job ) {
        if ( ! $allowed || ! $job || 'job_listing' !== get_post_type( $job ) || 'trash' === get_post_status( $job ) ) {
            return false;
        }
        if ( current_user_can( 'manage_options' ) ) {
            return current_user_can( 'edit_post', $job );
        }
        if ( WP_Job_Board_Pro_User::is_employee() ) {
            return WP_Job_Board_Pro_User::is_employee_can_edit_job( $job, get_current_user_id() );
        }
        return self::profile( 'employer' ) && class_exists( 'Raspitajse_Free_Job_Access_Policy' )
            && Raspitajse_Free_Job_Access_Policy::employer_owns_job( get_current_user_id(), $job );
    }

    public static function guard_job( $job ) {
        $allowed = $job ? WP_Job_Board_Pro_User::is_employer_can_edit_job( $job )
            : WP_Job_Board_Pro_User::is_employer_can_add_submission() && ( self::profile( 'employer' ) || WP_Job_Board_Pro_User::is_employee() );
        if ( ! $allowed ) {
            self::deny();
        }
    }

    public static function guard_profile( $post, $prefix ) {
        $type = get_post_type( $post );
        $owner = self::profile( $type );
        if ( 'employer' === $type && WP_Job_Board_Pro_User::is_employee() && self::allowed( 'change_profile' ) ) {
            $owner = (int) WP_Job_Board_Pro_User::get_employer_by_user_id( WP_Job_Board_Pro_User::get_user_id() );
        }
        // WPJB has already checked the CMB nonce. Its object_id may be the form page.
        if ( ! $post || $owner !== (int) $post ||
            ( $_POST[ $prefix . 'post_type' ] ?? '' ) !== $type ) {
            self::deny();
        }
    }

    public static function deny() {
        wp_die( 'Pristup nije dozvoljen.', '', [ 'response' => 403 ] );
    }

    public static function allowed( $route ) {
        if ( class_exists( 'WP_Job_Board_Pro_User' ) && WP_Job_Board_Pro_User::is_employee() ) {
            $permissions = [
                'user_dashboard' => 'employee_view_dashboard',
                'job_applicants' => 'employee_view_applications',
                'my_jobs' => 'employee_view_my_jobs',
                'submission' => 'employee_submit_job',
                'change_profile' => 'employee_edit_employer_profile',
            ];
            if ( isset( $permissions[ $route ] ) ) {
                return 'on' === wp_job_board_pro_get_option( $permissions[ $route ] ) && WP_Job_Board_Pro_User::get_user_id() > 0;
            }
        }
        switch ( $route ) {
            case 'candidates':
                return self::directory();
            case 'user_dashboard':
                return current_user_can( 'manage_options' ) || self::profile( 'candidate' ) || self::profile( 'employer' );
            case 'change_profile':
                return self::profile( 'candidate' ) || self::profile( 'employer' );
            case 'my_applied':
            case 'change_resume':
                return (bool) self::profile( 'candidate' );
            case 'submission':
            case 'my_jobs':
            case 'job_applicants':
                return (bool) self::profile( 'employer' );
            default:
                return true;
        }
    }

    private static function route( $id ) {
        if ( ! $id ) {
            return '';
        }
        foreach ( self::PAGES as $option => $route ) {
            if ( function_exists( 'wp_job_board_pro_get_option' ) && (int) wp_job_board_pro_get_option( $option ) === $id ) {
                return $route;
            }
        }
        if ( 'user-dashboard' === get_post_field( 'post_name', $id ) ) {
            return 'user_dashboard';
        }
        $content = get_post_field( 'post_content', $id );
        foreach ( [ 'candidates', 'job_applicants', 'my_applied', 'my_jobs', 'submission', 'change_profile', 'change_resume', 'user_dashboard' ] as $route ) {
            if ( has_shortcode( $content, 'wp_job_board_pro_' . $route ) ) {
                return $route;
            }
        }
        return '';
    }

    public static function menu( $items ) {
        if ( ( is_admin() && ! wp_doing_ajax() ) || ! is_array( $items ) ) {
            return $items;
        }
        return array_values( array_filter( $items, static function ( $item ) {
            $route = 'page' === ( $item->object ?? '' ) ? self::route( (int) $item->object_id ) : '';
            if ( ! $route && 'custom' === ( $item->object ?? '' ) && ! empty( $item->url ) ) {
                $route = self::route( (int) url_to_postid( $item->url ) );
            }
            if ( ! $route && ( 2186 === (int) ( $item->ID ?? 0 ) || 'candidate' === ( $item->object ?? '' ) ) ) {
                $route = 'candidates';
            }
            return self::allowed( $route );
        } ) );
    }

    public static function redirect() {
        if ( is_singular( 'candidate' ) ) {
            $candidate = get_queried_object_id();
            if ( self::profile( 'candidate' ) === $candidate || self::directory( $candidate ) ) {
                return;
            }
            $route = 'candidates';
        } elseif ( is_post_type_archive( 'candidate' ) ) {
            $route = 'candidates';
        } elseif ( is_page() ) {
            $route = self::route( get_queried_object_id() );
        } else {
            return;
        }
        if ( ! is_singular( 'candidate' ) && self::allowed( $route ) ) {
            return;
        }
        if ( 'user_dashboard' !== $route && self::allowed( 'user_dashboard' ) && ! is_page( 'user-dashboard' ) ) {
            wp_safe_redirect( home_url( '/user-dashboard/' ) );
            exit;
        }
        self::deny();
    }
}

add_filter( 'wp-job-board-pro-is-employer-can-edit-job', [ Raspitajse_Account_Access::class, 'job' ], PHP_INT_MAX, 2 );
add_action( 'wp-job-board-pro-process-profile-before-change', [ Raspitajse_Account_Access::class, 'guard_profile' ], 0, 2 );
add_action( 'wp-job-board-pro-process-edit-job-before-save', [ Raspitajse_Account_Access::class, 'guard_job' ], 0 );
add_action( 'wp-job-board-pro-process-submission-before-save', [ Raspitajse_Account_Access::class, 'guard_job' ], 0 );
add_filter( 'wp-job-board-pro-check-view-candidate-listing-query-args', static function ( $args ) {
    if ( ! Raspitajse_Account_Access::directory() ) {
        $args['post__in'] = [ 0 ];
    }
    return $args;
}, PHP_INT_MAX );
add_filter( 'wp-job-board-pro-check-view-candidate-detail', static function ( $allowed, $post ) {
    return $allowed && $post instanceof WP_Post && ( Raspitajse_Account_Access::profile( 'candidate' ) === $post->ID
        || Raspitajse_Account_Access::directory( $post->ID ) );
}, PHP_INT_MAX, 2 );
add_filter( 'pre_do_shortcode_tag', static function ( $result, $tag ) {
    if ( str_starts_with( $tag, 'wp_job_board_pro_' ) && ! Raspitajse_Account_Access::allowed( substr( $tag, strlen( 'wp_job_board_pro_' ) ) ) ) {
        return '';
    }
    return $result;
}, PHP_INT_MAX, 2 );
add_filter( 'wp_get_nav_menu_items', [ Raspitajse_Account_Access::class, 'menu' ], 100 );
add_filter( 'wp_nav_menu_objects', [ Raspitajse_Account_Access::class, 'menu' ], 100 );
add_action( 'template_redirect', [ Raspitajse_Account_Access::class, 'redirect' ], 1 );
