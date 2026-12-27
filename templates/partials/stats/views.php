<?php if ( Curato\Helpers::is_feature_enabled( 'views', get_post_type() ) ) : ?>
	<li class="c-stats__item c-stats__item--views" title="<?php esc_attr_e( 'Views', 'curato' ); ?>">
		<?php Curato\Helpers::get_template_part( 'partials/icon', [ 'icon' => 'eye' ] ); ?>

		<?php echo Curato\Helpers::format_number( Curato\Extensions\Views::get_views( get_the_ID() ) ); ?>
	</li>
<?php endif; ?>
