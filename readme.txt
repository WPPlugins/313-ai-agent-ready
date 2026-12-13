=== 313 AI Agent Ready ===
Contributors: 313automations
Tags: ai agents, llms.txt, markdown, robots.txt, agent ready
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Get your site ready for AI agents: llms.txt, Markdown, an MCP server, agent skills and more, so AI assistants can find and recommend your business.

== Description ==

**Is your site ready for AI agents?** More people now ask an AI assistant who to buy from, which product to choose and who to call. The assistant can only recommend what it can find and read, and most websites make that hard.

313 AI Agent Ready makes your WordPress site welcoming to AI agents. It adds the emerging agent-friendly standards, from robots.txt rules and Markdown negotiation to agent skills, WebMCP and a read-only MCP server, then shows you a live readiness score, built around the checks published by the [isitagentready.com](https://isitagentready.com) report.

Install it, and most of those checks turn green with no setup, no API key and no account.

= Why it matters =

* **Give AI assistants a reason to recommend you.** They answer from what they can read. A clean Markdown copy of every page, without menus and scripts, is far easier for them to use than raw HTML.
* **Be found, not guessed at.** Your site tells agents where everything is, so they read your real prices, products and contact details.
* **Show up in AI search.** Clear rules let AI search crawlers in, while you decide separately whether AI training crawlers may use your content.
* **See your score.** A dashboard shows your readiness score and readiness level, what passes, and exactly what to do next.

No plugin can promise that an assistant will recommend you, and we do not. 313 AI Agent Ready removes the technical reasons it could not.

= What it adds =

**Discoverability**

* Link headers on your home page pointing agents to your discovery files
* A check that your robots.txt and sitemap are working
* The exact DNS records for DNS for AI Discovery (DNS-AID), with a button to confirm them

**Content**

* Markdown negotiation: any request with `Accept: text/markdown` gets a clean Markdown copy of the page
* A `.md` address for every page, such as `/about.md` and `/index.md`
* Search for agents: agents can search your site at `/.well-known/search` and get the best-matching pages back in Markdown, instead of reading page after page. Every page and Markdown copy tells them where to find it
* WooCommerce products with their price, stock and description

**Bot access control**

* Rules in robots.txt for AI search crawlers, AI assistants and AI training crawlers, with a simple on or off for each (training crawlers start off)
* Content Signals, which state how AI systems may use your content

**API, auth, MCP and skills**

* An agent skill at `/.well-known/agent-skills/`, written from your own site details
* An API catalog at `/.well-known/api-catalog`, with an OpenAPI description of your public REST routes
* An AI catalog (ARD) at `/.well-known/ai-catalog.json`
* WebMCP tools in the browser: search your site, read a page, list pages and search products
* `/auth.md`, explaining that reading is open and how a person with an account can issue a WordPress application password
* `/llms.txt` with your main pages, recent posts and product categories
* A site identity file for personal agents at `/.well-known/poppy.json`
* A read-only MCP server at `/wp-json/aar313/v1/mcp`, with its MCP Server Card at `/.well-known/mcp/server-card.json`. AI assistants can connect to your site directly to get your site details, search your pages and posts, read any of them as Markdown, and look up WooCommerce products with their prices, stock and options. Every tool only reads, and each address is limited to 60 requests a minute (you can change that)

= Honest by design =

Some plugins publish files that describe things your site does not have, just to pass a check. 313 AI Agent Ready does not. Every file it publishes describes something real.

* OAuth discovery and OAuth protected resource are left out, because WordPress does not include an OAuth server.
* The MCP Server Card is only listed when a real MCP server is running.
* Commerce and A2A checks are left out. The report does not count them in its score.

None of the left-out files count towards the report's score. On a typical site, our dashboard estimates 11 of the 12 scored checks on the report's "All Checks" view, and all 12 once your DNS records are in place. On its "Content Site" view that is 6 of 7 checks, and all 7 with DNS. Your result depends on your hosting and cache setup, and the report itself is the final word.

= Safe for your visitors =

Browsers never ask for Markdown, so your visitors see the same pages as always, and every reply to a request for Markdown is marked so that caches do not store it. If a cache in front of your site, such as Cloudflare, stores your HTML pages without keeping Markdown requests apart, a Markdown reply could still be shown to visitors by mistake. 313 AI Agent Ready looks for this twice a day, puts Markdown negotiation on hold if it finds it, and tells you the one change that fixes it. The `.md` addresses keep working in the meantime.

= What is never shared =

Only what a logged-out visitor can already see. The same rules apply to the Markdown copies, the search, the MCP server and llms.txt.

* Drafts, private, scheduled and password-protected content
* Anything marked noindex, whether in Yoast SEO, Rank Math, SEOPress or The SEO Framework, or by your theme or another plugin
* Products hidden from your shop catalog
* Any page, post or product you hide with the "Hide from AI agents" box or by ID in the settings

= For developers =

Filters: `aar313_crawlers`, `aar313_post_available`, `aar313_post_markdown`, `aar313_llms_txt`, `aar313_skill_markdown`, `aar313_auth_markdown`, `aar313_api_catalog`, `aar313_ai_catalog`, `aar313_openapi`, `aar313_mcp_card_url`, `aar313_mcp_endpoint`, `aar313_mcp_tools`, `aar313_mcp_call_tool`, `aar313_site_info`, `aar313_server_card`, `aar313_rate_limit` and `aar313_client_ip`. Action: `aar313_purge_cache`.

The MCP server follows the Streamable HTTP transport with plain JSON responses and no sessions, and supports protocol versions 2025-11-25, 2025-06-18, 2025-03-26 and 2024-11-05.

= Documentation and support =

* **Documentation:** the [full guide](https://313automations.com/resources/ai-agent-ready-wordpress) explains every setting, what the plugin adds, privacy and the licence.
* **Support:** ask in the [support forum](https://wordpress.org/support/plugin/313-ai-agent-ready/) or use our [contact form](https://313automations.com/contact).
* **Made by:** [313 Automations](https://313automations.com).

== Installation ==

1. Install and activate 313 AI Agent Ready from the Plugins screen.
2. Go to **Settings > 313 AI Agent Ready** to see your score.
3. Choose your AI policy, add a sentence about your business and save.
4. Clear your page cache and CDN cache if you use them, so the new files and headers appear.
5. Open the isitagentready.com report from the dashboard to confirm your score.

== Frequently Asked Questions ==

= Will this make AI assistants recommend my business? =

No plugin can promise that. Assistants decide for themselves. 313 AI Agent Ready makes sure they can find your site, read it cleanly and quote your real details, which they need before they can recommend you at all.

= Does it change what my visitors see? =

No. Visitors get your normal pages. The Markdown copies only go to requests that ask for them.

= Are AI training crawlers allowed by default? =

No. Whether your words are used to train AI models is your call, so 313 AI Agent Ready asks AI training crawlers to stay out until you decide: they get `Disallow: /` in robots.txt, and your Content Signal says `ai-train=no`. AI search crawlers and AI assistants are allowed, so your site can still appear in AI answers. To allow training, tick "Allow AI training crawlers" in the settings.

= Why is my score not 100? =

One scored check needs something from you: DNS for AI Discovery needs two DNS records and DNSSEC, added at your DNS host. The dashboard gives you the exact records. A page cache or a security rule can also stop a check from passing; the dashboard says which one and what to change.

= I already use FactDesk. Do I need both? =

No. 313 AI Agent Ready now includes its own read-only MCP server. If FactDesk is active, 313 AI Agent Ready leaves the MCP server to FactDesk and lists it for you, so your site never has two. Keep FactDesk if you want its activity report; otherwise you can remove it.

= Why does the dashboard stop at Level 4? =

Level 5 needs two of three things: Web Bot Auth, all four of the report's integration checks, and sign-in details for agents (OAuth discovery, OAuth protected resource, or an auth.md that lets agents register themselves). Web Bot Auth is for sites that send out bots of their own, and WordPress does not include a sign-in server for agents. We would rather show you an honest level than publish files that describe things your site does not have.

= What is Search for Agents? =

A standard way for an AI agent to search a whole site with one request. 313 AI Agent Ready answers at `/.well-known/search?q=your+words` with the best-matching pages, each with its address, its Markdown copy and a short passage, and adds four small `agent:` tags to every page so agents know the search is there. It uses the WordPress search, so it finds what your own search box finds, except anything you have hidden from agents. The report checks it but does not count it in the score.

= Does the search answer the HTTP QUERY method? =

Yes, where your server lets it through. QUERY is a new HTTP method, and some web servers refuse it before WordPress sees the request (nginx on some managed hosts answers 405). Agents can always use GET, which is what the report checks.

= The report says Markdown negotiation fails. =

A page cache is probably answering before WordPress runs. The dashboard says which one and what to change. With LiteSpeed Cache, it gives you the lines to add to your .htaccess file.

= The new files show "page not found". =

They need any permalink setting other than "Plain" and a site at the root of its domain. Your server must also let addresses starting with `/.well-known/` reach WordPress. 313 AI Agent Ready tests this twice a day and whenever you press Check again. If your server answers those addresses itself, the dashboard says so, and 313 AI Agent Ready stops pointing agents to them until your host lets them through. If you use a CDN, clear its cache, because it may have stored the earlier "not found" reply.

= I changed a page, but its .md copy still shows the old text. =

A CDN or server cache may keep a `.md` copy for up to five minutes. Requests for Markdown at the normal page address are never cached.

= I have a robots.txt file on disk. =

WordPress cannot add to a real file, so the dashboard gives you the exact lines to paste into it.

= Google Search Console warns about my robots.txt. =

Search engines ignore lines they do not know, such as `Content-Signal` and `Agentmap`. The warning is harmless.

= Will it slow my site down? =

No. The discovery files, the search and the MCP server only run when something asks for them. Normal pages gain a few header lines, four small meta tags and one small script that does nothing unless the browser supports WebMCP.

= Can an AI agent change my site? =

Nothing 313 AI Agent Ready adds can change anything. It only reads and publishes what is already public, and every MCP tool is marked read-only. Agents cannot place orders, book anything or send messages through it.

= Do I need an API key or an account? =

No.

== Screenshots ==

1. Your readiness score and every check, with what to do next.
2. Choose your AI policy and what to publish.

== Changelog ==

= 1.1.0 =
* New: a read-only MCP server with its MCP Server Card, so the MCP check passes without a second plugin. Tools: site information, search and list pages and posts, read a page as Markdown, search products and get product details.
* New: a limit on MCP requests per address each minute (60 unless you change it).
* The dashboard shows your MCP server's address, ready to copy.
* If FactDesk is active, its server is used instead, so a site never has two.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Adds a read-only MCP server and its server card, so the MCP check passes with this plugin alone.

= 1.0.0 =
First release.

== External services ==

313 AI Agent Ready has one optional connection to an outside service, and one link.

**Cloudflare public DNS (cloudflare-dns.com).** When you press "Check my DNS" on the settings page, your browser sends your domain name, with the prefix `_agents`, to this service to look up your DNS records. Nothing is sent unless you press the button. No visitor data is ever sent. [Terms of use](https://www.cloudflare.com/application/terms/), [privacy policy](https://www.cloudflare.com/privacypolicy/).

**isitagentready.com.** The dashboard links to the public report for your domain. It is a normal link that opens in a new tab, and nothing is sent unless you click it. 313 AI Agent Ready is not affiliated with this service.

== Privacy ==

313 AI Agent Ready does not track visitors, keep logs or send visitor data anywhere. It stores your settings, and the result of its last safety and DNS checks, in your own database. Deleting the plugin removes them. To enforce the MCP request limit, it counts requests for each address for about a minute and a half, stored under a one-way hash; the address itself is never stored. Full details are in the [privacy section of the guide](https://313automations.com/resources/ai-agent-ready-wordpress#privacy).
