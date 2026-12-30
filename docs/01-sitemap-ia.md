# Sitemap & Kiến trúc thông tin (IA)

Dựa trên khảo sát cấu trúc URL/menu của autourasia.com và đối chiếu trực quan với ảnh chụp thực tế autourasia.it (xem `06-tham-chieu-hinh-anh.md`).

## 1. Menu chính (Header Navigation)

### 1.0 ViTravel — triển khai thực tế (`headerMain`, 2026-07)

Header public ViTravel **khác** bản autourasia.it khảo sát: nav chính gọn, ưu tiên sản phẩm + dịch vụ.

```
Trang chủ (logo)
Điểm đến ▾          → mega menu quốc gia tour (/tours/…)
Du thuyền ▾           → mega menu loại cruise (/cruises/…)
Di chuyển ▾           → cụm train   (hub /ve-tau-cao-toc)
Máy bay ▾             → cụm flight  (hub /ve-may-bay)
Lưu trú ▾             → cụm stay    (hub /luu-tru)
Vui chơi ▾            → cụm experience (hub /ve-vui-choi)
Dịch vụ ▾             → cụm other   (hub /dich-vu-khac)
☰ (icon list)         → drawer "Thêm": Cẩm nang (+ quốc gia), Video, Gallery,
                        Về chúng tôi, Liên hệ, Đội ngũ, Cảm nhận KH
[Tour riêng]          → CTA header (customize tour)
```

Mỗi cụm dịch vụ: link hub + danh sách `service_category` con (count badge). Cẩm nang / About / Contact **không** còn trên hàng nav chính — gom vào `.header-more-btn` + `.header-more-panel`. Mobile: cùng cấu trúc trong drawer.

Config nav: `config/services_catalog.php` (`clusters`, `hub_to_cluster`); label hiển thị lấy từ menu của dự án hoặc seed `service_clusters`.

Cấu trúc hub cố định cho mọi dự án. Hub đã tắt bị ẩn khỏi menu. Cụm dịch vụ có nội dung nhưng không có mục riêng trên thanh menu được đưa vào menu Dịch vụ. Chi tiết: [`19-hub-structure.md`](19-hub-structure.md).

**Tham khảo autourasia.it (khảo sát gốc):**

```
HOME
DESTINAZIONI ▾        → mega menu, chia theo quốc gia (tương đương "Tours" ở bản .com)
CROCIERE ▾             → mega menu Cruises
COSE DA FARE ▾         → mega menu Travel Guide / Blog
CHI SIAMO              → About Us (link thẳng, không dropdown trong ảnh — có thể có dropdown ẩn)
CONTATTACI             → Contact
🔍 (icon search)
[Personalizza il tour] → nút CTA nổi bật (button màu cam/đỏ), luôn hiển thị
🇫🇷 FR | 🇬🇧 EN         → language switcher dạng cờ, đặt cuối cùng bên phải
```

### 1.1 DESTINAZIONI (mega menu) — tương đương "Tours" bản .com
```
├─ Vietnam Tours
│   ├─ All Vietnam Tours          /tours/vietnam
│   ├─ 10 days in Vietnam         /tours/{slug}-c{id}/vietnam
│   ├─ 2 weeks in Vietnam
│   ├─ 15 days in Vietnam
│   ├─ 3 weeks in Vietnam
│   ├─ Vietnam Packages Tours
│   ├─ Vietnam Golf Tours
│   ├─ North / Central / South Vietnam Tours
│   ├─ Sapa Tour From Hanoi
│   └─ Vietnam Day Trips
├─ Thailand / Cambodia / Laos / Myanmar Tours (All + Day Trips + Packages)
└─ Combined Countries Tours
    ├─ Others Combination Tours
    ├─ Vietnam and Cambodia Tours
    ├─ Vietnam and Laos Tours
    ├─ Vietnam Thailand Tours
    └─ Indochina Tours
```
Ghi chú: trang chủ .it còn show thêm destination **Bali (Indonesia)** ở "Le destinazioni più amate" và trong form Customize Tour — nghĩa là danh sách quốc gia phục vụ cần gồm cả **Bali**, không chỉ 5 quốc gia Đông Dương.

