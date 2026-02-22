<?php
/**
 * WPForms Custom Registration Cap — Multi-Form Version
 * 
 * Tracks registrants across three forms:
 *   1. Retreat (form 2037) — dropdown-based count (1 or 2 people), cap enforced, donations skipped
 *   2. Scholarship (form 2039) — 1 per submission, cap enforced
 *   3. Waiting List (form 2054) — 1 per submission, no cap, counter only
 *
 * INSTALLATION:
 *   Use the "Code Snippets" plugin — paste this code (without the opening <?php tag)
 *   and activate.
 */

// ============================================================
// CONFIGURATION
// ============================================================

// --- Retreat ---
define( 'RETREAT_FORM_ID', 2037 );
define( 'RETREAT_DROPDOWN_FIELD_ID', 6 );
define( 'RETREAT_MAX_REGISTRANTS', 5 );  // Change to your real cap when going live
define( 'RETREAT_COUNT_OPTION', 'retreat_reg_count_2026' );

// --- Scholarship ---
define( 'SCHOLARSHIP_FORM_ID', 2039 );
define( 'SCHOLARSHIP_MAX_REGISTRANTS', 10 );
define( 'SCHOLARSHIP_COUNT_OPTION', 'scholarship_reg_count_2026' );

// --- Waiting List (counter only, no cap) ---
define( 'WAITLIST_FORM_ID', 2054 );
define( 'WAITLIST_COUNT_OPTION', 'waitlist_reg_count_2026' );

// ============================================================
// STEP 1: Block submissions that would exceed the cap
// ============================================================

add_action( 'wpforms_process', 'multi_form_check_cap_before_submit', 10, 3 );

function multi_form_check_cap_before_submit( $fields, $entry, $form_data ) {

    $form_id = (int) $form_data['id'];

    // --- Retreat form ---
    if ( $form_id === RETREAT_FORM_ID ) {

        $dropdown_value = '';
        if ( isset( $fields[ RETREAT_DROPDOWN_FIELD_ID ]['value'] ) ) {
            $dropdown_value = $fields[ RETREAT_DROPDOWN_FIELD_ID ]['value'];
        }

        $new_registrants = retreat_parse_registrant_count( $dropdown_value );

        // Donation-only — let it through
        if ( $new_registrants === 0 ) {
            return;
        }

        $current_count = (int) get_option( RETREAT_COUNT_OPTION, 0 );

        if ( ( $current_count + $new_registrants ) > RETREAT_MAX_REGISTRANTS ) {
            $remaining = RETREAT_MAX_REGISTRANTS - $current_count;

            if ( $remaining <= 0 ) {
                $message = 'Sorry, the retreat is fully registered. You may still submit a donation-only entry.';
            } else {
                $message = sprintf(
                    'Sorry, only %d spot(s) remaining. You selected %d registration(s). Please adjust your selection or contact us for help.',
                    $remaining,
                    $new_registrants
                );
            }

            wpforms()->process->errors[ $form_data['id'] ]['header'] = $message;
        }

        return;
    }

    // --- Scholarship form ---
    if ( $form_id === SCHOLARSHIP_FORM_ID ) {

        $current_count = (int) get_option( SCHOLARSHIP_COUNT_OPTION, 0 );

        if ( ( $current_count + 1 ) > SCHOLARSHIP_MAX_REGISTRANTS ) {
            wpforms()->process->errors[ $form_data['id'] ]['header'] = 'Sorry, all scholarship spots have been filled.';
        }

        return;
    }

    // --- Waiting List: no cap, nothing to block ---
}

// ============================================================
// STEP 2: After successful submission, increment the counter
// ============================================================

add_action( 'wpforms_process_complete', 'multi_form_increment_count_after_submit', 10, 4 );

function multi_form_increment_count_after_submit( $fields, $entry, $form_data, $entry_id ) {

    $form_id = (int) $form_data['id'];

    // --- Retreat form ---
    if ( $form_id === RETREAT_FORM_ID ) {

        $dropdown_value = '';
        if ( isset( $fields[ RETREAT_DROPDOWN_FIELD_ID ]['value'] ) ) {
            $dropdown_value = $fields[ RETREAT_DROPDOWN_FIELD_ID ]['value'];
        }

        $new_registrants = retreat_parse_registrant_count( $dropdown_value );

        if ( $new_registrants > 0 ) {
            $current_count = (int) get_option( RETREAT_COUNT_OPTION, 0 );
            update_option( RETREAT_COUNT_OPTION, $current_count + $new_registrants );
        }

        return;
    }

    // --- Scholarship form ---
    if ( $form_id === SCHOLARSHIP_FORM_ID ) {
        $current_count = (int) get_option( SCHOLARSHIP_COUNT_OPTION, 0 );
        update_option( SCHOLARSHIP_COUNT_OPTION, $current_count + 1 );
        return;
    }

    // --- Waiting List form ---
    if ( $form_id === WAITLIST_FORM_ID ) {
        $current_count = (int) get_option( WAITLIST_COUNT_OPTION, 0 );
        update_option( WAITLIST_COUNT_OPTION, $current_count + 1 );
        return;
    }
}

// ============================================================
// HELPER: Parse retreat dropdown value
// ============================================================

function retreat_parse_registrant_count( $dropdown_value ) {

    $value = strtolower( trim( $dropdown_value ) );

    if ( strpos( $value, 'donation' ) !== false ) {
        return 0;
    }

    if ( strpos( $value, '2 registration' ) !== false ) {
        return 2;
    }

    if ( strpos( $value, '1 registration' ) !== false ) {
        return 1;
    }

    if ( preg_match( '/^(\d+)/', $value, $matches ) ) {
        return (int) $matches[1];
    }

    return 0;
}

