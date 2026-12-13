<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Settings {

	const OPTION = 'aar313_settings';
	const STATE  = 'aar313_state';
	const NOTICE = 'aar313_activated';

	private static $cache = null;

	public static function defaults() {
		return array(
			'enabled'          => true,
			'allow_search'     => true,
			'allow_assistants' => true,
			'allow_training'   => false,
			'robots'           => true,
			'markdown'         => true,
			'link_headers'     => true,
			'agent_skills'     => true,
			'api_catalog'      => true,
			'ai_catalog'       => true,
			'webmcp'           => true,
			'auth_md'          => true,
			'llms_txt'         => true,
			'poppy'            => true,
			'agent_search'     => true,
			'mcp_server'       => true,
			'rate_limit'       => 60,
			'post_types'       => array( 'page', 'post' ),
			'products'         => true,
			'exclude_ids'      => array(),
			'description'      => '',
			'contact_email'    => '',
			'contact_phone'    => '',
			'contact_page'     => '',
			'instructions'     => '',
		);
	}

	public static function activate() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		self::flush();
		AAR313_Safety::schedule();
		AAR313_Safety::run();
		self::purge_page_cache();
		set_transient( self::NOTICE, 1, DAY_IN_SECONDS );
	}

	public static function deactivate() {
		AAR313_Safety::unschedule();
		self::purge_page_cache();
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function flush() {
		self::$cache = null;
	}

	public static function site_is_public() {
		return (bool) get_option( 'blog_public', 1 );
	}

	public static function active() {
		return (bool) self::get( 'enabled' ) && self::site_is_public();
	}

	public static function pretty_permalinks() {
		return '' !== (string) get_option( 'permalink_structure' );
	}

	public static function at_domain_root() {
		$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		return '' === trim( (string) $path, '/' );
	}

	public static function root_file_exists( $name ) {
		if ( file_exists( ABSPATH . $name ) ) {
			return true;
		}
		$root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '';
		if ( '' === $root || ! self::at_domain_root() ) {
			return false;
		}
		$root = trailingslashit( wp_normalize_path( $root ) );
		return trailingslashit( wp_normalize_path( ABSPATH ) ) !== $root && file_exists( $root . $name );
	}

	public static function well_known_ok() {
		$state = self::state();
		return 'no' !== $state['wellknown'];
	}

	public static function site_name() {
		$name = AAR313_Markdown::plain_text( get_bloginfo( 'name' ) );
		return '' !== $name ? $name : (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	}

	public static function host() {
		return strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	}

	public static function about() {
		$about = trim( (string) self::get( 'description' ) );
		if ( '' === $about && class_exists( 'FactDesk_Settings' ) ) {
			$about = trim( (string) FactDesk_Settings::get( 'description' ) );
		}
		if ( '' === $about ) {
			$about = AAR313_Markdown::plain_text( get_bloginfo( 'description' ) );
		}
		return preg_replace( '/\s*\n\s*/', ' ', $about );
	}

	public static function contact_lines() {
		$lines = array();
		$email = (string) self::get( 'contact_email' );
		$phone = (string) self::get( 'contact_phone' );
		$page  = (string) self::get( 'contact_page' );
		if ( '' !== $page ) {
			$lines[] = '- Contact page: ' . $page;
		}
		if ( '' !== $email ) {
			$lines[] = '- Email: ' . $email;
		}
		if ( '' !== $phone ) {
			$lines[] = '- Phone: ' . $phone;
		}
		return $lines;
	}

	public static function content_signal() {
		$yes = static function ( $key ) {
			return self::get( $key ) ? 'yes' : 'no';
		};
		return 'ai-train=' . $yes( 'allow_training' ) . ', search=' . $yes( 'allow_search' ) . ', ai-input=' . $yes( 'allow_assistants' );
	}

	public static function available_post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'], $types['product'] );
		return $types;
	}

	public static function enabled_post_types() {
		$available = self::available_post_types();
		$chosen    = (array) self::get( 'post_types' );
		return array_values( array_intersect( $chosen, array_keys( $available ) ) );
	}

	public static function woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	public static function products_enabled() {
		return self::woocommerce_active() && (bool) self::get( 'products' );
	}

	public static function factdesk_active() {
		return class_exists( 'FactDesk_Server' ) && FactDesk_Server::enabled();
	}

	public static function factdesk_serves_llms() {
		return self::factdesk_active() && class_exists( 'FactDesk_Settings' ) && (bool) FactDesk_Settings::get( 'llms_txt' );
	}

	public static function mcp_card_url() {
		$url = '';
		if ( AAR313_MCP::on() && self::pretty_permalinks() && self::well_known_ok() ) {
			$url = AAR313_MCP::card_url();
		} elseif ( self::factdesk_active() && class_exists( 'FactDesk_Discovery' ) && FactDesk_Settings::get( 'server_card' ) && self::pretty_permalinks() ) {
			$url = FactDesk_Discovery::card_url();
		}
		return (string) apply_filters( 'aar313_mcp_card_url', $url );
	}

	public static function mcp_endpoint() {
		$url = '';
		if ( AAR313_MCP::on() ) {
			$url = AAR313_MCP::endpoint();
		} elseif ( self::factdesk_active() ) {
			$url = FactDesk_Server::endpoint();
		}
		return (string) apply_filters( 'aar313_mcp_endpoint', $url );
	}

	public static function state() {
		$state = get_option( self::STATE, array() );
		return wp_parse_args(
			is_array( $state ) ? $state : array(),
			array(
				'hold'           => false,
				'reason'         => '',
				'source'         => '',
				'checked'        => 0,
				'dns_ok'         => false,
				'dns_when'       => 0,
				'wellknown'      => '',
				'wellknown_when' => 0,
			)
		);
	}

	public static function update_state( $changes ) {
		update_option( self::STATE, array_merge( self::state(), $changes ) );
	}

	public static function negotiation_on() {
		if ( ! self::get( 'markdown' ) ) {
			return false;
		}
		$state = self::state();
		return empty( $state['hold'] );
	}

	public static function purge_page_cache() {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		do_action( 'aar313_purge_cache' );
	}

	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		foreach ( array( 'enabled', 'allow_search', 'allow_assistants', 'allow_training', 'robots', 'markdown', 'link_headers', 'agent_skills', 'api_catalog', 'ai_catalog', 'webmcp', 'auth_md', 'llms_txt', 'poppy', 'agent_search', 'mcp_server', 'products' ) as $flag ) {
			$out[ $flag ] = ! empty( $input[ $flag ] );
		}

		$rate              = isset( $input['rate_limit'] ) ? absint( $input['rate_limit'] ) : 60;
		$out['rate_limit'] = min( 600, max( 10, $rate ) );

		$types             = isset( $input['post_types'] ) ? (array) $input['post_types'] : array();
		$available         = array_keys( self::available_post_types() );
		$out['post_types'] = array_values( array_intersect( array_map( 'sanitize_key', $types ), $available ) );

		$out['description']   = isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '';
		$out['instructions']  = isset( $input['instructions'] ) ? sanitize_textarea_field( $input['instructions'] ) : '';
		$out['contact_email'] = isset( $input['contact_email'] ) ? sanitize_email( $input['contact_email'] ) : '';
		$out['contact_phone'] = isset( $input['contact_phone'] ) ? sanitize_text_field( $input['contact_phone'] ) : '';
		$out['contact_page']  = isset( $input['contact_page'] ) ? esc_url_raw( $input['contact_page'], array( 'http', 'https' ) ) : '';

		$ids = array();
		if ( isset( $input['exclude_ids'] ) ) {
			$raw = is_array( $input['exclude_ids'] ) ? implode( ',', $input['exclude_ids'] ) : (string) $input['exclude_ids'];
			foreach ( preg_split( '/[\s,]+/', $raw ) as $part ) {
				if ( ! preg_match( '/^\d+$/', $part ) ) {
					continue;
				}
				$id = (int) $part;
				if ( $id > 0 ) {
					$ids[ $id ] = $id;
				}
			}
		}
		$out['exclude_ids'] = array_values( $ids );

		self::$cache = null;
		self::purge_page_cache();
		return $out;
	}
}
