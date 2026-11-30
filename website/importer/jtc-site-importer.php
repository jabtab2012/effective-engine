<?php
/**
 * Plugin Name: JT Collective Site Importer
 * Description: One-time import of the jtcollectivetinyhomes.com pages, menus, settings and photos (from the GoDaddy site) into this WordPress. Tools → JTC Site Import. Deactivate and delete when done.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'JTC Site Import', 'JTC Site Import', 'manage_options', 'jtc-site-import', 'jtc_importer_page' );
	}
);

function jtc_importer_page() {
	$theme_ok = 'jtcollective' === get_stylesheet();
	?>
	<div class="wrap">
		<h1>JT Collective Site Import</h1>
		<?php if ( ! $theme_ok ) : ?>
			<div class="notice notice-error"><p><strong>First activate the “JT Collective” theme</strong> (Appearance → Themes), then come back here.</p></div>
		<?php else : ?>
			<p>This builds all 34 pages and blog posts (same web addresses, titles and descriptions as the GoDaddy site),
			the menus and site settings, then copies every photo from the GoDaddy site into the Media Library.
			Safe to run again: existing pages are updated, photos are not duplicated.</p>
			<p><button class="button button-primary button-hero" id="jtc-run">Run import</button></p>
			<pre id="jtc-log" style="background:#fff;border:1px solid #ccd0d4;padding:12px;max-height:480px;overflow:auto;white-space:pre-wrap;display:none"></pre>
			<script>
			(function () {
				var btn = document.getElementById('jtc-run'), log = document.getElementById('jtc-log');
				var nonce = <?php echo wp_json_encode( wp_create_nonce( 'jtc_import' ) ); ?>;
				function step(name, round) {
					var body = new URLSearchParams({ action: 'jtc_import_step', step: name, _wpnonce: nonce });
					return fetch(ajaxurl, { method: 'POST', body: body, credentials: 'same-origin' })
						.then(function (r) { return r.text(); })
						.then(function (t) {
							log.textContent += '\n== ' + name + (round ? ' (round ' + round + ')' : '') + ' ==\n' + t;
							log.scrollTop = log.scrollHeight;
							if (name === 'pages') return step('photos', 1);
							if (/INCOMPLETE/.test(t) && round < 40) return step('photos', round + 1);
							log.textContent += /ALL PHOTOS DONE/.test(t) ? '\n✅ Finished. Visit the site to check it, then deactivate and delete this plugin.'
								: /PHOTOS FAILED/.test(t) ? '\n⚠️ Pages are done, but some photos could not be copied (listed above). Click Run import again to retry them.'
								: '\n⚠️ Stopped — click Run import again to continue.';
							btn.disabled = false;
						})
						.catch(function (e) { log.textContent += '\nError: ' + e + ' — click Run import again to continue.'; btn.disabled = false; });
				}
				btn.addEventListener('click', function () { btn.disabled = true; log.style.display = 'block'; log.textContent = 'Starting…'; step('pages', 0); });
			})();
			</script>
		<?php endif; ?>
	</div>
	<?php
}

add_action(
	'wp_ajax_jtc_import_step',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'jtc_import', '_wpnonce', false ) ) {
			wp_die( 'Not allowed.', 403 );
		}
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_raise_memory_limit( 'admin' );
		header( 'Content-Type: text/plain; charset=utf-8' );
		$step = sanitize_key( $_POST['step'] ?? '' );
		ob_start();
		if ( 'pages' === $step ) {
			update_option( 'blogname', 'JT Collective' );
			update_option( 'blogdescription', 'Tiny Home Builder in Clovis & Fresno, CA' );
			update_option( 'timezone_string', 'America/Los_Angeles' );
			// Keep the temporary site out of Google until launch (turn back on at launch).
			update_option( 'blog_public', 0 );
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/blog/f/%postname%' ); // Matches GoDaddy URLs exactly.
			require __DIR__ . '/tools/import.php';
			echo "Search engines are blocked on this temporary site (Settings → Reading). Turn that off at launch.\n";
		} elseif ( 'photos' === $step ) {
			if ( ! defined( 'JTC_TIME_BUDGET' ) ) {
				define( 'JTC_TIME_BUDGET', 40 );
			}
			if ( ! defined( 'JTC_PHOTO_DIR' ) ) {
				define( 'JTC_PHOTO_DIR', wp_upload_dir()['basedir'] . '/jtc-import-tmp' );
			}
			require __DIR__ . '/tools/localize_images.php';
			if ( ! $GLOBALS['jtc_incomplete'] && ! $GLOBALS['jtc_failed'] ) {
				// Clean up the downloaded originals (the Media Library has its own copies).
				foreach ( glob( JTC_PHOTO_DIR . '/*' ) ?: array() as $f ) {
					@unlink( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
				@rmdir( JTC_PHOTO_DIR ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
		echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput -- plain-text log for the admin.
		exit;
	}
);
