<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WP_SJ_Frontend {

    public function __construct() { 
        add_shortcode( 'wp_simple_jobs', [ $this, 'shortcode_jobs' ] );
        add_action( 'template_redirect', [ $this, 'maybe_handle_application' ] );
        add_filter( 'the_content', [ $this, 'single_job_content' ] ); 
    }

    public function shortcode_jobs( $atts ) {
        $opts = get_option( 'wp_sj_settings' );
        $per_page = isset( $opts['jobs_per_page'] ) ? absint( $opts['jobs_per_page'] ) : 10;
        $paged = 1;
        if ( get_query_var('paged') ) {
            $paged = absint( get_query_var('paged') );
        } elseif ( get_query_var('page') ) {
            $paged = absint( get_query_var('page') );
        } elseif ( isset($_GET['paged']) ) {
            $paged = absint( $_GET['paged'] );
        }

        $query_args = [
            'post_type'      => 'job',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
        ];

        // Basic filter handling (job_type, location, remote) via GET
        if ( ! empty( $_GET['wp_sj_location'] ) ) {
            $query_args['meta_query'][] = [
                'key'     => '_wp_sj_location',
                'value'   => sanitize_text_field( wp_unslash( $_GET['wp_sj_location'] ) ),
                'compare' => 'LIKE',
            ];
        }
        if ( ! empty( $_GET['wp_sj_job_type'] ) ) {
            $query_args['meta_query'][] = [
                'key'     => '_wp_sj_job_type',
                'value'   => sanitize_text_field( wp_unslash( $_GET['wp_sj_job_type'] ) ),
                'compare' => '=',
            ];
        }
        if ( ! empty( $_GET['wp_sj_expertise'] ) ) {
            $query_args['tax_query'][] = [
            'taxonomy' => 'job_expertise',
            'field'    => 'slug',
            'terms'    => sanitize_text_field( wp_unslash( $_GET['wp_sj_expertise'] ) ),
            ];
        }
        $jobs = new WP_Query( $query_args );

        ob_start();
        global $wpdb;
        $job_types = $wpdb->get_col( "
            SELECT DISTINCT meta_value FROM {$wpdb->postmeta} 
            WHERE meta_key = '_wp_sj_job_type'
        " );
        if ( $job_types ) {
            echo '<strong>Filter by Job Type: </strong>';
            echo '<div class="wp-sj-filter-taxonomy">';
            foreach ( $job_types as $type ) {
                $url = add_query_arg( 'wp_sj_job_type', urlencode($type) );
                echo '<a class="wp-jobs-meta" href="' . esc_url($url) . '">' . esc_html($type) . '</a>';
            }
            echo '</div>';
        }
        $job_location = $wpdb->get_col( "
            SELECT DISTINCT meta_value FROM {$wpdb->postmeta} 
            WHERE meta_key = '_wp_sj_location'
        " );
        if ( $job_location ) {
            echo '<strong>Filter by Location: </strong>';
            echo '<div class="wp-sj-filter-taxonomy">';
            foreach ( $job_location as $location ) {
                $url = add_query_arg( 'wp_sj_location', urlencode($location) );
                echo '<a class="wp-jobs-meta" href="' . esc_url($url) . '">' . esc_html($location) . '</a>';
            }
            echo '</div>';
        }

        $terms = get_terms( [   'taxonomy' => 'job_expertise',
                                'hide_empty' => false, ] ); // Get terms for job_expertise
        if ( $terms && ! is_wp_error( $terms ) ) {
            echo '<strong>Filter by Expertise: </strong>';
            echo'<div class="wp-sj-filter-taxonomy">';
            foreach ( $terms as $term ) {
            $url = add_query_arg( 'wp_sj_expertise', $term->slug );
            echo '<a class="wp-jobs-taxonomy" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
            }
            echo '</div>';
        }

        if ( $jobs->have_posts() ) {
            echo '<div class="wp-sj-listings">';
            
            while ( $jobs->have_posts() ) {
                $jobs->the_post();
                $post_id = get_the_ID();
                $terms = get_the_terms( $post_id, 'job_expertise' );
                $location = get_post_meta( $post_id, '_wp_sj_location', true );
                $job_type = get_post_meta( $post_id, '_wp_sj_job_type', true );
                $salary   = get_post_meta( $post_id, '_wp_sj_salary', true );
                $last_date = get_post_meta( $post_id, '_wp_sj_deadline', true );
                echo '<article class="wp-sj-job">';
                echo '<a href="' . get_permalink() . '">' . get_the_post_thumbnail() . '</a>';
                echo '<h2 class="job-title"><a href="' . esc_url( get_permalink() ) . '">' . get_the_title() . '</a></h2>';
                echo '<div class="wp-sj-excerpt">' . wp_kses_post( wp_trim_words( get_the_excerpt(), 30 ) ) . '</div>';
                echo '<div class="wp-sj-job-meta">';
                echo '<p>Expertise: <a class="wp-jobs-taxonomy" href="' . esc_url( get_term_link( $terms[0] ) ) . '">' . esc_html__( $terms[0]->name, 'wp-simple-jobs' ) . '</a></p>';
                echo '<p>Location: ' . esc_html( $location ) . '</p>';
                echo '<p>Job Type: ' . esc_html( $job_type ) . '</p>';
                echo '<p>Salary: ' . esc_html( $salary ) . '</p>';
                echo '<p>Last Date to Apply: ' . esc_html( $last_date ) . '</p>';
                echo '</div>';
                echo '</article>';
            }
            echo '</div>';

        } else {
            echo '<p>' . esc_html__( 'No jobs found.', 'wp-simple-jobs' ) . '</p>';
        }
        // Preserve all current GET params (job_type, expertise, location)
            $base = add_query_arg( 'paged', '%#%' );
            echo '<div class="wp-sj-pagination">';
            echo paginate_links( [
                'base'    => $base,
                'format'  => '', // Already included in base
                'current' => max( 1, $paged ),
                'total'   => $jobs->max_num_pages,
                'prev_text' => __('«'),

				'next_text' => __('»'),
        ] );
        echo '</div>';
        wp_reset_postdata();

        return ob_get_clean();
    }

    public function single_job_content( $content ) {
        if ( is_singular( 'job' ) && in_the_loop() && is_main_query() ) {
			$success_msg = '';
			if ( isset( $_GET['wp_sj_app_submitted'] ) && '1' === $_GET['wp_sj_app_submitted'] ) {
				$success_msg = '<p class="wp-sj-success-message">' . esc_html__( 'Your application has been submitted successfully.', 'wp-simple-jobs' ) . '</p>';}
            $form = $this->render_application_form( get_the_ID() );
            return $content . $success_msg . $form;
        }
        return $content;
    }

    public function render_application_form( $job_id ) {
        $opts = get_option( 'wp_sj_settings' );
        ob_start();
        ?>
        <form method="post" enctype="multipart/form-data" class="wp-sj-apply-form">
            <?php wp_nonce_field( 'wp_sj_apply_action', 'wp_sj_apply_nonce' ); ?>
            <input type="hidden" name="wp_sj_job_id" value="<?php echo esc_attr( $job_id ); ?>" />
            <p><label><?php esc_html_e( 'Full name', 'wp-simple-jobs' ); ?> 
                <input type="text" name="wp_sj_name" required></label></p>
            <p><label><?php esc_html_e( 'Email', 'wp-simple-jobs' ); ?> 
                <input type="email" name="wp_sj_email" required></label></p>
            <p><label><?php esc_html_e( 'Phone (optional)', 'wp-simple-jobs' ); ?> 
                <input type="text" name="wp_sj_phone"></label></p>
            <p><label><?php esc_html_e( 'Message (optional)', 'wp-simple-jobs' ); ?> 
                <textarea name="wp_sj_message"></textarea></label></p>
            <p><label><?php esc_html_e( 'Upload CV', 'wp-simple-jobs' ); ?> 
                <input type="file" name="wp_sj_cv" required></label></p>
            <p><input type="submit" name="wp_sj_submit" value="<?php esc_attr_e( 'Apply', 'wp-simple-jobs' ); ?>"></p>
        </form>
        <?php
        return ob_get_clean();
    }

public function maybe_handle_application() {
    // error_log('maybe_handle_application called'); 
    if ( ! empty( $_POST['wp_sj_submit'] ) ) {
        // error_log('Form submission detected');
        $this->handle_application();
    }
}

    public function handle_application() {

        if ( ! isset( $_POST['wp_sj_apply_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wp_sj_apply_nonce'] ), 'wp_sj_apply_action' ) ) {
            wp_die( __( 'Security check failed.', 'wp-simple-jobs' ) );
        }

        $job_id  = isset( $_POST['wp_sj_job_id'] ) ? absint( $_POST['wp_sj_job_id'] ) : 0;
        $name    = isset( $_POST['wp_sj_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wp_sj_name'] ) ) : '';
        $email   = isset( $_POST['wp_sj_email'] ) ? sanitize_email( wp_unslash( $_POST['wp_sj_email'] ) ) : '';
        $phone   = isset( $_POST['wp_sj_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['wp_sj_phone'] ) ) : '';
        $message = isset( $_POST['wp_sj_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wp_sj_message'] ) ) : '';

        if ( empty( $name ) || empty( $email ) || ! is_email( $email ) ) {
            wp_die( __( 'Please provide a valid name and email.', 'wp-simple-jobs' ) );
        }

        $opts     = get_option( 'wp_sj_settings' );
        $max_mb   = isset( $opts['wp_sj_cv_size'] ) ? absint( $opts['wp_sj_cv_size'] ) : 2;
        $allowed  = isset( $opts['wp_sj_cv_types'] ) ? array_map( 'trim', explode( ',', $opts['wp_sj_cv_types'] ) ) : [ 'pdf', 'doc', 'docx' ];

        // Handle file
        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $file = isset( $_FILES['wp_sj_cv'] ) ? $_FILES['wp_sj_cv'] : null;
        $attachment_id = 0;

        if ( $file && $file['size'] > 0 ) {
            $ext = pathinfo( $file['name'], PATHINFO_EXTENSION );
            if ( ! in_array( strtolower( $ext ), $allowed, true ) ) {
                wp_die( __( 'File type not allowed.', 'wp-simple-jobs' ) );
            }
            if ( ( $file['size'] / 1024 / 1024 ) > $max_mb ) {
                wp_die( __( 'File is too large.', 'wp-simple-jobs' ) );
            }

            $overrides = [ 'test_form' => false ];
            $movefile  = wp_handle_upload( $file, $overrides );
            if ( isset( $movefile['error'] ) ) {
                wp_die( esc_html( $movefile['error'] ) );
            }

            // Insert attachment
            $wp_filetype = wp_check_filetype( $movefile['file'], null );
            $attachment  = [
                'post_mime_type' => $wp_filetype['type'],
                'post_title'     => sanitize_file_name( $file['name'] ),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ];
            $attachment_id = wp_insert_attachment( $attachment, $movefile['file'] );
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $attach_data = wp_generate_attachment_metadata( $attachment_id, $movefile['file'] );
            wp_update_attachment_metadata( $attachment_id, $attach_data );
        }

        // Create application post
        $post_id = wp_insert_post( [
            'post_type'   => 'application',
            'post_status' => 'publish',
            'post_title'  => $name . ' — ' . ( $job_id ? get_the_title( $job_id ) : __( 'Application', 'wp-simple-jobs' ) ),
        ] );

        if ( is_wp_error( $post_id ) || ! $post_id ) {
			error_log( print_r($post_id, true) );
            wp_die( __( 'Could not record application.', 'wp-simple-jobs' ) );
        }

        update_post_meta( $post_id, '_wp_sj_app_name', $name );
      	update_post_meta( $post_id, '_wp_sj_app_email', $email );
        update_post_meta( $post_id, '_wp_sj_app_phone', $phone );
        update_post_meta( $post_id, '_wp_sj_app_message', $message );
        update_post_meta( $post_id, '_wp_sj_app_job_id', $job_id );
        update_post_meta( $post_id, '_wp_sj_app_cv', $attachment_id );
        update_post_meta( $post_id, '_wp_sj_app_status', 'new' );

        // Notify admin
        $notify       = isset( $opts['notification_email'] ) && is_email( $opts['notification_email'] ) ? $opts['notification_email'] : get_option( 'admin_email' );
        $subject      = sprintf( __( 'New application for %s', 'wp-simple-jobs' ), $job_id ? get_the_title( $job_id ) : '' );
        $message_mail = sprintf( __( 'New application from %s (%s). View in admin: %s', 'wp-simple-jobs' ), $name, $email, admin_url( 'admin.php?page=wp-sj-applications' ) );
        wp_mail( $notify, $subject, $message_mail );

        // Redirect back
        wp_safe_redirect( add_query_arg( 'wp_sj_app_submitted', '1', get_permalink( $job_id ) ) );
        exit;
    }
}
