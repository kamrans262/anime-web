# Four-source discovery

Active public website discovery: DonghuaWorld, ChineseAnimeTV, Donghua4K, AnimeXin. Retired website integrations cannot be activated by legacy environment variables. Existing catalog rows, batches, anime, episodes and public URLs are not deleted. The separate licensed distributor feed remains available for authorized content.

Public observations: DonghuaWorld /anime/ with paginated results; ChineseAnimeTV /anime-list and /anime/{slug} with nested /watch episode links; Donghua4K home has series links but the paginated catalog was not verified; AnimeXin /anime/ index and root series paths. The parser does not infer unseen episodes, decimals, ranges or previews. Some series use aliases/season numbering that must be reviewed. Actual raw markup, robots rules, and hosting access remain to be validated; web index access is not authorization.

Admin > Content Importer > Quick episode discovery. Paste a full series URL. The allowlisted host selects the provider and only a validated slug reaches the fixed-path transport. Browse or search saved titles if preferred. Review and import drafts. Existing rate limits, robots checks, duplicate handling, source permissions and explicit publishing remain.

All website permission flags default to false. Enable each only after confirming permission, using the variables in .env.example. Media rights are separate. No restriction bypass, private player data, download or video proxy is added.