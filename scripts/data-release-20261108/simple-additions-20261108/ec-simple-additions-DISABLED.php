<?php
/* OFFLINE PEER-REVIEW DRAFT. Data-only; no theme, noindex, taxonomy or whole-row writes.
   Adapted from prior /workspace/deploy-1641/src/runner-src.php field-only conventions;
   strengthened: exact ID/title/slug/status, pinned manifest, raw captures, global transaction,
   venue-level conflict skips, mandatory reviewed capture + off-box backup receipt.
   Authentication preferably X-EC-Token header or POST t; never publish token URLs. */
declare(strict_types=1);
ini_set('display_errors','0');
@set_time_limit(300);
const RELEASE_ENABLED = false;
const EXPECTED_THEME_VERSION = '1.6.69.2';
const EXPECTED_MU_PLUGIN_SHA256 = 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882';
const EXPECTED_PRIVACY_897_SHA256 = '4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b';
function version_pins(): void {
    if (wp_get_theme()->get('Version') !== EXPECTED_THEME_VERSION) throw new RuntimeException('Theme version is not the reviewed 1.6.69.2.');
    $mu = WP_CONTENT_DIR . '/mu-plugins/ukfd-iawp-privacy.php';
    if (!is_file($mu) || !hash_equals(EXPECTED_MU_PLUGIN_SHA256, hash_file('sha256', $mu))) throw new RuntimeException('MU plugin is not the reviewed 2.2.1 file.');
    global $wpdb; $body = $wpdb->get_var($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID=%d", 897));
    if (!is_string($body) || !hash_equals(EXPECTED_PRIVACY_897_SHA256, hash('sha256', $body))) throw new RuntimeException('Privacy 897 content hash does not match the reviewed raw text.');
}
const PROTECTED_IDS = [742,342,1721,1375,1395,1360];
const REVIEWED_FIELDS = ["bait_rules", "bivvies_bbq", "booking_type", "close_season", "concession_price", "concessions_notes", "day_per_angler", "disabled_access", "disabled_pegs", "dogs", "dogs_notes", "facilities_notes", "guest_notes", "joining_fee", "key_rules", "lake_count", "lake_names", "last_checked", "location_notes", "max_rods", "max_rods_notes", "membership_adult", "membership_concession", "membership_junior", "membership_notes", "membership_url", "night_24h", "night_48h", "night_fishing", "night_fishing_filter", "night_fishing_notes", "night_session", "open_hours", "parking", "payment_methods", "post_content", "price_notes", "season_ticket", "showers", "source_urls", "species", "species_tags", "stretch_description", "toilets", "venue_type", "website", "fish_care_rules"];
const EXPECTED_ABSPATH = '__EXPECTED_ABSPATH__';
const EXPECTED_DOCROOT = '__EXPECTED_DOCROOT__';
const EXPECTED_INSTALL_SHA256 = '__EXPECTED_INSTALL_SHA256__';
const EXTERNAL_PRIVATE_BASE = '__EXTERNAL_PRIVATE_BASE__'; // Unconfigured production must fail closed.
const TOKEN_SHA = 'TOKEN_NOT_PROVISIONED';
const EXPIRES = 0;
const PAYLOAD_SHA = 'e87b91704dafc990bcd5171f529e05e352c982791a5b5c48245d127d45f5f537';
const PAYLOAD_B64 = 'ewogICJjYW5kaWRhdGVfbWFuaWZlc3Rfc2hhMjU2IjogIjA5ZjJhODM4NWM1ZDZkYzZhN2IyOTA0YTYxMzE5OWUwYmNkYjA5NjVhOTkzNTk3OWJlMjJiZTk4NzFhMDJhZDAiLAogICJleGNsdWRlZF9pZHMiOiBbCiAgICA3NDIsCiAgICAzNDIsCiAgICAxNzIxLAogICAgMTM3NSwKICAgIDEzOTUsCiAgICAxMzYwCiAgXSwKICAidmVudWVzIjogWwogICAgewogICAgICAiaWQiOiA1NSwKICAgICAgInRpdGxlIjogIkNsYXR0ZXJjb3RlIFJlc2Vydm9pciIsCiAgICAgICJzbHVnIjogImNsYXR0ZXJjb3RlLXJlc2Vydm9pciIsCiAgICAgICJwb3N0X3R5cGUiOiAiZ2RfcGxhY2UiLAogICAgICAicG9zdF9zdGF0dXMiOiAicHVibGlzaCIsCiAgICAgICJ1cmwiOiAiaHR0cHM6Ly9ldmVyeXRoaW5nY2FycC5jby51ay9wbGFjZXMvY2xhdHRlcmNvdGUtcmVzZXJ2b2lyLyIsCiAgICAgICJmaWVsZHMiOiB7CiAgICAgICAgImZpc2hfY2FyZV9ydWxlcyI6IHsKICAgICAgICAgICJvbGQiOiBudWxsLAogICAgICAgICAgIm5ldyI6ICJCYXJibGVzcyBob29rczsgc2luZ2xlLWhvb2sgcmlncyBleGNlcHQgZm9yIHBpa2UgZmlzaGluZy4gTm8gYnJhaWRlZCBtYWlubGluZSBleGNlcHQgZm9yIHNwb2QsIG1hcmtlciBvciBwaWtlIGZpc2hpbmcuIE5ldHMsIHNsaW5ncyBhbmQgbWF0cyBtdXN0IGJlIGRyeSBiZWZvcmUgZmlzaGluZy4gQW4gYXBwcm9wcmlhdGVseSBzaXplZCBsYW5kaW5nIG5ldCBpcyByZXF1aXJlZDsgc3BlY2ltZW4gYW5nbGVycyBtdXN0IHVzZSBhIG1hdCBvciBjcmFkbGUuIE5vIGtlZXBuZXRzIGV4Y2VwdCBhdXRob3Jpc2VkIG1hdGNoZXMuIFJldHVybiBhbGwgZmlzaC4iCiAgICAgICAgfSwKICAgICAgICAibWF4X3JvZHNfbm90ZXMiOiB7CiAgICAgICAgICAib2xkIjogIiIsCiAgICAgICAgICAibmV3IjogIk9uZSByb2QgcGVyIHBlcm1pdC4gTWF4aW11bSB0d28gcm9kcyBmcm9tIDEgQXByaWwgdG8gMzAgU2VwdGVtYmVyLiBGcm9tIDEgT2N0b2JlciB0byAzMSBNYXJjaCwgYSB0aGlyZCByb2QgaXMgcGVybWl0dGVkIG9ubHkgYXQgdGhlIGJhaWxpZmYncyBkaXNjcmV0aW9uLiBQaWtlIGZpc2hpbmcgcmVtYWlucyBsaW1pdGVkIHRvIHR3byByb2RzIGFuZCBydW5zIDEgT2N0b2JlciB0byAzMSBNYXJjaC4iCiAgICAgICAgfQogICAgICB9CiAgICB9LAogICAgewogICAgICAiaWQiOiA2MiwKICAgICAgInRpdGxlIjogIkJyb29rc2lkZSBGaXNoZXJpZXMiLAogICAgICAic2x1ZyI6ICJicm9va3NpZGUtZmlzaGVyaWVzIiwKICAgICAgInBvc3RfdHlwZSI6ICJnZF9wbGFjZSIsCiAgICAgICJwb3N0X3N0YXR1cyI6ICJwdWJsaXNoIiwKICAgICAgInVybCI6ICJodHRwczovL2V2ZXJ5dGhpbmdjYXJwLmNvLnVrL3BsYWNlcy9icm9va3NpZGUtZmlzaGVyaWVzLyIsCiAgICAgICJmaWVsZHMiOiB7CiAgICAgICAgImd1ZXN0X25vdGVzIjogewogICAgICAgICAgIm9sZCI6ICIiLAogICAgICAgICAgIm5ldyI6ICJMaW5lYXIgTGFrZSBvbmx5OiBwYXJ0bmVycyBvciBjaGlsZHJlbiByZXF1aXJlIHByaW9yIGFwcHJvdmFsLiBGcmllbmRzIG1heSBub3QgdmlzaXQgZHVyaW5nIHRoZSBkYXk7IGFuZ2xlcnMgb25seSBvbiB0aGUgbGFrZS4iCiAgICAgICAgfQogICAgICB9CiAgICB9LAogICAgewogICAgICAiaWQiOiA3MiwKICAgICAgInRpdGxlIjogIlZpbGxhZ2UgUG9vbCAoTHltbSBBQykiLAogICAgICAic2x1ZyI6ICJ2aWxsYWdlLXBvb2wtbHltbS1hYyIsCiAgICAgICJwb3N0X3R5cGUiOiAiZ2RfcGxhY2UiLAogICAgICAicG9zdF9zdGF0dXMiOiAicHVibGlzaCIsCiAgICAgICJ1cmwiOiAiaHR0cHM6Ly9ldmVyeXRoaW5nY2FycC5jby51ay9wbGFjZXMvdmlsbGFnZS1wb29sLWx5bW0tYWMvIiwKICAgICAgImZpZWxkcyI6IHsKICAgICAgICAiZmlzaF9jYXJlX3J1bGVzIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogIkJhcmJsZXNzIG9yIG1pY3JvLWJhcmJlZCBob29rcyBvbmx5OyBubyBsZWFkY29yZS4gRG8gbm90IGtlZXAgZmlzaCBpbiBhIHNsaW5nIG9yIHNhY2suIgogICAgICAgIH0KICAgICAgfQogICAgfSwKICAgIHsKICAgICAgImlkIjogMjUzLAogICAgICAidGl0bGUiOiAiV3lsaWVzIExhZ29vbiAoUmVhZGluZyAmIERpc3RyaWN0IEFBKSIsCiAgICAgICJzbHVnIjogInd5bGllcy1sYWdvb24tcmVhZGluZy1kaXN0cmljdC1hYSIsCiAgICAgICJwb3N0X3R5cGUiOiAiZ2RfcGxhY2UiLAogICAgICAicG9zdF9zdGF0dXMiOiAicHVibGlzaCIsCiAgICAgICJ1cmwiOiAiaHR0cHM6Ly9ldmVyeXRoaW5nY2FycC5jby51ay9wbGFjZXMvd3lsaWVzLWxhZ29vbi1yZWFkaW5nLWRpc3RyaWN0LWFhLyIsCiAgICAgICJmaWVsZHMiOiB7CiAgICAgICAgIm1heF9yb2RzIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogIjIiCiAgICAgICAgfSwKICAgICAgICAia2V5X3J1bGVzIjogewogICAgICAgICAgIm9sZCI6ICIiLAogICAgICAgICAgIm5ldyI6ICJUd28tcm9kIGxpbWl0LiBObyBiYWl0IGJvYXRzLiBWZWhpY2xlcyBtYXkgb25seSBiZSBkcml2ZW4gb3IgcGFya2VkIGluIG1hcmtlZCBjYXIgcGFya3MuIgogICAgICAgIH0KICAgICAgfQogICAgfSwKICAgIHsKICAgICAgImlkIjogMjU0LAogICAgICAidGl0bGUiOiAiTW9hdGxhbmRzIFBvb2wgKFJlYWRpbmcgJiBEaXN0cmljdCBBQSkiLAogICAgICAic2x1ZyI6ICJtb2F0bGFuZHMtcG9vbC1yZWFkaW5nLWRpc3RyaWN0LWFhIiwKICAgICAgInBvc3RfdHlwZSI6ICJnZF9wbGFjZSIsCiAgICAgICJwb3N0X3N0YXR1cyI6ICJwdWJsaXNoIiwKICAgICAgInVybCI6ICJodHRwczovL2V2ZXJ5dGhpbmdjYXJwLmNvLnVrL3BsYWNlcy9tb2F0bGFuZHMtcG9vbC1yZWFkaW5nLWRpc3RyaWN0LWFhLyIsCiAgICAgICJmaWVsZHMiOiB7CiAgICAgICAgIm1heF9yb2RzIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogIjIiCiAgICAgICAgfSwKICAgICAgICAib3Blbl9ob3VycyI6IHsKICAgICAgICAgICJvbGQiOiAiIiwKICAgICAgICAgICJuZXciOiAiT3BlbiBhbGwgeWVhci4gRGF5dGltZSBob3Vyczogb25lIGhvdXIgYmVmb3JlIHN1bnJpc2UgdG8gb25lIGhvdXIgYWZ0ZXIgc3Vuc2V0IG9yIDlwbSwgd2hpY2hldmVyIGlzIGxhdGVyLiBHZW5lcmFsIHBlcm1pdCBob2xkZXJzIG1heSBhbHNvIG5pZ2h0IGZpc2guIgogICAgICAgIH0sCiAgICAgICAgIm5pZ2h0X2Zpc2hpbmdfbm90ZXMiOiB7CiAgICAgICAgICAib2xkIjogIiIsCiAgICAgICAgICAibmV3IjogIk5pZ2h0IGZpc2hpbmcgaXMgYXZhaWxhYmxlIHRvIEdlbmVyYWwgcGVybWl0IGhvbGRlcnMuIE5vIDI0LWhvdXIgZ3Vlc3QgdGlja2V0cy4iCiAgICAgICAgfSwKICAgICAgICAia2V5X3J1bGVzIjogewogICAgICAgICAgIm9sZCI6ICIiLAogICAgICAgICAgIm5ldyI6ICJUd28tcm9kIGxpbWl0OyBubyBiYWl0IGJvYXRzLiBTaXRlIHNwZWVkIGxpbWl0MTVtcGguIERyaXZlIGFuZCBwYXJrIG9ubHkgaW4gbWFya2VkIGNhciBwYXJrcy4gVGhlIGFjY2VzcyBnYXRlIGhhcyB0d28gbG9ja3M6IHVzZSB0aGUgY29ycmVjdCBvbmUuIE5vMjQtaG91ciBndWVzdCB0aWNrZXRzLiIKICAgICAgICB9CiAgICAgIH0KICAgIH0sCiAgICB7CiAgICAgICJpZCI6IDI1NSwKICAgICAgInRpdGxlIjogIkNhbGxvdyBQb29sIChSZWFkaW5nICYgRGlzdHJpY3QgQUEpIiwKICAgICAgInNsdWciOiAiY2FsbG93LXBvb2wtcmVhZGluZy1kaXN0cmljdC1hYSIsCiAgICAgICJwb3N0X3R5cGUiOiAiZ2RfcGxhY2UiLAogICAgICAicG9zdF9zdGF0dXMiOiAicHVibGlzaCIsCiAgICAgICJ1cmwiOiAiaHR0cHM6Ly9ldmVyeXRoaW5nY2FycC5jby51ay9wbGFjZXMvY2FsbG93LXBvb2wtcmVhZGluZy1kaXN0cmljdC1hYS8iLAogICAgICAiZmllbGRzIjogewogICAgICAgICJrZXlfcnVsZXMiOiB7CiAgICAgICAgICAib2xkIjogIiIsCiAgICAgICAgICAibmV3IjogIk9uZSByb2QgYW5kIGZsb2F0IGZpc2hpbmcgb25seS4gRmlzaCBmcm9tIHBsYXRmb3JtcyBvbmx5IGFuZCBmb2xsb3cgdGhlIG9uLXNpdGUgcnVsZXMuIEd1ZXN0IHRpY2tldHMgb25seTsgbm8gZGF5IHRpY2tldHMuIgogICAgICAgIH0KICAgICAgfQogICAgfSwKICAgIHsKICAgICAgImlkIjogMTM0NiwKICAgICAgInRpdGxlIjogIkxvd2VyIExsaXcgUmVzZXJ2b2lyIOKAkyBTb3V0aCBXYWxlcyBGaXNoaW5nIFNvY2lldHkiLAogICAgICAic2x1ZyI6ICJsb3dlci1sbGl3LXJlc2Vydm9pci1zb3V0aC13YWxlcy1maXNoaW5nLXNvY2lldHkiLAogICAgICAicG9zdF90eXBlIjogImdkX3BsYWNlIiwKICAgICAgInBvc3Rfc3RhdHVzIjogInB1Ymxpc2giLAogICAgICAidXJsIjogImh0dHBzOi8vZXZlcnl0aGluZ2NhcnAuY28udWsvcGxhY2VzL2xvd2VyLWxsaXctcmVzZXJ2b2lyLXNvdXRoLXdhbGVzLWZpc2hpbmctc29jaWV0eS8iLAogICAgICAiZmllbGRzIjogewogICAgICAgICJwYXJraW5nIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogInllcyIKICAgICAgICB9LAogICAgICAgICJsb2NhdGlvbl9ub3RlcyI6IHsKICAgICAgICAgICJvbGQiOiBudWxsLAogICAgICAgICAgIm5ldyI6ICJGcm9tIGp1bmN0aW9uNDYgb2YgdGhlIE00LCBoZWFkIG5vcnRoIHRvd2FyZHMgRmVsaW5kcmUgYW5kIGZvbGxvdyBzaWducyB0byB0aGUgcmVzZXJ2b2lyLiBPbi1zaXRlIHBhcmtpbmcgaXMgcGF5LWFuZC1kaXNwbGF5IGF0IHRoZSBjYWZlLiIKICAgICAgICB9CiAgICAgIH0KICAgIH0sCiAgICB7CiAgICAgICJpZCI6IDEzNDcsCiAgICAgICJ0aXRsZSI6ICJMdXhlIExha2VzIiwKICAgICAgInNsdWciOiAibHV4ZS1sYWtlcyIsCiAgICAgICJwb3N0X3R5cGUiOiAiZ2RfcGxhY2UiLAogICAgICAicG9zdF9zdGF0dXMiOiAicHVibGlzaCIsCiAgICAgICJ1cmwiOiAiaHR0cHM6Ly9ldmVyeXRoaW5nY2FycC5jby51ay9wbGFjZXMvbHV4ZS1sYWtlcy8iLAogICAgICAiZmllbGRzIjogewogICAgICAgICJtYXhfcm9kcyI6IHsKICAgICAgICAgICJvbGQiOiBudWxsLAogICAgICAgICAgIm5ldyI6ICIyIgogICAgICAgIH0sCiAgICAgICAgInRvaWxldHMiOiB7CiAgICAgICAgICAib2xkIjogbnVsbCwKICAgICAgICAgICJuZXciOiAieWVzIgogICAgICAgIH0sCiAgICAgICAgInBhcmtpbmciOiB7CiAgICAgICAgICAib2xkIjogbnVsbCwKICAgICAgICAgICJuZXciOiAieWVzIgogICAgICAgIH0sCiAgICAgICAgImxvY2F0aW9uX25vdGVzIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogIlBhcmsgaW4gdGhlIGNhciBwYXJrIG9uIHRoZSBsZWZ0IGluc2lkZSB0aGUgZ2F0ZXMsIHRoZW4gY2Fycnkgb3IgYmFycm93IHRhY2tsZSBhbG9uZyB0aGUgcGF0aCBlbnRlcmluZyB0aGUgbGFrZSBhdCBzd2ltOC4gRG8gbm90IHdhbGsgcGFzdCB0aGUgQ293IFNoZWQgY290dGFnZS4gRG8gbm90IGVudGVyIG9yIGxlYXZlIGJ5IGNhciBhZnRlcjlwbSBleGNlcHQgaW4gYW4gZW1lcmdlbmN5LiIKICAgICAgICB9LAogICAgICAgICJrZXlfcnVsZXMiOiB7CiAgICAgICAgICAib2xkIjogbnVsbCwKICAgICAgICAgICJuZXciOiAiTWF4aW11bSB0d28gcm9kcyBwZXIgYW5nbGVyLiBPbmx5IGJhaXQgYm91Z2h0IGZyb20gTHV4ZSBMYWtlcyBtYXkgYmUgdXNlZC4gVXNlIHRoZSBzdXBwbGllZCBsYW5kaW5nIG5ldHMsIGNyYWRsZXMsIHdlaWdoIHNsaW5ncyBhbmQgYnVja2V0czsgZG8gbm90IGJyaW5nIG5ldHMsIHJldGFpbmVycy9zbGluZ3MsIG1hdHMgb3Igd2FkZXJzLiBCcmluZyBhIHBlcnNvbmFsIGNhcnAtY2FyZSBraXQ7IHNoYXJpbmcgaXMgbm90IGFsbG93ZWQuIE5vIGd1ZXN0cyBvciBwZXRzLiBVbmRlcjE4cyBtYXkgb25seSBmaXNoIGEgZGVzaWduYXRlZCBkb3VibGUgc3dpbSB3aXRoIGEgcmVzcG9uc2libGUgYWR1bHQsIGFuZCBtdXN0IGJlIGF0IGxlYXN0MTQuIFJlYWQgYWxsIG9mZmljaWFsIHJ1bGVzIGJlZm9yZSBib29raW5nLiIKICAgICAgICB9CiAgICAgIH0KICAgIH0sCiAgICB7CiAgICAgICJpZCI6IDEzNDgsCiAgICAgICJ0aXRsZSI6ICJNb2VsIFkgR2FydGggUG9vbHMiLAogICAgICAic2x1ZyI6ICJtb2VsLXktZ2FydGgtcG9vbHMiLAogICAgICAicG9zdF90eXBlIjogImdkX3BsYWNlIiwKICAgICAgInBvc3Rfc3RhdHVzIjogInB1Ymxpc2giLAogICAgICAidXJsIjogImh0dHBzOi8vZXZlcnl0aGluZ2NhcnAuY28udWsvcGxhY2VzL21vZWwteS1nYXJ0aC1wb29scy8iLAogICAgICAiZmllbGRzIjogewogICAgICAgICJtZW1iZXJzaGlwX25vdGVzIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogIk1lbWJlcnMgb25seTsgbm8gZGF5IHRpY2tldHMgYXQgTW9lbCBZIEdhcnRoIFBvb2xzLiBBIGtleSBpcyByZXF1aXJlZCBmb3IgYWNjZXNzOyBrZXlzIGFyZSBzdXBwbGllZCB3aXRoIGZ1bGwgYW5kIGNvbmNlc3Npb25hcnkgbWVtYmVyc2hpcHMuIgogICAgICAgIH0sCiAgICAgICAgImxvY2F0aW9uX25vdGVzIjogewogICAgICAgICAgIm9sZCI6IG51bGwsCiAgICAgICAgICAibmV3IjogIlVzZSBvbmx5IHRoZSBwb29scycgZGVzaWduYXRlZCBjYXIgcGFya3MsIG5vdCB0aGUgbGF5YnkuIFRoZSBsYW5lIGZyb20gdGhlIGxheWJ5IGlzIHByaXZhdGU6IG5vIGFjY2VzcyBvbiBmb290IG9yIGJ5IHZlaGljbGUuIERvIG5vdCBlbnRlciBzdXJyb3VuZGluZyB3b29kbGFuZC4gS2VlcCB0aGUgZ2F0ZSBjbG9zZWQgd2hpbGUgZmlzaGluZyBhbmQgd2hlbiBsZWF2aW5nLiBBIG1lbWJlcnNoaXAga2V5IGlzIHJlcXVpcmVkIGZvciBhY2Nlc3MuIgogICAgICAgIH0sCiAgICAgICAgImtleV9ydWxlcyI6IHsKICAgICAgICAgICJvbGQiOiBudWxsLAogICAgICAgICAgIm5ldyI6ICJSZWFkIHRoZSBub3RpY2Vib2FyZCBiZWZvcmUgZmlzaGluZy4gQmFyYmxlc3MgaG9va3Mgb25seSwgbWF4aW11bSBzaXplMTIuIEZlZWRlcnMgYW5kIGJvbWJzIG11c3QgYmUgZnJlZS1ydW5uaW5nLiBVc2UgYSBsYW5kaW5nIG5ldC4gTm8ga2VlcG5ldHMgZXhjZXB0IG9mZmljaWFsIGNvbXBldGl0aW9ucy4gTm8gdGlnZXIgbnV0cywgYm9pbGllcyBvciBmbG9hdGluZyBiYWl0cy4gR3JvdW5kYmFpdCBsaW1pdDFrZyBwZXIgcGVyc29uLiBSZXR1cm4gYWxsIGZpc2guIE5vIGFsY29ob2wgb3IgZHJ1Z3MuIEtlZXAgdGhlIGdhdGUgbG9ja2VkLiIKICAgICAgICB9CiAgICAgIH0KICAgIH0KICBdLAogICJyZXZpZXdfc3RhdHVzIjogIlNJTVBMRV9BRERJVElPTlNfdDI1Mjd1OyBUSEVNRV9RQV9OT1RfUkVMRUFTRUQ7IE5PVF9ERVBMT1lFRCIsCiAgInRoZW1lX1FBX3JlbGVhc2VkIjogZmFsc2UsCiAgInNuYXBzaG90X29sZF92YWx1ZXNfR01UIjogIjIwMjYtMTEtMDhUMTM6Mzg6MDBaIiwKICAibGl2ZV9jb25mbGljdF9wb2xpY3kiOiAiQ2FwdHVyZSBjb21wYXJlcyB0aGVzZSBzbmFwc2hvdCBvbGQgdmFsdWVzIHRvIGxpdmUgcm93cy4gQSBkaWZmZXJlbmNlIHNraXBzIHRoZSB2ZW51ZS4gT2xkIHZhbHVlcyBhcmUgbm90IHJlYmFzZWQuIgp9Cg==';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store, private');
$token = (string)($_SERVER['HTTP_X_EC_TOKEN'] ?? '');
if (!hash_equals(TOKEN_SHA, hash('sha256', $token))) { http_response_code(404); exit; }
unset($token);
$host=strtolower((string)($_SERVER['HTTP_HOST']??''));
if(!preg_match('/^everythingcarp\.co\.uk(?::443)?$/D',$host)) { http_response_code(409); exit; }

$step = (string)($_POST['step'] ?? $_GET['step'] ?? 'check');
if ($step === 'cleanup') {
    header('Content-Type: application/json');
    $op=function_exists('opcache_invalidate')?opcache_invalidate(__FILE__,true):null;$ok=unlink(__FILE__);clearstatcache(true,__FILE__);echo json_encode(['runner_deleted'=>$ok,'file_absent'=>!file_exists(__FILE__),'opcache_invalidation'=>$op,'must_verify_http404_and_host_file_absence'=>true,'private_audit_and_full_backups_retained'=>true]); exit;
}
if (time() > EXPIRES) { http_response_code(404); exit; }
header('Content-Type: application/json; charset=utf-8');
$raw = base64_decode(PAYLOAD_B64, true);
if ($raw === false || !hash_equals(PAYLOAD_SHA, hash('sha256', $raw))) { http_response_code(409); exit; }
$M = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
if (count($M['venues']) !== 9 || array_sum(array_map(function($v){return count($v['fields']);}, $M['venues'])) !== 21) { http_response_code(409); exit; }
$seen=[];foreach ($M['venues'] as $v) {
    if(!is_int($v['id'])||$v['id']<1||isset($seen[$v['id']])){http_response_code(409);exit;}$seen[$v['id']]=true;
    if (in_array($v['id'], PROTECTED_IDS, true) || in_array($v['id'], $M['excluded_ids'], true)) { http_response_code(409); exit; }
    foreach ($v['fields'] as $f=>$x) {
        if (!in_array($f, REVIEWED_FIELDS, true) || !is_array($x) || !array_key_exists('old',$x) || !array_key_exists('new',$x) || (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null) || ($x['old']!==null && $x['old']!=='') || !is_string($x['new']) || $x['new']==='') { http_response_code(409); exit; }
    }
}
$doc=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));$install=realpath(__DIR__);
if(EXPECTED_ABSPATH===''||EXPECTED_DOCROOT===''||EXPECTED_INSTALL_SHA256===''||EXTERNAL_PRIVATE_BASE===''||!$doc||!$install||$doc!==EXPECTED_DOCROOT||$install!==EXPECTED_ABSPATH||!is_file(__DIR__.'/wp-load.php')||!hash_equals(EXPECTED_INSTALL_SHA256,hash_file('sha256',__DIR__.'/wp-load.php'))) { http_response_code(409); exit; }
if (!defined('DISABLE_WP_CRON')) define('DISABLE_WP_CRON', true);
$_COOKIE['ukfd_own']='1'; $_SERVER['HTTP_X_UKFD_CHECK']='1';
$_SERVER['HTTP_USER_AGENT']='EverythingCarpOfficialReview/1.0 (automated guarded data release)';
require __DIR__.'/wp-load.php';
global $wpdb;
$wpdb->suppress_errors(true);
$T = $wpdb->prefix.'geodir_gd_place_detail';
if (!in_array(strtolower((string)parse_url(home_url('/'),PHP_URL_HOST)),['everythingcarp.co.uk'],true)) { http_response_code(409); exit; }
$store = rtrim(EXTERNAL_PRIVATE_BASE,'/').'/enrichment-m5-'.substr(PAYLOAD_SHA,0,12);
if(!defined('ABSPATH')||realpath(ABSPATH)!==EXPECTED_ABSPATH) { http_response_code(409); exit; }
function out($x): void { echo json_encode($x, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); exit; }
function query_ok(string $sql) { global $wpdb; $r=$wpdb->query($sql); if ($r===false) throw new RuntimeException('Database operation failed; stop and review private audit.'); return $r; }
function safe_external_directory(string $p): string {
    $doc=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));$abs=defined('ABSPATH')?realpath(ABSPATH):false;
    if(!$doc||!$abs||$doc!==EXPECTED_DOCROOT||$abs!==EXPECTED_ABSPATH||$p===''||$p[0]!=='/'||strpos($p,"\0")!==false||preg_match('#(?:^|/)\.\.?(?:/|$)#',$p))throw new RuntimeException('Unvalidated host/private layout.');
    $p=rtrim($p,'/');$walk='';foreach(explode('/',ltrim($p,'/'))as $part){if($part==='')throw new RuntimeException('Noncanonical private path.');$walk.='/'.$part;if(is_link($walk))throw new RuntimeException('Private path symlink rejected.');}
    $real=realpath($p);if(!$real||$real!==$p||!is_dir($p))throw new RuntimeException('Private base must preexist at its validated canonical realpath.');
    foreach([$doc,$abs]as $root)if($real===$root||strpos($real.'/',rtrim($root,'/').'/')===0)throw new RuntimeException('Private path is inside actual document root/ABSPATH.');
    if((fileperms($p)&0077)!==0||!is_writable($p))throw new RuntimeException('Private directory must be0700 and writable.');return $real;
}
function private_store(): string {
    global $store;$base=safe_external_directory(EXTERNAL_PRIVATE_BASE);
    $expected=$base.'/enrichment-m5-'.substr(PAYLOAD_SHA,0,12);if($store!==$expected||is_link($store))throw new RuntimeException('Private job path mismatch/symlink.');
    if(!is_dir($store)&&!@mkdir($store,0700,false))throw new RuntimeException('Cannot create private job directory.');
    $real=safe_external_directory($store);if($real!==$expected)throw new RuntimeException('Private job path escaped.');return $real;
}

