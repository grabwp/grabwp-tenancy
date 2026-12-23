<?php
/**
 * Plugin Name: GrabWP Tenancy
 * Plugin URI: https://grabwp.com/tenancy
 * Description: Foundation multi-tenant WordPress solution with shared MySQL database and separated uploads. Designed to be extended by GrabWP Tenancy Pro for advanced features.
 * Version: 1.1.20
 * Author: GrabWP
 * Author URI: https://grabwp.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: grabwp-tenancy
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 7.1
 * Requires PHP: 7.4
 *
 * @package GrabWP_Tenancy
 * @since 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Mainsite pseudo-ID used as clone source.
if ( ! defined( 'GRABWP_MAINSITE_ID' ) ) {
	define( 'GRABWP_MAINSITE_ID', '__mainsite__' );
}

// Define plugin constants
define( 'GRABWP_TENANCY_VERSION', '1.1.20' );
define( 'GRABWP_TENANCY_PLUGIN_FILE', __FILE__ );
define( 'GRABWP_TENANCY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
// Use content_url() to avoid symlink path resolution issues on some hosts
define( 'GRABWP_TENANCY_PLUGIN_URL', content_url( '/plugins/' . basename( __DIR__ ) . '/' ) );
define( 'GRABWP_TENANCY_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Plugin text domain loading
 *
 * Note: Since WordPress 4.6, load_plugin_textdomain() is no longer needed
 * for plugins hosted on WordPress.org. WordPress automatically loads
 * translations as needed.
 *
 * @since 1.0.0
 */

/**
 * Main GrabWP Tenancy Plugin Class
 *
 * @since 1.0.0
 */
final class GrabWP_Tenancy {

	/**
	 * Plugin instance
	 *
	 * @var GrabWP_Tenancy
	 * @since 1.0.0
	 */
	private static $instance = null;

	/**
	 * Plugin version
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public $version = GRABWP_TENANCY_VERSION;

	/**
	 * Plugin directory
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public $plugin_dir = GRABWP_TENANCY_PLUGIN_DIR;

	/**
	 * Plugin URL
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public $plugin_url = GRABWP_TENANCY_PLUGIN_URL;

	/**
	 * Current tenant ID
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public $tenant_id = '';

	/**
	 * Whether current request is for a tenant
	 *
	 * @var bool
	 * @since 1.0.0
	 */
	public $is_tenant = false;

	/**
	 * Get plugin instance
	 *
	 * @since 1.0.0
	 * @return GrabWP_Tenancy
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->init_hooks();
		$this->load_dependencies();
		$this->init();
	}

	/**
	 * Initialize hooks
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ) );
		add_action( 'plugins_loaded', array( $this, 'init_thinkrank' ), 20 );
		add_action( 'activated_plugin', array( $this, 'activate_thinkrank' ) );
		add_action( 'init', array( $this, 'init' ) );

		// Activation and deactivation hooks
		require_once GRABWP_TENANCY_PLUGIN_DIR . 'includes/class-grabwp-tenancy-installer.php';
		// Removed activation/deactivation hook registration from here
	}

	/** Initialize ThinkRank compatibility on every site where it is active. */
	public function init_thinkrank() {
		if ( defined( 'THINKRANK_VERSION' ) ) {
			require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-thinkrank.php';
			GrabWP_Tenancy_ThinkRank::register();
		}
	}

	/** Handle ThinkRank's first activation, when it was not active at plugins_loaded. */
	public function activate_thinkrank( $plugin ) {
		if ( defined( 'THINKRANK_PLUGIN_BASENAME' ) && THINKRANK_PLUGIN_BASENAME === $plugin ) {
			$this->init_thinkrank();
			GrabWP_Tenancy_ThinkRank::force_dynamic();
		}
	}

