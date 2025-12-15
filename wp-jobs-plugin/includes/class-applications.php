<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WP_SJ_Applications {

    public function __construct() {

        add_action( 'admin_menu', [ $this, 'register_menu' ] );

        // Bulk action handler
        add_action( 'admin_post_wp_sj_bulk_action', [ $this, 'handle_bulk_action' ] );

        // Single delete action
        add_action( 'admin_post_wp_sj_delete_app', [ $this, 'handle_delete_single' ] );

        // Single mark reviewed action (missing earlier)
        add_action( 'admin_post_wp_sj_mark_reviewed', [ $this, 'handle_mark_reviewed_single' ] );
    }


    /**
     * Register submenu page
     */
    public function register_menu() {
        add_submenu_page(
            'edit.php?post_type=job',
            __( 'Applications', 'wp-simple-jobs' ),
            __( 'Applications', 'wp-simple-jobs' ),
            'manage_options',
            'wp-sj-applications',
            [ $this, 'render_applications_page' ]
        );
    }


    /**
     * Render Applications Admin Page
     */
    public function render_applications_page() {

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $args = [
            'post_type'      => 'application',
            'posts_per_page' => 10,
            'post_status'    => ['publish', 'pending', 'draft', 'private', 'any'],
        ];

        $apps = get_posts( $args );
        ?>

        <div class="wrap">
            <h1><?php esc_html_e( 'Job Applications', 'wp-simple-jobs' ); ?></h1>

            <form method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>">
                <input type="hidden" name="action" value="wp_sj_bulk_action">
                <?php wp_nonce_field( 'wp_sj_apps_bulk' ); ?>
				<div class="bulk-action-request">
                	<select name="bulk_action">
                    	<option value=""><?php esc_html_e( 'Bulk Actions', 'wp-simple-jobs' ); ?></option>
                    	<option value="delete"><?php esc_html_e( 'Delete', 'wp-simple-jobs' ); ?></option>
                    	<option value="mark_reviewed"><?php esc_html_e( 'Mark Reviewed', 'wp-simple-jobs' ); ?></option>
                	</select>

                	<input type="submit" class="button action" value="<?php esc_html_e( 'Apply', 'wp-simple-jobs' ); ?>">
				</div>
                <table class="widefat fixed">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select-all" class="bulk-cb"></th>
                            <th><?php esc_html_e( 'Applicant', 'wp-simple-jobs' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'wp-simple-jobs' ); ?></th>
                            <th><?php esc_html_e( 'Applied For', 'wp-simple-jobs' ); ?></th>
                            <th><?php esc_html_e( 'Date', 'wp-simple-jobs' ); ?></th>
                            <th><?php esc_html_e( 'CV', 'wp-simple-jobs' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'wp-simple-jobs' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'wp-simple-jobs' ); ?></th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ( $apps ) : 
                        foreach ( $apps as $app ) :

                            $name      = get_post_meta( $app->ID, '_wp_sj_app_name', true );
                            $email     = get_post_meta( $app->ID, '_wp_sj_app_email', true );
                            $job_id    = get_post_meta( $app->ID, '_wp_sj_app_job_id', true );
                            $cv        = get_post_meta( $app->ID, '_wp_sj_app_cv', true );
                            $status    = get_post_meta( $app->ID, '_wp_sj_app_status', true );
                            $job_title = $job_id ? get_the_title( $job_id ) : '-';
                    ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="applications[]" value="<?php echo esc_attr( $app->ID ); ?>">
                            </td>

                            <td><?php echo esc_html( $name ); ?></td>

                            <td><?php echo esc_html( $email ); ?></td>

                            <td><?php echo esc_html( $job_title ); ?></td>

                            <td><?php echo esc_html( get_the_date( '', $app ) ); ?></td>

                            <td>
                                <?php if ( $cv ) : ?>
                                    <a href="<?php echo esc_url( wp_get_attachment_url( $cv ) ); ?>" download>
                                        <?php esc_html_e( 'Download', 'wp-simple-jobs' ); ?>
                                    </a>
                                <?php endif; ?>
                            </td>

                            <td><?php echo esc_html( ucfirst( $status ) ); ?></td>

                            <td>
                                <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $app->ID . '&action=edit' ) ); ?>">
                                    <?php esc_html_e( 'View', 'wp-simple-jobs' ); ?>
                                </a>

                                <span>/</span>

                                <a href="<?php echo esc_url(
                                    wp_nonce_url(
                                        admin_url( 'admin-post.php?action=wp_sj_mark_reviewed&app=' . $app->ID ),
                                        'wp_sj_mark_reviewed_' . $app->ID
                                    )
                                ); ?>">
                                    <?php esc_html_e( 'Mark Reviewed', 'wp-simple-jobs' ); ?>
                                </a>

                                <span>/</span>

                                <a href="<?php echo esc_url(
                                    wp_nonce_url(
                                        admin_url( 'admin-post.php?action=wp_sj_delete_app&app=' . $app->ID ),
                                        'wp_sj_delete_app_' . $app->ID
                                    )
                                ); ?>" style="color:red;">
                                    <?php esc_html_e( 'Delete', 'wp-simple-jobs' ); ?>
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; else : ?>

                        <tr>
                            <td colspan="8"><?php esc_html_e( 'No applications found.', 'wp-simple-jobs' ); ?></td>
                        </tr>

                    <?php endif; ?>
                    </tbody>
                </table>

            </form>

        </div>

        <?php
    }


    /**
     * Handle Bulk Action
     */
    public function handle_bulk_action() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }

        check_admin_referer( 'wp_sj_apps_bulk' );

        if ( empty( $_POST['bulk_action'] ) || empty( $_POST['applications'] ) ) {
            wp_redirect( admin_url( 'edit.php?post_type=job&page=wp-sj-applications' ) );
            exit;
        }

        $action = sanitize_text_field( $_POST['bulk_action'] );
        $ids    = array_map( 'absint', $_POST['applications'] );

        foreach ( $ids as $id ) {

            if ( $action === 'delete' ) {
                wp_delete_post( $id, true );
            }

            elseif ( $action === 'mark_reviewed' ) {
                update_post_meta( $id, '_wp_sj_app_status', 'reviewed' );
            }
        }

        wp_redirect( admin_url( 'edit.php?post_type=job&page=wp-sj-applications&updated=1' ) );
        exit;
    }


    /**
     * Handle Single Delete
     */
    public function handle_delete_single() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }

        $id = absint( $_GET['app'] );

        check_admin_referer( 'wp_sj_delete_app_' . $id );

        wp_delete_post( $id, true );

        wp_redirect( admin_url( 'edit.php?post_type=job&page=wp-sj-applications&deleted=1' ) );
        exit;
    }


    /**
     * Handle Single Mark Reviewed
     */
    public function handle_mark_reviewed_single() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }

        $id = absint( $_GET['app'] );

        check_admin_referer( 'wp_sj_mark_reviewed_' . $id );

        update_post_meta( $id, '_wp_sj_app_status', 'reviewed' );

        wp_redirect( admin_url( 'edit.php?post_type=job&page=wp-sj-applications&reviewed=1' ) );
        exit;
    }

}
