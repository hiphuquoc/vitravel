# Trang chủ (home)

**Nguồn:** `optimize/home_desktop.json`  
**Form factor:** desktop · Lighthouse 13

## Điểm số (trước tối ưu pass này)

| Category | Score |
|----------|------:|
| Performance | 59 |
| Accessibility | 92 |
| Best Practices | 96 |
| SEO | 100 |

| Metric | Giá trị | Ghi chú |
|--------|---------|---------|
| TTFB | ~1.23s | HTML cache / origin |
| FCP | 0.8s | |
| LCP | 1.2s | Hero (CSS bg trước đây) |
| SI | 2.7s | |
| TBT | **1.57s** | Featured XHR sớm + nhiễu extension |
| CLS | 0.085 | Skeleton grid ≠ carousel |

Ignore unused JS/CSS `chrome-extension://`.

## Kiến trúc tải (sau tối ưu)

| Vùng | Chiến lược |
|------|------------|
| Hero + USP + company intro | **SSR** — LCP hero = `<img>` slide 0 + preload |
| Tour / cruise / transport featured | **SSR** card compact (`partials/home-featured` với `items`) |
| Support curated | **SSR** card compact; khối rỗng được ẩn |
| Destinations / videos / team / reviews | **SSR** dưới fold + `cv-auto` / lazy img |

Featured được render sẵn để bot đọc được liên kết nội bộ và trình duyệt không phải gọi thêm XHR. Dữ liệu dùng `mapPackageCard` / `mapService(..., false)` và chỉ nạp ảnh cover. `partials/home-featured` vẫn hỗ trợ chế độ AJAX khi không truyền `items`.

## Đã xử lý trong code

| Vấn đề | Thay đổi |
|--------|----------|
| Featured chỉ có sau khi chạy JS | SSR card compact, ẩn khối rỗng |
| Header và trang chủ nạp featured tours hai lần | `featuredTours()` memo trong request |
| Nhiều H1 trong hero slider | Chỉ slide có tiêu đề đầu tiên là H1 |
| Link CTA / pill trỏ URL seed cũ | `InternalLinkResolver` chuẩn hoá về URL đang sống |
| `homeSection()` N query | `homeSections()` memo 1 lần |
| LCP hero CSS background | Slide 0 → `<picture>/<img fetchpriority=high>` |
| Featured API map nặng | `mapPackageCard` / `mapService(false)` |

## Phân luồng chờ (UX)

1. **Paint ngay:** header + hero img + USP  
2. **Dưới fold:** các khối featured đã có sẵn trong HTML, ảnh lazy-load  

## Không xử lý hết bằng code

| Vấn đề | Phương án |
|--------|-----------|
| TTFB HTML home | HTML cache hit + CDN — [04-shared-infrastructure.md](./04-shared-infrastructure.md) |
| Hero / dest ảnh GCS lớn | Variant đúng kích thước; TTL bucket |
| Font `/build` TTL 0 | Nginx immutable |
| Videos / testimonials SSR vẫn nặng | Giữ SSR để bot đọc nội dung; giảm chi phí bằng HTML cache |
| Unused JS/CSS extension | Đo lại tắt extension |

## Đo lại

1. `npm run build` (Node 20+)  
2. `php artisan html-cache:clear`  
3. Lighthouse profile sạch → cập nhật `optimize/home_desktop.json`  
4. Kiểm tra Network: trang chủ không gọi `/api/listings/featured-*`  