	/**
	 * Load plugin dependencies
	 *
	 * @since 1.0.0
	 */
	private function load_dependencies() {

		// Fallback: ensure early-loading helpers are defined even when wp-config.php
		// does not include load.php.
		if ( ! defined( 'GRABWP_TENANCY_LOADED' ) ) {
			require_once $this->plugin_dir . 'load-helper.php';
		}

		// Load MU plugin functionality
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-path-manager.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-logger.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-sanitize.php';
		// Load core classes
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-loader.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-tenant.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-settings.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-admin.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-admin-notice.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-integrity-watchdog.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-tenant-crud.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-management.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-tenant-tags-admin.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-routing.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-tenant-installer.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-setup-wizard.php';
		require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-diagnostics.php';

		
		
	}

	/**
	 * Initialize plugin
	 *
	 * @since 1.0.0
	 */
	public function init() {
		// Record constants already set by wp-config.php before GrabWP defines any.
		GrabWP_Tenancy_Settings::capture_preset_constants();

		// Set tenant context from early loading
		$this->tenant_id = defined( 'GRABWP_TENANCY_TENANT_ID' ) ? GRABWP_TENANCY_TENANT_ID : '';
		$this->is_tenant = defined( 'GRABWP_TENANCY_IS_TENANT' ) ? GRABWP_TENANCY_IS_TENANT : false;

		// Admin-only read-only diagnostics route (tenants answer it with a refusal).
		GrabWP_Tenancy_Diagnostics::register();

		// Single decision point - no more scattered checks
		if ( $this->is_tenant() ) {
			$this->init_tenant_only();
		} else {
			$this->init_main_site_full();
		}

		// Allow pro plugin to extend
		do_action( 'grabwp_tenancy_init', $this );
	}

	/**
	 * Initialize only what's needed on tenant sites
	 * Minimal footprint for tenant sites
	 *
	 * @since 1.0.0
	 */
	private function init_tenant_only() {
		if ( function_exists( 'grabwp_tenancy_maybe_handle_domain_verify_probe' ) ) {
			grabwp_tenancy_maybe_handle_domain_verify_probe();
		}

		// Only load loader for admin token handling
		if ( class_exists( 'GrabWP_Tenancy_Loader' ) ) {
			new GrabWP_Tenancy_Loader( $this );
		}

		// Defer settings application to plugins_loaded priority 20 so Pro (and
		// other plugins) can filter effective values at priority 10 first.
		add_action( 'plugins_loaded', array( $this, 'apply_tenant_settings' ), 20 );

		// Tenant requests never write the shared root .htaccess / web.config.
		// Rewrite rules still update in the tenant DB, so routing keeps working.
		add_filter( 'flush_rewrite_rules_hard', '__return_false' );

		// Integrity watchdog: restore shared files changed by tenant write
		// requests. Front-end GET/HEAD requests never register it.
		if ( GrabWP_Tenancy_Integrity_Watchdog::is_watched_request() ) {
			add_action( 'shutdown', array( 'GrabWP_Tenancy_Integrity_Watchdog', 'check' ), 0 );
		}

		// Allow pro plugin to extend tenant functionality
		do_action( 'grabwp_tenancy_init_tenant_only', $this );

	}

	/**
	 * Resolve an effective tenant setting (global, optionally filtered).
	 *
	 * @since  1.1.5
	 * @param  string $key Setting key.
	 * @return mixed
	 */
	private function get_effective_setting( $key ) {
		$settings  = GrabWP_Tenancy_Settings::get_instance();
		$tenant_id = $this->get_tenant_id();
		return apply_filters( 'grabwp_tenancy_effective_setting', $settings->get( $key ), $key, $tenant_id );
	}

	/**
	 * Apply tenant capability settings.
	 *
	 * Defines WordPress constants and hooks menus based on saved settings.
	 * Runs on plugins_loaded priority 20 so filters can supply overrides.
	 *
	 * @since 1.1.0
	 */
	public function apply_tenant_settings() {
		static $applied = false;
		if ( $applied || ! $this->is_tenant() ) {
			return;
		}
		$applied = true;

		// DISALLOW_FILE_MODS — controls plugin/theme install, update, and deletion.
		if ( ! defined( 'DISALLOW_FILE_MODS' ) ) {
			define( 'DISALLOW_FILE_MODS', $this->get_effective_setting( 'disallow_file_mods' ) );
		}

		// DISALLOW_FILE_EDIT — controls the built-in theme/plugin editor.
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', $this->get_effective_setting( 'disallow_file_edit' ) );
		}

