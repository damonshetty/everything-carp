# City search plan (proposal, nothing changed)
1. Keep a fixed list of ~60 UK cities and big towns, with aliases and misspellings (Brum, Edinburough, Londonderry, Stoke on Trent, Kingston upon Hull, Newcastle upon Tyne...) and a centre point for each.
2. If the search text is a city or an alias, treat it as "near X" first: radius 20 miles (London 15), commercial fisheries first, then nearest. Never fall back to a word match on venue text (that's why "Newcastle" shows a Nottinghamshire lake, and "London" shows 10 instead of 73).
3. Header: "City · Fishing near Manchester: 96 venues within 20 miles", with radius chips 10 / 20 / 30 / 50 mi and a "See them all on the map" link.
4. Under 5 venues within 20 mi: widen to 30, then 50 miles automatically and say so ("No venues within 20 miles of Edinburgh – nearest 8 within 50 miles").
5. Venue-name matches (e.g. "Stoke-on-Trent AS" waters) shown as a small "Venues with Stoke in the name" strip under the radius list, not instead of it.
6. Misspellings: "Did you mean Nottingham?" line, with results already for the corrected city.
7. Derry/Derby and similar near-twins: exact alias wins; never fuzzy-match a city to another city.
