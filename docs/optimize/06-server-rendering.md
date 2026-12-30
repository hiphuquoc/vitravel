# Render phía server, truy vấn DB và HTML cache

Tài liệu này mô tả các tối ưu phía server cho trang public và kết quả đo trước/sau. Phần SEO kỹ thuật nằm ở [09-seo-technical.md](../09-seo-technical.md).

## 1. Kết quả đo

Môi trường đo: container Docker cục bộ (PHP 8.4 FPM + Nginx, `APP_DEBUG=false`, không có APCu) chạy trên bản sao dữ liệu production của 14 dự án. Bộ đo gồm 61 URL của `phuquoc` và `hihalong`, mỗi file sitemap lấy một URL cộng hai trang chủ, gọi tuần tự. Cùng một bộ URL và cùng môi trường cho cả hai lần đo.

| Chỉ số | Trước | Sau (tắt HTML cache) | Sau (HTML cache HIT) |
|---|---:|---:|---:|
| Thời gian phản hồi p50 | 0,243 s | 0,123 s | 0,031 s |
| Thời gian phản hồi p95 | 0,366 s | 0,177 s | 0,041 s |
| Chậm nhất | 0,925 s | 0,231 s | 0,057 s |
| Tổng 61 trang | 16,82 s | 7,98 s | 1,94 s |
| Dung lượng HTML trung bình | 383 KB | 214 KB | 214 KB |
| HTML sau gzip trung bình | 42 KB | 31 KB | 31 KB |

| Trang | Số truy vấn trước | Số truy vấn sau |
|---|---:|---:|
| Trang chủ phuquoc.net | 381 | 139 (đã gồm khối nổi bật render sẵn) |
| `/luu-tru` | 1.358 | 94 |

Trang lớn nhất giảm từ khoảng 1.007 KB xuống 762 KB.

Trên 1.004 URL từng được crawl ở production (trước đó có 3 lỗi 500 và 3 lỗi 404), kết quả sau tối ưu là 927 trang 200 và 77 chuyển hướng 301; cả 77 đích chuyển hướng đều trả 200. Mọi trang 200 có đúng một H1 và có meta description. Mức nền của framework trong môi trường đo (route `/up`) khoảng 0,019 s, nên thời gian HIT gần chạm giới hạn của môi trường này. Con số tuyệt đối trên VPS sẽ khác; nên đo lại sau khi deploy.

### Đo trên toàn bộ 14 dự án

Lần đo thứ hai so sánh mã nguồn đang chạy trên production (`c2b266c`, dữ liệu gốc) với mã nguồn mới (dữ liệu đã qua migration hợp nhất hub). Hai bản chạy trong hai container giống hệt nhau trên cùng máy, `APP_ENV=production`. Bộ đo gồm 83 URL thuộc 14 dự án, gọi tuần tự sau khi đã làm nóng cache. Bảng dưới tính trên 81 URL mà cả hai bản đều trả 200; 2 URL còn lại trả lỗi 500 ở bản cũ và 200 ở bản mới.

| Chỉ số | Bản cũ | Bản mới (tắt HTML cache) | Bản mới (HTML cache HIT) |
|---|---:|---:|---:|
| Thời gian phản hồi p50 | 0,553 s | 0,258 s | 0,047 s |
| Thời gian phản hồi p95 | 1,246 s | 0,501 s | 0,054 s |
| Tổng 81 trang | 51,61 s | 23,86 s | 3,69 s |
| Dung lượng HTML trung bình | 410 KB | 239 KB | 239 KB |

Lưu hub lưu trú trong admin giảm từ khoảng 4–7 giây xuống 0,4–0,7 giây.

Crawl toàn bộ sitemap của 14 dự án sau khi hợp nhất hub: 7.584/7.584 URL trả 200, đều có canonical tự trỏ, đúng một H1, title và description. Các liên kết nội bộ nằm ngoài sitemap đều trả 200 với `noindex` (tìm kiếm, trang chưa dịch, bộ lọc cẩm nang).

