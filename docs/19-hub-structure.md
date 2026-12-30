# 19 — Cấu trúc hub cố định

Mọi dự án dùng chung một cấu trúc gồm 9 hub. Dự án không dùng nhánh nào thì tắt hub đó ngay trong trang quản trị của hub. Tắt hub ẩn toàn bộ nhánh khỏi website và giữ nguyên dữ liệu.

Nguồn định nghĩa: `App\Support\HubRegistry::BRANCHES`, `config/seo.php` (`hubs`, `types`) và `config/services_catalog.php`. Phía admin: `src/lib/nav.ts` trong repo admin.

## 1. Danh sách hub

| Hub | Tên | Slug mặc định | Cụm dịch vụ | Trang con (SEO type) |
|---|---|---|---|---|
| `tours_hub` | Hub Tour | `/tours` | — | `country`, `tour_category`, `package_tour` |
| `cruises_hub` | Hub Du thuyền | `/cruises` | — | `cruise_type`, `package_cruise` |
| `trains_hub` | Hub Di chuyển | `/ve-tau-cao-toc` | `train` | `service_category`, `service` |
| `flights_hub` | Hub Vé máy bay | `/ve-may-bay` | `flight` | `service_category`, `service` |
| `stays_hub` | Hub Lưu trú | `/luu-tru` | `stay` | `service_category`, `service` |
| `experiences_hub` | Hub Vui chơi | `/ve-vui-choi` | `experience` | `service_category`, `service` |
| `extras_hub` | Hub Dịch vụ khác | `/dich-vu-khac` | `other` | `service_category`, `service` |
| `guide_hub` | Hub Cẩm nang | `/cam-nang-du-lich` | — | `blog_category`, `article` |
| `team_hub` | Hub Đội ngũ | `/doi-ngu` | — | `team_member` |

- Mỗi dự án có thể đổi slug, tiêu đề, banner và nội dung của hub. Riêng `team_hub` luôn giữ `/doi-ngu` vì đây là route cố định.
- Cụm cũ `ferry` và hub `ferries_hub` đã gộp vào `train` / `trains_hub`. `services_catalog.legacy_clusters`, `legacy_hubs` và `legacy_hub_slugs` giữ ánh xạ để URL, seed và liên kết cũ vẫn hoạt động.
- Seed dự án chỉ tùy biến nhãn và biểu tượng của cụm dịch vụ. Seed không quyết định cụm nào tồn tại. Dự án có biểu tượng `ship` ở cụm `train` được hiển thị theo phong cách đảo.

## 2. Quản trị

Menu admin luôn hiển thị đủ 9 nhóm hub theo cùng thứ tự cho mọi dự án. Mỗi nhóm gồm trang chi tiết, danh mục (nếu có) và trang Hub tại `/settings/hubs/{hubKey}/`.

Trong trang Hub, mục **Trạng thái hub** có công tắc bật/tắt. Công tắc hiển thị số nội dung đang xuất bản và các loại trang con bị ảnh hưởng, đồng thời hỏi xác nhận trước khi tắt. Cần quyền `settings.update`.

Nhóm menu của hub đã tắt được gắn hậu tố `(đã tắt)` và vẫn mở được để chỉnh sửa hoặc bật lại. Bảng điều khiển chỉ liệt kê các cụm dịch vụ đang bật.

Khi lưu hub:

- Chỉ cây URL của chính nhánh đó được kiểm tra lại.
- Dịch vụ đã nằm dưới hub hoặc dưới một danh mục cùng nhánh giữ nguyên trang cha và URL hiện tại.
- Chỉ khi đổi slug của hub thì URL con mới được cập nhật theo, kèm chuyển hướng 301.

## 3. Hành vi khi tắt hub

Danh sách hub đã tắt lưu trong `projects.config.disabled_hubs`, ví dụ `{"disabled_hubs": ["cruises_hub"]}`. Không có khóa này nghĩa là mọi hub đều bật. Các thao tác cập nhật dự án khác giữ nguyên khóa này.

| Thành phần | Hành vi |
|---|---|
| URL của hub và trang con | Trả 404 (`RoutingController`, `PageController::team`) |
| Sitemap | Loại toàn bộ nhánh; sinh lại ngay sau khi đổi trạng thái |
| Menu, footer, trang chủ, hero pill, tìm kiếm | Ẩn liên kết và nội dung của nhánh. Footer lấy tour, điểm đến, cụm dịch vụ và bài viết đang xuất bản của dự án, không dùng slug seed. Ba cột nội dung hiện ảnh thu nhỏ và tiêu đề tối đa 2 dòng; điểm đến thiếu banner lấy ảnh tour thuộc điểm đó |
| Liên kết trong bài viết | Gỡ thẻ `<a>` trỏ tới nhánh đã tắt, giữ nguyên chữ |
| Redirect cũ | Không chuyển hướng tới trang thuộc nhánh đã tắt |
| API danh sách `/api/listings/*` | Không trả nội dung của nhánh |
| Admin | Vẫn xem và sửa được toàn bộ dữ liệu |

