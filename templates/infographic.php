<?php

/**
 * The Infographic block's markup.
 *
 * Prints what Renderer::view() gives it and computes nothing. Every value is
 * escaped here; the intro and tile details pass through wp_kses() with the
 * inline tags InlineHtml allows.
 *
 * @var array<string, mixed> $view
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$uamswp_infographic_source = $view['source'];
$uamswp_infographic_more = $view['more'];
$uamswp_infographic_heading_class = 'uamswp-ig__heading module-title'.($view['hide_heading'] ? ' uamswp-ig__visually-hidden' : '');
?>
<section <?php echo $view['wrapper_attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes it.?>>
	<div class="uamswp-ig__inner">
		<?php if ($view['warnings'] !== []) { ?>
			<div class="uamswp-ig__warnings" role="note">
				<p><strong><?php esc_html_e('Check this block:', 'uamswp-infographic'); ?></strong></p>
				<ul>
					<?php foreach ($view['warnings'] as $uamswp_infographic_warning) { ?>
						<li><?php echo esc_html($uamswp_infographic_warning); ?></li>
					<?php } ?>
				</ul>
			</div>
		<?php } ?>
		<?php if ($view['heading'] !== '') { ?>
			<<?php echo esc_html($view['heading_tag']); ?> id="<?php echo esc_attr($view['heading_id']); ?>" class="<?php echo esc_attr($uamswp_infographic_heading_class); ?>"><span class="title"><?php echo esc_html($view['heading']); ?></span></<?php echo esc_html($view['heading_tag']); ?>>
		<?php } ?>
		<?php if ($view['intro'] !== '') { ?>
			<p class="uamswp-ig__intro module-description"><?php echo wp_kses($view['intro'], $view['allowed_html']); ?></p>
		<?php } ?>
		<?php if ($view['tiles'] !== []) { ?>
			<ul class="<?php echo esc_attr('uamswp-ig__tiles uamswp-ig__tiles--'.$view['tile_columns']); ?>">
				<?php foreach ($view['tiles'] as $uamswp_infographic_tile) { ?>
					<li class="uamswp-ig__tile">
						<p class="uamswp-ig__stat"><span class="uamswp-ig__value"><?php echo esc_html($uamswp_infographic_tile['value']); ?></span> <span class="uamswp-ig__label"><?php echo esc_html($uamswp_infographic_tile['label']); ?></span></p>
						<?php if ($uamswp_infographic_tile['detail'] !== '') { ?>
							<p class="uamswp-ig__detail"><?php echo wp_kses($uamswp_infographic_tile['detail'], $view['allowed_html']); ?></p>
						<?php } ?>
					</li>
				<?php } ?>
			</ul>
		<?php } ?>
		<?php foreach ($view['charts'] as $uamswp_infographic_chart) { ?>
			<figure class="uamswp-ig__chart">
				<figcaption id="<?php echo esc_attr($uamswp_infographic_chart['id']); ?>" class="uamswp-ig__chart-title"><?php echo esc_html($uamswp_infographic_chart['title']); ?></figcaption>
				<table class="uamswp-ig__table" aria-labelledby="<?php echo esc_attr($uamswp_infographic_chart['id']); ?>">
					<thead class="uamswp-ig__visually-hidden">
						<tr><th scope="col"><?php echo esc_html($uamswp_infographic_chart['label_heading']); ?></th><th scope="col"><?php echo esc_html($uamswp_infographic_chart['value_heading']); ?></th></tr>
					</thead>
					<tbody>
						<?php foreach ($uamswp_infographic_chart['rows'] as $uamswp_infographic_row) { ?>
							<tr>
								<th scope="row" class="uamswp-ig__row-label"><?php echo esc_html($uamswp_infographic_row['label']); ?></th>
								<td class="uamswp-ig__row-value"><span class="uamswp-ig__bar" style="<?php echo esc_attr('--w:'.$uamswp_infographic_row['width']); ?>" aria-hidden="true"></span><span class="uamswp-ig__num"><?php echo esc_html($uamswp_infographic_row['text']); ?></span></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</figure>
		<?php } ?>
		<?php if ($uamswp_infographic_source['text'] !== '' || $uamswp_infographic_source['date'] !== '') { ?>
			<p class="uamswp-ig__source">
				<?php
                if ($uamswp_infographic_source['text'] !== '') {
                    $uamswp_infographic_name = $uamswp_infographic_source['url'] !== ''
                        ? '<a href="'.esc_url($uamswp_infographic_source['url']).'">'.esc_html($uamswp_infographic_source['text']).'</a>'
                        : esc_html($uamswp_infographic_source['text']);

                    if ($uamswp_infographic_source['date'] !== '') {
                        /* translators: 1: the source's name, 2: the date the numbers were true, such as "Dec. 11, 2026". */
                        printf(esc_html__('Source: %1$s, as of %2$s.', 'uamswp-infographic'), $uamswp_infographic_name, esc_html($uamswp_infographic_source['date'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the name is built from escaped parts above.
                    } else {
                        /* translators: %s: the source's name. */
                        printf(esc_html__('Source: %s.', 'uamswp-infographic'), $uamswp_infographic_name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the name is built from escaped parts above.
                    }
                } else {
                    /* translators: %s: the date the numbers were true, such as "Dec. 11, 2026". */
                    printf(esc_html__('As of %s.', 'uamswp-infographic'), esc_html($uamswp_infographic_source['date']));
                }
		    ?>
			</p>
		<?php } ?>
		<?php if ($uamswp_infographic_more !== null) { ?>
			<div class="uamswp-ig__more more">
				<?php if ($uamswp_infographic_more['text'] !== '') { ?>
					<p class="uamswp-ig__more-text lead"><?php echo esc_html($uamswp_infographic_more['text']); ?></p>
				<?php } ?>
				<div class="cta-container">
					<a class="uamswp-ig__more-link btn btn-outline-primary" href="<?php echo esc_url($uamswp_infographic_more['url']); ?>"><?php echo esc_html($uamswp_infographic_more['label']); ?><?php if ($uamswp_infographic_more['description'] !== '') { ?><span class="uamswp-ig__visually-hidden"> <?php echo esc_html($uamswp_infographic_more['description']); ?></span><?php } ?></a>
				</div>
			</div>
		<?php } ?>
	</div>
</section>
