<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Admin {

	const PAGE  = 'aar313';
	const GROUP = 'aar313';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'activation_notice' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( AAR313_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function page_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page(
			__( '313 AI Agent Ready', '313-ai-agent-ready' ),
			__( '313 AI Agent Ready', '313-ai-agent-ready' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	public static function register_settings() {
		register_setting(
			self::GROUP,
			AAR313_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'AAR313_Settings', 'sanitize' ),
				'default'           => AAR313_Settings::defaults(),
			)
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Your score', '313-ai-agent-ready' ) . '</a>' );
		return $links;
	}

	public static function activation_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! get_transient( AAR313_Settings::NOTICE ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		delete_transient( AAR313_Settings::NOTICE );
		if ( $screen && 'settings_page_' . self::PAGE === $screen->id ) {
			return;
		}
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<strong><?php esc_html_e( '313 AI Agent Ready is on.', '313-ai-agent-ready' ); ?></strong>
				<?php esc_html_e( 'AI search crawlers and AI assistants are welcome. AI training crawlers are asked to stay out until you allow them.', '313-ai-agent-ready' ); ?>
				<a href="<?php echo esc_url( self::page_url() ); ?>"><?php esc_html_e( 'See your score and choose your AI policy', '313-ai-agent-ready' ); ?></a>
			</p>
		</div>
		<?php
	}

	public static function scan_url() {
		return 'https://isitagentready.com/' . AAR313_Settings::host();
	}

	private static function dns_records() {
		$host   = preg_replace( '/^www\./', '', AAR313_Settings::host() );
		$label  = '' !== AAR313_Settings::mcp_endpoint() ? '_mcp' : '_index';
		$alpn   = '_mcp' === $label ? 'alpn="mcp,h2,h3"' : 'alpn="h2,h3"';
		$lines  = array();
		$lines[] = $label . '._agents.' . $host . '. 3600 IN SVCB 1 ' . $host . '. ' . $alpn . ' port=443';
		$lines[] = '_catalog._agents.' . $host . '. 3600 IN TXT "url=' . AAR313_Discovery::url( AAR313_Discovery::AI_CATALOG_PATH ) . '"';
		return array(
			'lines'  => implode( "\n", $lines ),
			'lookup' => $label . '._agents.' . $host,
		);
	}

	private static function text() {
		return array(
			'checking'         => __( 'Checking...', '313-ai-agent-ready' ),
			'pass'             => __( 'Passing', '313-ai-agent-ready' ),
			'fail'             => __( 'Needs work', '313-ai-agent-ready' ),
			'needsYou'         => __( 'Needs you', '313-ai-agent-ready' ),
			'leftOut'          => __( 'Left out on purpose', '313-ai-agent-ready' ),
			'copied'           => __( 'Copied.', '313-ai-agent-ready' ),
			'copyFailed'       => __( 'Select the text and copy it with Ctrl+C (Cmd+C on a Mac).', '313-ai-agent-ready' ),
			'dnsChecking'      => __( 'Looking up your DNS records...', '313-ai-agent-ready' ),
			'dnsNone'          => __( 'No record found yet. New DNS records can take a few hours to appear.', '313-ai-agent-ready' ),
			'dnsNoSec'         => __( 'The record is there, but DNSSEC was not validated. Turn on DNSSEC at your DNS host, and add the DS record it gives you at your domain registrar.', '313-ai-agent-ready' ),
			'dnsOk'            => __( 'Record found and DNSSEC validated. This check passes.', '313-ai-agent-ready' ),
			'dnsError'         => __( 'The lookup failed. Try again in a moment.', '313-ai-agent-ready' ),
			'levels'           => array(
				__( 'Not Ready', '313-ai-agent-ready' ),
				__( 'Basic Web Presence', '313-ai-agent-ready' ),
				__( 'Bot-Aware', '313-ai-agent-ready' ),
				__( 'Agent-Readable', '313-ai-agent-ready' ),
				__( 'Agent-Integrated', '313-ai-agent-ready' ),
				__( 'Agent-Native', '313-ai-agent-ready' ),
			),
			/* translators: %d: level number from 0 to 5 */
			'levelLabel'       => __( 'Level %d', '313-ai-agent-ready' ),
			/* translators: 1: checks passing, 2: checks in the profile */
			'contentProfile'   => __( 'Blog or business site profile: %1$d of %2$d checks', '313-ai-agent-ready' ),
			/* translators: 1: checks passing, 2: checks in the profile */
			'allProfile'       => __( 'All checks: %1$d of %2$d', '313-ai-agent-ready' ),
			'groups'           => array(
				'discoverability' => __( 'Discoverability', '313-ai-agent-ready' ),
				'content'         => __( 'Content', '313-ai-agent-ready' ),
				'bots'            => __( 'Bot access control', '313-ai-agent-ready' ),
				'protocols'       => __( 'API, MCP and skills', '313-ai-agent-ready' ),
				'extras'          => __( 'Also checked (the report does not score these)', '313-ai-agent-ready' ),
			),
			'names'            => array(
				'robotsTxt'     => __( 'robots.txt', '313-ai-agent-ready' ),
				'sitemap'       => __( 'Sitemap', '313-ai-agent-ready' ),
				'linkHeaders'   => __( 'Link headers', '313-ai-agent-ready' ),
				'dnsAid'        => __( 'DNS for AI discovery', '313-ai-agent-ready' ),
				'markdown'      => __( 'Markdown negotiation', '313-ai-agent-ready' ),
				'aiRules'       => __( 'AI bot rules', '313-ai-agent-ready' ),
				'signals'       => __( 'Content Signals', '313-ai-agent-ready' ),
				'apiCatalog'    => __( 'API catalog', '313-ai-agent-ready' ),
				'oauth'         => __( 'OAuth discovery', '313-ai-agent-ready' ),
				'oauthResource' => __( 'OAuth protected resource', '313-ai-agent-ready' ),
				'authMd'        => __( 'Auth.md', '313-ai-agent-ready' ),
				'mcpCard'       => __( 'MCP Server Card', '313-ai-agent-ready' ),
				'a2a'           => __( 'A2A agent card', '313-ai-agent-ready' ),
				'skills'        => __( 'Agent skills', '313-ai-agent-ready' ),
				'webMcp'        => __( 'WebMCP', '313-ai-agent-ready' ),
				'ard'           => __( 'AI catalog (ARD)', '313-ai-agent-ready' ),
				'llms'          => __( 'llms.txt', '313-ai-agent-ready' ),
				'poppy'         => __( 'Personal Agent Protocol', '313-ai-agent-ready' ),
				'searchAgents'  => __( 'Search for Agents', '313-ai-agent-ready' ),
				'visitors'      => __( 'Visitors still get normal pages', '313-ai-agent-ready' ),
			),
			'messages'         => array(
				'robotsTxtPass'     => __( 'Your robots.txt is live and readable.', '313-ai-agent-ready' ),
				'robotsTxtFail'     => __( 'Your robots.txt did not load as plain text. A security rule or server setting may be in the way.', '313-ai-agent-ready' ),
				'sitemapPass'       => __( 'Your sitemap is listed in robots.txt and loads as valid XML.', '313-ai-agent-ready' ),
				'sitemapFail'       => __( 'No working sitemap was found. Turn on the sitemap in your SEO plugin, or allow the WordPress sitemap at /wp-sitemap.xml.', '313-ai-agent-ready' ),
				'linkHeadersPass'   => __( 'Your home page points agents to your discovery files.', '313-ai-agent-ready' ),
				'linkHeadersFail'   => __( 'Your home page has no useful Link header yet. A page cache may be serving an old copy: clear it and check again.', '313-ai-agent-ready' ),
				'dnsAidPass'        => __( 'DNS records found and DNSSEC validated.', '313-ai-agent-ready' ),
				'dnsAidFail'        => __( 'This one is done at your DNS host, not in WordPress. The exact records are further down this page.', '313-ai-agent-ready' ),
				'markdownPass'      => __( 'Agents that ask for Markdown get a clean copy of your pages.', '313-ai-agent-ready' ),
				'markdownFail'      => __( 'Asking for Markdown did not return Markdown. Clear your page cache and check again.', '313-ai-agent-ready' ),
				'markdownOff'       => __( 'Markdown is switched off in the settings below.', '313-ai-agent-ready' ),
				'markdownHold'      => __( 'On hold to protect your visitors: see the warning at the top of this page.', '313-ai-agent-ready' ),
				'markdownLiteSpeed' => __( 'LiteSpeed Cache answered with a stored HTML page. Add these lines at the very top of your .htaccess file so Markdown requests skip the cache:', '313-ai-agent-ready' ),
				'markdownCache'     => __( 'A page cache answered with a stored HTML page. Tell your cache plugin not to serve cached pages to requests with the header "Accept: text/markdown". The .md addresses work either way.', '313-ai-agent-ready' ),
				'aiRulesPass'       => __( 'AI crawlers have their own rules, set by your AI policy below.', '313-ai-agent-ready' ),
				'aiRulesFail'       => __( 'AI crawlers have no rules of their own yet.', '313-ai-agent-ready' ),
				'signalsPass'       => __( 'Your robots.txt says how AI systems may use your content.', '313-ai-agent-ready' ),
				'signalsFail'       => __( 'No Content-Signal line was found in your robots.txt.', '313-ai-agent-ready' ),
				'robotsPhysical'    => __( 'Your site has a robots.txt file on disk, so WordPress cannot add to it. Paste these lines into that file:', '313-ai-agent-ready' ),
				'apiCatalogPass'    => __( 'Agents can find your public API and its description.', '313-ai-agent-ready' ),
				'apiCatalogFail'    => __( 'The API catalog did not load. Your server may block addresses starting with /.well-known, or the REST API may be blocked for visitors.', '313-ai-agent-ready' ),
				'oauthLeftOut'      => __( 'This file describes a sign-in server, which WordPress does not include. Publishing it without one would mislead agents, so 313 AI Agent Ready does not. The report does not count it in the score.', '313-ai-agent-ready' ),
				'oauthPass'         => __( 'Sign-in details for agents were found on your site, published by your server or another plugin.', '313-ai-agent-ready' ),
				'oauthResourcePass' => __( 'Details of a sign-in protected resource were found on your site, published by your server or another plugin.', '313-ai-agent-ready' ),
				'authMdPublished'   => __( 'Your auth.md is published. It tells agents that reading needs no sign-in, and how a person with an account can issue an application password. The report also looks for a way for agents to register themselves, which WordPress does not have, so it does not pass this check there. It is not scored.', '313-ai-agent-ready' ),
				'authMdFail'        => __( 'auth.md did not load.', '313-ai-agent-ready' ),
				'wellKnownBlocked'  => __( 'Your server answers addresses starting with /.well-known/ itself, so this cannot reach agents. See the note at the top of this page.', '313-ai-agent-ready' ),
				'a2aPass'           => __( 'An A2A agent card was found.', '313-ai-agent-ready' ),
				'a2aLeftOut'        => __( 'An agent card describes an AI agent your business runs. 313 AI Agent Ready does not add one, because it cannot know of such an agent. The report leaves this check out unless you ask for it.', '313-ai-agent-ready' ),
				'mcpCardPass'       => __( 'Agents can find your read-only MCP server.', '313-ai-agent-ready' ),
				'mcpCardFail'       => __( 'The server card did not load. If the read-only MCP server is switched off, switch it on under Settings below; if it is on, clear your page cache and check again.', '313-ai-agent-ready' ),
				'skillsPass'        => __( 'Your agent skill is published and its checksum matches.', '313-ai-agent-ready' ),
				'skillsFail'        => __( 'The agent skill did not load, or its checksum does not match.', '313-ai-agent-ready' ),
				'webMcpPass'        => __( 'WebMCP tools load on your home page, for browsers that support them.', '313-ai-agent-ready' ),
				'webMcpFail'        => __( 'The WebMCP script is not on your home page. Clear your page cache, and check that a script optimizer is not removing it.', '313-ai-agent-ready' ),
				'ardPass'           => __( 'Your AI catalog lists what agents can use on this site.', '313-ai-agent-ready' ),
				'ardFail'           => __( 'The AI catalog did not load or is missing from the home page.', '313-ai-agent-ready' ),
				'llmsPass'          => __( 'Your llms.txt gives agents a short guide to the site.', '313-ai-agent-ready' ),
				'llmsFail'          => __( 'No llms.txt was found.', '313-ai-agent-ready' ),
				'poppyPass'         => __( 'Your site identity is published for personal agents.', '313-ai-agent-ready' ),
				'poppyFail'         => __( 'The identity file did not load.', '313-ai-agent-ready' ),
				'searchPass'        => __( 'Agents can search your site in one request, and every page tells them where.', '313-ai-agent-ready' ),
				'searchFail'        => __( 'The search address did not answer with Markdown. Your server may block addresses starting with /.well-known.', '313-ai-agent-ready' ),
				'searchNoTags'      => __( 'The search answers, but your home page does not show its agent tags yet. A page cache may be serving an old copy: clear it and check again.', '313-ai-agent-ready' ),
				'searchOff'         => __( 'Search for agents is switched off in the settings below.', '313-ai-agent-ready' ),
				'visitorsPass'      => __( 'A normal browser request still gets your normal HTML page.', '313-ai-agent-ready' ),
				'visitorsFail'      => __( 'A normal browser request got Markdown. Clear your CDN and page cache now. Markdown negotiation has been put on hold.', '313-ai-agent-ready' ),
				'visitorsError'     => __( 'Your home page did not load just now. Press Check again in a minute.', '313-ai-agent-ready' ),
			),
		);
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'aar313-admin', AAR313_URL . 'assets/admin.css', array(), AAR313_VERSION );
		wp_enqueue_script( 'aar313-admin', AAR313_URL . 'assets/admin.js', array(), AAR313_VERSION, true );
		$state = AAR313_Settings::state();
		$s     = AAR313_Settings::all();
		wp_localize_script(
			'aar313-admin',
			'aar313Admin',
			array(
				'home'      => home_url( '/' ),
				'on'        => AAR313_Settings::active(),
				'markdown'  => (bool) $s['markdown'],
				'search'    => (bool) $s['agent_search'],
				'hold'      => (bool) $state['hold'],
				'reason'    => (string) $state['reason'],
				'dnsOk'     => (bool) $state['dns_ok'],
				'wellKnown' => AAR313_Settings::well_known_ok(),
				'dnsLookup' => self::dns_records()['lookup'],
				'physical'  => AAR313_Robots::physical_file_exists(),
				'safety'    => rest_url( 'aar313/v1/safety' ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'urls'      => array(
					'robots'        => home_url( '/robots.txt' ),
					'api'           => AAR313_Discovery::url( AAR313_Discovery::API_CATALOG_PATH ),
					'catalog'       => AAR313_Discovery::url( AAR313_Discovery::AI_CATALOG_PATH ),
					'skills'        => AAR313_Discovery::url( AAR313_Discovery::SKILLS_PATH ),
					'card'          => array( home_url( '/.well-known/mcp/server-card.json' ), home_url( '/.well-known/mcp/server-cards.json' ), home_url( '/.well-known/mcp.json' ) ),
					'a2a'           => home_url( '/.well-known/agent-card.json' ),
					'oauth'         => array( home_url( '/.well-known/oauth-authorization-server' ), home_url( '/.well-known/openid-configuration' ) ),
					'oauthResource' => home_url( '/.well-known/oauth-protected-resource' ),
					'webBotAuth'    => home_url( '/.well-known/http-message-signatures-directory' ),
					'auth'          => AAR313_Discovery::url( AAR313_Discovery::AUTH_PATH ),
					'poppy'         => AAR313_Discovery::url( AAR313_Discovery::POPPY_PATH ),
					'llms'          => AAR313_Discovery::url( AAR313_Discovery::LLMS_PATH ),
					'search'        => AAR313_Search::example( 'contact' ),
				),
				'text'      => self::text(),
			)
		);
	}

	private static function notices() {
		$s     = AAR313_Settings::all();
		$state = AAR313_Settings::state();
		if ( ! $s['enabled'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( '313 AI Agent Ready is switched off, so nothing is being added to your site. Switch it on under Settings below.', '313-ai-agent-ready' ) . '</p></div>';
		}
		if ( ! AAR313_Settings::site_is_public() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This site asks search engines not to index it (Settings, Reading), so 313 AI Agent Ready stays off and adds nothing until you untick that box.', '313-ai-agent-ready' ) . '</p></div>';
		}
		if ( ! AAR313_Settings::pretty_permalinks() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Permalinks are set to "Plain". Most discovery files need any other setting (Settings, Permalinks).', '313-ai-agent-ready' ) . '</p></div>';
		}
		if ( ! AAR313_Settings::at_domain_root() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This site is in a sub-folder. Agents look for discovery files at the root of the domain, so those checks cannot pass from here.', '313-ai-agent-ready' ) . '</p></div>';
		}
		$blocked = $s['enabled'] && ! AAR313_Settings::well_known_ok();
		echo '<div class="notice notice-warning inline" id="aar313-wellknown"' . ( $blocked ? '' : ' hidden' ) . '><p><strong>' . esc_html__( 'Your web server answers addresses that start with /.well-known/ itself.', '313-ai-agent-ready' ) . '</strong> ' . esc_html__( 'WordPress never sees those requests, so the agent skill, the API catalog, the AI catalog, the site identity file and the search cannot reach agents. 313 AI Agent Ready has stopped pointing agents to them. Ask your host to pass /.well-known/ requests on to WordPress, then press Check again.', '313-ai-agent-ready' ) . '</p></div>';
		if ( $state['hold'] && 'poisoned' === $state['reason'] ) {
			echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'Markdown negotiation is on hold.', '313-ai-agent-ready' ) . '</strong> ' . esc_html__( 'A normal browser request got a Markdown reply, so a cache in front of your site stored one. Clear your CDN and page cache now, then press Check again.', '313-ai-agent-ready' ) . '</p></div>';
		} elseif ( $state['hold'] && 'page_cache' === $state['reason'] ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Markdown negotiation is on hold to protect your visitors.', '313-ai-agent-ready' ) . '</strong> ' . esc_html__( 'A cache in front of your site answered a request for Markdown with a stored HTML page, so it does not keep the two apart. It could store a Markdown reply and show it to visitors. The .md addresses still work.', '313-ai-agent-ready' ) . '</p><p>' . esc_html__( 'Ask your host or CDN to vary the cache on the Accept header, or to skip the cache when the Accept header contains text/markdown. Then press Check again.', '313-ai-agent-ready' ) . '</p></div>';
		} elseif ( $state['hold'] ) {
			?>
			<div class="notice notice-warning inline">
				<p><strong><?php esc_html_e( 'Markdown negotiation is on hold to protect your visitors.', '313-ai-agent-ready' ); ?></strong> <?php esc_html_e( 'Cloudflare is storing your HTML pages, and it could store a Markdown reply at the same address and show it to visitors. The .md addresses still work.', '313-ai-agent-ready' ); ?></p>
				<p><?php esc_html_e( 'To finish, add a rule in Cloudflare (Caching, Cache Rules), place it last, set it to Bypass cache, and use this expression. Then press Check again.', '313-ai-agent-ready' ); ?></p>
				<pre class="aar313-pre" id="aar313-cf-rule">any(http.request.headers["accept"][*] contains "text/markdown")</pre>
				<p><button type="button" class="button" data-aar313-copy="aar313-cf-rule"><?php esc_html_e( 'Copy', '313-ai-agent-ready' ); ?></button></p>
			</div>
			<?php
		}
	}

	private static function toggle( $key, $label, $help = '' ) {
		$s = AAR313_Settings::all();
		?>
		<label class="aar313-block">
			<input type="checkbox" name="<?php echo esc_attr( AAR313_Settings::OPTION . '[' . $key . ']' ); ?>" value="1" <?php checked( ! empty( $s[ $key ] ) ); ?>>
			<?php echo esc_html( $label ); ?>
			<?php if ( '' !== $help ) : ?>
				<span class="description"><?php echo esc_html( $help ); ?></span>
			<?php endif; ?>
		</label>
		<?php
	}

	private static function crawler_list( $group ) {
		$groups = AAR313_Crawlers::groups();
		return isset( $groups[ $group ] ) ? implode( ', ', $groups[ $group ] ) : '';
	}

	private static function mcp_box() {
		$factdesk = AAR313_Settings::factdesk_active();
		$address  = AAR313_Settings::mcp_endpoint();
		?>
		<section class="aar313-card">
			<h2><?php esc_html_e( 'Your MCP server', '313-ai-agent-ready' ); ?></h2>
			<?php if ( '' !== $address ) : ?>
				<p><?php echo esc_html( $factdesk ? __( 'FactDesk is active, so it answers as your MCP server and 313 AI Agent Ready lists it for you.', '313-ai-agent-ready' ) : __( 'AI assistants and agents can connect to this address to search your site, read your pages and look up your products. It is read-only: they see what a visitor can see, and nothing can be changed through it.', '313-ai-agent-ready' ) ); ?></p>
				<pre class="aar313-pre" id="aar313-mcp"><?php echo esc_html( $address ); ?></pre>
				<p><button type="button" class="button" data-aar313-copy="aar313-mcp"><?php esc_html_e( 'Copy', '313-ai-agent-ready' ); ?></button></p>
				<p class="description"><?php esc_html_e( 'Paste it into any MCP client that connects to remote servers, or list it in public MCP directories.', '313-ai-agent-ready' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'The read-only MCP server is switched off, so the MCP Server Card check cannot pass. Switch it on under Settings below.', '313-ai-agent-ready' ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = AAR313_Settings::all();
		$name = AAR313_Settings::OPTION;
		$dns  = self::dns_records();
		?>
		<div class="wrap aar313">
			<h1 class="screen-reader-text"><?php esc_html_e( '313 AI Agent Ready', '313-ai-agent-ready' ); ?></h1>
			<div class="aar313-hero">
				<div class="aar313-hero-text">
					<p class="aar313-brand"><?php esc_html_e( '313 AI Agent Ready', '313-ai-agent-ready' ); ?></p>
					<p class="aar313-lead"><?php esc_html_e( 'More people now ask an AI assistant who to buy from. This page shows how ready your site is for those assistants, and fixes what WordPress can fix.', '313-ai-agent-ready' ); ?></p>
					<p class="aar313-actions">
						<button type="button" class="button button-primary button-hero" id="aar313-recheck"><?php esc_html_e( 'Check again', '313-ai-agent-ready' ); ?></button>
						<a class="button button-hero" href="<?php echo esc_url( self::scan_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the isitagentready.com report', '313-ai-agent-ready' ); ?></a>
					</p>
					<p class="description"><?php esc_html_e( 'The score here is our own estimate, using the checks that report publishes. The report itself is the final word. 313 AI Agent Ready is not affiliated with it.', '313-ai-agent-ready' ); ?></p>
				</div>
				<div class="aar313-score" aria-live="polite">
					<div class="aar313-ring" id="aar313-ring" style="--aar313-score:0"><span id="aar313-number">...</span></div>
					<p class="aar313-level" id="aar313-level">&nbsp;</p>
					<p class="aar313-profiles" id="aar313-all">&nbsp;</p>
					<p class="aar313-profiles" id="aar313-content">&nbsp;</p>
				</div>
			</div>

			<?php self::notices(); ?>

			<section class="aar313-card">
				<h2><?php esc_html_e( 'Your readiness checks', '313-ai-agent-ready' ); ?></h2>
				<div id="aar313-checks"><noscript><?php esc_html_e( 'The checks run in your browser and need JavaScript.', '313-ai-agent-ready' ); ?></noscript></div>
				<pre class="aar313-pre" id="aar313-robots-block" hidden><?php echo esc_html( AAR313_Robots::paste_block() ); ?></pre>
				<pre class="aar313-pre" id="aar313-litespeed-block" hidden>&lt;IfModule LiteSpeed&gt;
RewriteEngine On
RewriteCond %{HTTP:Accept} text/markdown [NC]
RewriteRule .* - [E=Cache-Control:no-cache]
&lt;/IfModule&gt;</pre>
			</section>

			<div class="aar313-grid">
				<section class="aar313-card">
					<h2><?php esc_html_e( 'DNS for AI discovery', '313-ai-agent-ready' ); ?></h2>
					<p><?php esc_html_e( 'The one scored check a plugin cannot do alone. Add these two records at your DNS host, and turn on DNSSEC there too.', '313-ai-agent-ready' ); ?></p>
					<pre class="aar313-pre" id="aar313-dns"><?php echo esc_html( $dns['lines'] ); ?></pre>
					<p>
						<button type="button" class="button" data-aar313-copy="aar313-dns"><?php esc_html_e( 'Copy', '313-ai-agent-ready' ); ?></button>
						<button type="button" class="button" id="aar313-dns-check"><?php esc_html_e( 'Check my DNS', '313-ai-agent-ready' ); ?></button>
					</p>
					<p id="aar313-dns-result" aria-live="polite"></p>
					<p class="description"><?php esc_html_e( 'Check my DNS sends your domain name to Cloudflare\'s public DNS service, only when you press it.', '313-ai-agent-ready' ); ?></p>
				</section>
				<?php self::mcp_box(); ?>
			</div>

			<form method="post" action="options.php" class="aar313-card">
				<?php settings_fields( self::GROUP ); ?>
				<h2><?php esc_html_e( 'Settings', '313-ai-agent-ready' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( '313 AI Agent Ready', '313-ai-agent-ready' ); ?></th>
						<td><?php self::toggle( 'enabled', __( 'Switch it on', '313-ai-agent-ready' ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Your AI policy', '313-ai-agent-ready' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Your AI policy', '313-ai-agent-ready' ); ?></legend>
								<?php self::toggle( 'allow_search', __( 'Allow AI search crawlers', '313-ai-agent-ready' ), __( 'They read the pages AI assistants use in their answers. Blocking them can keep you out of those answers.', '313-ai-agent-ready' ) ); ?>
								<p class="aar313-agents"><?php echo esc_html( self::crawler_list( 'search' ) ); ?></p>
								<?php self::toggle( 'allow_assistants', __( 'Allow AI assistants to open a page when a person asks', '313-ai-agent-ready' ), __( 'Some assistants may not follow robots.txt for this.', '313-ai-agent-ready' ) ); ?>
								<p class="aar313-agents"><?php echo esc_html( self::crawler_list( 'assistants' ) ); ?></p>
								<?php self::toggle( 'allow_training', __( 'Allow AI training crawlers', '313-ai-agent-ready' ), __( 'They collect text to train AI models. Off unless you tick it. Keeping them out does not take you out of AI search answers.', '313-ai-agent-ready' ) ); ?>
								<p class="aar313-agents"><?php echo esc_html( self::crawler_list( 'training' ) ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'What to publish', '313-ai-agent-ready' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'What to publish', '313-ai-agent-ready' ); ?></legend>
								<?php
								self::toggle( 'robots', __( 'AI bot rules and Content Signals in robots.txt', '313-ai-agent-ready' ) );
								self::toggle( 'markdown', __( 'Markdown copies of your pages (Accept: text/markdown and .md addresses)', '313-ai-agent-ready' ) );
								self::toggle( 'link_headers', __( 'Link headers pointing agents to these files', '313-ai-agent-ready' ) );
								self::toggle( 'llms_txt', __( 'llms.txt (only when the site has none of its own)', '313-ai-agent-ready' ) );
								self::toggle( 'agent_skills', __( 'Agent skill', '313-ai-agent-ready' ) );
								self::toggle( 'api_catalog', __( 'API catalog', '313-ai-agent-ready' ) );
								self::toggle( 'ai_catalog', __( 'AI catalog (ARD)', '313-ai-agent-ready' ) );
								self::toggle( 'webmcp', __( 'WebMCP tools in the browser', '313-ai-agent-ready' ) );
								self::toggle( 'agent_search', __( 'Search for agents (/.well-known/search)', '313-ai-agent-ready' ), __( 'Agents get the best-matching pages in Markdown from one request. Hidden content is never found.', '313-ai-agent-ready' ) );
								self::toggle( 'mcp_server', __( 'Read-only MCP server, with its MCP Server Card', '313-ai-agent-ready' ), AAR313_Settings::factdesk_active() ? __( 'FactDesk is active, so its server is used instead.', '313-ai-agent-ready' ) : __( 'AI assistants can connect to your site directly to search it, read pages and look up products. Nothing can be changed through it.', '313-ai-agent-ready' ) );
								self::toggle( 'auth_md', __( 'auth.md', '313-ai-agent-ready' ), __( 'Explains that reading is open, and how a person with an account can issue an application password.', '313-ai-agent-ready' ) );
								self::toggle( 'poppy', __( 'Site identity for personal agents (poppy.json)', '313-ai-agent-ready' ) );
								?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Content to share', '313-ai-agent-ready' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Content to share', '313-ai-agent-ready' ); ?></legend>
								<?php foreach ( AAR313_Settings::available_post_types() as $type => $object ) : ?>
									<label class="aar313-block"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, (array) $s['post_types'], true ) ); ?>> <?php echo esc_html( $object->labels->name ); ?> <code><?php echo esc_html( $type ); ?></code></label>
								<?php endforeach; ?>
								<?php if ( AAR313_Settings::woocommerce_active() ) : ?>
									<?php self::toggle( 'products', __( 'WooCommerce products, prices and stock', '313-ai-agent-ready' ) ); ?>
								<?php else : ?>
									<input type="hidden" name="<?php echo esc_attr( $name ); ?>[products]" value="<?php echo $s['products'] ? '1' : ''; ?>">
								<?php endif; ?>
								<p class="description"><?php esc_html_e( 'Only published content is shared. Private, draft and password-protected content never is, and neither is anything marked noindex, whether in Yoast SEO, Rank Math, SEOPress or The SEO Framework, or by your theme or another plugin.', '313-ai-agent-ready' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aar313-exclude"><?php esc_html_e( 'Hide these IDs', '313-ai-agent-ready' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="aar313-exclude" name="<?php echo esc_attr( $name ); ?>[exclude_ids]" value="<?php echo esc_attr( implode( ', ', (array) $s['exclude_ids'] ) ); ?>">
							<p class="description"><?php esc_html_e( 'Post, page or product IDs to leave out of the Markdown copies, the search, the MCP server and llms.txt, separated by commas. You can also tick "Hide from AI agents" in the editor. The page stays public for visitors.', '313-ai-agent-ready' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aar313-rate"><?php esc_html_e( 'MCP requests per minute', '313-ai-agent-ready' ); ?></label></th>
						<td>
							<input type="number" class="small-text" id="aar313-rate" min="10" max="600" name="<?php echo esc_attr( $name ); ?>[rate_limit]" value="<?php echo esc_attr( (string) (int) $s['rate_limit'] ); ?>">
							<p class="description"><?php esc_html_e( 'How many requests one address can send to the MCP server each minute, from 10 to 600. Raise it if your site sits behind a proxy that hides visitor addresses.', '313-ai-agent-ready' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aar313-description"><?php esc_html_e( 'About this site', '313-ai-agent-ready' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="3" id="aar313-description" name="<?php echo esc_attr( $name ); ?>[description]"><?php echo esc_textarea( $s['description'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One or two sentences on who you are and what you offer. This is the first thing agents read about you. If empty, the site tagline is used.', '313-ai-agent-ready' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Contact details', '313-ai-agent-ready' ); ?></th>
						<td>
							<p><label for="aar313-page"><?php esc_html_e( 'Contact page address', '313-ai-agent-ready' ); ?></label><br><input type="url" class="regular-text" id="aar313-page" name="<?php echo esc_attr( $name ); ?>[contact_page]" value="<?php echo esc_attr( $s['contact_page'] ); ?>"></p>
							<p><label for="aar313-email"><?php esc_html_e( 'Email', '313-ai-agent-ready' ); ?></label><br><input type="email" class="regular-text" id="aar313-email" name="<?php echo esc_attr( $name ); ?>[contact_email]" value="<?php echo esc_attr( $s['contact_email'] ); ?>"></p>
							<p><label for="aar313-phone"><?php esc_html_e( 'Phone', '313-ai-agent-ready' ); ?></label><br><input type="text" class="regular-text" id="aar313-phone" name="<?php echo esc_attr( $name ); ?>[contact_phone]" value="<?php echo esc_attr( $s['contact_phone'] ); ?>"></p>
							<p class="description"><?php esc_html_e( 'Optional. Only what you enter here is shared, so an assistant can tell people how to reach you.', '313-ai-agent-ready' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aar313-instructions"><?php esc_html_e( 'Notes for AI agents', '313-ai-agent-ready' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="3" id="aar313-instructions" name="<?php echo esc_attr( $name ); ?>[instructions]"><?php echo esc_textarea( $s['instructions'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Optional. Added to your agent skill and your MCP server, for example "Prices include VAT. We deliver in the UK only."', '313-ai-agent-ready' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private static function editor_types() {
		$types = AAR313_Settings::enabled_post_types();
		if ( AAR313_Settings::products_enabled() ) {
			$types[] = 'product';
		}
		return $types;
	}

	public static function meta_box() {
		if ( AAR313_Settings::factdesk_active() ) {
			return;
		}
		foreach ( self::editor_types() as $type ) {
			add_meta_box( 'aar313-visibility', __( 'AI agents', '313-ai-agent-ready' ), array( __CLASS__, 'render_meta_box' ), $type, 'side', 'low' );
		}
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'aar313_meta', 'aar313_meta_nonce' );
		$hidden = (bool) get_post_meta( $post->ID, AAR313_Content::EXCLUDE_META, true );
		?>
		<label><input type="checkbox" name="aar313_exclude" value="1" <?php checked( $hidden ); ?>> <?php esc_html_e( 'Hide from AI agents', '313-ai-agent-ready' ); ?></label>
		<p class="description"><?php esc_html_e( 'Leaves this out of the Markdown copies, the search, the MCP server and llms.txt. The page stays public for visitors and search engines.', '313-ai-agent-ready' ); ?></p>
		<?php
	}

	public static function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['aar313_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aar313_meta_nonce'] ) ), 'aar313_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, self::editor_types(), true ) ) {
			return;
		}
		if ( ! empty( $_POST['aar313_exclude'] ) ) {
			update_post_meta( $post_id, AAR313_Content::EXCLUDE_META, '1' );
		} else {
			delete_post_meta( $post_id, AAR313_Content::EXCLUDE_META );
		}
	}
}
