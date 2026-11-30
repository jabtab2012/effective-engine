<?php
/**
 * JT Collective theme setup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Business details used in the header, footer and schema.
 * Keep in sync with website/CLAUDE.md.
 */
function jtc_business() {
	return array(
		'name'      => 'JT Collective',
		'phone'     => '(408) 825-3707',
		'phone_raw' => '+14088253707',
		'email'     => 'jacob@jtcollective.net',
		'street'    => '1433 Menlo Avenue Ste 102',
		'city'      => 'Clovis',
		'region'    => 'CA',
		'zip'       => '93611',
		'hours'     => 'Mon–Fri 8am–4pm',
		'licenses'  => 'CSLB #1164730 · CA DMV Dealer #49299 · Manufacturer #47278',
		'social'    => array(
			'Facebook'  => 'https://www.facebook.com/profile.php?id=100092207135679',
			'Instagram' => 'https://www.instagram.com/jt_collective',
			'Yelp'      => 'https://www.yelp.com/biz/jt-collective-tiny-homes-clovis-3',
			'YouTube'   => 'https://www.youtube.com/@JTCollective',
		),
	);
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 128, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		register_nav_menus(
			array(
				'primary' => __( 'Primary menu', 'jtcollective' ),
				'footer'  => __( 'Footer menu', 'jtcollective' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'jtc-fonts', 'https://fonts.googleapis.com/css2?family=Fjalla+One&family=Source+Sans+3:wght@400;600;700&display=swap', array(), null );
		wp_enqueue_style( 'jtc-style', get_stylesheet_uri(), array( 'jtc-fonts' ), wp_get_theme()->get( 'Version' ) );
		wp_enqueue_script( 'jtc-nav', get_template_directory_uri() . '/nav.js', array(), wp_get_theme()->get( 'Version' ), array( 'strategy' => 'defer' ) );
	}
);

/**
 * The page whose SEO meta applies to the current view (singular pages, or the blog index page).
 */
function jtc_seo_source_id() {
	if ( is_singular() ) {
		return get_queried_object_id();
	}
	if ( is_home() && get_option( 'page_for_posts' ) ) {
		return (int) get_option( 'page_for_posts' );
	}
	return 0;
}

/**
 * Exact <title> carried over from GoDaddy, stored per page/post in the `_jtc_title` meta.
 * An SEO plugin (Rank Math / Yoast) will take over this job later; the importer writes the same
 * values into both so nothing changes when the plugin is switched on.
 */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$id     = jtc_seo_source_id();
		$custom = $id ? get_post_meta( $id, '_jtc_title', true ) : '';
		return $custom ? esc_html( $custom ) : $title;
	}
);

add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return; // The SEO plugin outputs description/OG tags.
		}
		$id   = jtc_seo_source_id();
		$desc = $id ? get_post_meta( $id, '_jtc_description', true ) : '';
		if ( $desc ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
		}
	},
	1
);

/**
 * [jtc_contact_form] marks where the GoDaddy contact form was.
 * Replace the output with the HubSpot form embed once the form is built (see CLAUDE.md §6).
 */
add_shortcode(
	'jtc_contact_form',
	function () {
		$b = jtc_business();
		return '<div class="jtc-contact-form" data-todo="hubspot-form"><p><strong>Contact Us</strong></p>'
			. '<p>Call <a href="tel:' . esc_attr( $b['phone_raw'] ) . '">' . esc_html( $b['phone'] ) . '</a> or email '
			. '<a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a>.</p></div>';
	}
);

/**
 * Structured data: LocalBusiness on the home page, FAQPage wherever the content has FAQ accordions.
 * Skipped if an SEO plugin is active (it outputs its own schema).
 */
add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return;
		}
		$graph = array();
		if ( is_front_page() ) {
			$b       = jtc_business();
			$graph[] = array(
				'@type'                     => 'HomeAndConstructionBusiness',
				'@id'                       => home_url( '/#business' ),
				'name'                      => $b['name'],
				'url'                       => home_url( '/' ),
				'telephone'                 => $b['phone'],
				'email'                     => $b['email'],
				'address'                   => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $b['street'],
					'addressLocality' => $b['city'],
					'addressRegion'   => $b['region'],
					'postalCode'      => $b['zip'],
					'addressCountry'  => 'US',
				),
				'openingHoursSpecification' => array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
					'opens'     => '08:00',
					'closes'    => '16:00',
				),
				'areaServed'                => array( 'Fresno', 'Clovis', 'Madera', 'Central Valley, California' ),
				'sameAs'                    => array_values( $b['social'] ),
			);
		}
		if ( is_singular() ) {
			$content = get_post_field( 'post_content', get_queried_object_id() );
			if ( preg_match_all( '#<details class="faq"><summary>(.*?)</summary>(.*?)</details>#s', $content, $m, PREG_SET_ORDER ) ) {
				$q = array();
				foreach ( $m as $item ) {
					$q[] = array(
						'@type'          => 'Question',
						'name'           => wp_strip_all_tags( html_entity_decode( $item[1] ) ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => trim( wp_strip_all_tags( html_entity_decode( $item[2] ) ) ),
						),
					);
				}
				$graph[] = array( '@type' => 'FAQPage', 'mainEntity' => $q );
			}
		}
		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
	}
);
