# 09 — SEO Technical

Tài liệu SEO kỹ thuật của ViTravel: URL, domain chuẩn, meta head, indexation, sitemap, liên kết nội bộ và JSON-LD. Triển khai chính: `config/seo.php`, `App\Services\PageSeo`, `App\Services\SeoService`, `App\Services\InternalLinkResolver`, `App\Services\Sitemap\SitemapGenerator`, `App\Services\SchemaService`.

---

## 1. Inventory

| Type | Nơi emit | Trang | Brand / project |
|---|---|---|---|
| **Organization** + TravelAgency | Layout | Mọi trang public | `company_profiles` via `site_brand()` |
| **WebSite** + `SearchAction` | Layout | Mọi trang public | Cùng brand; `description` từ tagline dự án |
| **BreadcrumbList** | `x-layout.breadcrumb` | Trang có breadcrumb | — |
| **FAQPage** | `x-shared.faq` | Listing / detail / guide… | — |
| **TouristTrip** (provider→Org) | `x-tour.detail` | Tour / Cruise detail | `provider` → Org `@id` |
| **Article** (publisher→Org `@id`) | `guide/show` | Bài guide | author fallback = Organization |
| **ItemList** (SSR, tối đa 30 mục) | Listing hub/country/cruise/service | Schema Google | Tên list có brand |

Trang chủ: title/description = `seo_home_title()` / `seo_default_description()` (brand + tagline), không hardcode ViTravel. Ở locale khác mặc định, `seo_home_slide()` lấy tiêu đề và mô tả đã dịch của slide trang chủ đầu tiên, vì tagline của dự án chưa có bản dịch.

---

## 1b. URL hierarchy (universal parent → slug_full)

**Quy tắc:** mọi entity public dùng `SeoService::buildSlugFull` — có cha thì `{parent.slug_full}/{slug}`, không cha (hub) thì `/{slug}`. Không hardcode prefix theo type.

**Public routing:** catch-all `RoutingController` tra `seo_entry_translations.slug_full` theo locale (middleware `DetectLocale` → `DetectCurrency` → `CheckRedirect`). Default locale không prefix; locale khác: `/{locale}/{slug_full…}`. Named helpers `locale_route('tours.*'|'cruises.*'|'guide.*')` resolve qua `SeoService::namedSeoPath` (slug_full hiện tại), không phụ thuộc URI Laravel cứng.

Hubs (`config/seo.php` → `hubs`) — 9 hub cố định cho mọi dự án. Slug mặc định **có thể đổi trong admin** (vd. hub cruise → `/du-thuyen`), trừ `/doi-ngu`. Dự án có thể tắt cả nhánh hub; xem [`19-hub-structure.md`](19-hub-structure.md).

| Default slug_full | Route name | Ghi chú |
|---|---|---|
| `/tours` | `tours.hub` | Hub tour + lọc quốc gia |
| `/cruises` | `cruises.hub` | Hub du thuyền + loại |
| `/ve-tau-cao-toc` | `services.hub` | Hub di chuyển (tàu / xe) |
| `/ve-may-bay` | `services.hub` | Hub vé máy bay |
| `/luu-tru` | `services.hub` | Hub lưu trú |
| `/ve-vui-choi` | `services.hub` | Hub vui chơi |
| `/dich-vu-khac` | `services.hub` | Hub dịch vụ khác |
| `/cam-nang-du-lich` | `guide.index` | Hub cẩm nang |
| `/doi-ngu` | `team` | Hub đội ngũ |