		// Remove admin menus for plugin/theme management if configured.
		if ( $this->get_effective_setting( 'hide_plugin_management' ) || $this->get_effective_setting( 'hide_theme_management' ) ) {
			add_action( 'admin_menu', array( $this, 'remove_tenant_admin_menus' ), 999 );
			add_action( 'admin_bar_menu', array( $this, 'remove_tenant_admin_bar_nodes' ), 999 );
		}

		// Hide only Appearance > Themes; skipped when the whole Appearance menu is hidden.
		if ( $this->get_effective_setting( 'hide_theme_switching' ) ) {
			require_once $this->plugin_dir . 'includes/class-grabwp-tenancy-theme-screen-lock.php';
			GrabWP_Tenancy_Theme_Screen_Lock::maybe_register( $this->get_effective_setting( 'hide_theme_management' ), true );
		}

		// DISABLE_WP_CRON — tenants use system cron or main-site scheduler.
		if ( ! defined( 'DISABLE_WP_CRON' ) ) {
			define( 'DISABLE_WP_CRON', $this->get_effective_setting( 'disable_wp_cron' ) );
		}

		// XML-RPC — block entirely to reduce attack surface.
		if ( $this->get_effective_setting( 'disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
		}

		// WP_POST_REVISIONS — limit stored revisions.
		if ( ! defined( 'WP_POST_REVISIONS' ) ) {
			define( 'WP_POST_REVISIONS', (int) $this->get_effective_setting( 'wp_post_revisions' ) );
		}

		// EMPTY_TRASH_DAYS — auto-empty trash sooner.
		if ( ! defined( 'EMPTY_TRASH_DAYS' ) ) {
			define( 'EMPTY_TRASH_DAYS', (int) $this->get_effective_setting( 'empty_trash_days' ) );
		}

		// WP_HTTP_BLOCK_EXTERNAL — opt-in external request blocking.
		if ( ! defined( 'WP_HTTP_BLOCK_EXTERNAL' ) ) {
			define( 'WP_HTTP_BLOCK_EXTERNAL', $this->get_effective_setting( 'wp_http_block_external' ) );
		}

		if ( ! defined( 'WP_ACCESSIBLE_HOSTS' ) && $this->get_effective_setting( 'wp_http_block_external' ) ) {
			define( 'WP_ACCESSIBLE_HOSTS', $this->get_effective_setting( 'wp_accessible_hosts' ) );
		}

		// Hide GrabWP plugins from the tenant plugin list when configured.
		$this->hide_grabwp_plugin_from_tenant_admin();
	}

	/**
	 * Remove plugin and theme admin menus from tenant dashboards.
	 *
	 * @since 1.1.0
	 */
	public function remove_tenant_admin_menus() {
		if ( $this->get_effective_setting( 'hide_plugin_management' ) ) {
			remove_menu_page( 'plugins.php' );
		}

		if ( $this->get_effective_setting( 'hide_theme_management' ) ) {
			remove_menu_page( 'themes.php' );
		}
	}

