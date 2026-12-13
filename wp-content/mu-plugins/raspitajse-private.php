<?php
/** Plugin Name: Raspitajse private documents and conversations */
defined( 'ABSPATH' ) || exit;

use Raspitajse_Account_Access as Access;
use WP_Job_Board_Pro_Wc_Paid_Listings_Mixes as Packages;
use Raspitajse_Communications_Candidate_Application_Tracking as Applications;

final class Raspitajse_Private {
    public static function participant( $id, $root_only = false ) {
        $uid = get_current_user_id();
        $message = $id ? get_post( $id ) : null;
        if ( ! $uid || ! current_user_can( 'read' ) || ! $message || 'private_message' !== $message->post_type
            || 'publish' !== $message->post_status ) {
            return false;
        }
        if ( $message->post_parent ) {
            return ! $root_only && self::participant( $message->post_parent, true );
        }
        $sender = (int) get_post_meta( $id, '_sender', true );
        $recipient = (int) get_post_meta( $id, '_recipient', true );
        return $sender && $recipient && (int) $message->post_author === $sender
            && in_array( $uid, [ $sender, $recipient ], true );
    }

    public static function guard_message() {
        $action = substr( current_filter(), strlen( 'wp_ajax_wp_private_message_' ) );
        $field = [
            'choose_message' => 'message_id', 'delete_message' => 'message_id',
            'reply_message' => 'parent', 'replied_loadmore' => 'parent',
        ][ $action ] ?? null;
        $id = $field ? ( $_POST[ $field ] ?? '' ) : '';
        if ( ! current_user_can( 'read' ) || ( $field && ( ! is_scalar( $id )
            || (string) (int) $id !== (string) $id || ! self::participant( (int) $id, true ) ) ) ) {
            Access::deny();
        }
        nocache_headers();
    }

    public static function root() {
        $dir = defined( 'RASPITAJSE_PRIVATE_DIR' ) && RASPITAJSE_PRIVATE_DIR ? realpath( RASPITAJSE_PRIVATE_DIR ) : false;
        if ( ! $dir || ! is_dir( $dir ) || ! is_writable( $dir ) || empty( $_SERVER['DOCUMENT_ROOT'] ) ) {
            return false;
        }
        foreach ( [ ABSPATH, WP_CONTENT_DIR, $_SERVER['DOCUMENT_ROOT'] ] as $public ) {
            $path = realpath( $public );
            if ( ! $path || str_starts_with( trailingslashit( $dir ), trailingslashit( $path ) ) ) {
                return false;
            }
        }
        return $dir;
    }

    // Use a request-local binding. A URL or client-supplied attachment ID cannot create it.
    private static $pending = [];
    public static function message_filter( $id ) {
        return static function ( $file ) use ( $id ) {
            return empty( $file['error'] ) ? self::prepare( $file, 'message', $id ) : $file;
        };
    }
    public static function prepare( $file, $scope, $object ) {
        $dir = self::root();
        $type = wp_check_filetype( $file['name'] );
        if ( ! $dir || ! $object || ! $type['ext'] || ! $file['size'] || $file['size'] > wp_max_upload_size()
            || ! in_array( $type['ext'], [ 'pdf', 'doc', 'docx', 'rtf', 'txt', 'odt' ], true ) ) {
            $file['error'] = __( 'Privatno skladište nije dostupno ili dokument nije dozvoljen.', 'raspitajse' );
            return $file;
        }
        $token = bin2hex( random_bytes( 24 ) ) . '.' . $type['ext'];
        $file['name'] = $token;
        self::$pending[ $token ] = [ $scope, $object, get_current_user_id() ];
        $route = static function ( $paths ) use ( $dir ) {
            $paths['path'] = $dir;
            $paths['url'] = home_url( '/?rs_document=' );
            return $paths;
        };
        add_filter( 'upload_dir', $route, PHP_INT_MAX );
        add_filter( 'pre_move_uploaded_file', static function ( $move, $incoming, $target ) use ( $token, $dir ) {
            if ( $incoming['name'] === $token && ( $target !== $dir . '/' . $token || self::root() !== $dir ) ) {
                Access::deny();
            }
            return $move;
        }, PHP_INT_MAX, 3 );
        // A rejected upload can return before wp_handle_upload runs.
        $reset = null;
        $reset = static function ( $next ) use ( $route, &$reset ) {
            remove_filter( 'upload_dir', $route, PHP_INT_MAX );
            remove_filter( 'wp_handle_upload_prefilter', $reset, -100 );
            return $next;
        };
        add_filter( 'wp_handle_upload_prefilter', $reset, -100 );
        add_filter( 'wp_handle_upload', static function ( $result ) use ( $route, $token, $scope, $object ) {
            remove_filter( 'upload_dir', $route, PHP_INT_MAX );
            if ( basename( $result['file'] ) === $token ) {
                $result['url'] = home_url( '/?rs_document=/' . $token );
                // WPJB returns this value in its upload response. Do not expose the storage path.
                $result['file'] = 'rs-protected/' . $token;
                if ( 'cv' === $scope && doing_action( 'wjbp_ajax_wp_job_board_pro_ajax_upload_file' ) ) {
                    // CMB submits this URL in a later request. Bind it now, then resolve only owned IDs.
                    $id = wp_insert_attachment( [ 'post_mime_type' => $result['type'], 'post_title' => 'Document',
                        'post_status' => 'inherit', 'guid' => $result['url'] ], $result['file'], $object );
                    if ( ! $id || ! get_post_meta( $id, '_rs_document', true ) ) {
                        return [ 'error' => __( 'Dokument nije sačuvan.', 'raspitajse' ) ];
                    }
                }
            }
            return $result;
        }, PHP_INT_MAX );
        return $file;
    }