| Pattern (sau hub) | Route name | SEO `type` | Trang cha hợp lệ (admin) |
|---|---|---|---|
| `{hub}/{country}` | `tours.index` | `country` | `tours_hub` only |
| `{hub}/{topic}` | `tours.category` | `tour_category` | `tours_hub` only (cùng cấp với country — không chọn lẫn nhau) |
| `{hub}/…/{slug}` | `tours.show` | `package_tour` | `tours_hub` + `country` + `tour_category` |
| `{hub}/{type}` | `cruises.index` | `cruise_type` | `cruises_hub` only |
| `{hub}/{type}/{slug}` | `cruises.show` | `package_cruise` | `cruises_hub` + `cruise_type` |
| `{hub}/{cat}` | `guide.country` | `blog_category` | `guide_hub` only (không nest chuyên mục) |
| `{hub}/{cat}/{slug}` | `guide.show` | `article` | `guide_hub` + `blog_category` |
| `{hub}/{cat}` | `services.index` | `service_category` | Hub dịch vụ cùng cụm |
| `{hub}/…/{slug}` | `services.show` | `service` | Hub dịch vụ + `service_category` |
| `/doi-ngu/{slug}` | — | `team_member` | `team_hub` |
| `/api/listings/*` | `api.listings.*` | JSON `{count,html}` (không qua SEO catch-all) | — |

**Quy tắc trang cha (admin Select):**
- **Danh mục / listing** dưới hub → chỉ chọn **hub** (không chọn peer cùng cấp).
- **Chi tiết** → chọn **hub + các danh mục** thuộc cây đó.
- Config: `config/seo.php` → `types.*.parent_type`; runtime: `SeoService::parentOptionsForType()`.

**Đổi slug cha:** `syncSeo` → `cascadeSlugFullChildren` cập nhật mọi con cùng locale + ghi `redirect_info` (301) qua `createRedirect301` (prefix `/{locale}` nếu không phải default). Uniqueness `(project_id, language_id, slug_full)` enforce trong `SeoService::assertSlugFullUnique` trước khi lưu.

- Khi đổi trang cha, `syncSeo` cập nhật URL của mọi locale khác theo trang cha mới ở cùng locale.
- `repairSlugFull()` sửa URL con và bỏ qua nếu URL đích đang thuộc một trang sống khác. Bản ghi mồ côi chiếm URL được park thành `/__orphaned-{id}/…`.
- `createRedirect301()` không tạo redirect liên quan tới URL đã park.
- `rebuildServicesSeoTree($locale, $cluster)` giữ trang cha hiện có nếu trang đó nằm trong cùng nhánh và không tự sinh bản dịch SEO cho locale phụ.
- SEO của bản ghi không thuộc dự án nào (`project_id` NULL) không bị gắn vào dự án hiện tại.
- Bài viết nhập từ BaseOS được bỏ hậu tố timestamp ở slug mới; slug trùng nhận hậu tố `-2`, `-3`. Slug đã có trong cơ sở dữ liệu được giữ nguyên.

**Bộ lọc (UX):** checkbox mặc định = tất cả option (hub) hoặc chỉ country hiện tại + tất cả duration/style (trang quốc gia). Đổi checkbox → `fetch` cập nhật grid, không reload. **ItemList / FAQ schema vẫn SSR.**

---

## 1c. Domain chuẩn theo project

`ProjectHostResolver::canonicalBaseUrl()` là nguồn duy nhất cho canonical, JSON-LD, robots.txt và sitemap.

- Đổi domain: `php artisan project:domain {code} --add=moi.com --primary=moi.com`. Lệnh tự xóa HTML cache của project và sinh lại sitemap.
- Giữ domain cũ trong `project_domains` để nó 301 về domain mới; gỡ bằng `--remove=cu.com` khi không cần nữa.
- Domain cũ đã gỡ trước đây: `php artisan project:domain {code} --retire=cu.com` để link tuyệt đối trong nội dung được thay bằng domain hiện tại.
- Trên production (`PROJECT_ENFORCE_CANONICAL_HOST=true`), domain phụ 301 về domain chuẩn và host không thuộc project nào trả 404.
- `SitemapController` luôn rebase URL trong file XML về domain chuẩn khi phục vụ, nên file cũ không làm lộ domain cũ.
- HTML cache tách theo project và origin: `storage/app/private/public/caches/{project}/{origin}/{key}.html.gz`.

