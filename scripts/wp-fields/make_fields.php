<?php
// Usage: wp eval-file make_fields.php <json>. Idempotent: skips keys that already exist.
global $wpdb;
$file = $args[0];
$defs = json_decode(file_get_contents($file), true);
if (!$defs) { echo "Bad JSON\n"; return; }
$table = $wpdb->prefix.'geodir_custom_fields';
foreach ($defs as $d) {
  $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE post_type='gd_place' AND htmlvar_name=%s", $d['htmlvar_name']));
  if ($exists) { echo "SKIP (exists) {$d['htmlvar_name']}\n"; continue; }
  $f = array_merge([
    'post_type'=>'gd_place','is_active'=>1,'is_required'=>0,'for_admin_use'=>0,
    'show_in'=>'[detail]','data_type'=>'VARCHAR','field_type_key'=>$d['field_type'],
    'admin_title'=>$d['frontend_title'],
  ], $d);
  // GeoDirectory stores patterns slashed and strips them before output (1.5.94 fix)
  if (!empty($f['validation_pattern'])) $f['validation_pattern'] = wp_slash($f['validation_pattern']);
  if (isset($f['option_values']) && is_array($f['option_values'])) $f['option_values'] = implode("\n", $f['option_values']);
  $r = geodir_custom_field_save($f);
  echo is_wp_error($r) ? "ERR {$d['htmlvar_name']}: ".$r->get_error_message()."\n" : "OK  {$d['htmlvar_name']} (id $r)\n";
}
