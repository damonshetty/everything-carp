# Filters settings page (for Daniel and Damon)
Theme 1.5.72. WordPress admin > **Settings > Filters** (admins only).

## What you can change there (no code deploy needed)
- **Rename** any filter label or section heading (Species, Ticket type, Venue type, Water type, Facilities, Places to stay on site) and the yes/no filters (Night fishing, Matches & comps, Places to stay, £10 or less day ticket, Specimen waters, Book online).
- **Hide / show** a whole section, a yes/no filter, or a single option (e.g. Trout). Tick **Hidden** and Save; untick and Save to bring it back.
- **Reorder** options: lower Order numbers come first (10, 20, 30 ...).
- **Add a species**: type it in "Add a species" (3+ letters) and Save. It matches venues whose Species field contains that word (e.g. "Ide" matches "Carp; Ide; Roach"). The Venues column shows how many match; 0 means no venue lists it yet. Untick **Keep** and Save to remove one you added.
- **Reset to defaults** puts everything back to the original labels and order, with Trout hidden.

Saving clears the site's cached counts (same as saving a venue), so changes show straight away.

## What it does NOT change
- **Which venues a filter matches** (night fishing rules, what counts as a day ticket, £10 or less, specimen, Book online's checked booking-link list, facility fields). Those are in the theme code: ask for a code change.
- **Stored values** (the grey `walk_up`, `prebook`, `carp`, `trout` codes). Labels are display only, so renaming "Walk-up" is safe. Never rename the stored values on venues.
- **Venue data.** Hiding Trout does not delete or hide any venue. Trout venues stay listed in all results, keep their pages, and old links like `/places/?species=trout` still work.

## Trout (default)
- Hidden at launch: **Species > Trout** and **Venue type > Trout fishery** are not offered in the filter panel or as smart-search filters (typing "trout" still finds trout venues as a normal keyword search).
- To show them again: Settings > Filters, untick Hidden on those two rows, Save.
- Not covered by this page (still visible): the **Trout** link in the main menu and the Trout tile on the homepage. Ask if those should go too.

## Deploys
- These settings live in the **live database** (option `ukfd_filter_settings`), so code deploys never overwrite them, and a local DB is never pushed over live (see deploy-and-edit-rules.md).
- If no settings have ever been saved, the code defaults apply (Trout hidden).