Quy trình đổi domain trên production (ví dụ `phuquocangiang.com` → `phuquoc.net`):

1. Cấu hình DNS, SSL và vhost Nginx cho domain mới.
2. `php artisan project:domain phuquoc --add=phuquoc.net --primary=phuquoc.net`.
3. Domain cũ 301 về domain mới và giữ nguyên `$request_uri`. Nếu domain cũ không còn đi qua Laravel, ghi nhận bằng `--retire=phuquocangiang.com`.
4. Thay các chuỗi domain cũ dạng văn bản (không có `http://`) trong mô tả SEO và nội dung bài viết.
5. `php artisan sitemap:generate --project=phuquoc` và `php artisan sitemap:verify --project=phuquoc`.
6. Kiểm tra `canonical`, `og:url`, `hreflang`, JSON-LD và `robots.txt` trên domain mới.

---

## 1d. Meta head (`PageSeo`)

`resources/views/layouts/app.blade.php` lấy toàn bộ meta từ `page_seo()->build()`. `RoutingController` gắn SEO entry của URL hiện tại bằng `page_seo()->bindEntry()`.

| Thẻ | Nguồn |
|---|---|
| `<title>` | `seo_title` đúng locale → section `title` → `seo_home_title()`. Title đã có ` \| ` được giữ nguyên, còn lại thêm hậu tố qua `seo_page_title()` |
| `description` | `seo_description` → `description` của SEO entry → section `meta_description` → `seo_default_description()`. Tối đa 360 ký tự; mô tả dưới 20 ký tự được thay bằng tiêu đề trang + mô tả mặc định |
| `canonical` | `canonical_url` tùy chỉnh của entry hoặc `canonical_url()` trên domain chuẩn. Trang lỗi và trang tìm kiếm không xuất canonical |
| `robots` | `index, follow, max-image-preview:large` hoặc `noindex, follow` |
| `hreflang` | Các locale được index có bản dịch đúng ngôn ngữ, kèm `x-default`. Chỉ xuất khi có từ 2 locale |
| `og:image` | `og_image_override` → `og_image_id` → section `og_image` → `page_seo()->image()` → logo → slide trang chủ → banner điểm đến → ảnh bìa danh mục dịch vụ, tour hoặc dịch vụ |
| `og:locale` | `languages.og_locale` hoặc `seo.site.locales` |
| `og:type` | `page_seo()->type()`; bài viết dùng `article` |

Controller/view có thể gọi `page_seo()->image($url)`, `page_seo()->type('article')`, `page_seo()->noindex()` và `page_seo()->error()`.

### Điều kiện được index

Một trang được index khi thỏa tất cả:

- Không bị đánh dấu `noindex` và không phải route fallback.
- Locale thuộc `PageSeo::indexableLocales()`: locale mặc định và các locale đang bật có ít nhất một nội dung đã dịch thật sự.
- Nếu có SEO entry thì phải có bản dịch đúng locale đang sống và `is_indexable` khác `false`.
- Ở locale phụ, trang phải có nội dung đã dịch theo `TranslatedContent::has()`.
- Không phải hub rỗng (`PageSeo::emptyHubs()`): hub tour, du thuyền, cẩm nang hoặc dịch vụ chưa có nội dung xuất bản.
- Không phải danh mục rỗng (`PageSeo::emptyCategories()`): điểm đến (`country`), chủ đề tour (`tour_category`), loại du thuyền (`cruise_type`), danh mục dịch vụ (`service_category`) và chuyên mục cẩm nang (`blog_category`) chưa có mục nào được xuất bản. Cách xác định khớp với truy vấn của trang danh sách, kể cả các bảng pivot `package_country`, `package_tour_category` và `service_category_service`.