    public static function bind( $path, $id ) {
        $token = basename( $path );
        if ( isset( self::$pending[ $token ] ) && is_file( self::root() . '/' . $token ) ) {
            add_post_meta( $id, '_rs_document', [ $token, ...self::$pending[ $token ] ], true );
            unset( self::$pending[ $token ] );
            return 'rs-protected/' . $token;
        }
        return $path;
    }

    public static function package( $candidate ) {
        if ( ! Access::profile( 'employer' ) || ! Access::directory( $candidate )
            || 'candidate' !== get_post_type( $candidate ) || 'publish' !== get_post_status( $candidate )
            || ! in_array( get_post_meta( $candidate, '_candidate_show_profile', true ), [ '', 'show' ], true ) ) {
            return 0;
        }
        global $post;
        $old = $post;
        try {
            $post = get_post( $candidate );
            if ( ! WP_Job_Board_Pro_Candidate::check_view_candidate_detail()
                || ( 'on' === wp_job_board_pro_get_option( 'restrict_contact_candidate_download_cv', 'on' )
                && ! WP_Job_Board_Pro_Candidate::check_restrict_view_contact_info( $post ) ) ) {
                return 0;
            }
        } finally {
            $post = $old;
        }
        return Packages::get_cv_packages_by_user( get_current_user_id(), true, $candidate )[0]->ID ?? 0;
    }

    private static function application( $candidate, $id, $requested ) {
        $admin = $requested && is_admin() && current_user_can( 'manage_options' )
            && current_user_can( 'edit_post', $requested ) && doing_action( 'admin_post_rs_application_document' );
        if ( ( ! $admin && ! Access::profile( 'employer' ) ) || ! class_exists( Applications::class ) ) {
            return false;
        }
        if ( ! $requested && ! current_user_can( 'manage_options' ) ) {
            foreach ( get_post_meta( $id, '_rs_sent_application', false ) as $binding ) {
                if ( is_array( $binding ) && ( $binding[1] ?? 0 ) === get_current_user_id()
                    && Access::job( true, $binding[0] ) ) {
                    return true;
                }
            }
        }
        $args = [ 'post_type' => 'job_applicant', 'post_status' => 'publish', 'fields' => 'ids',
            'posts_per_page' => -1, 'meta_key' => '_applicant_candidate_id', 'meta_value' => $candidate ];
        if ( $requested ) {
            $args['p'] = $requested;
        }
        foreach ( get_posts( $args ) as $app ) {
            $files = (array) get_post_meta( $app, '_applicant_cv_file_id', true );
            if ( (int) get_post_meta( $app, '_applicant_candidate_id', true ) === $candidate
                && ( ! $requested || $app === $requested ) && in_array( $id, array_map( 'intval', $files ), true )
                && Applications::actor_can_manage( get_current_user_id(), $app ) ) {
                return true;
            }
        }
        return false;
    }

    public static function download( $id, $context = 0 ) {
        $dir = self::root();
        $meta = $id ? get_post_meta( $id, '_rs_document', true ) : null;
        if ( ! $dir || ! is_array( $meta ) || count( $meta ) !== 4 || ! current_user_can( 'read' )
            || 'attachment' !== get_post_type( $id ) || 'trash' === get_post_status( $id ) ) {
            Access::deny();
        }
        [ $token, $scope, $object, $author ] = $meta;
        $path = $dir . '/' . $token;
        if ( ! preg_match( '/^[a-f0-9]{48}\.[a-z0-9]+$/D', $token ) || realpath( $path ) !== $path
            || ! is_file( $path ) || ! is_readable( $path ) ) {
            Access::deny();
        }
        $package = 0;
        if ( 'message' === $scope ) {
            if ( (int) get_post_field( 'post_parent', $id ) !== $object || $context !== $object || ! self::participant( $object )
                || (int) get_post_field( 'post_author', $object ) !== $author ) {
                Access::deny();
            }
        } else {
            if ( ! in_array( $scope, [ 'cv', 'application' ], true ) || ! $object
                || (int) WP_Job_Board_Pro_User::get_user_by_candidate_id( $object ) !== $author
                || ( 'cv' === $scope && ! isset( ( (array) get_post_meta( $object, '_candidate_cv_attachment', true ) )[ $id ] ) ) ) {
                Access::deny();
            }
            if ( Access::profile( 'candidate' ) !== $object && ! self::application( $object, $id, $context )
                && ( $context || 'cv' !== $scope || ! ( $package = self::package( $object ) ) ) ) {
                Access::deny();
            }
        }
        $stream = @fopen( $path, 'rb' );
        if ( ! $stream ) {
            Access::deny();
        }
        if ( $package ) {
            Packages::increase_cv_package_viewed_count( $object, get_current_user_id(), $package );
        }
        nocache_headers();
        header( 'Cache-Control: private, no-store, max-age=0' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Content-Type: application/octet-stream' );
        header( 'Content-Disposition: attachment; filename="document.' . pathinfo( $token, PATHINFO_EXTENSION ) . '"' );
        fpassthru( $stream );
        fclose( $stream );
    }
}

use Raspitajse_Private as Privacy;

// Email applications have no job_applicant record. Bind only after a successful send.
add_action( 'wp-job-board-pro-after-apply-email-send', static function ( $args ) {
    $job = $args['job']->ID ?? 0;
    $candidate = Access::profile( 'candidate' );
    if ( ! $candidate || ! $job || 'job_listing' !== get_post_type( $job ) ) {
        return;
    }
    $owner = (int) WP_Job_Board_Pro_Job_Listing::get_author_id( $job );
    if ( ! $owner ) {
        return;
    }
    foreach ( explode( ', ', $args['cv_file_url'] ?? '' ) as $url ) {
        wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $params );
        $id = $params['file_id'] ?? '';
        if ( ! is_string( $id ) || ! ctype_digit( $id ) ) {
            continue;
        }
        $meta = get_post_meta( $id, '_rs_document', true );
        if ( $meta && $meta[2] === $candidate && $meta[3] === get_current_user_id()
            && in_array( $meta[1], [ 'cv', 'application' ], true ) ) {
            add_post_meta( $id, '_rs_sent_application', [ $job, $owner ] );
        }
    }
} );

add_filter( 'wp-private-message-get-current-user-id', 'get_current_user_id', PHP_INT_MAX, 0 );
foreach ( [ 'choose_message', 'reply_message', 'delete_message', 'search_message', 'message_loadmore', 'replied_loadmore' ] as $operation ) {
    add_action( 'wp_ajax_wp_private_message_' . $operation, [ Privacy::class, 'guard_message' ], -100 );
}
add_action( 'pre_get_posts', static function ( $query ) {
    if ( 'private_message' !== $query->get( 'post_type' ) ) {
        return;
    }
    $parent = (int) $query->get( 'post_parent' );
    if ( ! current_user_can( 'read' ) || ( $parent && ! Privacy::participant( $parent, true ) ) ) {
        $query->set( 'post__in', [ 0 ] );
    } elseif ( ! $parent ) {
        $query->set( 'post_parent', 0 );
        $query->set( 'meta_query', [
            (array) $query->get( 'meta_query' ),
            [ 'relation' => 'OR',
                [ 'key' => '_sender', 'value' => get_current_user_id() ],
                [ 'key' => '_recipient', 'value' => get_current_user_id() ],
            ],
        ] );
    }
} );
add_filter( 'register_post_type_args', static function ( $args, $type ) {
    if ( 'private_message' === $type ) {
        $args['exclude_from_search'] = true;
        $args['show_in_rest'] = $args['publicly_queryable'] = false;
    }
    return $args;
}, 10, 2 );

