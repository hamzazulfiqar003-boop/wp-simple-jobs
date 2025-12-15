<?php
/**
 * Plugin Name: WP Simple Jobs
 * Plugin URI:  
 * Description: A simple job board plugin.
 * Version:     1.0.0
 * Author:      Your Name
 * Text Domain: wp-simple-jobs
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Define constants
 */
define( 'WP_SIMPLE_JOBS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_SIMPLE_JOBS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_SIMPLE_JOBS_VERSION', '1.0.0' );

/**
 * Autoload main class
 */
require_once WP_SIMPLE_JOBS_PLUGIN_DIR . 'includes/class-wp-simple-jobs.php';



add_action( 'plugins_loaded', array('WP_Simple_Jobs', 'get_instance') );
