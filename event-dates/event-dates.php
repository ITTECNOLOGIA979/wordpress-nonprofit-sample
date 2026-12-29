<?php
/**
 * Plugin Name: Event Dates
 * Description: Events with a start and end date. An event leaves the "upcoming" list by itself the day after it ends and moves to "past events", with its recap.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: event-dates
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const EVD_FIELDS = array( 'event_start', 'event_end', 'event_from', 'event_to', 'event_place', 'event_link', 'event_recap' );

/** Today in the time zone set under Settings > General. */
function evd_today() { return current_time( 'Y-m-d' ); }

function evd_clean_date( $v ) {
	$v = sanitize_text_field( (string) $v );
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $v );
	return $d && $d->format( 'Y-m-d' ) === $v ? $v : '';
}
function evd_clean_time( $v ) {
	$v = sanitize_text_field( (string) $v );
	return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : '';
}

add_action( 'init', function () {
	register_post_type( 'event', array(
		'labels'       => array(
			'name' => __( 'Events', 'event-dates' ), 'singular_name' => __( 'Event', 'event-dates' ),
			'add_new_item' => __( 'Add event', 'event-dates' ), 'edit_item' => __( 'Edit event', 'event-dates' ),
			'all_items' => __( 'All events', 'event-dates' ), 'not_found' => __( 'No events yet.', 'event-dates' ),
		),
		'public' => true, 'show_in_rest' => true, 'has_archive' => false, 'menu_icon' => 'dashicons-calendar-alt', 'menu_position' => 5,
		'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
		'rewrite'  => array( 'slug' => 'events', 'with_front' => false ),
	) );
	$clean = array( 'event_start' => 'evd_clean_date', 'event_end' => 'evd_clean_date', 'event_from' => 'evd_clean_time', 'event_to' => 'evd_clean_time', 'event_place' => 'sanitize_text_field', 'event_link' => 'esc_url_raw', 'event_recap' => 'sanitize_textarea_field' );
	foreach ( EVD_FIELDS as $f ) {
		register_post_meta( 'event', $f, array(
			'type' => 'string', 'single' => true, 'default' => '', 'show_in_rest' => true, 'sanitize_callback' => $clean[ $f ],
			'auth_callback' => function ( $ok, $key, $id ) { return current_user_can( 'edit_post', $id ); },
		) );
	}
	wp_register_script( 'event-dates-editor', plugins_url( 'editor.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-editor', 'wp-plugins', 'wp-core-data', 'wp-data', 'wp-i18n', 'wp-server-side-render' ), '1.0.0', true );
	register_block_type( 'event-dates/list', array(
		'api_version' => 3, 'title' => __( 'Event list', 'event-dates' ), 'category' => 'widgets', 'icon' => 'calendar-alt', 'editor_script_handles' => array( 'event-dates-editor' ),
		'attributes' => array( 'show' => array( 'type' => 'string', 'default' => 'upcoming' ), 'limit' => array( 'type' => 'integer', 'default' => 6 ), 'emptyText' => array( 'type' => 'string', 'default' => 'No new date is set yet.' ) ),
		'supports' => array( 'html' => false, 'align' => array( 'wide' ) ), 'render_callback' => 'evd_render_list',
	) );
	register_block_type( 'event-dates/details', array(
		'api_version' => 3, 'title' => __( 'Event details', 'event-dates' ), 'category' => 'widgets', 'icon' => 'calendar', 'editor_script_handles' => array( 'event-dates-editor' ),
		'uses_context' => array( 'postId', 'postType' ), 'supports' => array( 'html' => false ), 'render_callback' => 'evd_render_details',
	) );
} );

/** An event without an end date ends on the day it starts. Runs after every kind of save. */
function evd_fill_end( $post_id ) {
	if ( 'event' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) ) { return; }
	$s = get_post_meta( $post_id, 'event_start', true );
	$e = get_post_meta( $post_id, 'event_end', true );
	if ( $s && ( ! $e || $e < $s ) ) { update_post_meta( $post_id, 'event_end', $s ); }
}
add_action( 'rest_after_insert_event', function ( $post ) { evd_fill_end( $post->ID ); } );
add_action( 'save_post_event', 'evd_fill_end', 20 );

function evd_is_past( $id ) {
	$e = get_post_meta( $id, 'event_end', true );
	return $e && $e < evd_today();
}