### 1.2 CROCIERE (mega menu) — Cruises
```
├─ Halong Bay Cruises          /cruises/halong-bay-cruises/
│   ├─ Halong Bay Classic Cruises (From Tuan Chau)
│   ├─ Lan Ha Bay Cruises (From Tuan Chau / Bai Chay / Cat Ba)
│   ├─ Bai Tu Long Bay Cruises (From Hon Gai / Bai Chay)
│   ├─ Halong Bay Cruises (From Bai Chay)
│   ├─ Luxury Cruises Halong
│   ├─ Private Cruises
│   └─ Day Cruises
├─ Mekong Cruises              /cruises/mekong-cruises/
│   ├─ Mekong Cruises in Vietnam
│   ├─ Private Mekong Cruises
│   ├─ Vietnam Cambodia Cruises
│   └─ Mekong Cruises in Laos
└─ Myanmar River Cruises       /cruises/myanmar-river-cruises/
    ├─ Irrawaddy River Cruises
    └─ Chindwin River Cruises
```

### 1.3 COSE DA FARE (mega menu) — Travel Guide/Blog
Đây là mục quan trọng cần làm kỹ hơn dự kiến ban đầu — xem ảnh `image_clone/danh-muc-blog.png` và `noi-dung-blog.png`:
```
├─ All Travel Guide            /travel-guide (hoặc /cose-da-fare)
├─ Vietnam / Thailand / Cambodia / Laos / Myanmar Travel Guide
│   → mỗi quốc gia có danh mục con theo THÀNH PHỐ/ĐIỂM ĐẾN
│     (VD Cambogia: Koh Rong, Phnom Penh, Siem Reap, Battambang, Mondulkiri, Sihanoukville)
├─ Experience video            /experience-video
└─ Album of experience         /experience-gallery
```

### 1.4 CHI SIAMO (About Us) — trang tổng hợp, không phải dropdown nhiều trang con
Theo ảnh `ve-chung-toi-about.png`, **CHI SIAMO là 1 trang dài duy nhất** gộp toàn bộ nội dung sau (không phải nhiều URL con như giả định .com ban đầu — dù .com có thể vẫn tách trang riêng, .it gộp thành 1 trang):
```
/chi-siamo (hoặc /about-us)
  - Viaggio autentico (intro công ty + số giấy phép)
  - Uno staff dedicato (team grid)
  - La nostra missione / la nostra visione
  - Impegno nei valori fondamentali (sơ đồ 4 giá trị cốt lõi)
  - Politica di vendita (chính sách bán hàng)
  - Perché scegliere noi? (lý do chọn chúng tôi)
  - I nostri referenti dall'estero (reference persons abroad)
  - Video di esperienze autentiche
```
→ **Khuyến nghị khi clone**: vẫn giữ data model tách rời theo từng block (như mô tả ở `03-data-models.md`) để linh hoạt, nhưng có thể **render tất cả trên 1 route `/about-us`** thay vì tách nhiều URL riêng như bản .com — tuỳ nhu cầu SEO của bạn (nếu muốn mỗi block rank riêng 1 từ khoá thì tách trang, nếu ưu tiên trải nghiệm đọc liền mạch thì gộp 1 trang như bản .it).

### 1.5 CONTATTACI (Contact)
```
/contact-us (hoặc /contattaci)
```

## 2. Quy ước URL (URL pattern)

