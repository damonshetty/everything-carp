<?php
// Local: wp eval-file fill.php [apply]. Default dry run.
require __DIR__ . '/fill-lib.php';
echo ec_nt_fill( __DIR__ . '/nearby-towns-1600.json', isset( $args[0] ) && 'apply' === $args[0] );
