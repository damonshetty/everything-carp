<?php
/* Re-index the hidden thin venues. Optional: pass IDs via env UKFD_IDS="1384 1359" to re-add only some. */
$all = (array) get_option('ukfd_thin_noindex_ids', array());
$ids = getenv('UKFD_IDS') ? array_map('intval', explode(' ', getenv('UKFD_IDS'))) : $all;
$ex = (array) get_option('ukfd_sm_exclude', array());
foreach ($ids as $id) { delete_post_meta($id, '_yoast_wpseo_meta-robots-noindex'); $u = untrailingslashit(get_permalink($id)); $ex = array_filter($ex, function($x) use ($u){ return untrailingslashit($x) !== $u; }); }
update_option('ukfd_sm_exclude', array_values($ex), false);
update_option('ukfd_thin_noindex_ids', array_values(array_diff($all, $ids)), false);
echo count($ids)." re-indexed\n";
