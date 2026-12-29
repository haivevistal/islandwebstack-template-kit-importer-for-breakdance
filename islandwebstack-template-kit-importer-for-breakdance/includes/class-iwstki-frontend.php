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
 * Nothing is loaded until a kit has been imported. The kit stylesheet is a
 * local file in the uploads folder; the only outside file is the kit's Google
 * Fonts stylesheet, which can be turned off under Settings.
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
	 * Folder in uploads that holds the kit stylesheets.
	 *
	 * @return array { path, url }
	 */
	public static function dir() {
		$up = wp_upload_dir( null, false );
		return array(
			'path' => trailingslashit( $up['basedir'] ) . 'islandwebstack-template-kit-importer-for-breakdance',
			'url'  => trailingslashit( $up['baseurl'] ) . 'islandwebstack-template-kit-importer-for-breakdance',
		);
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
	 * Writes a kit stylesheet to the uploads folder.
	 *
	 * @param string $slug Kit slug.
	 * @param string $css  Stylesheet.
	 * @return string|WP_Error Path written.
	 */
	public static function write_css( $slug, $css ) {
		$d = self::dir();
		if ( ! wp_mkdir_p( $d['path'] ) ) {
			return new WP_Error( 'iwstki_dir', __( 'The uploads folder is not writable.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		global $wp_filesystem;
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return new WP_Error( 'iwstki_fs', __( 'WordPress could not open the uploads folder for writing.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		if ( ! IWSTKI_API::valid_slug( $slug ) ) {
			return new WP_Error( 'iwstki_slug', __( 'Unknown kit.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$index = $d['path'] . '/index.php';
		if ( ! $wp_filesystem->exists( $index ) ) {
			$wp_filesystem->put_contents( $index, "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
		}
		$file = $d['path'] . '/' . sanitize_file_name( $slug ) . '.css';
		if ( ! $wp_filesystem->put_contents( $file, $css, FS_CHMOD_FILE ) ) {
			return new WP_Error( 'iwstki_write', __( 'Could not write the kit stylesheet.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		return $file;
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
		$ver  = isset( $kit['cssVer'] ) ? (string) $kit['cssVer'] : IWSTKI_VERSION;
		$name = sanitize_file_name( $slug ) . '.css';
		$d    = self::dir();
		if ( file_exists( $d['path'] . '/' . $name ) ) {
			wp_enqueue_style( 'iwstki-kit', $d['url'] . '/' . $name, array(), $ver );
			return;
		}
		// A stylesheet an earlier version of this plugin wrote and that could not be copied yet.
		$old = IWSTKI_Upgrade::legacy_css_url( $name );
		if ( '' !== $old ) {
			wp_enqueue_style( 'iwstki-kit', $old, array(), $ver );
			return;
		}
		$inline = (array) get_option( 'iwstki_inline_css', array() );
		if ( ! empty( $inline[ $slug ] ) ) {
			wp_register_style( 'iwstki-kit', false, array(), $ver );
			wp_enqueue_style( 'iwstki-kit' );
			wp_add_inline_style( 'iwstki-kit', (string) $inline[ $slug ] );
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