function save_private(string $name, array $data): array {
    $f=private_store().'/'.$name; $s=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
    $h=@fopen($f,'x'); if (!$h) throw new RuntimeException('Refusing audit overwrite.');
    try{if(!chmod($f,0600))throw new RuntimeException('Cannot secure audit mode.');$n=fwrite($h,$s);if($n!==strlen($s)||!fflush($h)||!function_exists('fsync')||!fsync($h))throw new RuntimeException('Incomplete/non-durable private audit; stop and reconcile phase.');}finally{fclose($h);}
    return ['file'=>$name,'sha256'=>hash('sha256',$s)];
}
function read_row(string $sql) { global $wpdb; $r=$wpdb->get_row($sql,ARRAY_A); if($wpdb->last_error)throw new RuntimeException('Raw identity/value read failed.'); return $r; }
function read_rows(string $sql): array { global $wpdb; $r=$wpdb->get_results($sql,ARRAY_A); if($wpdb->last_error)throw new RuntimeException('Raw state/schema read failed.'); return $r ?: []; }
function schema(): array {
    global $wpdb,$T; $rows=read_rows("SHOW FULL COLUMNS FROM `{$T}`");
    if (!$rows) throw new RuntimeException('Detail schema unavailable.');
    $s=[]; foreach($rows as $r) $s[$r['Field']]=$r; return $s;
}
function exact($a,$b): bool { return $a===null ? $b===null : ($b!==null && (string)$a===(string)$b); }
function storage_value($x,string $type) {
    if ($x===null) return null; $x=(string)$x;
    if (preg_match('/^(?:decimal|numeric)\(\d+,(\d+)\)/i',$type,$m)) {
        if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/D',$x,$n)) throw new RuntimeException('Invalid decimal candidate.');
        $scale=(int)$m[1];$frac=$n[3]??'';
        if(strlen($frac)>$scale && trim(substr($frac,$scale),'0')!=='') throw new RuntimeException('Candidate would round in storage.');
        $whole=ltrim($n[2],'0');if($whole==='')$whole='0';
        return $n[1].$whole.($scale ? '.'.str_pad(substr($frac,0,$scale),$scale,'0') : '');
    }
    if(preg_match('/^(?:tinyint|smallint|mediumint|int|bigint)\b/i',$type)) {
        if(!preg_match('/^-?\d+$/D',$x))throw new RuntimeException('Invalid integer candidate.');
        $neg=strpos($x,'-')===0;$z=ltrim(ltrim($x,'-'),'0');return ($neg&&$z!==''?'-':'').($z===''?'0':$z);
    }
    return $x;
}
function protected_hash(bool $lock=false): array {
    global $wpdb,$T;$suffix=$lock?' FOR UPDATE':'';$out=[];foreach(PROTECTED_IDS as $id){$x=[read_row("SELECT * FROM {$wpdb->posts} WHERE ID={$id}".$suffix),read_row("SELECT * FROM `{$T}` WHERE post_id={$id}".$suffix),read_rows("SELECT * FROM {$wpdb->postmeta} WHERE post_id={$id} ORDER BY meta_id".$suffix)];$out[$id]=hash('sha256',json_encode($x,JSON_THROW_ON_ERROR));}return $out;
}
function protected_noindex_hash(bool $lock=false): string {
    global $wpdb;$suffix=$lock?' FOR UPDATE':'';$ids=implode(',',PROTECTED_IDS);$x=read_rows("SELECT post_id,meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id IN ({$ids}) AND meta_key IN ('_yoast_wpseo_meta-robots-noindex','_yoast_wpseo_meta-robots-nofollow') ORDER BY post_id,meta_key,meta_id".$suffix);return hash('sha256',json_encode($x,JSON_THROW_ON_ERROR));
}
function target_object_guard(): void {
    global $wpdb,$T;$p=$wpdb->posts;
    $db=$wpdb->get_var('SELECT DATABASE()');$visible=false;foreach(read_rows('SHOW GRANTS FOR CURRENT_USER()')as $grant)foreach($grant as $g){if(preg_match('/^GRANT (.+) ON (.+) TO /i',$g,$m)&&in_array($m[2],['*.*','`'.$db.'`.*'],true)&&(strpos($m[1],'ALL PRIVILEGES')!==false||preg_match('/(?:^|, )TRIGGER(?:, |$)/',$m[1])))$visible=true;}if(!$visible)throw new RuntimeException('Cannot establish target-trigger visibility; independent hosting assessment required.');
    $tr=read_rows($wpdb->prepare("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_MANIPULATION='UPDATE' AND EVENT_OBJECT_TABLE IN (%s,%s)",$p,$T));if($tr)throw new RuntimeException('Target UPDATE trigger: no backup/apply via this utility.');
    $refs=read_rows($wpdb->prepare("SELECT k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON k.CONSTRAINT_SCHEMA=r.CONSTRAINT_SCHEMA AND k.CONSTRAINT_NAME=r.CONSTRAINT_NAME AND k.TABLE_NAME=r.TABLE_NAME WHERE k.REFERENCED_TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME IN (%s,%s) AND r.UPDATE_RULE IN ('CASCADE','SET NULL')",$p,$T));foreach($refs as $r)if(in_array($r['REFERENCED_COLUMN_NAME'],REVIEWED_FIELDS,true))throw new RuntimeException('Target reviewed-column FK update side effect.');
    foreach([$p,$T]as $table)foreach(read_rows("SHOW FULL COLUMNS FROM `{$table}`")as $r)if(stripos($r['Extra']??'','GENERATED')!==false||stripos($r['Extra']??'','on update')!==false)throw new RuntimeException('Target generated/automatic-update column requires separate assessment.');
}

