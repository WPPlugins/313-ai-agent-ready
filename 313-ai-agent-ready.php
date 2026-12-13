<?php
/**
 * Plugin Name:       313 AI Agent Ready
 * Plugin URI:        https://313automations.com/resources/ai-agent-ready-wordpress
 * Description:      See how ready your site is for AI agents, then fix it. Adds llms.txt, Markdown negotiation, AI bot rules, Content Signals, agent skills, WebMCP, a read-only MCP server, an API catalog and other agent-friendly standards, with a live readiness score, so AI assistants can find, read and recommend your business.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Ghulam Mustafa
 * Author URI:        https://313automations.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       313-ai-agent-ready
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AAR313_VERSION', '1.1.0' );
define( 'AAR313_FILE', __FILE__ );
define( 'AAR313_DIR', plugin_dir_path( __FILE__ ) );
define( 'AAR313_URL', plugin_dir_url( __FILE__ ) );

require_once AAR313_DIR . 'includes/class-aar313-settings.php';
require_once AAR313_DIR . 'includes/class-aar313-crawlers.php';
require_once AAR313_DIR . 'includes/class-aar313-markdown.php';
require_once AAR313_DIR . 'includes/class-aar313-content.php';
require_once AAR313_DIR . 'includes/class-aar313-robots.php';
require_once AAR313_DIR . 'includes/class-aar313-discovery.php';
require_once AAR313_DIR . 'includes/class-aar313-router.php';
require_once AAR313_DIR . 'includes/class-aar313-search.php';
require_once AAR313_DIR . 'includes/class-aar313-webmcp.php';
require_once AAR313_DIR . 'includes/class-aar313-products.php';
require_once AAR313_DIR . 'includes/class-aar313-mcp.php';
require_once AAR313_DIR . 'includes/class-aar313-safety.php';
require_once AAR313_DIR . 'includes/class-aar313-admin.php';

register_activation_hook( __FILE__, array( 'AAR313_Settings', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AAR313_Settings', 'deactivate' ) );

add_action( 'plugins_loaded', 'aar313_boot' );

function aar313_boot() {
	AAR313_Content::init();
	AAR313_Robots::init();
	AAR313_Discovery::init();
	AAR313_Router::init();
	AAR313_Search::init();
	AAR313_WebMCP::init();
	AAR313_MCP::init();
	AAR313_Safety::init();
	AAR313_Admin::init();
}
