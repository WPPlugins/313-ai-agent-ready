<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_WebMCP {

	const HANDLE = 'aar313-webmcp';

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'tag' ), 10, 2 );
	}

	public static function enqueue() {
		if ( ! AAR313_Settings::active() || ! AAR313_Settings::get( 'webmcp' ) ) {
			return;
		}
		wp_enqueue_script( self::HANDLE, AAR313_URL . 'assets/webmcp.js', array(), AAR313_VERSION, true );
	}

	public static function tag( $tag, $handle ) {
		if ( self::HANDLE !== $handle ) {
			return $tag;
		}
		$attributes = array(
			'data-aar313-mcp' => '1',
			'data-site'             => AAR313_Settings::site_name(),
			'data-home'             => home_url( '/' ),
			'data-rest'             => rest_url(),
			'data-products'         => AAR313_Settings::products_enabled() ? '1' : '0',
			'data-md'               => AAR313_Settings::get( 'markdown' ) && AAR313_Settings::pretty_permalinks() ? '1' : '0',
			'data-llms'             => AAR313_Discovery::llms_available() ? '1' : '0',
			'data-search'           => AAR313_Search::advertised() ? AAR313_Search::url() : '',
			'data-no-optimize'      => '1',
			'data-no-defer'         => '1',
			'data-no-minify'        => '1',
			'data-cfasync'          => 'false',
		);
		$extra      = ' nowprocket';
		foreach ( $attributes as $name => $value ) {
			$extra .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return str_replace( '<script ', '<script' . $extra . ' ', $tag );
	}
}
