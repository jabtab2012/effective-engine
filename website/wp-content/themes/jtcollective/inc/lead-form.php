<?php
/**
 * Website inquiry form -> HubSpot.
 *
 * [jtc_contact_form] renders the form. Submissions are upserted into HubSpot as Contacts
 * (matched by email) with the jtc_* lead properties, plus a Note with the message, the page
 * it came from and UTM tags. If HubSpot can't be reached (or no key is configured), the
 * lead is emailed to the business address instead, so nothing is lost.
 *
 * Configure in wp-config.php (never commit the key):
 *   define( 'JTC_HUBSPOT_TOKEN', 'pat-na2-...' );   // HubSpot private app access token
 * Optional:
 *   define( 'JTC_LEAD_EMAIL', 'someone@example.com' ); // fallback/notification address
 *   define( 'JTC_HUBSPOT_API', 'https://api.hubapi.com' ); // override for testing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Form choices. Keys are the HubSpot internal option values created in the portal. */
function jtc_lead_options() {
	return array(
		'jtc_model_interest'     => array(
			'magnolia'        => 'Magnolia',
			'cedar_ridge'     => 'Cedar Ridge',
			'cedar_ridge_xl'  => 'Cedar Ridge XL',
			'summit'          => 'Summit',
			'duo'             => 'The Duo',
			'madera'          => 'The Madera',
			'custom'          => 'Custom design',
			'grill_chill_pod' => 'Grill & Chill pod',
			'not_sure'        => 'Not sure yet',
		),
		'jtc_intended_use'       => array(
			'adu'       => 'Backyard ADU',
			'rental'    => 'Rental / Airbnb',
			'full_time' => 'Full-time home',
			'vacation'  => 'Vacation home',
			'other'     => 'Other',
		),
		'jtc_timeline'           => array(
			'0_3'         => '0–3 months',
			'3_6'         => '3–6 months',
			'6_12'        => '6–12 months',
			'12_plus'     => '12+ months',
			'researching' => 'Just researching',
		),
		'jtc_budget'             => array(
			'under_125k' => 'Under $125k',
			'125_160k'   => '$125k–$160k',
			'160_200k'   => '$160k–$200k',
			'200k_plus'  => '$200k+',
			'not_sure'   => 'Not sure yet',
		),
		'jtc_financing_interest' => array(
			'yes'   => 'Yes',
			'no'    => 'No',
			'maybe' => 'Maybe',
		),
	);
}

add_shortcode( 'jtc_contact_form', 'jtc_render_lead_form' );

function jtc_render_lead_form() {
	static $n = 0;
	++$n;
	$o      = jtc_lead_options();
	$id     = 'jtc-lead-' . $n;
	$status = isset( $_GET['inquiry'] ) ? sanitize_key( wp_unslash( $_GET['inquiry'] ) ) : '';
	ob_start();
	?>
	<div class="jtc-lead" id="contact-form">
	<?php if ( 'sent' === $status ) : ?>
		<div class="jtc-lead-msg ok" role="status"><strong>Thanks! We got your message.</strong> We'll be in touch within one business day. Need us sooner? Call <a href="tel:+14088253707">(408) 825-3707</a>.</div>
	<?php elseif ( 'error' === $status ) : ?>
		<div class="jtc-lead-msg err" role="alert">Something went wrong sending your message. Please call <a href="tel:+14088253707">(408) 825-3707</a> or email <a href="mailto:jacob@jtcollective.net">jacob@jtcollective.net</a>.</div>
	<?php endif; ?>
	<form class="jtc-lead-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="jtc_lead">
		<input type="hidden" name="page_url" value="">
		<input type="hidden" name="page_title" value="">
		<input type="hidden" name="utm" value="">
		<input type="hidden" name="ts" value="<?php echo esc_attr( time() ); ?>">
		<div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></div>

		<div class="f2">
			<label>First name <input type="text" name="firstname" autocomplete="given-name" required></label>
			<label>Last name <input type="text" name="lastname" autocomplete="family-name"></label>
		</div>
		<div class="f2">
			<label>Email* <input type="email" name="email" autocomplete="email" required></label>
			<label>Phone <input type="tel" name="phone" autocomplete="tel"></label>
		</div>

		<fieldset>
			<legend>Which models interest you?</legend>
			<div class="checks">
			<?php foreach ( $o['jtc_model_interest'] as $k => $label ) : ?>
				<label class="check"><input type="checkbox" name="jtc_model_interest[]" value="<?php echo esc_attr( $k ); ?>"> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="f2">
			<?php jtc_select( 'jtc_intended_use', 'How will you use it?', $o['jtc_intended_use'] ); ?>
			<label>Where would it go? <input type="text" name="jtc_placement_location" placeholder="City or county"></label>
		</div>
		<div class="f3">
			<?php jtc_select( 'jtc_timeline', 'Timeline', $o['jtc_timeline'] ); ?>
			<?php jtc_select( 'jtc_budget', 'Budget', $o['jtc_budget'] ); ?>
			<?php jtc_select( 'jtc_financing_interest', 'Interested in financing?', $o['jtc_financing_interest'] ); ?>
		</div>
		<label>Message <textarea name="message" rows="4"></textarea></label>
		<p><button type="submit" class="btn">Send</button></p>
	</form>
	</div>
	<?php
	return ob_get_clean();
}

