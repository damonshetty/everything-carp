<?php
global $wpdb; $rows=$wpdb->get_results("SELECT d.* FROM {$wpdb->prefix}geodir_gd_place_detail d JOIN {$wpdb->posts} p ON p.ID=d.post_id AND p.post_status='publish'",ARRAY_A);
foreach($rows as $r){ $r['post_content']=get_post_field('post_content',$r['post_id']); $ci=ukfd_closure_info($r); if($ci) echo $r['post_id']."\t".$ci['scope']."\t".$ci['chip']."\n"; }
