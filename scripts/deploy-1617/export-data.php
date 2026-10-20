<?php
// wp eval-file: writes stay-1617.json and rivers-1617.json from the local mockup DB (1.6.17).
global $wpdb; $D='/workspace/deploy-1617/'; $t=$wpdb->prefix.'geodir_gd_place_detail';
$cl=array_map('str_getcsv',file('/workspace/drafts-1617/change-log.csv')); array_shift($cl);
$text=array(582=>'luxury lodges, a holiday cottage and an adults-only touring park with electric hook-ups');
$S=array();
foreach($cl as $r){ $id=(int)$r[0]; $S[]=array('post_id'=>$id,'title'=>get_post($id)->post_title,'old_types'=>$r[3]==='\\\\N'?null:$r[3],'types'=>array_map('trim',explode(',',$r[4])),'text'=>$text[$id]??'','source'=>$r[5]); }
file_put_contents($D.'stay-1617.json',json_encode($S,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
$V=json_decode(file_get_contents('/workspace/rivers-2026-10/apply/rivers-insert.json'),true); $R=array();
foreach($V as $v){
  $id=(int)$wpdb->get_var($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type='gd_place' AND p.post_title=%s",$v['post_title'])); if(!$id){ echo "NOTLOCAL {$v['post_title']}\n"; continue; }
  $p=get_post($id); $d=$wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE post_id=%d",$id),ARRAY_A); unset($d['post_id']);
  $loc=$wpdb->get_row($wpdb->prepare("SELECT country,region,city,country_slug,region_slug,city_slug,latitude,longitude FROM {$wpdb->prefix}geodir_post_locations WHERE country=%s AND region=%s AND city=%s",$d['country'],$d['region'],$d['city']),ARRAY_A);
  $R[]=array('local_id'=>$id,'post'=>array('post_title'=>$p->post_title,'post_name'=>$p->post_name,'post_content'=>$p->post_content,'comment_status'=>$p->comment_status,'ping_status'=>$p->ping_status),
   'cats'=>wp_get_object_terms($id,'gd_placecategory',array('fields'=>'slugs')),'tags'=>wp_get_object_terms($id,'gd_place_tags',array('fields'=>'names')),'detail'=>$d,'location'=>$loc);
}
file_put_contents($D.'rivers-1617.json',json_encode($R,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
echo count($S)." stay, ".count($R)." rivers\n";
