<?php
/**
 * 1.6.33 PRIVACY (Damon approved 24 Oct 2026). Theme code only, no database changes.
 *
 * 1) GeoDirectory REST (geodir/v2): signed-out visitors (and signed-in users without edit_posts) only get the
 *    routes the public front end needs: markers (map pins + popups), places/categories, places/tags and the
 *    Location Manager locations/*. Everything else (places, places/{id}, fields, reviews, types, taxonomies,
 *    settings, system_status, countries) answers 401. Places carried research_notes, data_gaps, source_urls,
 *    *_source, location_notes, phone and email.
 * 2) No user enumeration: wp/v2/users* answers 401 to anyone who cannot list_users; ?author=N and /author/x/
 *    archives are 404 when signed out; oEmbed responses carry no author name/URL.
 * 3) Personal contacts: UK mobile numbers and personal/webmail email addresses in the public HTML (venue
 *    free-text notes, about text, JSON-LD schema, og/meta descriptions) and in every public REST response are
 *    replaced with "contact the club through its website" ("venue" for non-club waters). Business landlines and
 *    venue-domain role addresses (info@, bookings@, membership@ ...) stay. Signed-in users see the stored text,
 *    so GeoDirectory's front-end editor never saves the replacement back.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- 1 + 2: REST guards ---------- */
function ukfd_1633_rest_public_geodir( $route, $method ) {
	if ( 'GET' !== $method && 'HEAD' !== $method ) {
		return false;
	}
	return (bool) preg_match( '#^/geodir/v2/(markers(/\d+)?|places/(categories|tags)(/\d+)?|locations(/[a-z]+(/[\w-]+)?)?)/?$#', $route );
}

add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	$route  = untrailingslashit( (string) $request->get_route() );
	$method = strtoupper( (string) $request->get_method() );
	if ( 0 === strpos( $route, '/geodir/v2' ) && ! current_user_can( 'edit_posts' ) && ! ukfd_1633_rest_public_geodir( $route . '/', $method ) && ! ukfd_1633_rest_public_geodir( $route, $method ) ) {
		return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.' ), array( 'status' => rest_authorization_required_code() ) );
	}
	if ( preg_match( '#^/wp/v2/users(/|$)#', $route ) && ! current_user_can( 'list_users' ) ) {
		if ( ! ( '/wp/v2/users/me' === $route && is_user_logged_in() ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.' ), array( 'status' => rest_authorization_required_code() ) );
		}
	}
	return $result;
}, 5, 3 );

/* Hide the blocked routes from the public REST index too. */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( current_user_can( 'edit_posts' ) || ! did_action( 'rest_api_init' ) || ! defined( 'REST_REQUEST' ) ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $r ) {
		if ( preg_match( '#^/wp/v2/users#', $r ) || ( 0 === strpos( $r, '/geodir/v2/' ) && ! preg_match( '#^/geodir/v2/(markers|places/(categories|tags)|locations)#', $r ) ) ) {
			unset( $endpoints[ $r ] );
		}
	}
	return $endpoints;
} );

add_action( 'template_redirect', function () {
	if ( is_user_logged_in() ) {
		return;
	}
	if ( is_author() || ( isset( $_GET['author'] ) && '' !== $_GET['author'] ) ) { // phpcs:ignore
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 0 );
/* ?author=N must not 301 to /author/<login>/ (redirect_canonical runs at template_redirect 10). */
add_filter( 'redirect_canonical', function ( $url, $req ) {
	if ( ! is_user_logged_in() && ( isset( $_GET['author'] ) || is_author() ) ) { // phpcs:ignore
		return false;
	}
	return $url;
}, 1, 2 );
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
}, 99 );
add_filter( 'wp_sitemaps_add_provider', function ( $p, $name ) {
	return 'users' === $name ? false : $p;
}, 10, 2 );

/* ---------- 3: personal contacts ---------- */
function ukfd_1633_email_is_personal( $e ) {
	$free  = '/@(gmail|googlemail|hotmail|outlook|live|msn|yahoo|ymail|aol|icloud|me|mac|btinternet|btopenworld|sky|talktalk|virginmedia|ntlworld|blueyonder|tiscali|mail|gmx|protonmail|proton|zoho|fsmail|freeserve|orange|plus\.net|talk21)\./i';
	$roles = '/^(info|bookings?|enquir(y|ies)|hello|office|admin|contact|sales|reservations|fishery|fishing|lakes?|reception|mail|team|accounts|membership|members|secretary|bailiff|bailiffs|club|general|stay|holidays|tickets|permits|webmaster|privacy|newsletter|noreply|no-reply)$/i';
	$lp    = strtolower( strstr( $e, '@', true ) );
	return preg_match( $free, $e ) || ! preg_match( $roles, $lp );
}

/** UK mobile: 07xxx xxxxxx / +44 7xxx ... (10 digits after the 0), any spacing. */
const UKFD_1633_MOB = '(?<![\w.+/=-])(?:\+44\s?\(?0?\)?\s?|0044\s?|0)7\d(?:[\s.-]?\d){8}(?![\d])';
const UKFD_1633_MAIL = '(?<![\w.+-])[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}(?![\w])';

/**
 * Replace personal contacts in plain text or HTML. $who = 'club' | 'venue'. Returns the text unchanged when there
 * is nothing personal. Optional $log collects array( type, last3 ) for each replacement.
 */
function ukfd_1633_mask( $text, $who = 'venue', &$log = null ) {
	if ( ! is_string( $text ) || '' === $text || ( false === strpos( $text, '@' ) && ! preg_match( '/(?:0|\+44\s?\(?0?\)?\s?|0044\s?)7\d/', $text ) ) ) {
		return $text;
	}
	$tok  = "\x01UKFDC\x02";
	$hit  = false;
	$mark = function ( $type, $v ) use ( &$log, &$hit, $tok ) {
		$hit = true;
		if ( is_array( $log ) ) {
			$log[] = array( $type, substr( preg_replace( '/[^0-9a-z]/i', '', $v ), -3 ) );
		}
		return $tok;
	};
	// mailto: / tel: links around a personal contact: drop the link, keep a token.
	$text = preg_replace_callback( '#<a\b[^>]*href=["\'](?:mailto:|tel:)([^"\'?]+)[^"\']*["\'][^>]*>.*?</a>#is', function ( $m ) use ( $mark ) {
		$v = rawurldecode( $m[1] );
		if ( false !== strpos( $v, '@' ) ) {
			return ukfd_1633_email_is_personal( $v ) ? $mark( 'email', $v ) : $m[0];
		}
		return preg_match( '~^' . UKFD_1633_MOB . '$~', trim( $v ) ) ? $mark( 'mobile', $v ) : $m[0];
	}, $text );
	$text = preg_replace_callback( '/' . UKFD_1633_MAIL . '/', function ( $m ) use ( $mark ) {
		if ( preg_match( '/\.(png|jpe?g|webp|gif|svg|avif|css|js|woff2?)$/i', $m[0] ) ) {
			return $m[0];
		}
		return ukfd_1633_email_is_personal( $m[0] ) ? $mark( 'email', $m[0] ) : $m[0];
	}, $text );
	$text = preg_replace_callback( '~' . UKFD_1633_MOB . '~', function ( $m ) use ( $mark ) {
		return $mark( 'mobile', $m[0] );
	}, $text );
	if ( ! $hit ) {
		return $text;
	}
	$t   = preg_quote( $tok, '/' );
	$P   = 'club' === $who ? 'contact the club through its website' : 'contact the venue through its website';
	$VIA = 'club' === $who ? "through the club's website" : "through the venue's website";
	$name = '(?:[A-Z][a-z]+(?:,\s*|\s+on\s+|\s+))';
	// Several contacts in a row collapse to one.
	$text = preg_replace( '/' . $t . '(?:\s*(?:\/|,|or|and)\s*(?:the\s+)?(?:\w+\s+)?' . $t . ')+/', $tok, $text );
	// "(Ian, 07...)" / "(phone 07...)" -> "(P)"
	$text = preg_replace( '/\((?:' . $name . '|(?:phone|tel\.?|call|text|mobile|mob\.?)\s*:?\s*)?' . $t . '\)/', '(' . $P . ')', $text );
	// "by text / by phone 07..." -> "through the club's website"
	$text = preg_replace( '/\bby\s+(?:text|phone|e-?mail)\s+(?:on\s+)?' . $t . '/i', $VIA, $text );
	// Cue verbs (+ optional name, + optional "on") -> P
	$text = preg_replace( '/\b(?:the\s+)?(?:call|phone|ring|text|tel\.?|telephone|mobile|mob\.?|contact|e-?mail|emailing|apply to|ask|write to|helpline)\s*:?\s*' . $name . '?(?:on\s+)?' . $t . '/i', $tok . 'P', $text );
	// Preposition before a contact -> "through the club's website"
	$text = preg_replace( '/\b(?:on|via|by|with|at)\s+' . $name . '?' . $t . '(?!P)/', $VIA, $text );
	// A contact straight after a word ("enquiries x@y", "turn-up number 07...") -> "enquiries: P"
	$text = preg_replace( '/\b(?!(?:or|and|the)\b)(\w+)\s+' . $t . '(?!P)/u', '$1: ' . $P, $text );
	$text = str_replace( $tok . 'P', $P, $text );
	$text = str_replace( $tok, $P, $text );
	$text = preg_replace( '/(' . preg_quote( $P, '/' ) . ')(?:\s+(?:or|and)\s+\1)+/', '$1', $text );
	// "Phone 01.. / P" -> "01.. or P"; capitalise at sentence start.
	$text = preg_replace( '/\s*\/\s*(' . preg_quote( $P, '/' ) . ')/', ' or $1', $text );
	$text = preg_replace_callback( '/(^|[.!?:]\s+|>\s*|"\s*)(' . preg_quote( $P, '/' ) . ')/', function ( $m ) {
		return $m[1] . ( ':' === trim( $m[1] ) ? $m[2] : ucfirst( $m[2] ) );
	}, $text );
	return $text;
}

function ukfd_1633_who( $post_id = 0 ) {
	if ( $post_id && 'gd_place' === get_post_type( $post_id ) && function_exists( 'geodir_get_post_meta' ) ) {
		return 'club_water' === (string) geodir_get_post_meta( $post_id, 'venue_type', true ) ? 'club' : 'venue';
	}
	return 'venue';
}

/* Whole public page (venue text, JSON-LD, og/meta description) for signed-out visitors, before WP Super Cache stores it. */
add_action( 'template_redirect', function () {
	if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_robots() || is_trackback() ) {
		return;
	}
	if ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'add-listing' ) ) {
		return;
	}
	// 1.6.38: account pages show only what the visitor typed (never venue data), so they are not masked.
	if ( function_exists( 'ukfd_is_acct_page' ) && ukfd_is_acct_page() ) {
		return;
	}
	$who = is_singular( 'gd_place' ) ? ukfd_1633_who( get_queried_object_id() ) : 'venue';
	ob_start( function ( $html ) use ( $who ) {
		// 1.6.38: values typed into email fields (re-shown after a form error) are the visitor's own, not venue contacts.
		$keep = array();
		$html = preg_replace_callback( '/<input\b[^>]*\b(?:type="email"|name="(?:email|user_login|user_email)")[^>]*>/i', function ( $m ) use ( &$keep ) {
			$keep[] = $m[0];
			return '<!--ukfd1638keep' . ( count( $keep ) - 1 ) . '-->';
		}, $html );
		$html = ukfd_1633_mask( $html, $who );
		if ( $keep ) {
			$html = preg_replace_callback( '/<!--ukfd1638keep(\d+)-->/', function ( $m ) use ( $keep ) { return $keep[ (int) $m[1] ]; }, $html );
		}
		// 1.6.36 (review-seo-1635): a masked contact is not a telephone / email, so drop it from JSON-LD.
		$ph = '"(?:telephone|email)":"[Cc]ontact the (?:club|venue) through its website"';
		return preg_replace( array( '/,' . $ph . '(?=\s*\})/', '/' . $ph . ',?/' ), '', $html );
	} );
}, 1 );

/* Every REST response for people who cannot edit (geodir markers popups, ukfd/v1, wp/v2 ...). */
function ukfd_1633_mask_deep( $v, $who ) {
	if ( is_string( $v ) ) {
		return ukfd_1633_mask( $v, $who );
	}
	if ( is_array( $v ) ) {
		foreach ( $v as $k => $x ) {
			$v[ $k ] = ukfd_1633_mask_deep( $x, $who );
		}
	} elseif ( is_object( $v ) && ! ( $v instanceof Closure ) ) {
		foreach ( get_object_vars( $v ) as $k => $x ) {
			$v->$k = ukfd_1633_mask_deep( $x, $who );
		}
	}
	return $v;
}
add_filter( 'rest_post_dispatch', function ( $response, $server, $request ) {
	if ( current_user_can( 'edit_posts' ) || ! ( $response instanceof WP_REST_Response ) ) {
		return $response;
	}
	$id  = (int) $request->get_param( 'id' );
	$who = $id ? ukfd_1633_who( $id ) : 'venue';
	$response->set_data( ukfd_1633_mask_deep( $response->get_data(), $who ) );
	return $response;
}, 99, 3 );
