<?php
/**
 * Article footer tags: the same term-chip styling used at the top of the
 * article, repeated below the author box. Unlike the header and cards, this
 * lists every tag (featured or not) with no cap. Renders nothing when the post has
 * no terms.
 *
 * Expects to run inside the loop.
 */
ob_start();
spudmagTermChips(get_the_ID(), 0, false);
$chips = ob_get_clean();

if (trim($chips) === '') {
	return;
}
?>
<div class="article-tags measure">
	<?php echo $chips; ?>
</div>
