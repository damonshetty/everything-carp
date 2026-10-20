<?php
global $wpdb;
$rows=$wpdb->get_results('SELECT d.*, p.post_title title, p.post_content FROM '.ukfd_join(),ARRAY_A);
$trout=array_flip(ukfd_ix_trout_ids());
$out=fopen('/workspace/overnight-1615/venue-seo-'.($args[0]??'x').'.tsv','w');
fputcsv($out,['id','trout','yoast_title','yoast_desc','tlen','dlen','title','desc'],"\t");
foreach($rows as $r){
  $GLOBALS['ukfd_test_row']=$r;
  $id=$r['post_id'];
  $yt=get_post_meta($id,'_yoast_wpseo_title',true); $yd=get_post_meta($id,'_yoast_wpseo_metadesc',true);
  $t=ukfd_venue_title_for($r);
  // emulate description via global post
  $GLOBALS['post']=get_post($id); setup_postdata($GLOBALS['post']);
  global $wp_query; $wp_query->queried_object=get_post($id); $wp_query->queried_object_id=$id; $wp_query->is_singular=true;$wp_query->is_single=true;
  $d=ukfd_venue_meta_description($r);
  fputcsv($out,[$id,isset($trout[$id])?1:0,$yt,$yd,mb_strlen($t),mb_strlen($d),$t,$d],"\t");
}