`ResolveProjectFromHost` bật bộ lọc công khai (`HubRegistry::enablePublicScope()`) cho request website. `AppServiceProvider` đăng ký global scope `hub_{hubKey}` trên `Package`, `TourCategory`, `CruiseType`, `Article`, `BlogCategory`, `TeamMember`, `Service` và `ServiceCategory`. Scope chỉ có hiệu lực trong request công khai, nên admin, job và lệnh artisan vẫn thấy đủ dữ liệu.

`Country` không bị lọc bằng scope vì dịch vụ và bài viết vẫn tham chiếu điểm đến. Trang điểm đến vẫn trả 404 và các liên kết tới điểm đến bị ẩn khi `tours_hub` tắt.

`HubRegistry::setEnabled()` xóa cache SEO và HTML cache của dự án rồi đưa `GenerateProjectSitemapJob` vào hàng đợi. Bật lại hub khôi phục nguyên trạng URL, nội dung và sitemap.

## 4. Menu công khai

- Mỗi dự án có menu tùy chỉnh đều có đủ 5 mục cụm dịch vụ trong `navigation_items`. Mục mới được thêm ở trạng thái ẩn.
- Cụm dịch vụ đang bật và có nội dung nhưng không có mục riêng trên thanh menu sẽ xuất hiện bên trong menu **Dịch vụ** (`other`). Nếu menu Dịch vụ không hiển thị, cụm đó có mục riêng.
- Hub hoặc danh mục chưa có nội dung xuất bản vẫn mở được nhưng trả `noindex` và không nằm trong menu hay sitemap. Nên tắt hẳn các hub mà dự án không dùng.

## 5. Migration dữ liệu

Migration `2026_12_30_080000_unify_hub_structure` chạy trong một transaction. Mọi bản ghi bị xóa và giá trị cũ của các bản ghi bị sửa được lưu vào `storage/app/migration-backups/unify_hub_structure_{timestamp}.json`. `down()` không tự hoàn tác; cần sao lưu cơ sở dữ liệu trước khi chạy trên production.

| Bước | Nội dung | Kết quả trên bản sao production |
|---|---|---|
| `detachLegacySeo` | Tách SEO của bản ghi legacy (`project_id` NULL) bị gắn nhầm vào một dự án | 114 SEO, 1 trang FAQ |
| `mergeTransportHub` | Gộp `ferries_hub` và `trains_hub`. Giữ hub đang được dùng nhiều hơn, chuyển ảnh, bản dịch thiếu, FAQ và trang con sang hub giữ lại, tạo 301 | 6 dự án giữ nội dung ferry, 8 giữ train; chuyển 26 danh mục và 46 dịch vụ; 85 redirect |
| `completeNavigation` | Đổi mục menu `ferry` thành `train` và bổ sung mục cụm còn thiếu ở trạng thái ẩn | 6 đổi tên, 10 thêm mới |
| `repairPackageFaqs` | Sửa FAQ tour lưu sai `faqable_type`, giữ lần lưu mới nhất | Khôi phục 1.823, xóa 2.511 bản trùng |
| `removeDuplicateArticles` | Xóa bài viết trùng hoàn toàn nội dung và không còn URL sống | 8 bài |
| `restoreParkedSlugs` | Khôi phục URL bị park của nội dung đang xuất bản | 14 URL |
| `alignChildPaths` | Đưa URL trang con về đúng tiền tố trang cha, kèm 301 | 464 URL |
| `cleanRedirects` | Xóa redirect trỏ tới URL park, redirect trùng và gộp chuỗi | 21 + 5 xóa, 5 gộp |
| `promoteProductionDomains` | Trên production, đặt domain thật làm domain chính thay cho `.dev` | 6 dự án |

Sau migration, chạy `php artisan sitemap:generate` và `php artisan html-cache:clear`.

## 6. Khi phát triển thêm

- Kiểm tra trạng thái hub bằng `hub_enabled('tours_hub')` trong Blade hoặc `HubRegistry::isEnabled()`.
- Truy vấn thô bằng `DB::table()` trên trang công khai không đi qua global scope; cần tự lọc theo `HubRegistry::disabledReferences()` hoặc `HubRegistry::isClusterEnabled()`.
- Liên kết mới nên đi qua `InternalLinkResolver` để tự ẩn khi đích thuộc nhánh đã tắt.
- Thêm hub mới cần cập nhật đồng thời `HubRegistry::BRANCHES`, `config/seo.php`, `config/services_catalog.php` (nếu là dịch vụ), `config/sitemap.php`, `ListingHubController`, `RoutingController` và `src/lib/nav.ts` của admin.