| Loại trang | Pattern thực tế | Đề xuất pattern khi clone |
|---|---|---|
| Trang chủ | `/` | `/` |
| **Hub tất cả tour** | — | **`/tours`** |
| Danh mục tour theo quốc gia | `/tours/{country-slug}` | `/tours/{country}` |
| Danh mục tour theo chủ đề/thời lượng | `/tours/{topic-slug}-c{id}/{country}` | `/tours/{topic-slug}` (SEO type `tour_category` → cha = `tours_hub`, cùng cấp với country) |
| Chi tiết tour | `/t{id}-{slug}.html` | `/tours/{parent}/{slug}` — parent = hub / country / topic |
| Danh mục cruise | `/cruises/{cruise-type-slug}/` | `/cruises/{type}` |
| Chi tiết cruise | `/cruises/{slug}/` | `/cruises/{type}/{slug}` |
| Travel guide danh mục quốc gia | `/travel-guide/co{id}-{country}.html` | `/travel-guide/{country}` |
| Travel guide danh mục điểm đến (Cose da vedere in {city}) | — | `/travel-guide/{country}/{destination}` |
| Travel guide bài viết | `/b{id}-{slug}.html` | `/travel-guide/{country}/{destination}/{slug}` |
| Trang tĩnh | `/{slug}.html` | `/{slug}` |
| Trang Customize Tour | `/customize-tour` | `/customize-tour` |
| Form yêu cầu báo giá theo tour | `/tour/{slug}/inquiry.html` | `/tours/{country}/{slug}/inquiry` |
| Đội ngũ (list) | — | `/doi-ngu` (named route + SEO hub `team_hub`) |
| Hồ sơ thành viên | — | `/doi-ngu/{slug}` (SEO type `team_member`, catch-all) |
| **Hub dịch vụ (5 cụm)** | — | `/ve-tau-cao-toc`, `/ve-may-bay`, `/luu-tru`, `/ve-vui-choi`, `/dich-vu-khac` (SEO types `trains_hub` … `extras_hub`; slug từ `config/seo.php`) |
| Danh mục dịch vụ | — | `/{hub-slug}/{category-slug}` (SEO type `service_category`, parent = hub cụm) |
| Chi tiết dịch vụ | — | `/{hub-slug}/{category-slug}/{service-slug}` (SEO type `service`) |
| Named routes dịch vụ | — | `services.hub`, `services.index`, `services.show` — resolve qua `locale_route()` + `slug_full` |

**ViTravel — cây URL dịch vụ (ví dụ):**

| Cụm | Hub | Category | Service |
|---|---|---|---|
| train | `/ve-tau-cao-toc` | `/ve-tau-cao-toc/ha-noi-da-nang` | `/ve-tau-cao-toc/ha-noi-da-nang/tau-se1-…` |
| flight | `/ve-may-bay` | `/ve-may-bay/noi-dia` | `/ve-may-bay/noi-dia/…` |
| stay | `/luu-tru` | `/luu-tru/phu-quoc` | `/luu-tru/phu-quoc/…` |
| experience | `/ve-vui-choi` | `/ve-vui-choi/vinpearl` | `/ve-vui-choi/vinpearl/…` |
| other | `/dich-vu-khac` | `/dich-vu-khac/thue-xe` | `/dich-vu-khac/thue-xe/…` |

Seed demo: **5 cụm**, **22 danh mục**, **32 dịch vụ** (4 tàu, 4 máy bay, 8 lưu trú, 9 vui chơi, 7 khác). Public routing: `RoutingController` dispatch theo `seo_entries.type`.

Ghi chú: site gốc dùng ID số (`c503`, `t589`, `b397`) do CMS cũ generate — khi clone **không cần giữ ID**, nên dùng slug sạch để thân thiện & dễ maintain hơn.

## 3. Breadcrumb pattern

Mọi trang tour/cruise/travel-guide đều có breadcrumb, đặt trong 1 card trắng đè lên banner ảnh (xem `danh-muc-tour.png` — breadcrumb + H1 nằm trong khối card bo góc, không nằm trực tiếp trên nền ảnh):
```
Home / Tour                          → /tours
Home / Tour / Tour {Country}         → /tours/{country}
Home / Tour / Tour {Country} / {Tour name}
Home / Cose da fare / Cose da vedere in {Country} / {Article title}
Home / {Hub dịch vụ} / {Danh mục} / {Tên dịch vụ}
```

JSON-LD `BreadcrumbList` emit từ `x-layout.breadcrumb` → `SchemaService::breadcrumbList`. Layer SEO admin có thể build bằng `SeoService::breadcrumbsForEntry` (đi ngược `parent_id`).
→ Breadcrumb là component dùng chung, cần schema.org `BreadcrumbList`.

## 4. Footer (dùng chung toàn site)

Theo ảnh thực tế (`trang-chu.png`, `lien-he-contact.png`), footer gồm 2 tầng rõ rệt:

