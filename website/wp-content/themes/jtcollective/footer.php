<?php $b = jtc_business(); ?>
</main>
<footer class="site-footer">
	<div class="wrap">
		<div class="cols">
			<div>
				<h2><?php echo esc_html( $b['name'] ); ?></h2>
				<p><?php echo esc_html( $b['street'] ); ?><br><?php echo esc_html( "{$b['city']}, California {$b['zip']}" ); ?></p>
				<p><a href="tel:<?php echo esc_attr( $b['phone_raw'] ); ?>"><?php echo esc_html( $b['phone'] ); ?></a><br>
				<a href="mailto:<?php echo esc_attr( $b['email'] ); ?>"><?php echo esc_html( $b['email'] ); ?></a><br>
				<?php echo esc_html( $b['hours'] ); ?></p>
			</div>
			<div>
				<h2><?php esc_html_e( 'Follow Us', 'jtcollective' ); ?></h2>
				<ul>
					<?php foreach ( $b['social'] as $label => $url ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<div>
				<h2><?php esc_html_e( 'Links', 'jtcollective' ); ?></h2>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'fallback_cb' => false ) ); ?>
			</div>
		</div>
		<div class="legal">
			<p>Copyright © <?php echo esc_html( gmdate( 'Y' ) ); ?> JT Collective - All Rights Reserved.</p>
			<p><?php echo esc_html( $b['licenses'] ); ?></p>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
