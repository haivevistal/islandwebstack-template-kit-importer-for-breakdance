<?php
/**
 * Carries settings over from the plugin's earlier names.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * This plugin was called "Premium Templates Importer for Breakdance" up to
 * version 1.0.2 and "BoholWeb Template Kit Importer for Breakdance" in 1.0.3
 * and 1.0.4, each in its own folder. WordPress treats a renamed plugin as a new
 * one, so it copies the earlier settings and license key, takes over the
 * records of kits imported earlier (so re-imports still update them) and saves
 * the styles of the kit in use in the database.
 *
 * Only once those styles are saved does it turn the earlier plugins off and mark
 * the carry-over as done. If they cannot be read, the earlier plugins
 * are left as they are so the site keeps its styling, a notice explains what
 * happened, and the copy is tried again on a later visit to the dashboard.
 */
class IWSTKI_Upgrade {

	/** Option that marks the carry-over as done. */
	const DONE = 'iwstki_carried_over';

	/** Transient set when the stylesheets could not be copied; holds back the next try. */
	const RETRY = 'iwstki_carry_retry';

	/** Option holding when the stylesheets last could not be copied. */
	const FAILED = 'iwstki_carry_failed';

	/** Minutes between tries when the stylesheets could not be copied. */
	const RETRY_MINUTES = 10;

	/**
	 * Every setting this plugin keeps under an option, and whether WordPress loads it on every page.
	 */
	const OPTIONS = array(
		'connected'   => false,
		'license_key' => false,
		'load_fonts'  => true,
		'brand'       => false,
		'kits'        => true,
		'active_kit'  => true,
		'inline_css'  => false,
	);

	/** Post meta keys (after the prefix) that mark what an import made. */
	const POST_META = array( 'kit', 'part', 'version', 'src' );