**Tầng 1 — Contact strip** (nền màu be nhạt, phía trên footer đen):
- Logo + tagline ("Soddisfatto più del previsto" = "Satisfied more than expected")
- Email, Phone & WhatsApp
- **QR code WhatsApp** (ô vuông riêng, quét để chat nhanh)
- Địa chỉ 3 văn phòng cạnh nhau theo cột: Hanoi, Ho Chi Minh City, Siem Reap

**Tầng 2 — Footer chính** (nền đen/xám đậm):
- 4 cột menu:
  1. **Giới thiệu**: Về chúng tôi, cảm nhận, đội ngũ, thư viện, báo giá
  2. **Tour hoặc sản phẩm nổi bật**: tour đang xuất bản; nếu dự án không có tour thì dùng du thuyền hoặc dịch vụ
  3. **Điểm đến**: điểm đến có tour; nếu thiếu thì dùng loại du thuyền hoặc cụm dịch vụ đang có nội dung
  4. **Cẩm nang**: bài viết đang xuất bản
- Ba cột nội dung hiển thị ảnh thu nhỏ, tiêu đề tối đa 2 dòng và một dòng phụ (thời lượng, số tour hoặc chuyên mục). Điểm đến thiếu banner lấy ảnh tour thuộc điểm đó. Lưới cột giãn hết chiều ngang theo số cột đang có. Cột giới thiệu giữ dạng liên kết chữ.
- Tiêu đề cột lấy từ seed của dự án. Liên kết lấy từ `slug_full` đang sống, không dùng slug viết cứng.
- **Hàng link SEO rời** bên dưới 4 cột: hub tour, du thuyền, cẩm nang và các cụm dịch vụ đang bật và có nội dung, kèm trang thiết kế tour và video.
- Copyright + social icons (Facebook, YouTube, Instagram, TikTok) + badge DMCA

**Floating/Sticky elements (không nằm trong footer nhưng luôn hiển thị)**:
- Nút chat WhatsApp nổi góc màn hình
- Nút "Tailor made tour" nổi (icon riêng, link tới Customize Tour)

## 5. Các khối lặp lại toàn site (Global/Shared Sections)

Những block này xuất hiện lại ở gần như mọi trang (Home, Tour Listing, About Us...) → nên làm thành component dùng chung:
- **4 USP icon badges**: Personalizzabile da esperti locali / Garanzia di rimborso / Ottimo rapporto qualità-prezzo / Supporto locale 24/7
- **"Esperienze Autentiche dei Nostri Clienti"** — carousel testimonial: avatar + tên + quốc gia, rating "5.0 Eccellente", quote ngắn, dải ảnh thumbnail (+N ảnh còn lại), nút "Vedi di più"
- **"Autour Asia è altamente raccomandata su"** — 3 card logo (TripAdvisor / Google / Trustpilot) + quote ngắn + link "Leggi altre recensioni"
- **"Domanda Rapida per un Tour"** (Quick Inquiry) — form 2 cột (Nome/Email/Telefono/Indirizzo + textarea message) kèm 2 minh hoạ vẽ tay (xe đạp, người gánh hàng) mang phong cách illustration — đặt gần cuối hầu hết các trang, ngay trước Footer
- **"Uno staff dedicato" (Team grid)** — xuất hiện cả ở Home và About Us, mỗi thẻ có avatar tròn, tên, chức danh, đoạn bio ngắn (2-3 dòng, có "..." dẫn tới trang chi tiết)
- **"Video di esperienze autentiche"** — 1 video lớn bên trái + danh sách video nhỏ bên phải (thumbnail + tiêu đề + ngày)

## 6. So sánh với bản .com (dùng để hiểu 2 domain là cùng 1 hệ thống, khác localization)

Bản .com có route rõ hơn cho About Us (nhiều URL con: `/about/words-of-heart.html`, `/about/mission-vision-core-values.html`...), trong khi bản .it gộp lại thành 1 trang dài. Khi thiết kế **data model, vẫn nên tách theo block** (để tận dụng lại cho cả 2 cách trình bày), nhưng **routing thì tuỳ chọn theo chiến lược SEO của bạn** — xem khuyến nghị ở mục 1.4.