Hub và danh mục rỗng vẫn mở được (HTTP 200) nhưng trả `noindex, follow`, không có trong sitemap và bị ẩn khỏi menu chính, sidebar cẩm nang, footer và khối điểm đến trang chủ. Footer không còn lấy liên kết viết cứng từ seed: mỗi cột được dựng từ nội dung đang xuất bản của dự án (trang giới thiệu, tour hoặc sản phẩm nổi bật, điểm đến hoặc cụm dịch vụ đang có nội dung, bài cẩm nang). Ba cột nội dung dùng ảnh thu nhỏ và tiêu đề tối đa 2 dòng. Điểm đến thiếu banner lấy ảnh tour thuộc điểm đó, và lưới cột giãn hết chiều ngang theo số cột đang có. Liên kết chỉ dùng `slug_full` đang sống; hub đã tắt, trang rỗng và URL seed cũ không được đưa vào footer. Khi có nội dung được xuất bản, `HtmlCacheInvalidator` xóa cache `seo:empty_hubs:*` và `seo:empty_categories:*`, trang tự quay lại trạng thái index. Dự án chưa có nội dung nào thì không áp dụng quy tắc này để giữ giao diện mẫu.

`TranslatedContent` xác định nội dung đã dịch thật sự ở các locale phụ. Một tour, dịch vụ hoặc bài viết được tính khi đã xuất bản và có tiêu đề ở locale đó. Hub và danh mục được tính khi chứa ít nhất một mục đã dịch. Trang đội ngũ chỉ được tính ở locale đã có nội dung khác được dịch. Trang tĩnh không bị giới hạn. Kết quả được cache 10 phút tại `seo:translated:{project}`. Trang chỉ có SEO ở locale phụ mà chưa dịch nội dung vẫn mở được với `noindex, follow`, không xuất hiện trong sitemap và `hreflang`; dữ liệu SEO được giữ nguyên và trang tự được index khi nội dung được dịch.

Trang tìm kiếm, trang 404 và trang hiển thị nội dung fallback từ ngôn ngữ khác luôn `noindex, follow`. `/api/*`, `/currency/*` và `/leads/*` trả header `X-Robots-Tag`.

### Heading

Mỗi trang có đúng một H1. `blog_html_block()` và `rich_body_html()` hạ H1 trong nội dung xuống H2. Hero slider chỉ dùng H1 cho slide có tiêu đề đầu tiên.

---

## 1e. Sitemap và robots.txt

- `/sitemap.xml` là sitemap index phẳng, trỏ thẳng tới `/sitemap/{nhóm}_{lang}_{trang}.xml`, ví dụ `/sitemap/pages_vi.xml` và `/sitemap/service_stay_vi_1.xml`. XML bỏ ký tự điều khiển không hợp lệ. Phản hồi gửi `X-Robots-Tag: noindex, follow`.
- URL cũ `/sitemap/{lang}.xml` và `/sitemap/{lang}/{file}.xml` chuyển 301 sang file mới khi file mới đã được công bố. Nếu lượt generate lỗi, file cũ vẫn được phục vụ.
- Chỉ sinh cho các locale trong `PageSeo::indexableLocales()`.
- Bỏ qua hub rỗng, danh mục rỗng, entity không tồn tại hoặc chưa xuất bản, slug `__trashed-`/`__orphaned-`, entry có `canonical_url` riêng và URL trùng.
- Bỏ qua toàn bộ nhánh của hub đã tắt và entity không thuộc dự án hiện tại.
- Ở locale phụ chỉ đưa vào các trang có nội dung đã dịch (`TranslatedContent`).
- `lastmod` của file con là ngày mới nhất trong file; trang tĩnh không ghi `lastmod`.
- Lệnh: `php artisan sitemap:generate [--project=code]` và `php artisan sitemap:verify [--project=code]`. Scheduler chạy `sitemap:generate` lúc 02:30 hằng ngày.
- `robots.txt` chặn `/currency/` và `/leads/`, đồng thời khai báo sitemap của domain chuẩn. `/api/` vẫn được crawl để bot render được bộ lọc.

---

## 1f. Routing, redirect và liên kết nội bộ

`RoutingController`:

