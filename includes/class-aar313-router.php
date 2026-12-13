<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Router {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'page_headers' ), 2 );
		add_action( 'wp_head', array( __CLASS__, 'head_links' ), 2 );
	}

	public static function request_path() {
		global $wp;
		return isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
	}

	public static function wants_markdown() {
		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) ) : '';
		if ( false === strpos( $accept, 'text/markdown' ) ) {
			return false;
		}
		return ! preg_match( '#text/markdown\s*;\s*q=0(\.0*)?(\s*[,;]|\s*$)#', $accept );
	}

	public static function plain_page_request() {
		return ! ( is_robots() || is_feed() || is_trackback() || is_favicon() || is_embed() || is_preview() || is_customize_preview() || is_attachment() || is_search() || is_404() );
	}

	public static function route() {
		if ( ! AAR313_Settings::active() ) {
			return;
		}
		AAR313_Safety::answer_probe();
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( is_404() && AAR313_Search::PATH === self::request_path() ) {
			AAR313_Search::serve( $method );
		}
		if ( 'GET' !== $method && 'HEAD' !== $method ) {
			return;
		}
		if ( is_404() ) {
			self::route_path( self::request_path() );
			return;
		}
		if ( AAR313_Settings::get( 'markdown' ) && self::wants_markdown() && self::plain_page_request() ) {
			if ( AAR313_Settings::negotiation_on() ) {
				self::negotiate();
			}
			self::stop_caching();
		}
	}

	private static function route_path( $path ) {
		if ( '' === $path ) {
			return;
		}
		AAR313_Discovery::serve( $path );
		if ( ! AAR313_Settings::get( 'markdown' ) || ! AAR313_Settings::pretty_permalinks() || '.md' !== substr( $path, -3 ) ) {
			return;
		}
		if ( 'index.md' === $path || 'index.html.md' === $path ) {
			self::send_markdown( AAR313_Content::home_document(), home_url( '/' ), false );
		}
		$post = AAR313_Content::resolve_markdown_path( $path );
		if ( $post ) {
			self::send_markdown( AAR313_Content::document( $post ), get_permalink( $post ), false );
		}
	}

	private static function negotiate() {
		if ( is_front_page() && ! is_paged() ) {
			self::send_markdown( AAR313_Content::home_document(), home_url( '/' ), true );
		}
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! is_paged() && $post instanceof WP_Post && AAR313_Content::is_available( $post ) && ! post_password_required( $post ) ) {
				self::send_markdown( AAR313_Content::document( $post ), get_permalink( $post ), true );
			}
			return;
		}
		if ( is_home() || is_archive() ) {
			self::send_markdown( AAR313_Content::archive_document(), get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) ), true );
		}
	}

	public static function stop_caching() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		do_action( 'litespeed_control_set_nocache', 'markdown reply' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'CDN-Cache-Control: no-store' );
		header( 'Cloudflare-CDN-Cache-Control: no-store' );
		header( 'Cache-Control: private, no-store, max-age=0' );
	}

	private static function send_markdown( $body, $canonical, $negotiated ) {
		status_header( 200 );
		header_remove( 'Expires' );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Vary: Accept' );
		header( 'Link: <' . esc_url_raw( $canonical ) . '>; rel="canonical"' );
		header( 'Content-Signal: ' . AAR313_Settings::content_signal() );
		header( 'x-markdown-tokens: ' . (int) ceil( strlen( $body ) / 4 ) );
		if ( $negotiated ) {
			self::stop_caching();
		} else {
			header( 'Cache-Control: public, max-age=300' );
		}
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function alternate_url() {
		if ( ! AAR313_Settings::get( 'markdown' ) || ! AAR313_Settings::pretty_permalinks() ) {
			return '';
		}
		if ( is_front_page() ) {
			return is_paged() ? '' : AAR313_Discovery::url( 'index.md' );
		}
		if ( is_singular() && ! is_attachment() && ! is_paged() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && AAR313_Content::is_available( $post ) ) {
				return untrailingslashit( get_permalink( $post ) ) . '.md';
			}
		}
		return '';
	}

	public static function front_page_links() {
		$s     = AAR313_Settings::all();
		$links = array();
		$known = AAR313_Settings::pretty_permalinks() && AAR313_Settings::well_known_ok();
		if ( AAR313_Discovery::llms_available() ) {
			$links[] = '<' . AAR313_Discovery::url( AAR313_Discovery::LLMS_PATH ) . '>; rel="describedby"; type="text/plain"';
		}
		if ( $s['ai_catalog'] && $known ) {
			$links[] = '<' . AAR313_Discovery::url( AAR313_Discovery::AI_CATALOG_PATH ) . '>; rel="describedby"; type="application/json"';
		}
		if ( $s['agent_skills'] && $known ) {
			$links[] = '<' . AAR313_Discovery::url( AAR313_Discovery::SKILLS_PATH ) . '>; rel="describedby"; type="application/json"';
		}
		if ( $s['api_catalog'] && $known ) {
			$links[] = '<' . AAR313_Discovery::url( AAR313_Discovery::API_CATALOG_PATH ) . '>; rel="api-catalog"; type="application/linkset+json"';
		}
		return $links;
	}

	public static function page_headers() {
		if ( ! AAR313_Settings::active() || ! self::plain_page_request() || headers_sent() ) {
			return;
		}
		if ( AAR313_Settings::get( 'markdown' ) ) {
			header( 'Vary: Accept', false );
		}
		if ( ! AAR313_Settings::get( 'link_headers' ) ) {
			return;
		}
		$links     = array();
		$alternate = self::alternate_url();
		if ( '' !== $alternate ) {
			$links[] = '<' . esc_url_raw( $alternate ) . '>; rel="alternate"; type="text/markdown"';
		}
		if ( is_front_page() ) {
			$links = array_merge( $links, self::front_page_links() );
		}
		foreach ( $links as $link ) {
			header( 'Link: ' . $link, false );
		}
	}

	public static function head_links() {
		if ( ! AAR313_Settings::active() || ! self::plain_page_request() ) {
			return;
		}
		$alternate = self::alternate_url();
		if ( '' !== $alternate ) {
			echo '<link rel="alternate" type="text/markdown" href="' . esc_url( $alternate ) . '">' . "\n";
		}
		if ( is_front_page() && AAR313_Settings::get( 'ai_catalog' ) && AAR313_Settings::pretty_permalinks() && AAR313_Settings::well_known_ok() ) {
			echo '<link rel="ai-catalog" href="' . esc_url( AAR313_Discovery::url( AAR313_Discovery::AI_CATALOG_PATH ) ) . '">' . "\n";
		}
	}
}