	/**
	 * The earlier plugins, newest first. A setting found under the newer one wins.
	 *
	 * Each has: the plugin as WordPress names it, its option and meta prefix, its
	 * uploads folder, and the Breakdance class collection its kits were filed under
	 * when it did not save one itself.
	 *
	 * @return array[]
	 */
	public static function sources() {
		return array(
			array(
				'plugin'     => 'boholweb-template-kit-importer-for-breakdance/boholweb-template-kit-importer-for-breakdance.php',
				'prefix'     => 'bwtki',
				'uploads'    => 'boholweb-template-kit-importer-for-breakdance',
				'collection' => 'BoholWeb Template Kits',
			),
			array(
				'plugin'     => 'premium-templates-importer-for-breakdance/premium-templates-importer-for-breakdance.php',
				'prefix'     => 'ptib',
				'uploads'    => 'premium-templates-importer-for-breakdance',
				'collection' => 'Premium Templates',
			),
		);
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_run' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Runs on activation.
	 */
	public static function activate() {
		self::maybe_run( true );
	}

	/**
	 * Earlier plugins that are still installed.
	 *
	 * @return array[]
	 */
	public static function installed_sources() {
		$found = array();
		foreach ( self::sources() as $src ) {
			if ( file_exists( WP_PLUGIN_DIR . '/' . $src['plugin'] ) ) {
				$found[] = $src;
			}
		}
		return $found;
	}

	/**
	 * Whether an earlier plugin is still active because the carry-over has not finished.
	 * Used on the front end, so it reads the active plugins list directly.
	 *
	 * @return bool
	 */
	public static function old_still_serving() {
		if ( get_option( self::DONE ) ) {
			return false;
		}
		$active = (array) get_option( 'active_plugins', array() );
		foreach ( self::sources() as $src ) {
			if ( in_array( $src['plugin'], $active, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the carry-over has been tried and is still waiting on the stylesheets.
	 *
	 * @return bool
	 */
	public static function pending() {
		return ! get_option( self::DONE ) && false !== get_option( self::FAILED );
	}

	/**
	 * Carries the earlier plugins' data over, once.
	 *
	 * Settings and records are copied first; both steps are safe to repeat. The
	 * earlier plugins are turned off and the carry-over marked done only after
	 * the styles of the kit in use are saved. Prints nothing.
	 *
	 * @param bool $activating True while the plugin is being activated.
	 */
	public static function maybe_run( $activating = false ) {
		if ( get_option( self::DONE ) ) {
			return;
		}
		$sources = array();
		foreach ( self::sources() as $src ) {
			if ( self::has_data( $src ) ) {
				$sources[] = $src;
			}
		}
		if ( empty( $sources ) ) {
			update_option( self::DONE, 'none', false );
			delete_option( self::FAILED );
			return;
		}
		if ( ! $activating && ! current_user_can( 'activate_plugins' ) ) {
			return; // An administrator's next visit to the dashboard does it.
		}
		if ( ! $activating && get_transient( self::RETRY ) ) {
			return; // The last try could not copy the stylesheets; wait before trying again.
		}

		foreach ( $sources as $src ) {
			self::copy_options( $src );
		}
		self::copy_collection( $sources );
		foreach ( $sources as $src ) {
			self::move_meta( $src );
		}
		self::flush_meta_cache();

		$copied = true;
		foreach ( $sources as $src ) {
			if ( ! self::copy_styles( $src ) ) {
				$copied = false;
			}
		}
		if ( ! $copied ) {
			// Leave the earlier plugins running so the site keeps its kit styles, and try again later.
			update_option( self::FAILED, time(), false );
			set_transient( self::RETRY, 1, self::RETRY_MINUTES * MINUTE_IN_SECONDS );
			return;
		}

		foreach ( self::sources() as $src ) {
			if ( is_plugin_active( $src['plugin'] ) ) {
				deactivate_plugins( $src['plugin'], true );
			}
			foreach ( array( 'catalog', 'license', 'builds' ) as $cache ) {
				delete_transient( $src['prefix'] . '_' . $cache );
			}
		}
		delete_transient( self::RETRY );
		delete_option( self::FAILED );

		update_option( self::DONE, IWSTKI_VERSION, false );
	}

	/**
	 * Whether an earlier plugin left anything to carry over.
	 *
	 * @param array $src Earlier plugin.
	 * @return bool
	 */
	private static function has_data( $src ) {
		foreach ( array_keys( self::OPTIONS ) as $name ) {
			if ( false !== get_option( $src['prefix'] . '_' . $name ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Copies an earlier plugin's options. Options this plugin already has are kept,
	 * so the newer earlier plugin, copied first, wins.
	 *
	 * @param array $src Earlier plugin.
	 */
	private static function copy_options( $src ) {
		$missing = new stdClass();
		foreach ( self::OPTIONS as $name => $autoload ) {
			$value = get_option( $src['prefix'] . '_' . $name, $missing );
			if ( $value === $missing || false !== get_option( 'iwstki_' . $name ) ) {
				continue;
			}
			add_option( 'iwstki_' . $name, $value, '', $autoload ? 'yes' : 'no' );
		}
	}

	/**
	 * Keeps the Breakdance class collection that earlier imports used, so
	 * re-imports do not make Breakdance keep a second set of the same classes.
	 *
	 * @param array[] $sources Earlier plugins with data, newest first.
	 */
	private static function copy_collection( $sources ) {
		if ( false !== get_option( 'iwstki_collection' ) ) {
			return;
		}
		foreach ( $sources as $src ) {
			$saved = get_option( $src['prefix'] . '_collection' );
			if ( is_string( $saved ) && '' !== $saved ) {
				add_option( 'iwstki_collection', $saved, '', 'no' );
				return;
			}
			$kits = get_option( $src['prefix'] . '_kits' );
			if ( ! empty( $kits ) ) {
				add_option( 'iwstki_collection', $src['collection'], '', 'no' );
				return;
			}
		}
	}

	/**
	 * Renames the meta keys that mark what earlier imports made, so re-importing
	 * a kit updates those pages, templates, images and menus instead of copying them.
	 *
	 * @param array $src Earlier plugin.
	 */
	private static function move_meta( $src ) {
		global $wpdb;
		$p = $src['prefix'];
		// One-off renames of this plugin's own meta keys; WordPress has no API that renames a key.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		foreach ( self::POST_META as $key ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => '_iwstki_' . $key ), array( 'meta_key' => '_' . $p . '_' . $key ) );
		}
		$wpdb->update( $wpdb->termmeta, array( 'meta_key' => '_iwstki_kit' ), array( 'meta_key' => '_' . $p . '_kit' ) );
		$wpdb->update( $wpdb->usermeta, array( 'meta_key' => 'iwstki_hide_breakdance_notice' ), array( 'meta_key' => $p . '_hide_breakdance_notice' ) );
		$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => $p . '_notice' ) );
		// phpcs:enable
	}

	/**
	 * Clears cached meta after the renames.
	 */
	private static function flush_meta_cache() {
		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			foreach ( array( 'post_meta', 'term_meta', 'user_meta' ) as $group ) {
				wp_cache_flush_group( $group );
			}
		} else {
			wp_cache_flush();
		}
	}

	/**
	 * An earlier plugin's stylesheet folder in uploads.
	 *
	 * @param array $src Earlier plugin.
	 * @return string Path.
	 */
	public static function old_dir( $src ) {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . $src['uploads'];
	}

	/**
	 * Takes the styles of the kit in use over into the database, then removes the
	 * earlier plugin's stylesheet folder.
	 *
	 * @param array $src Earlier plugin.
	 * @return bool False when the styles are in a file that cannot be read.
	 */
	private static function copy_styles( $src ) {
		$old    = self::old_dir( $src );
		$active = IWSTKI_Frontend::active();
		if ( $active && '' === IWSTKI_Frontend::css( $active[0] ) && '' !== IWSTKI_Frontend::old_file( $active[0] ) ) {
			return false;
		}
		if ( is_dir( $old ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( WP_Filesystem() ) {
				global $wp_filesystem;
				$wp_filesystem->rmdir( $old, true );
			}
		}
		return true;
	}

	/**
	 * Whether the current screen is the Plugins screen or one of this plugin's.
	 *
	 * @return bool
	 */
	private static function notice_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && ( 'plugins' === $screen->id || false !== strpos( (string) $screen->id, 'iwstki' ) );
	}

	/**
	 * Says how the carry-over went: done (the earlier plugin can be deleted) or
	 * waiting because the stylesheets could not be copied yet.
	 */
	public static function notice() {
		if ( ! current_user_can( 'activate_plugins' ) || ! self::notice_screen() ) {
			return;
		}
		if ( self::pending() ) {
			?>
			<div class="notice notice-warning">
				<p>
					<?php esc_html_e( 'IslandWebStack Template Kit Importer for Breakdance could not read the kit styles of its earlier version (BoholWeb Template Kit Importer for Breakdance or Premium Templates Importer for Breakdance), so the earlier plugin was left as it is and your site keeps its styling. Please check that the files in the wp-content/uploads folder can be read. This is tried again automatically on a later visit to the dashboard.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>
				</p>
			</div>
			<?php
			return;
		}
		if ( ! current_user_can( 'delete_plugins' ) || ! self::installed_sources() ) {
			return;
		}
		$done = get_option( self::DONE );
		if ( ! $done || 'none' === $done ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p>
				<?php esc_html_e( 'IslandWebStack Template Kit Importer for Breakdance is the new name of BoholWeb Template Kit Importer for Breakdance (earlier Premium Templates Importer for Breakdance). Your settings, license key, imported kits and kit styles carried over, and the earlier plugin was turned off. You can delete it from the Plugins screen.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>
			</p>
		</div>
		<?php
	}
}
