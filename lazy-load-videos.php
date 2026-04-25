<?php
/**
 * Plugin Name: Lazy Load Videos
 * Plugin URI: 
 * Description: Display video thumbnails using a featured image, but wait until user interacts with it to load scripts.
 * 
 * Version: 1.0.0
 * Author: Allison Lautz
 * 
 * @package llv
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'LLV_VERSION', '1.0.0' );
define( 'LLV_FILE', __FILE__ );
define( 'LLV_PATH', plugin_dir_path( LLV_FILE ) );
define( 'LLV_URL', plugin_dir_url( LLV_FILE ) );

/**
 * Autoloader
 */
require LLV_PATH . 'vendor/autoload.php';

new LLV\Functions\Embeds();