function robots_hash(bool $lock=false): string {
    global $wpdb,$M; $suffix=$lock?' FOR UPDATE':'';$ids=implode(',',array_map(function($v){return (int)$v['id'];},$M['venues']));
    $meta=read_rows("SELECT post_id,meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id IN ({$ids}) AND meta_key IN ('_yoast_wpseo_meta-robots-noindex','_yoast_wpseo_meta-robots-nofollow') ORDER BY post_id,meta_key,meta_id".$suffix);
    $opts=read_rows("SELECT option_name,option_value FROM {$wpdb->options} WHERE option_name IN ('ukfd_sm_exclude','ukfd_thin_noindex_ids') ORDER BY option_name".$suffix);
    return hash('sha256',json_encode([$meta,$opts],JSON_THROW_ON_ERROR));
}
function plan(bool $lock=false): array {
    global $wpdb,$T,$M; $s=schema();$out=[];$suffix=$lock?' FOR UPDATE':'';
    foreach($M['venues'] as $v) {
        $id=(int)$v['id'];$p=read_row($wpdb->prepare("SELECT ID,post_title,post_name,post_type,post_status,post_content FROM {$wpdb->posts} WHERE ID=%d".$suffix,$id));
        $r=['id'=>$id,'status'=>'IDENTITY_CONFLICT_SKIP','identity'=>$p?array_diff_key($p,['post_content'=>true]):null,'fields'=>[]];
        if (!$p || !exact($p['post_title'],$v['title']) || !exact($p['post_name'],$v['slug']) || $p['post_type']!==$v['post_type'] || $p['post_status']!==$v['post_status']) {$out[]=$r;continue;}
        $cols=array_values(array_filter(array_keys($v['fields']),function($f){return $f!=='post_content';}));
        foreach($cols as $c)if(!isset($s[$c]))throw new RuntimeException('Allowlisted column absent: '.$c);
        $select=implode(',',array_map(function($c){return '`'.$c.'`';},$cols));
        $d=read_row($wpdb->prepare('SELECT post_id'.($select?', '.$select:'')." FROM `{$T}` WHERE post_id=%d".$suffix,$id));
        if(!$d){$out[]=$r;continue;} $bad=false;$pending=0;
        foreach($v['fields'] as $f=>$x) {
            $cur=$f==='post_content'?$p[$f]:$d[$f];$new=storage_value($x['new'],$f==='post_content'?'longtext':$s[$f]['Type']);
            $st=exact($cur,$new)?'ALREADY_CANDIDATE':(exact($cur,$x['old'])?'MATCH_ORIGINAL_OLD':'CURRENT_VALUE_CONFLICT_SKIP');
            if($st==='CURRENT_VALUE_CONFLICT_SKIP')$bad=true;if($st==='MATCH_ORIGINAL_OLD')$pending++;
            $r['fields'][$f]=['status'=>$st,'raw_current'=>$cur,'original_guard'=>$x['old'],'candidate'=>$x['new'],'candidate_storage'=>$new];
        }
        $r['status']=$bad?'VENUE_CONFLICT_SKIP':($pending?'ELIGIBLE':'ALREADY_CANDIDATE');$out[]=$r;
    } return $out;
}
function capture(bool $lock=false): array {
    version_pins();
    global $M;return ['manifest_sha256'=>PAYLOAD_SHA,'source_candidate_sha256'=>$M['candidate_manifest_sha256'],'captured_GMT'=>gmdate('c'),'theme_version'=>wp_get_theme()->get('Version'),'protected_state_hashes'=>protected_hash($lock),'protected_noindex_sha256'=>protected_noindex_hash($lock),'robots_sha256'=>robots_hash($lock),'plan'=>plan($lock)];
}
function summary(array $p): array { $r=[];foreach($p as $v)$r[$v['status']]=($r[$v['status']]??0)+1;return $r; }
function verified_backup(array $r): void {
    $b=$r['full_backup_server_file']??'';safe_external_directory(dirname($b));if(is_link($b)||realpath($b)!==$b||strpos($b,rtrim(EXTERNAL_PRIVATE_BASE,'/').'/')!==0)throw new RuntimeException('Backup outside validated private base/symlink.');$created=strtotime((string)($r['backup_created_GMT']??''));
    if(!is_file($b)||!preg_match('/\.sql\.gz$/D',$b)||filesize($b)<1024||strpos((string)realpath($b),realpath(__DIR__).'/')===0||time()-filemtime($b)>7200||!$created||time()-$created>7200||$created-time()>60||($r['full_backup_PC_sha256']??'')!==hash_file('sha256',$b)||empty($r['full_backup_PC_location']))throw new RuntimeException('Fresh private full backup + actual matching PC hash receipt required.');
    $f=fopen($b,'rb');$magic=fread($f,3);fseek($f,-8,SEEK_END);$trailer=fread($f,8);fclose($f);
    if($magic!=="\x1f\x8b\x08"||strlen($trailer)!==8)throw new RuntimeException('Backup is not a valid gzip container.');
    $g=gzopen($b,'rb');if(!$g)throw new RuntimeException('Cannot open backup gzip.');$crc=hash_init('crc32b');$bytes=0;$head='';$tail='';
    while(!gzeof($g)){$chunk=gzread($g,131072);if($chunk===false){gzclose($g);throw new RuntimeException('Backup decompression failed.');}if($chunk==='')break;$bytes+=strlen($chunk);hash_update($crc,$chunk);if(strlen($head)<512)$head.=substr($chunk,0,512-strlen($head));$tail=substr($tail.$chunk,-4096);}
    gzclose($g);$check=unpack('Vcrc/Visize',$trailer);
    if(hash_final($crc)!==sprintf('%08x',$check['crc'])||$bytes%4294967296!==$check['isize'])throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
    if(strpos($head,'-- EC FULL LIVE DB BACKUP ')!==0 && strpos($head,'-- everythingcarp.co.uk live DB ')!==0)throw new RuntimeException('Backup SQL header missing.');
    $complete=preg_match('/\n-- EC_FULL_BACKUP_COMPLETE tables=(\d+) rows=(\d+)\s*$/D',$tail,$m);
    if(!$complete)throw new RuntimeException('Backup SQL completion marker missing.');
    if($complete&&((int)$m[1]<1||(int)$m[1]!==($r['full_backup_table_count']??0)))throw new RuntimeException('Backup table-count receipt mismatch.');
}

