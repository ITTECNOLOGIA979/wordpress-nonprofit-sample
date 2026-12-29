<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'after_setup_theme', function () { add_theme_support( 'editor-styles' ); add_editor_style( 'style.css' ); } );
add_action( 'wp_enqueue_scripts', function () { wp_enqueue_style( 'evening-shelf', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) ); } );
add_action( 'init', function () { register_block_pattern_category( 'evening-shelf', array( 'label' => 'Evening Shelf' ) ); } );
