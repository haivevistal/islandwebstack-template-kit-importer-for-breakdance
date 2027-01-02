<?php
/**
 * Admin screens.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screens: Kits, Customer Details and Settings.
 */
class IWSTKI_Admin {

	const CAP = 'manage_options';

	const PAGE_KITS     = 'iwstki-kits';
	const PAGE_CUSTOMER = 'iwstki-customer';
	const PAGE_SETTINGS = 'iwstki-settings';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'breakdance_notice' ) );
		add_action( 'admin_post_iwstki_connect', array( __CLASS__, 'save_connect' ) );
		add_action( 'admin_post_iwstki_license', array( __CLASS__, 'save_license' ) );
		add_action( 'admin_post_iwstki_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_iwstki_brand', array( __CLASS__, 'save_brand' ) );
		add_action( 'wp_ajax_iwstki_start', array( __CLASS__, 'ajax_start' ) );
		add_action( 'wp_ajax_iwstki_step', array( __CLASS__, 'ajax_step' ) );
		add_action( 'wp_ajax_iwstki_dismiss_notice', array( __CLASS__, 'ajax_dismiss_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( IWSTKI_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Admin URL of one of the plugin's screens.
	 *
	 * @param string $page Page slug.
	 * @return string
	 */
	public static function url( $page ) {
		return admin_url( 'admin.php?page=' . $page );
	}

	/**
	 * Adds a Kits link on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( self::PAGE_KITS ) ) . '">' . esc_html__( 'Kits', 'islandwebstack-template-kit-importer-for-breakdance' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		add_menu_page( __( 'IslandWebStack Kits', 'islandwebstack-template-kit-importer-for-breakdance' ), __( 'IslandWebStack Kits', 'islandwebstack-template-kit-importer-for-breakdance' ), self::CAP, self::PAGE_KITS, array( __CLASS__, 'kits_page' ), 'dashicons-layout', 59 );
		add_submenu_page( self::PAGE_KITS, __( 'Kits', 'islandwebstack-template-kit-importer-for-breakdance' ), __( 'Kits', 'islandwebstack-template-kit-importer-for-breakdance' ), self::CAP, self::PAGE_KITS, array( __CLASS__, 'kits_page' ) );
		add_submenu_page( self::PAGE_KITS, __( 'Customer Details', 'islandwebstack-template-kit-importer-for-breakdance' ), __( 'Customer Details', 'islandwebstack-template-kit-importer-for-breakdance' ), self::CAP, self::PAGE_CUSTOMER, array( __CLASS__, 'brand_page' ) );
		add_submenu_page( self::PAGE_KITS, __( 'License & Settings', 'islandwebstack-template-kit-importer-for-breakdance' ), __( 'License & Settings', 'islandwebstack-template-kit-importer-for-breakdance' ), self::CAP, self::PAGE_SETTINGS, array( __CLASS__, 'settings_page' ) );
	}

	/**
	 * Whether the current admin screen is one of the plugin's.
	 *
	 * @param string $hook Admin page hook suffix.
	 * @return bool
	 */
	private static function own_screen( $hook ) {
		return false !== strpos( (string) $hook, self::PAGE_KITS ) || false !== strpos( (string) $hook, self::PAGE_CUSTOMER ) || false !== strpos( (string) $hook, self::PAGE_SETTINGS );
	}

	/**
	 * Admin CSS and JS (bundled with the plugin; nothing loads from elsewhere).
	 *
	 * @param string $hook Admin page hook suffix.
	 */
	public static function assets( $hook ) {
		if ( ! self::own_screen( $hook ) ) {
			// Elsewhere (Dashboard, Plugins) only the dismiss handler of the Breakdance notice loads, and no CSS.
			if ( self::show_breakdance_notice( $hook ) ) {
				wp_enqueue_script( 'iwstki-notice', IWSTKI_URL . 'assets/notice.js', array(), IWSTKI_VERSION, true );
				wp_localize_script(
					'iwstki-notice',
					'IWSTKI_NOTICE',
					array(
						'ajax'  => admin_url( 'admin-ajax.php' ),
						'nonce' => wp_create_nonce( 'iwstki_ajax' ),
					)
				);
			}
			return;
		}
		if ( false !== strpos( (string) $hook, self::PAGE_CUSTOMER ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'iwstki-admin', IWSTKI_URL . 'assets/admin.css', array(), IWSTKI_VERSION );
		wp_enqueue_script( 'iwstki-admin', IWSTKI_URL . 'assets/admin.js', array(), IWSTKI_VERSION, true );
		wp_localize_script(
			'iwstki-admin',
			'IWSTKI',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'iwstki_ajax' ),
				'i18n'  => array(
					/* translators: %s: kit name. */
					'importKit'   => __( 'Import %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
					/* translators: %s: price. */
					'buyFor'      => __( 'Buy for %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'buyKit'      => __( 'Buy this kit', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'starting'    => __( 'Downloading the kit…', 'islandwebstack-template-kit-importer-for-breakdance' ),
					/* translators: 1: kit name, 2: number of steps. */
					'got'         => __( 'Got %1$s: %2$s steps.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'done'        => __( 'Import finished.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'failed'      => __( 'Import stopped:', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'unknown'     => __( 'Unknown error', 'islandwebstack-template-kit-importer-for-breakdance' ),
					/* translators: %s: HTTP status code. */
					'serverError' => __( 'Server error (HTTP %s).', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'open'        => __( 'Open', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'view'        => __( 'View site', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'reimport'    => __( 'Re-import', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'confirm'     => __( 'Leave this page? The import is still running.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'pickLogo'    => __( 'Choose a logo', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'useLogo'     => __( 'Use this image', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'change'      => __( 'Change', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'chooseImage' => __( 'Choose image', 'islandwebstack-template-kit-importer-for-breakdance' ),
				),
			)
		);
	}

	/* ------------------------------------------------------ Admin notices */

	/**
	 * Whether to show the "Breakdance is missing" notice on this screen.
	 *
	 * @param string $hook Admin page hook suffix, or '' for the current screen.
	 * @return bool
	 */
	private static function show_breakdance_notice( $hook = '' ) {
		if ( IWSTKI_Breakdance::converter_available() || ! current_user_can( self::CAP ) ) {
			return false;
		}
		if ( '' === $hook ) {
			$screen = get_current_screen();
			$hook   = $screen ? $screen->id : '';
		}
		$where = self::own_screen( $hook ) || in_array( $hook, array( 'plugins.php', 'plugins', 'index.php', 'dashboard' ), true );
		return $where && ! get_user_meta( get_current_user_id(), 'iwstki_hide_breakdance_notice', true );
	}

	/**
	 * Dismissible notice when Breakdance 3 is not active.
	 */
	public static function breakdance_notice() {
		if ( ! self::show_breakdance_notice() ) {
			return;
		}
		?>
		<div class="notice notice-warning is-dismissible iwstki-bd-notice">
			<p>
				<strong><?php esc_html_e( 'IslandWebStack Template Kit Importer for Breakdance', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>:</strong>
				<?php IWSTKI_Breakdance::print_problem(); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Remembers that the current user dismissed the Breakdance notice.
	 */
	public static function ajax_dismiss_notice() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( 'iwstki_ajax', 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		update_user_meta( get_current_user_id(), 'iwstki_hide_breakdance_notice', 1 );
		wp_send_json_success();
	}

	/**
	 * Stores a one-time message for the current user, shown on the next screen.
	 *
	 * @param string $type    success, error, warning or info.
	 * @param string $message Message.
	 */
	private static function flash( $type, $message ) {
		update_user_meta( get_current_user_id(), 'iwstki_notice', array( $type, $message ) );
	}

	/**
	 * Prints and clears the current user's one-time message.
	 */
	private static function notices() {
		$n = get_user_meta( get_current_user_id(), 'iwstki_notice', true );
		if ( is_array( $n ) && 2 === count( $n ) ) {
			delete_user_meta( get_current_user_id(), 'iwstki_notice' );
			$type = in_array( $n[0], array( 'success', 'error', 'warning', 'info' ), true ) ? $n[0] : 'info';
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $n[1] ) );
		}
	}

	/* ----------------------------------------------------------- Consent */

	/**
	 * First screen: explains what the library receives and asks to connect.
	 */
	private static function connect_screen() {
		$store = IWSTKI_API::store();
		?>
		<div class="iwstki-panel iwstki-connect">
			<h2><?php esc_html_e( 'Connect to the template library', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
			<p><?php esc_html_e( 'The kits you can import live in an online template library. Until you connect, this plugin does not contact it or send anything anywhere.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			<p>
				<?php
				printf(
					/* translators: %s: template library address. */
					esc_html__( 'Once connected, this site talks to %s. The library receives:', 'islandwebstack-template-kit-importer-for-breakdance' ),
					'<code>' . esc_html( $store ) . '</code>'
				);
				?>
			</p>
			<ul class="iwstki-list">
				<li><?php esc_html_e( "This site's address, when you verify or deactivate a license key and when you import a kit (it is how a license counts its sites).", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></li>
				<li><?php esc_html_e( 'Your license key, only if you enter one, when it is verified, when paid kits are imported and when your saved builds are listed.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></li>
				<li><?php esc_html_e( 'The name of each kit or build code you choose to import.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></li>
				<li><?php esc_html_e( 'Like any web server, your server\'s IP address with each request. Kit previews and thumbnails on these screens load from the library in your browser.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'No tracking or analytics data is sent. Kit content (page HTML, styles and images) is downloaded only when you import a kit; images are copied into your Media Library, so your visitors never load anything from the library. Imported kits do load their fonts from Google Fonts on your site, which you can turn off under License & Settings.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			<p>
				<a href="<?php echo esc_url( $store . '/terms' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms of use', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
				&middot;
				<a href="<?php echo esc_url( $store . '/privacy' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="iwstki_connect">
				<input type="hidden" name="do" value="connect">
				<?php wp_nonce_field( 'iwstki_connect' ); ?>
				<button class="button button-primary button-hero"><?php esc_html_e( 'Connect to the template library', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
			</form>
			<p class="description"><?php esc_html_e( 'You can disconnect at any time under License & Settings.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Saves or removes the administrator's consent to contact the library.
	 */
	public static function save_connect() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		check_admin_referer( 'iwstki_connect' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'disconnect' === $do ) {
			IWSTKI_API::clear_cache();
			delete_option( 'iwstki_connected' );
			self::flash( 'success', __( 'Disconnected. This site no longer contacts the template library. Kits you already imported stay as they are.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
			wp_safe_redirect( self::url( self::PAGE_SETTINGS ) );
			exit;
		}
		update_option( 'iwstki_connected', time(), false );
		self::flash( 'success', __( 'Connected to the template library.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		wp_safe_redirect( self::url( self::PAGE_KITS ) );
		exit;
	}

	/* --------------------------------------------------------------- Kits */

	/**
	 * Cleans one kit from the library list for display.
	 *
	 * @param mixed $k Kit from the catalog.
	 * @return array|null
	 */
	private static function kit_view( $k ) {
		if ( ! is_array( $k ) || empty( $k['slug'] ) ) {
			return null;
		}
		return array(
			'slug'        => sanitize_title( $k['slug'] ),
			'name'        => sanitize_text_field( $k['name'] ?? $k['slug'] ),
			'industry'    => sanitize_text_field( $k['industry'] ?? '' ),
			'style'       => sanitize_text_field( $k['style'] ?? '' ),
			'description' => sanitize_text_field( $k['description'] ?? '' ),
			'price'       => sanitize_text_field( (string) ( $k['price'] ?? '' ) ),
			'free'        => ! empty( $k['free'] ),
			'pages'       => is_array( $k['pages'] ?? null ) ? count( $k['pages'] ) : 0,
			'thumb'       => IWSTKI_API::store_link( $k['thumb'] ?? '' ),
			'preview'     => IWSTKI_API::store_link( $k['preview'] ?? '' ),
			'url'         => IWSTKI_API::store_link( $k['url'] ?? '' ),
		);
	}

	/**
	 * Kits screen.
	 */
	public static function kits_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		?>
		<div class="wrap iwstki">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Template Kits', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h1>
			<?php if ( IWSTKI_API::connected() ) : ?>
				<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( self::url( self::PAGE_KITS ) . '&refresh=1', 'iwstki_refresh' ) ); ?>"><?php esc_html_e( 'Refresh', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">
			<?php
			self::notices();
			if ( IWSTKI_API::connected() ) {
				self::kits_browser();
			} else {
				self::connect_screen();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Kit browser, shown once the site is connected.
	 */
	private static function kits_browser() {
		$force = isset( $_GET['refresh'], $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'iwstki_refresh' );
		if ( $force ) {
			IWSTKI_API::clear_cache();
		}
		$cat   = IWSTKI_API::catalog( $force );
		$ready = IWSTKI_Breakdance::converter_available();
		if ( is_wp_error( $cat ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $cat->get_error_message() ) . '</p></div>';
			return;
		}
		$lic      = IWSTKI_API::license();
		$currency = isset( $cat['currency'] ) ? sanitize_text_field( $cat['currency'] ) : 'USD';
		$cur      = 'USD' === $currency ? '$' : $currency . ' ';
		$done     = (array) get_option( 'iwstki_kits', array() );
		$kits     = array_values( array_filter( array_map( array( __CLASS__, 'kit_view' ), (array) $cat['kits'] ) ) );
		$pass     = ( ! empty( $cat['pass'] ) && is_array( $cat['pass'] ) ) ? $cat['pass'] : null;
		$pass_url = $pass ? IWSTKI_API::store_link( $pass['url'] ?? '' ) : '';
		?>
		<p class="iwstki-intro">
			<?php esc_html_e( 'Each kit imports as native Breakdance elements: pages, header, footer, 404, styles and a menu. Everything stays editable in the builder.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>
			<?php if ( $lic && ! empty( $lic['valid'] ) ) : ?>
				<span class="iwstki-pill iwstki-pill--ok">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: what the license covers. */
							__( 'License: %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
							sanitize_text_field( $lic['itemName'] ?? '' )
						)
					);
					?>
				</span>
			<?php elseif ( $pass_url ) : ?>
				<a class="iwstki-pill" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $pass_url ); ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: currency sign, 2: price. */
							__( 'All-Kits Pass: %1$s%2$s for every kit', 'islandwebstack-template-kit-importer-for-breakdance' ),
							$cur,
							sanitize_text_field( (string) ( $pass['price'] ?? '' ) )
						)
					);
					?>
				</a>
			<?php endif; ?>
		</p>
		<?php if ( ! $ready ) : ?>
			<p class="iwstki-warning"><?php IWSTKI_Breakdance::print_problem(); ?> <?php esc_html_e( 'You can still browse and preview kits.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
		<?php endif; ?>
		<?php IWSTKI_Builds::panel( $force ); ?>
		<?php
		$industries = array_values( array_unique( array_filter( wp_list_pluck( $kits, 'industry' ) ) ) );
		$styles     = array_values( array_unique( array_filter( wp_list_pluck( $kits, 'style' ) ) ) );
		sort( $industries );
		sort( $styles );
		?>
		<div class="iwstki-filters">
			<label class="iwstki-filters__group iwstki-filters__search"><span><?php esc_html_e( 'Search', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
				<input type="search" class="iwstki-search" placeholder="<?php esc_attr_e( 'Kit name, industry or style', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>">
			</label>
			<label class="iwstki-filters__group"><span><?php esc_html_e( 'Industry', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
				<select class="iwstki-fselect" data-filter="industry">
					<option value=""><?php esc_html_e( 'All industries', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></option>
					<?php foreach ( $industries as $ind ) : ?>
						<option value="<?php echo esc_attr( $ind ); ?>"><?php echo esc_html( $ind ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<div class="iwstki-filters__group" role="group" aria-label="<?php esc_attr_e( 'Price', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>"><span><?php esc_html_e( 'Price', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
				<button type="button" class="iwstki-fpill is-on" data-filter="price" data-value=""><?php esc_html_e( 'All', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
				<button type="button" class="iwstki-fpill" data-filter="price" data-value="free"><?php esc_html_e( 'Free', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
				<button type="button" class="iwstki-fpill" data-filter="price" data-value="paid"><?php esc_html_e( 'Paid', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
			</div>
			<div class="iwstki-filters__group" role="group" aria-label="<?php esc_attr_e( 'Style', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>"><span><?php esc_html_e( 'Style', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
				<button type="button" class="iwstki-fpill is-on" data-filter="style" data-value=""><?php esc_html_e( 'All', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
				<?php foreach ( $styles as $sty ) : ?>
					<button type="button" class="iwstki-fpill" data-filter="style" data-value="<?php echo esc_attr( $sty ); ?>"><?php echo esc_html( $sty ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<p class="iwstki-empty" hidden><?php esc_html_e( 'No kits match those filters.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
		<div class="iwstki-grid">
			<?php
			foreach ( $kits as $k ) :
				$owned  = $k['free'] || IWSTKI_API::owns( $k['slug'] );
				$is_new = ! isset( $done[ $k['slug'] ] );
				$price  = $cur . $k['price'];
				$meta   = array_filter( array( $k['industry'], $k['style'] ) );
				/* translators: %d: number of pages in the kit. */
				$meta[] = sprintf( _n( '%d page', '%d pages', $k['pages'], 'islandwebstack-template-kit-importer-for-breakdance' ), $k['pages'] );
				if ( ! $is_new ) {
					$meta[] = __( 'Imported', 'islandwebstack-template-kit-importer-for-breakdance' );
				}
				$search = strtolower( $k['name'] . ' ' . $k['industry'] . ' ' . $k['style'] . ' ' . $k['description'] );
				?>
				<div class="iwstki-card" data-slug="<?php echo esc_attr( $k['slug'] ); ?>" data-industry="<?php echo esc_attr( $k['industry'] ); ?>" data-style="<?php echo esc_attr( $k['style'] ); ?>" data-price="<?php echo esc_attr( $k['free'] ? 'free' : 'paid' ); ?>" data-search="<?php echo esc_attr( $search ); ?>">
					<?php if ( $k['thumb'] ) : ?>
						<a class="iwstki-thumb" href="<?php echo esc_url( $k['preview'] ); ?>" target="_blank" rel="noopener noreferrer"><img src="<?php echo esc_url( $k['thumb'] ); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"></a>
					<?php endif; ?>
					<div class="iwstki-body">
						<div class="iwstki-row">
							<h2><?php echo esc_html( $k['name'] ); ?></h2>
							<?php if ( $k['free'] ) : ?>
								<span class="iwstki-badge iwstki-badge--free"><?php esc_html_e( 'Free', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
							<?php elseif ( $owned ) : ?>
								<span class="iwstki-badge iwstki-badge--owned"><?php esc_html_e( 'Owned', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
							<?php else : ?>
								<span class="iwstki-badge iwstki-badge--paid"><?php echo esc_html( $price ); ?></span>
							<?php endif; ?>
						</div>
						<p class="iwstki-meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
						<p class="iwstki-desc"><?php echo esc_html( $k['description'] ); ?></p>
						<div class="iwstki-actions">
							<?php if ( $k['preview'] ) : ?>
								<a class="button" href="<?php echo esc_url( $k['preview'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
							<?php endif; ?>
							<?php if ( $owned ) : ?>
								<button type="button" class="button button-primary iwstki-import" data-slug="<?php echo esc_attr( $k['slug'] ); ?>" data-name="<?php echo esc_attr( $k['name'] ); ?>"<?php disabled( ! $ready ); ?>><?php echo $is_new ? esc_html__( 'Import', 'islandwebstack-template-kit-importer-for-breakdance' ) : esc_html__( 'Re-import', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
							<?php else : ?>
								<?php if ( $k['url'] ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( $k['url'] ); ?>" target="_blank" rel="noopener noreferrer">
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: price. */
												__( 'Buy %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
												$price
											)
										);
										?>
									</a>
								<?php endif; ?>
								<button type="button" class="button iwstki-locked" data-name="<?php echo esc_attr( $k['name'] ); ?>" data-buy="<?php echo esc_url( $k['url'] ); ?>" data-price="<?php echo esc_attr( $price ); ?>"><?php esc_html_e( 'Import', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="iwstki-modal" id="iwstki-lock" hidden>
			<div class="iwstki-modal__box" role="dialog" aria-modal="true" aria-labelledby="iwstki-lock-title">
				<h2 id="iwstki-lock-title"></h2>
				<p><?php esc_html_e( 'This kit needs a license before the library will send it. Buy the kit or the All-Kits Pass in the library, then add the license key from your purchase email under License & Settings.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
				<p class="iwstki-modal__actions">
					<button type="button" class="button iwstki-lock-close"><?php esc_html_e( 'Close', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
					<a class="button" href="<?php echo esc_url( self::url( self::PAGE_SETTINGS ) ); ?>"><?php esc_html_e( 'Add license key', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
					<a class="button button-primary iwstki-lock-buy" href="#" target="_blank" rel="noopener noreferrer"></a>
				</p>
			</div>
		</div>

		<div class="iwstki-modal" id="iwstki-modal" hidden>
			<div class="iwstki-modal__box" role="dialog" aria-modal="true" aria-labelledby="iwstki-modal-title">
				<h2 id="iwstki-modal-title"></h2>
				<form id="iwstki-form">
					<label><input type="checkbox" name="pages" checked> <?php esc_html_e( 'Pages', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
					<label><input type="checkbox" name="templates" checked> <?php esc_html_e( 'Header, footer and 404 templates (shown everywhere)', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
					<label><input type="checkbox" name="front_page" checked> <?php esc_html_e( 'Set the kit home page as the front page', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
					<label><input type="checkbox" name="menu" checked> <?php esc_html_e( 'Create a menu', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
					<label><input type="checkbox" name="update" checked> <?php esc_html_e( 'Update what an earlier import of this kit made, instead of adding copies', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
					<?php self::brand_summary(); ?>
					<p class="description"><?php esc_html_e( 'Images are copied to the Media Library. Kit styles load site-wide with low priority, so your Breakdance styling always wins.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<p class="description"><?php esc_html_e( 'Contact forms in kits are design placeholders and do not send messages. Replace them with a working form before your site goes live.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<div class="iwstki-progress" hidden><div class="iwstki-progress__bar"></div></div>
					<ol class="iwstki-log"></ol>
					<p class="iwstki-modal__actions">
						<button type="button" class="button iwstki-cancel"><?php esc_html_e( 'Close', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
						<button type="submit" class="button button-primary iwstki-go"><?php esc_html_e( 'Start import', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
					</p>
				</form>
			</div>
		</div>
		<?php
	}

	/* ---------------------------------------------------- Customer details */

	/**
	 * Customer details block inside the import dialog.
	 */
	private static function brand_summary() {
		$b    = IWSTKI_Brand::saved();
		$has  = IWSTKI_Brand::has_any( $b );
		$edit = self::url( self::PAGE_CUSTOMER );
		?>
		<div class="iwstki-brandbox">
			<p class="iwstki-brandbox__title"><strong><?php esc_html_e( 'Customer details', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></strong> &middot; <a href="<?php echo esc_url( $edit ); ?>"><?php echo $has ? esc_html__( 'Edit', 'islandwebstack-template-kit-importer-for-breakdance' ) : esc_html__( 'Add details', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a></p>
			<?php if ( $has ) : ?>
				<div class="iwstki-brandbox__row">
					<?php
					if ( $b['logo'] ) {
						echo wp_kses_post( wp_get_attachment_image( $b['logo'], 'thumbnail', false, array( 'class' => 'iwstki-brandbox__logo' ) ) );
					}
					?>
					<ul class="iwstki-brandbox__list">
						<?php
						foreach ( IWSTKI_Brand::text_fields() as $k => $f ) {
							if ( '' !== $b[ $k ] && 'description' !== $k ) {
								printf( '<li><span>%s</span> %s</li>', esc_html( $f[0] ), esc_html( $b[ $k ] ) );
							}
						}
						if ( $b['social'] ) {
							printf( '<li><span>%s</span> %s</li>', esc_html__( 'Social links', 'islandwebstack-template-kit-importer-for-breakdance' ), esc_html( implode( ', ', array_intersect_key( IWSTKI_Brand::social_fields(), $b['social'] ) ) ) );
						}
						?>
					</ul>
				</div>
				<label><input type="checkbox" name="brand" checked> <?php esc_html_e( "Replace the kit's demo business name, logo, contact details and hours with these", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
				<label><input type="checkbox" name="site" checked> <?php esc_html_e( 'Also set the WordPress site title, tagline and logo', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
			<?php else : ?>
				<p class="description"><?php esc_html_e( "No customer details saved, so the kit's demo business name and contact details will be imported as they are.", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Customer Details screen.
	 */
	public static function brand_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$b     = IWSTKI_Brand::form_values();
		$saved = null !== IWSTKI_Brand::saved();
		?>
		<div class="wrap iwstki">
			<h1><?php esc_html_e( 'Customer Details', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h1>
			<?php self::notices(); ?>
			<p class="iwstki-intro"><?php esc_html_e( "Enter the details of the business this site is for. When you import a kit, its demo business name, logo, tagline, contact details and hours are replaced with these, in the pages, header, footer and 404. Leave a field blank to keep the kit's demo text. These details stay on this site and are never sent to the template library.", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			<?php if ( ! $saved ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( "Name, tagline and logo are filled in from this site's WordPress settings. Nothing is used for imports until you save.", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="iwstki_brand">
				<?php wp_nonce_field( 'iwstki_brand' ); ?>

				<div class="iwstki-panel">
					<h2><?php esc_html_e( 'Brand', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						$logos = array(
							'logo'        => __( 'Logo', 'islandwebstack-template-kit-importer-for-breakdance' ),
							'footer_logo' => __( 'Footer logo', 'islandwebstack-template-kit-importer-for-breakdance' ),
						);
						foreach ( $logos as $k => $label ) :
							$img = $b[ $k ] ? wp_get_attachment_image_url( $b[ $k ], 'medium' ) : '';
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $label ); ?></th>
								<td>
									<div class="iwstki-media" data-field="<?php echo esc_attr( $k ); ?>">
										<input type="hidden" name="brand[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $b[ $k ] ? $b[ $k ] : '' ); ?>">
										<div class="iwstki-media__preview<?php echo 'footer_logo' === $k ? ' iwstki-media__preview--dark' : ''; ?>"<?php echo $img ? '' : ' hidden'; ?>><img src="<?php echo esc_url( (string) $img ); ?>" alt=""></div>
										<button type="button" class="button iwstki-media__pick"><?php echo $img ? esc_html__( 'Change', 'islandwebstack-template-kit-importer-for-breakdance' ) : esc_html__( 'Choose image', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
										<button type="button" class="button-link iwstki-media__clear"<?php echo $img ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
									</div>
									<p class="description">
										<?php
										echo 'logo' === $k
											? esc_html__( "Replaces the kit's letter mark and name in the header and footer. A wide logo about 88px tall works best.", 'islandwebstack-template-kit-importer-for-breakdance' )
											: esc_html__( 'Optional. A light version for a dark footer. Leave empty to use the main logo there too.', 'islandwebstack-template-kit-importer-for-breakdance' );
										?>
									</p>
									<?php if ( 'logo' === $k ) : ?>
										<label><input type="checkbox" name="brand[show_name]" value="1"<?php checked( ! empty( $b['show_name'] ) ); ?>> <?php esc_html_e( 'Show the business name next to the logo', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php self::brand_rows( $b, array( 'name', 'short', 'tagline', 'description' ) ); ?>
					</table>
				</div>

				<div class="iwstki-panel">
					<h2><?php esc_html_e( 'Contact', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php self::brand_rows( $b, array( 'phone', 'email', 'address', 'hours' ) ); ?>
					</table>
				</div>

				<div class="iwstki-panel">
					<h2><?php esc_html_e( 'Social links', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
					<p><?php esc_html_e( 'Links you add here appear as icons in the footer, under the short description.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<table class="form-table" role="presentation">
						<?php foreach ( IWSTKI_Brand::social_fields() as $k => $label ) : ?>
							<tr>
								<th scope="row"><label for="iwstki-social-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label></th>
								<td><input type="url" class="regular-text" id="iwstki-social-<?php echo esc_attr( $k ); ?>" name="brand[social][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( isset( $b['social'][ $k ] ) ? $b['social'][ $k ] : '' ); ?>" placeholder="https://"></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>

				<p class="submit">
					<button class="button button-primary" name="do" value="save"><?php esc_html_e( 'Save customer details', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
					<?php if ( $saved ) : ?>
						<button class="button" name="do" value="clear" data-iwstki-confirm="<?php esc_attr_e( 'Clear all customer details?', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>"><?php esc_html_e( 'Clear all', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
					<?php endif; ?>
				</p>
				<p class="description"><?php esc_html_e( 'Already imported a kit? Re-import it to apply new details.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Text field rows of the Customer Details form.
	 *
	 * @param array $b    Values.
	 * @param array $keys Field keys.
	 */
	private static function brand_rows( $b, $keys ) {
		$fields = IWSTKI_Brand::text_fields();
		foreach ( $keys as $k ) {
			$f  = $fields[ $k ];
			$id = 'iwstki-brand-' . $k;
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
			if ( 'description' === $k ) {
				printf( '<textarea class="large-text" rows="3" id="%s" name="brand[%s]">%s</textarea>', esc_attr( $id ), esc_attr( $k ), esc_textarea( $b[ $k ] ) );
			} else {
				printf( '<input type="%s" class="regular-text" id="%s" name="brand[%s]" value="%s">', 'email' === $k ? 'email' : 'text', esc_attr( $id ), esc_attr( $k ), esc_attr( $b[ $k ] ) );
			}
			if ( '' !== $f[2] ) {
				echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
			}
			echo '</td></tr>';
		}
	}

	/**
	 * Saves or clears the customer details.
	 */
	public static function save_brand() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		check_admin_referer( 'iwstki_brand' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : 'save';
		if ( 'clear' === $do ) {
			delete_option( IWSTKI_Brand::OPTION );
			self::flash( 'success', __( "Customer details cleared. Imports will keep the kit's demo details.", 'islandwebstack-template-kit-importer-for-breakdance' ) );
		} else {
			// Each field is sanitized by IWSTKI_Brand::sanitize().
			$in = isset( $_POST['brand'] ) && is_array( $_POST['brand'] ) ? wp_unslash( $_POST['brand'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			update_option( IWSTKI_Brand::OPTION, IWSTKI_Brand::sanitize( $in ), false );
			self::flash( 'success', __( 'Customer details saved. They will be used on the next import.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		wp_safe_redirect( self::url( self::PAGE_CUSTOMER ) );
		exit;
	}

	/* ----------------------------------------------------------- Settings */

	/**
	 * License & Settings screen.
	 */
	public static function settings_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$connected = IWSTKI_API::connected();
		$key       = IWSTKI_API::key();
		$lic       = ( $key && $connected ) ? IWSTKI_API::license() : null;
		$bd        = IWSTKI_Breakdance::active();
		$cv        = IWSTKI_Breakdance::converter_available();
		$types     = $cv ? IWSTKI_Breakdance::template_types() : array();
		$job       = IWSTKI_Importer::job();
		?>
		<div class="wrap iwstki">
			<h1><?php esc_html_e( 'License & Settings', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h1>
			<?php self::notices(); ?>

			<div class="iwstki-panel">
				<h2><?php esc_html_e( 'Template library connection', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
				<?php if ( $connected ) : ?>
					<p>
						<?php
						printf(
							/* translators: %s: template library address. */
							esc_html__( 'This site is connected to %s.', 'islandwebstack-template-kit-importer-for-breakdance' ),
							'<code>' . esc_html( IWSTKI_API::store() ) . '</code>'
						);
						?>
						<?php esc_html_e( 'Disconnecting stops every request to the library. Kits you already imported stay as they are. To use your license key on another site, deactivate it here first.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?>
					</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="iwstki_connect">
						<input type="hidden" name="do" value="disconnect">
						<?php wp_nonce_field( 'iwstki_connect' ); ?>
						<button class="button"><?php esc_html_e( 'Disconnect from the template library', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
					</form>
				<?php else : ?>
					<p><?php esc_html_e( 'Not connected. The plugin does not contact the template library.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<p><a class="button button-primary" href="<?php echo esc_url( self::url( self::PAGE_KITS ) ); ?>"><?php esc_html_e( 'Review and connect', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a></p>
				<?php endif; ?>
			</div>

			<div class="iwstki-panel">
				<h2><?php esc_html_e( 'License key', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
				<?php if ( ! $connected ) : ?>
					<p><?php esc_html_e( 'Connect to the template library to add a license key. Free kits need no key.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Free kits need no key. To import paid kits, paste the key from your purchase email.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="iwstki_license">
						<?php wp_nonce_field( 'iwstki_license' ); ?>
						<label class="screen-reader-text" for="iwstki-key"><?php esc_html_e( 'License key', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
						<input type="text" class="regular-text code" id="iwstki-key" name="key" value="" maxlength="64" placeholder="<?php echo esc_attr( $key ? IWSTKI_API::masked_key() : 'BDT-XXXX-XXXX-XXXX-XXXX' ); ?>" autocomplete="off" spellcheck="false">
						<button class="button button-primary" name="do" value="save"><?php esc_html_e( 'Save and verify', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
						<?php if ( $key ) : ?>
							<button class="button" name="do" value="deactivate"><?php esc_html_e( 'Deactivate on this site', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
							<button class="button button-link-delete" name="do" value="remove"><?php esc_html_e( 'Remove key', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
						<?php endif; ?>
					</form>
					<?php if ( $key ) : ?>
						<p class="description"><?php esc_html_e( 'The saved key is hidden here. To change it, paste a new key and save. Deactivating frees this site\'s place on the key so you can use it on another site.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<?php endif; ?>
					<?php if ( $lic ) : ?>
						<table class="widefat striped iwstki-table">
							<tr><th><?php esc_html_e( 'Status', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo esc_html( ucfirst( sanitize_text_field( $lic['status'] ?? '' ) ) ); ?></td></tr>
							<tr><th><?php esc_html_e( 'Covers', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo esc_html( sanitize_text_field( $lic['itemName'] ?? '' ) ); ?></td></tr>
							<tr>
								<th><?php esc_html_e( 'Sites', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th>
								<td>
									<?php
									echo esc_html( sprintf( '%d / %d', (int) ( $lic['sitesUsed'] ?? 0 ), (int) ( $lic['maxSites'] ?? 0 ) ) );
									echo ! empty( $lic['activeOnThisSite'] ) ? ' &middot; ' . esc_html__( 'active on this site', 'islandwebstack-template-kit-importer-for-breakdance' ) : '';
									?>
								</td>
							</tr>
						</table>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<div class="iwstki-panel">
				<h2><?php esc_html_e( 'Fonts', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="iwstki_settings">
					<?php wp_nonce_field( 'iwstki_settings' ); ?>
					<label><input type="checkbox" name="load_fonts" value="1"<?php checked( IWSTKI_Frontend::fonts_enabled() ); ?>> <?php esc_html_e( "Load the imported kit's fonts from Google Fonts on this site", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
					<p class="description"><?php esc_html_e( "Visitors' browsers then request the font files from Google (fonts.googleapis.com and fonts.gstatic.com), which receives their IP address. Turn this off to host the fonts yourself or use system fonts.", 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
					<p><button class="button button-primary"><?php esc_html_e( 'Save', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button></p>
				</form>
			</div>

			<div class="iwstki-panel">
				<h2><?php esc_html_e( 'Diagnostics', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
				<table class="widefat striped iwstki-table">
					<tr><th><?php esc_html_e( 'Plugin version', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo esc_html( IWSTKI_VERSION ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Template library', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><code><?php echo esc_html( IWSTKI_API::store() ); ?></code></td></tr>
					<tr><th><?php esc_html_e( 'This site', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><code><?php echo esc_html( IWSTKI_API::site() ); ?></code></td></tr>
					<tr>
						<th><?php esc_html_e( 'Breakdance', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th>
						<td>
							<?php
							if ( ! $bd ) {
								esc_html_e( 'not active', 'islandwebstack-template-kit-importer-for-breakdance' );
							} elseif ( '' !== IWSTKI_Breakdance::version() ) {
								echo esc_html( IWSTKI_Breakdance::version() );
							} else {
								esc_html_e( 'active', 'islandwebstack-template-kit-importer-for-breakdance' );
							}
							?>
						</td>
					</tr>
					<tr><th><?php esc_html_e( 'HTML converter', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo $cv ? esc_html__( 'available', 'islandwebstack-template-kit-importer-for-breakdance' ) : esc_html__( 'missing (needs Breakdance 3.0 or newer)', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Template conditions', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo function_exists( 'breakdance_ability_set_template_conditions' ) ? esc_html__( 'available', 'islandwebstack-template-kit-importer-for-breakdance' ) : esc_html__( 'missing', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Template types', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo esc_html( $types ? implode( ', ', array_keys( $types ) ) : '—' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Data meta key', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><code><?php echo esc_html( IWSTKI_Breakdance::data_meta_key() ); ?></code></td></tr>
					<tr><th><?php esc_html_e( 'Active kit styles', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo esc_html( (string) get_option( 'iwstki_active_kit', '—' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Import in progress', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></th><td><?php echo $job ? esc_html( $job['name'] ) : esc_html__( 'no', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></td></tr>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Saves the fonts setting.
	 */
	public static function save_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		check_admin_referer( 'iwstki_settings' );
		update_option( 'iwstki_load_fonts', empty( $_POST['load_fonts'] ) ? '0' : '1' );
		self::flash( 'success', __( 'Settings saved.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		wp_safe_redirect( self::url( self::PAGE_SETTINGS ) );
		exit;
	}

	/**
	 * Saves, verifies, removes or deactivates the license key.
	 */
	public static function save_license() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		check_admin_referer( 'iwstki_license' );
		$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : 'save';
		$key = isset( $_POST['key'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['key'] ) ) ) : '';
		$key = substr( preg_replace( '/[^A-Z0-9-]/', '', $key ), 0, 64 );
		$ok  = true;
		if ( ! IWSTKI_API::connected() ) {
			$ok  = false;
			$msg = __( 'Connect to the template library first.', 'islandwebstack-template-kit-importer-for-breakdance' );
		} elseif ( 'deactivate' === $do ) {
			$res = IWSTKI_API::license_deactivate();
			$ok  = ! is_wp_error( $res );
			$msg = $ok ? __( 'License deactivated on this site. It can be used on another site now.', 'islandwebstack-template-kit-importer-for-breakdance' ) : $res->get_error_message();
			if ( $ok ) {
				delete_option( 'iwstki_license_key' );
			}
		} elseif ( 'remove' === $do ) {
			delete_option( 'iwstki_license_key' );
			delete_transient( 'iwstki_license' );
			delete_transient( 'iwstki_builds' );
			$msg = __( 'License key removed.', 'islandwebstack-template-kit-importer-for-breakdance' );
		} elseif ( '' === $key ) {
			$ok  = false;
			$msg = __( 'Paste a license key first. Your saved key, if any, was kept.', 'islandwebstack-template-kit-importer-for-breakdance' );
		} else {
			$res = IWSTKI_API::license_activate( $key );
			if ( is_wp_error( $res ) ) {
				$ok  = false;
				$msg = $res->get_error_message();
				$d   = $res->get_error_data();
				if ( is_array( $d ) && isset( $d['key'] ) ) {
					update_option( 'iwstki_license_key', $key, false ); // The key exists but its site limit is reached.
				}
			} else {
				update_option( 'iwstki_license_key', $key, false );
				$msg = sprintf(
					/* translators: %s: what the license covers. */
					__( 'License verified: %s.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					sanitize_text_field( $res['itemName'] ?? '' )
				);
			}
		}
		self::flash( $ok ? 'success' : 'error', $msg );
		wp_safe_redirect( self::url( self::PAGE_SETTINGS ) );
		exit;
	}

	/* --------------------------------------------------------------- AJAX */

	/**
	 * Whether the current user may run an import: besides managing options,
	 * an import publishes pages, uploads images and changes menus.
	 *
	 * @return bool
	 */
	public static function can_import() {
		foreach ( array( self::CAP, 'edit_pages', 'publish_pages', 'upload_files', 'edit_theme_options' ) as $cap ) {
			if ( ! current_user_can( $cap ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Capability and nonce check for every import request.
	 */
	private static function guard() {
		if ( ! self::can_import() || ! check_ajax_referer( 'iwstki_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed. Reload the page and try again.', 'islandwebstack-template-kit-importer-for-breakdance' ) ), 403 );
		}
		if ( ! IWSTKI_API::connected() ) {
			wp_send_json_error( array( 'message' => __( 'Connect to the template library first.', 'islandwebstack-template-kit-importer-for-breakdance' ) ), 400 );
		}
	}

	/**
	 * Starts an import.
	 */
	public static function ajax_start() {
		self::guard();
		// Nonce checked in guard().
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! IWSTKI_API::valid_slug( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown kit.', 'islandwebstack-template-kit-importer-for-breakdance' ) ), 400 );
		}
		$opts = array();
		foreach ( array_keys( IWSTKI_Importer::defaults() ) as $k ) {
			$v          = isset( $_POST[ $k ] ) ? sanitize_key( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$opts[ $k ] = '' !== $v && 'false' !== $v && '0' !== $v;
		}
		$res = IWSTKI_Importer::start( $slug, $opts );
		if ( is_wp_error( $res ) ) {
			$d   = $res->get_error_data();
			$buy = is_array( $d ) && isset( $d['buy'] ) ? IWSTKI_API::store_link( $d['buy'] ) : '';
			wp_send_json_error(
				array(
					'message' => $res->get_error_message(),
					'buy'     => esc_url_raw( $buy ),
				)
			);
		}
		wp_send_json_success( $res );
	}

	/**
	 * Runs one import step.
	 */
	public static function ajax_step() {
		self::guard();
		$step = isset( $_POST['step'] ) ? sanitize_text_field( wp_unslash( $_POST['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in guard().
		$res  = IWSTKI_Importer::run( $step );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_send_json_success( $res );
	}
}