function jtc_select( $name, $label, $choices ) {
	echo '<label>' . esc_html( $label ) . ' <select name="' . esc_attr( $name ) . '"><option value="">Select…</option>';
	foreach ( $choices as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
	}
	echo '</select></label>';
}

/** Fill hidden page/UTM fields in the browser (works with full-page caching, unlike PHP). */
add_action(
	'wp_footer',
	function () {
		?>
<script>
(function () {
	var keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];
	var q = new URLSearchParams(location.search), saved = {};
	try { saved = JSON.parse(sessionStorage.getItem('jtc_utm') || '{}'); } catch (e) {}
	keys.forEach(function (k) { if (q.get(k)) saved[k] = q.get(k); });
	if (!saved.referrer && document.referrer && document.referrer.indexOf(location.host) === -1) saved.referrer = document.referrer;
	try { sessionStorage.setItem('jtc_utm', JSON.stringify(saved)); } catch (e) {}
	document.querySelectorAll('.jtc-lead-form').forEach(function (f) {
		f.page_url.value = location.href.split('?')[0];
		f.page_title.value = document.title;
		f.utm.value = Object.keys(saved).map(function (k) { return k + '=' + saved[k]; }).join('; ');
		f.addEventListener('submit', function () {
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({ event: 'generate_lead', form_page: location.pathname });
		});
	});
})();
</script>
		<?php
	}
);

add_action( 'admin_post_nopriv_jtc_lead', 'jtc_handle_lead' );
add_action( 'admin_post_jtc_lead', 'jtc_handle_lead' );

function jtc_handle_lead() {
	$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- public form; spam handled below.
	$back = ! empty( $p['page_url'] ) ? esc_url_raw( $p['page_url'] ) : wp_get_referer();
	$back = $back && wp_validate_redirect( $back, false ) ? $back : home_url( '/contact-us' );

	// Spam: honeypot filled, or submitted faster than a human could.
	$too_fast = isset( $p['ts'] ) && ( time() - (int) $p['ts'] ) < 3;
	if ( ! empty( $p['company_website'] ) || $too_fast ) {
		wp_safe_redirect( add_query_arg( 'inquiry', 'sent', $back ) . '#contact-form' );
		exit;
	}

	$email = sanitize_email( $p['email'] ?? '' );
	if ( ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'inquiry', 'error', $back ) . '#contact-form' );
		exit;
	}

	$o     = jtc_lead_options();
	$props = array(
		'email'                  => $email,
		'firstname'              => sanitize_text_field( $p['firstname'] ?? '' ),
		'lastname'               => sanitize_text_field( $p['lastname'] ?? '' ),
		'phone'                  => sanitize_text_field( $p['phone'] ?? '' ),
		'jtc_placement_location' => sanitize_text_field( $p['jtc_placement_location'] ?? '' ),
	);
	$models = array_values( array_intersect( (array) ( $p['jtc_model_interest'] ?? array() ), array_keys( $o['jtc_model_interest'] ) ) );
	if ( $models ) {
		$props['jtc_model_interest'] = implode( ';', $models );
	}
	foreach ( array( 'jtc_intended_use', 'jtc_timeline', 'jtc_budget', 'jtc_financing_interest' ) as $k ) {
		if ( isset( $p[ $k ], $o[ $k ][ $p[ $k ] ] ) ) {
			$props[ $k ] = $p[ $k ];
		}
	}
	$props   = array_filter( $props, 'strlen' );
	$message = sanitize_textarea_field( $p['message'] ?? '' );
	$context = array(
		'page'  => esc_url_raw( $p['page_url'] ?? '' ),
		'title' => sanitize_text_field( $p['page_title'] ?? '' ),
		'utm'   => sanitize_text_field( $p['utm'] ?? '' ),
	);

	$ok = jtc_send_to_hubspot( $props, $message, $context );
	jtc_email_lead( $props, $message, $context, $ok );

	wp_safe_redirect( add_query_arg( 'inquiry', 'sent', $back ) . '#contact-form' );
	exit;
}

