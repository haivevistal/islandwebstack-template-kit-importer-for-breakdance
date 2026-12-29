<?php
/**
 * Customer details.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customer details: the business a kit is being imported for.
 *
 * Saved under IslandWebStack Kits > Customer Details. During an import the kit's demo business
 * (name, logo mark, tagline, contact details, hours) is swapped for these, using the demo
 * values each kit package ships in `brand`. Blank fields keep the kit's demo content.
 */
class IWSTKI_Brand {

	const OPTION = 'iwstki_brand';

	/**
	 * Text fields: key => array( label, demo key in the package brand, help ).
	 *
	 * @return array
	 */
	public static function text_fields() {
		return array(
			'name'        => array( __( 'Business / site name', 'islandwebstack-template-kit-importer-for-breakdance' ), 'name', __( 'Replaces the kit name in the logo, copy, footer and copyright line.', 'islandwebstack-template-kit-importer-for-breakdance' ) ),
			'short'       => array( __( 'Short name', 'islandwebstack-template-kit-importer-for-breakdance' ), '', __( 'Used where the kit copy says just part of its name, such as "Why Northwind". Leave blank to use the full name.', 'islandwebstack-template-kit-importer-for-breakdance' ) ),
			'tagline'     => array( __( 'Tagline', 'islandwebstack-template-kit-importer-for-breakdance' ), 'tagline', '' ),
			'description' => array( __( 'Short description', 'islandwebstack-template-kit-importer-for-breakdance' ), 'blurb', __( 'One or two sentences about the business. Shown in the footer.', 'islandwebstack-template-kit-importer-for-breakdance' ) ),
			'phone'       => array( __( 'Phone', 'islandwebstack-template-kit-importer-for-breakdance' ), 'phone', '' ),
			'email'       => array( __( 'Email', 'islandwebstack-template-kit-importer-for-breakdance' ), 'email', '' ),
			'address'     => array( __( 'Address', 'islandwebstack-template-kit-importer-for-breakdance' ), 'address', '' ),
			'hours'       => array( __( 'Business hours', 'islandwebstack-template-kit-importer-for-breakdance' ), 'hours', __( 'One line, for example: Mon–Fri 8am–6pm · Sat 9am–2pm', 'islandwebstack-template-kit-importer-for-breakdance' ) ),
		);
	}