// ============================================================
// SHORTCODES — use on any page
// ============================================================
// [retreat_spots_remaining]
// [scholarship_spots_remaining]
// [waitlist_count]

add_shortcode( 'retreat_spots_remaining', 'retreat_spots_remaining_shortcode' );

function retreat_spots_remaining_shortcode() {
    $current = (int) get_option( RETREAT_COUNT_OPTION, 0 );
    $remaining = RETREAT_MAX_REGISTRANTS - $current;

    if ( $remaining <= 0 ) {
        return '<p><strong>Registration is full.</strong> Donation-only submissions are still welcome.</p>';
    }

    return sprintf(
        '<p><strong>%d of %d spots remaining.</strong></p>',
        $remaining,
        RETREAT_MAX_REGISTRANTS
    );
}

add_shortcode( 'scholarship_spots_remaining', 'scholarship_spots_remaining_shortcode' );

function scholarship_spots_remaining_shortcode() {
    $current = (int) get_option( SCHOLARSHIP_COUNT_OPTION, 0 );
    $remaining = SCHOLARSHIP_MAX_REGISTRANTS - $current;

    if ( $remaining <= 0 ) {
        return '<p><strong>All scholarship spots have been filled.</strong></p>';
    }

    return sprintf(
        '<p><strong>%d of %d scholarship spots remaining.</strong></p>',
        $remaining,
        SCHOLARSHIP_MAX_REGISTRANTS
    );
}

add_shortcode( 'waitlist_count', 'waitlist_count_shortcode' );

function waitlist_count_shortcode() {
    $current = (int) get_option( WAITLIST_COUNT_OPTION, 0 );

    return sprintf(
        '<p><strong>%d people on the waiting list.</strong></p>',
        $current
    );
}

// ============================================================
// ADMIN BAR — all three counters
// ============================================================

add_action( 'admin_bar_menu', 'multi_form_admin_bar_count', 999 );

function multi_form_admin_bar_count( $wp_admin_bar ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $retreat_count     = (int) get_option( RETREAT_COUNT_OPTION, 0 );
    $scholarship_count = (int) get_option( SCHOLARSHIP_COUNT_OPTION, 0 );
    $waitlist_count    = (int) get_option( WAITLIST_COUNT_OPTION, 0 );

    $title = sprintf(
        'Retreat: %d/%d | Scholarships: %d/%d | Wait List: %d',
        $retreat_count,
        RETREAT_MAX_REGISTRANTS,
        $scholarship_count,
        SCHOLARSHIP_MAX_REGISTRANTS,
        $waitlist_count
    );

    $wp_admin_bar->add_node( array(
        'id'    => 'retreat-reg-count',
        'title' => $title,
        'href'  => admin_url( 'admin.php?page=wpforms-entries' ),
    ) );
}

// ============================================================
// MOBILE: Force the counter node to stay visible in admin bar
// ============================================================

add_action( 'wp_head', 'multi_form_admin_bar_mobile_css' );
add_action( 'admin_head', 'multi_form_admin_bar_mobile_css' );

function multi_form_admin_bar_mobile_css() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <style>
        @media screen and (max-width: 782px) {
            #wpadminbar #wp-admin-bar-retreat-reg-count {
                display: block !important;
                position: fixed !important;
                top: 46px !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                background: #1d2327 !important;
                z-index: 99999 !important;
            }
            #wpadminbar #wp-admin-bar-retreat-reg-count > .ab-item {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
                color: #00b9eb !important;
                font-size: 12px !important;
                padding: 6px 0 !important;
                line-height: 1.4 !important;
                white-space: nowrap;
            }
            /* push page content down to make room */
            html { margin-top: 80px !important; }
        }
    </style>
    <?php
}

// ============================================================
// OPTIONAL: WP-CLI commands
// ============================================================
// wp retreat count | reset | set <number>
// wp scholarship count | reset | set <number>
// wp waitlist count | reset | set <number>

if ( defined( 'WP_CLI' ) && WP_CLI ) {

    // Helper for all three
    function _reg_cli_handler( $option_key, $max_label, $args ) {
        $subcommand = $args[0] ?? 'count';

        switch ( $subcommand ) {
            case 'count':
                $count = (int) get_option( $option_key, 0 );
                WP_CLI::success( "Current count: {$count}" . ( $max_label ? " / {$max_label}" : '' ) );
                break;
            case 'reset':
                update_option( $option_key, 0 );
                WP_CLI::success( 'Count reset to 0.' );
                break;
            case 'set':
                $new_val = (int) ( $args[1] ?? 0 );
                update_option( $option_key, $new_val );
                WP_CLI::success( "Count set to {$new_val}." );
                break;
            default:
                WP_CLI::error( 'Unknown subcommand. Use: count, reset, or set <number>' );
        }
    }

    WP_CLI::add_command( 'retreat', function( $args ) {
        _reg_cli_handler( RETREAT_COUNT_OPTION, RETREAT_MAX_REGISTRANTS, $args );
    });

    WP_CLI::add_command( 'scholarship', function( $args ) {
        _reg_cli_handler( SCHOLARSHIP_COUNT_OPTION, SCHOLARSHIP_MAX_REGISTRANTS, $args );
    });

    WP_CLI::add_command( 'waitlist', function( $args ) {
        _reg_cli_handler( WAITLIST_COUNT_OPTION, null, $args );
    });
}