Footer public được cache cùng `rememberShared()`. Khi dự án chưa có loại du thuyền, trang danh sách không còn đọc `seoTitle` từ seed thiếu trường này.

## 2. Giảm truy vấn cơ sở dữ liệu

- `Language::idByCode()`, `byCode()`, `default()`, `active()` dùng chung danh sách ngôn ngữ đã nạp một lần trong request.
- `SchemaMemo` ghi nhớ kết quả kiểm tra bảng/cột và lưu các kết quả dương vào `storage/framework/schema-memo-*.json` trong 1 giờ.
- `ViewDataService::remember()` ghi nhớ dữ liệu trong một request: điểm đến, chủ đề tour, loại du thuyền, danh mục dịch vụ, chuyên mục cẩm nang, số đếm, tour nổi bật.
- `ViewDataService::rememberShared()` lưu dữ liệu dùng chung giữa các request (footer) trong 10 phút. Khóa cache gồm dự án, locale, origin và dấu thời gian vô hiệu của `HtmlCacheInvalidator`.
- `SeoService::seoSlugFullByTypeAndSlug()` nạp trước chỉ mục slug của cả dự án thay vì truy vấn từng slug.
- Danh sách tour và bài viết chỉ nạp ảnh bìa và các cột cần cho thẻ (`packageListingQuery()`, `articleCardQuery()`, `coverOnly()`).
- `servicesForListing()` lọc và phân trang trong SQL, không nạp toàn bộ danh mục vào bộ nhớ.
- Trang chi tiết dùng lại entity mà `RoutingController` đã tìm thấy (`routedReference()`).
- `listingHub()` chỉ đọc, không tạo bản ghi hub khi render trang public.
- `CheckRedirect` tra cứu redirect bằng truy vấn có chỉ mục.
- `SeoService::cascadeSlugFullChildren()` tính URL cha một lần cho mỗi cấp và chỉ đi tiếp vào các nút có trang con.
- `SeoService::rebuildServicesSeoTree()` bỏ qua các dịch vụ đã có cây URL đúng.

Migration `2026_12_29_220000_add_public_query_indexes` thêm các chỉ mục sau. Migration bỏ qua chỉ mục đã tồn tại hoặc bảng chưa có.

| Chỉ mục | Bảng | Cột |
|---|---|---|
| `idx_services_proj_cluster_status_sort` | `services` | `project_id, cluster, status, sort, id` |
| `idx_services_proj_cat_status_sort` | `services` | `project_id, service_category_id, status, sort, id` |
| `idx_service_options_service_price` | `service_options` | `service_id, price_from` |
| `idx_packages_proj_type_status_sort` | `packages` | `project_id, type, status, sort` |
| `idx_articles_proj_status_pub` | `articles` | `project_id, status, published_at` |
| `idx_seo_entries_proj_type` | `seo_entries` | `project_id, type` |
| `idx_seo_trans_proj_status_lang` | `seo_entry_translations` | `project_id, status, language_id` |
| `idx_redirect_info_proj_old` | `redirect_info` | `project_id, url_old` |

## 3. Giảm dung lượng HTML

- `HtmlCompactor` gộp khoảng trắng thụt lề thành một ký tự xuống dòng, giữ nguyên nội dung `pre`, `textarea`, `script`, `style`. Tắt bằng `HTML_COMPACT=false`.
- `x-icon` xuất SVG trên một dòng.
- Bộ chọn ngôn ngữ và tiền tệ bản di động được nhân bản từ bản desktop bằng JavaScript, nên danh sách chỉ xuất hiện một lần trong HTML.
- Modal hạng phòng chỉ nhận các trường cần hiển thị qua `<script type="application/json" id="stay-rooms-data">`. Các mức giá trùng nhau được gộp, mức giá không có giá bị bỏ.
- JSON-LD xuất dạng gọn và `ItemList` giới hạn 30 mục.
- Khối nổi bật trang chủ và khối liên quan ở trang chi tiết được render sẵn ở server, nên trình thu thập thấy liên kết ngay và trình duyệt không phải gọi thêm API.

## 4. HTML cache

