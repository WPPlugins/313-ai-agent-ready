( function () {
	'use strict';

	var cfg = window.aar313Admin;
	if ( ! cfg ) {
		return;
	}
	var text = cfg.text;
	var messages = text.messages;
	var hold = !! cfg.hold;
	var reason = cfg.reason || '';
	var dnsOk = !! cfg.dnsOk;
	var wellKnownBlocked = ! cfg.wellKnown;
	var a2aInReport = false;
	var edge = [ 'HIT', 'MISS', 'EXPIRED', 'STALE', 'REVALIDATED', 'UPDATING' ];

	var layout = [
		{ group: 'discoverability', ids: [ 'robotsTxt', 'sitemap', 'linkHeaders', 'dnsAid' ] },
		{ group: 'content', ids: [ 'markdown' ] },
		{ group: 'bots', ids: [ 'aiRules', 'signals' ] },
		{ group: 'protocols', ids: [ 'apiCatalog', 'mcpCard', 'skills', 'webMcp', 'ard' ] },
		{ group: 'extras', ids: [ 'authMd', 'oauth', 'oauthResource', 'a2a', 'llms', 'poppy', 'searchAgents', 'visitors' ] }
	];
	var contentProfile = [ 'robotsTxt', 'sitemap', 'linkHeaders', 'dnsAid', 'markdown', 'aiRules', 'signals' ];
	var scored = [ 'robotsTxt', 'sitemap', 'linkHeaders', 'dnsAid', 'markdown', 'aiRules', 'signals', 'apiCatalog', 'mcpCard', 'skills', 'webMcp', 'ard' ];

	function byId( id ) {
		return document.getElementById( id );
	}

	function format( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var index = 0;
		return template.replace( /%(\d\$)?d/g, function ( match, position ) {
			var value = position ? args[ parseInt( position, 10 ) - 1 ] : args[ index++ ];
			return String( value );
		} );
	}

	function build() {
		var root = byId( 'aar313-checks' );
		root.textContent = '';
		layout.forEach( function ( section ) {
			var heading = document.createElement( 'h3' );
			heading.textContent = text.groups[ section.group ];
			root.appendChild( heading );
			var list = document.createElement( 'ul' );
			list.className = 'aar313-checks';
			section.ids.forEach( function ( id ) {
				var row = document.createElement( 'li' );
				row.id = 'aar313-check-' + id;
				row.className = 'is-waiting';
				var dot = document.createElement( 'span' );
				dot.className = 'aar313-dot';
				dot.setAttribute( 'aria-hidden', 'true' );
				var body = document.createElement( 'div' );
				body.className = 'aar313-check-body';
				var name = document.createElement( 'strong' );
				name.textContent = text.names[ id ];
				var state = document.createElement( 'span' );
				state.className = 'aar313-state';
				state.textContent = text.checking;
				var detail = document.createElement( 'p' );
				detail.className = 'aar313-detail';
				body.appendChild( name );
				body.appendChild( state );
				body.appendChild( detail );
				row.appendChild( dot );
				row.appendChild( body );
				list.appendChild( row );
			} );
			root.appendChild( list );
		} );
	}

	function setRow( id, status, message, block ) {
		var row = byId( 'aar313-check-' + id );
		var labels = { pass: text.pass, fail: text.fail, manual: text.needsYou, left: text.leftOut };
		row.className = 'is-' + status;
		row.querySelector( '.aar313-state' ).textContent = labels[ status ];
		var detail = row.querySelector( '.aar313-detail' );
		detail.textContent = message;
		var old = row.querySelector( 'pre' );
		if ( old ) {
			old.parentNode.removeChild( old );
		}
		if ( block ) {
			var copy = byId( block ).cloneNode( true );
			copy.removeAttribute( 'id' );
			copy.hidden = false;
			row.querySelector( '.aar313-check-body' ).appendChild( copy );
		}
	}

	function get( url, accept ) {
		return fetch( url, {
			credentials: 'omit',
			cache: 'no-store',
			headers: { Accept: accept || '*/*' }
		} ).then( function ( response ) {
			return response.arrayBuffer().then( function ( buffer ) {
				return {
					ok: response.ok,
					status: response.status,
					type: ( response.headers.get( 'content-type' ) || '' ).toLowerCase(),
					link: response.headers.get( 'link' ) || '',
					cf: ( response.headers.get( 'cf-cache-status' ) || '' ).toUpperCase(),
					litespeed: ( response.headers.get( 'x-litespeed-cache' ) || '' ).toLowerCase(),
					cors: response.headers.get( 'access-control-allow-origin' ) || '',
					query: response.headers.get( 'accept-query' ) || '',
					buffer: buffer,
					body: new TextDecoder().decode( buffer )
				};
			} );
		} ).catch( function () {
			return { ok: false, status: 0, type: '', link: '', cf: '', litespeed: '', cors: '', query: '', buffer: new ArrayBuffer( 0 ), body: '' };
		} );
	}

	function parseJson( reply ) {
		try {
			return JSON.parse( reply.body );
		} catch ( error ) {
			return null;
		}
	}

	function post( data ) {
		return fetch( cfg.safety, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify( data )
		} ).then( function ( response ) {
			return response.ok ? response.json() : null;
		} ).then( function ( state ) {
			if ( state ) {
				hold = !! state.hold;
				reason = state.reason || '';
				if ( 'string' === typeof state.wellKnown && '' !== state.wellKnown ) {
					wellKnownBlocked = 'no' === state.wellKnown;
					var note = byId( 'aar313-wellknown' );
					if ( note ) {
						note.hidden = ! wellKnownBlocked;
					}
				}
			}
			return state;
		} ).catch( function () {
			return null;
		} );
	}

	function isEdgeCached( reply ) {
		return -1 !== edge.indexOf( reply.cf );
	}

	function isMarkdown( reply ) {
		return reply.ok && -1 !== reply.type.indexOf( 'text/markdown' );
	}

	function known( message ) {
		return wellKnownBlocked ? messages.wellKnownBlocked : message;
	}

	function digest( buffer ) {
		if ( ! window.crypto || ! window.crypto.subtle ) {
			return Promise.resolve( null );
		}
		return window.crypto.subtle.digest( 'SHA-256', buffer ).then( function ( hash ) {
			return Array.prototype.map.call( new Uint8Array( hash ), function ( byte ) {
				return ( '0' + byte.toString( 16 ) ).slice( -2 );
			} ).join( '' );
		} );
	}

	function checkSkills() {
		return get( cfg.urls.skills, 'application/json' ).then( function ( reply ) {
			var index = reply.ok ? parseJson( reply ) : null;
			if ( ! index || ! index.$schema || ! Array.isArray( index.skills ) || ! index.skills.length ) {
				return false;
			}
			var skill = index.skills[ 0 ];
			return get( new URL( skill.url, cfg.home ).toString(), 'text/markdown' ).then( function ( file ) {
				if ( ! file.ok ) {
					return false;
				}
				return digest( file.buffer ).then( function ( hash ) {
					return null === hash || 'sha256:' + hash === skill.digest;
				} );
			} );
		} );
	}

	function firstJson( urls, test ) {
		if ( ! urls.length ) {
			return Promise.resolve( false );
		}
		return get( urls[ 0 ], 'application/json' ).then( function ( reply ) {
			var data = reply.ok ? parseJson( reply ) : null;
			if ( data && test( data ) ) {
				return true;
			}
			return firstJson( urls.slice( 1 ), test );
		} );
	}

	function score( results ) {
		var passing = scored.filter( function ( id ) {
			return results[ id ];
		} );
		var contentPassing = contentProfile.filter( function ( id ) {
			return results[ id ];
		} );
		var value = Math.round( passing.length / scored.length * 100 );
		var basics = [ 'robotsTxt', 'sitemap', 'linkHeaders' ].filter( function ( id ) {
			return results[ id ];
		} ).length;
		var a2aMet = !! results.a2a || ! a2aInReport;
		var someIntegration = a2aMet || results.mcpCard || results.skills || results.apiCatalog;
		var allIntegration = a2aMet && results.mcpCard && results.skills && results.apiCatalog;
		var signIn = results.oauth || results.oauthResource;
		var level = 0;
		if ( basics >= 2 ) {
			level = 1;
			if ( results.aiRules && results.signals ) {
				level = 2;
				if ( results.markdown ) {
					level = 3;
					if ( someIntegration ) {
						level = 4;
						if ( ( results.webBotAuth ? 1 : 0 ) + ( allIntegration ? 1 : 0 ) + ( signIn ? 1 : 0 ) >= 2 ) {
							level = 5;
						}
					}
				}
			}
		}
		byId( 'aar313-number' ).textContent = String( value );
		byId( 'aar313-ring' ).style.setProperty( '--aar313-score', String( value ) );
		byId( 'aar313-level' ).textContent = format( text.levelLabel, level ) + ': ' + text.levels[ level ];
		byId( 'aar313-all' ).textContent = format( text.allProfile, passing.length, scored.length );
		byId( 'aar313-content' ).textContent = format( text.contentProfile, contentPassing.length, contentProfile.length );
	}

	function run() {
		build();
		var results = {};
		var home = cfg.home;
		var htmlAccept = 'text/html,application/xhtml+xml';

		return get( home, htmlAccept ).then( function ( plain ) {
			var step = Promise.resolve();
			if ( cfg.markdown && isEdgeCached( plain ) && ! hold ) {
				step = post( { observed: 'edge_cache' } ).then( function () {
					hold = true;
					reason = 'edge_cache';
				} );
			}
			return step.then( function () {
				return get( home, 'text/markdown' );
			} ).then( function ( markdown ) {
				if ( cfg.markdown && hold && 'edge_cache' === reason && isEdgeCached( plain ) && ! isEdgeCached( markdown ) ) {
					return post( { observed: 'clear' } ).then( function () {
						hold = false;
						reason = '';
						return get( home, 'text/markdown' );
					} );
				}
				return markdown;
			} ).then( function ( markdown ) {
				return get( home, htmlAccept ).then( function ( after ) {
					var gotMarkdown = -1 !== after.type.indexOf( 'text/markdown' );
					var safe = after.ok && ! gotMarkdown;
					results.visitors = safe;
					setRow( 'visitors', safe ? 'pass' : 'fail', safe ? messages.visitorsPass : ( gotMarkdown ? messages.visitorsFail : messages.visitorsError ) );
					if ( gotMarkdown && cfg.markdown ) {
						hold = true;
						reason = 'poisoned';
						post( { observed: 'poisoned' } );
					}

					results.markdown = isMarkdown( markdown );
					if ( results.markdown ) {
						setRow( 'markdown', 'pass', messages.markdownPass );
					} else if ( ! cfg.markdown ) {
						setRow( 'markdown', 'fail', messages.markdownOff );
					} else if ( hold ) {
						setRow( 'markdown', 'fail', messages.markdownHold );
					} else if ( markdown.litespeed ) {
						setRow( 'markdown', 'fail', messages.markdownLiteSpeed, 'aar313-litespeed-block' );
					} else if ( markdown.ok ) {
						setRow( 'markdown', 'fail', messages.markdownCache );
					} else {
						setRow( 'markdown', 'fail', messages.markdownFail );
					}

					results.linkHeaders = /rel="?(describedby|api-catalog|service-desc|service-doc)/i.test( plain.link );
					setRow( 'linkHeaders', results.linkHeaders ? 'pass' : 'fail', results.linkHeaders ? messages.linkHeadersPass : messages.linkHeadersFail );

					results.webMcp = -1 !== plain.body.indexOf( 'assets/webmcp.js' );
					setRow( 'webMcp', results.webMcp ? 'pass' : 'fail', results.webMcp ? messages.webMcpPass : messages.webMcpFail );

					return plain;
				} );
			} );
		} ).then( function ( plain ) {
			return get( cfg.urls.robots, 'text/plain' ).then( function ( robots ) {
				var body = robots.body;
				results.robotsTxt = robots.ok && -1 !== robots.type.indexOf( 'text/plain' ) && /^\s*user-agent:/im.test( body );
				setRow( 'robotsTxt', results.robotsTxt ? 'pass' : 'fail', results.robotsTxt ? messages.robotsTxtPass : messages.robotsTxtFail );

				results.aiRules = /^\s*user-agent:\s*(gptbot|oai-searchbot|claudebot|claude-searchbot|perplexitybot|google-extended)\s*$/im.test( body );
				results.signals = /^\s*content-signal:\s*\S/im.test( body );
				var pasteBlock = cfg.physical ? 'aar313-robots-block' : null;
				setRow( 'aiRules', results.aiRules ? 'pass' : 'fail', results.aiRules ? messages.aiRulesPass : ( cfg.physical ? messages.robotsPhysical : messages.aiRulesFail ), results.aiRules ? null : pasteBlock );
				setRow( 'signals', results.signals ? 'pass' : 'fail', results.signals ? messages.signalsPass : messages.signalsFail );

				var match = body.match( /^\s*sitemap:\s*(\S+)/im );
				return get( match ? match[ 1 ] : cfg.home + 'sitemap.xml', 'application/xml' ).then( function ( sitemap ) {
					results.sitemap = sitemap.ok && /<(urlset|sitemapindex)[\s>]/i.test( sitemap.body );
					setRow( 'sitemap', results.sitemap ? 'pass' : 'fail', results.sitemap ? messages.sitemapPass : messages.sitemapFail );
					return plain;
				} );
			} );
		} ).then( function ( plain ) {
			results.dnsAid = dnsOk;
			setRow( 'dnsAid', dnsOk ? 'pass' : 'manual', dnsOk ? messages.dnsAidPass : messages.dnsAidFail );

			return firstJson( cfg.urls.oauth, function ( data ) {
				return !! data.issuer && !! ( data.authorization_endpoint || data.token_endpoint );
			} ).then( function ( ok ) {
				results.oauth = ok;
				setRow( 'oauth', ok ? 'pass' : 'left', ok ? messages.oauthPass : messages.oauthLeftOut );
				return get( cfg.urls.oauthResource, 'application/json' );
			} ).then( function ( reply ) {
				var data = reply.ok ? parseJson( reply ) : null;
				results.oauthResource = !! data && !! data.resource && Array.isArray( data.authorization_servers ) && data.authorization_servers.length > 0;
				setRow( 'oauthResource', results.oauthResource ? 'pass' : 'left', results.oauthResource ? messages.oauthResourcePass : messages.oauthLeftOut );
				return get( cfg.urls.webBotAuth, 'application/http-message-signatures-directory+json, application/json' );
			} ).then( function ( reply ) {
				var data = reply.ok ? parseJson( reply ) : null;
				results.webBotAuth = !! data && Array.isArray( data.keys ) && data.keys.length > 0;
				return get( cfg.urls.api, 'application/linkset+json, application/json' );
			} ).then( function ( reply ) {
				var data = reply.ok ? parseJson( reply ) : null;
				results.apiCatalog = !! data && Array.isArray( data.linkset ) && data.linkset.length > 0 && -1 !== reply.type.indexOf( 'application/linkset+json' );
				setRow( 'apiCatalog', results.apiCatalog ? 'pass' : 'fail', results.apiCatalog ? messages.apiCatalogPass : known( messages.apiCatalogFail ) );
				return get( cfg.urls.auth, 'text/markdown, text/plain, */*' );
			} ).then( function ( reply ) {
				results.authMd = reply.ok && /^#\s.*auth\.md/im.test( reply.body );
				setRow( 'authMd', results.authMd ? 'left' : 'fail', results.authMd ? messages.authMdPublished : messages.authMdFail );
				return firstJson( cfg.urls.card, function ( data ) {
					return !! ( ( data.serverInfo && data.serverInfo.name ) || data.name );
				} );
			} ).then( function ( ok ) {
				results.mcpCard = ok;
				setRow( 'mcpCard', ok ? 'pass' : 'fail', ok ? messages.mcpCardPass : known( messages.mcpCardFail ) );
				return get( cfg.urls.a2a, 'application/json' );
			} ).then( function ( reply ) {
				var data = reply.ok ? parseJson( reply ) : null;
				results.a2a = !! data && !! data.name && !! data.version && !! data.supportedInterfaces;
				setRow( 'a2a', results.a2a ? 'pass' : 'left', results.a2a ? messages.a2aPass : messages.a2aLeftOut );
				return checkSkills();
			} ).then( function ( ok ) {
				results.skills = ok;
				setRow( 'skills', ok ? 'pass' : 'fail', ok ? messages.skillsPass : known( messages.skillsFail ) );
				return get( cfg.urls.catalog, 'application/json' );
			} ).then( function ( reply ) {
				var data = reply.ok ? parseJson( reply ) : null;
				results.ard = !! data && !! data.specVersion && Array.isArray( data.entries ) && data.entries.length > 0 && '*' === reply.cors && /<link[^>]+rel=["']?ai-catalog/i.test( plain.body );
				setRow( 'ard', results.ard ? 'pass' : 'fail', results.ard ? messages.ardPass : known( messages.ardFail ) );
				return get( cfg.urls.llms, 'text/plain' );
			} ).then( function ( reply ) {
				results.llms = reply.ok && /^#\s/.test( reply.body );
				setRow( 'llms', results.llms ? 'pass' : 'fail', results.llms ? messages.llmsPass : messages.llmsFail );
				return get( cfg.urls.poppy, 'application/json' );
			} ).then( function ( reply ) {
				var data = reply.ok ? parseJson( reply ) : null;
				results.poppy = !! data && !! data.organization && !! data.organization.domain;
				setRow( 'poppy', results.poppy ? 'pass' : 'fail', results.poppy ? messages.poppyPass : known( messages.poppyFail ) );
				return cfg.search ? get( cfg.urls.search, 'text/markdown' ) : null;
			} ).then( function ( reply ) {
				if ( ! reply ) {
					results.searchAgents = false;
					setRow( 'searchAgents', 'left', messages.searchOff );
				} else {
					var answers = isMarkdown( reply ) && ( '' !== reply.query || /^# Search results for:/.test( reply.body ) );
					var advertised = /<meta[^>]+name=["']agent:endpoint["']/i.test( plain.body );
					results.searchAgents = answers && advertised;
					setRow( 'searchAgents', results.searchAgents ? 'pass' : 'fail', results.searchAgents ? messages.searchPass : ( answers ? messages.searchNoTags : known( messages.searchFail ) ) );
				}
				score( results );
				return results;
			} );
		} );
	}

	function dnsLookup( type ) {
		var url = 'https://cloudflare-dns.com/dns-query?name=' + encodeURIComponent( cfg.dnsLookup ) + '&type=' + type + '&do=1';
		return fetch( url, { headers: { Accept: 'application/dns-json' } } ).then( function ( response ) {
			return response.json();
		} );
	}

	function checkDns() {
		var out = byId( 'aar313-dns-result' );
		out.textContent = text.dnsChecking;
		return dnsLookup( 'SVCB' ).then( function ( reply ) {
			var found = 0 === reply.Status && Array.isArray( reply.Answer ) && reply.Answer.length > 0;
			var valid = found && true === reply.AD;
			out.textContent = valid ? text.dnsOk : ( found ? text.dnsNoSec : text.dnsNone );
			dnsOk = valid;
			return post( { dns_ok: valid } ).then( run );
		} ).catch( function () {
			out.textContent = text.dnsError;
		} );
	}

	function copy( button ) {
		var source = byId( button.getAttribute( 'data-aar313-copy' ) );
		var value = source ? source.textContent : '';
		var done = function ( message ) {
			var original = button.textContent;
			button.textContent = message;
			setTimeout( function () {
				button.textContent = original;
			}, 1600 );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( value ).then( function () {
				done( text.copied );
			}, function () {
				done( text.copyFailed );
			} );
		} else {
			done( text.copyFailed );
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		if ( target && target.getAttribute && target.getAttribute( 'data-aar313-copy' ) ) {
			copy( target );
		}
	} );

	var recheck = byId( 'aar313-recheck' );
	recheck.addEventListener( 'click', function () {
		recheck.disabled = true;
		post( 'poisoned' === reason ? { observed: 'clear' } : {} ).then( function () {
			return run();
		} ).then( function () {
			recheck.disabled = false;
		} );
	} );
	byId( 'aar313-dns-check' ).addEventListener( 'click', checkDns );

	run();
}() );
