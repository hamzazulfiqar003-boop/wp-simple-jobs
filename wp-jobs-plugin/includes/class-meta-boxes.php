<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_SJ_Meta_Boxes {

    public function __construct() {
        add_action( 'add_meta_boxes_job', [ $this, 'add_meta_boxes' ] );
        add_action( 'save_post_job', [ $this, 'save_meta_boxes' ] );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'wp_sj_job_details',
            'Job Details',
            [ $this, 'render_meta_box' ],
            'job',
            'normal',
            'default'
        );
    }

    public function render_meta_box( $post ) {
		wp_nonce_field( 'wp_sj_save_job_meta', 'wp_sj_job_meta_nonce' );
        $location = get_post_meta( $post->ID, '_wp_sj_location', true );
        $job_type = get_post_meta( $post->ID, '_wp_sj_job_type', true );
        $salary   = get_post_meta( $post->ID, '_wp_sj_salary', true );
		$deadline  = get_post_meta( $post->ID, '_wp_sj_deadline', true );
        ?>
        <p>
            <label>Location:</label><br>
            <input type="text" name="wp_sj_location" value="<?php echo esc_attr($location); ?>" class="widefat" />
        </p>
        <p>
            <label>Job Type:</label><br>
            <input type="text" name="wp_sj_job_type" value="<?php echo esc_attr($job_type); ?>" class="widefat" />
        </p>

        <p>
            <label>Salary:</label><br>
            <input type="text" name="wp_sj_salary" value="<?php echo esc_attr($salary); ?>" class="widefat" />
        </p>
        <p>
            <label>Deadline:</label><br>
            <input type="date" name="wp_sj_deadline" value="<?php echo esc_attr($deadline); ?>" class="widefat" />
        </p>
        <?php
    }

    public function save_meta_boxes( $post_id ) {
        if ( isset($_POST['wp_sj_location']) ) {
            update_post_meta( $post_id, '_wp_sj_location', sanitize_text_field($_POST['wp_sj_location']) );
        }
        if ( isset($_POST['wp_sj_job_type']) ) {
            update_post_meta( $post_id, '_wp_sj_job_type', sanitize_text_field($_POST['wp_sj_job_type']) );
        }
        if ( isset($_POST['wp_sj_salary']) ) {
            update_post_meta( $post_id, '_wp_sj_salary', sanitize_text_field($_POST['wp_sj_salary']) );
        }
		if ( isset($_POST['wp_sj_deadline']) ) {
			update_post_meta( $post_id, '_wp_sj_deadline', sanitize_text_field($_POST['wp_sj_deadline']) );
		}
    }
}