| Biến môi trường | Mặc định | Ý nghĩa |
|---|---|---|
| `APP_CACHE_HTML` | `false` | Bật cache HTML toàn trang |
| `HTML_CACHE_TTL` | `86400` | Thời gian sống của file cache (giây) |
| `HTML_CACHE_AUTO_INVALIDATE` | `true` | Tự vô hiệu cache khi dữ liệu thay đổi |
| `HTML_CACHE_GZIP` | `true` | Lưu file cache dạng gzip |
| `HTML_COMPACT` | `true` | Gộp khoảng trắng HTML |

File cache nằm ở `storage/app/private/public/caches/{project}/{origin}/{key}.html.gz`. Khóa gồm locale và tiền tệ. Header `X-Html-Cache` cho biết trạng thái: `HIT`, `MISS`, `BYPASS` hoặc `OFF`.

Request được render trực tiếp (`BYPASS`) khi:

- phương thức không phải GET/HEAD;
- có tham số lọc hoặc sắp xếp danh sách (`ListingChrome::QUERY_KEYS`) hay `preview`;
- session có thông báo flash, lỗi form hoặc dữ liệu nhập cũ.

CSRF token được thay bằng placeholder khi lưu và được chèn lại token của phiên hiện tại khi trả về, nên form trên trang cache vẫn gửi được.

### Vô hiệu tự động

`HtmlCacheInvalidator` theo dõi mọi lệnh `insert`, `update`, `delete`, `replace` đi qua Laravel. Cuối request, job hoặc lệnh artisan, nó ghi dấu thời gian vào `storage/framework/html-cache-stamps/{project}`. File cache cũ hơn dấu này bị bỏ qua và được render lại.

- Thay đổi trong một dự án chỉ vô hiệu cache của dự án đó.
- Thay đổi không có ngữ cảnh dự án, hoặc trên `languages`, `projects`, `project_domains`, `stay_*`, `currenc*` vô hiệu toàn bộ (`_all`).
- Bỏ qua các bảng vận hành: session, cache, queue, token, người dùng, lead, log, job crawl lưu trú và bình luận mới chờ duyệt.
- Thay đổi nội dung và bản dịch cũng xóa cache SEO (`seo:translated:*`, locale được index, hub và danh mục rỗng).
- Bật hoặc tắt hub gọi `HtmlCacheInvalidator::invalidateProject()`.

Sửa dữ liệu trực tiếp bằng SQL ngoài Laravel không kích hoạt cơ chế này. Khi đó chạy `php artisan html-cache:clear` hoặc `php artisan html-cache:clear {project}`.

## 5. Độ ổn định

- Tham số query và cookie dạng mảng bất thường được lọc ở `ResolveProjectFromHost`.
- Controller trang public xử lý an toàn dữ liệu thiếu (danh mục, điểm đến, tiêu đề SEO).
- `RoutingController` trả 404 ngay cho đường dẫn có đuôi file tĩnh.
- Dữ liệu mẫu (`SampleData`) chỉ dùng khi dự án chưa có nội dung xuất bản.
- `StayTaxon` khai báo rõ bảng `stay_taxons`, sửa lỗi 500 ở API taxon của admin.
- FAQ của tour được lưu với morph alias `package` và `project_id`, nên không còn sinh bản trùng mỗi lần lưu.
- Nhập bài viết từ BaseOS ưu tiên tìm theo `baseos_content_id` để tránh lỗi trùng khóa.
- Email mẫu có đuôi `.dev`, `.local`, `.test` của thành viên đội ngũ không hiển thị công khai.

## 6. Khi phát triển thêm

- Thêm dữ liệu dùng ở nhiều component thì bọc bằng `remember()`.
- Cache qua nhiều request chỉ lưu mảng hoặc giá trị đơn, vì cấu hình cache không cho phép đối tượng đã serialize.
- Nếu trang public đọc thêm tham số query mới, thêm tham số đó vào `ListingChrome::QUERY_KEYS` để tránh lưu nhầm vào cache.
- Bảng vận hành mới được ghi thường xuyên nên thêm vào danh sách bỏ qua của `HtmlCacheInvalidator`.
