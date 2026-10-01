# Fishing Directory: Site Plan

Written 28 Sep 2026. This is a living document, so update it as decisions change.

---

## 1. Goals and money

- **Launch:** free for everyone. No logins are needed to search.
- **If it takes off,** in rough order:
  1. **Affiliate links** for tackle, bait and rod licences (for example Amazon, tackle shops and bait firms). These are easy to add and fit naturally on venue and guide pages.
  2. **Adverts.** Start with a small number, placed tastefully. Too many ads makes the site look cheap and slows it down.
  3. **Featured listings for fisheries.** A fishery pays to appear at the top of its county, gets a badge and can add more photos. GeoDirectory has a paid listings add-on for this.
  4. **A premium membership for anglers.** For example saved favourites, alerts when a venue changes price or night fishing, trip planning and extra detail. Only do this once there's a regular audience.
- **Build now so that money options can be added later:** leave space for an ad slot and a "featured" badge in the design, and turn on "claim this listing" early.

## 2. Who it's for

- **At launch:** carp anglers looking for a day-ticket or club water, plus general coarse anglers.
- **After launch:** river anglers (barbel, chub, grayling) and trout anglers, once the back-fill is imported. The back-fill has started, with 403 or more venues noted.
- **Later:** Wales, Scotland and Northern Ireland.
- **Second audience:** fishery owners and clubs. They'll want to claim, correct and promote their listing, so they matter for growth and income.

## 3. Search: the heart of the site

Aim for search that's fast, intuitive and slick on a phone.

- **One main search box** that accepts a venue name, town, postcode or county, with suggestions as you type.
- **"Near me" button** that uses the phone's location. DECIDED 28 Sep: include it. It asks for location permission only when tapped, and falls back to a draggable map pin if permission is refused. Optionally pre-select the visitor's rough area from their connection later.
- **Filter chips** you tap on and off, which update results instantly with no page reload:
  - species (carp, tench, bream, pike and so on)
  - fishing type (carp, match, specimen, pleasure)
  - night fishing
  - price band
  - day ticket or club
  - facilities (toilets, café, parking close to pegs, disabled access)
  - water type (lake, canal, river later)
- **Map and list together:**
  - On a computer, the map and list sit side by side.
  - On a phone, a toggle switches between map and list.
  - Moving the map updates the list.
- **Sorting** by distance, price or name.
- **Speed:** results should appear in under half a second.
  - One option is to load a compact search file of all venues into the browser and filter it with JavaScript. With about 1,000 to 3,000 venues this is very quick.
  - Otherwise use a fast search plugin.
  - This custom search UI is the part most worth building by hand with Cursor, rather than relying only on GeoDirectory's default search.
- **Mobile first:** big tap targets, a sticky filter bar and one-thumb use. Test on real phones.

## 4. Pages (site map)

- **Home:** search box, near-me button, popular counties, featured venues, one character welcome and a short guide teaser.
- **Search results:** map, list and filters.
- **Venue page:**
  - **Top:** name, photo, map pin, day-ticket price, species, night fishing yes or no, "open in Google Maps / directions", phone and website.
  - **Then:** rules, facilities and booking.
  - **Then:** lake-by-lake details from carp-lakes.csv, with the size, stock and biggest fish where official.
  - **Bottom:**
    - "Information from the venue's official website; please check before you travel."
    - A "Report a correction" link.
    - A "Claim this listing" link.
    - Nearby venues.
- **County pages** (47 for England): a short intro, a map and all venues. These are very important for Google.
- **Species pages** (carp, tench, pike and so on): where to catch them, plus tips.
- **Guides / blog:** see Marketing.
- **Submit or claim your fishery.**
- **About, Contact, Privacy policy, Cookie policy, Terms and disclaimer.**
- **Rod licence page:** anglers need an Environment Agency rod licence, so link to the official GOV.UK page.

## 5. Look and feel: cartoon characters

- **Style:** slick, friendly cartoon characters drawn into the design itself, not stuck on as clip art. They should have the same line style, colours and lighting as the site.
- **A small, consistent cast** works better than random characters:
  - a main mascot, for example a cheerful carp, as the face of the brand
  - an angler character
  - maybe one or two species friends (a grumpy pike, a sleepy tench)
