<?php
/**
 * Plugin Name:       IslandWebStack Template Kit Importer for Breakdance
 * Plugin URI:        https://bd-templates.islandwebstack.com
 * Description:       Browse a library of website template kits and import their pages, header, footer, 404 page, styles and menu as editable Breakdance 3 elements, with your customer's business details swapped in.
 * Version:           1.0.7
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            IslandWebStack
 * Author URI:        https://islandwebstack.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       islandwebstack-template-kit-importer-for-breakdance
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IWSTKI_VERSION', '1.0.7' );
define( 'IWSTKI_FILE', __FILE__ );
define( 'IWSTKI_DIR', plugin_dir_path( __FILE__ ) );
define( 'IWSTKI_URL', plugin_dir_url( __FILE__ ) );
if ( ! defined( 'IWSTKI_STORE_URL' ) ) {
	define( 'IWSTKI_STORE_URL', 'https://bd-templates.islandwebstack.com' );
}

require_once IWSTKI_DIR . 'includes/class-iwstki-api.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-breakdance.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-brand.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-importer.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-builds.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-frontend.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-admin.php';
require_once IWSTKI_DIR . 'includes/class-iwstki-upgrade.php';

IWSTKI_Frontend::init();
if ( is_admin() ) {
	IWSTKI_Admin::init();
	IWSTKI_Upgrade::init();
}

register_activation_hook( __FILE__, array( 'IWSTKI_Upgrade', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'IWSTKI_API', 'clear_cache' ) );