	/**
	 * Social networks: key => label.
	 *
	 * @return array
	 */
	public static function social_fields() {
		return array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'x'         => 'X (Twitter)',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'tiktok'    => 'TikTok',
		);
	}

	/**
	 * Empty details.
	 *
	 * @return array
	 */
	public static function blank() {
		$b = array(
			'logo'        => 0,
			'footer_logo' => 0,
			'show_name'   => false,
			'social'      => array(),
		);
		foreach ( array_keys( self::text_fields() ) as $k ) {
			$b[ $k ] = '';
		}
		return $b;
	}

	/**
	 * Saved details, or null when none have been saved yet.
	 *
	 * @return array|null
	 */
	public static function saved() {
		$b = get_option( self::OPTION );
		return is_array( $b ) ? array_merge( self::blank(), $b ) : null;
	}

	/**
	 * Values for the form: saved details, or a first guess from WordPress's own settings.
	 *
	 * @return array
	 */
	public static function form_values() {
		$b = self::saved();
		if ( $b ) {
			return $b;
		}
		$b            = self::blank();
		$b['name']    = (string) get_bloginfo( 'name' );
		$b['tagline'] = (string) get_bloginfo( 'description' );
		$b['logo']    = (int) get_theme_mod( 'custom_logo' );
		return $b;
	}

	/**
	 * Cleans submitted details.
	 *
	 * @param mixed $in Raw form input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = self::blank();
		foreach ( array_keys( self::text_fields() ) as $k ) {
			$v = isset( $in[ $k ] ) ? (string) $in[ $k ] : '';
			if ( 'description' === $k ) {
				$v = sanitize_textarea_field( $v );
				$v = trim( preg_replace( '/\s+/', ' ', $v ) );
			} elseif ( 'email' === $k ) {
				$v = sanitize_email( $v );
			} else {
				$v = sanitize_text_field( $v );
			}
			$out[ $k ] = $v;
		}
		foreach ( array( 'logo', 'footer_logo' ) as $k ) {
			$id        = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : 0;
			$out[ $k ] = ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
		}
		$out['show_name'] = ! empty( $in['show_name'] );
		foreach ( array_keys( self::social_fields() ) as $k ) {
			$url = isset( $in['social'][ $k ] ) ? esc_url_raw( trim( (string) $in['social'][ $k ] ), array( 'http', 'https' ) ) : '';
			if ( '' !== $url ) {
				$out['social'][ $k ] = $url;
			}
		}
		return $out;
	}

	/**
	 * True when at least one detail would change an import.
	 *
	 * @param mixed $b Details.
	 * @return bool
	 */
	public static function has_any( $b ) {
		if ( ! is_array( $b ) ) {
			return false;
		}
		foreach ( array_keys( self::text_fields() ) as $k ) {
			if ( ! empty( $b[ $k ] ) ) {
				return true;
			}
		}
		return ! empty( $b['logo'] ) || ! empty( $b['footer_logo'] ) || ! empty( $b['social'] );
	}

	/**
	 * Escapes a value for kit HTML.
	 *
	 * @param string $s Text.
	 * @return string
	 */
	private static function out( $s ) {
		return esc_attr( $s ); // Safe inside text and attributes alike.
	}

	/**
	 * Up to two initials of a name, for the letter mark.
	 *
	 * @param string $name Business name.
	 * @return string
	 */
	public static function initials( $name ) {
		$words = preg_split( '/\s+/u', trim( (string) $name ) );
		$words = array_values(
			array_filter(
				(array) $words,
				function ( $w ) {
					return '' !== $w && ! preg_match( '/^(the|a|an|and|&|of)$/i', $w );
				}
			)
		);
		$out   = '';
		foreach ( array_slice( $words, 0, 2 ) as $w ) {
			$out .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $w, 0, 1 ) ) : strtoupper( substr( $w, 0, 1 ) );
		}
		return $out;
	}

	/**
	 * Logo image tag.
	 *
	 * @param int    $id  Attachment ID.
	 * @param string $alt Alt text.
	 * @return string
	 */
	private static function logo_img( $id, $alt ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( ! $src ) {
			return '';
		}
		$dims = ( ! empty( $src[1] ) && ! empty( $src[2] ) ) ? sprintf( ' width="%d" height="%d"', $src[1], $src[2] ) : '';
		return sprintf( '<img class="bdt-logo__img" src="%s" alt="%s"%s>', esc_url( $src[0] ), self::out( $alt ), $dims );
	}

	/**
	 * Inline SVG icon for a social network.
	 *
	 * @param string $k Network key.
	 * @return string
	 */
	public static function social_icon( $k ) {
		$i = array(
			'facebook'  => '<path d="M14 8.5V6.8c0-.8.5-1.3 1.3-1.3H17V2h-2.6C11.7 2 10 3.8 10 6.5v2H7.5V12H10v10h4V12h2.7l.6-3.5z" fill="currentColor"/>',
			'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/>',
			'x'         => '<path d="M4 3h4.6l4.1 5.7L17.6 3H20l-6.2 7.2L21 21h-4.6l-4.5-6.2L6.4 21H4l6.8-7.8z" fill="currentColor"/>',
			'linkedin'  => '<path d="M4 9h4v12H4zM6 2.8a2.2 2.2 0 1 1 0 4.4 2.2 2.2 0 0 1 0-4.4zM10 9h3.8v1.7h.1c.5-1 1.8-2 3.7-2 4 0 4.4 2.6 4.4 6V21h-4v-5.5c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V21H10z" fill="currentColor"/>',
			'youtube'   => '<path d="M22 8.2a3 3 0 0 0-2.1-2.1C18 5.6 12 5.6 12 5.6s-6 0-7.9.5A3 3 0 0 0 2 8.2 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.8a3 3 0 0 0 2.1 2.1c1.9.5 7.9.5 7.9.5s6 0 7.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-3.8 31 31 0 0 0-.4-3.8zM10 15.2V8.8l5.2 3.2z" fill="currentColor"/>',
			'tiktok'    => '<path d="M16.5 2c.4 2.3 1.9 3.8 4.3 4v3.4a7.6 7.6 0 0 1-4.2-1.3v6.6A6.3 6.3 0 1 1 10.3 8.4v3.5a2.8 2.8 0 1 0 2.2 2.8V2z" fill="currentColor"/>',
		);
		return isset( $i[ $k ] ) ? '<svg viewBox="0 0 24 24" aria-hidden="true">' . $i[ $k ] . '</svg>' : '';
	}

	/**
	 * Social links block for the footer.
	 *
	 * @param array $b Details.
	 * @return string
	 */
	private static function social_html( $b ) {
		if ( empty( $b['social'] ) ) {
			return '';
		}
		$names = self::social_fields();
		$links = '';
		foreach ( $names as $k => $label ) {
			if ( ! empty( $b['social'][ $k ] ) ) {
				$links .= sprintf( '<a class="bdt-social__link" href="%s" target="_blank" rel="noopener" aria-label="%s">%s</a>', esc_url( $b['social'][ $k ] ), esc_attr( $label ), self::social_icon( $k ) );
			}
		}
		return '' === $links ? '' : '<div class="bdt-social">' . $links . '</div>';
	}

	/**
	 * Replaces the first match only.
	 *
	 * @param string $html Haystack.
	 * @param string $find Needle.
	 * @param string $with Replacement.
	 * @return string
	 */
	private static function replace_first( $html, $find, $with ) {
		$pos = strpos( $html, $find );
		return false === $pos ? $html : substr_replace( $html, $with, $pos, strlen( $find ) );
	}

	/**
	 * Swap the kit's demo business details for the customer's in one piece of kit HTML.
	 *
	 * @param string $html  Kit HTML (still holding {{page:}} / {{img:}} tokens).
	 * @param array  $demo  The package's `brand` block (HTML-escaped demo values).
	 * @param array  $b     Saved customer details.
	 * @param string $where page | header | footer.
	 * @return string
	 */
	public static function apply( $html, $demo, $b, $where = 'page' ) {
		if ( ! self::has_any( $b ) ) {
			return $html;
		}
		$demo = array_merge(
			array(
				'name'    => '',
				'short'   => array(),
				'mark'    => '',
				'tagline' => '',
				'blurb'   => '',
				'phone'   => '',
				'email'   => '',
				'address' => '',
				'hours'   => '',
			),
			is_array( $demo ) ? $demo : array()
		);
		$b    = array_merge( self::blank(), $b );
		$name = (string) $b['name'];

		// 1. Social links go in the footer, under the short description.
		if ( 'footer' === $where ) {
			$social = self::social_html( $b );
			if ( '' !== $social ) {
				$blurb = '<p class="bdt-text">' . $demo['blurb'] . '</p>';
				if ( '' !== $demo['blurb'] && false !== strpos( $html, $blurb ) ) {
					$html = self::replace_first( $html, $blurb, $blurb . $social );
				} else {
					$html = self::replace_first( $html, '<div class="bdt-footer__bottom">', $social . '<div class="bdt-footer__bottom">' );
				}
			}
		}

		// 2. Logo: set aside, rebuilt last so later swaps can't touch it.
		$logo_id = ( 'footer' === $where && $b['footer_logo'] ) ? (int) $b['footer_logo'] : (int) $b['logo'];
		$logos   = array();
		$html    = preg_replace_callback(
			'#<span class="bdt-logo__mark">([^<]*)</span><span class="bdt-logo__name">([^<]*)</span>#',
			function ( $m ) use ( $name, $logo_id, $b, &$logos ) {
				$label = '' !== $name ? self::out( $name ) : $m[2];
				$img   = $logo_id ? self::logo_img( $logo_id, '' !== $name ? $name : html_entity_decode( $m[2], ENT_QUOTES ) ) : '';
				if ( '' !== $img ) {
					$out = $img . ( $b['show_name'] ? '<span class="bdt-logo__name">' . $label . '</span>' : '' );
				} elseif ( '' !== $name ) {
					$out = '<span class="bdt-logo__mark">' . self::out( self::initials( $name ) ) . '</span><span class="bdt-logo__name">' . $label . '</span>';
				} else {
					$out = $m[0];
				}
				$logos[] = $out;
				return "\x01L" . ( count( $logos ) - 1 ) . "\x01";
			},
			$html
		);

		// 3. Exact demo strings become placeholders in one pass (longest first, never re-replaced).
		$map  = array();
		$vals = array();
		$add  = function ( $find, $value ) use ( &$map, &$vals ) {
			if ( '' === $find || isset( $map[ $find ] ) ) {
				return;
			}
			$vals[]       = $value;
			$map[ $find ] = "\x02" . ( count( $vals ) - 1 ) . "\x02";
		};
		if ( '' !== $b['phone'] && '' !== $demo['phone'] ) {
			$from = preg_replace( '/[^\d+]/', '', html_entity_decode( $demo['phone'], ENT_QUOTES ) );
			$to   = preg_replace( '/[^\d+]/', '', $b['phone'] );
			if ( '' !== $from && '' !== $to ) {
				$add( 'tel:' . $from, 'tel:' . $to );
			}
		}
		foreach ( self::text_fields() as $k => $f ) {
			if ( '' !== $f[1] && '' !== (string) $b[ $k ] && '' !== $demo[ $f[1] ] ) {
				$add( $demo[ $f[1] ], self::out( $b[ $k ] ) );
			}
		}
		if ( $map ) {
			$html = strtr( $html, $map );
		}

		// 4. Short forms of the kit name ("Why Northwind"), as whole words only.
		$short = '' !== (string) $b['short'] ? (string) $b['short'] : $name;
		if ( '' !== $short && ! empty( $demo['short'] ) ) {
			$vals[] = self::out( $short );
			$ph     = "\x02" . ( count( $vals ) - 1 ) . "\x02";
			foreach ( (array) $demo['short'] as $s ) {
				if ( '' !== (string) $s ) {
					$html = preg_replace( '/(?<![\w-])' . preg_quote( $s, '/' ) . '(?![\w-])/u', $ph, $html );
				}
			}
		}

		// 5. Fill everything back in.
		$html = preg_replace_callback(
			"/\x02(\d+)\x02/",
			function ( $m ) use ( $vals ) {
				return $vals[ (int) $m[1] ];
			},
			$html
		);
		$html = preg_replace_callback(
			"/\x01L(\d+)\x01/",
			function ( $m ) use ( $logos ) {
				return $logos[ (int) $m[1] ];
			},
			$html
		);

		if ( '' !== $name ) {
			$html = preg_replace( '/©\s?\d{4}/u', '© ' . gmdate( 'Y' ), $html );
		}
		return $html;
	}

	/**
	 * Extra styles for the customer logo image and social links, added to the kit CSS.
	 *
	 * @return string
	 */
	public static function css() {
		return "\n/* Customer details */\n"
			. ':where(.bdt-logo__img):not(.bdt-x) { display: block; height: 44px; width: auto; max-width: 220px; object-fit: contain; }' . "\n"
			. ':where(.bdt-footer .bdt-logo__img):not(.bdt-x) { height: 48px; }' . "\n"
			. ':where(.bdt-social):not(.bdt-x) { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }' . "\n"
			. ':where(.bdt-footer__center .bdt-social):not(.bdt-x) { justify-content: center; }' . "\n"
			. ':where(.bdt-social__link):not(.bdt-x) { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: var(--bdt-icon-radius, 10px); border: 1px solid currentColor; color: inherit; opacity: .8; transition: opacity .2s ease; }' . "\n"
			. ':where(.bdt-social__link:hover, .bdt-social__link:focus-visible):not(.bdt-x):not(.bdt-y) { opacity: 1; }' . "\n"
			. ':where(.bdt-social__link svg):not(.bdt-x) { width: 18px; height: 18px; }' . "\n";
	}

	/**
	 * Set WordPress's own site title, tagline and logo from the customer details.
	 *
	 * @param array $b Details.
	 * @return string Log message, or '' when nothing changed.
	 */
	public static function apply_site( $b ) {
		$done = array();
		if ( ! empty( $b['name'] ) ) {
			update_option( 'blogname', $b['name'] );
			$done[] = __( 'site title', 'islandwebstack-template-kit-importer-for-breakdance' );
		}
		if ( ! empty( $b['tagline'] ) ) {
			update_option( 'blogdescription', $b['tagline'] );
			$done[] = __( 'tagline', 'islandwebstack-template-kit-importer-for-breakdance' );
		}
		if ( ! empty( $b['logo'] ) ) {
			set_theme_mod( 'custom_logo', (int) $b['logo'] );
			$done[] = __( 'logo', 'islandwebstack-template-kit-importer-for-breakdance' );
		}
		if ( ! $done ) {
			return '';
		}
		return sprintf(
			/* translators: %s: list of updated settings, such as "site title, tagline". */
			__( 'WordPress %s updated', 'islandwebstack-template-kit-importer-for-breakdance' ),
			implode( ', ', $done )
		);
	}
}
