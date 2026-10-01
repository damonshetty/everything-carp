# Hosting and domain options for launch

*Prepared 29 September 2026 (all prices checked on official sites on 29 Sep 2026, UK time). Prices change often and intro offers end: **re-check every price and domain at the point of purchase.***

## What the site needs

- WordPress 7.1 + GeoDirectory 2.8, BlockStrap child theme, two small must-use plugins.
- Current local copy: **about 181 MB of files and a 3.7 MB database** (846 venues). At ~1,200 venues it will still be well under 1 GB.
- Runs locally on **PHP 8.4** – the host must offer PHP 8.3/8.4 (all five options below do).
- UK visitors, modest early traffic. Maps use OpenStreetMap tiles and postcodes.io from the visitor's browser, so the server itself does little map work.
- Nice to have: UK data centre (fast for UK visitors, simple for the privacy policy), daily backups, free SSL, a staging copy, SSH + WP-CLI (makes migration and bulk updates much easier), and email on the domain.

## Summary table

| | SiteGround **GrowBig** | Krystal **Ruby** (cPanel WordPress hosting) | 20i **Startup** (Managed WordPress) | Hostinger **Unlimited** (Managed WordPress) | DIY: DigitalOcean London + SpinupWP |
|---|---|---|---|---|---|
| Intro price | £3.99/mo, 12 months prepaid (£47.88) + VAT | No intro offer: £11/mo monthly; 16% off annual, 25% off 2-yearly | £1 first month | £3.99/mo on a **48-month** prepay (£191.52) | No intro. Droplet 2 GB/1 vCPU **$12/mo** + SpinupWP Essentials **$12/mo** |
| Renewal / normal price | **£23.99/mo** + VAT | £11/mo (same price on renewal) | **£10/mo** rolling, no contract | **£13.99/mo** | $24/mo (~£18) + VAT; add backups (+20–30% of droplet cost) |
| Year 1 approx. | ~£57 inc VAT | ~£158 inc VAT paying monthly; ~£133 inc VAT paying annually | £111 (£1 + 11 × £10)* | £47.88/yr (only if prepaid £191.52 for 4 years)* | ~$330 (~£250) + VAT, incl. daily droplet backups |
| Year 2+ approx. | ~£345/yr inc VAT | same as year 1 | £120/yr* | £167.88/yr after the 4-year term* | same as year 1 |
| UK / EU data centre | London (UK); also NL, DE, FR, ES | UK | London (UK) primary | Manchester (UK); also FR, DE, NL, LT | London (UK) |
| PHP 8.x | Yes (PHP version control) | Yes (cPanel) | Yes (PHP version control) | Yes | Yes, several versions per server |
| Backups | Daily, off-site; on-demand on GrowBig | Daily snapshots | Daily + on-demand, "timeline" restore | Daily + easy restore (weekly only on the cheaper Premium plan) | SpinupWP 1 daily snapshot per site to your own storage (e.g. Backblaze); DO droplet backups extra |
| Free SSL | Yes (Let's Encrypt, wildcard) | Yes | Yes (wildcard) | Yes | Yes, auto-renew |
| Staging | **Yes** (not on StartUp) | Via Softaculous (manual) | **Yes**, one click | **Yes**, one click | Yes, unlimited |
| Email on domain | Yes | Unlimited mailboxes | 10 × 10 GB mailboxes | Unlimited mailboxes, **free for year 1 only** | **No** – needs a separate email service |
| SSH + WP-CLI | Yes | Yes (SSH) | Yes | Yes | Yes, full root |
| Migration help | Free migration + Migrator plugin | Assisted migration | Free, unlimited Migration Centre | Free migration (within 24 h) | DIY (SpinupWP migration service from $300) |
| Support | 24/7 chat/tickets | UK team, phone weekdays 9–20, chat | 24/7 UK support | 24/7 chat | Email only, you run the server |
| Who it suits | Easy, polished, but big renewal jump | Simple UK hosting, honest pricing | Best UK managed WordPress for the money | Cheapest if you prepay 4 years | Cheapest long-term only if someone technical looks after it |

\* **VAT:** SiteGround and Krystal state prices **ex VAT** (Krystal's domain page says "ex. VAT"; add 20%). For 20i and Hostinger, confirm at checkout whether the shown price includes VAT. "Approx." figures above add 20% VAT where the site says ex VAT.

## Option notes

### 1. SiteGround (GrowBig)
- Good tools (staging, WP-CLI, SSH, daily off-site backups, London data centre, free migration plugin).
- StartUp (£1.99 intro → £13.99/mo) has **no staging**; GrowBig is the realistic plan.
- Main downside: renewal is **six times the intro price** (£3.99 → £23.99/mo ex VAT).
- Source: https://www.siteground.co.uk/wordpress-hosting.htm (checked 29 Sep 2026).

### 2. Krystal (UK) – Amethyst £7/mo or Ruby £11/mo
- UK company and UK data centres, UK phone support, B Corp. Same price on renewal – no intro trap.
- Amethyst (1 site, 10 GB, 2 GB RAM, daily backups) would run this site; Ruby adds a free domain and more headroom (4 GB RAM, 5 sites – useful for a staging copy).
- cPanel with SSH, Git, phpMyAdmin, Softaculous; staging is manual via Softaculous rather than one-click. Their separate managed "Onyx" WordPress platform does not include email.
- Source: https://krystal.io/wordpress-hosting (checked 29 Sep 2026).

### 3. 20i – Startup £10/mo (from 20i; Stablepoint not assessed)
- UK company (Mansfield), London data centre, 24/7 UK support, autoscaling, one-click staging and cloning, WP-CLI, timeline backups, 10 mailboxes included, no contract.
- Startup limits: 1 website, 10 GB storage, 50 GB bandwidth/month – plenty for launch (overage is £0.05/GB). Plan 1 is £20/mo if needed later.
- Source: https://www.20i.com/wordpress-hosting (checked 29 Sep 2026).

### 4. Hostinger – Unlimited (Managed WordPress)
- Cheapest headline price, but only on a **48-month prepay** (£191.52 up front); renews at £13.99/mo. Email and domain are free for **year 1 only**.
- UK (Manchester) data centre available; staging, WP-CLI, SSH, daily backups on this plan (the cheaper Premium plan has only weekly backups – not recommended).
- Sources: https://www.hostinger.com/uk/wordpress-hosting and https://www.hostinger.com/support/1583267-where-are-hostinger-servers-located/ (checked 29 Sep 2026).

### 5. DIY VPS: DigitalOcean (London) + SpinupWP panel
- DigitalOcean Basic droplet 2 GB/1 vCPU **$12/mo** (1 GB at $6 is too tight for WordPress + MySQL). Backups: +20% (weekly) or +30% (daily) of droplet cost.
- SpinupWP Essentials **$12/mo** (1 server, unlimited sites, daily backup, staging, WP-CLI, free SSL, security updates).
- Fast and fully under your control, but **someone has to look after the server**, there is **no email** included, and support is email-only, office hours (US Eastern).
- Hetzner (cheaper per GB of RAM) has **no UK data centre** (Germany/Finland only) and raised cloud prices on 15 June 2026 (e.g. CPX22 now €19.49/mo ex VAT; cheaper CX line often shown as unavailable).
- Sources: https://www.digitalocean.com/pricing/droplets, https://spinupwp.com/pricing/, https://www.hetzner.com/cloud/, https://docs.hetzner.com/general/infrastructure-and-availability/price-adjustment/ (checked 29 Sep 2026).

## Recommendation

**20i Startup (£10/mo, no contract) or Krystal Ruby (£11/mo, or less if paid annually).** Both are UK companies with UK data centres and UK support, both keep the same price at renewal, and both include email, SSL, daily backups, SSH and WP-CLI.

- **First choice: 20i Startup** – one-click staging and cloning make safe updates easy for a non-technical owner, 24/7 support, and the free Migration Centre. Upgrade to Plan 1 only if traffic grows well beyond early levels.
- **Close second: Krystal Ruby** – simplest pricing, phone support, free domain, more RAM; staging is less convenient.
- Avoid: long prepay lock-ins bought just for the intro price (Hostinger 48 months, SiteGround's renewal jump), and a DIY VPS unless a technical person will maintain it.

## Migration plan and time estimate

The site is small (≈181 MB + 3.7 MB database), so any method works. Suggested route (WP-CLI, as used on the local copy):

1. Buy the domain and hosting; set PHP to 8.3/8.4; create the database. *(30 min)*
2. Export: `wp db export - --quiet > site.sql` and zip `wp-content` (themes, plugins, mu-plugins, uploads). *(15 min)*
3. Upload files, import database, update `wp-config.php`. *(30–45 min)*
4. `wp search-replace 'http://localhost' 'https://www.newdomain.co.uk' --all-tables --precise` then flush permalinks and caches. *(15 min)*
5. Issue SSL, point DNS, test: search, map tiles (OSM needs HTTPS – already handled), postcode search, Near me (needs HTTPS), reviews, Add a venue, emails (set up SMTP/SPF/DKIM so notification emails are delivered). *(1–2 h)*
6. Set noindex off only when ready to launch; submit sitemap. *(15 min)*

**Estimate: half a day (3–5 hours) hands-on, plus up to 24 hours for DNS to settle.** Alternatives: the host's free migration service (20i Migration Centre, SiteGround Migrator, Hostinger request) or the plugins **All-in-One WP Migration** (free version is subject to the host's upload limit; fine at 181 MB) or **Duplicator** (free; builds an installer + archive). A plugin route is about the same time and easier for a non-technical owner; WP-CLI is the most predictable.

## Domain names

Availability checked 29 Sep 2026 against the Nominet (.uk) and Verisign (.com) public RDAP registration databases. "Appears available" means no registration record existed at that moment – **not a guarantee. Re-check at purchase.**

| Domain | Result |
|---|---|
| **ukfishingdirectory.co.uk** | Appears available |
| **ukfishingdirectory.uk** | Appears available |
| **ukfishingdirectory.com** | Appears available |
| fishingdirectory.co.uk | Appears available |
| ukfishingvenues.co.uk | Appears available |
| ukfisherydirectory.co.uk | Appears available |
| ukcoarsefishing.co.uk | Appears available |
| fishingvenues.uk | **Registered** (since 21 Oct 2025, expires 21 Oct 2026) |
| findafishery.co.uk | **Registered** (since 2005) |

**Decision (1 Oct 2026, Damon):** the site is renamed **Everything Carp** and the domain is **everythingcarp.co.uk**, replacing the earlier plan for ukfishingdirectory.co.uk. The table above is the 29 Sep check and does not include everythingcarp.co.uk; check its availability (and whether to add .uk / .com to protect the name) at purchase.

Official registrar prices (per year, same price on renewal):
- Krystal: .co.uk / .uk **£7.99 ex VAT**, .com £11.99 ex VAT, free WHOIS privacy – https://krystal.io/domains
- 20i: .co.uk **£9.99**, .com £15.49 – https://www.20i.com/domain-names
- SiteGround / Hostinger include a free domain for the first year with hosting (renews at their standard rate).

All three names together cost roughly **£28–£36 a year**. Buying the domain from the same company as the hosting keeps DNS simple.

## Needs Damon's decision

1. Which host (recommended: 20i Startup or Krystal Ruby) and whether to pay monthly or annually.
2. Which domain(s) to buy, and in whose name (personal or business – affects the Privacy/Terms placeholders).
3. Email: a mailbox on the new domain (e.g. hello@everythingcarp.co.uk) instead of the Hotmail address on the public site.
4. Whether to use the host's free migration service or have it done via WP-CLI.
