( function () {
	'use strict';

	var context = document.modelContext || navigator.modelContext;
	if ( ! context || 'function' !== typeof context.registerTool ) {
		return;
	}
	var el = document.currentScript || document.querySelector( 'script[data-aar313-mcp]' );
	if ( ! el ) {
		return;
	}
	var site = el.getAttribute( 'data-site' ) || location.hostname;
	var home = el.getAttribute( 'data-home' ) || location.origin + '/';
	var rest = el.getAttribute( 'data-rest' ) || home + 'wp-json/';
	var search = el.getAttribute( 'data-search' ) || '';

	function text( value ) {
		return { content: [ { type: 'text', text: value } ] };
	}

	function restUrl( route, params ) {
		var url = new URL( rest );
		if ( url.searchParams.has( 'rest_route' ) ) {
			url.searchParams.set( 'rest_route', '/' + route );
		} else {
			url.pathname += route;
		}
		Object.keys( params || {} ).forEach( function ( key ) {
			url.searchParams.set( key, params[ key ] );
		} );
		return url.toString();
	}

	function getJson( url ) {
		return fetch( url, { headers: { Accept: 'application/json' } } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'Could not read ' + url + ' (HTTP ' + response.status + ')' );
			}
			return response.json();
		} );
	}

	function getText( url, accept ) {
		return fetch( url, { headers: { Accept: accept } } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'Could not read ' + url + ' (HTTP ' + response.status + ')' );
			}
			return response.text().then( function ( body ) {
				return { body: body, type: response.headers.get( 'content-type' ) || '' };
			} );
		} );
	}

	function sameSite( value ) {
		try {
			var url = new URL( value || location.href, location.href );
			return url.origin === location.origin ? url : null;
		} catch ( error ) {
			return null;
		}
	}

	function readPage( input ) {
		var url = sameSite( input && input.path );
		if ( ! url ) {
			return Promise.resolve( text( 'Give an address on ' + site + ', for example /about.' ) );
		}
		url.hash = '';
		return getText( url.toString(), 'text/markdown' ).then( function ( reply ) {
			if ( -1 !== reply.type.indexOf( 'text/markdown' ) ) {
				return text( reply.body );
			}
			if ( '1' !== el.getAttribute( 'data-md' ) ) {
				return text( 'This page is not available as Markdown.' );
			}
			var path = url.pathname.replace( /\/+$/, '' );
			return getText( url.origin + ( path || '/index' ) + '.md', 'text/markdown' ).then( function ( copy ) {
				return text( copy.body );
			} );
		} );
	}

	function searchSite( input ) {
		var words = String( ( input && input.query ) || '' ).trim();
		if ( ! words ) {
			return Promise.resolve( text( 'Give some words to search for.' ) );
		}
		if ( search ) {
			return getText( search + '?q=' + encodeURIComponent( words ), 'text/markdown' ).then( function ( reply ) {
				return text( reply.body );
			} );
		}
		return getJson( restUrl( 'wp/v2/search', { search: words, per_page: 10, _fields: 'title,url' } ) ).then( function ( rows ) {
			if ( ! rows.length ) {
				return text( 'Nothing on ' + site + ' matches "' + words + '".' );
			}
			return text( rows.map( function ( row ) {
				return '- [' + row.title + '](' + row.url + ')';
			} ).join( '\n' ) );
		} );
	}

	function listPages() {
		if ( '1' === el.getAttribute( 'data-llms' ) ) {
			return getText( home + 'llms.txt', 'text/plain' ).then( function ( reply ) {
				return text( reply.body );
			} );
		}
		return getJson( restUrl( 'wp/v2/pages', { per_page: 50, _fields: 'title,link' } ) ).then( function ( rows ) {
			return text( rows.map( function ( row ) {
				return '- [' + row.title.rendered + '](' + row.link + ')';
			} ).join( '\n' ) );
		} );
	}

	function money( prices, value ) {
		var minor = parseInt( prices.currency_minor_unit, 10 ) || 0;
		return prices.currency_prefix + ( parseInt( value, 10 ) / Math.pow( 10, minor ) ).toFixed( minor ) + prices.currency_suffix;
	}

	function searchProducts( input ) {
		var words = String( ( input && input.query ) || '' ).trim();
		var params = { per_page: 10 };
		if ( words ) {
			params.search = words;
		}
		return getJson( restUrl( 'wc/store/v1/products', params ) ).then( function ( rows ) {
			if ( ! rows.length ) {
				return text( 'No products on ' + site + ' match "' + words + '".' );
			}
			return text( rows.map( function ( row ) {
				var range = row.prices.price_range;
				var price = range ? money( row.prices, range.min_amount ) + ' to ' + money( row.prices, range.max_amount ) : money( row.prices, row.prices.price );
				return '- [' + row.name + '](' + row.permalink + '): ' + price + ', ' + ( row.is_in_stock ? 'in stock' : 'out of stock' );
			} ).join( '\n' ) );
		} );
	}

	var words = {
		type: 'object',
		properties: {
			query: { type: 'string', description: 'Words to search for.' }
		},
		required: [ 'query' ]
	};

	var tools = [
		{
			name: 'search-site',
			description: search ? 'Search the pages and posts of ' + site + '. Returns the best matches in Markdown, each with its address and a short passage.' : 'Search the pages and posts of ' + site + '. Returns titles and addresses.',
			inputSchema: words,
			annotations: { readOnlyHint: true },
			execute: searchSite
		},
		{
			name: 'read-page',
			description: 'Read a page of ' + site + ' as Markdown. Leave the path empty to read the page that is open.',
			inputSchema: {
				type: 'object',
				properties: {
					path: { type: 'string', description: 'An address on ' + site + ', for example /about.' }
				}
			},
			annotations: { readOnlyHint: true },
			execute: readPage
		},
		{
			name: 'list-pages',
			description: 'A summary of ' + site + ' with links to its main pages.',
			inputSchema: { type: 'object', properties: {} },
			annotations: { readOnlyHint: true },
			execute: listPages
		}
	];

	if ( '1' === el.getAttribute( 'data-products' ) ) {
		tools.push( {
			name: 'search-products',
			description: 'Search the products sold by ' + site + '. Returns names, prices, stock and addresses.',
			inputSchema: {
				type: 'object',
				properties: {
					query: { type: 'string', description: 'Words to search for. Leave empty to list products.' }
				}
			},
			annotations: { readOnlyHint: true },
			execute: searchProducts
		} );
	}

	tools.forEach( function ( tool ) {
		try {
			var result = context.registerTool( tool );
			if ( result && 'function' === typeof result.catch ) {
				result.catch( function () {} );
			}
		} catch ( error ) {
			return;
		}
	} );
}() );
