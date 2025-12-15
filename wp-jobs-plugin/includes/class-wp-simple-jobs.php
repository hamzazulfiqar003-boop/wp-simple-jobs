<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}



final class WP_Simple_Jobs {
	public $settings;
    public $post_types;
    public $meta_boxes;
    public $applications;
    public $frontend;
	private static $instance = null;
	private function __construct() {
        $this->load_dependencies();
        $this->init_components();
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
        // $this->load_textdomain();
    }
	private function load_dependencies(){
		require_once WP_SIMPLE_JOBS_PLUGIN_DIR . 'includes/class-settings.php';
		require_once WP_SIMPLE_JOBS_PLUGIN_DIR . 'includes/class-post-types.php';
		require_once WP_SIMPLE_JOBS_PLUGIN_DIR . 'includes/class-meta-boxes.php';
		require_once WP_SIMPLE_JOBS_PLUGIN_DIR . 'includes/class-frontend.php';
		require_once WP_SIMPLE_JOBS_PLUGIN_DIR . 'includes/class-applications.php';
	}
	public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
	private function init_components() {
        $this->post_types = new WP_SJ_Post_Types();
        $this->meta_boxes = new WP_SJ_Meta_Boxes();
        $this->applications = new WP_SJ_Applications();
        $this->settings = new WP_SJ_Settings();
        $this->frontend = new WP_SJ_Frontend();
    }
    public function enqueue_styles() {
        wp_enqueue_style(
            'wp-simple-jobs-style', // Handle
            WP_SIMPLE_JOBS_PLUGIN_URL . 'assets/wp-simple-jobs-style.css', // URL
            array(), // Dependencies
            filemtime( WP_SIMPLE_JOBS_PLUGIN_DIR . 'assets/wp-simple-jobs-style.css' ) // Version based on file modification time
        );
    }
	public static function activate() {
        // register CPTs so rewrite rules can be flushed
        $cpt = new WP_SJ_Post_Types();
        $cpt->register_post_types();
        $cpt->register_taxonomies();
        

        // default options
        if ( false === get_option( 'wp_sj_settings' ) ) {
            $defaults = array(
                'notification_email' => get_option( 'admin_email' ),
                'max_cv_size' => 2 * 1024 * 1024, // 2MB
                'allowed_file_types' => 'pdf,doc,docx',
                'jobs_per_page' => 10,
            );
            add_option( 'wp_sj_settings', $defaults );
        }

        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }
}