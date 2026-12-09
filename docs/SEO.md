# SEO development contract

- The current JavaScript demo is not production content. Keep its route named demo.home and the entire temporary Hostinger domain noindex.
- The HTTP SearchIndexPolicy middleware defaults to noindex. Indexing requires SEO_INDEXING_ENABLED=true, SEO_PUBLIC_HOST matching the request host, and an explicitly reviewed public.* route. Hostinger temporary subdomains remain excluded even when enabled. Do not block crawler access in robots.txt to pages that need Google to observe noindex.
- Use one permanent URL per anime, season and episode; render primary content and real links in Blade on the server, independent of JavaScript. Return genuine 404/410 or relevant 301 as appropriate.
- Only publish useful, accurate, original pages with authorized media. No copied or scaled thin pages, fake ratings or misleading schema.
- Public poster/banner/thumbnail URLs remain stable and crawlable. Official external video embeds are discoverable by clients; never claim otherwise.
- Build automatic canonical, metadata, breadcrumbs, structured data, internal links and sitemaps in each content module. Exclude drafts, search/filter duplicates, admin and APIs from indexing.
- Featured seasons control the homepage hero. Public and mobile API use the same published records. Version mobile APIs under /api/v1.
- No AI integration or new paid infrastructure in M01.
- Before enabling indexing: verify production host, HTTPS, real SSR content, canonical, robots, sitemap, status codes, mobile layout and Core Web Vitals. Verify Search Console after domain purchase.
