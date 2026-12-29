<?php
/**
 * Kit importer.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imports a kit in small steps so each request stays short.
 *
 * Steps: start -> img:<file>... -> page:<slug>... -> header -> footer -> 404 -> finish
 *
 * A kit package is content only: HTML for pages and templates, CSS, a Google
 * Fonts stylesheet address, image file names and a menu. Script tags, inline
 * event handlers and embedded frames are removed before anything is saved.
 */
class IWSTKI_Importer {

	const JOB = 'iwstki_job';

	/** Collection name Breakdance files the kit's classes under. */
	const COLLECTION = 'IslandWebStack Template Kits';

	/** Image types the importer adds to the Media Library: extension => MIME type. */
	const IMAGE_TYPES = array(
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'gif'  => 'image/gif',
		'webp' => 'image/webp',
		'avif' => 'image/avif',
	);

	/** Most pages a package may hold. */
	const MAX_PAGES = 60;

	/** Most images a package may hold. */
	const MAX_IMAGES = 400;

	/** Largest piece of HTML (one page, header, footer or 404), in bytes. */
	const MAX_HTML_BYTES = 1048576;

	/** Largest kit stylesheet, in bytes. */
	const MAX_CSS_BYTES = 2097152;

	/** Largest image download, in bytes. */
	const MAX_IMAGE_BYTES = 10485760;

	/**
	 * Collection name for the kit's classes. Sites that imported kits with the
	 * plugin's earlier name keep their earlier collection, so re-imports reuse it.
	 *
	 * @return string
	 */
	public static function collection() {
		$name = (string) get_option( 'iwstki_collection', '' );
		return '' !== $name ? $name : self::COLLECTION;
	}

	/**
	 * Import choices and their defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'pages'      => true,
			'templates'  => true,
			'front_page' => true,
			'menu'       => true,
			'update'     => true,
			'brand'      => true,
			'site'       => true,
		);
	}

	/**
	 * The import in progress, or null.
	 *
	 * @return array|null
	 */
	public static function job() {
		$job = get_option( self::JOB );
		return is_array( $job ) ? $job : null;
	}

	/**
	 * Saves the import in progress.
	 *
	 * @param array $job Job.
	 */
	private static function save( $job ) {
		update_option( self::JOB, $job, false );
	}

