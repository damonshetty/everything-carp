( function ( blocks, el, SSR ) {
	var names = { 'site-header': 'Site header', 'site-footer': 'Site footer', 'home-hero': 'Home: hero and search', 'home-types': 'Home: browse by type', 'home-bank': 'Home: catch reports and tips', 'home-map': 'Home: venues on the map', 'home-night': 'Home: night fishing', 'home-recent': 'Home: recently updated', 'home-places': 'Home: counties and towns', 'listings': 'Listings and search results', 'venue': 'Venue details' };
	Object.keys( names ).forEach( function ( k ) {
		blocks.registerBlockType( 'ukfd/' + k, {
			apiVersion: 2, title: names[ k ], category: 'theme', icon: 'location-alt', supports: { html: false },
			edit: function () { return el.createElement( 'div', { style: { pointerEvents: 'none' } }, el.createElement( SSR, { block: 'ukfd/' + k } ) ); },
			save: function () { return null; }
		} );
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender );
