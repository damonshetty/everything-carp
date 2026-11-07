<?php
/**
 * Source and compiled CSS must carry the same rules.
 * The 28 rules dropped by the 1.6.74 rebuild must be present, and the phone-only
 * Cheapest display rules must stay inside @media (max-width: 760px).
 *   php scripts/qa/css-min-parity.php
 */
$root = dirname( __DIR__, 2 );
$src  = file_get_contents( $root . '/theme/ukfd-child/assets/css/ukfd.css' );
$min  = file_get_contents( $root . '/theme/ukfd-child/assets/css/ukfd.min.css' );
$fail = 0;
$ok   = function ( $cond, $name ) use ( &$fail ) {
	if ( $cond ) {
		echo "PASS\t{$name}\n";
		return;
	}
	$fail++;
	echo "FAIL\t{$name}\n";
};

function ukfd_css_rules( $css ) {
	$css = preg_replace( '/\/\*.*?\*\//s', '', $css );
	$out = array();
	$n   = strlen( $css );
	$i   = 0;
	$walk = function ( $css, $start, $end, $prefix ) use ( &$walk, &$out ) {
		$i = $start;
		while ( $i < $end ) {
			while ( $i < $end && strpos( " \n\t\r", $css[ $i ] ) !== false ) {
				$i++;
			}
			if ( $i >= $end ) {
				break;
			}
			if ( '@' === $css[ $i ] ) {
				$j = strpos( $css, '{', $i );
				if ( false === $j || $j >= $end ) {
					break;
				}
				$header = preg_replace( '/\s+/', '', substr( $css, $i, $j - $i ) );
				$depth  = 0;
				$k      = $j;
				while ( $k < $end ) {
					if ( '{' === $css[ $k ] ) {
						$depth++;
					} elseif ( '}' === $css[ $k ] ) {
						$depth--;
						if ( 0 === $depth ) {
							if ( 0 === strpos( $header, '@media' ) || 0 === strpos( $header, '@supports' ) ) {
								$walk( $css, $j + 1, $k, $prefix . $header . '||' );
							}
							$i = $k + 1;
							break;
						}
					}
					$k++;
				}
				continue;
			}
			$j = strpos( $css, '{', $i );
			if ( false === $j || $j >= $end ) {
				break;
			}
			$sel = trim( preg_replace( '/\s+/', ' ', substr( $css, $i, $j - $i ) ) );
			$depth = 0;
			$k = $j;
			while ( $k < $end ) {
				if ( '{' === $css[ $k ] ) {
					$depth++;
				} elseif ( '}' === $css[ $k ] ) {
					$depth--;
					if ( 0 === $depth ) {
						$body = preg_replace( '/\s+/', '', substr( $css, $j + 1, $k - $j - 1 ) );
						if ( '' !== $sel && '@' !== $sel[0] ) {
							$rule = str_replace( array( '"', "'" ), '', $prefix . $sel . '{' . $body . '}' );
							// csso writes background:none and background:transparent as background:0 0, drops a redundant *,
							// removes spaces around combinators, and lowercases hex colours.
							$rule = str_replace( array( 'background:none', 'background:transparent', '>*:not(' ), array( 'background:00', 'background:00', '>:not(' ), $rule );
							$rule = str_replace( 'rgba(0,0,0,0)', 'transparent', $rule );
							$rule = preg_replace( '/(?<!\d)0%/', '0', $rule );
							$rule = str_replace( 'transparent', '00', $rule );
							$rule = strtolower( $rule );
							$rule = preg_replace( '/\s*([>+~])\s*/', '$1', $rule );
							$rule = str_replace( ';}', '}', $rule );
							$out[] = $rule;
						}
						$i = $k + 1;
						break;
					}
				}
				$k++;
			}
		}
	};
	$walk( $css, 0, $n, '' );
	return $out;
}

$src_rules = ukfd_css_rules( $src );
$min_rules = ukfd_css_rules( $min );
$src_set   = array_fill_keys( $src_rules, true );
$min_set   = array_fill_keys( $min_rules, true );
$only_src  = array_diff_key( $src_set, $min_set );
$only_min  = array_diff_key( $min_set, $src_set );
$ok( array() === $only_src && array() === $only_min, 'compiled CSS has the same rules as the source' );
if ( $only_src || $only_min ) {
	foreach ( array_slice( array_keys( $only_src ), 0, 5 ) as $r ) {
		echo "ONLYSRC\t{$r}\n";
	}
	foreach ( array_slice( array_keys( $only_min ), 0, 5 ) as $r ) {
		echo "ONLYMIN\t{$r}\n";
	}
}

$need = array(
	'.uf-femail a.uf-email{display:inline-flex;align-items:center;min-height:44px;padding:04px}',
	'.uf-vtick{color:#0b5d3b;font-weight:700;margin:4px0}',
	'.uf-cheap .uf-chtoc{display:flex;flex-wrap:wrap;gap:8px;margin:12px020px}',
	'.uf-cheap .uf-chtoc a{display:inline-flex;align-items:center;min-height:44px;padding:012px;border:1pxsolid#c9c9c9;border-radius:22px;text-decoration:none}',
	'.uf-chl{padding-left:1.4em}',
	'.uf-chl li{margin:0010px}',
	'.uf-chl li>a{display:inline-flex;align-items:center;min-height:44px}',
	'.uf-chmeta{display:block;font-size:.9rem;color:#4a4a4a}',
	'.uf-chmeta a{display:inline-flex;align-items:center;min-height:44px}',
	'.uf-chold{font-size:1rem;margin-top:14px;color:#4a4a4a}',
	'.uf-chmore a{display:inline-flex;align-items:center;min-height:44px}',
	'.uf-cheap .uf-chintro{margin-left:0;padding-left:0}',
	'.uf-chrod{font-size:.9rem;color:#4a4a4a}',
	'.uf-chsort{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:12px0}',
	'.uf-chsortl{font-weight:700}',
	'.uf-chsort a{display:inline-flex;align-items:center;min-height:44px;padding:014px;border:1pxsolid#8a8a8a;border-radius:22px;text-decoration:none;color:inherit}',
	'.uf-chsort a[aria-current]{background:#1f4d2b;border-color:#1f4d2b;color:#fff;font-weight:700}',
	'.uf-chjump{display:none;margin:12px0}',
	'.uf-chjump label{display:block;font-weight:700;margin-bottom:4px}',
	'.uf-chjump select{min-height:44px;width:100%;font:inherit;padding:010px;border:1pxsolid#8a8a8a;border-radius:8px}',
	'@media(max-width:760px)||.uf-chjump{display:block}',
	'@media(max-width:760px)||.uf-cheap .uf-chtoc{display:none}',
	'.comment-form-cookies-consent{display:flex;align-items:center;gap:8px}',
	'.comment-form-cookies-consent label{display:inline-flex;align-items:center;min-height:44px}',
	'.uf-oslink,.uf-lx-src a,.uf-bfm>summary{display:inline-flex;align-items:center;min-height:44px}',
	'.uf-doc-body .uf-cheap{padding-left:0;padding-right:0}',
	'.uf-os-t a.uf-oslink{display:inline-flex;align-items:center;min-height:44px}',
	'.uf-doc-body>.uf-cheap{padding-left:0!important;padding-right:0!important}',
	'.uf-pricedate{margin:8px00!important;font-size:14.5px;line-height:1.45;color:var(--uf-ink);text-transform:none;letter-spacing:0;font-weight:700;text-align:left;white-space:normal}',
	'.uf-vchips .uf-chip{white-space:normal;max-width:100%}',
);
foreach ( $need as $rule ) {
	$ok( isset( $src_set[ $rule ] ) && isset( $min_set[ $rule ] ), $rule );
}
$ok( ! isset( $src_set['.uf-chjump{display:block}'] ) && ! isset( $min_set['.uf-chjump{display:block}'] ), 'jump list is not shown at every width' );
$ok( ! isset( $src_set['.uf-cheap .uf-chtoc{display:none}'] ) && ! isset( $min_set['.uf-cheap .uf-chtoc{display:none}'] ), 'county chips are not hidden at every width' );

echo $fail ? "FAILED {$fail}\n" : "ALL PASS\n";
exit( $fail ? 1 : 0 );
