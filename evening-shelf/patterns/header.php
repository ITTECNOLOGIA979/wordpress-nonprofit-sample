<?php
/** Title: Header
 * Slug: evening-shelf/header
 * Inserter: no
 */
$l = function ( $t, $p ) { echo '<!-- wp:navigation-link {"label":"' . esc_attr( $t ) . '","url":"' . esc_url( home_url( $p ) ) . '","kind":"custom"} /-->'; };
?>
<!-- wp:group {"align":"full","backgroundColor":"mist","className":"sample-note","style":{"spacing":{"padding":{"top":"7px","bottom":"7px"}}},"fontSize":"small","layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull sample-note has-mist-background-color has-background has-small-font-size" style="padding-top:7px;padding-bottom:7px"><!-- wp:paragraph -->
<p>Sample website. The organisation, people and numbers are invented.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"site-head","style":{"spacing":{"padding":{"top":"1.1rem","bottom":"1.1rem"},"margin":{"top":"0"}}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull site-head" style="margin-top:0;padding-top:1.1rem;padding-bottom:1.1rem"><!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-title {"level":0} /-->
<!-- wp:navigation {"overlayMenu":"mobile","overlayBackgroundColor":"white","overlayTextColor":"ink","style":{"spacing":{"blockGap":"1.9rem"}},"layout":{"type":"flex","justifyContent":"right"},"ariaLabel":"Main menu"} -->
<?php $l( 'Events', '/events/' ); $l( 'A thousand evenings', '/a-thousand-evenings/' ); $l( 'News', '/news/' ); $l( 'Donate', '/donate/' ); ?>
<!-- /wp:navigation --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
