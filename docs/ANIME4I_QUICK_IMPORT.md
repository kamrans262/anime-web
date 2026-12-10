# Anime4i quick import

Anime4i is the default importer source. Existing providers remain available under Advanced sources. No new database tables or dependencies.

On Hostinger, after confirming permission for factual metadata discovery, set IMPORTER_ANIME4I_WEB_AUTHORIZED=true in .env, then rebuild Laravel config cache. Keep IMPORTER_ANIME4I_MEDIA_AUTHORIZED=false unless rights to reuse the media have been separately established. The existing scheduler processes queued requests. Robots policy, DNS/TLS checks, one-document-per-minute cooldown, fixed provider host and draft-only import remain enforced.

Admin > Content Importer > Anime4i quick import. Paste a series URL (https://anime4i.com/anime/slug), or browse the catalog, or search discovered titles. Review the observed episodes, select the full episodes after checking, confirm the destination anime and import missing records as drafts. Advanced season mapping and range selection remain accessible. Existing media and metadata are not replaced. Publishing requires separately authorized sources and original content; no copied synopsis or bulk indexing of thin pages.

Live Hostinger transport and robots policy must be verified. An enabled setting does not guarantee provider access. No bypass of restrictions or automatic media extraction is introduced.