1. Đuôi file tĩnh không tồn tại trả 404 ngay.
2. `SeoService::findBySlugFull()` chỉ tra trong project hiện tại theo chuỗi locale.
3. Trang thuộc hub đã tắt trả 404.
4. Nếu URL khớp bản dịch ngôn ngữ khác trong khi locale hiện tại có URL riêng, trả 301 về URL chuẩn.
5. Entity chưa xuất bản, bị tắt hoặc đã bị xóa trả 404.
6. URL cũ được `InternalLinkResolver::aliasFor()` nhận diện và 301 về URL đang sống. URL của danh mục đã xóa được 301 về hub nếu các trang con cũ của danh mục đó đã có redirect sang trang đang sống.
7. Các route fallback còn lại chỉ nhận tối đa 2 segment sau hub và luôn `noindex`.

`CheckRedirect`:

- 301 các biến thể URL về dạng chuẩn: dấu `/` cuối, `//`, chữ hoa và tiền tố locale mặc định (`/vi/…`). Query string được giữ nguyên. Các đường dẫn hệ thống (`api`, `admin`, `he-thong`, `storage`, `baseos`…) và đường dẫn có đuôi file được bỏ qua.
- Tra `redirect_info` theo index `(project_id, url_old)`, gộp chuỗi redirect thành một bước và bỏ qua redirect đang che một URL SEO còn sống.
- Nếu đích redirect không còn sống, dùng `InternalLinkResolver` để tìm trang thay thế; không có thì bỏ qua redirect.
- `createRedirect301()` xóa redirect cũ có `url_old` trùng URL mới.

Liên kết trong Blade:

| Hàm | Dùng khi |
|---|---|
| `seo_link($item, $route, $params)` | Link tới item view-data; ưu tiên `slugFull` đã lưu |
| `locale_route($name, $params)` | Named route. Route SEO không resolve được sẽ về hub tương ứng, không sinh URL `/__seo/` |
| `internal_links()->resolve($url, $localize)` | URL lưu trong DB hoặc nội dung; trả `null` nếu trang đích không còn |
| `internal_links()->fromRoute($name, $params)` | Route từ seed/CMS; trả `null` nếu trang đích không còn |
| `blog_inline_link_url($link)` | Link trong block `links` của bài viết |
| `live_listing_url($url)` | Trả `null` nếu trang đích không còn hoặc là danh sách rỗng; dùng cho breadcrumb điểm đến và liên kết tour trong cẩm nang |

`InternalLinkResolver` dựng chỉ mục URL SEO và redirect của project, cache 10 phút và tự đổi khóa khi nội dung project thay đổi. Resolver đi theo chuỗi redirect, nhận diện URL seed cũ (`/tours`, `/cruises`, `/cam-nang-du-lich`, `/diem-den/{slug}`) và slug bài viết thiếu tiền tố hub (kể cả hậu tố timestamp).

- `HtmlCacheService` chuẩn hoá mọi `<a href>` nội bộ trong HTML trước khi lưu cache.
- Nội dung bài viết và mô tả (`blog_rich_text`, `blog_html_block`, `rich_body_html`) gỡ thẻ `<a>` khi trang đích không còn, thuộc hub đã tắt hoặc là danh sách rỗng, và giữ nguyên chữ. `rel="noopener noreferrer"` trên liên kết nội bộ được bỏ.
- Footer chỉ hiển thị link còn sống và có bản dịch đúng locale. Link tới tour/bài viết dùng tiêu đề thật; cột thiếu link được bù bằng nội dung cùng loại đang xuất bản.
- CTA trang chủ và hero pill dùng resolver. Pill chưa gắn đích, có đích không còn tồn tại hoặc trỏ tới danh sách rỗng sẽ bị ẩn.
- Dữ liệu mẫu (`SampleData`) cho catalog chỉ dùng khi project chưa có bất kỳ tour, dịch vụ hay bài viết nào được xuất bản.

## 2. Organization (bắt buộc sitewide)

Layout gọi **2 script riêng** (root `@type`, không chỉ nằm trong `@graph`):