- **Should characters change when the page refreshes?** Not randomly across the whole site. A different face every refresh can feel inconsistent and weakens the brand. Instead:
  - Keep the main mascot the same everywhere (logo and header).
  - Match characters to context: the pike character on pike pages, and the tench on tench pages.
  - Use the character's **pose or line** for small variety: a different fun message or pose on the home page, empty search results ("No bites here... try widening the filters"), 404 page, loading states and seasonal versions (winter hat, Christmas).
- **Technical:**
  - Use SVG or WebP images so they stay sharp and load fast.
  - Any animation should be subtle and switch off for people who prefer reduced motion.
- **Artwork:**
  - Commission an illustrator, or generate concepts and have an illustrator finish them, so the style is consistent and you own the rights.
  - Get a written licence or ownership transfer.
- **Still to decide:** site name, logo, colours (natural greens and water blues with one bright accent colour) and two or three sites whose look you like.

## 6. Technical setup

- **Build locally** on LocalWP, then move to live hosting (All-in-One WP Migration or Duplicator).
- **Hosting:** a decent UK or European managed WordPress host with caching and daily backups. Avoid the cheapest shared hosting, because maps and search need speed.
- **Domain:** check trademarks, and check the .co.uk and .com versions and the social media handles before deciding.
- **Theme:** BlockStrap (GeoDirectory's own theme) or a lightweight theme. Put custom changes in a **child theme** so updates don't wipe them.
- **Maps:**
  - OpenStreetMap is free, but the main OSM tile servers have a fair-use policy and aren't meant for busy commercial sites.
  - Once traffic grows, use a tile provider such as MapTiler, Stadia Maps or Thunderforest. Most have free or cheap tiers.
- **GeoDirectory Location Manager add-on** (US$49 a year for one site, checked 28 Sep 2026): the free core only supports one location, so this is needed for proper county and town pages (e.g. /places/england/kent/), the location switcher, the Near me button and location sitemaps. Recommended.
- **Plugins, kept to a minimum:**
  - GeoDirectory and needed add-ons
  - an SEO plugin (Rank Math or Yoast)
  - a caching plugin, or the host's caching
  - image optimisation
  - security and spam protection
  - backups
  - a cookie consent plugin
  - analytics
- **Custom fields:** as in geodirectory-setup.md, including night_fishing_filter, plus admin-only source_type, source_official and pin_source. The river and trout fields (river_name, stretch_description, close_season, trout_ticket_notes) are needed later.
- **Speed targets:** a good Google PageSpeed score on a phone, lazy-loaded images and maps, and the map loaded only when it's needed.
- **Accessibility:** good contrast, alt text, keyboard-friendly and readable text sizes.

## 7. Data and keeping it accurate

This is our big advantage over competitors, so protect it.

- **Import order:** the lake venues (729 with pins) first. Next, the 256 without coordinates once they have pins. Then the rivers and trout file.
- **Keep it fresh:**
  - Prices and rules change every season.
  - Plan a yearly or twice-yearly re-check of official websites, script-driven like the build was.
  - Show a "last checked" date on each venue.
- **Corrections:** a "Report a correction" form on each venue, and an easy way for owners to claim and update their own listing.
- **Photos:** use only photos you have rights to, owners' uploads with permission or your own. Never copy photos from other sites.
- **Reviews** (optional, later) need moderation and a clear policy.
- **Manual list:** 1,346 venues to add by hand or through owner claims (Facebook-only, no website, blocked sites).

## 8. Legal and trust

- A privacy policy and cookie consent (UK GDPR). This matters especially once ads or analytics go on.
- A disclaimer that information comes from official sources, may change, and should be checked with the venue before travelling.
- A takedown and correction contact that is dealt with quickly.
- An affiliate disclosure once affiliate links are added.
- Terms for listing owners, once claims or paid listings start.
- A credit for OpenStreetMap map data (required: "© OpenStreetMap contributors").

## 9. Marketing and promotion

- **SEO (Google) is the main source of visitors for a directory:**
  - County pages ("carp fishing in Kent"), species pages and venue pages with clear titles and descriptions.
  - Structured data (schema) on venue pages so Google understands them.
  - An XML sitemap, submitted to Google Search Console and Bing Webmaster Tools.
  - Fast pages and a good mobile experience, since Google ranks both.
  - Internal links: venue to county, county to species, and nearby venues.
- **Content (guides):**
  - "Best day-ticket carp lakes in [county]."
  - "Night fishing lakes near [city]."
  - A beginner's guide to carp fishing, and "What you need for your first session".
  - Seasonal guides: winter carp tactics, and the river close season (15 March to 15 June).
  - Rod licence explained.
  - These also suit affiliate links.
- **Fishery owners:**
  - Email the fisheries (from their official contact pages) to say they're listed, with a link to claim and update the listing.
  - Offer a free "Find us on [site]" badge they can put on their own website. That gives you links back, which Google values.
  - Do this in batches, and be polite and personal.
- **Social media:**
  - Instagram, TikTok, Facebook groups and YouTube Shorts.
  - The cartoon characters are ideal for short fun posts: venue of the week, fishing tips and memes.
  - Take part in angling Facebook groups and forums helpfully, not spammily.
- **Email list:** a simple newsletter sign-up ("new venues near you", seasonal tips). It's also useful for a later premium offer.
- **Partnerships:** local tackle shops, clubs, angling influencers and YouTubers, the Angling Trust and fishing charities.
- **PR:** local newspapers and angling magazines ("new free directory of 1,000 UK fisheries"). Use a press release at launch and at milestones.
- **Measure:**
  - Use Google Analytics (or Plausible, which is simpler and needs no cookie banner) and Search Console.
  - Watch which searches, filters and counties people use.

## 10. Things that are easy to forget

- **Brand check:** is the name free (trademark, domain, social handles)?
- **Backups:** automatic daily backups stored off the server, and a test that a restore actually works.
- **Uptime monitoring:** a free service that alerts you if the site goes down.
- **Spam protection** on all forms.
- **The 404 page and empty search results** should help people, which is a good place for the characters.
- **Favicon and app icon,** plus a social share image so links look good on WhatsApp and Facebook.
- **Email deliverability:** use a proper sending service so form emails and claim notifications don't land in spam.
- **Who answers emails and corrections,** and how quickly.
- **A process for new venues** found after launch, and for venues that close.
- **Costs to budget:** hosting, domain, premium plugins or add-ons, map tiles at scale, illustrator and email service.

## 11. Order of work (build checklist)

1. **Planning:** finish this document, and decide the name, domain, colours and characters brief.
2. **Local setup:** install LocalWP, WordPress, GeoDirectory, the theme and a child theme.
3. **Fields and structure:** create the custom fields, categories (fishing types) and tags (species, night fishing), and the page structure.
4. **Test import:**
   - Export one test listing and send it to Carp Directory, which will match the import file exactly.
   - Import about 20 venues and check them.
   - Then import all 729.
5. **Design, using real data:** venue page template, search and map page, home page, county pages and characters. Real listings show you how the design copes with long names, missing prices and many lakes.
6. **Custom search UI:** the fast JavaScript filters and the map and list layout, built with Cursor.
7. **Content:** about, legal pages, county intros and the first 5 to 10 guides.
8. **Testing:**
   - phones (iPhone and Android), tablets and computers
   - speed
   - forms
   - accessibility
   - a check of 20 random listings
9. **Go live:** move to hosting, set up the domain and HTTPS, caching, backups, analytics, Search Console and the sitemap.
10. **After launch:**
    - import the 256 venues without coordinates once they have pins
    - import the rivers and trout
    - work through the manual list
    - email fisheries about claims
    - post on social media
    - add affiliates, then ads, then paid listings
    - add Wales, Scotland and Northern Ireland

## 12. Quick facts for the site content

- **Carp:** mostly fished in stillwaters (lakes, ponds and gravel pits), because that's where most stocked carp are. They also live in some rivers (for example parts of the Thames, Trent and Severn) and in many canals, and river carp are a growing specialist interest.
- **Canals:** very widely fished in England. Most are Canal & River Trust waters, often with club or CRT permits. Roach, perch, bream, skimmers, pike and sometimes carp are common. The directory already includes canals where there are official terms.
- **Close season:** coarse fishing on rivers is closed from 15 March to 15 June. Most stillwaters and many canals stay open, but that depends on the venue.
- **Rod licence:** anglers aged 13 and over need an Environment Agency rod licence in England.