function full_backup_fixture_testable(): array {
    global $wpdb;target_object_guard();
    $triggers=read_rows('SHOW TRIGGERS');
    $tables=read_rows('SHOW FULL TABLES');$names=[];
    foreach($tables as $r){$v=array_values($r);if(($v[1]??'')!=='BASE TABLE')throw new RuntimeException('Use sanctioned full hosting export for views/non-base objects.');$names[]=$v[0];}
    sort($names,SORT_STRING);if(!$names)throw new RuntimeException('No database tables found.');
    foreach($names as $n){$engine=$wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$n));if($wpdb->last_error||strtolower((string)$engine)!=='innodb')throw new RuntimeException('Use consistent full hosting export for non-InnoDB tables.');}
    foreach(['SHOW EVENTS','SHOW PROCEDURE STATUS WHERE Db=DATABASE()','SHOW FUNCTION STATUS WHERE Db=DATABASE()'] as $q)if(read_rows($q))throw new RuntimeException('Use sanctioned full hosting export including triggers/events/routines.');
    $name='full-live-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.sql.gz';$file=private_store().'/'.$name;$partial=$file.'.partial';
    $h=fopen($partial,'x');if(!$h)throw new RuntimeException('Cannot exclusively create backup.');fclose($h);chmod($partial,0600);$gz=gzopen($partial,'wb6');if(!$gz)throw new RuntimeException('Cannot create compressed backup.');
    $count=0;
    $write=function(string $s)use($gz):void{if(gzwrite($gz,$s)!==strlen($s))throw new RuntimeException('Incomplete backup write.');};
    try{
        query_ok('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');query_ok('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $write('-- EC FULL LIVE DB BACKUP '.gmdate('c')."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach($names as $n){
            $quoted='`'.str_replace('`','``',$n).'`';$create=read_row('SHOW CREATE TABLE '.$quoted);$values=array_values($create);if(!isset($values[1]))throw new RuntimeException('Missing complete table schema.');
            $write("\nDROP TABLE IF EXISTS {$quoted};\n".$values[1].";\n");
            $res=mysqli_query($wpdb->dbh,'SELECT * FROM '.$quoted,MYSQLI_USE_RESULT);if(!$res)throw new RuntimeException('Table stream read failed.');
            while($row=mysqli_fetch_row($res)){$parts=[];foreach($row as $x)$parts[]=$x===null?'NULL':"'".mysqli_real_escape_string($wpdb->dbh,$x)."'";$write('INSERT INTO '.$quoted.' VALUES ('.implode(',',$parts).");\n");$count++;}
            mysqli_free_result($res);if(mysqli_errno($wpdb->dbh))throw new RuntimeException('Table stream incomplete.');
        }
        foreach($triggers as $tr){$trName='`'.str_replace('`','``',$tr['Trigger']).'`';$row=read_row('SHOW CREATE TRIGGER '.$trName);$definition=$row['SQL Original Statement']??$row['Create Trigger']??null;if(!$definition)throw new RuntimeException('Unrelated trigger export unavailable; use full hosting export.');$write("DELIMITER ;;\n".$definition.";;\nDELIMITER ;\n");}
        $write("SET FOREIGN_KEY_CHECKS=1;\n-- EC_FULL_BACKUP_COMPLETE tables=".count($names).' rows='.$count."\n");query_ok('ROLLBACK');
        if(!gzclose($gz))throw new RuntimeException('Backup compression finalization failed.');$gz=null;
        if(!rename($partial,$file))throw new RuntimeException('Cannot finalize private backup.');
        $sha=hash_file('sha256',$file);$created=gmdate('c');verified_backup(['full_backup_server_file'=>$file,'backup_created_GMT'=>$created,'full_backup_PC_sha256'=>$sha,'full_backup_PC_location'=>'SERVER-INTEGRITY-CHECK-ONLY-NOT-PC-COPY','full_backup_table_count'=>count($names)]);
        return ['file'=>$name,'sha256'=>$sha,'compressed_bytes'=>filesize($file),'tables'=>count($names),'rows'=>$count,'backup_created_GMT'=>$created,'table_names_sha256'=>hash('sha256',json_encode($names,JSON_THROW_ON_ERROR)),'PC_copy_verified'=>false,'apply_allowed'=>false,'note'=>'All tables/schema/data plus unrelated triggers exported for supported InnoDB-only DB without views/events/routines. Parent must download, copy to approved PC and independently hash there. Unsupported objects require sanctioned full hosting export, never a partial backup.'];
    }catch(Throwable $e){$wpdb->query('ROLLBACK');if(is_resource($gz))gzclose($gz);if(is_file($partial))unlink($partial);throw $e;}
}

