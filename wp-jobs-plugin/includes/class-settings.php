<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WP_SJ_Settings {

    private $option_name='wp_sj_settings';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_settings_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
    }

    public function register_settings_page() {
        add_options_page(
            'Simple Jobs Settings',
            'Simple Jobs',
            'manage_options',
            'wp-simple-jobs',
            [ $this, 'settings_page_html' ]
        );
    }

    public function register_settings() {
        register_setting( 'wp_sj_settings_group', $this->option_name );

        add_settings_section(
            'wp_sj_main_section',
            'General Settings',
            null,
            'wp-simple-jobs'
        );

        add_settings_field(
            'wp_sj_email',
            'Notification Email',
            [ $this, 'email_field_html' ],
            'wp-simple-jobs',
            'wp_sj_main_section'
        );
        add_settings_field(
            'wp_sj_cv_size',
            'CV Size',
            [ $this, 'CV_field_html' ],
            'wp-simple-jobs',
            'wp_sj_main_section'
        );
        add_settings_field(
            'wp_sj_cv_types',
            'CV Types',
            [ $this, 'CV_types_field_html' ],
            'wp-simple-jobs',
            'wp_sj_main_section'
        );
        add_settings_field(
          'jobs_per_page',
          'Jobs Per Page',
          [ $this, 'wp_sj_jobs_per_page_callback' ],
          'wp-simple-jobs',
          'wp_sj_main_section'
      );


    }

    public function email_field_html() {
        $options = get_option( $this->option_name,[] );
        $value = esc_attr( $options['wp_sj_email'] ?? '' );
        echo "<input type='email' name='{$this->option_name}[wp_sj_email]' value='{$value}' class='regular-text' />";
    }
    public function CV_field_html() {
        $options = get_option( $this->option_name,[] );
        $value = esc_attr( $options['wp_sj_cv_size'] ?? '' );
        echo "<input type='number' name='{$this->option_name}[wp_sj_cv_size]' value='{$value}' class='regular-text' />";
    }
    public function CV_types_field_html() {
        $options = get_option( $this->option_name,[] );
        $value = esc_attr( $options['wp_sj_cv_types'] ?? '' );
        echo "<input type='text' name='{$this->option_name}[wp_sj_cv_types]' value='{$value}' class='regular-text' />";
    }
    public function wp_sj_jobs_per_page_callback() {
        $options = get_option( $this->option_name,[] );
        $value = esc_attr( $options['jobs_per_page'] ?? '' );
        echo "<input type='text' name='{$this->option_name}[jobs_per_page]' value='{$value}' class='regular-text' />";
    }
  

    public function settings_page_html() {
        ?>
        <div class="wrap">
            <h1>WP Simple Jobs — Settings</h1>

            <form action="options.php" method="POST">
                <?php
                    settings_fields( 'wp_sj_settings_group' );
                    do_settings_sections( 'wp-simple-jobs' );
                    submit_button();
                ?>
            </form>
        </div>
        <?php
    }

}
