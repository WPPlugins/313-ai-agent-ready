<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Discovery {

	const API_CATALOG_PATH = '.well-known/api-catalog';
	const AI_CATALOG_PATH  = '.well-known/ai-catalog.json';
	const SKILLS_PATH      = '.well-known/agent-skills/index.json';
	const POPPY_PATH       = '.well-known/poppy.json';
	const AUTH_PATH        = 'auth.md';
	const LLMS_PATH        = 'llms.txt';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		if ( ! AAR313_Settings::active() || ! AAR313_Settings::get( 'api_catalog' ) ) {
			return;
		}
		register_rest_route(
			'aar313/v1',
			'/openapi',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function () {
					$response = new WP_REST_Response( self::openapi() );
					$response->header( 'Access-Control-Allow-Origin', '*' );
					return $response;
				},
			)
		);
	}

	public static function url( $path ) {
		return home_url( '/' . $path );
	}

	public static function openapi_url() {
		return rest_url( 'aar313/v1/openapi' );
	}

	public static function skill_name() {
		$slug = sanitize_title( AAR313_Settings::site_name() );
		$slug = preg_replace( '/%[0-9a-f]{2}/i', '', $slug );
		$slug = trim( preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $slug ) ), '-' );
		$name = 'work-with-' . ( '' !== $slug ? $slug : 'this-site' );
		return rtrim( substr( $name, 0, 64 ), '-' );
	}

	public static function skill_path() {
		return '.well-known/agent-skills/' . self::skill_name() . '/SKILL.md';
	}

	public static function json( $data ) {
		return wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	public static function send( $body, $type ) {
		status_header( 200 );
		header_remove( 'Expires' );
		header( 'Content-Type: ' . $type );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'X-Robots-Tag: noindex' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function serve( $path ) {
		$s = AAR313_Settings::all();
		if ( self::API_CATALOG_PATH === $path && $s['api_catalog'] ) {
			self::send( self::json( self::api_catalog() ), 'application/linkset+json' );
		}
		if ( self::AI_CATALOG_PATH === $path && $s['ai_catalog'] ) {
			$catalog = self::ai_catalog();
			if ( $catalog['entries'] ) {
				self::send( self::json( $catalog ), 'application/json' );
			}
		}
		if ( self::SKILLS_PATH === $path && $s['agent_skills'] ) {
			self::send( self::json( self::skills_index() ), 'application/json' );
		}
		if ( self::skill_path() === $path && $s['agent_skills'] ) {
			self::send( self::skill_markdown(), 'text/markdown; charset=utf-8' );
		}
		if ( self::POPPY_PATH === $path && $s['poppy'] ) {
			self::send( self::json( self::poppy() ), 'application/json' );
		}
		if ( self::AUTH_PATH === $path && $s['auth_md'] ) {
			self::send( self::auth_markdown(), 'text/markdown; charset=utf-8' );
		}
		if ( self::LLMS_PATH === $path && $s['llms_txt'] && ! AAR313_Settings::factdesk_serves_llms() ) {
			self::send( self::llms(), 'text/plain; charset=utf-8' );
		}
		if ( AAR313_MCP::CARD_PATH === $path && AAR313_MCP::on() ) {
			self::send( self::json( AAR313_MCP::card() ), 'application/json' );
		}
	}

	public static function llms_available() {
		return AAR313_Settings::factdesk_serves_llms() || (bool) AAR313_Settings::get( 'llms_txt' ) || AAR313_Settings::root_file_exists( self::LLMS_PATH );
	}

	public static function skill_reachable() {
		return (bool) AAR313_Settings::get( 'agent_skills' ) && AAR313_Settings::well_known_ok();
	}

	public static function api_catalog() {
		$doc = array();
		if ( AAR313_Settings::get( 'agent_skills' ) ) {
			$doc[] = array(
				'href' => self::url( self::skill_path() ),
				'type' => 'text/markdown',
			);
		}
		$entry = array(
			'anchor'       => rest_url(),
			'service-desc' => array(
				array(
					'href' => self::openapi_url(),
					'type' => 'application/vnd.oai.openapi+json',
				),
			),
		);
		if ( $doc ) {
			$entry['service-doc'] = $doc;
		}
		$linkset = array( $entry );
		$card    = AAR313_Settings::mcp_card_url();
		$server  = AAR313_Settings::mcp_endpoint();
		if ( '' !== $card && '' !== $server ) {
			$mcp = array(
				'anchor'       => $server,
				'service-desc' => array(
					array(
						'href' => $card,
						'type' => 'application/json',
					),
				),
			);
			if ( $doc ) {
				$mcp['service-doc'] = $doc;
			}
			$linkset[] = $mcp;
		}
		return apply_filters( 'aar313_api_catalog', array( 'linkset' => $linkset ) );
	}

	private static function operation( $summary, $parameters = array() ) {
		$op = array(
			'summary'   => $summary,
			'responses' => array(
				'200' => array( 'description' => 'A JSON reply.' ),
			),
		);
		if ( $parameters ) {
			$op['parameters'] = $parameters;
		}
		return array( 'get' => $op );
	}

	private static function query_param( $name, $description ) {
		return array(
			'name'        => $name,
			'in'          => 'query',
			'description' => $description,
			'required'    => false,
			'schema'      => array( 'type' => 'string' ),
		);
	}

	private static function id_param() {
		return array(
			'name'     => 'id',
			'in'       => 'path',
			'required' => true,
			'schema'   => array( 'type' => 'integer' ),
		);
	}

	public static function openapi() {
		$site   = AAR313_Settings::site_name();
		$search = self::query_param( 'search', 'Words to look for.' );
		$paged  = self::query_param( 'per_page', 'How many results to return, up to 100.' );
		$paths  = array(
			'/wp/v2/search'     => self::operation( 'Search published content.', array( $search, $paged ) ),
			'/wp/v2/pages'      => self::operation( 'List published pages.', array( $search, $paged ) ),
			'/wp/v2/pages/{id}' => self::operation( 'Read one published page.', array( self::id_param() ) ),
			'/wp/v2/posts'      => self::operation( 'List published posts.', array( $search, $paged ) ),
			'/wp/v2/posts/{id}' => self::operation( 'Read one published post.', array( self::id_param() ) ),
		);
		if ( AAR313_Settings::products_enabled() ) {
			$paths['/wc/store/v1/products']      = self::operation( 'List and search products with prices and stock.', array( $search, $paged ) );
			$paths['/wc/store/v1/products/{id}'] = self::operation( 'Read one product.', array( self::id_param() ) );
		}
		return apply_filters(
			'aar313_openapi',
			array(
				'openapi' => '3.1.0',
				'info'    => array(
					'title'       => $site . ' public API',
					'version'     => AAR313_VERSION,
					'description' => 'The public, read-only WordPress REST routes of ' . $site . '. No sign-in is needed to read published content.',
				),
				'servers' => array( array( 'url' => untrailingslashit( rest_url() ) ) ),
				'paths'   => $paths,
			)
		);
	}

	private static function catalog_entry( $namespace, $name, $title, $type, $url, $description, $queries ) {
		return array(
			'identifier'            => 'urn:air:' . AAR313_Settings::host() . ':' . $namespace . ':' . $name,
			'displayName'           => $title,
			'type'                  => $type,
			'url'                   => $url,
			'description'           => $description,
			'representativeQueries' => $queries,
		);
	}

	public static function ai_catalog() {
		$site    = AAR313_Settings::site_name();
		$s       = AAR313_Settings::all();
		$entries = array();
		$card    = AAR313_Settings::mcp_card_url();
		if ( '' !== $card ) {
			$entries[] = self::catalog_entry(
				'mcp',
				'site',
				$site . ' MCP server',
				'application/mcp-server-card+json',
				$card,
				'A read-only MCP server for ' . $site . '. No sign-in.',
				array( 'search ' . $site, 'read a page on ' . $site, 'what does ' . $site . ' offer' )
			);
		}
		if ( $s['api_catalog'] ) {
			$entries[] = self::catalog_entry(
				'api',
				'public-data',
				$site . ' public API',
				'application/vnd.oai.openapi+json',
				self::openapi_url(),
				'The public, read-only REST routes of ' . $site . '.',
				array( 'list pages on ' . $site, 'search ' . $site . ' as JSON' )
			);
		}
		if ( $s['agent_skills'] ) {
			$entries[] = self::catalog_entry(
				'skill',
				self::skill_name(),
				'Work with ' . $site,
				'application/agent-skills+md',
				self::url( self::skill_path() ),
				'How to read ' . $site . ', search it and send a person to the right page.',
				array( 'what does ' . $site . ' offer', 'how do I contact ' . $site, 'tell me about ' . $site )
			);
		}
		if ( self::llms_available() ) {
			$entries[] = self::catalog_entry(
				'docs',
				'llms',
				$site . ' site overview',
				'text/markdown',
				self::url( self::LLMS_PATH ),
				'A summary of ' . $site . ' with links to its main pages.',
				array( 'overview of ' . $site, 'main pages on ' . $site )
			);
		}
		if ( $s['markdown'] && AAR313_Settings::pretty_permalinks() ) {
			$entries[] = self::catalog_entry(
				'docs',
				'home',
				$site . ' home page',
				'text/markdown',
				self::url( 'index.md' ),
				'The home page of ' . $site . ' as Markdown.',
				array( 'who is ' . $site, 'what is on the ' . $site . ' home page' )
			);
		}
		return apply_filters(
			'aar313_ai_catalog',
			array(
				'specVersion' => '1.0',
				'host'        => array(
					'displayName' => $site,
					'identifier'  => untrailingslashit( home_url( '/' ) ),
				),
				'entries'     => $entries,
			)
		);
	}

	public static function skills_index() {
		return array(
			'$schema' => 'https://schemas.agentskills.io/discovery/0.2.0/schema.json',
			'skills'  => array(
				array(
					'name'        => self::skill_name(),
					'type'        => 'skill-md',
					'description' => self::skill_description(),
					'url'         => '/' . self::skill_path(),
					'digest'      => 'sha256:' . hash( 'sha256', self::skill_markdown() ),
				),
			),
		);
	}

	private static function skill_description() {
		$site  = AAR313_Settings::site_name();
		$about = AAR313_Settings::about();
		$text  = 'Answer questions about ' . $site . ( '' !== $about ? ' (' . AAR313_Markdown::plain_text( $about, 300 ) . ')' : '' ) . ' from its own website, and send a person to the right page. Use when someone asks what ' . $site . ' offers or how to get in touch.';
		return preg_replace( '/\s+/', ' ', $text );
	}

	public static function skill_markdown() {
		$site  = AAR313_Settings::site_name();
		$about = AAR313_Settings::about();
		$s     = AAR313_Settings::all();
		$rest  = rest_url();

		$read = array();
		if ( self::llms_available() ) {
			$read[] = '- Overview with links to the main pages: ' . self::url( self::LLMS_PATH );
		}
		if ( $s['markdown'] && AAR313_Settings::pretty_permalinks() ) {
			$read[] = '- Any page as Markdown: add `.md` to its address. The home page is ' . self::url( 'index.md' ) . '.';
		}
		if ( AAR313_Settings::negotiation_on() ) {
			$read[] = '- Requesting a normal page address with the header `Accept: text/markdown` returns the same Markdown.';
		}
		$read[] = '- Search as JSON: `GET ' . add_query_arg( 'search', 'your+words', $rest . 'wp/v2/search' ) . '`';

		$parts = array(
			"---\nname: " . self::skill_name() . "\ndescription: " . wp_json_encode( self::skill_description(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n---",
			'# Working with ' . $site,
		);
		if ( '' !== $about ) {
			$parts[] = $about;
		}
		$parts[] = "## Where to read\n\n" . implode( "\n", $read );
		if ( AAR313_Search::advertised() ) {
			$copy    = $s['markdown'] ? ' each with its address, its Markdown copy and a short passage.' : ' each with its address and a short passage.';
			$parts[] = "## Search this site\n\n`GET " . AAR313_Search::example() . '` returns the pages that best match your words, in Markdown:' . $copy . " Put the words in `q`, URL-encoded. The HTTP `QUERY` method also works, with the words as a plain-text body or as JSON: `{\"q\": \"your words\"}`.";
		}

		$server = AAR313_Settings::mcp_endpoint();
		if ( '' !== $server ) {
			$parts[] = "## Connect directly\n\nA read-only MCP server with no sign-in: " . $server . ' (Streamable HTTP).';
		}
		if ( AAR313_Settings::products_enabled() ) {
			$parts[] = "## Shop\n\nProducts with prices and stock: `GET " . add_query_arg( 'search', 'your+words', $rest . 'wc/store/v1/products' ) . '`. Quote prices only from this site, and send the person to the product page to buy.';
		}
		$contact = AAR313_Settings::contact_lines();
		if ( $contact ) {
			$parts[] = "## Getting in touch\n\n" . implode( "\n", $contact );
		}
		$notes = trim( (string) $s['instructions'] );
		if ( '' !== $notes ) {
			$parts[] = "## Notes from the site owner\n\n" . $notes;
		}
		$parts[] = "## Ground rules\n\n- State only what " . $site . " says. If the site does not answer a question, say so and suggest contacting the team.\n- Do not promise results, delivery dates or prices on behalf of " . $site . ".\n- Reading needs no sign-in. A person buys, books or sends a form themselves.";
		return (string) apply_filters( 'aar313_skill_markdown', implode( "\n\n", $parts ) . "\n" );
	}

	public static function poppy() {
		return array(
			'protocol_version' => '0.1',
			'organization'     => array(
				'name'   => AAR313_Settings::site_name(),
				'domain' => preg_replace( '/^www\./', '', AAR313_Settings::host() ),
			),
			'web'              => (object) array(),
		);
	}

	public static function auth_markdown() {
		$site  = AAR313_Settings::site_name();
		$open  = array();
		if ( AAR313_Settings::get( 'markdown' ) ) {
			$open[] = 'its pages as Markdown';
		}
		if ( self::skill_reachable() ) {
			$open[] = 'its agent skill';
		}
		if ( AAR313_Settings::get( 'api_catalog' ) && AAR313_Settings::well_known_ok() ) {
			$open[] = 'its API catalog';
		}
		$open[] = 'the public REST routes';
		$last   = array_pop( $open );
		$list   = $open ? implode( ', ', $open ) . ' and ' . $last : $last;
		$parts  = array(
			'# ' . $site . ' auth.md',
			"## Who this is for\n\nAI agents acting for a person, and the people who run them.",
			"## Reading needs no credentials\n\nEverything this site publishes for agents is public and read-only: " . $list . '. Do not register in order to read.',
		);
		if ( wp_is_application_passwords_available() ) {
			$parts[] = "## Getting credentials to act for a person\n\nThis site uses WordPress Application Passwords. There is no self-service sign-up for agents: only a person who already has an account on this site can issue one.\n\n- Method: `application-passwords`\n- Registration endpoint: " . admin_url( 'authorize-application.php' ) . "\n- Parameters: `app_name` (required), `app_id` (a UUID, optional), `success_url` (an HTTPS address, optional)\n\nSend the person to the registration endpoint. They sign in, review the request and approve it. With a `success_url`, they return there with `user_login` and `password` added to the address.";
			$parts[] = "## Using the credential\n\nSend the user name and application password with HTTP Basic authentication over HTTPS, as `Authorization: Basic <base64 of user_login:password>`, to the REST API at " . rest_url() . ". The credential has the same permissions as that person's account, so ask only for what the task needs.";
			$parts[] = "## Revoking\n\nThe person removes the application password at any time from their profile page: " . admin_url( 'profile.php' );
		} else {
			$parts[] = "## Getting credentials\n\nThis site offers no credentials to agents. There is nothing to register for.";
		}
		return (string) apply_filters( 'aar313_auth_markdown', implode( "\n\n", $parts ) . "\n" );
	}

	public static function llms() {
		$lines = array( '# ' . AAR313_Settings::site_name(), '' );
		$about = AAR313_Settings::about();
		if ( '' !== $about ) {
			$lines[] = '> ' . $about;
			$lines[] = '';
		}
		$read = array();
		if ( AAR313_Settings::get( 'markdown' ) && AAR313_Settings::pretty_permalinks() ) {
			$read[] = 'Any page on this site can be read as Markdown by adding .md to its address.';
		}
		if ( self::skill_reachable() ) {
			$read[] = 'Agent skill: ' . self::url( self::skill_path() );
		}
		if ( AAR313_Search::advertised() ) {
			$read[] = 'Search, with Markdown results: ' . AAR313_Search::example();
		}
		if ( AAR313_MCP::on() ) {
			$read[] = 'Read-only MCP server, no sign-in: ' . AAR313_MCP::endpoint() . ' (Streamable HTTP).';
		}
		if ( $read ) {
			$lines[] = implode( ' ', $read );
			$lines[] = '';
		}

		$pages = get_pages(
			array(
				'sort_column' => 'menu_order,post_title',
				'number'      => 60,
			)
		);
		$items = array();
		foreach ( $pages as $page ) {
			if ( count( $items ) < 40 && AAR313_Content::is_available( $page ) ) {
				$summary = AAR313_Content::summary( $page, 140 );
				$items[] = '- [' . AAR313_Content::title( $page ) . '](' . get_permalink( $page ) . ')' . ( '' !== $summary ? ': ' . $summary : '' );
			}
		}
		if ( $items ) {
			$lines[] = '## Pages';
			$lines[] = '';
			$lines   = array_merge( $lines, $items, array( '' ) );
		}

		$recent = AAR313_Content::recent_posts( 20 );
		if ( $recent ) {
			$lines[] = '## Recent posts';
			$lines[] = '';
			$lines   = array_merge( $lines, $recent, array( '' ) );
		}

		if ( AAR313_Settings::products_enabled() ) {
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'number'     => 20,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);
			$items = array();
			$shop  = wc_get_page_permalink( 'shop' );
			if ( $shop ) {
				$items[] = '- [Shop](' . $shop . ')';
			}
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$link = get_term_link( $term );
					if ( ! is_wp_error( $link ) ) {
						$items[] = '- [' . html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) . '](' . $link . ')';
					}
				}
			}
			if ( $items ) {
				$lines[] = '## Products';
				$lines[] = '';
				$lines   = array_merge( $lines, $items, array( '' ) );
			}
		}

		$contact = AAR313_Settings::contact_lines();
		if ( $contact ) {
			$lines[] = '## Contact';
			$lines[] = '';
			$lines   = array_merge( $lines, $contact, array( '' ) );
		}

		return (string) apply_filters( 'aar313_llms_txt', implode( "\n", $lines ) );
	}
}
