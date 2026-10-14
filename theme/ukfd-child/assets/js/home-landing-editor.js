/* 1.5.91: editor view of the server-rendered homepage block (no build step). */
( function ( wp ) {
	var el = wp.element.createElement;
	wp.blocks.registerBlockType( 'ukfd/home-landing', {
		title: 'Everything Carp homepage',
		icon: 'admin-home',
		category: 'widgets',
		supports: { html: false, multiple: false },
		edit: function () {
			return el( 'div', { style: { border: '2px dashed #E9B049', background: '#111', color: '#fff', padding: '24px', borderRadius: '8px' } },
				el( 'strong', { style: { fontSize: '18px', color: '#E9B049' } }, 'Everything Carp homepage (photo hero, Where to stay, section boxes)' ),
				el( 'p', null, 'The headline, intro, buttons and section box words are edited in Settings \u2192 Homepage. Counts update automatically.' ),
				el( 'p', null, el( 'a', { href: ( window.ukfdHome && window.ukfdHome.settings ) || 'options-general.php?page=ukfd-homepage', style: { color: '#E9B049' } }, 'Open Settings \u2192 Homepage' ) ),
				el( 'p', { style: { opacity: 0.8 } }, 'You can add your own blocks above or below this one. Title tag and meta description: use the Yoast SEO box.' )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