add_filter( 'wp_handle_upload_prefilter', static function ( $file ) {
    global $wp_job_board_pro_uploading_file;
    $key = $wp_job_board_pro_uploading_file;
    if ( ! empty( $file['tmp_name'] ) && ( $_FILES['_candidate_cv_attachment']['tmp_name'] ?? null ) === $file['tmp_name'] ) {
        $key = '_candidate_cv_attachment';
    }
    if ( ! empty( $file['error'] ) || ! in_array( $key,
        [ '_candidate_cv_attachment', 'apply_job_cv_attachment', '_candidate_attachment' ], true ) ) {
        return $file;
    }
    $apply = doing_action( 'wjbp_ajax_wp_job_board_pro_ajax_apply_internal' )
        || doing_action( 'wjbp_ajax_wp_job_board_pro_ajax_apply_email' );
    return Privacy::prepare( $file, $apply ? 'application' : 'cv', Access::profile( 'candidate' ) );
}, PHP_INT_MAX );
add_filter( 'update_attached_file', [ Privacy::class, 'bind' ], 10, 2 );
add_filter( 'get_attached_file', static function ( $path, $id ) {
    return get_post_meta( $id, '_rs_document', true ) ? false : $path;
}, 10, 2 );
add_filter( 'wp_get_attachment_url', static function ( $url, $id ) {
    $meta = get_post_meta( $id, '_rs_document', true );
    if ( ! $meta ) {
        return $url;
    }
    $link = home_url( '/?rs_document=/' . $meta[0] );
    return 'message' === $meta[1] ? add_query_arg( 'object', $meta[2], $link ) : $link;
}, 10, 2 );
add_action( 'template_redirect', static function () {
    if ( ! isset( $_GET['rs_document'] ) ) {
        return;
    }
    $key = $_GET['rs_document'];
    if ( ! is_string( $key ) || ! preg_match( '~^/[a-f0-9]{48}\.[a-z0-9]+$~D', $key ) ) {
        Access::deny();
    }
    $ids = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids',
        'meta_key' => '_wp_attached_file', 'meta_value' => 'rs-protected' . $key, 'posts_per_page' => 2 ] );
    if ( count( $ids ) !== 1 ) {
        Access::deny();
    }
    Privacy::download( $ids[0], absint( $_GET['object'] ?? 0 ) );
    exit;
}, -100 );
add_action( 'wjbp_ajax_wp_job_board_pro_ajax_download_cv', static function () {
    Privacy::download( absint( $_GET['file_id'] ?? 0 ), absint( $_GET['application_id'] ?? 0 ) );
    exit;
}, -100 );
add_action( 'wjbp_ajax_wp_job_board_pro_ajax_download_resume_cv', static function () {
    $id = absint( $_GET['post_id'] ?? 0 );
    $dir = Privacy::root();
    if ( ! $dir || ! $id || ( Access::profile( 'candidate' ) !== $id && ! ( $package = Privacy::package( $id ) ) ) ) {
        Access::deny();
    }
    nocache_headers();
    add_filter( 'upload_dir', static function ( $paths ) use ( $dir ) {
        $paths['basedir'] = $dir;
        return $paths;
    }, PHP_INT_MAX );
    if ( ! empty( $package ) ) {
        Packages::increase_cv_package_viewed_count( $id, get_current_user_id(), $package );
    }
}, -100 );
foreach ( [ 'email', 'internal' ] as $method ) {
    add_action( 'wjbp_ajax_wp_job_board_pro_ajax_apply_' . $method, static function () {
        if ( ! empty( $_FILES['cv_file']['name'] ) && ! Privacy::root() ) {
            wp_send_json( [ 'status' => false, 'msg' => __( 'Privatno skladište nije dostupno.', 'raspitajse' ) ] );
        }
        foreach ( (array) ( $_POST['apply_cv_id'] ?? [] ) as $id ) {
            $candidate = Access::profile( 'candidate' );
            $meta = is_numeric( $id ) ? get_post_meta( (int) $id, '_rs_document', true ) : null;
            if ( ! $candidate || ! $meta || $meta[2] !== $candidate || $meta[3] !== get_current_user_id()
                || 'cv' !== $meta[1]
                || ! isset( ( (array) get_post_meta( $candidate, '_candidate_cv_attachment', true ) )[ $id ] ) ) {
                Access::deny();
            }
        }
    }, -100 );
}

