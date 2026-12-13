<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Safety {

	const CRON       = 'aar313_safety_check';
	const PROBE      = 'aar313_probe';
	const PROBE_PATH = '.well-known/313-ai-agent-ready-check';

	private static $edge_cached = array( 'HIT', 'MISS', 'EXPIRED', 'STALE', 'REVALIDATED', 'UPDATING' );

	private static $cache_headers = array( 'x-cache', 'x-cache-status', 'x-proxy-cache', 'x-sucuri-cache', 'x-kinsta-cache', 'x-nginx-cache', 'x-fastcgi-cache', 'x-srcache-fetch-status', 'x-varnish-cache', 'x-vercel-cache', 'cdn-cache', 'cache-status' );

	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'run' ) );
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::CRON );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	private static function fetch( $url, $accept ) {
		$reply = wp_remote_get(
			$url,
			array(
				'timeout'     => 4,
				'redirection' => 3,
				'user-agent'  => '313-AI-Agent-Ready-Safety/' . AAR313_VERSION,
				'headers'     => array(
					'Accept'        => $accept,
					'Cache-Control' => 'no-cache',
				),
			)
		);
		if ( is_wp_error( $reply ) ) {
			return null;
		}
		$headers = array();
		foreach ( array_merge( self::$cache_headers, array( 'age' ) ) as $name ) {
			$headers[ $name ] = wp_remote_retrieve_header( $reply, $name );
		}
		return array(
			'type'  => strtolower( (string) wp_remote_retrieve_header( $reply, 'content-type' ) ),
			'cf'    => strtoupper( (string) wp_remote_retrieve_header( $reply, 'cf-cache-status' ) ),
			'ray'   => (string) wp_remote_retrieve_header( $reply, 'cf-ray' ),
			'cache' => self::cache_state( $headers ),
		);
	}

	public static function cache_state( $headers ) {
		$state = '';
		foreach ( self::$cache_headers as $name ) {
			$value = isset( $headers[ $name ] ) ? $headers[ $name ] : '';
			$value = strtolower( is_array( $value ) ? implode( ', ', $value ) : (string) $value );
			if ( '' === $value ) {
				continue;
			}
			if ( preg_match( '/\bhit\b|_hit\b/', $value ) ) {
				return 'hit';
			}
			if ( preg_match( '/miss|expired|stale|updating|revalidated|refresh/', $value ) ) {
				$state = 'miss';
			}
		}
		$age = isset( $headers['age'] ) ? $headers['age'] : '';
		$age = (int) ( is_array( $age ) ? reset( $age ) : $age );
		return $age > 0 ? 'hit' : $state;
	}

	private static function behind_cache( $reply ) {
		return in_array( $reply['cf'], self::$edge_cached, true ) || ( isset( $reply['cache'] ) && '' !== $reply['cache'] );
	}

	public static function verdict( $plain, $markdown ) {
		if ( false !== strpos( $plain['type'], 'text/markdown' ) ) {
			return array(
				'hold'   => true,
				'reason' => 'poisoned',
			);
		}
		$html_is_cached = in_array( $plain['cf'], self::$edge_cached, true );
		$md_is_cached   = in_array( $markdown['cf'], self::$edge_cached, true );
		if ( $html_is_cached && $md_is_cached ) {
			return array(
				'hold'   => true,
				'reason' => 'edge_cache',
			);
		}
		$stored = isset( $markdown['cache'] ) && 'hit' === $markdown['cache'];
		if ( $stored && false === strpos( $markdown['type'], 'text/markdown' ) ) {
			return array(
				'hold'   => true,
				'reason' => 'page_cache',
			);
		}
		return array(
			'hold'   => false,
			'reason' => '',
		);
	}

	public static function answer_probe() {
		$token = isset( $_GET[ self::PROBE ] ) && is_string( $_GET[ self::PROBE ] ) ? sanitize_key( wp_unslash( $_GET[ self::PROBE ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $token ) {
			return;
		}
		$expected = (string) get_transient( self::PROBE );
		if ( '' === $expected || ! hash_equals( $expected, $token ) ) {
			return;
		}
		AAR313_Router::stop_caching();
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo esc_html( '313-ai-agent-ready ' . $token );
		exit;
	}

	private static function probe( $url, $token ) {
		$reply = wp_remote_get(
			add_query_arg( self::PROBE, $token, $url ),
			array(
				'timeout'     => 4,
				'redirection' => 3,
				'user-agent'  => '313-AI-Agent-Ready-Safety/' . AAR313_VERSION,
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		if ( is_wp_error( $reply ) ) {
			return null;
		}
		return array(
			'code' => (int) wp_remote_retrieve_response_code( $reply ),
			'ok'   => '313-ai-agent-ready ' . $token === trim( (string) wp_remote_retrieve_body( $reply ) ),
		);
	}

	public static function check_well_known() {
		if ( ! AAR313_Settings::pretty_permalinks() || ! AAR313_Settings::at_domain_root() ) {
			return;
		}
		$token = strtolower( str_replace( '-', '', wp_generate_uuid4() ) );
		set_transient( self::PROBE, $token, 2 * MINUTE_IN_SECONDS );
		$home = self::probe( home_url( '/' ), $token );
		$test = $home && $home['ok'] ? self::probe( home_url( '/' . self::PROBE_PATH ), $token ) : null;
		delete_transient( self::PROBE );
		if ( ! $test ) {
			return;
		}
		if ( $test['ok'] ) {
			$reached = 'yes';
		} elseif ( in_array( $test['code'], array( 200, 403, 404, 410 ), true ) ) {
			$reached = 'no';
		} else {
			return;
		}
		AAR313_Settings::update_state(
			array(
				'wellknown'      => $reached,
				'wellknown_when' => time(),
			)
		);
	}

	public static function run() {
		if ( ! AAR313_Settings::active() ) {
			return AAR313_Settings::state();
		}
		self::check_well_known();
		if ( ! AAR313_Settings::get( 'markdown' ) ) {
			return AAR313_Settings::state();
		}
		$home  = home_url( '/' );
		$plain = self::fetch( $home, 'text/html,application/xhtml+xml' );
		if ( ! $plain ) {
			return AAR313_Settings::state();
		}
		$state = AAR313_Settings::state();
		if ( $state['hold'] && 'browser' === $state['source'] && '' === $plain['ray'] ) {
			AAR313_Settings::update_state( array( 'checked' => time() ) );
			return AAR313_Settings::state();
		}
		if ( ! $state['hold'] && self::behind_cache( $plain ) ) {
			AAR313_Settings::update_state(
				array(
					'hold'   => true,
					'reason' => in_array( $plain['cf'], self::$edge_cached, true ) ? 'edge_cache' : 'page_cache',
					'source' => 'server',
				)
			);
		}
		$markdown = self::fetch( $home, 'text/markdown' );
		if ( ! $markdown ) {
			return AAR313_Settings::state();
		}
		AAR313_Settings::update_state(
			array_merge(
				self::verdict( $plain, $markdown ),
				array(
					'source'  => 'server',
					'checked' => time(),
				)
			)
		);
		return AAR313_Settings::state();
	}

	public static function routes() {
		register_rest_route(
			'aar313/v1',
			'/safety',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'observed' => array(
						'type'              => 'string',
						'enum'              => array( '', 'edge_cache', 'poisoned', 'clear' ),
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
					'dns_ok'   => array(
						'type'    => 'boolean',
						'default' => null,
					),
				),
				'callback'            => array( __CLASS__, 'rest_safety' ),
			)
		);
	}

	public static function rest_safety( $request ) {
		$dns = $request->get_param( 'dns_ok' );
		if ( null !== $dns ) {
			AAR313_Settings::update_state(
				array(
					'dns_ok'   => (bool) $dns,
					'dns_when' => time(),
				)
			);
		}
		$observed = (string) $request->get_param( 'observed' );
		if ( 'edge_cache' === $observed || 'poisoned' === $observed ) {
			AAR313_Settings::update_state(
				array(
					'hold'    => true,
					'reason'  => $observed,
					'source'  => 'browser',
					'checked' => time(),
				)
			);
		} elseif ( 'clear' === $observed ) {
			AAR313_Settings::update_state(
				array(
					'hold'    => false,
					'reason'  => '',
					'source'  => 'browser',
					'checked' => time(),
				)
			);
		} elseif ( null === $dns ) {
			self::run();
		}
		$state = AAR313_Settings::state();
		return rest_ensure_response(
			array(
				'hold'      => (bool) $state['hold'],
				'reason'    => (string) $state['reason'],
				'dnsOk'     => (bool) $state['dns_ok'],
				'wellKnown' => (string) $state['wellknown'],
			)
		);
	}
}
