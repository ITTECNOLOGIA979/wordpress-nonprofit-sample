<?php
/**
 * Plugin Name: Evening Shelf sample content
 * Description: Fills the site with invented sample pages, events and news once, when it is switched on. Remove it on a real website.
 * Version: 1.0.0
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Sample gift form. No payment, nothing is stored. */
add_shortcode( 'sample_gift_form', function () {
	$rows = array( '43' => 'Half an evening in one library', '86' => 'One evening in one library', '602' => 'One evening in all seven libraries' );
	$out  = '';
	foreach ( $rows as $sum => $text ) {
		$out .= '<label><input type="radio" name="gift" value="' . $sum . '"' . checked( '86', (string) $sum, false ) . '> <strong>€' . $sum . '</strong> <span>' . esc_html( $text ) . '</span></label>';
	}
	return '<form class="gift"><fieldset><legend>Choose your gift</legend>' . $out . '</fieldset><button type="submit" class="wp-element-button">Continue to payment</button><p role="status"></p></form>'
		. '<script>document.querySelector(".gift").addEventListener("submit",function(e){e.preventDefault();this.querySelector("[role=status]").textContent="This is a sample, so it stops here. On a real site, €"+this.gift.value+" would now go to the payment page of your provider."});</script>';
} );

function evs_picture( $file, $alt ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$up = wp_upload_bits( $file, null, file_get_contents( __DIR__ . '/images/' . $file ) );
	if ( ! empty( $up['error'] ) ) { return 0; }
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $alt, 'post_status' => 'inherit' ), $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
}
function evs_p( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; }
function evs_h( $t ) { return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->\n\n"; }
function evs_text( $list ) { return implode( '', array_map( function ( $t ) { return '#' === $t[0] ? evs_h( substr( $t, 1 ) ) : evs_p( $t ); }, $list ) ); }
function evs_pattern( $slug ) { $p = WP_Block_Patterns_Registry::get_instance()->get_registered( 'evening-shelf/' . $slug ); return $p ? $p['content'] . "\n" : ''; }
function evs_day( $n ) { return wp_date( 'Y-m-d', strtotime( ( $n >= 0 ? '+' : '' ) . $n . ' days' ) ); }

function evs_fill() {
	if ( get_option( 'evs_done' ) || ! post_type_exists( 'event' ) || 'evening-shelf' !== get_stylesheet() ) { return; }
	update_option( 'evs_done', 1 );
	foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => 20 ) ) as $old ) {
		if ( in_array( $old->post_name, array( 'hello-world', 'sample-page', 'privacy-policy' ), true ) ) { wp_delete_post( $old->ID, true ); }
	}
	update_option( 'blogname', 'Evening Shelf' );
	update_option( 'blogdescription', 'School libraries, open until nine' );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'timezone_string', 'Europe/Dublin' );
	update_option( 'date_format', 'j F Y' );
	update_option( 'default_comment_status', 'closed' );

	$pic = array(
		'school'  => evs_picture( 'school-at-night.webp', 'Drawing of a school at night with lit library windows' ),
		'shelves' => evs_picture( 'full-shelves.webp', 'Drawing of three full bookshelves with one red book pulled out' ),
		'lamp'    => evs_picture( 'reading-lamp.webp', 'Drawing of an open book under a lamp' ),
		'windows' => evs_picture( 'a-thousand-windows.webp', 'Drawing of 1,000 windows, 612 of them lit' ),
	);
	$page = function ( $title, $slug, $content, $tpl = '' ) {
		return wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'page_template' => $tpl, 'comment_status' => 'closed' ) ) );
	};
	$home = $page( 'Home', 'home', evs_pattern( 'hero-shelf' ) . evs_pattern( 'next-events' ) . evs_pattern( 'evening-cost' ) . evs_pattern( 'latest-news' ) );
	$list = function ( $show, $n, $empty ) { return '<!-- wp:event-dates/list ' . wp_json_encode( array( 'show' => $show, 'limit' => $n, 'emptyText' => $empty ) ) . " /-->\n\n"; };
	$page( 'Events', 'events', evs_p( 'Every event is free. Children under ten come with an adult.' ) . evs_h( 'Upcoming' ) . $list( 'upcoming', 20, 'No new date is set yet. The past events show what an evening looks like.' ) . evs_h( 'Past events' ) . $list( 'past', 12, 'No past events yet.' ) );
	$img = wp_get_attachment_image_url( $pic['windows'], 'full' );
	$page( 'A thousand evenings', 'a-thousand-evenings', evs_p( 'We want to keep our seven libraries open for 1,000 evenings this school year. So far, 612 are paid for. Each lit window below is one of them.' )
		. '<!-- wp:image {"id":' . $pic['windows'] . ',"sizeSlug":"full","linkDestination":"none","align":"wide"} -->' . "\n" . '<figure class="wp-block-image alignwide size-full"><img src="' . esc_url( $img ) . '" alt="A grid of 1,000 windows. 612 are lit." class="wp-image-' . $pic['windows'] . '"/><figcaption class="wp-element-caption">612 evenings paid, 388 still dark</figcaption></figure>' . "\n<!-- /wp:image -->\n\n"
		. evs_h( 'What one window means' ) . evs_p( 'One library stays open from 16:00 to 21:00. A librarian is there, the heating is on, and about thirty children come in to read, do homework or borrow a book. It costs €86.' )
		. evs_h( 'What happens if we do not reach 1,000' ) . evs_p( 'Then the libraries with the fewest visitors close one evening a week from spring. We would tell the schools a month before.' )
		. '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( home_url( '/donate/' ) ) . '">Light a window for €86</a></div><!-- /wp:button --></div><!-- /wp:buttons -->' );
	$page( 'Give an evening', 'donate', evs_p( 'One evening in one library costs €86. That pays the librarian, the light and heating, and fruit and tea for the children.' ) . "<!-- wp:shortcode -->\n[sample_gift_form]\n<!-- /wp:shortcode -->\n\n" . evs_h( 'Give time instead' ) . evs_p( 'We also need people who read with children for two hours a week. The next volunteer evening is on the <a href="' . esc_url( home_url( '/events/' ) ) . '">events page</a>.' ) );
	$news = $page( 'News', 'news', '' );
	update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $home ); update_option( 'page_for_posts', $news );

	$ev = function ( $title, $a, $b, $from, $to, $place, $excerpt, $body, $recap = '' ) {
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'event', 'post_status' => 'publish', 'post_title' => $title, 'post_excerpt' => $excerpt, 'post_content' => evs_text( $body ) ) ) );
		foreach ( array( 'event_start' => evs_day( $a ), 'event_end' => evs_day( $b ), 'event_from' => $from, 'event_to' => $to, 'event_place' => $place, 'event_link' => $b >= 0 ? home_url( '/events/' ) : '', 'event_recap' => $recap ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
	};
	$ev( 'Story night: tales from the sea', 9, 9, '18:00', '20:00', 'Canal Street library', 'Three short sea stories, read by candle lamps. For children from six.', array( 'We read three short stories about ships, storms and one very stubborn lighthouse keeper. After each story the children draw what they heard, and the drawings go up in the library window.', 'Bring a cushion. Tea and fruit are there.' ) );
	$ev( 'Volunteer evening', 23, 23, '19:00', '20:30', 'Northgate library', 'See how a library evening works and meet the people who run it.', array( 'You sit in on a normal evening, talk to the librarian and hear what a volunteer does. There is no need to decide on the day.', '#What we ask', 'Two hours a week for one school term, and a background check that we arrange and pay.' ) );
	$sat = 33 + ( 6 - (int) wp_date( 'w', strtotime( '+33 days' ) ) + 7 ) % 7; // the next Saturday from then
	$ev( 'Book swap weekend', $sat, $sat + 1, '10:00', '16:00', 'Harbour library', 'Bring up to ten books and take home as many as you brought.', array( 'Children’s books and comics in any language are welcome. Please leave school books at home.', 'Books that are left on Sunday go to the shelves of the seven libraries.' ) );
	$ev( 'Homework evening before the exams', -12, -12, '16:00', '21:00', 'Mill Lane library', 'Maths and languages, with four teachers in the room.', array( 'Four teachers help with maths, English and French. Come with a question, or just come to work in a quiet room.' ), 'Forty-one pupils came. Most questions were about fractions, so we bought two more maths workbooks for Mill Lane.' );
	$ev( 'Night of the open shelf', -47, -47, '17:00', '21:00', 'All seven libraries', 'All seven libraries open on the same evening.', array( 'One evening, seven open libraries, and a stamp card to collect them all.' ), '308 people came, and 26 children collected all seven stamps. Station Road ran out of tea at half past seven.' );
	$ev( 'Reading marathon', -83, -82, '09:00', '21:00', 'Kingsfield library', 'Two days, one book, sixty readers.', array( 'Sixty readers read one long book aloud, ten minutes each.' ), 'We finished the book at 20:40 on the second day. The youngest reader was seven, the oldest eighty-one.' );

	$post = function ( $title, $ago, $img, $excerpt, $body ) use ( $pic ) {
		$id = wp_insert_post( wp_slash( array( 'post_status' => 'publish', 'post_title' => $title, 'post_excerpt' => $excerpt, 'post_content' => evs_text( $body ), 'post_date' => wp_date( 'Y-m-d 10:00:00', strtotime( "-$ago days" ) ), 'comment_status' => 'closed' ) ) );
		set_post_thumbnail( $id, $pic[ $img ] );
	};
	$post( 'Mill Lane now opens on Thursdays too', 5, 'school', 'A third evening starts this week, because the room was full on the other two.', array( 'On Mondays and Tuesdays every chair at Mill Lane was taken by half past four. From this week the library also opens on Thursday, from 16:00 to 21:00.', 'The extra evening is paid until the end of the school year. Thank you to everyone who lit a window for it.' ) );
	$post( 'What children borrowed most last month', 20, 'shelves', 'Comics are first, as always. Second place is a surprise.', array( 'The seven libraries lent 1,140 books last month. Comics came first. Second were cookbooks, mostly because Orchard Road put them next to the door.', '#Three things we change', 'More cookbooks for Harbour and Kingsfield, a comics shelf at child height in Northgate, and a box for returned books outside every library.' ) );
	$post( 'Two hours a week: a volunteer’s evening', 36, 'lamp', 'What happens between the first child at four and the last light at nine.', array( 'The first children come straight from class and want a snack, not a book. By five the room is quiet. Volunteers sit at the round table and read with whoever sits down.', 'After seven, the older pupils arrive with homework. The last half hour is for tidying the shelves, and somebody always finds a mitten.' ) );
	flush_rewrite_rules();
}
add_action( 'init', 'evs_fill', 99 );