/** @return bool True if HubSpot accepted the contact. */
function jtc_send_to_hubspot( array $props, $message, array $context ) {
	if ( ! defined( 'JTC_HUBSPOT_TOKEN' ) || ! JTC_HUBSPOT_TOKEN ) {
		return false;
	}
	$api  = defined( 'JTC_HUBSPOT_API' ) ? JTC_HUBSPOT_API : 'https://api.hubapi.com';
	$args = array(
		'timeout' => 15,
		'headers' => array(
			'Authorization' => 'Bearer ' . JTC_HUBSPOT_TOKEN,
			'Content-Type'  => 'application/json',
		),
	);

	// Upsert by email (creates the contact, or updates the existing one).
	$create_props = $props + array( 'lifecyclestage' => 'lead' );
	$res          = wp_remote_post(
		$api . '/crm/v3/objects/contacts/batch/upsert',
		$args + array(
			'body' => wp_json_encode(
				array(
					'inputs' => array(
						array(
							'idProperty' => 'email',
							'id'         => $props['email'],
							'properties' => $create_props,
						),
					),
				)
			),
		)
	);
	$code = wp_remote_retrieve_response_code( $res );
	if ( is_wp_error( $res ) || $code >= 300 ) {
		// lifecyclestage can't move backwards (e.g. existing customer); retry without it.
		$res  = wp_remote_post(
			$api . '/crm/v3/objects/contacts/batch/upsert',
			$args + array( 'body' => wp_json_encode( array( 'inputs' => array( array( 'idProperty' => 'email', 'id' => $props['email'], 'properties' => $props ) ) ) ) )
		);
		$code = wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) || $code >= 300 ) {
			error_log( 'JTC lead: HubSpot upsert failed: ' . ( is_wp_error( $res ) ? $res->get_error_message() : $code . ' ' . wp_remote_retrieve_body( $res ) ) );
			return false;
		}
	}
	$body       = json_decode( wp_remote_retrieve_body( $res ), true );
	$contact_id = $body['results'][0]['id'] ?? null;

	// Note on the contact: message + where it came from.
	if ( $contact_id ) {
		$note = '<p><strong>Website inquiry</strong></p>'
			. ( $message ? '<p>' . nl2br( esc_html( $message ) ) . '</p>' : '' )
			. '<p>Page: ' . esc_html( $context['title'] ) . ' — ' . esc_html( $context['page'] ) . '</p>'
			. ( $context['utm'] ? '<p>Source: ' . esc_html( $context['utm'] ) . '</p>' : '' );
		$res = wp_remote_post(
			$api . '/crm/v3/objects/notes',
			$args + array(
				'body' => wp_json_encode(
					array(
						'properties'   => array(
							'hs_timestamp' => gmdate( 'c' ),
							'hs_note_body' => $note,
						),
						'associations' => array(
							array(
								'to'    => array( 'id' => $contact_id ),
								'types' => array( array( 'associationCategory' => 'HUBSPOT_DEFINED', 'associationTypeId' => 202 ) ),
							),
						),
					)
				),
			)
		);
		if ( is_wp_error( $res ) || wp_remote_retrieve_response_code( $res ) >= 300 ) {
			error_log( 'JTC lead: HubSpot note failed for contact ' . $contact_id );
		}
	}
	return true;
}

/** Email every lead (backup copy), flagged if HubSpot didn't take it. */
function jtc_email_lead( array $props, $message, array $context, $in_hubspot ) {
	$to    = defined( 'JTC_LEAD_EMAIL' ) ? JTC_LEAD_EMAIL : jtc_business()['email'];
	$o     = jtc_lead_options();
	$lines = array();
	foreach ( $props as $k => $v ) {
		if ( isset( $o[ $k ] ) ) {
			$v = implode( ', ', array_map( fn( $x ) => $o[ $k ][ $x ] ?? $x, explode( ';', $v ) ) );
		}
		$lines[] = ucwords( str_replace( array( 'jtc_', '_' ), array( '', ' ' ), $k ) ) . ': ' . $v;
	}
	$lines[] = '';
	$lines[] = 'Message: ' . $message;
	$lines[] = 'Page: ' . $context['title'] . ' ' . $context['page'];
	$lines[] = 'Source: ' . $context['utm'];
	$lines[] = '';
	$lines[] = $in_hubspot ? 'Saved to HubSpot.' : '*** NOT saved to HubSpot — add this lead manually. ***';
	$subject = ( $in_hubspot ? '' : '[ACTION NEEDED] ' ) . 'New website inquiry: ' . trim( ( $props['firstname'] ?? '' ) . ' ' . ( $props['lastname'] ?? '' ) );
	wp_mail( $to, $subject, implode( "\n", $lines ), array( 'Reply-To: ' . $props['email'] ) );
}