function evd_query( $show, $limit ) {
	$past = 'past' === $show;
	return new WP_Query( array(
		'post_type' => 'event', 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 50, (int) $limit ) ), 'no_found_rows' => true,
		'meta_query' => array( 'relation' => 'AND',
			'end'   => array( 'key' => 'event_end', 'value' => evd_today(), 'compare' => $past ? '<' : '>=' ),
			'start' => array( 'key' => 'event_start', 'compare' => 'EXISTS' ) ),
		'orderby' => array( 'start' => $past ? 'DESC' : 'ASC' ),
	) );
}

function evd_day( $ymd, $format ) {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, wp_timezone() );
	return $d ? wp_date( $format, $d->getTimestamp() ) : '';
}
/** "12 Jan 2027", "12-14 Jan 2027" or "30 Jan - 2 Feb 2027" */
function evd_date_text( $id ) {
	$s = get_post_meta( $id, 'event_start', true );
	$e = get_post_meta( $id, 'event_end', true );
	if ( ! $s ) { return ''; }
	if ( ! $e || $e === $s ) { return evd_day( $s, 'j M Y' ); }
	if ( substr( $s, 0, 7 ) === substr( $e, 0, 7 ) ) { return evd_day( $s, 'j' ) . '–' . evd_day( $e, 'j M Y' ); }
	return evd_day( $s, substr( $s, 0, 4 ) === substr( $e, 0, 4 ) ? 'j M' : 'j M Y' ) . ' – ' . evd_day( $e, 'j M Y' );
}
function evd_time_text( $id ) {
	$a = get_post_meta( $id, 'event_from', true );
	$b = get_post_meta( $id, 'event_to', true );
	return $a ? $a . ( $b ? '–' . $b : '' ) : '';
}

function evd_render_list( $a ) {
	$past = 'past' === $a['show'];
	$q    = evd_query( $a['show'], $a['limit'] );
	$out  = '';
	foreach ( $q->posts as $p ) {
		$id    = $p->ID;
		$recap = get_post_meta( $id, 'event_recap', true );
		$text  = $past && $recap ? $recap : get_the_excerpt( $p );
		$meta  = array_filter( array( evd_time_text( $id ), get_post_meta( $id, 'event_place', true ) ) );
		$out  .= '<li class="evd-row"><p class="evd-stamp"><time datetime="' . esc_attr( get_post_meta( $id, 'event_start', true ) ) . '">' . esc_html( evd_date_text( $id ) ) . '</time></p><div class="evd-what"><h3 class="evd-title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>'
			. ( $meta ? '<p class="evd-meta">' . esc_html( implode( ', ', $meta ) ) . '</p>' : '' ) . ( $text ? '<p class="evd-text">' . esc_html( $text ) . '</p>' : '' ) . '</div></li>';
	}
	$out = $out ? '<ul class="evd-list" role="list">' . $out . '</ul>' : '<p class="evd-empty">' . esc_html( $a['emptyText'] ) . '</p>';
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'evd ' . ( $past ? 'is-past' : 'is-upcoming' ) ) ) . '>' . $out . '</div>';
}

function evd_render_details( $a, $content, $block ) {
	$id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
	if ( ! $id || 'event' !== get_post_type( $id ) ) { return ''; }
	$past = evd_is_past( $id );
	$rows = array_filter( array( __( 'Date', 'event-dates' ) => evd_date_text( $id ), __( 'Time', 'event-dates' ) => evd_time_text( $id ), __( 'Place', 'event-dates' ) => get_post_meta( $id, 'event_place', true ) ) );
	$dl   = '';
	foreach ( $rows as $k => $v ) { $dl .= '<div><dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>'; }
	$end = '';
	if ( $past ) {
		$recap = get_post_meta( $id, 'event_recap', true );
		$end   = '<p class="evd-over">' . esc_html__( 'This event is over.', 'event-dates' ) . '</p>' . ( $recap ? '<p class="evd-recap">' . nl2br( esc_html( $recap ) ) . '</p>' : '' );
	} else {
		$link = get_post_meta( $id, 'event_link', true );
		$end  = '<p class="evd-actions">' . ( $link ? '<a class="wp-element-button" href="' . esc_url( $link ) . '">' . esc_html__( 'Reserve a seat', 'event-dates' ) . '</a>' : '' ) . '<a class="evd-ics" href="' . esc_url( add_query_arg( 'ics', '1', get_permalink( $id ) ) ) . '">' . esc_html__( 'Add to my calendar', 'event-dates' ) . '</a></p>';
	}
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'evd-details' . ( $past ? ' is-past' : '' ) ) ) . '><dl>' . $dl . '</dl>' . $end . '</div>';
}

