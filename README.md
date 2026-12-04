# NorthlineX — PHP site (home + sign up + user dashboard + admin)

**Live site: https://northlinex.com** — Digital Marketing Consulting / Agency (PHP + Three.js 3D hero).

## SEO (built in)

Every public page ships with: a keyword-led `<title>` + meta description (trimmed to ~160 chars), canonical URL, `hreflang` alternates for all 6 markets (`/in/ /us/ /uk/ /ca/ /au/ /ae/` + `x-default`), Open Graph + Twitter Card tags, and JSON-LD schema — `ProfessionalService` (+ `knowsAbout`) on the home page, `FAQPage` + `Service` on every service page, and an auto-generated `BreadcrumbList` on every inner page. `sitemap.xml` lists every region × page with `lastmod` / `changefreq` / `priority` and `hreflang` (+ `x-default`); `robots.txt` blocks admin/login/dashboard/payment URLs and points to the sitemap.

After going live, do these once in Admin → Settings: set **Site URL to `https://northlinex.com`** (canonicals, hreflang and the sitemap then all use northlinex.com), then submit `https://northlinex.com/sitemap.xml` in Google Search Console and request indexing for `/in/` and `/us/`. The root `/` is a deliberate 302 geo-redirect to the visitor's market — the indexable home pages are the region URLs, not `/`.

## Upload / run
1. Upload this whole folder to any PHP 8.1+ hosting (needs the `pdo_sqlite` extension — standard on cPanel). Make `data/` and `uploads/` writable (chmod 755 / 775).
2. Open the site. The database is created automatically on first visit.
3. Admin login: `admin@northlinex.com` / `ChangeMe@123` -> /login.php  (change the password in Admin -> Settings immediately).
Local test: `php -S localhost:8000` inside this folder.

## What you can change from the Admin panel (no code)
- **Packages**: add / edit / hide / delete plans, prices (India ₹ and USA $ separately), ad-spend text, target ROAS, features, card image, "most popular" badge. Live on the home page and user dashboard instantly.
- **Images**: logo (transparent PNG/WebP), favicon, share image, the 3 Creative-Lab phone screens, 3 result-card images.
- **Settings**: ₹99 / $ call fee, UPI ID, USA payment text, WhatsApp, contact email, admin password.
- **₹99 Calls**: every booking with status (pending -> paid claimed -> paid -> called -> converted/lost), notes, WhatsApp link, CSV export.
- **Orders / Queries / Users**: verify payments, activate services, reply to customer queries.

## Speed notes
- Fonts, CSS, JS are separate cached files (30 days). Enable gzip/deflate on the host (the .htaccess already asks for it).
- The 3D engine (three.js) loads only on desktop; phones and data-saver users get the light version.
- To turn 3D off everywhere, delete `assets/three.min.js` — the site falls back automatically.

## Files
index.php (home) · parts/ (home sections) · login/register/dashboard/admin/pay/book.php · lib.php + config.php (logic + defaults) · assets/ (css, js, fonts)

## Auto currency (India ₹ / rest of world $)
First visit: India IP -> ₹ prices, any other country -> $ prices. Detection order: CDN header (Cloudflare `CF-IPCountry`, CloudFront, Vercel...) -> cached IP lookup (ipapi.co / ip-api.com, results cached 30 days in the DB) -> browser time zone. The visitor can still switch with the India/USA toggle (their choice is remembered).
If you put a full-page cache / CDN cache in front of index.php, make it vary on the `m` cookie (or bypass cache for index.php), otherwise everyone gets the first visitor's currency.

## PayU (India ₹) setup
1. PayU dashboard -> Payment Gateway -> copy your **Merchant Key** and **Salt** (use the Test ones first).
2. Admin -> Settings -> "PayU payments": tick Enable, Mode = Test, paste key + salt, Save.
3. Make a ₹99 booking on the site, click "Pay securely". Test cards/UPI are in PayU's test-mode docs. After success the booking becomes **paid** automatically (UTR column shows `PAYU <id>`).
4. Go live: PayU gives Live key/salt after KYC -> change Mode to Live, paste the live key + salt.
5. Optional but recommended: in PayU dashboard add the webhook URL shown in Admin -> Settings (`.../payu_return.php?hook=1`).
Site must be on **https** for live mode. PayU covers INR only — USA customers keep the manual Wise/PayPal flow.
Security: amount always comes from the database, every PayU reply is verified (SHA-512 signature + amount + PayU's verify API), replays are harmless, and payu_return.php never touches login sessions.


## Website content (Admin)
- **Our Stories** — paste Instagram post / reel links (embedded, loads only when scrolled to) or upload MP4/WebM. With nothing added, the Instagram profile from Settings is embedded.
- **Brands** — the “Brands we work with” strip + Portfolio section (wordmarks; upload a logo per brand if you have permission).
- **Team** — names, roles, optional photos. Team text and the “+10 more” tile are in Settings.
- **Testimonials** — section appears only after you add the first real testimonial.
- Portfolio deck: `assets/northline-portfolio.pdf` (replace the file to update it).
- Contact email is now support@northlinex.com (applied once to existing databases).
- Video upload limit follows your hosting `upload_max_filesize` (cPanel → MultiPHP INI Editor).

## v3 — Multi-region consulting-style site
- Public site lives at `/in/ /us/ /uk/ /ca/ /au/ /ae/` (served by `site.php`, content in `inc/content.php`, sections in `inc/sections.php`, pages in `inc/pages.php`). `/` redirects visitors to their market (cookie → CDN/IP country → India).
- **Needs Apache `mod_rewrite`** and `AllowOverride All` (standard on cPanel). `.htaccess` contains the rewrites.
- Upload everything but keep your existing `data/` and `uploads/` folders (don't overwrite).
- Admin has new tabs: **Enquiries** (Contact-page briefs) and **Results** (client case numbers — hidden on site until you add real ones).
- Set `site_url` setting (optional) to `https://northlinex.com` for canonical/sitemap URLs; sitemap at `/sitemap.xml`.
- Legal pages (Privacy/Terms/Refunds) are drafts — have them reviewed.
- Local testing: `php -S 127.0.0.1:8080 dev-router.php`.