// A file can only be attached by the author to an existing message in their own thread.
add_action( 'admin_post_rs_message_document', static function () {
    $id = absint( $_POST['message_id'] ?? 0 );
    if ( ! Privacy::participant( $id ) || (int) get_post_field( 'post_author', $id ) !== get_current_user_id()
        || ! wp_verify_nonce( $_POST['nonce'] ?? '', 'rs_message_document_' . $id ) || empty( $_FILES['document']['tmp_name'] ) ) {
        Access::deny();
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    // Install the route inside the prefilter, after cleanup of previous failed uploads.
    add_filter( 'wp_handle_upload_prefilter', Privacy::message_filter( $id ), PHP_INT_MAX );
    $result = wp_handle_upload( $_FILES['document'], [ 'test_form' => false, 'mimes' => [
        'pdf' => 'application/pdf', 'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ] ] );
    if ( empty( $result['file'] ) ) {
        wp_send_json_error( __( 'Dokument nije sačuvan.', 'raspitajse' ), 400 );
    }
    $attachment = wp_insert_attachment( [ 'post_mime_type' => $result['type'], 'post_title' => 'Document',
        'post_status' => 'inherit' ], $result['file'], $id );
    if ( ! $attachment || ! get_post_meta( $attachment, '_rs_document', true ) ) {
        Access::deny();
    }
    wp_safe_redirect( wp_get_referer() ?: home_url( '/user-dashboard/' ), 303 );
    exit;
} );

add_action( 'admin_post_rs_application_document', static function () {
    $application = absint( $_GET['application_id'] ?? 0 );
    $file = absint( $_GET['file_id'] ?? 0 );
    check_admin_referer( 'rs_application_document_' . $application . '_' . $file );
    if ( ! $application || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $application ) ) {
        Access::deny();
    }
    Privacy::download( $file, $application );
    exit;
} );

foreach ( [ 'profile', 'resume' ] as $form ) {
    add_action( 'wp-job-board-pro-process-' . $form . '-before-change', static function ( $candidate ) {
        $key = 'current__candidate_cv_attachment';
        if ( empty( $_POST[ $key ] ) ) {
            return;
        }
        if ( ! $candidate || Access::profile( 'candidate' ) !== (int) $candidate ) {
            Access::deny();
        }
        $owned = [];
        foreach ( (array) $_POST[ $key ] as $value ) {
            if ( is_string( $value ) && preg_match( '~[?]rs_document=/([a-f0-9]{48}\.[a-z0-9]+)$~D', $value, $match ) ) {
                $ids = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids',
                    'meta_key' => '_wp_attached_file', 'meta_value' => 'rs-protected/' . $match[1], 'posts_per_page' => 2 ] );
                $value = count( $ids ) === 1 ? $ids[0] : 0;
            }
            $meta = is_numeric( $value ) ? get_post_meta( (int) $value, '_rs_document', true ) : null;
            if ( ! $meta || $meta[2] !== (int) $candidate || $meta[3] !== get_current_user_id()
                || ! in_array( $meta[1], [ 'cv', 'application' ], true ) ) {
                Access::deny();
            }
            $owned[] = (int) $value;
        }
        $_POST[ $key ] = $owned;
    }, 1 );
}

add_filter( 'wp-job-board-pro-get-display-candidate-cv_attachment', static function ( $files, $candidate ) {
    $candidate = (int) $candidate;
    if ( ! $candidate || ! is_array( $files ) || ( Access::profile( 'candidate' ) !== $candidate && ! Privacy::package( $candidate ) ) ) {
        return [];
    }
    $visible = [];
    foreach ( array_keys( $files ) as $id ) {
        $meta = get_post_meta( $id, '_rs_document', true );
        if ( $meta && 'cv' === $meta[1] && $candidate === $meta[2]
            && $meta[3] === (int) WP_Job_Board_Pro_User::get_user_by_candidate_id( $candidate ) ) {
            $visible[ $id ] = wp_get_attachment_url( $id );
        }
    }
    return $visible;
}, PHP_INT_MAX, 2 );
