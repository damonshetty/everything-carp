<?php
/**
 * Plugin Name: Fishing Directory - OSM tiles over HTTPS
 * Description: GeoDirectory requests OpenStreetMap tiles with a protocol-relative "//{s}.tile..." URL, which becomes plain http on a non-https page and old a/b/c subdomains. This rewrites it to https://tile.openstreetmap.org, OSM's current recommended address.
 */
add_action( 'wp_enqueue_scripts', function () {
	$js = "(function(){if(!window.L||!L.tileLayer)return;var o=L.tileLayer;L.tileLayer=function(u,opt){if(typeof u==='string'&&/tile\\.openstreetmap\\.org/.test(u)){u='https://tile.openstreetmap.org/{z}/{x}/{y}.png';}return o.call(this,u,opt);};for(var k in o){if(o.hasOwnProperty(k))L.tileLayer[k]=o[k];}})();";
	wp_add_inline_script( 'geodir-leaflet', $js, 'after' );
}, 999 );
