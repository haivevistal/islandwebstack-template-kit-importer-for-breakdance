<?php
/**
 * Front-end styles for the imported kit.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the active kit's styles and fonts on the site and in the Breakdance builder.
 *
 * Nothing is loaded until a kit has been imported. The kit styles are kept in
 * the database and printed in the page; the only outside file is the kit's
 * Google Fonts stylesheet, which can be turned off under Settings.
 */
class IWSTKI_Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 5 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Folder in uploads where versions up to 1.0.6 kept the kit stylesheets. Nothing is written there any more.
	 *
	 * @return string Path.
	 */
	public static function dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'islandwebstack-template-kit-importer-for-breakdance';
	}

	/**
	 * Whether the kit's Google Fonts stylesheet should load on the site.
	 *
	 * @return bool
	 */
	public static function fonts_enabled() {
		return '1' === (string) get_option( 'iwstki_load_fonts', '1' );
	}

	/**
	 * Keeps a fonts address only when it is a Google Fonts stylesheet.
	 *
	 * @param mixed $url Address from a kit package.
	 * @return string The address, or ''.
	 */
	public static function fonts_url( $url ) {
		$url = is_string( $url ) ? trim( $url ) : '';
		if ( '' === $url ) {
			return '';
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$sch  = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		return ( 'https' === $sch && 'fonts.googleapis.com' === $host ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Saves the styles of the kit that is in use. They are kept in the database,
	 * never as a file. Only one kit's styles load at a time, so only those are kept.
	 *
	 * @param string $slug Kit slug.
	 * @param string $css  Styles, already cleaned by IWSTKI_Importer::clean_css().
	 */
	public static function save_css( $slug, $css ) {
		update_option( 'iwstki_inline_css', array( $slug => (string) $css ), false );
	}

	/**
	 * The saved styles of a kit.
	 *
	 * Versions up to 1.0.6 kept them as a file in the uploads folder. The first
	 * time such a kit is needed, its styles (cleaned when they were imported) are
	 * moved from that file to the database. The file itself is left in place, because a page
	 * cache may still link to it; deleting the plugin removes it.
	 *
	 * @param string $slug Kit slug.
	 * @return string Styles, or '' when there are none.
	 */
	public static function css( $slug ) {
		$saved = (array) get_option( 'iwstki_inline_css', array() );
		if ( ! empty( $saved[ $slug ] ) ) {
			return (string) $saved[ $slug ];
		}
		$file = self::old_file( $slug );
		if ( '' === $file ) {
			return '';
		}
		$css = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		$css = is_string( $css ) ? wp_strip_all_tags( $css ) : '';
		if ( '' !== $css ) {
			self::save_css( $slug, $css );
		}
		return $css;
	}

	/**
	 * Stylesheet file that version 1.0.6 or older, or the plugin under an earlier name, wrote for a kit.
	 *
	 * @param string $slug Kit slug.
	 * @return string Path, or ''.
	 */
	public static function old_file( $slug ) {
		if ( ! IWSTKI_API::valid_slug( $slug ) ) {
			return '';
		}
		$name = sanitize_file_name( $slug ) . '.css';
		$dirs = array( self::dir() );
		foreach ( IWSTKI_Upgrade::sources() as $src ) {
			$dirs[] = IWSTKI_Upgrade::old_dir( $src );
		}
		foreach ( $dirs as $dir ) {
			if ( is_file( $dir . '/' . $name ) ) {
				return $dir . '/' . $name;
			}
		}
		return '';
	}

	/**
	 * The active kit, as array( slug, details ), or null.
	 *
	 * @return array|null
	 */
	public static function active() {
		$slug = (string) get_option( 'iwstki_active_kit', '' );
		$kits = (array) get_option( 'iwstki_kits', array() );
		return ( '' !== $slug && isset( $kits[ $slug ] ) ) ? array( $slug, $kits[ $slug ] ) : null;
	}

	/**
	 * Enqueues the active kit's styles and fonts.
	 */
	public static function enqueue() {
		if ( IWSTKI_Upgrade::old_still_serving() ) {
			return; // The earlier version of this plugin still loads the kit styles until the carry-over finishes.
		}
		$active = self::active();
		if ( ! $active ) {
			return;
		}
		list( $slug, $kit ) = $active;
		$fonts              = self::fonts_url( $kit['fontsUrl'] ?? '' );
		if ( '' !== $fonts && self::fonts_enabled() ) {
			// The Google Fonts API rejects unknown query arguments, so no version is added.
			wp_enqueue_style( 'iwstki-fonts', $fonts, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
		$css = self::css( $slug );
		if ( '' !== $css ) {
			wp_register_style( 'iwstki-kit', false, array(), IWSTKI_VERSION );
			wp_enqueue_style( 'iwstki-kit' );
			// Nothing in the styles may close the style element.
			wp_add_inline_style( 'iwstki-kit', wp_strip_all_tags( $css ) );
		}
	}

	/**
	 * Adds the class the kit stylesheet keys its page defaults on.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( self::active() ) {
			$classes[] = 'bdt-kit';
		}
		return $classes;
	}
}
