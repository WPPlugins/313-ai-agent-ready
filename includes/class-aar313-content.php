<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Content {

	const EXCLUDE_META = '_aar313_exclude';
	const MAX_BODY     = 100000;

	private static $robots = array();

	public static function init() {
		add_filter( 'factdesk_post_available', array( __CLASS__, 'factdesk_available' ), 10, 2 );
	}

	public static function is_excluded( $post ) {
		return in_array( (int) $post->ID, array_map( 'intval', (array) AAR313_Settings::get( 'exclude_ids' ) ), true )
			|| get_post_meta( $post->ID, self::EXCLUDE_META, true )
			|| get_post_meta( $post->ID, '_factdesk_exclude', true );
	}

	public static function factdesk_available( $ok, $post ) {
		return $ok && ! self::is_excluded( $post );
	}

	public static function is_available( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return false;
		}
		$types = AAR313_Settings::enabled_post_types();
		if ( 'product' === $post->post_type && AAR313_Settings::products_enabled() ) {
			$types[] = 'product';
		}
		$ok = 'publish' === $post->post_status
			&& '' === $post->post_password
			&& in_array( $post->post_type, $types, true )
			&& ! self::is_excluded( $post )
			&& ! self::is_noindex( $post )
			&& ! self::is_hidden_product( $post );
		return (bool) apply_filters( 'aar313_post_available', $ok, $post );
	}

	public static function is_hidden_product( $post ) {
		if ( 'product' !== $post->post_type || ! function_exists( 'wc_get_product' ) ) {
			return false;
		}
		$product = wc_get_product( $post );
		return ! $product || 'hidden' === $product->get_catalog_visibility();
	}

	public static function is_noindex( $post ) {
		$id   = (int) $post->ID;
		$type = $post->post_type;

		$yoast = (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true );
		if ( '1' === $yoast ) {
			return true;
		}
		if ( '2' !== $yoast && defined( 'WPSEO_VERSION' ) ) {
			$titles = get_option( 'wpseo_titles' );
			if ( is_array( $titles ) && ! empty( $titles[ 'noindex-' . $type ] ) ) {
				return true;
			}
		}

		$rank_math = get_post_meta( $id, 'rank_math_robots', true );
		if ( is_array( $rank_math ) && in_array( 'noindex', $rank_math, true ) ) {
			return true;
		}

		if ( 'yes' === get_post_meta( $id, '_seopress_robots_index', true ) ) {
			return true;
		}

		if ( '1' === (string) get_post_meta( $id, '_genesis_noindex', true ) ) {
			return true;
		}

		return self::robots_say_noindex( $post );
	}

	public static function robots_say_noindex( $post ) {
		$id = (int) $post->ID;
		if ( ! isset( self::$robots[ $id ] ) ) {
			$robots              = self::robots_for( $post );
			self::$robots[ $id ] = is_array( $robots ) && ! empty( $robots['noindex'] );
		}
		return self::$robots[ $id ];
	}

	private static function robots_for( $post ) {
		global $wp_query;
		if ( $wp_query instanceof WP_Query && $wp_query->is_singular() && (int) $wp_query->get_queried_object_id() === (int) $post->ID ) {
			return apply_filters( 'wp_robots', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}
		return self::robots_as_viewed( $post );
	}

	private static function robots_as_viewed( $post ) {
		global $wp_query, $wp_the_query;
		$args  = 'page' === $post->post_type ? array( 'page_id' => (int) $post->ID ) : array(
			'p'         => (int) $post->ID,
			'post_type' => $post->post_type,
		);
		$query = new WP_Query(
			array_merge(
				$args,
				array(
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
				)
			)
		);
		$saved = array( $wp_query, $wp_the_query, isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null );

		$GLOBALS['wp_query']     = $query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_the_query'] = $query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['post']         = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		self::forget_seo_context();
		$robots = apply_filters( 'wp_robots', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$GLOBALS['wp_query']     = $saved[0]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_the_query'] = $saved[1]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['post']         = $saved[2]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		self::forget_seo_context();
		return $robots;
	}

	private static function forget_seo_context() {
		$memoizer = 'Yoast\WP\SEO\Memoizers\Meta_Tags_Context_Memoizer';
		if ( ! function_exists( 'YoastSEO' ) || ! class_exists( $memoizer ) ) {
			return;
		}
		try {
			$context = YoastSEO()->classes->get( $memoizer );
			if ( is_object( $context ) && method_exists( $context, 'clear' ) ) {
				$context->clear();
			}
		} catch ( Throwable $error ) {
			return;
		}
	}

	public static function title( $post ) {
		$title = get_the_title( $post );
		$title = html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return '' !== trim( $title ) ? $title : '(untitled)';
	}

	public static function summary( $post, $length = 200 ) {
		$text = has_excerpt( $post ) ? $post->post_excerpt : strip_shortcodes( $post->post_content );
		return AAR313_Markdown::plain_text( $text, $length );
	}

	public static function type_label( $type ) {
		$object = get_post_type_object( $type );
		return $object ? $object->labels->singular_name : $type;
	}

	public static function term_names( $post ) {
		$names      = array();
		$taxonomies = get_object_taxonomies( $post->post_type, 'objects' );
		foreach ( $taxonomies as $taxonomy ) {
			if ( ! $taxonomy->public || 'post_format' === $taxonomy->name || 0 === strpos( $taxonomy->name, 'product_visibility' ) || 'product_type' === $taxonomy->name || 'product_shipping_class' === $taxonomy->name ) {
				continue;
			}
			$terms = get_the_terms( $post, $taxonomy->name );
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( 'uncategorized' !== $term->slug ) {
						$names[] = html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					}
				}
			}
		}
		return array_values( array_unique( $names ) );
	}

	public static function render( $post ) {
		global $wp_query;
		$previous_post   = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );
		$was_in_loop = $wp_query instanceof WP_Query ? $wp_query->in_the_loop : false;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->in_the_loop = true;
		}
		$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->in_the_loop = $was_in_loop;
		}
		$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( $previous_post ) {
			setup_postdata( $previous_post );
		}
		$markdown = AAR313_Markdown::convert( $html, get_permalink( $post ) );
		return (string) apply_filters( 'aar313_post_markdown', $markdown, $post );
	}

	private static function capped( $body, $url ) {
		if ( AAR313_Markdown::length( $body ) > self::MAX_BODY ) {
			return AAR313_Markdown::cut( $body, self::MAX_BODY ) . "\n\n[The rest of this page is not shown. Open " . $url . ' to read it all.]';
		}
		return $body;
	}

	private static function front_matter( $fields ) {
		$lines = array( '---' );
		foreach ( $fields as $key => $value ) {
			if ( '' !== (string) $value ) {
				$lines[] = $key . ': ' . wp_json_encode( (string) $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			}
		}
		$lines   = array_merge( $lines, AAR313_Search::front_matter_lines() );
		$lines[] = '---';
		$lines[] = '';
		return implode( "\n", $lines );
	}

	public static function document( $post ) {
		$url   = get_permalink( $post );
		$title = self::title( $post );
		$terms = self::term_names( $post );
		$head  = self::front_matter(
			array(
				'title'     => $title,
				'url'       => $url,
				'type'      => self::type_label( $post->post_type ),
				'published' => 'post' === $post->post_type ? get_the_date( 'Y-m-d', $post ) : '',
				'updated'   => get_the_modified_date( 'Y-m-d', $post ),
				'topics'    => implode( ', ', $terms ),
			)
		);
		$parts = array( '# ' . $title );
		$extra = self::product_section( $post );
		if ( '' !== $extra ) {
			$parts[] = $extra;
		}
		$body    = self::render( $post );
		$parts[] = '' !== $body ? self::capped( $body, $url ) : ( '' !== $extra ? '' : '(This page has no text content.)' );
		return $head . "\n" . trim( implode( "\n\n", $parts ) ) . "\n";
	}

	private static function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	public static function price_text( $product ) {
		if ( $product->is_type( 'variable' ) ) {
			$low  = $product->get_variation_price( 'min', true );
			$high = $product->get_variation_price( 'max', true );
			if ( '' === $low ) {
				return '';
			}
			return $low === $high ? self::money( $low ) : self::money( $low ) . ' to ' . self::money( $high );
		}
		$price = wc_get_price_to_display( $product );
		if ( '' === $product->get_price() ) {
			return '';
		}
		$text = self::money( $price );
		if ( $product->is_on_sale() && '' !== $product->get_regular_price() ) {
			$text .= ' (regular price ' . self::money( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . ')';
		}
		return $text;
	}

	private static function product_section( $post ) {
		if ( 'product' !== $post->post_type || ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$product = wc_get_product( $post );
		if ( ! $product ) {
			return '';
		}
		$lines = array();
		$price = self::price_text( $product );
		if ( '' !== $price ) {
			$lines[] = '- Price: ' . $price;
		}
		$lines[] = '- Availability: ' . ( $product->is_in_stock() ? 'In stock' : 'Out of stock' );
		if ( '' !== $product->get_sku() ) {
			$lines[] = '- SKU: ' . $product->get_sku();
		}
		$short = AAR313_Markdown::convert( $product->get_short_description(), get_permalink( $post ) );
		return implode( "\n", $lines ) . ( '' !== $short ? "\n\n" . $short : '' );
	}

	public static function key_links() {
		$links     = array();
		$locations = get_nav_menu_locations();
		$menu_id   = 0;
		foreach ( array( 'primary', 'main', 'menu-1', 'header', 'main-menu', 'primary-menu' ) as $preferred ) {
			if ( ! empty( $locations[ $preferred ] ) ) {
				$menu_id = (int) $locations[ $preferred ];
				break;
			}
		}
		if ( ! $menu_id && $locations ) {
			$menu_id = (int) reset( $locations );
		}
		if ( $menu_id ) {
			$items = wp_get_nav_menu_items( $menu_id );
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					if ( (int) $item->menu_item_parent > 0 || count( $links ) >= 20 ) {
						continue;
					}
					if ( 'post_type' === $item->type && ! self::is_available( (int) $item->object_id ) ) {
						continue;
					}
					$title = AAR313_Markdown::plain_text( $item->title );
					if ( '' !== $title && $item->url && '#' !== $item->url ) {
						$links[] = '- [' . $title . '](' . $item->url . ')';
					}
				}
			}
		}
		if ( ! $links ) {
			$pages = get_pages(
				array(
					'sort_column' => 'menu_order,post_title',
					'parent'      => 0,
					'number'      => 20,
				)
			);
			foreach ( $pages as $page ) {
				if ( count( $links ) < 15 && self::is_available( $page ) ) {
					$links[] = '- [' . self::title( $page ) . '](' . get_permalink( $page ) . ')';
				}
			}
		}
		return $links;
	}

	public static function recent_posts( $limit = 10 ) {
		if ( ! in_array( 'post', AAR313_Settings::enabled_post_types(), true ) ) {
			return array();
		}
		$posts = get_posts(
			array(
				'numberposts' => $limit * 2,
				'post_status' => 'publish',
			)
		);
		$items = array();
		foreach ( $posts as $post ) {
			if ( count( $items ) < $limit && self::is_available( $post ) ) {
				$items[] = '- [' . self::title( $post ) . '](' . get_permalink( $post ) . ')';
			}
		}
		return $items;
	}

	public static function home_document() {
		$name  = AAR313_Settings::site_name();
		$about = AAR313_Settings::about();
		$url   = home_url( '/' );
		$head  = self::front_matter(
			array(
				'title'       => $name,
				'url'         => $url,
				'description' => $about,
			)
		);
		$parts = array( '# ' . $name );
		if ( '' !== $about ) {
			$parts[] = '> ' . $about;
		}
		if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
			$front = get_post( (int) get_option( 'page_on_front' ) );
			if ( $front && self::is_available( $front ) ) {
				$body = self::render( $front );
				if ( '' !== $body ) {
					$parts[] = self::capped( $body, $url );
				}
			}
		}
		$links = self::key_links();
		if ( $links ) {
			$parts[] = "## Main pages\n\n" . implode( "\n", $links );
		}
		$recent = self::recent_posts( 10 );
		if ( $recent ) {
			$parts[] = "## Recent posts\n\n" . implode( "\n", $recent );
		}
		if ( AAR313_Settings::products_enabled() && function_exists( 'wc_get_page_permalink' ) ) {
			$shop = wc_get_page_permalink( 'shop' );
			if ( $shop ) {
				$parts[] = "## Shop\n\n- [All products](" . $shop . ')';
			}
		}
		$contact = AAR313_Settings::contact_lines();
		if ( $contact ) {
			$parts[] = "## Contact\n\n" . implode( "\n", $contact );
		}
		return $head . "\n" . implode( "\n\n", $parts ) . "\n";
	}

	public static function archive_document() {
		global $wp_query;
		$title = AAR313_Markdown::plain_text( wp_get_document_title() );
		$page  = max( 1, (int) get_query_var( 'paged' ) );
		$url   = get_pagenum_link( $page );
		$items = array();
		foreach ( (array) $wp_query->posts as $post ) {
			if ( ! self::is_available( $post ) ) {
				continue;
			}
			$line    = '- [' . self::title( $post ) . '](' . get_permalink( $post ) . ')';
			$summary = self::summary( $post, 160 );
			if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
				$product = wc_get_product( $post );
				$price   = $product ? self::price_text( $product ) : '';
				if ( '' !== $price ) {
					$line .= ' (' . $price . ')';
				}
				if ( $product && '' !== $product->get_short_description() ) {
					$summary = AAR313_Markdown::plain_text( $product->get_short_description(), 160 );
				}
			}
			$items[] = $line . ( '' !== $summary ? ': ' . $summary : '' );
		}
		$parts = array( '# ' . $title );
		$parts[] = $items ? implode( "\n", $items ) : 'Nothing to show here.';
		if ( $page < (int) $wp_query->max_num_pages ) {
			$parts[] = 'Next page: ' . get_pagenum_link( $page + 1 );
		}
		$head = self::front_matter(
			array(
				'title' => $title,
				'url'   => $url,
			)
		);
		return $head . "\n" . implode( "\n\n", $parts ) . "\n";
	}

	public static function resolve_markdown_path( $path ) {
		$target = substr( $path, 0, -3 );
		if ( '' === trim( $target, '/' ) ) {
			return null;
		}
		$id = url_to_postid( home_url( '/' . ltrim( $target, '/' ) . '/' ) );
		if ( ! $id ) {
			$id = url_to_postid( home_url( '/' . ltrim( $target, '/' ) ) );
		}
		if ( ! $id ) {
			return null;
		}
		$post = get_post( $id );
		return $post && self::is_available( $post ) ? $post : null;
	}
}
