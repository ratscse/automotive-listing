<?php
if (!defined('ABSPATH')) exit;

class Final_Gear_Auto_Post_Type {
    public function __construct() {
        add_action('init', [$this, 'register_cpt']);
        add_action('init', [$this, 'register_brand_taxonomy']);
    }

    public function register_cpt() {
        $labels = [
            'name'               => _x('Final Gear Autos', 'Post Type General Name', 'final-gear-auto-bd'),
            'singular_name'      => _x('Final Gear Auto', 'Post Type Singular Name', 'final-gear-auto-bd'),
            'menu_name'          => __('Final Gear Autos', 'final-gear-auto-bd'),
            'add_new'            => __('Add New Car', 'final-gear-auto-bd'),
            'add_new_item'       => __('Add New Car', 'final-gear-auto-bd'),
            'edit_item'          => __('Edit Car', 'final-gear-auto-bd'),
            'all_items'          => __('All Cars', 'final-gear-auto-bd'),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'show_in_rest'       => false, // Required for Gutenberg
            'menu_icon'          => 'dashicons-car',
            'supports'           => ['title', 'editor', 'thumbnail',],
            'has_archive'        => true,
            'rewrite'            => ['slug' => 'final-gear-auto'],
            'capability_type'    => 'post',
        ];

        register_post_type('final_gear_auto', $args);
    }

    public function register_brand_taxonomy() {

        $labels = [
            'name'              => _x('Models', 'taxonomy general name', 'final-gear-auto-bd'),
            'singular_name'     => _x('Model', 'taxonomy singular name', 'final-gear-auto-bd'),
            'search_items'      => __('Search Models', 'final-gear-auto-bd'),
            'all_items'         => __('All Models', 'final-gear-auto-bd'),
            'edit_item'         => __('Edit Model', 'final-gear-auto-bd'),
            'update_item'       => __('Update Model', 'final-gear-auto-bd'),
            'add_new_item'      => __('Add New Model', 'final-gear-auto-bd'),
            'new_item_name'     => __('New Model Name', 'final-gear-auto-bd'),
            'menu_name'         => __('Models', 'final-gear-auto-bd'),
        ];

        $args = [
            'hierarchical'      => true, // like Categories
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rewrite'           => ['slug' => 'brand'],
        ];

        register_taxonomy('brand', ['final_gear_auto'], $args);
    }

}