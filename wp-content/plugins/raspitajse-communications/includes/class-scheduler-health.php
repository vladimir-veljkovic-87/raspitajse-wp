<?php
defined( 'ABSPATH' ) || exit;

/** Read-only Tools screen. Only evaluator observations write diagnostics. */
final class Raspitajse_Scheduler_Health {
    private const ALERT = Raspitajse_Communications_Candidate_Job_Alert_Evaluator::HOOK;
    private const MORE = Raspitajse_Communications_Candidate_Job_Alert_Evaluator::CONTINUATION_HOOK;
    private const NOTICE = Raspitajse_Communications_Employer_Job_Expiry_Notification::HOOK;
    private const EXPIRY = Raspitajse_Communications_Job_Listing_Expiry::HOOK;
    private const JOBS = array(
        self::ALERT  => 'Job Alerts',
        self::MORE   => 'Job Alerts — nastavak',
        self::NOTICE => 'Podsetnici poslodavcima',
        self::EXPIRY => 'Istek oglasa',
    );
    private const COUNTS = array(
        'processed' => 'Obrađeno', 'selected' => 'Izabrano', 'delivered' => 'Prihvaćeno',
        'expired' => 'Isteklo', 'skipped' => 'Preskočeno', 'locked' => 'Zaključano',
        'errors' => 'Greške', 'failed' => 'Greške', 'invalid_recipient' => 'Nevažeći primalac',
        'retryable_failed' => 'Za ponavljanje', 'terminal' => 'Konačni neuspeh',
    );
    private const STATES = array(
        'ok' => 'Uspešno', 'empty' => 'Uspešno bez dospelih stavki',
        'locked' => 'Preskok zbog zaključavanja', 'error' => 'Greška pri obradi',
        'pending' => 'Preostale stavke bez zakazanog nastavka',
    );

    public static function boot() {
        add_action( 'admin_menu', array( self::class, 'menu' ) );
        foreach ( array( self::ALERT, self::NOTICE, self::EXPIRY ) as $hook ) {
            add_action( $hook . '_observation', static function ( $data = null ) use ( $hook ) {
                try {
                    if ( is_array( $data ) ) {
                        $job = self::ALERT === $hook && doing_action( self::MORE ) ? self::MORE : $hook;
                        self::observe( $job, $data );
                    }
                } catch ( Throwable $ignored ) {
                    // Diagnostics must not affect delivery or expiry.
                }
            }, 5 );
        }
    }

    private static function observe( $job, $data ) {
        $alert = self::ALERT === $job || self::MORE === $job;
        $keys = $alert ? array( 'processed', 'errors' ) : array( 'selected', 'failed', 'skipped' );
        if ( self::NOTICE === $job ) {
            $keys = array_merge( $keys, array( 'delivered', 'locked', 'invalid_recipient', 'retryable_failed', 'terminal' ) );
        } elseif ( self::EXPIRY === $job ) {
            $keys[] = 'expired';
        }
        $counts = array();
        foreach ( $keys as $key ) {
            $n = $data[ $key ] ?? null;
            if ( ! is_int( $n ) || $n < 0 || $n > ( $alert ? 20 : 50 ) ) {
                return;
            }
            $counts[ $key ] = $n;
        }
        $locked = $counts['locked'] ?? 0;
        $bad = ( $counts['failed'] ?? 0 ) + ( $counts['invalid_recipient'] ?? 0 )
            + ( $counts['retryable_failed'] ?? 0 ) + ( $counts['terminal'] ?? 0 );
        if ( $alert ) {
            if ( ! is_array( $data['outcomes'] ?? null ) || count( $data['outcomes'] ) !== $counts['processed'] ) {
                return;
            }
            $counts['delivered'] = 0;
            foreach ( $data['outcomes'] as $row ) {
                $code = $row['outcome'] ?? '';
                if ( 'delivered' === $code ) {
                    $counts['delivered']++;
                } elseif ( 'raspitajse_cja_already_claimed' === $code ) {
                    $locked++;
                } elseif ( ! in_array( $code, array( 'empty', 'not_due', 'already_completed', 'retry_not_due' ), true ) ) {
                    $bad++;
                }
            }
            $counts['locked'] = $locked;
            $counts['errors'] = max( $bad, $counts['errors'] - $locked );
            $bad = $counts['errors'];
        } elseif ( self::EXPIRY === $job ) {
            if ( 'active_claim' === ( $data['reason'] ?? '' ) ) {
                $locked = $counts['locked'] = 1;
            } elseif ( true !== ( $data['claim_released'] ?? false ) || 'claim_lost' === ( $data['reason'] ?? '' ) ) {
                $bad++;
            }
        }
        $state = $counts[ $keys[0] ] ? 'ok' : 'empty';
        if ( $alert && ! empty( $data['has_more'] ) && empty( $data['continued'] ) ) {
            $state = 'pending';
        }
        if ( $locked ) {
            $state = 'locked';
        }
        self::save( $job, $bad ? 'error' : $state, $counts );
    }

