# Kopa — standalone frontend

A corper-focused frontend adapted from the public Listivo demo at https://listivo7.tangiblewp.com/. Kopa branding uses the user-supplied logos and brand PDF.

## Open the website

Open index.html, or run `node serve.cjs` and visit http://localhost:2027. START-WEBSITE.cmd starts the local preview when Node.js is available. No package installation or build step is required. A local server is recommended for consistent browser storage.

## Current categories

Shop has six categories: Cooking & Kitchen; Beds & Bedding; Furniture & Storage; Appliances & Electronics; Service Wear; Study & Work Essentials. Housing has Roommate Wanted and Places for Rent. Jobs opens a Coming soon page and is not available for posting or browsing live opportunities.

The restored homepage layout, headline, section order, category grid, and listing carousel are retained. Category photography, icons, links, filters, footer suggestions, and example listings now reflect these needs.

## Sample catalogue

The active catalogue contains eight clearly labelled frontend examples with Nigerian locations and NGN prices. These are not live goods, properties, sellers, or price estimates. Photography is generated and illustrative. Original generic demo records were backed up before replacement; they were not renamed and presented as Nigerian offers.

Existing visitor-created posts are preserved in browser storage. Old categories that do not fit the new taxonomy are not shown in public browsing; the original local posts remain manageable in My account. Existing USD-denominated local posts retain that currency. New local ads use NGN.

## Features and limits

Search, category and price filters, sorting, galleries, quick view, saved posts, comparisons, local profiles, local reviews, local ad creation/editing, and reversible archiving run in the browser. Housing filters use annual rent or contribution and omit item-condition filters.

There is no production backend, database, admin panel, secure online authentication, shared public publishing, chat, payment processing, or email alerts. Local data is specific to a browser and device. Contact forms only prepare an email draft when a recipient is configured; otherwise they show a copyable draft.

## Code and assets

- index.html is the document shell. The homepage layout is rendered by home() in assets/js/app.js.
- assets/js/app.js holds shared navigation, page renderers, and interactions.
- assets/js/data.js holds the eight illustrative records.
- assets/category-taxonomy.json documents the current categories.
- assets/css/style.css and assets/css/fonts.css hold layout, Kopa colours, and local fonts.
- assets/brand holds supplied Kopa artwork.
- assets/images/kopa-essentials-mosaic.png is the generated photographic mosaic, used as the hero and as CSS category/listing crops.
- assets/kopa-essentials-image-notes.md contains the exact generation prompt and provenance.
- assets/js/config.js is where a real contact recipient can be configured.

Upload the entire folder to a static host and preserve relative paths. Set 404.html as the host's error document. See VALIDATION.md for checks performed.

## Backend and live hosting plan

See [BACKEND-PLAN.md](BACKEND-PLAN.md) for the proposed accounts, shared listings, messaging, admin panel, data model, API outline, and staging-to-live deployment sequence. This is a plan; the backend is not implemented yet. Whogohost/GO54 compatibility must be confirmed before a hosting purchase.
