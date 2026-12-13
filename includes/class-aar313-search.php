<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Search {

	const PATH         = '.well-known/search';
	const INSTRUCTIONS = 'Use this search API to find relevant content across this site with keywords or natural-language queries, instead of crawling individual pages. Results are returned in Markdown.';
	const MAX_QUERY    = 200;
	const MAX_BODY     = 2048;
	const MAX_RESULTS  = 10;
	const MAX_TERMS    = 8;
	const MAX_ANY      = 5;
	const POOL         = 30;
	const PASSAGE      = 300;

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'head_tags' ), 3 );
	}

	public static function on() {
		return AAR313_Settings::active() && (bool) AAR313_Settings::get( 'agent_search' ) && AAR313_Settings::pretty_permalinks();
	}

	public static function advertised() {
		return self::on() && AAR313_Settings::well_known_ok();
	}

	public static function url() {
		return AAR313_Discovery::url( self::PATH );
	}

	public static function endpoint() {
		return self::url() . '?q={query}';
	}

	public static function example( $words = 'your+words' ) {
		return self::url() . '?q=' . $words;
	}

	public static function documentation() {
		return AAR313_Settings::get( 'agent_skills' ) && AAR313_Settings::well_known_ok() ? AAR313_Discovery::url( AAR313_Discovery::skill_path() ) : '';
	}

	public static function advert() {
		$advert = array(
			'instructions' => self::INSTRUCTIONS,
			'endpoint'     => self::endpoint(),
			'method'       => 'GET',
		);
		$documentation = self::documentation();
		if ( '' !== $documentation ) {
			$advert['documentation'] = $documentation;
		}
		return $advert;
	}

	public static function head_tags() {
		if ( ! self::advertised() || ! AAR313_Router::plain_page_request() ) {
			return;
		}
		foreach ( self::advert() as $name => $value ) {
			echo '<meta name="' . esc_attr( 'agent:' . $name ) . '" content="' . esc_attr( $value ) . '">' . "\n";
		}
	}

	public static function front_matter_lines() {
		if ( ! self::advertised() ) {
			return array();
		}
		$lines = array( 'agent:' );
		foreach ( self::advert() as $name => $value ) {
			$lines[] = '  ' . $name . ': ' . wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		}
		return $lines;
	}

	public static function serve( $method ) {
		if ( ! self::on() ) {
			return;
		}
		if ( 'OPTIONS' === $method ) {
			self::reply( 204, '', $method );
		}
		if ( ! in_array( $method, array( 'GET', 'HEAD', 'QUERY' ), true ) ) {
			self::reply( 405, "# Search for agents\n\nUse GET with your words in q, or QUERY with the words as the request body.\n", $method );
		}
		$query = 'QUERY' === $method ? self::clean( self::body_query() ) : '';
		if ( '' === $query ) {
			$query = self::clean( self::url_query() );
		}
		if ( '' === $query ) {
			self::reply( 400, "# Search for agents\n\nAdd your search words to the address, for example: " . self::example( 'contact' ) . "\n", $method );
		}
		self::reply( 200, self::results( $query, self::find( self::terms( $query ), $query ) ), $method );
	}

	private static function url_query() {
		return isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private static function body_query() {
		$raw = file_get_contents( 'php://input', false, null, 0, self::MAX_BODY ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! is_string( $raw ) || '' === $raw ) {
			return '';
		}
		$type = isset( $_SERVER['CONTENT_TYPE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['CONTENT_TYPE'] ) ) ) : '';
		if ( false !== strpos( $type, 'json' ) ) {
			$data = json_decode( $raw, true );
			return is_array( $data ) && isset( $data['q'] ) && is_scalar( $data['q'] ) ? sanitize_text_field( (string) $data['q'] ) : '';
		}
		return sanitize_text_field( $raw );
	}

	public static function clean( $query ) {
		$query = trim( preg_replace( '/\s+/u', ' ', (string) $query ) );
		if ( AAR313_Markdown::length( $query ) > self::MAX_QUERY ) {
			$query = trim( function_exists( 'mb_substr' ) ? mb_substr( $query, 0, self::MAX_QUERY, 'UTF-8' ) : substr( $query, 0, self::MAX_QUERY ) );
		}
		return $query;
	}

	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	public static function terms( $query ) {
		$stop  = array( 'a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'can', 'do', 'does', 'for', 'from', 'how', 'i', 'in', 'is', 'it', 'me', 'my', 'of', 'on', 'or', 'our', 'the', 'this', 'to', 'was', 'we', 'what', 'when', 'where', 'which', 'who', 'why', 'will', 'with', 'you', 'your' );
		$text  = preg_replace( '/[^\p{L}\p{N}\'-]+/u', ' ', self::lower( $query ) );
		$words = preg_split( '/\s+/', trim( (string) $text ) );
		$terms = array();
		foreach ( (array) $words as $word ) {
			$word = trim( (string) $word, "'-" );
			if ( '' === $word || in_array( $word, $stop, true ) || AAR313_Markdown::length( $word ) < 2 || in_array( $word, $terms, true ) ) {
				continue;
			}
			$terms[] = $word;
			if ( count( $terms ) >= self::MAX_TERMS ) {
				break;
			}
		}
		return $terms;
	}

	private static function types() {
		$types = AAR313_Settings::enabled_post_types();
		if ( AAR313_Settings::products_enabled() ) {
			$types[] = 'product';
		}
		return $types;
	}

	private static function ids( $words ) {
		$types = self::types();
		if ( ! $types ) {
			return array();
		}
		$query = new WP_Query(
			array(
				's'                   => $words,
				'post_type'           => $types,
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => self::POOL,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		return array_map( 'intval', (array) $query->posts );
	}

	private static function listed( $post ) {
		if ( ! AAR313_Content::is_available( $post ) ) {
			return false;
		}
		if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post );
			return $product && 'catalog' !== $product->get_catalog_visibility();
		}
		return true;
	}

	private static function keep( $ids ) {
		$posts = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post && self::listed( $post ) ) {
				$posts[] = $post;
				if ( count( $posts ) >= self::MAX_RESULTS ) {
					break;
				}
			}
		}
		return $posts;
	}

	public static function find( $terms, $query ) {
		if ( ! $terms ) {
			return self::keep( self::ids( $query ) );
		}
		$posts = self::keep( self::ids( implode( ' ', $terms ) ) );
		if ( $posts || count( $terms ) < 2 ) {
			return $posts;
		}
		$hits = array();
		$best = array();
		foreach ( array_slice( $terms, 0, self::MAX_ANY ) as $term ) {
			foreach ( self::ids( $term ) as $rank => $id ) {
				$hits[ $id ] = isset( $hits[ $id ] ) ? $hits[ $id ] + 1 : 1;
				$best[ $id ] = isset( $best[ $id ] ) ? min( $best[ $id ], $rank ) : $rank;
			}
		}
		$ids = array_keys( $hits );
		usort(
			$ids,
			static function ( $a, $b ) use ( $hits, $best ) {
				if ( $hits[ $a ] !== $hits[ $b ] ) {
					return $hits[ $b ] - $hits[ $a ];
				}
				return $best[ $a ] - $best[ $b ];
			}
		);
		return self::keep( $ids );
	}

	public static function markdown_url( $post ) {
		if ( ! AAR313_Settings::get( 'markdown' ) || ! AAR313_Settings::pretty_permalinks() ) {
			return '';
		}
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
			return AAR313_Discovery::url( 'index.md' );
		}
		return untrailingslashit( get_permalink( $post ) ) . '.md';
	}

	private static function overview_url() {
		if ( AAR313_Discovery::llms_available() ) {
			return AAR313_Discovery::url( AAR313_Discovery::LLMS_PATH );
		}
		if ( AAR313_Settings::get( 'markdown' ) && AAR313_Settings::pretty_permalinks() ) {
			return AAR313_Discovery::url( 'index.md' );
		}
		return home_url( '/' );
	}

	public static function passage( $post, $terms ) {
		if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post );
			if ( $product && '' !== trim( (string) $product->get_short_description() ) ) {
				return AAR313_Markdown::plain_text( $product->get_short_description(), self::PASSAGE );
			}
		}
		$text = AAR313_Markdown::plain_text( strip_shortcodes( $post->post_content ) );
		if ( '' === $text || ! function_exists( 'mb_stripos' ) ) {
			return AAR313_Content::summary( $post, self::PASSAGE );
		}
		$at = false;
		foreach ( $terms as $term ) {
			$found = mb_stripos( $text, $term, 0, 'UTF-8' );
			if ( false !== $found && ( false === $at || $found < $at ) ) {
				$at = $found;
			}
		}
		if ( false === $at ) {
			return AAR313_Content::summary( $post, self::PASSAGE );
		}
		$length = mb_strlen( $text, 'UTF-8' );
		$start  = max( 0, $at - 80 );
		if ( $start > 0 ) {
			$space = mb_strpos( $text, ' ', $start, 'UTF-8' );
			$start = false !== $space && $space < $at ? $space + 1 : $start;
		}
		$piece = mb_substr( $text, $start, self::PASSAGE, 'UTF-8' );
		$more  = $start + self::PASSAGE < $length;
		if ( $more ) {
			$space = mb_strrpos( $piece, ' ', 0, 'UTF-8' );
			if ( false !== $space && $space > self::PASSAGE * 0.6 ) {
				$piece = mb_substr( $piece, 0, $space, 'UTF-8' );
			}
		}
		return ( $start > 0 ? '...' : '' ) . trim( $piece ) . ( $more ? '...' : '' );
	}

	public static function results( $query, $posts ) {
		$site  = AAR313_Settings::site_name();
		$parts = array( '# Search results for: "' . $query . '"' );
		if ( ! $posts ) {
			$parts[] = 'Nothing on ' . $site . ' matches these words. Try fewer or different words, or start from the site overview: ' . self::overview_url();
			return implode( "\n\n", $parts ) . "\n";
		}
		$count   = count( $posts );
		$copies  = AAR313_Settings::get( 'markdown' ) && AAR313_Settings::pretty_permalinks();
		$parts[] = $count . ( 1 === $count ? ' result' : ' results' ) . ' from ' . $site . ', best match first. Each result gives the page address' . ( $copies ? ', its Markdown copy' : '' ) . ' and a short passage.';
		$terms   = self::terms( $query );
		foreach ( $posts as $i => $post ) {
			$lines = array( '## ' . ( $i + 1 ) . '. ' . AAR313_Content::title( $post ), '', '- URL: ' . get_permalink( $post ) );
			$copy  = self::markdown_url( $post );
			if ( '' !== $copy ) {
				$lines[] = '- Markdown: ' . $copy;
			}
			$lines[] = '- Type: ' . AAR313_Content::type_label( $post->post_type );
			$lines[] = '- Updated: ' . get_the_modified_date( 'Y-m-d', $post );
			if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
				$product = wc_get_product( $post );
				$price   = $product ? AAR313_Content::price_text( $product ) : '';
				if ( '' !== $price ) {
					$lines[] = '- Price: ' . $price;
				}
				if ( $product ) {
					$lines[] = '- Availability: ' . ( $product->is_in_stock() ? 'In stock' : 'Out of stock' );
				}
			}
			$passage = self::passage( $post, $terms );
			if ( '' !== $passage ) {
				$lines[] = '';
				$lines[] = $passage;
			}
			$parts[] = implode( "\n", $lines );
		}
		return implode( "\n\n", $parts ) . "\n";
	}

	private static function reply( $status, $body, $method ) {
		AAR313_Router::stop_caching();
		status_header( $status );
		header_remove( 'Expires' );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Accept-Query: text/plain, application/json' );
		header( 'Allow: GET, HEAD, QUERY, OPTIONS' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Methods: GET, HEAD, QUERY, OPTIONS' );
		header( 'Access-Control-Allow-Headers: Content-Type' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Content-Signal: ' . AAR313_Settings::content_signal() );
		if ( 'HEAD' !== $method && '' !== $body ) {
			echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		exit;
	}
}