    private static function load( $job ) {
        global $wpdb;
        return $wpdb->get_var( $wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
            'rs_health_' . $job
        ) );
    }

    // Compare-and-swap on the exact previous snapshot, including last success.
    private static function save( $job, $state, $counts ) {
        global $wpdb;
        $now = (int) ( microtime( true ) * 1000000 );
        $key = 'rs_health_' . $job;
        $ok = in_array( $state, array( 'ok', 'empty' ), true );
        for ( $attempt = 0; $attempt < 4; $attempt++ ) {
            $raw = self::load( $job );
            $old = json_decode( (string) $raw, true );
            $success = is_int( $old['success'] ?? null ) ? $old['success'] : 0;
            $now_at = $now;
            $save_state = $state;
            $save_counts = $counts;
            if ( ( $old['at'] ?? 0 ) > $now ) {
                if ( ! $ok || $success >= $now ) {
                    return;
                }
                $now_at = $old['at'];
                $save_state = $old['state'];
                $save_counts = $old['counts'];
                if ( ! is_int( $now_at ) || ! isset( self::STATES[ $save_state ] ) || ! is_array( $save_counts ) ) {
                    return;
                }
                foreach ( $save_counts as $key_name => $value ) {
                    if ( ! isset( self::COUNTS[ $key_name ] ) || ! is_int( $value ) || $value < 0 || $value > 50 ) {
                        return;
                    }
                }
            }
            $json = wp_json_encode( array(
                'at' => $now_at, 'success' => $ok ? max( $success, $now ) : $success,
                'state' => $save_state, 'counts' => $save_counts,
            ) );
            $sql = null === $raw
                ? $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')", $key, $json )
                : $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s, autoload='no' WHERE option_name=%s AND BINARY option_value=%s", $json, $key, $raw );
            if ( 0 !== $wpdb->query( $sql ) ) {
                return;
            }
        }
    }

    public static function menu() {
        if ( current_user_can( 'manage_options' ) ) {
            add_management_page( 'Zakazani poslovi', 'Zakazani poslovi', 'manage_options', 'rs-scheduler-health', array( self::class, 'render' ) );
        }
    }

    private static function date_label( $time ) {
        return $time ? wp_date( 'd.m.Y. H:i:s', $time ) : '—';
    }

    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Pristup nije dozvoljen.', '', array( 'response' => 403 ) );
            return;
        }
        $cron = _get_cron_array();
        echo '<div class="wrap"><h1>Zakazani poslovi</h1><p>Zona sajta: ' . esc_html( wp_timezone_string() ) . '</p>';
        echo '<table class="widefat striped"><thead><tr><th>Posao</th><th>Sledeći termin</th><th>Poslednji prolaz</th><th>Poslednji uspeh</th><th>Stanje</th><th>Rezultat</th></tr></thead><tbody>';
        foreach ( self::JOBS as $job => $label ) {
            $next = 0;
            foreach ( $cron as $time => $hooks ) {
                foreach ( $hooks[ $job ] ?? array() as $event ) {
                    if ( ( self::MORE === $job ? false : 'hourly' ) === $event['schedule'] ) {
                        $next = (int) $time;
                        break 2;
                    }
                }
            }
            $row = json_decode( (string) self::load( $job ), true );
            $last = (int) ( ( $row['at'] ?? 0 ) / 1000000 );
            $success = (int) ( ( $row['success'] ?? 0 ) / 1000000 );
            $messages = array();
            if ( ! $next && self::MORE !== $job ) {
                $messages[] = 'Nedostaje satni raspored';
            } elseif ( $next && $next < time() - 900 ) {
                $messages[] = 'Termin kasni više od 15 minuta';
            }
            if ( $last && self::MORE !== $job && $last < time() - 4500 ) {
                $messages[] = 'Nema prolaza više od 75 minuta';
            }
            $messages[] = self::STATES[ $row['state'] ?? '' ] ?? 'Nema dokaza o izvršenju';
            $metrics = array();
            foreach ( self::COUNTS as $key => $name ) {
                if ( isset( $row['counts'][ $key ] ) ) {
                    $metrics[] = $name . ': ' . (int) $row['counts'][ $key ];
                }
            }
            echo '<tr><th scope="row">' . esc_html( $label ) . '</th>';
            foreach ( array( self::date_label( $next ), self::date_label( $last ), self::date_label( $success ), implode( ' · ', $messages ), implode( ', ', $metrics ) ) as $cell ) {
                echo '<td>' . esc_html( $cell ) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table><p>Nastavak se zakazuje samo po potrebi. Prihvatanje poruke ne potvrđuje dostavu u sanduče.</p></div>';
    }
}
