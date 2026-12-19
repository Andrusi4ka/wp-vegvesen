<?php
/**
 * Plugin Name:       WP Vegvesen
 * Plugin URI:        https://github.com/Andrusi4ka/wp-vegvesen
 * Description:       Vehicle lookup in Statens vegvesen by registration number or VIN. Provides variables (shortcodes and tokens), ready-made blocks and WPBakery elements that follow the theme's styling.
 * Version:           1.6.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Relevant AS
 * Author URI:        https://relevant.no
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bruktdeler-vegvesen
 * Domain Path:       /languages
 * Update URI:        https://github.com/Andrusi4ka/wp-vegvesen
 */

// "Update URI": updates come from this plugin's GitHub releases (bv_updates()),
// never from a wordpress.org plugin that happens to share the folder name.

defined( 'ABSPATH' ) || exit;

define( 'BV_VERSION', '1.6.0' );
define( 'BV_REPOSITORY', 'https://github.com/Andrusi4ka/wp-vegvesen/' );
define( 'BV_FILE', __FILE__ );
define( 'BV_DIR', plugin_dir_path( __FILE__ ) );
define( 'BV_URL', plugin_dir_url( __FILE__ ) );

// Reports to Relevant (beacon/README.md): never on the site's own pages. The capability is BV_Settings::CAP.
require_once BV_DIR . 'beacon/load.php';
Relevant_Beacon_Loader::plugin( 'wp-vegvesen', __FILE__, 'WP Vegvesen', 'bv_access', 'Andrusi4ka/wp-vegvesen' );

require_once BV_DIR . 'includes/class-bv-settings.php';
require_once BV_DIR . 'includes/class-bv-icons.php';
require_once BV_DIR . 'includes/class-bv-fields.php';
require_once BV_DIR . 'includes/class-bv-api.php';
require_once BV_DIR . 'includes/class-bv-context.php';
require_once BV_DIR . 'includes/class-bv-render.php';
require_once BV_DIR . 'includes/class-bv-shortcodes.php';
require_once BV_DIR . 'includes/class-bv-rest.php';

// Who sees WP Vegvesen: administrators + the roles chosen in Settings (also allowed to save them).
// Not only in the admin: the daily report (cron) counts who has access.
add_filter( 'user_has_cap', array( 'BV_Settings', 'grant_access' ), 10, 4 );

if ( is_admin() ) {
	require_once BV_DIR . 'includes/class-bv-admin.php';
	BV_Admin::init();
	// "What's new" window after an update (changes from readme.txt).
	require_once BV_DIR . 'includes/class-bv-whats-new.php';
	BV_Whats_New::init();
}

// English is the source language; translations live in /languages (Norwegian bokmål included).
add_action( 'init', array( 'BV_Settings', 'load_textdomain' ), 0 );

/**
 * Whether this copy is a git working copy (a ".git" folder in it): an update replaces the
 * whole folder and would wipe the work in progress, so such a copy is never offered updates.
 */
function bv_is_working_copy() {
	return (bool) apply_filters( 'bv_is_working_copy', file_exists( BV_DIR . '.git' ) );
}

/**
 * Updates from GitHub: a new release (tag "vX.Y.Z" with the wp-vegvesen.zip and update.json made by
 * .github/workflows/release.yml) shows up under Plugins like any other update.
 * "View details" is filled from readme.txt (description, installation, FAQ, changelog).
 * The site reads the release's update.json (.github/update-json.php), a plain file: GitHub's API
 * allows 60 requests an hour from one server, too few for many sites with many plugins on it
 * ("HTTP status code: 403"). Not for a git working copy.
 */
function bv_updates() {
	$library = BV_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
	// Only where WordPress looks for updates: the admin and its cron.
	if ( ( ! is_admin() && ! wp_doing_cron() ) || ! file_exists( $library ) || bv_is_working_copy() ) {
		return;
	}
	require_once $library;

	$checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( BV_REPOSITORY . 'releases/latest/download/update.json', BV_FILE, 'wp-vegvesen' );
	// A file takes no questions: nothing about the site (its versions, its language) goes with the request.
	$checker->addQueryArgFilter( '__return_empty_array' );
}
add_action( 'plugins_loaded', 'bv_updates' );

BV_Context::init();
BV_Shortcodes::init();
BV_Rest::init();

add_action( 'wp_enqueue_scripts', function () {
	// Version + file time, so browsers fetch a file again whenever it changes.
	$ver = function ( $path ) {
		$time = @filemtime( BV_DIR . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return $time ? BV_VERSION . '.' . $time : BV_VERSION;
	};
	wp_register_style( 'bv', BV_URL . 'assets/css/bv.css', array(), $ver( 'assets/css/bv.css' ) );
	wp_register_script( 'bv', BV_URL . 'assets/js/bv.js', array(), $ver( 'assets/js/bv.js' ), true );
	// Scroll to the result after a search (only when a number is in the address, never inside page builders).
	wp_add_inline_script( 'bv', 'window.bvConfig = ' . wp_json_encode( array(
		'scroll' => BV_Settings::get( 'scroll' ) && '' !== BV_Context::requested() && ! BV_Context::is_builder_preview(),
		'offset' => (string) BV_Settings::get( 'scroll_offset' ),
	) ) . ';', 'before' );

	$color = BV_Settings::get( 'primary_color' );
	if ( $color ) {
		wp_add_inline_style( 'bv', '.bv{--bv-primary:' . esc_attr( $color ) . ';}' );
	}
} );

// WPBakery elements (loaded only when WPBakery is active – works with any theme).
add_action( 'vc_before_init', function () {
	require_once BV_DIR . 'includes/integrations/class-bv-wpbakery.php';
	BV_WPBakery::init();
} );

register_activation_hook( __FILE__, function () {
	BV_Settings::maybe_create_result_page();
	BV_Context::add_rewrite();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * Hjelpefunksjon for temaer/utviklere: hent normaliserte data for gjeldende kjøretøy.
 *
 * @param string|null $field Feltnøkkel, eller null for alle felt.
 * @return mixed
 */
function bv_vehicle( $field = null ) {
	$lookup = BV_Context::current();
	if ( ! $lookup || 'funnet' !== $lookup['status'] ) {
		return null;
	}
	return null === $field ? $lookup['data'] : ( $lookup['data'][ $field ] ?? null );
}