/** Start and end as real moments, in the time zone of the site. */
function evd_moments( $id ) {
	$s = get_post_meta( $id, 'event_start', true );
	if ( ! $s ) { return null; }
	$e = get_post_meta( $id, 'event_end', true ) ?: $s;
	$a = get_post_meta( $id, 'event_from', true );
	$b = get_post_meta( $id, 'event_to', true );
	return array( 'timed' => (bool) $a, 'start' => new DateTimeImmutable( $s . ' ' . ( $a ?: '00:00' ), wp_timezone() ), 'end' => new DateTimeImmutable( $e . ' ' . ( $b ?: ( $a ?: '00:00' ) ), wp_timezone() ) );
}

/** Calendar file: /events/name/?ics=1 */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'event' ) || ! isset( $_GET['ics'] ) ) { return; }
	$id = get_queried_object_id();
	$m  = evd_moments( $id );
	if ( ! $m || post_password_required( $id ) ) { return; }
	$esc = function ( $t ) { return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) ); };
	$utc = new DateTimeZone( 'UTC' );
	$l   = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Event Dates//EN', 'BEGIN:VEVENT', 'UID:event-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ), 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) );
	if ( $m['timed'] ) {
		$l[] = 'DTSTART:' . $m['start']->setTimezone( $utc )->format( 'Ymd\THis\Z' );
		$l[] = 'DTEND:' . $m['end']->setTimezone( $utc )->format( 'Ymd\THis\Z' );
	} else {
		$l[] = 'DTSTART;VALUE=DATE:' . $m['start']->format( 'Ymd' );
		$l[] = 'DTEND;VALUE=DATE:' . $m['end']->modify( '+1 day' )->format( 'Ymd' );
	}
	$l[] = 'SUMMARY:' . $esc( get_the_title( $id ) );
	$l[] = 'LOCATION:' . $esc( get_post_meta( $id, 'event_place', true ) );
	$l[] = 'URL:' . get_permalink( $id );
	array_push( $l, 'END:VEVENT', 'END:VCALENDAR' );
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $id ) ) . '.ics"' );
	echo implode( "\r\n", $l ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
} );

/** Event data for search engines. */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'event' ) ) { return; }
	$id = get_queried_object_id();
	$m  = evd_moments( $id );
	if ( ! $m ) { return; }
	$f = $m['timed'] ? 'c' : 'Y-m-d';
	$d = array( '@context' => 'https://schema.org', '@type' => 'Event', 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'startDate' => $m['start']->format( $f ), 'endDate' => $m['end']->format( $f ), 'url' => get_permalink( $id ), 'description' => html_entity_decode( get_the_excerpt( $id ), ENT_QUOTES, 'UTF-8' ), 'location' => array( '@type' => 'Place', 'name' => get_post_meta( $id, 'event_place', true ), 'address' => get_post_meta( $id, 'event_place', true ) ) );
	echo '<script type="application/ld+json">' . wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
} );

/** Date and state in the admin list, sorted by date. */
add_filter( 'manage_event_posts_columns', function ( $c ) {
	unset( $c['date'] );
	return $c + array( 'evd_date' => __( 'Event date', 'event-dates' ), 'evd_state' => __( 'State', 'event-dates' ) );
} );
add_action( 'manage_event_posts_custom_column', function ( $c, $id ) {
	if ( 'evd_date' === $c ) { echo esc_html( evd_date_text( $id ) ?: __( 'No date yet', 'event-dates' ) ); }
	if ( 'evd_state' === $c ) { echo esc_html( get_post_meta( $id, 'event_start', true ) ? ( evd_is_past( $id ) ? __( 'Past', 'event-dates' ) : __( 'Upcoming', 'event-dates' ) ) : __( 'Hidden from lists', 'event-dates' ) ); }
}, 10, 2 );
add_filter( 'manage_edit-event_sortable_columns', function ( $c ) { return $c + array( 'evd_date' => 'evd_date' ); } );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'event' !== $q->get( 'post_type' ) || ! in_array( $q->get( 'orderby' ), array( '', 'evd_date' ), true ) ) { return; }
	$q->set( 'meta_query', array( 'relation' => 'OR', 'd' => array( 'key' => 'event_start', 'compare' => 'EXISTS' ), array( 'key' => 'event_start', 'compare' => 'NOT EXISTS' ) ) );
	$q->set( 'orderby', 'd' );
	$q->set( 'order', $q->get( 'order' ) ?: 'DESC' );
} );

register_activation_hook( __FILE__, function () { delete_option( 'rewrite_rules' ); } ); // WordPress builds the links again on the next visit
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
