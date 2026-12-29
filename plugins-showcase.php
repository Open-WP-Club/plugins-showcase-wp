<?php

/**
 * Plugin Name: Plugins Showcase
 * Tested up to: 7.1.4
 * Plugin URI: https://github.com/Open-WP-Club/plugins-showcase-wp
 * Description: Display GitHub organization repositories as plugin showcase pages with search and Gutenberg blocks.
 * Version: 1.1.3
 * Author: OpenWPClub.com
 * Author URI: https://OpenWPClub.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: plugins-showcase
 * Domain Path: /languages
 * Requires at least: 6.8
 * Requires PHP: 8.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PLUGINS_SHOWCASE_VERSION', '1.1.3' );
define( 'PLUGINS_SHOWCASE_PATH', plugin_dir_path( __FILE__ ) );
define( 'PLUGINS_SHOWCASE_URL', plugin_dir_url( __FILE__ ) );

// Include required files
require_once PLUGINS_SHOWCASE_PATH . 'includes/github-api.php';
require_once PLUGINS_SHOWCASE_PATH . 'includes/post-type.php';
require_once PLUGINS_SHOWCASE_PATH . 'includes/sync.php';
require_once PLUGINS_SHOWCASE_PATH . 'includes/blocks.php';
require_once PLUGINS_SHOWCASE_PATH . 'admin/admin.php';

/**
 * Main Plugin Class
 */
class Plugins_Showcase {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'init' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

        // Initialize components
        Plugins_Showcase_Post_Type::get_instance();
        Plugins_Showcase_Blocks::get_instance();

        if ( is_admin() ) {
            Plugins_Showcase_Admin::get_instance();
        }
    }

    public function init() {
        load_plugin_textdomain( 'plugins-showcase', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }

    /**
     * Register the front-end assets, and load them in the head on the
     * screens that show the plugin's markup: a single showcase plugin, the
     * showcase archive, or a post or page that holds one of the blocks.
     */
    public function enqueue_frontend_assets() {
        self::register_frontend_assets();

        if ( self::page_needs_assets() ) {
            self::load_frontend_assets();
        }
    }

    /**
     * Load the front-end assets. The block render callbacks call this too,
     * so a block placed in a widget area or a block theme template still
     * gets them (printed in the footer).
     */
    public static function load_frontend_assets() {
        self::register_frontend_assets();
        wp_enqueue_style( 'plugins-showcase-frontend' );
        wp_enqueue_script( 'plugins-showcase-frontend' );
    }

    /**
     * Whether the current request shows the plugin's markup in its main content.
     */
    private static function page_needs_assets() {
        if ( is_singular( Plugins_Showcase_Post_Type::POST_TYPE ) || is_post_type_archive( Plugins_Showcase_Post_Type::POST_TYPE ) ) {
            return true;
        }

        if ( ! is_singular() ) {
            return false;
        }

        $post = get_queried_object();

        return $post instanceof WP_Post
            && ( has_block( 'plugins-showcase/plugins-grid', $post ) || has_block( 'plugins-showcase/single-plugin', $post ) );
    }

    /**
     * Register the front-end script and stylesheet.
     */
    private static function register_frontend_assets() {
        if ( wp_script_is( 'plugins-showcase-frontend', 'registered' ) ) {
            return;
        }

        wp_register_style(
            'plugins-showcase-frontend',
            PLUGINS_SHOWCASE_URL . 'assets/css/frontend.css',
            array(),
            PLUGINS_SHOWCASE_VERSION
        );

        wp_register_script(
            'plugins-showcase-frontend',
            PLUGINS_SHOWCASE_URL . 'assets/js/frontend.js',
            array(),
            PLUGINS_SHOWCASE_VERSION,
            true
        );

        wp_localize_script( 'plugins-showcase-frontend', 'pluginsShowcase', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'plugins_showcase_nonce' ),
            'restUrl' => rest_url( 'plugins-showcase/v1/' ),
        ) );
    }
}

// Initialize plugin
add_action( 'plugins_loaded', array( 'Plugins_Showcase', 'get_instance' ) );

// Activation hook
register_activation_hook( __FILE__, function() {
    Plugins_Showcase_Post_Type::get_instance()->register_post_type();
    flush_rewrite_rules();
} );

// Deactivation hook
register_deactivation_hook( __FILE__, function() {
    wp_clear_scheduled_hook( 'plugins_showcase_scheduled_sync' );
    flush_rewrite_rules();
} );
