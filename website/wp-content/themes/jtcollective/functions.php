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
 * Exact <title> carried over from GoDaddy, stored per page/post in the `_jtc_title` meta.
 * An SEO plugin (Rank Math / Yoast) will take over this job later; the importer writes the same
 * values into both so nothing changes when the plugin is switched on.
 */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), '_jtc_title', true );
			if ( $custom ) {
				return $custom;
			}
		}
		return $title;
	}
);

add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return; // The SEO plugin outputs description/OG tags.
		}
		if ( ! is_singular() ) {
			return;
		}
		$desc = get_post_meta( get_queried_object_id(), '_jtc_description', true );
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
