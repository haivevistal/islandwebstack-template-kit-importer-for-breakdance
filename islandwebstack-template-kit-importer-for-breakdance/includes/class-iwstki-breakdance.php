<?php
/**
 * Breakdance 3 integration.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around the Breakdance 3 HTML-to-page converter and template conditions.
 */
class IWSTKI_Breakdance {

	/**
	 * Whether Breakdance is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return defined( '__BREAKDANCE_VERSION' ) || function_exists( 'breakdance_ability_html_to_page' ) || class_exists( 'Oxygen_Html_To_Page_Converter' );
	}

	/**
	 * Breakdance version, or ''.
	 *
	 * @return string
	 */
	public static function version() {
		return defined( '__BREAKDANCE_VERSION' ) ? (string) constant( '__BREAKDANCE_VERSION' ) : '';
	}

	/**
	 * True when HTML can be turned into editable Breakdance elements (Breakdance 3.0 or newer).
	 *
	 * @return bool
	 */
	public static function converter_available() {
		return function_exists( 'breakdance_ability_html_to_page' ) || class_exists( 'Oxygen_Html_To_Page_Converter' );
	}

	/**
	 * Plugin file of an installed Breakdance plugin (for example breakdance/plugin.php), or ''.
	 *
	 * @return string
	 */
	public static function installed_file() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( get_plugins() as $file => $data ) {
			$dir  = strtolower( dirname( $file ) );
			$name = strtolower( trim( (string) ( $data['Name'] ?? '' ) ) );
			if ( 'breakdance' === $dir || 'breakdance' === $name ) {
				return (string) $file;
			}
		}
		return '';
	}

	/**
	 * Where this site stands with Breakdance.
	 *
	 * @return string 'ready' (3.0 or newer, active), 'old' (active but older than 3.0),
	 *                'inactive' (installed, not active) or 'missing' (not installed).
	 */
	public static function status() {
		if ( self::converter_available() ) {
			return 'ready';
		}
		if ( self::active() ) {
			return 'old';
		}
		return '' !== self::installed_file() ? 'inactive' : 'missing';
	}

	/**
	 * Plain-text explanation of why kits can't be imported yet, or '' when they can.
	 *
	 * @return string
	 */
	public static function problem() {
		switch ( self::status() ) {
			case 'old':
				/* translators: %s: installed Breakdance version. */
				return sprintf( __( 'Breakdance %s is active, but importing kits needs Breakdance 3.0 or newer. Update Breakdance to import kits.', 'islandwebstack-template-kit-importer-for-breakdance' ), self::version() ? self::version() : __( '(unknown version)', 'islandwebstack-template-kit-importer-for-breakdance' ) );
			case 'inactive':
				return __( 'Breakdance is installed but not active. Activate Breakdance to import kits.', 'islandwebstack-template-kit-importer-for-breakdance' );
			case 'missing':
				return __( 'Breakdance is not installed. Install and activate Breakdance 3.0 or newer to import kits.', 'islandwebstack-template-kit-importer-for-breakdance' );
		}
		return '';
	}

	/**
	 * Prints problem() with the next step as a link: Activate when Breakdance is installed and the
	 * user may activate plugins, otherwise the Breakdance website. Breakdance is a commercial plugin
	 * that is not on WordPress.org, so it is never installed from here.
	 */
	public static function print_problem() {
		$status = self::status();
		if ( 'ready' === $status ) {
			return;
		}
		echo esc_html( self::problem() ) . ' ';
		$file = self::installed_file();
		if ( 'inactive' === $status && '' !== $file && current_user_can( 'activate_plugins' ) ) {
			$url = wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
			printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Activate Breakdance', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		} elseif ( 'old' === $status && current_user_can( 'update_plugins' ) ) {
			printf( '<a href="%s">%s</a>', esc_url( admin_url( 'plugins.php' ) ), esc_html__( 'Go to Plugins', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		} elseif ( 'missing' === $status ) {
			printf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( 'https://breakdance.com/' ), esc_html__( 'Get Breakdance', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
	}

	/**
	 * Post meta key Breakdance keeps its element tree in.
	 *
	 * @return string
	 */
	public static function data_meta_key() {
		$key = '_breakdance_data';
		if ( class_exists( 'BWBM_Converter' ) && is_callable( array( 'BWBM_Converter', 'meta_key' ) ) ) {
			$maybe = call_user_func( array( 'BWBM_Converter', 'meta_key' ) );
			if ( is_string( $maybe ) && '' !== $maybe ) {
				$key = $maybe;
			}
		}
		/**
		 * Filters the post meta key that holds Breakdance data.
		 *
		 * @param string $key Meta key.
		 */
		return (string) apply_filters( 'iwstki_breakdance_meta_key', $key );
	}

	/**
	 * The converter appends to the existing tree, so clear it first.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function reset_post( $post_id ) {
		delete_post_meta( $post_id, self::data_meta_key() );
		delete_post_meta( $post_id, '_breakdance_css_file_paths_cache' );
	}

	/**
	 * True when any Breakdance data meta exists on the post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function has_meta( $post_id ) {
		foreach ( array_keys( (array) get_post_meta( $post_id ) ) as $k ) {
			if ( 0 === strpos( $k, '_breakdance_data' ) || 0 === strpos( $k, 'breakdance_data' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Convert HTML into Breakdance elements on a post.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $html       Kit HTML.
	 * @param string $collection Name of the class collection Breakdance files the kit's classes under.
	 * @return true|WP_Error
	 */
	public static function import_html( $post_id, $html, $collection = 'IslandWebStack Template Kits' ) {
		if ( ! self::converter_available() ) {
			return new WP_Error( 'iwstki_no_converter', __( 'The Breakdance 3 HTML converter was not found. Update Breakdance to 3.0 or newer.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		self::reset_post( $post_id );
		try {
			if ( function_exists( 'breakdance_ability_html_to_page' ) ) {
				$res = breakdance_ability_html_to_page(
					array(
						'post_id'    => (int) $post_id,
						'html'       => $html,
						'parent_id'  => 1,
						'collection' => $collection,
					)
				);
			} else {
				if ( class_exists( 'Breakdance_Mcp_Warnings' ) && is_callable( array( 'Breakdance_Mcp_Warnings', 'reset' ) ) ) {
					call_user_func( array( 'Breakdance_Mcp_Warnings', 'reset' ) );
				}
				$converter = new Oxygen_Html_To_Page_Converter();
				$res       = $converter->run( (int) $post_id, $html, 1, null, $collection, 'Default' );
			}
		} catch ( \Throwable $e ) {
			return new WP_Error( 'iwstki_convert', $e->getMessage() );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( is_array( $res ) && isset( $res['success'] ) && ! $res['success'] ) {
			$msg = __( 'The converter reported an error.', 'islandwebstack-template-kit-importer-for-breakdance' );
			if ( isset( $res['error'] ) ) {
				$msg = $res['error'];
			} elseif ( isset( $res['message'] ) ) {
				$msg = $res['message'];
			}
			return new WP_Error( 'iwstki_convert', is_string( $msg ) ? $msg : wp_json_encode( $msg ) );
		}
		if ( '' === (string) get_post_meta( $post_id, self::data_meta_key(), true ) && ! self::has_meta( $post_id ) ) {
			return new WP_Error( 'iwstki_convert_empty', __( 'The converter ran but saved no Breakdance data.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		return true;
	}

	/**
	 * Every template type Breakdance knows about, flattened to slug => label.
	 *
	 * @return array
	 */
	public static function template_types() {
		if ( function_exists( 'bdox_run_action' ) ) {
			bdox_run_action( 'breakdance_register_template_types_and_conditions' );
		}
		if ( ! function_exists( 'breakdance_get_template_types' ) ) {
			return array();
		}
		$out = array();
		self::collect_types( breakdance_get_template_types(), $out );
		return $out;
	}

	/**
	 * Walks Breakdance's nested template type list.
	 *
	 * @param mixed $node Node.
	 * @param array $out  Collected slug => label.
	 */
	private static function collect_types( $node, &$out ) {
		if ( is_object( $node ) ) {
			$node = (array) $node;
		}
		if ( ! is_array( $node ) ) {
			return;
		}
		if ( isset( $node['slug'] ) && is_string( $node['slug'] ) ) {
			$label = $node['slug'];
			if ( isset( $node['label'] ) ) {
				$label = $node['label'];
			} elseif ( isset( $node['name'] ) ) {
				$label = $node['name'];
			}
			$out[ $node['slug'] ] = is_string( $label ) ? $label : $node['slug'];
		}
		foreach ( $node as $child ) {
			if ( is_array( $child ) || is_object( $child ) ) {
				self::collect_types( $child, $out );
			}
		}
	}

	/**
	 * Find a template type slug by exact slug first, then by a word in its slug or label.
	 *
	 * @param array $exact Exact slugs to try.
	 * @param array $words Words to look for.
	 * @return string
	 */
	public static function find_type( $exact, $words = array() ) {
		$types = self::template_types();
		foreach ( (array) $exact as $slug ) {
			if ( isset( $types[ $slug ] ) ) {
				return $slug;
			}
		}
		foreach ( $types as $slug => $label ) {
			foreach ( $words as $w ) {
				if ( false !== stripos( $slug, $w ) || false !== stripos( (string) $label, $w ) ) {
					return $slug;
				}
			}
		}
		return '';
	}

	/**
	 * Sets a template's display condition.
	 *
	 * @param int    $post_id   Template post ID.
	 * @param string $type_slug Template type.
	 * @return true|WP_Error
	 */
	public static function set_condition( $post_id, $type_slug ) {
		if ( ! function_exists( 'breakdance_ability_set_template_conditions' ) ) {
			return new WP_Error( 'iwstki_no_conditions', __( 'Breakdance template conditions are not available.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		if ( '' === $type_slug ) {
			return new WP_Error( 'iwstki_no_type', __( 'No matching Breakdance template type was found.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		try {
			$res = breakdance_ability_set_template_conditions(
				array(
					'post_id'       => (int) $post_id,
					'template_type' => $type_slug,
					'rule_groups'   => array(),
					'disabled'      => false,
					'priority'      => self::top_priority( $post_id, $type_slug ),
				)
			);
		} catch ( \Throwable $e ) {
			return new WP_Error( 'iwstki_condition', $e->getMessage() );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return true;
	}

	/**
	 * A priority one above every other active template of the same kind,
	 * so the kit's header, footer or 404 wins over older site-wide ones.
	 *
	 * @param int    $post_id   Template post ID.
	 * @param string $type_slug Template type.
	 * @return int
	 */
	public static function top_priority( $post_id, $type_slug ) {
		$base = function_exists( 'breakdance_get_default_priority_for_template_type' )
			? (int) breakdance_get_default_priority_for_template_type( $type_slug )
			: 1;
		$read = 'Breakdance\\Themeless\\getTemplateSettingsFromDatabase';
		if ( ! function_exists( $read ) ) {
			return $base + 1;
		}
		$others = get_posts(
			array(
				'post_type'      => get_post_type( $post_id ),
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$max    = $base;
		foreach ( $others as $id ) {
			if ( (int) $id === (int) $post_id ) {
				continue;
			}
			$set = call_user_func( $read, $id, false );
			if ( ! is_array( $set ) || ! empty( $set['disabled'] ) || ( $set['type'] ?? '' ) !== $type_slug ) {
				continue;
			}
			$max = max( $max, (int) ( $set['priority'] ?? 1 ) );
		}
		return $max + 1;
	}
}
