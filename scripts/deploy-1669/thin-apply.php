<?php
$ids = array_map('intval', explode(' ', trim(file_get_contents('/workspace/thin-ids.txt'))));
$ex = (array) get_option('ukfd_sm_exclude', array());
foreach ($ids as $id) { update_post_meta($id, '_yoast_wpseo_meta-robots-noindex', '1'); $ex[] = get_permalink($id); }
update_option('ukfd_sm_exclude', array_values(array_unique($ex)), false);
update_option('ukfd_thin_noindex_ids', $ids, false);
echo count($ids)." noindexed; exclude now ".count(array_unique($ex))."\n";