	/**
	 * Remove plugin/theme toolbar items on tenant sites (mirrors remove_tenant_admin_menus).
	 *
	 * Core registers node IDs `plugins` and `themes` on the admin bar (e.g. under the site name on the front end).
	 *
	 * @since 1.1.0
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public function remove_tenant_admin_bar_nodes( $wp_admin_bar ) {
		if ( ! $wp_admin_bar instanceof WP_Admin_Bar ) {
			return;
		}

		if ( $this->get_effective_setting( 'hide_plugin_management' ) ) {
			$wp_admin_bar->remove_node( 'plugins' );
		}

		if ( $this->get_effective_setting( 'hide_theme_management' ) ) {
			$wp_admin_bar->remove_node( 'themes' );
		}
	}

	/**
	 * Initialize full plugin functionality for main site
	 * Complete management interface
	 *
	 * @since 1.0.0
	 */
	private function init_main_site_full() {
		// Load all components for main site
		$this->init_loader();
		$this->init_admin();
		GrabWP_Tenancy_Admin_Notice::register();
		GrabWP_Tenancy_Management::register();
		GrabWP_Tenancy_Tenant_Tags_Admin::register();

		// Shared-file lock: let legitimate main-site writes through, then re-lock.
		add_filter( 'flush_rewrite_rules_hard', array( 'GrabWP_Tenancy_Installer', 'allow_hard_flush' ), 999 );
		add_action( 'load-options-permalink.php', array( 'GrabWP_Tenancy_Installer', 'on_permalink_screen' ) );
		add_action( 'admin_notices', array( 'GrabWP_Tenancy_Integrity_Watchdog', 'show_notice' ) );
		add_action( 'admin_init', array( 'GrabWP_Tenancy_Installer', 'maybe_auto_protect' ) );

		// Register /{prefix}/[tenant-id] URL path routing
		add_action( 'init', array( $this, 'register_site_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'register_site_query_vars' ) );

		// Allow pro plugin to extend main site functionality
		do_action( 'grabwp_tenancy_init_main_site_full', $this );
	}

	/**
	 * Register rewrite rule for /{prefix}/[tenant-id] path routing.
	 * WordPress writes this to .htaccess automatically on flush_rewrite_rules().
	 * Fallback: use ?site=[tenant-id] when mod_rewrite is unavailable.
	 *
	 * @since 1.1.0
	 */
	public function register_site_rewrite_rules() {
		$prefix = grabwp_tenancy_get_path_prefix();
		add_rewrite_rule(
			'^' . preg_quote( $prefix, '/' ) . '/([a-z0-9](?:[a-z0-9-]*[a-z0-9])?)(/.*)?$',
			'index.php?site=$matches[1]',
			'top'
		);
	}

	/**
	 * Register 'site' as a recognized WordPress query variable.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 * @since 1.1.0
	 */
	public function register_site_query_vars( $vars ) {
		$vars[] = 'site';
		return $vars;
	}

	/**
	 * Initialize loader component
	 *
	 * @since 1.0.0
	 */
	private function init_loader() {
		if ( class_exists( 'GrabWP_Tenancy_Loader' ) ) {
			new GrabWP_Tenancy_Loader( $this );
		}
	}

	/**
	 * Initialize admin component
	 *
	 * @since 1.0.0
	 */
	private function init_admin() {
		static $admin_initialized = false;

		if ( ! $admin_initialized && is_admin() && class_exists( 'GrabWP_Tenancy_Admin' ) ) {
			new GrabWP_Tenancy_Admin( $this );
			$admin_initialized = true;
		}
	}


	/**
	 * Hide GrabWP plugins from tenant admin dashboards
	 * Prevents tenants from accidentally deactivating GrabWP plugins
	 *
	 * @since 1.0.0
	 */
	private function hide_grabwp_plugin_from_tenant_admin() {
		if ( $this->get_effective_setting( 'hide_grabwp_plugins' ) ) {
			add_filter( 'all_plugins', array( $this, 'filter_grabwp_plugin_from_list' ) );
		}
	}

	/**
	 * Filter plugins list to hide GrabWP plugins on tenant sites (kept for callers of the old name).
	 *
	 * @since 1.0.0
	 * @param array $plugins All plugins list
	 * @return array Filtered plugins list
	 */
	public function filter_pro_plugin_from_list( $plugins ) {
		return $this->filter_grabwp_plugin_from_list( $plugins );
	}

	/**
	 * Filter plugins list to hide every GrabWP plugin on tenant sites
	 *
	 * Matches any plugin whose folder slug (or single-file name) starts with
	 * grabwp- or grabwp_, so new GrabWP add-ons are hidden without a list update.
	 *
	 * @since 1.0.0
	 * @param array $plugins All plugins list
	 * @return array Filtered plugins list
	 */
	public function filter_grabwp_plugin_from_list( $plugins ) {
		foreach ( array_keys( (array) $plugins ) as $plugin_file ) {
			$slug = dirname( $plugin_file );
			$slug = strtolower( '.' === $slug ? basename( $plugin_file, '.php' ) : $slug );
			if ( 0 === strpos( $slug, 'grabwp-' ) || 0 === strpos( $slug, 'grabwp_' ) ) {
				unset( $plugins[ $plugin_file ] );
			}
		}

		// Hide SQLite plugin: accidental activate/deactivate breaks all SQLite-backed sites
		unset( $plugins['sqlite-database-integration/load.php'] );

		return $plugins;
	}

	/**
	 * Plugin loaded hook
	 *
	 * @since 1.0.0
	 */
	public function on_plugins_loaded() {
		// Check for pro plugin after all plugins are loaded
		add_action( 'init', array( $this, 'check_pro_plugin' ), 5 );
	}

	/**
	 * Check if pro plugin is active
	 *
	 * @since 1.0.0
	 */
	public function check_pro_plugin() {
		// Only define the constant if it hasn't been defined yet.
		if ( ! defined( 'GRABWP_TENANCY_PRO_ACTIVE' ) ) {
			if ( class_exists( 'GrabWP_Tenancy_Pro' ) ) {
				define( 'GRABWP_TENANCY_PRO_ACTIVE', true );
			} else {
				define( 'GRABWP_TENANCY_PRO_ACTIVE', false );
			}
		}
	}

	/**
	 * Plugin activation
	 *
	 * @since 1.0.0
	 */
	public function activate() {
		if ( class_exists( 'GrabWP_Tenancy_Installer' ) ) {
			GrabWP_Tenancy_Installer::activate();
		}

		flush_rewrite_rules();

		// Shared-file protection is on by default (after all activation writes).
		if ( ! $this->is_tenant && class_exists( 'GrabWP_Tenancy_Installer' )
			&& apply_filters( 'grabwp_tenancy_auto_protect_shared_files', true ) ) {
			GrabWP_Tenancy_Installer::protect_shared_files();
		}
		// First activation on a site without tenants opens the setup wizard once.
		if ( ! $this->is_tenant && class_exists( 'GrabWP_Tenancy_Setup_Wizard' ) ) {
			GrabWP_Tenancy_Setup_Wizard::maybe_queue_redirect( 'base', 0 === count( GrabWP_Tenancy_Tenant_Installer::get_tenant_mappings() ) );
		}
		do_action( 'grabwp_tenancy_activate' );
	}

	/**
	 * Plugin deactivation
	 *
	 * @since 1.0.0
	 */
	public function deactivate() {
		if ( class_exists( 'GrabWP_Tenancy_Installer' ) ) {
			GrabWP_Tenancy_Installer::deactivate();
		}

		flush_rewrite_rules();
		do_action( 'grabwp_tenancy_deactivate' );
	}

	/**
	 * Get current tenant ID
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function get_tenant_id() {
		return $this->tenant_id;
	}

	/**
	 * Check if current request is for a tenant
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function is_tenant() {
		return $this->is_tenant;
	}

}

/**
 * Get main plugin instance
 *
 * @since 1.0.0
 * @return GrabWP_Tenancy
 */
function grabwp_tenancy() {
	return GrabWP_Tenancy::instance();
}

// Initialize plugin
$grabwp_tenancy_instance = grabwp_tenancy();

// Register activation and deactivation hooks.
// When the MU loader loads a symlinked Base, plugin_basename() keeps the real
// path, so the hook WordPress fires never runs. Register against the path
// under WP_PLUGIN_DIR when that file exists.
$grabwp_tenancy_hook_file    = __FILE__;
$grabwp_tenancy_via_plugins = defined( 'WP_PLUGIN_DIR' )
	? WP_PLUGIN_DIR . '/grabwp-tenancy/' . basename( __FILE__ )
	: '';
if ( '' !== $grabwp_tenancy_via_plugins && file_exists( $grabwp_tenancy_via_plugins ) ) {
	$grabwp_tenancy_hook_file = $grabwp_tenancy_via_plugins;
}
register_activation_hook( $grabwp_tenancy_hook_file, array( $grabwp_tenancy_instance, 'activate' ) );
register_deactivation_hook( $grabwp_tenancy_hook_file, array( $grabwp_tenancy_instance, 'deactivate' ) );
unset( $grabwp_tenancy_hook_file, $grabwp_tenancy_via_plugins );


