<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WP_SJ_Post_Types {

    public function __construct() {
        add_action( 'init', [ $this, 'register_post_types' ] );
		add_action( 'init', [ $this, 'register_taxonomies' ] );
    }

    public function register_post_types() {

        $labels = array(
            'name'               => 'Jobs',
            'singular_name'      => 'Job',
            'add_new'            => 'Add Job',
            'add_new_item'       => 'Add New Job',
            'edit_item'          => 'Edit Job',
            'new_item'           => 'New Job',
            'view_item'          => 'View Job',
            'search_items'       => 'Search Jobs',
        );

        register_post_type( 'job', [
            'labels'            => $labels,
            'public'            => true,
            'has_archive'       => true,
            'publicly_queryable' => true,
            'menu_position'     => 20,
            'menu_icon'         => 'dashicons-portfolio',
            'supports'          => [ 'title', 'editor', 'thumbnail' ],
            'rewrite'           => [ 'slug' => 'job' ],
            'show_in_rest'      => true,
        ] );
        register_post_type( 'application', [
            'labels'            => ['name' => 'Applications'],
            'public'            => false,
            'show_ui'           => true,
            'show_in_menu'      => false, // You already add your own menu.
            'publicly_queryable'=> true,
            'query_var'         => true,
            'map_meta_cap'      => true, 
            'capability_type'   => 'post',
            'supports'          => ['title', 'custom-fields'],
        ] );
    }
    
// Register Custom Taxonomy
        public function register_taxonomies() {

        $labels = [
            'name'          => 'Job Expertise',
            'singular_name' => 'Expertise',
            'search_items'  => 'Search Expertise',
            'all_items'     => 'All Expertise Areas',
            'edit_item'     => 'Edit Expertise',
            'add_new_item'  => 'Add New Expertise',
        ];

        register_taxonomy(
            'job_expertise',
            'job',
            [
                'labels'       => $labels,
                'hierarchical' => true,  // like categories
                'public'       => true,
                'rewrite'      => [ 'slug' => 'expertise' ],
                'show_in_rest' => true,
            ]
        );
    }
}
