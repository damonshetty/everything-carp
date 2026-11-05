# Badge URL - to restore when for-venues goes live (1.6.68, 5 Nov 2026)
- While ukfd_for_venues_live is off, /for-venues/ and everything under it returns 404 (inc/venue-growth.php, ukfd_fv_path_req).
- Reason: on live, /for-venues/badge/ was 301-redirecting to Badgers Wood (WordPress guessed "badge" as a venue slug).
- Badge generator code is kept, not deleted.
- TODO before switching sign-ups on: move the badge to a URL that cannot clash with a venue slug
  (e.g. /for-venues/?fv=badge or a dedicated /venue-badge/ page), then re-test that it does not redirect to a venue.