	/**
	 * Download the package and plan the steps.
	 *
	 * @param string $slug Kit slug or build code.
	 * @param array  $opts Import choices.
	 * @return array|WP_Error
	 */
	public static function start( $slug, $opts ) {
		if ( ! IWSTKI_Breakdance::converter_available() ) {
			return new WP_Error( 'iwstki_no_breakdance', IWSTKI_Breakdance::problem() );
		}
		if ( ! IWSTKI_API::valid_slug( $slug ) ) {
			return new WP_Error( 'iwstki_slug', __( 'That kit or build code is not valid.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$opts = array_intersect_key( wp_parse_args( array_map( 'boolval', (array) $opts ), self::defaults() ), self::defaults() );
		$pkg  = IWSTKI_API::package( $slug );
		if ( is_wp_error( $pkg ) ) {
			return $pkg;
		}
		$pkg = self::check_package( $pkg, $slug );
		if ( is_wp_error( $pkg ) ) {
			return $pkg;
		}

		$steps = array();
		foreach ( $pkg['images'] as $file ) {
			$steps[] = 'img:' . $file;
		}
		if ( $opts['pages'] ) {
			foreach ( $pkg['pages'] as $p ) {
				$steps[] = 'page:' . $p['slug'];
			}
		}
		if ( $opts['templates'] ) {
			$steps[] = 'header';
			$steps[] = 'footer';
			if ( ! empty( $pkg['notFound'] ) ) {
				$steps[] = '404';
			}
		}
		$steps[] = 'finish';

		$job = array(
			'slug'    => $pkg['slug'],
			'name'    => $pkg['name'],
			'opts'    => $opts,
			'pkg'     => $pkg,
			'images'  => array(),
			'pages'   => array(),
			'steps'   => $steps,
			'started' => time(),
			'user'    => get_current_user_id(),
			'brand'   => null,
		);

		// Customer details to swap in for the kit's demo business.
		$brand = $opts['brand'] ? IWSTKI_Brand::saved() : null;
		if ( IWSTKI_Brand::has_any( $brand ) ) {
			$job['brand'] = $brand;
		}

		// Create (or reuse) every page first so links between pages resolve.
		if ( $opts['pages'] ) {
			foreach ( $pkg['pages'] as $p ) {
				$id = self::page_post( $job, $p );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$job['pages'][ $p['slug'] ] = $id;
			}
		}
		self::save( $job );

		return array(
			'steps' => $steps,
			'kit'   => $pkg['name'],
		);
	}

	/**
	 * Checks and cleans a package before anything is saved.
	 *
	 * @param array  $pkg  Package from the library.
	 * @param string $slug The kit slug or build code that was asked for.
	 * @return array|WP_Error
	 */
	private static function check_package( $pkg, $slug ) {
		$bad = new WP_Error( 'iwstki_pkg', __( 'The kit package is incomplete.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		if ( ! is_array( $pkg ) || empty( $pkg['pages'] ) || ! is_array( $pkg['pages'] ) || empty( $pkg['slug'] ) || ! is_string( $pkg['slug'] ) || empty( $pkg['name'] ) || ! is_string( $pkg['name'] ) ) {
			return $bad;
		}
		// The package must be the kit or build that was asked for.
		if ( $pkg['slug'] !== $slug || ! IWSTKI_API::valid_slug( $pkg['slug'] ) ) {
			return new WP_Error( 'iwstki_pkg', __( 'The kit package has an invalid name.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		if ( count( $pkg['pages'] ) > self::MAX_PAGES || count( (array) ( $pkg['images'] ?? array() ) ) > self::MAX_IMAGES ) {
			return new WP_Error( 'iwstki_pkg', __( 'The kit package is larger than this plugin accepts.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}

		// Images come only from the library itself.
		$base = isset( $pkg['imageBase'] ) ? IWSTKI_API::store_link( $pkg['imageBase'] ) : '';
		if ( '' === $base || false !== strpos( $base, '?' ) || false !== strpos( $base, '#' ) ) {
			return new WP_Error( 'iwstki_pkg', __( 'The kit package points to images outside the template library.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$pkg['imageBase'] = trailingslashit( $base );
		$pkg['imagePath'] = ( isset( $pkg['imagePath'] ) && 'kit' === $pkg['imagePath'] ) ? 'kit' : '';

		$images = array();
		foreach ( (array) ( $pkg['images'] ?? array() ) as $file ) {
			if ( self::image_name_ok( $file ) ) {
				$images[] = $file;
			}
		}
		$pkg['images'] = array_values( array_unique( $images ) );

		$pages = array();
		foreach ( $pkg['pages'] as $p ) {
			if ( ! is_array( $p ) || empty( $p['slug'] ) || ! is_string( $p['slug'] ) || ! isset( $p['html'] ) || ! is_string( $p['html'] ) ) {
				continue;
			}
			$html = self::clean_html( $p['html'] );
			if ( is_wp_error( $html ) ) {
				return $html;
			}
			$page_slug = sanitize_title( $p['slug'] );
			if ( '' === $page_slug || isset( $pages[ $page_slug ] ) ) {
				continue;
			}
			$pages[ $page_slug ] = array(
				'slug'  => $page_slug,
				'title' => sanitize_text_field( is_string( $p['title'] ?? null ) ? $p['title'] : $p['slug'] ),
				'html'  => $html,
			);
		}
		if ( ! $pages ) {
			return $bad;
		}
		$pkg['pages']   = array_values( $pages );
		$pkg['name']    = sanitize_text_field( $pkg['name'] );
		$pkg['version'] = is_scalar( $pkg['version'] ?? null ) ? sanitize_text_field( (string) $pkg['version'] ) : '';
		foreach ( array( 'header', 'footer' ) as $part ) {
			$pkg[ $part ] = self::clean_html( is_string( $pkg[ $part ] ?? null ) ? $pkg[ $part ] : '' );
			if ( is_wp_error( $pkg[ $part ] ) ) {
				return $pkg[ $part ];
			}
		}
		$pkg['css'] = self::clean_css( is_string( $pkg['css'] ?? null ) ? $pkg['css'] : '' );
		if ( is_wp_error( $pkg['css'] ) ) {
			return $pkg['css'];
		}
		if ( ! empty( $pkg['notFound'] ) && is_array( $pkg['notFound'] ) && isset( $pkg['notFound']['html'] ) && is_string( $pkg['notFound']['html'] ) ) {
			$nf_html = self::clean_html( $pkg['notFound']['html'] );
			if ( is_wp_error( $nf_html ) ) {
				return $nf_html;
			}
			$pkg['notFound'] = array(
				'title' => sanitize_text_field( is_string( $pkg['notFound']['title'] ?? null ) ? $pkg['notFound']['title'] : __( 'Page not found', 'islandwebstack-template-kit-importer-for-breakdance' ) ),
				'html'  => $nf_html,
			);
		} else {
			$pkg['notFound'] = null;
		}
		$pkg['fontsUrl']  = IWSTKI_Frontend::fonts_url( $pkg['fontsUrl'] ?? '' );
		$pkg['frontPage'] = is_string( $pkg['frontPage'] ?? null ) ? sanitize_title( $pkg['frontPage'] ) : 'home';

		$menu = array();
		foreach ( (array) ( $pkg['menu'] ?? array() ) as $m ) {
			if ( is_array( $m ) && ! empty( $m['page'] ) && is_string( $m['page'] ) && isset( $m['label'] ) && is_scalar( $m['label'] ) ) {
				$menu[] = array(
					'page'  => sanitize_title( $m['page'] ),
					'label' => sanitize_text_field( (string) $m['label'] ),
				);
			}
		}
		$pkg['menu']  = array_slice( $menu, 0, self::MAX_PAGES );
		$pkg['brand'] = self::clean_demo( $pkg['brand'] ?? null );
		return $pkg;
	}

	/**
	 * Whether an image name from a package is safe to use: file.ext or kit/file.ext,
	 * plain characters only, an allowed image type.
	 *
	 * @param mixed $file Image name.
	 * @return bool
	 */
	private static function image_name_ok( $file ) {
		if ( ! is_string( $file ) || strlen( $file ) > 200 || false !== strpos( $file, '..' ) ) {
			return false;
		}
		$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		return (bool) preg_match( '#^([a-z0-9-]+/)?[A-Za-z0-9][A-Za-z0-9._-]*$#', $file ) && isset( self::IMAGE_TYPES[ $ext ] );
	}

	/**
	 * Keeps the package's demo business block to plain strings.
	 *
	 * @param mixed $brand Brand block from a package.
	 * @return array|null
	 */
	private static function clean_demo( $brand ) {
		if ( ! is_array( $brand ) ) {
			return null;
		}
		$out = array();
		foreach ( array( 'name', 'mark', 'tagline', 'blurb', 'phone', 'email', 'address', 'hours' ) as $k ) {
			if ( isset( $brand[ $k ] ) && is_scalar( $brand[ $k ] ) ) {
				$out[ $k ] = substr( (string) $brand[ $k ], 0, 500 );
			}
		}
		$out['short'] = array();
		foreach ( (array) ( $brand['short'] ?? array() ) as $short ) {
			if ( is_string( $short ) && '' !== $short && strlen( $short ) <= 100 ) {
				$out['short'][] = $short;
			}
		}
		return $out;
	}

	/**
	 * HTML elements and attributes kit HTML may contain. Everything else is removed
	 * by wp_kses(), which also drops event handler attributes and unsafe link protocols.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$common = array(
			'class'            => true,
			'id'               => true,
			'title'            => true,
			'role'             => true,
			'lang'             => true,
			'dir'              => true,
			'hidden'           => true,
			'tabindex'         => true,
			'style'            => true,
			'aria-hidden'      => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-describedby' => true,
			'aria-expanded'    => true,
			'aria-controls'    => true,
			'aria-current'     => true,
			'aria-live'        => true,
			'data-*'           => true,
		);
		$tags   = array(
			'a'          => array(
				'href'     => true,
				'target'   => true,
				'rel'      => true,
				'download' => true,
			),
			'img'        => array(
				'src'      => true,
				'alt'      => true,
				'width'    => true,
				'height'   => true,
				'loading'  => true,
				'decoding' => true,
				'sizes'    => true,
				'srcset'   => true,
			),
			'form'       => array(
				'action'     => true,
				'method'     => true,
				'novalidate' => true,
			),
			'input'      => array(
				'type'         => true,
				'name'         => true,
				'value'        => true,
				'placeholder'  => true,
				'required'     => true,
				'checked'      => true,
				'autocomplete' => true,
				'min'          => true,
				'max'          => true,
				'step'         => true,
			),
			'textarea'   => array(
				'name'        => true,
				'rows'        => true,
				'cols'        => true,
				'placeholder' => true,
				'required'    => true,
			),
			'select'     => array(
				'name'     => true,
				'required' => true,
			),
			'option'     => array(
				'value'    => true,
				'selected' => true,
			),
			'label'      => array( 'for' => true ),
			'button'     => array(
				'type' => true,
				'name' => true,
			),
			'details'    => array( 'open' => true ),
			'ol'         => array(
				'start'    => true,
				'reversed' => true,
			),
			'td'         => array(
				'colspan' => true,
				'rowspan' => true,
			),
			'th'         => array(
				'colspan' => true,
				'rowspan' => true,
				'scope'   => true,
			),
			'time'       => array( 'datetime' => true ),
			'blockquote' => array( 'cite' => true ),
			'svg'        => array(
				'viewbox'             => true,
				'xmlns'               => true,
				'width'               => true,
				'height'              => true,
				'fill'                => true,
				'stroke'              => true,
				'stroke-width'        => true,
				'focusable'           => true,
				'preserveaspectratio' => true,
			),
		);
		$plain  = array( 'abbr', 'address', 'article', 'aside', 'b', 'br', 'caption', 'cite', 'code', 'dd', 'del', 'div', 'dl', 'dt', 'em', 'fieldset', 'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'i', 'ins', 'kbd', 'legend', 'li', 'main', 'mark', 'nav', 'p', 'pre', 's', 'section', 'small', 'span', 'strong', 'sub', 'summary', 'sup', 'table', 'tbody', 'tfoot', 'thead', 'tr', 'u', 'ul' );
		foreach ( $plain as $tag ) {
			$tags[ $tag ] = array();
		}
		$shape = array(
			'fill'              => true,
			'fill-rule'         => true,
			'clip-rule'         => true,
			'fill-opacity'      => true,
			'stroke'            => true,
			'stroke-width'      => true,
			'stroke-linecap'    => true,
			'stroke-linejoin'   => true,
			'stroke-dasharray'  => true,
			'stroke-dashoffset' => true,
			'stroke-opacity'    => true,
			'opacity'           => true,
			'transform'         => true,
		);
		$svg   = array(
			'g'              => array(),
			'path'           => array( 'd' => true ),
			'circle'         => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
			'ellipse'        => array(
				'cx' => true,
				'cy' => true,
				'rx' => true,
				'ry' => true,
			),
			'rect'           => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'ry'     => true,
			),
			'line'           => array(
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			),
			'polyline'       => array( 'points' => true ),
			'polygon'        => array( 'points' => true ),
			'defs'           => array(),
			'lineargradient' => array(
				'x1'                => true,
				'y1'                => true,
				'x2'                => true,
				'y2'                => true,
				'gradientunits'     => true,
				'gradienttransform' => true,
			),
			'radialgradient' => array(
				'cx'                => true,
				'cy'                => true,
				'r'                 => true,
				'fx'                => true,
				'fy'                => true,
				'gradientunits'     => true,
				'gradienttransform' => true,
			),
			'stop'           => array(
				'offset'       => true,
				'stop-color'   => true,
				'stop-opacity' => true,
			),
		);
		foreach ( $svg as $tag => $attrs ) {
			$tags[ $tag ] = array_merge( $attrs, $shape );
		}
		$tags['svg'] = array_merge( $tags['svg'], $shape );
		foreach ( $tags as $tag => $attrs ) {
			$tags[ $tag ] = array_merge( $common, $attrs );
		}
		/**
		 * Filters the HTML elements and attributes kept in imported kit HTML.
		 *
		 * @param array $tags Allowed HTML in wp_kses() format.
		 */
		return (array) apply_filters( 'iwstki_allowed_html', $tags );
	}

	/**
	 * Cleans kit HTML so that nothing in it can run code: elements that run or embed
	 * content are removed together with what they hold, then wp_kses() keeps only the
	 * elements and attributes in allowed_html(), which removes inline event handlers and
	 * javascript:, data: and other unsafe link protocols, however they are written.
	 *
	 * @param mixed $html Kit HTML.
	 * @return string|WP_Error
	 */
	public static function clean_html( $html ) {
		$html = (string) $html;
		if ( strlen( $html ) > self::MAX_HTML_BYTES ) {
			return new WP_Error( 'iwstki_pkg', __( 'The kit package is larger than this plugin accepts.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		// Elements whose content must go too, not just the tags.
		$drop = 'script|style|iframe|object|embed|applet|frame|frameset|noscript|noembed|noframes|template|title|xmp|math';
		$html = (string) preg_replace( '#<(' . $drop . ')\b[^>]*>.*?</\1\s*>#is', '', $html );
		$html = (string) preg_replace( '#<!--.*?-->#s', '', $html );

		// {{page:slug}} and {{img:file}} tokens would read as unknown link protocols to wp_kses(),
		// so they are swapped for plain placeholders while it runs.
		$html = (string) preg_replace_callback(
			'/\{\{(page|img):([^}<>"\']{1,200})\}\}/',
			function ( $m ) {
				return 'iwstkitok-' . $m[1] . '-' . bin2hex( $m[2] ) . '-iwstkiend';
			},
			$html
		);
		$html = wp_kses( $html, self::allowed_html(), array( 'http', 'https', 'mailto', 'tel' ) );
		// Forms in kits are placeholders: they never send anywhere.
		$html = (string) preg_replace( '/(<form\b[^>]*?\saction=")[^"]*"/i', '$1#"', $html );
		// wp_kses() lowercases attribute names; SVG needs viewBox as written.
		$html = (string) preg_replace( '/(<svg\b[^>]*?\s)viewbox=/i', '$1viewBox=', $html );
		return (string) preg_replace_callback(
			'/iwstkitok-(page|img)-([0-9a-f]+)-iwstkiend/',
			function ( $m ) {
				$value = (string) hex2bin( $m[2] );
				$ok    = 'page' === $m[1] ? (bool) preg_match( '/^[a-z0-9-]+$/i', $value ) : self::image_name_ok( $value );
				return $ok ? '{{' . $m[1] . ':' . $value . '}}' : '';
			},
			$html
		);
	}

	/**
	 * Removes anything from kit CSS that would load outside files, run code or
	 * break out of a style tag.
	 *
	 * @param mixed $css Kit CSS.
	 * @return string|WP_Error
	 */
	public static function clean_css( $css ) {
		$css = (string) $css;
		if ( strlen( $css ) > self::MAX_CSS_BYTES ) {
			return new WP_Error( 'iwstki_pkg', __( 'The kit package is larger than this plugin accepts.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$css = wp_strip_all_tags( $css );
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		// CSS escapes can spell url( or @import past the checks below. Kit CSS never needs them.
		$css = (string) preg_replace( '/\\\\(?:[0-9a-fA-F]{1,6}\s?|.)?/s', '', $css );
		// @import, @namespace and at-rules written with escapes load or hide outside files.
		$css = (string) preg_replace( '#@(?:import|namespace|charset|[a-z-]*\\\\)[^;{}]*;?#i', '', $css );
		// Keep url() only for the kit's own {{img:}} tokens and plain relative paths.
		$css = (string) preg_replace_callback(
			'#\burl\(\s*(["\']?)(.*?)\1\s*\)#is',
			function ( $m ) {
				$v = trim( $m[2] );
				if ( preg_match( '/^\{\{img:(.+)\}\}$/', $v, $t ) && self::image_name_ok( $t[1] ) ) {
					return 'url("' . $v . '")';
				}
				if ( '' !== $v && ! preg_match( '#[\\\\:"\'()\s]|^/#', $v ) && false === strpos( $v, '..' ) ) {
					return 'url("' . $v . '")';
				}
				return 'none';
			},
			$css
		);
		// Old Internet Explorer and Firefox ways to run script from CSS.
		$css = (string) preg_replace( '#expression\s*\(|behavior\s*:|-moz-binding\s*:|javascript\s*:#i', '', $css );
		return str_replace( '</', '<\/', $css );
	}

	/**
	 * Run one step.
	 *
	 * @param string $step Step name.
	 * @return array|WP_Error { message }
	 */
	public static function run( $step ) {
		$job = self::job();
		if ( ! $job ) {
			return new WP_Error( 'iwstki_no_job', __( 'No import in progress. Start again.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$step = (string) $step;
		if ( empty( $job['steps'] ) || ! is_array( $job['steps'] ) || ! in_array( $step, $job['steps'], true ) ) {
			return new WP_Error( 'iwstki_step', __( 'Unknown import step.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}

		if ( 0 === strpos( $step, 'img:' ) ) {
			$res = self::image( $job, substr( $step, 4 ) );
		} elseif ( 0 === strpos( $step, 'page:' ) ) {
			$res = self::page( $job, substr( $step, 5 ) );
		} elseif ( 'header' === $step || 'footer' === $step ) {
			$res = self::part( $job, $step );
		} elseif ( '404' === $step ) {
			$res = self::not_found( $job );
		} else {
			$res = self::finish( $job );
		}
		if ( ! is_wp_error( $res ) && 'finish' !== $step ) {
			self::save( $job );
		}
		return $res;
	}

	/* ------------------------------------------------------------ helpers */

	/**
	 * Finds a post an earlier import of this kit made.
	 *
	 * @param string $post_type Post type.
	 * @param string $kit       Kit slug.
	 * @param string $key       Part key.
	 * @return int Post ID or 0.
	 */
	private static function find_post( $post_type, $kit, $key ) {
		$found = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs once per kit part during an admin import, never on the front end.
				'meta_query'     => array(
					array(
						'key'   => '_iwstki_kit',
						'value' => $kit,
					),
					array(
						'key'   => '_iwstki_part',
						'value' => $key,
					),
				),
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Creates or updates one of the kit's posts.
	 *
	 * @param array  $job       Job.
	 * @param string $post_type Post type.
	 * @param string $key       Part key.
	 * @param string $title     Title.
	 * @param array  $extra     Extra post fields.
	 * @return int|WP_Error
	 */
	private static function upsert( $job, $post_type, $key, $title, $extra = array() ) {
		$id   = $job['opts']['update'] ? self::find_post( $post_type, $job['slug'], $key ) : 0;
		$args = array_merge(
			array(
				'post_type'   => $post_type,
				'post_title'  => $title,
				'post_status' => 'publish',
			),
			$extra
		);
		if ( $id ) {
			$args['ID'] = $id;
			$res        = wp_update_post( wp_slash( $args ), true );
		} else {
			$res = wp_insert_post( wp_slash( $args ), true );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		update_post_meta( $res, '_iwstki_kit', $job['slug'] );
		update_post_meta( $res, '_iwstki_part', $key );
		update_post_meta( $res, '_iwstki_version', isset( $job['pkg']['version'] ) ? sanitize_text_field( $job['pkg']['version'] ) : '' );
		return (int) $res;
	}

	/**
	 * Creates or reuses a kit page.
	 *
	 * @param array $job Job.
	 * @param array $p   Page from the package.
	 * @return int|WP_Error
	 */
	private static function page_post( $job, $p ) {
		$extra = array();
		if ( 'home' !== $p['slug'] ) {
			$extra['post_name'] = sanitize_title( $p['slug'] );
		}
		return self::upsert( $job, 'page', 'page:' . $p['slug'], $p['title'], $extra );
	}

	/**
	 * A page from the package.
	 *
	 * @param array  $job  Job.
	 * @param string $slug Page slug.
	 * @return array|null
	 */
	private static function find_page_def( $job, $slug ) {
		foreach ( $job['pkg']['pages'] as $p ) {
			if ( $p['slug'] === $slug ) {
				return $p;
			}
		}
		return null;
	}

	/**
	 * The kit's demo business details as they appear in its HTML.
	 *
	 * @param array $job Job.
	 * @return array
	 */
	private static function demo( $job ) {
		if ( ! empty( $job['pkg']['brand'] ) && is_array( $job['pkg']['brand'] ) ) {
			return $job['pkg']['brand'];
		}
		// Older packages carry no brand block: the kit name is all we can swap.
		return array( 'name' => str_replace( array( '&', '<', '>', '"' ), array( '&amp;', '&lt;', '&gt;', '&quot;' ), (string) $job['name'] ) );
	}

	/**
	 * Swap the kit's demo business details for the customer's, then resolve tokens.
	 *
	 * @param string $html  Kit HTML.
	 * @param array  $job   Job.
	 * @param string $where page, header or footer.
	 * @return string
	 */
	private static function html( $html, $job, $where = 'page' ) {
		if ( ! empty( $job['brand'] ) ) {
			$html = IWSTKI_Brand::apply( (string) $html, self::demo( $job ), $job['brand'], $where );
		}
		return self::tokens( $html, $job );
	}

	/**
	 * Swap {{page:slug}} and {{img:file}} tokens for this site's own addresses.
	 *
	 * Images always point at the copies in this site's Media Library, so the
	 * front end never loads anything from the template library.
	 *
	 * @param string $html HTML or CSS.
	 * @param array  $job  Job.
	 * @return string
	 */
	public static function tokens( $html, $job ) {
		$html = preg_replace_callback(
			'/\{\{page:([a-z0-9\-]+)\}\}/i',
			function ( $m ) use ( $job ) {
				$slug = $m[1];
				if ( ! empty( $job['pages'][ $slug ] ) ) {
					if ( 'home' === $slug && $job['opts']['front_page'] ) {
						return esc_url( home_url( '/' ) );
					}
					return esc_url( get_permalink( $job['pages'][ $slug ] ) );
				}
				return 'home' === $slug ? esc_url( home_url( '/' ) ) : '#';
			},
			(string) $html
		);
		return (string) preg_replace_callback(
			'/\{\{img:([^}]+)\}\}/',
			function ( $m ) use ( $job ) {
				$file = $m[1];
				if ( ! empty( $job['images'][ $file ] ) ) {
					return esc_url( $job['images'][ $file ]['url'] );
				}
				return '';
			},
			$html
		);
	}

	/* -------------------------------------------------------------- steps */

	/**
	 * Custom builds name images kit/file, so a build shares images with its kits
	 * in the Media Library. Kits name them file.
	 *
	 * @param array  $job  Job.
	 * @param string $file Image name.
	 * @return bool
	 */
	private static function kit_path( $job, $file ) {
		return ! empty( $job['pkg']['imagePath'] ) && 'kit' === $job['pkg']['imagePath'] && preg_match( '#^[a-z0-9-]+/[^/]+$#', $file );
	}

	/**
	 * Stable source key of an image, shared by kits and builds.
	 *
	 * @param array  $job  Job.
	 * @param string $file Image name.
	 * @return string
	 */
	private static function image_src( $job, $file ) {
		return self::kit_path( $job, $file ) ? $file : $job['slug'] . '/' . $file;
	}

	/**
	 * Library address of an image.
	 *
	 * @param array  $job  Job.
	 * @param string $file Image name.
	 * @return string
	 */
	private static function image_url( $job, $file ) {
		if ( self::kit_path( $job, $file ) ) {
			list( $kit, $name ) = explode( '/', $file, 2 );
			return $job['pkg']['imageBase'] . rawurlencode( $kit ) . '/img/' . rawurlencode( $name );
		}
		return $job['pkg']['imageBase'] . rawurlencode( $file );
	}

	/**
	 * Downloads one image from the library to a temporary file and checks that it
	 * really is an image of the type its name says, within the size limit.
	 *
	 * Unlike download_url(), redirects are not followed, so the file can only come
	 * from the library's own host.
	 *
	 * @param string $url  Library address of the image.
	 * @param string $file Image name from the package.
	 * @return string|WP_Error Path of the temporary file.
	 */
	private static function download_image( $url, $file ) {
		if ( '' === IWSTKI_API::store_link( $url ) || ! self::image_name_ok( $file ) ) {
			return new WP_Error( 'iwstki_img_url', __( 'The image is not on the template library.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$tmp = wp_tempnam( basename( $file ) );
		if ( ! $tmp ) {
			return new WP_Error( 'iwstki_img_tmp', __( 'Could not create a temporary file.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$res  = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 60,
				'redirection'         => 0,
				'sslverify'           => true,
				'reject_unsafe_urls'  => true,
				'stream'              => true,
				'filename'            => $tmp,
				'limit_response_size' => self::MAX_IMAGE_BYTES,
				'user-agent'          => 'IslandWebStackTemplateKitImporterForBreakdance/' . IWSTKI_VERSION,
			)
		);
		$fail = null;
		if ( is_wp_error( $res ) ) {
			$fail = $res;
		} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			$fail = new WP_Error(
				'iwstki_img_http',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'HTTP %d', 'islandwebstack-template-kit-importer-for-breakdance' ),
					(int) wp_remote_retrieve_response_code( $res )
				)
			);
		} else {
			$size = (int) filesize( $tmp );
			$ext  = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			$mime = function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $tmp ) : false;
			if ( $size <= 0 || $size >= self::MAX_IMAGE_BYTES ) {
				$fail = new WP_Error( 'iwstki_img_size', __( 'The image is empty or too large.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
			} elseif ( self::IMAGE_TYPES[ $ext ] !== $mime ) {
				$fail = new WP_Error( 'iwstki_img_type', __( 'The file is not the image type its name says.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
			}
		}
		if ( $fail ) {
			wp_delete_file( $tmp );
			return $fail;
		}
		return $tmp;
	}

	/**
	 * Adds one image to the Media Library, or reuses an earlier copy.
	 *
	 * @param array  $job  Job.
	 * @param string $file Image name.
	 * @return array|WP_Error
	 */
	private static function image( &$job, $file ) {
		$src      = self::image_src( $job, $file );
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin-only import step; avoids downloading the same image twice.
				'meta_key'       => '_iwstki_src',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As above.
				'meta_value'     => $src,
			)
		);
		if ( $existing ) {
			$job['images'][ $file ] = array(
				'id'  => (int) $existing[0],
				'url' => wp_get_attachment_url( $existing[0] ),
			);
			return array(
				'message' => sprintf(
					/* translators: %s: image file name. */
					__( 'Image %s already in the Media Library', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$file
				),
			);
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = self::download_image( self::image_url( $job, $file ), $file );
		if ( is_wp_error( $tmp ) ) {
			return new WP_Error(
				'iwstki_img',
				sprintf(
					/* translators: 1: image file name, 2: error message. */
					__( 'Could not download %1$s: %2$s', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$file,
					$tmp->get_error_message()
				)
			);
		}
		$name = sanitize_file_name( str_replace( '/', '-', $src ) );
		$id   = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $tmp,
			),
			0,
			$job['name'] . ' ' . pathinfo( $file, PATHINFO_FILENAME )
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return $id;
		}
		update_post_meta( $id, '_iwstki_src', $src );
		update_post_meta( $id, '_iwstki_kit', $job['slug'] );
		$job['images'][ $file ] = array(
			'id'  => (int) $id,
			'url' => wp_get_attachment_url( $id ),
		);
		return array(
			'message' => sprintf(
				/* translators: %s: image file name. */
				__( 'Image %s added to the Media Library', 'islandwebstack-template-kit-importer-for-breakdance' ),
				$file
			),
		);
	}

	/**
	 * Builds one page with Breakdance elements.
	 *
	 * @param array  $job  Job.
	 * @param string $slug Page slug.
	 * @return array|WP_Error
	 */
	private static function page( &$job, $slug ) {
		$def = self::find_page_def( $job, $slug );
		$id  = isset( $job['pages'][ $slug ] ) ? $job['pages'][ $slug ] : 0;
		if ( ! $def || ! $id ) {
			return new WP_Error(
				'iwstki_page',
				sprintf(
					/* translators: %s: page slug. */
					__( 'Page %s is missing from the kit.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$slug
				)
			);
		}
		$html = '<div class="bdt-root">' . self::html( $def['html'], $job ) . '</div>';
		$res  = IWSTKI_Breakdance::import_html( $id, $html, self::collection() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array(
			'message' => sprintf(
				/* translators: %s: page title. */
				__( 'Page "%s" built with Breakdance elements', 'islandwebstack-template-kit-importer-for-breakdance' ),
				$def['title']
			),
			'link'    => get_permalink( $id ),
		);
	}

	/**
	 * Builds the header or footer template.
	 *
	 * @param array  $job   Job.
	 * @param string $which header or footer.
	 * @return array|WP_Error
	 */
	private static function part( &$job, $which ) {
		$post_type = 'header' === $which ? 'breakdance_header' : 'breakdance_footer';
		if ( ! post_type_exists( $post_type ) ) {
			return new WP_Error(
				'iwstki_pt',
				sprintf(
					/* translators: %s: header or footer. */
					__( 'Breakdance %s templates are not available on this site.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$which
				)
			);
		}
		$label = 'header' === $which ? __( 'Header', 'islandwebstack-template-kit-importer-for-breakdance' ) : __( 'Footer', 'islandwebstack-template-kit-importer-for-breakdance' );
		$title = $job['name'] . ' ' . $label;
		$id    = self::upsert( $job, $post_type, $which, $title );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$res = IWSTKI_Breakdance::import_html( $id, self::html( $job['pkg'][ $which ], $job, $which ), self::collection() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$note = '';
		$cond = IWSTKI_Breakdance::set_condition( $id, IWSTKI_Breakdance::find_type( array( 'everywhere' ), array( 'everywhere' ) ) );
		if ( is_wp_error( $cond ) ) {
			$note = ' ' . sprintf(
				/* translators: %s: error message. */
				__( '(set its display condition to Everywhere in Breakdance: %s)', 'islandwebstack-template-kit-importer-for-breakdance' ),
				$cond->get_error_message()
			);
		}
		return array(
			'message' => sprintf(
				/* translators: %s: template title. */
				__( '%s template created and shown everywhere', 'islandwebstack-template-kit-importer-for-breakdance' ),
				$title
			) . $note,
		);
	}

	/**
	 * Builds the 404 template, or a draft page when Breakdance has no 404 type.
	 *
	 * @param array $job Job.
	 * @return array|WP_Error
	 */
	private static function not_found( &$job ) {
		$def  = $job['pkg']['notFound'];
		$html = '<div class="bdt-root">' . self::html( $def['html'], $job ) . '</div>';
		$type = IWSTKI_Breakdance::find_type( array( '404', 'page-404', 'error-404', 'not-found' ), array( '404', 'not found' ) );

		if ( post_type_exists( 'breakdance_template' ) && $type ) {
			$id = self::upsert( $job, 'breakdance_template', '404', $job['name'] . ' 404' );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$res = IWSTKI_Breakdance::import_html( $id, $html, self::collection() );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$cond = IWSTKI_Breakdance::set_condition( $id, $type );
			if ( ! is_wp_error( $cond ) ) {
				return array( 'message' => __( '404 template created', 'islandwebstack-template-kit-importer-for-breakdance' ) );
			}
			return array(
				'message' => sprintf(
					/* translators: %s: error message. */
					__( '404 template created; set its condition to 404 in Breakdance (%s)', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$cond->get_error_message()
				),
			);
		}

		// No 404 template type: keep it as a draft page the user can wire up.
		$id = self::upsert( $job, 'page', '404', $def['title'], array( 'post_status' => 'draft' ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$res = IWSTKI_Breakdance::import_html( $id, $html, self::collection() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array( 'message' => __( '404 design saved as a draft page (no Breakdance 404 template type found)', 'islandwebstack-template-kit-importer-for-breakdance' ) );
	}

	/**
	 * Saves the kit styles, front page, menu and customer details, and ends the import.
	 *
	 * @param array $job Job.
	 * @return array
	 */
	private static function finish( $job ) {
		$msgs = array();

		$kits                 = (array) get_option( 'iwstki_kits', array() );
		$kits[ $job['slug'] ] = array(
			'name'     => $job['name'],
			'version'  => isset( $job['pkg']['version'] ) ? sanitize_text_field( $job['pkg']['version'] ) : '',
			'fontsUrl' => $job['pkg']['fontsUrl'],
			'imported' => time(),
			'cssVer'   => (string) time(),
		);

		$css    = self::tokens( (string) $job['pkg']['css'], $job ) . IWSTKI_Brand::css();
		$inline = (array) get_option( 'iwstki_inline_css', array() );
		$file   = IWSTKI_Frontend::write_css( $job['slug'], $css );
		if ( is_wp_error( $file ) ) {
			$inline[ $job['slug'] ] = $css;
			$msgs[]                 = __( 'Kit styles saved (inline, because the uploads folder is not writable)', 'islandwebstack-template-kit-importer-for-breakdance' );
		} else {
			unset( $inline[ $job['slug'] ] );
			$msgs[] = __( 'Kit styles and fonts loaded site-wide', 'islandwebstack-template-kit-importer-for-breakdance' );
		}
		update_option( 'iwstki_inline_css', $inline, false );
		update_option( 'iwstki_kits', $kits );
		update_option( 'iwstki_active_kit', $job['slug'] );

		if ( $job['opts']['pages'] && $job['opts']['front_page'] ) {
			$front = isset( $job['pkg']['frontPage'] ) ? sanitize_title( $job['pkg']['frontPage'] ) : 'home';
			if ( ! empty( $job['pages'][ $front ] ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $job['pages'][ $front ] );
				$msgs[] = __( 'Home page set as the front page', 'islandwebstack-template-kit-importer-for-breakdance' );
			}
		}

		if ( $job['opts']['pages'] && $job['opts']['menu'] && ! empty( $job['pkg']['menu'] ) ) {
			$msgs[] = self::menu( $job );
		}

		if ( ! empty( $job['brand'] ) ) {
			$msgs[] = __( 'Customer details applied', 'islandwebstack-template-kit-importer-for-breakdance' );
			if ( $job['opts']['site'] ) {
				$msgs[] = IWSTKI_Brand::apply_site( $job['brand'] );
			}
		}

		if ( function_exists( 'breakdance_clear_cache' ) ) {
			breakdance_clear_cache();
		}
		delete_option( self::JOB );

		$home = ! empty( $job['pages']['home'] ) ? get_permalink( $job['pages']['home'] ) : home_url( '/' );
		if ( $job['opts']['front_page'] ) {
			$home = home_url( '/' );
		}
		return array(
			'message' => implode( '. ', array_filter( $msgs ) ),
			'done'    => true,
			'view'    => $home,
		);
	}

	/**
	 * A menu an older version of the plugin made for this kit (same name, and every
	 * item is one of the kit's imported pages), tagged so later imports find it.
	 *
	 * @param string $name Menu name.
	 * @param string $kit  Kit slug.
	 * @return int Menu ID or 0.
	 */
	private static function legacy_menu( $name, $kit ) {
		$menu = wp_get_nav_menu_object( $name );
		if ( ! $menu ) {
			return 0;
		}
		$items = (array) wp_get_nav_menu_items( $menu->term_id );
		if ( ! $items ) {
			return 0;
		}
		foreach ( $items as $item ) {
			if ( 'post_type' !== $item->type || get_post_meta( (int) $item->object_id, '_iwstki_kit', true ) !== $kit ) {
				return 0;
			}
		}
		update_term_meta( $menu->term_id, '_iwstki_kit', $kit );
		return (int) $menu->term_id;
	}

	/**
	 * Creates the kit menu.
	 *
	 * @param array $job Job.
	 * @return string Log message.
	 */
	private static function menu( $job ) {
		$name = sprintf(
			/* translators: %s: kit name. */
			__( '%s Menu', 'islandwebstack-template-kit-importer-for-breakdance' ),
			$job['name']
		);
		// Only a menu an earlier import of this kit made is emptied and reused, never one the site owner made.
		$id    = 0;
		$found = get_terms(
			array(
				'taxonomy'   => 'nav_menu',
				'hide_empty' => false,
				'fields'     => 'ids',
				'number'     => 1,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs once at the end of an admin import.
				'meta_query' => array(
					array(
						'key'   => '_iwstki_kit',
						'value' => $job['slug'],
					),
				),
			)
		);
		if ( is_array( $found ) && $found ) {
			$id = (int) $found[0];
		}
		if ( ! $id ) {
			$id = self::legacy_menu( $name, $job['slug'] );
		}
		if ( ! $id ) {
			$try = $name;
			$n   = 2;
			while ( $n < 20 && wp_get_nav_menu_object( $try ) ) {
				$try = $name . ' ' . $n;
				++$n;
			}
			$id = wp_create_nav_menu( $try );
			if ( is_wp_error( $id ) ) {
				return $id->get_error_message();
			}
			$name = $try;
			update_term_meta( $id, '_iwstki_kit', $job['slug'] );
		}
		foreach ( (array) wp_get_nav_menu_items( $id ) as $item ) {
			wp_delete_post( $item->ID, true );
		}
		foreach ( $job['pkg']['menu'] as $i => $m ) {
			if ( empty( $job['pages'][ $m['page'] ] ) ) {
				continue;
			}
			wp_update_nav_menu_item(
				$id,
				0,
				array(
					'menu-item-title'     => $m['label'],
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $job['pages'][ $m['page'] ],
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $i + 1,
				)
			);
		}
		$locations = get_registered_nav_menus();
		if ( isset( $locations['primary'] ) ) {
			$set            = (array) get_theme_mod( 'nav_menu_locations', array() );
			$set['primary'] = $id;
			set_theme_mod( 'nav_menu_locations', $set );
			return sprintf(
				/* translators: %s: menu name. */
				__( 'Menu "%s" created and set as the primary menu', 'islandwebstack-template-kit-importer-for-breakdance' ),
				$name
			);
		}
		return sprintf(
			/* translators: %s: menu name. */
			__( 'Menu "%s" created', 'islandwebstack-template-kit-importer-for-breakdance' ),
			$name
		);
	}
}