```blade
{!! schema_ld(schema()->organization()) !!}
{!! schema_ld(schema()->website()) !!}
```

Organization:

```json
{
  "@context": "https://schema.org",
  "@type": ["Organization", "TravelAgency"],
  "@id": "https://example.com/#organization",
  "name": "ViTravel",
  "url": "https://example.com/",
  "telephone": "…",
  "email": "…",
  "address": { "@type": "PostalAddress", "…" },
  "contactPoint": { "@type": "ContactPoint", "…" }
}
```

**Lưu ý kiểm tra:** Google Rich Results Test thường **không liệt kê Organization** như một “rich result” (FAQ/Product…). Hãy dùng:

1. View Source → Ctrl+F `Organization`
2. [Schema Markup Validator](https://validator.schema.org/)
3. DevTools → Elements → `script[type="application/ld+json"]`

Nguồn dữ liệu: **`company_profiles`** (per project) qua `CompanyProfile::contact()` / helpers `site_brand()`, `seo_home_title()`, `seo_default_description()`, `apply_site_brand()`.  
`config/seo.php` → `site` (`SEO_SITE_*`) chỉ là **fallback** khi DB trống — `SchemaService::siteConfig()` **ưu tiên CompanyProfile** (không để `SEO_SITE_NAME=ViTravel` ghi đè WebSite/OG trên domain dự án khác).

Hub SEO defaults trong `config/seo.hubs.*.default_seo_*` dùng placeholder `:brand` (runtime → tên dự án). Copy cũ còn «ViTravel» cũng được `apply_site_brand()` thay khi đọc hub / chrome / home sections.

---

## 3. API Blade

```blade
{!! schema_ld(schema()->organization()) !!}
{!! schema_ld(schema()->breadcrumbList($items)) !!}
{!! schema_ld(schema()->faqPage($faqs)) !!}
{!! schema_ld(schema()->touristTrip($item, $url, $isCruise)) !!}
{!! schema_ld(schema()->article($article, $url)) !!}
```

- Dùng **`schema_ld()`** (PHP helper) — không phụ thuộc Blade component prop (tránh xung đột `data`).
- Image / URL luôn absolute `https://…`; trang chi tiết truyền `canonical_url()`
- JSON-LD được xuất gọn trên một dòng
- `inLanguage` lấy từ `languages.hreflang`
- `TouristTrip` không xuất `aggregateRating` vì schema.org không hỗ trợ thuộc tính này cho kiểu đó
- `BreadcrumbList` bỏ mục giữa không có URL; mục cuối dùng canonical
- `FAQPage` bỏ câu hỏi hoặc câu trả lời rỗng; `ItemList` rỗng không xuất
- `headline` của Article tối đa 110 ký tự; ngày không hợp lệ bị bỏ qua

---

## 4. Checklist Rich Results

1. View Source trang chủ → tìm `"Organization"` trong JSON-LD
2. Google Rich Results Test / Schema Markup Validator
3. Article: publisher trỏ `@id` Organization (không nhân bản tên rời)
4. Tour hub (slug_full hiện tại, mặc định `/tours`): BreadcrumbList + FAQ; listing country/detail tương tự
5. Contact: Local TravelAgency per office + Organization sitewide
6. Mọi URL trong sitemap trả 200, có một H1, canonical tự trỏ và hreflang hai chiều
7. Không có link nội bộ trỏ tới 301/404 hoặc `/__seo/`

---

## 5. Liên kết

- Company (hotline / social / Organization): `config/company.php`
- Config SEO meta: `config/seo.php`
- Service: `app/Services/SchemaService.php`, `app/Services/PageSeo.php`, `app/Services/InternalLinkResolver.php`
- Helpers: `schema()`, `schema_ld()`, `company()`, `page_seo()`, `seo_link()`, `internal_links()` trong `app/helpers.php`
- Hiệu năng render: [`optimize/06-server-rendering.md`](optimize/06-server-rendering.md)
- Layout: `resources/views/layouts/app.blade.php`