function operator_pc_evidence(array $r): void {
    $name=$r['pc_evidence_file']??'';$sha=$r['pc_evidence_sha256']??'';
    if(!preg_match('/^pc-evidence-[a-zA-Z0-9-]+\.json$/D',$name))throw new RuntimeException('Independent parent PC-tool evidence required, not booleans.');
    $f=private_store().'/'.$name;if(is_link($f)||!is_file($f)||!hash_equals($sha,hash_file('sha256',$f)))throw new RuntimeException('PC evidence file/hash invalid.');$e=json_decode(file_get_contents($f),true,512,JSON_THROW_ON_ERROR);
    foreach(['machine_id','native_tool_call_id','captured_GMT','backup_sha256','raw_output_file','raw_output_sha256']as $k)if(empty($e[$k]))throw new RuntimeException('Incomplete independent PC-tool record.');
    $time=strtotime($e['captured_GMT']);if(!$time||time()-$time>7200||$time-time()>60||$e['backup_sha256']!==($r['full_backup_PC_sha256']??''))throw new RuntimeException('PC record stale/hash mismatch.');
    if(!preg_match('/^pc-output-[a-zA-Z0-9-]+\.txt$/D',$e['raw_output_file']))throw new RuntimeException('Invalid PC raw output name.');$raw=private_store().'/'.$e['raw_output_file'];
    if(is_link($raw)||!is_file($raw)||!hash_equals($e['raw_output_sha256'],hash_file('sha256',$raw))||strpos(strtolower(file_get_contents($raw)),strtolower($e['backup_sha256']))===false)throw new RuntimeException('PC native result missing/hash mismatch.');
    // Consistency/record gate ONLY. Server cannot prove this is a real off-box tool call.
    // Parent must independently execute approved PC hash tool and validate its actual result.
}
function verify_committed_journal(): array {
    global $M;$name=(string)($_POST['journal_file']??'');$sha=(string)($_POST['journal_sha256']??'');
    if(!preg_match('/^committed-[a-zA-Z0-9-]+\.json$/D',$name))throw new RuntimeException('Committed journal required for verification.');$file=private_store().'/'.$name;
    if(is_link($file)||!is_file($file)||!hash_equals($sha,hash_file('sha256',$file)))throw new RuntimeException('Committed journal hash mismatch.');$j=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    if(($j['manifest_sha256']??'')!==PAYLOAD_SHA)throw new RuntimeException('Wrong committed manifest.');$current=capture();$by=[];foreach($current['plan']as $p)$by[$p['id']]=$p;
    $bad=[];$checked=0;foreach($j['updates']??[]as $x){$id=(int)$x['id'];$f=$x['field'];if(in_array($id,PROTECTED_IDS,true)||!in_array($f,REVIEWED_FIELDS,true)||!isset($by[$id]['fields'][$f]))throw new RuntimeException('Journal contains unapproved identity/field.');$row=$by[$id]['fields'][$f];
        if(!exact($x['new'],$row['candidate_storage']))throw new RuntimeException('Journal candidate differs from pinned manifest.');$checked++;if(!exact($row['raw_current'],$x['new'])||strpos($by[$id]['status'],'IDENTITY')!==false)$bad[]=['id'=>$id,'field'=>$f,'status'=>'CURRENT_VALUE_OR_IDENTITY_DRIFT'];}
    foreach(['protected_state_hashes','protected_noindex_sha256','robots_sha256']as $k)if(($j['after'][$k]??null)!==($current[$k]??null))$bad[]=['state'=>$k,'status'=>'POST_COMMIT_DRIFT_STOP'];
    return ['step'=>'verify','journal_reconciled'=>true,'journal_sha256'=>$sha,'expected_applied_fields'=>count($j['updates']??[]),'checked_applied_fields'=>$checked,'mismatches'=>$bad,'verified'=>count($bad)===0,'skipped_venues'=>$j['skips']??[],'claim_scope'=>'Only committed journal updates reconciled; not all candidate fields or deployment approval. No new baseline saved.'];
}

