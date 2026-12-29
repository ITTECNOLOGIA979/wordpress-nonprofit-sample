<?php
/** Title: Latest news
 * Slug: evening-shelf/latest-news
 * Categories: evening-shelf
 */
?>
<!-- wp:separator {"align":"wide","backgroundColor":"mist","className":"is-style-wide"} --><hr class="wp-block-separator alignwide has-text-color has-mist-color has-alpha-channel-opacity has-mist-background-color has-background is-style-wide"/><!-- /wp:separator --><!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|l","bottom":"var:preset|spacing|xl"},"margin":{"top":"0","bottom":"0"},"blockGap":"var:preset|spacing|m"}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--l);padding-bottom:var(--wp--preset--spacing--xl)"><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">From the libraries</h2><!-- /wp:heading --><!-- wp:query {"query":{"perPage":3,"postType":"post","order":"desc","orderBy":"date","inherit":false},"className":"news-list"} --><div class="wp-block-query news-list"><!-- wp:post-template {"style":{"spacing":{"blockGap":"2.5rem"}},"layout":{"type":"grid","minimumColumnWidth":"18rem"}} --><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"3/2"} /--><!-- wp:post-date /--><!-- wp:post-title {"level":3,"isLink":true} /--><!-- wp:post-excerpt {"excerptLength":24} /--><!-- /wp:post-template --></div><!-- /wp:query --></div>
<!-- /wp:group -->