function receipt_capture(array $r): array {
    if(!isset($r['capture_file'],$r['capture_sha256'])||!preg_match('/^capture-[a-zA-Z0-9-]+\.json$/D',$r['capture_file']))throw new RuntimeException('Reviewed raw capture required.');
    $f=private_store().'/'.$r['capture_file'];if(is_link($f)||!is_file($f)||!hash_equals($r['capture_sha256'],hash_file('sha256',$f)))throw new RuntimeException('Reviewed capture checksum mismatch.');
    return json_decode(file_get_contents($f),true,512,JSON_THROW_ON_ERROR);
}
$phase='PRE_TRANSACTION';
try {
    safe_external_directory(EXTERNAL_PRIVATE_BASE);
    if($step==='backup') { if($_SERVER['REQUEST_METHOD']!=='POST'||($_POST['backup']??'')!=='1')out(['status'=>'BACKUP_NOT_STARTED','action'=>'After code/security review only: authenticated POST backup=1; supported complete InnoDB backup or stop for sanctioned hosting export. No DB mutation, no PC verification asserted.']);out(full_backup_fixture_testable()); }
    if($step==='download-capture') {
        $name=(string)($_POST['file']??$_GET['file']??'');
        if(!preg_match('/^capture-[a-zA-Z0-9-]+\.json$/D',$name))throw new RuntimeException('Invalid capture name.');
        $file=private_store().'/'.$name;if(is_link($file)||!is_file($file))throw new RuntimeException('Capture missing/symlink.');
        header('Content-Disposition: attachment; filename="'.$name.'"');readfile($file);exit;
    }
    if($step==='dryrun'){ $saved=receipt_capture(['capture_file'=>(string)($_POST['capture_file']??''),'capture_sha256'=>(string)($_POST['capture_sha256']??'')]);if(($saved['manifest_sha256']??'')!==PAYLOAD_SHA)throw new RuntimeException('Wrong saved capture manifest.');out(['step'=>'dryrun','replay'=>'EXACT_SAVED_CAPTURE_NO_NEW_BASELINE','captured_GMT'=>$saved['captured_GMT'],'counts'=>summary($saved['plan'])]);}
    if($step==='verify')out(verify_committed_journal());
    if(in_array($step,['check','capture'],true)) {
        query_ok('START TRANSACTION WITH CONSISTENT SNAPSHOT');$c=capture();query_ok('ROLLBACK');
        $saved=null;if($step==='capture')$saved=save_private('capture-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json',$c);
        out(['step'=>$step,'release_enabled'=>RELEASE_ENABLED,'expires_GMT'=>gmdate('c',EXPIRES),'manifest_sha256'=>PAYLOAD_SHA,'counts'=>summary($c['plan']),'raw_capture'=>$saved,'note'=>'Conflicts skip entire venue. NULL/empty and byte differences are NOT silently relaxed. No DB writes. Verify must be reconciled with an applied journal, public HTML/schema and mobile QA.']);
    }
    if($step==='apply') {
        if($_SERVER['REQUEST_METHOD']!=='POST'||($_POST['apply']??'')!=='1'||!RELEASE_ENABLED)throw new RuntimeException('NOT RELEASED: apply disabled pending explicit peer review and parent release.');
        $rf=private_store().'/release.json';if(is_link($rf)||!is_file($rf))throw new RuntimeException('Private release receipt missing.');$r=json_decode(file_get_contents($rf),true,512,JSON_THROW_ON_ERROR);
        if(($r['manifest_sha256']??'')!==PAYLOAD_SHA||!ec_simple_additions_gate($r)||($r['PC_copy_hash_verified']??false)!==true||($r['full_database_backup_attested']??false)!==true)throw new RuntimeException('Peer review/theme/off-box gates not released.');
        verified_backup($r);operator_pc_evidence($r);
        $reviewed=receipt_capture($r);if(($reviewed['manifest_sha256']??'')!==PAYLOAD_SHA||time()-strtotime($reviewed['captured_GMT'])>1800)throw new RuntimeException('Raw capture missing/stale.');
        $allowed=[];foreach($reviewed['plan'] as $p)if($p['status']==='ELIGIBLE')$allowed[$p['id']]=$p;
        foreach([$wpdb->posts,$T] as $table){$engine=$wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$table));if(strtolower((string)$engine)!=='innodb')throw new RuntimeException('All target tables must be transactional InnoDB.');}
        target_object_guard();query_ok('SET SESSION innodb_lock_wait_timeout=15');query_ok('START TRANSACTION');$phase='TRANSACTION_OPEN';$live=capture(true);target_object_guard();
        if($live['protected_state_hashes']!==$reviewed['protected_state_hashes']||$live['protected_noindex_sha256']!==$reviewed['protected_noindex_sha256'])throw new RuntimeException('Protected state changed since reviewed capture.');
        if($live['theme_version']!==($r['approved_theme_version']??'')||$live['theme_version']!==$reviewed['theme_version'])throw new RuntimeException('Theme changed since review.');
        $updates=[];$skips=[];
        foreach($live['plan'] as $p) {
            if($p['status']!=='ELIGIBLE'||!isset($allowed[$p['id']])){$skips[]=['id'=>$p['id'],'status'=>$p['status']];continue;}
            $consistent=true;
            foreach($p['fields'] as $f=>$x)if($x['status']==='MATCH_ORIGINAL_OLD'&&(!isset($allowed[$p['id']]['fields'][$f])||!exact($x['raw_current'],$allowed[$p['id']]['fields'][$f]['raw_current'])))$consistent=false;
            if(!$consistent){$skips[]=['id'=>$p['id'],'status'=>'CHANGED_SINCE_CAPTURE_SKIP'];continue;}
            foreach($p['fields'] as $f=>$x)if($x['status']==='MATCH_ORIGINAL_OLD')$updates[]=['id'=>$p['id'],'field'=>$f,'old'=>$x['raw_current'],'new'=>$x['candidate_storage']];
        }
        $journal=save_private('pending-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json',['manifest_sha256'=>PAYLOAD_SHA,'before'=>$live,'updates'=>$updates,'skips'=>$skips]);
        foreach($updates as $x) {
            if(in_array((int)$x['id'],PROTECTED_IDS,true)||!in_array($x['field'],REVIEWED_FIELDS,true))throw new RuntimeException('Hard protected ID/field veto at write boundary.');
            $f=$x['field'];$table=$f==='post_content'?$wpdb->posts:$T;$pk=$f==='post_content'?'ID':'post_id';
            $set=$x['new']===null?'NULL':$wpdb->prepare('%s',$x['new']);$where=$x['old']===null?"`{$f}` IS NULL":$wpdb->prepare("BINARY `{$f}` <=> BINARY %s",$x['old']);
            $n=query_ok("UPDATE `{$table}` SET `{$f}`={$set} WHERE `{$pk}`=".(int)$x['id']." AND {$where}");if($n!==1)throw new RuntimeException('CAS row-count failure; roll back entire transaction.');
        }
        $after=capture(true);$by=[];foreach($after['plan'] as $p)$by[$p['id']]=$p;
        foreach($updates as $x)if(!exact($by[$x['id']]['fields'][$x['field']]['raw_current'],$x['new']))throw new RuntimeException('Candidate verification failed; roll back entire transaction.');
        if($live['protected_state_hashes']!==$after['protected_state_hashes']||$live['protected_noindex_sha256']!==$after['protected_noindex_sha256']||$live['robots_sha256']!==$after['robots_sha256'])throw new RuntimeException('Protected/noindex state drift; roll back entire transaction.');
        $phase='COMMIT_ATTEMPTED';query_ok('COMMIT');$phase='COMMITTED'; // An ambiguous network failure here requires manual raw verification; NEVER auto retry.
        $done=save_private('committed-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json',['manifest_sha256'=>PAYLOAD_SHA,'before_journal'=>$journal,'updates'=>$updates,'skips'=>$skips,'after'=>$after]);
        $ids=array_values(array_unique(array_column($updates,'id')));

        out(['committed_fields'=>count($updates),'changed_ids'=>$ids,'skipped'=>$skips,'private_journal'=>$done,'cache'=>'No automatic WP/plugin hooks or cache writes. Parent must execute separately reviewed targeted URL/object/filter cache plan after commit.']);
    }
    out(['error'=>'Unsupported step; no action.']);
} catch(Throwable $e) {
    $wpdb->query('ROLLBACK');http_response_code(409);
    out(['error'=>$e->getMessage(),'request_step'=>$step,'rollback_claim_scope'=>'Current request only; never a claim that prior committed updates rolled back.','private_pending_journal'=>$journal??null,'private_committed_journal'=>$done??null,'phase'=>$phase,'commit_status'=>in_array($phase,['COMMIT_ATTEMPTED','COMMITTED'],true)?'UNCERTAIN_REQUIRES_JOURNAL_RAW_RECONCILIATION':'NOT_COMMITTED_ROLLED_BACK','must_verify_before_retry'=>in_array($phase,['COMMIT_ATTEMPTED','COMMITTED'],true),'action'=>'STOP. Before COMMIT all DB writes are transactionally rolled back. If COMMIT/connection or post-commit audit failed, status may be uncertain: inspect private pending audit + raw fields, never blindly retry or restore full DB.']);
}

function ec_simple_additions_gate(array $r): bool {
    if (($r['theme_QA_released'] ?? false) === true) {
        return false;
    }
    if (!empty($r['peer_review_id'])) {
        return false;
    }
    $w = $r['owner_simple_additions'] ?? null;
    if (!is_array($w)) {
        return false;
    }
    foreach (array('reference', 'date', 'payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') {
            return false;
        }
    }
    $notes = $w['research_references'] ?? null;
    if (!is_array($notes) || !in_array('t2525u', $notes, true) || !in_array('t2526u', $notes, true)) {
        return false;
    }
    return $w['reference'] === 't2527u'
        && $w['date'] === '2026-11-08T15:28:00Z'
        && $w['scope'] === 'simple-additions-only'
        && hash_equals(PAYLOAD_SHA, $w['payload_sha256']);
}
