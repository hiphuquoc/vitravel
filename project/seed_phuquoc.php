<?php

/**
 * ============================================================================
 * DỮ LIỆU PhuquocNet (phuquoc.net) — profile `phuquoc` (project:seed / migrate --seed)
 * ============================================================================
 *
 * Một file seed / một dự án: chứa đủ tours, cruises, company, catalogue dịch vụ.
 * Đây là trang thông tin du lịch + dịch vụ + kết nối TOÀN DIỆN của đảo Phú Quốc
 * (An Giang) — đảo lớn, có sân bay quốc tế (PQC), VinWonders, cáp treo Hòn Thơm.
 * Khác với Phú Quý (Bình Thuận): đây là Phú Quốc — “đảo ngọc” phía Tây Nam.
 *
 * Khái niệm "countries" trong template ViTravel được thay bằng "zones"
 * (các khu vực trên đảo: Dương Đông, Bãi Trường, Bãi Sao, Bãi Khem, Ông Lang,
 * An Thới/Hòn Thơm, Gành Dầu/Rạch Vẹm, Vinpearl/Grand World, và tuyến kết hợp Rạch Giá).
 * Cụm dịch vụ "train" được đổi thành "ferry" (tàu cao tốc từ Rạch Giá / Hà Tiên)
 * — Phú Quốc không dùng cụm tàu hoả liên tỉnh trong catalogue này.
 *
 * ---------------------------------------------------------------------------
 * TAXONOMY TOUR (bắt buộc đồng bộ mọi hub — xem project/README.md §3):
 * - DANH MỤC = tour_categories type=region → khu vực / combo (zone hoặc ket-hop-*).
 *   Không chia theo số ngày; không đặt tên "Tour 1 ngày / 2–3 ngày…".
 * - CHỦ ĐỀ   = tour_categories type=theme  → gắn HUB zone:
 *   (A) thời lượng: tour-trong-ngay | 2N1D | 3N2D | 4N3D | từ 5 ngày
 *   (B) tính chất: gia đình, trăng mật, teambuilding, cuối tuần, insight địa phương
 *   — KHÔNG clone tên zone GEO.
 * - Package ↔ category/theme: nhiều–nhiều qua packageSlugs[] (+ minDays cho theme thời lượng).
 * - travel_styles: mã filter khớp chủ đề; không tạo trang SEO riêng.
 * - Cấm type=duration trên hub (trùng chủ đề thời lượng).
 * ---------------------------------------------------------------------------
 * ZONES / ĐIỂM ĐẾN (→ CMS countries; SEO country KHÔNG có parent — URL /{slug}):
 * Hub (đứng đầu; themes gắn đây):
 * - duong-dong — thị trấn Dương Đông, chợ đêm, cảng; homestay / KS phố
 * GEO (bãi khách search/book riêng):
 * - bai-truong — Long Beach / Bãi Trường, resort tây đảo
 * - bai-sao — cát trắng nam đảo
 * - bai-khem — bãi cao cấp đông nam
 * - ong-lang — boutique / hoàng hôn tây bắc
 * - an-thoi-hon-thom — cảng An Thới, cáp treo & 4 đảo
 * - ganh-dau-rach-vem — Gành Dầu / Rạch Vẹm, kayak
 * - vinpearl-grand-world — VinWonders, Safari, Grand World
 * Combo (chỉ itinerary — KHÔNG gắn stay vật lý):
 * - ket-hop-rach-gia — cửa ngõ Rạch Giá / Hà Tiên
 * ferry/flight: KHÔNG zone_slug (country_id null).
 * ---------------------------------------------------------------------------
 *
 * Schema: project/README.md | Loader: App\Support\ProjectSeed::useProfile('phuquoc')
 *
 * @return array<string, mixed>
 */

$__phuquocSeed = array(
    'meta' => array(
        'schema' => 1,
        'brand' => 'PhuquocNet',
        'tagline' => 'Đảo ngọc An Giang — biển xanh, cát trắng, nắng vàng',
        'admin' => array(
            'email' => 'admin@phuquoc.dev',
            'name' => 'Admin PhuquocNet',
            'password' => '111111',
        ),
        'primary_domain' => 'phuquoc.dev',
        'domains' => array(
            'phuquoc.dev',
            'www.phuquoc.dev',
            'phuquoc.net',
            'www.phuquoc.net',
            'phuquoc-dev.baseos.net',
        ),
        'exported_at' => '2026-08-12T00:00:00+00:00',
    ),

    'price_guest_types' => array(
        array(
            'code' => 'adult',
            'sort' => 10,
            'age_min' => 12,
            'age_max' => 59,
            'name' => array('vi' => 'Người lớn',



'en' => 'Adult'),
        ),
        array(
            'code' => 'child',
            'sort' => 20,
            'age_min' => 2,
            'age_max' => 11,
            'name' => array('vi' => 'Trẻ em',



'en' => 'Child'),
        ),
        array(
            'code' => 'senior',
            'sort' => 30,
            'age_min' => 60,
            'age_max' => null,
            'name' => array('vi' => 'Cao tuổi (60+)',



'en' => 'Senior (60+)'),
        ),
    ),

    'price_table_defaults' => array(
        'unit' => 'per_person',
        'notes' => 'Giá tham khảo theo người. Trẻ em và cao tuổi giảm theo bảng. Liên hệ để chốt báo giá chính xác.',
        'guest_multipliers' => array(
            'adult' => 1,
            'child' => 0.7,
            'senior' => 0.85,
        ),
        'cluster_units' => array(
            'stay' => 'per_room',
        ),
        'periods' => array(
            array(
                'kind' => 'year',
                'label' => 'Giá năm {year}',
                'is_promo' => false,
                'priority' => 0,
            ),
            array(
                'kind' => 'range',
                'label' => 'Ưu đãi hè {year}',
                'starts_on' => '{year}-06-01',
                'ends_on' => '{year}-08-31',
                'is_promo' => true,
                'priority' => 10,
                'amount_multiplier' => 0.9,
            ),
        ),
    ),

    'content_tag_map' => array(
        'Ăn gì, uống gì?' => 'where-to-eat',
        'Ở đâu?' => 'where-to-stay',
        'Chơi gì, xem gì?' => 'what-to-do',
        'Di chuyển thế nào?' => 'how-to-get-there',
        'Mẹo du lịch' => 'travel-tips',
        'Chuyến đi thế nào?' => 'trip-report',
        'Chọn tour nào?' => 'which-tour',
    ),

    'content_tags' => array(
        'where-to-eat' => array('vi' => 'Ăn uống ở đâu?',



'en' => 'Where to eat & drink?'),
        'where-to-stay' => array('vi' => 'Ở đâu?',



'en' => 'Where to stay?'),
        'what-to-do' => array('vi' => 'Làm gì & xem gì?',



'en' => 'What to do & see?'),
        'how-to-get-there' => array('vi' => 'Di chuyển ra đảo thế nào?',



'en' => 'How to get there?'),
        'travel-tips' => array('vi' => 'Mẹo du lịch',



'en' => 'Travel tips'),
        'trip-report' => array('vi' => 'Cảm nhận chuyến đi',



'en' => 'How was the trip?'),
        'which-tour' => array('vi' => 'Chọn tour nào?',



'en' => 'Which tour to choose?'),
    ),

    'travel_styles' => array(
        'day-trip' => array(
            'vi' => 'Tour trong ngày',




'en' => 'Day trip',
        ),
        '2n1d' => array(
            'vi' => '2 ngày 1 đêm',




'en' => '2 days 1 night',
        ),
        '3n2d' => array(
            'vi' => '3 ngày 2 đêm',




'en' => '3 days 2 nights',
        ),
        '4n3d' => array(
            'vi' => '4 ngày 3 đêm',




'en' => '4 days 3 nights',
        ),
        '5-plus-days' => array(
            'vi' => 'Từ 5 ngày',




'en' => '5+ days',
        ),
        'bien-nam-dao' => array(
            'vi' => 'Tour biển nam đảo',




'en' => 'South-island sea tours',
        ),
        'vui-choi-gia-dinh' => array(
            'vi' => 'Tour vui chơi gia đình',




'en' => 'Family fun tours',
        ),
        'trang-mat-bien' => array(
            'vi' => 'Tour trăng mật & nghỉ đôi',
            'en' => 'Honeymoon & couples tours',
        ),
        'combo-dat-lien' => array(
            'vi' => 'Combo từ đất liền',
            'en' => 'Mainland combo tours',
        ),
    ),

    'review_platforms' => array(
        array('code' => 'tripadvisor', 'name' => 'Tripadvisor', 'rating' => 4.8, 'review_count' => 412, 'sort' => 0,
            'quote' => 'Xếp hạng cao từ khách nghỉ dưỡng — được khen về Bãi Sao, cáp treo Hòn Thơm và VinWonders.',
            'link_label' => 'Đọc đánh giá trên Tripadvisor', 'url' => 'https://www.tripadvisor.com'),
        array('code' => 'google', 'name' => 'Google', 'rating' => 4.7, 'review_count' => 586, 'sort' => 1,
            'quote' => '4.7/5 trên Google Maps với hơn 580 nhận xét về tour 4 đảo, safari và hỗ trợ vé máy bay PQC.',
            'link_label' => 'Xem đánh giá trên Google', 'url' => 'https://www.google.com/maps'),
        array('code' => 'trustpilot', 'name' => 'Trustpilot', 'rating' => 4.6, 'review_count' => 94, 'sort' => 2,
            'quote' => 'Điểm "Xuất sắc" — khách quốc tế đánh giá cao đảo ngọc, cát trắng và dịch vụ kết nối sân bay.',
            'link_label' => 'Đọc đánh giá trên Trustpilot', 'url' => 'https://www.trustpilot.com'),
    ),

    'cruise_types' => array(
        array('slug' => 'thuyen-4-dao', 'name' => 'Thuyền 4 đảo Phú Quốc', 'count' => 1, 'image' => NULL, 'imageHero' => NULL, 'imageSrcset' => NULL, 'sort' => 10),
        array('slug' => 'thuyen-cau-muc-dem', 'name' => 'Thuyền câu mực đêm', 'count' => 1, 'image' => NULL, 'imageHero' => NULL, 'imageSrcset' => NULL, 'sort' => 20),
        array('slug' => 'thuyen-hoang-hon', 'name' => 'Thuyền ngắm hoàng hôn', 'count' => 1, 'image' => NULL, 'imageHero' => NULL, 'imageSrcset' => NULL, 'sort' => 30),
        array('slug' => 'thuyen-lan-nam-dao', 'name' => 'Thuyền lặn nam đảo', 'count' => 1, 'image' => NULL, 'imageHero' => NULL, 'imageSrcset' => NULL, 'sort' => 40),
    ),

    'home_slides' => array(
        array(
            'sort' => 0, 'text_align' => 'center', 'link_url' => '/diem-den/bai-sao',
            'vi' => array('title' => 'Phú Quốc', 'title_accent' => 'đảo ngọc An Giang',
                'description' => 'Cát trắng Bãi Sao, rừng nguyên sinh và vịnh An Thới — kỳ nghỉ biển đầy đủ nhất miền Tây Nam, chỉ một chuyến bay tới sân bay Phú Quốc (Phú Quốc).',
                'button_label' => 'Khám phá đảo Phú Quốc', 'image_alt' => 'Bãi Sao Phú Quốc nhìn từ trên cao'),




'en' => array('title' => 'Phu Quoc Island', 'title_accent' => 'the pearl of An Giang',
                'description' => 'Bai Sao white sand, ancient forest and An Thoi Bay — Vietnam’s fullest island escape, one flight to Phu Quoc International Airport (Phú Quốc).',
                'button_label' => 'Explore Phu Quoc', 'image_alt' => 'Aerial view of Bai Sao beach Phu Quoc'),
        ),
        array(
            'sort' => 1, 'text_align' => 'center', 'link_url' => '/diem-den/an-thoi-hon-thom',
            'vi' => array('title' => 'Cáp treo Hòn Thơm', 'title_accent' => 'kỷ lục thế giới trên vịnh xanh',
                'description' => 'Cáp treo 3 dây vượt biển tới Hòn Thơm — bãi tắm, công viên nước và view quần đảo An Thới trong một ngày.',
                'button_label' => 'Xem tour Hòn Thơm', 'image_alt' => 'Cáp treo Hòn Thơm Phú Quốc'),




'en' => array('title' => 'Hon Thom cable car', 'title_accent' => 'a world-record ride over turquoise water',
                'description' => 'A three-cable sea crossing to Hon Thom — beaches, water park and An Thoi archipelago views in one day.',
                'button_label' => 'View Hon Thom tours', 'image_alt' => 'Hon Thom cable car Phu Quoc'),
        ),
        array(
            'sort' => 2, 'text_align' => 'center', 'link_url' => '/diem-den/vinpearl-grand-world',
            'vi' => array('title' => 'VinWonders & Grand World', 'title_accent' => 'công viên giải trí giữa đảo ngọc',
                'description' => 'Công viên nước, tàu lượn, phố đêm Grand World và show thực cảnh — điểm nhấn cho gia đình và nhóm bạn.',
                'button_label' => 'Tour VinWonders', 'image_alt' => 'VinWonders Phú Quốc'),




'en' => array('title' => 'VinWonders & Grand World', 'title_accent' => 'theme-park energy on the pearl island',
                'description' => 'Water park, roller coasters, Grand World night street and live shows — a highlight for families and friend groups.',
                'button_label' => 'VinWonders tours', 'image_alt' => 'VinWonders Phu Quoc'),
        ),
    ),

    // Zones: HUB duong-dong | GEO bai-truong, bai-sao, bai-khem, ong-lang, an-thoi-hon-thom, ganh-dau-rach-vem, vinpearl-grand-world | COMBO ket-hop-rach-gia (itinerary only)
    'zones' => array(
        array('slug' => 'duong-dong', 'name' => 'Dương Đông', 'size' => 'large', 'tourCount' => 3, 'tagline' => 'Thị trấn trung tâm — chợ đêm, cảng Dương Đông và nhịp sống phố đảo'),
        array('slug' => 'bai-truong', 'name' => 'Bãi Trường (Long Beach)', 'size' => 'large', 'tourCount' => 2, 'tagline' => 'Dải bãi dài phía tây — resort, ghế nằm và hoàng hôn'),
        array('slug' => 'bai-sao', 'name' => 'Bãi Sao', 'size' => 'large', 'tourCount' => 2, 'tagline' => 'Cát trắng mịn phía nam — bãi đẹp nhất đảo theo nhiều du khách'),
        array('slug' => 'bai-khem', 'name' => 'Bãi Khem', 'size' => 'normal', 'tourCount' => 1, 'tagline' => 'Bãi cát trắng cao cấp phía đông nam — yên và sang'),
        array('slug' => 'ong-lang', 'name' => 'Ông Lang', 'size' => 'normal', 'tourCount' => 1, 'tagline' => 'Bãi tây bắc yên tĩnh — boutique resort và hoàng hôn'),
        array('slug' => 'an-thoi-hon-thom', 'name' => 'An Thới / Hòn Thơm', 'size' => 'large', 'tourCount' => 3, 'tagline' => 'Cảng nam đảo, cáp treo kỷ lục và quần đảo snorkel'),
        array('slug' => 'ganh-dau-rach-vem', 'name' => 'Gành Dầu / Rạch Vẹm', 'size' => 'normal', 'tourCount' => 1, 'tagline' => 'Mũi cực tây — kayak, rừng ngập mặn và hoàng hôn Gành Dầu'),
        array('slug' => 'vinpearl-grand-world', 'name' => 'Vinpearl / Grand World', 'size' => 'large', 'tourCount' => 2, 'tagline' => 'VinWonders, Safari, Grand World và khu nghỉ Vinpearl'),
        array('slug' => 'ket-hop-rach-gia', 'name' => 'Kết hợp Rạch Giá / Hà Tiên', 'size' => 'normal', 'tourCount' => 2, 'tagline' => 'Cửa ngõ đất liền — tàu cao tốc từ Rạch Giá hoặc Hà Tiên'),
    ),

    'zone_translations' => array(
        'duong-dong' => array('vi' => 'Dương Đông',



'en' => 'Duong Dong Town',
            'tagline' => array('vi' => 'Thị trấn trung tâm — chợ đêm, cảng Dương Đông và nhịp sống phố đảo',



'en' => 'Island town hub — night market, Duong Dong harbour and local street life')),
        'bai-truong' => array('vi' => 'Bãi Trường (Long Beach)',



'en' => 'Bai Truong (Long Beach)',
            'tagline' => array('vi' => 'Dải bãi dài phía tây — resort, ghế nằm và hoàng hôn',



'en' => 'West-coast long beach — resorts, loungers and sunsets')),
        'bai-sao' => array('vi' => 'Bãi Sao',



'en' => 'Bai Sao Beach',
            'tagline' => array('vi' => 'Cát trắng mịn phía nam — bãi đẹp nhất đảo theo nhiều du khách',



'en' => 'Fine white sand in the south — often called the island’s prettiest beach')),
        'bai-khem' => array('vi' => 'Bãi Khem',



'en' => 'Bai Khem Beach',
            'tagline' => array('vi' => 'Bãi cát trắng cao cấp phía đông nam — yên và sang',



'en' => 'Upscale white-sand beach in the southeast — quiet and polished')),
        'ong-lang' => array('vi' => 'Ông Lang',



'en' => 'Ong Lang Beach',
            'tagline' => array('vi' => 'Bãi tây bắc yên tĩnh — boutique resort và hoàng hôn',



'en' => 'Quiet northwest beach — boutique resorts and sunsets')),
        'an-thoi-hon-thom' => array('vi' => 'An Thới / Hòn Thơm',



'en' => 'An Thoi / Hon Thom',
            'tagline' => array('vi' => 'Cảng nam đảo, cáp treo kỷ lục và quần đảo snorkel',



'en' => 'South harbour, record cable car and snorkel islets')),
        'ganh-dau-rach-vem' => array('vi' => 'Gành Dầu / Rạch Vẹm',



'en' => 'Ganh Dau / Rach Vem',
            'tagline' => array('vi' => 'Mũi cực tây — kayak, rừng ngập mặn và hoàng hôn Gành Dầu',



'en' => 'Far-west cape — kayaking, mangroves and Ganh Dau sunsets')),
        'vinpearl-grand-world' => array('vi' => 'Vinpearl / Grand World',



'en' => 'Vinpearl / Grand World',
            'tagline' => array('vi' => 'VinWonders, Safari, Grand World và khu nghỉ Vinpearl',



'en' => 'VinWonders, Safari, Grand World and Vinpearl resorts')),
        'ket-hop-rach-gia' => array('vi' => 'Kết hợp Rạch Giá / Hà Tiên',



'en' => 'Combined with Rach Gia / Ha Tien',
            'tagline' => array('vi' => 'Cửa ngõ đất liền — tàu cao tốc từ Rạch Giá hoặc Hà Tiên',



'en' => 'Mainland gateway — high-speed ferries from Rach Gia or Ha Tien')),
    ),

    'tours' => array(
        array(
            'slug' => 'phu-quoc-3-ngay-tong-quan-dao',
            'title' => 'Phú Quốc 3 ngày 2 đêm — Tổng quan đảo ngọc',
            'zoneSlug' => 'duong-dong',
            'zone' => 'Dương Đông',
            'zoneSlugs' => array(
                'duong-dong',
                'bai-truong',
                'bai-sao',
                'an-thoi-hon-thom',
                'vinpearl-grand-world',
            ),
            'tourCode' => 'PQC3D-01',
            'duration' => '3 ngày 2 đêm',
            'days' => 3,
            'rating' => 5,
            'reviewCount' => 218,
            'badge' => 'Bán chạy nhất',
            'featured' => true,
            'styles' => array(
                '3n2d',
            ),
            'quote' => array(
                'text' => 'Ba ngày vừa đủ: Bãi Sao, cáp treo Hòn Thơm và một buổi Grand World buổi tối — không bị nhồi quá.',
                'author' => 'Chị Minh Anh',
            ),
            'places' => array(
                'Dương Đông',
                'Bãi Trường',
                'Bãi Sao',
                'Hòn Thơm',
                'Grand World',
                'Nhà tù Phú Quốc',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Lịch trình cân bằng cho lần đầu tới đảo: biển Bãi Sao, cáp treo Hòn Thơm, chợ đêm Dương Đông và một tối tại Grand World.',
            'highlights' => array(
                'Tắm biển Bãi Sao — cát trắng phía nam',
                'Cáp treo Hòn Thơm (vé vào cổng theo gói)',
                'Thăm nhà tù / vườn tiêu / nhà thùng nước mắm (tuỳ ngày)',
                'Chợ đêm Dương Đông hoặc Grand World buổi tối',
                'Xe đưa đón sân bay PQC — khách sạn',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Đón sân bay — Nhận phòng Bãi Trường / Dương Đông',
                    'meals' => 'Tối',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => 'Bãi Trường / Dương Đông',
                    'content' => 'Đón tại sân bay quốc tế Phú Quốc (Phú Quốc), nhận phòng khu Bãi Trường hoặc Dương Đông. Chiều tự do tắm biển, tối chợ đêm Dương Đông hoặc Grand World.',
                ),
                array(
                    'day' => 2,
                    'title' => 'Nam đảo — Bãi Sao & cáp treo Hòn Thơm',
                    'meals' => 'Sáng; Trưa; Tối',
                    'transport' => array(
                        'car',
                        'cable-car',
                    ),
                    'overnight' => 'Bãi Trường / Dương Đông',
                    'content' => 'Sáng đi nam đảo: Bãi Sao tắm biển, trưa hải sản, chiều cáp treo Hòn Thơm (hoặc đảo chiều theo đông khách). Tối tự do.',
                ),
                array(
                    'day' => 3,
                    'title' => 'Vườn tiêu / nước mắm / nhà tù — Ra sân bay',
                    'meals' => 'Sáng',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Sáng tham quan điểm văn hoá đặc trưng (vườn tiêu, nhà thùng nước mắm, nhà tù Phú Quốc — chọn theo giờ bay), đưa ra sân bay PQC.',
                ),
            ),
            'inclusions' => array(
                'Khách sạn / resort 3–4* khu Bãi Trường hoặc Dương Đông 2 đêm',
                'Bữa ăn theo chương trình',
                'Xe đưa đón sân bay và tour trong ngày',
                'Vé cáp treo Hòn Thơm (hạng theo gói đã chọn)',
                'HDV tiếng Việt (Anh theo yêu cầu)',
            ),
            'exclusions' => array(
                'Vé máy bay tới/đi PQC',
                'Vé VinWonders / Safari (có thể thêm)',
                'Đồ uống ngoài chương trình',
                'Tiền tip',
                'Bảo hiểm du lịch',
            ),
            'notes' => array(
                'Lịch trình có thể đổi thứ tự tuỳ giờ bay và đông khách tại cáp treo.',
                'Tour ghép nhóm nhỏ; có phương án private.',
            ),
            'faqs' => array(
                array(
                    'q' => 'Từ Hà Nội / Sài Gòn tới Phú Quốc mất bao lâu?',
                    'a' => 'Bay thẳng tới sân bay Phú Quốc (Phú Quốc): khoảng 1 giờ từ Sài Gòn (SGN), khoảng 2 giờ từ Hà Nội (Hà Nội). Ngoài ra có tàu cao tốc từ Rạch Giá / Hà Tiên nếu bạn muốn kết hợp đất liền.',
                ),
                array(
                    'q' => 'Tour 3 ngày có phù hợp gia đình có trẻ nhỏ?',
                    'a' => 'Có. Bãi Sao nước nông, cáp treo Hòn Thơm có ghế ngồi an toàn. Nên tránh ngày quá dày nếu đi cùng trẻ dưới 5 tuổi.',
                ),
            ),
            'galleryCount' => 8,
            'priceFrom' => 3590000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'vinwonders-phu-quoc-1-ngay',
            'title' => 'VinWonders Phú Quốc — 1 ngày công viên giải trí',
            'zoneSlug' => 'vinpearl-grand-world',
            'zone' => 'Vinpearl / Grand World',
            'zoneSlugs' => array(
                'vinpearl-grand-world',
                'duong-dong',
            ),
            'tourCode' => 'PQC1D-02',
            'duration' => '1 ngày',
            'days' => 1,
            'rating' => 4.9,
            'reviewCount' => 186,
            'badge' => 'Gia đình',
            'featured' => true,
            'styles' => array(
                'day-trip',
                'vui-choi-gia-dinh',
            ),
            'quote' => array(
                'text' => 'Con 9 tuổi chơi cả ngày không chán — công viên nước và tàu lượn đủ “đã” cho nhóm gia đình.',
                'author' => 'Anh Đức Thành',
            ),
            'places' => array(
                'VinWonders Phú Quốc',
                'Grand World (tuỳ chọn tối)',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Một ngày tại VinWonders: công viên nước, trò chơi cảm giác mạnh, show biểu diễn — đưa đón từ khách sạn.',
            'highlights' => array(
                'Vé vào cổng VinWonders theo hạng',
                'Xe đưa đón 2 chiều',
                'HDV hỗ trợ định hướng trong công viên',
                'Có thể ghép tối Grand World',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Full day VinWonders',
                    'meals' => null,
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón khách sạn ~08:00–08:30, vào VinWonders cả ngày, về khoảng 17:00–17:30. Tuỳ chọn ở lại Grand World buổi tối.',
                ),
            ),
            'inclusions' => array(
                'Vé VinWonders',
                'Xe đưa đón',
                'HDV hỗ trợ',
            ),
            'exclusions' => array(
                'Ăn uống trong công viên',
                'Ảnh/video trả phí',
                'Vé show đặc biệt (nếu có)',
            ),
            'notes' => array(
                'Mang đồ bơi nếu muốn vào công viên nước.',
                'Cuối tuần và lễ rất đông — nên đi sớm.',
            ),
            'faqs' => array(
                array(
                    'q' => 'Trẻ em có giảm giá không?',
                    'a' => 'Có — theo chiều cao/độ tuổi quy định của VinWonders. Báo chiều cao trẻ khi đặt để chọn đúng hạng vé.',
                ),
            ),
            'galleryCount' => 6,
            'priceFrom' => 1250000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'cap-treo-hon-thom-1-ngay',
            'title' => 'Cáp treo Hòn Thơm — 1 ngày nam đảo',
            'zoneSlug' => 'an-thoi-hon-thom',
            'zone' => 'An Thới / Hòn Thơm',
            'zoneSlugs' => array(
                'an-thoi-hon-thom',
                'duong-dong',
            ),
            'tourCode' => 'PQC1D-03',
            'duration' => '1 ngày',
            'days' => 1,
            'rating' => 4.9,
            'reviewCount' => 164,
            'badge' => 'Được yêu thích',
            'featured' => true,
            'styles' => array(
                'day-trip',
                'bien-nam-dao',
            ),
            'quote' => array(
                'text' => 'Đi cáp treo vượt biển là khoảnh khắc “wow” nhất chuyến Phú Quốc của chúng tôi.',
                'author' => 'Cặp đôi Hùng & Trang',
            ),
            'places' => array(
                'Ga An Thới',
                'Hòn Thơm',
                'Bãi tắm Hòn Thơm',
                'Công viên nước (tuỳ vé)',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Ngày nam đảo tập trung cáp treo 3 dây: view quần đảo, tắm biển Hòn Thơm, ăn trưa hải sản An Thới.',
            'highlights' => array(
                'Vé cáp treo khứ hồi',
                'Thời gian tự do trên đảo Hòn Thơm',
                'Ăn trưa hải sản (tuỳ gói)',
                'Xe đưa đón khách sạn',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Cáp treo & Hòn Thơm',
                    'meals' => 'Trưa',
                    'transport' => array(
                        'car',
                        'cable-car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón sáng, tới ga cáp treo An Thới, sang Hòn Thơm, tắm biển / công viên nước theo vé, ăn trưa, chiều về lại đất liền đảo lớn.',
                ),
            ),
            'inclusions' => array(
                'Xe đưa đón',
                'Vé cáp treo (hạng theo gói)',
                'HDV',
                'Bữa trưa (gói đủ)',
            ),
            'exclusions' => array(
                'Vé công viên nước nâng cấp (nếu chưa gồm)',
                'Đồ uống có cồn',
            ),
            'notes' => array(
                'Không khuyến khích khi sợ độ cao nặng — có thể chọn tour Bãi Sao thay thế.',
            ),
            'faqs' => array(),
            'galleryCount' => 5,
            'priceFrom' => 980000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'tour-4-dao-snorkel-phu-quoc',
            'title' => 'Tour 4 đảo Phú Quốc — snorkel & làng chài',
            'zoneSlug' => 'an-thoi-hon-thom',
            'zone' => 'An Thới / Hòn Thơm',
            'zoneSlugs' => array(
                'an-thoi-hon-thom',
                'duong-dong',
            ),
            'tourCode' => 'PQC1D-04',
            'duration' => '1 ngày',
            'days' => 1,
            'rating' => 4.8,
            'reviewCount' => 242,
            'badge' => 'Bán chạy nhất',
            'featured' => true,
            'styles' => array(
                'day-trip',
                'bien-nam-dao',
            ),
            'quote' => array(
                'text' => 'Hòn Mây Rút, hòn Gầm Ghì — nước trong, ăn hải sản trên thuyền đúng kiểu Phú Quốc.',
                'author' => 'Bạn Quang Huy',
            ),
            'places' => array(
                'Hòn Mây Rút',
                'Hòn Gầm Ghì',
                'Hòn Móng Tay',
                'Hòn Rỏi / điểm theo mùa',
            ),
            'start' => 'An Thới',
            'end' => 'An Thới',
            'highlightsIntro' => 'Tour thuyền cổ điển phía nam: 3–4 điểm đảo, snorkel, câu cá giải trí, ăn trưa hải sản trên thuyền.',
            'highlights' => array(
                'Thuyền cả ngày từ An Thới',
                '2–3 điểm snorkel',
                'Ăn trưa hải sản',
                'Thiết bị ống thở cơ bản',
                'Xe khách sạn — cảng (tuỳ gói)',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => '4 đảo trong ngày',
                    'meals' => 'Trưa',
                    'transport' => array(
                        'boat',
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón KS hoặc tập trung cảng An Thới ~08:00, lần lượt các hòn theo điều kiện biển, snorkel, ăn trưa, về ~15:30–16:00.',
                ),
            ),
            'inclusions' => array(
                'Thuyền',
                'Snorkel set cơ bản',
                'Bữa trưa',
                'Áo phao',
                'HDV thuyền',
            ),
            'exclusions' => array(
                'Ảnh/video dưới nước',
                'Đồ uống có cồn',
                'Vé cáp treo Hòn Thơm',
            ),
            'notes' => array(
                'Mùa gió (khoảng tháng 6–9 phía nam có thể sóng hơn) — điểm đảo có thể đổi.',
                'Biết bơi cơ bản; trẻ từ 6 tuổi có áo phao.',
            ),
            'faqs' => array(
                array(
                    'q' => 'Tour 4 đảo khác gì cáp treo Hòn Thơm?',
                    'a' => '4 đảo = thuyền + snorkel + làng chài. Hòn Thơm = cáp treo + đảo lớn có công viên nước. Nhiều khách làm cả hai trong chuyến 3–4 ngày.',
                ),
            ),
            'galleryCount' => 6,
            'priceFrom' => 690000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'vuon-tieu-nuoc-mam-nha-tu-1-ngay',
            'title' => 'Vườn tiêu — nước mắm — nhà tù Phú Quốc — 1 ngày văn hoá',
            'zoneSlug' => 'duong-dong',
            'zone' => 'Dương Đông',
            'tourCode' => 'PQC1D-05',
            'duration' => '1 ngày',
            'days' => 1,
            'rating' => 4.7,
            'reviewCount' => 98,
            'badge' => null,
            'featured' => true,
            'styles' => array(
                'day-trip',
            ),
            'quote' => array(
                'text' => 'Hiểu vì sao tiêu và nước mắm Phú Quốc nổi tiếng — và nhà tù là bài học lịch sử không thể bỏ.',
                'author' => 'Anh Việt Khoa',
            ),
            'places' => array(
                'Vườn tiêu',
                'Nhà thùng nước mắm',
                'Nhà tù Phú Quốc',
                'Chợ Dương Đông',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Tour văn hoá–đặc sản trong ngày: vườn tiêu, quy trình nước mắm truyền thống, bảo tàng nhà tù và mua quà mang về.',
            'highlights' => array(
                'Tham quan vườn tiêu',
                'Nhà thùng nước mắm chuẩn Phú Quốc',
                'Nhà tù / khu di tích',
                'HDV kể lịch sử đảo',
                'Ăn trưa địa phương',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Đặc sản & di tích trong ngày',
                    'meals' => 'Trưa',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón 08:00, lần lượt vườn tiêu — nhà thùng — nhà tù, ăn trưa, chiều ghé chợ / cửa hàng đặc sản, về KS ~16:00.',
                ),
            ),
            'inclusions' => array(
                'Xe',
                'HDV',
                'Vé vào một số điểm',
                'Bữa trưa',
            ),
            'exclusions' => array(
                'Mua tiêu / nước mắm mang về',
                'Đồ uống',
            ),
            'notes' => array(
                'Không ép mua hàng — thời gian shopping tự nguyện.',
            ),
            'faqs' => array(),
            'galleryCount' => 4,
            'priceFrom' => 590000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'bai-sao-1-ngay-nghi-bien',
            'title' => 'Bãi Sao 1 ngày — nghỉ biển cát trắng',
            'zoneSlug' => 'bai-sao',
            'zone' => 'Bãi Sao',
            'zoneSlugs' => array(
                'bai-sao',
                'duong-dong',
            ),
            'tourCode' => 'PQC1D-06',
            'duration' => '1 ngày',
            'days' => 1,
            'rating' => 4.9,
            'reviewCount' => 132,
            'badge' => 'Biển đẹp',
            'featured' => true,
            'styles' => array(
                'day-trip',
                'bien-nam-dao',
            ),
            'quote' => array(
                'text' => 'Cát mịn, nước trong — cả ngày chỉ ghế nằm và hải sản ven bãi là đủ hạnh phúc.',
                'author' => 'Chị Lan Phương',
            ),
            'places' => array(
                'Bãi Sao',
                'Hải sản ven bãi',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Tour “chỉ biển”: đưa tới Bãi Sao, ghế nằm / ô (tuỳ gói), thời gian tắm tự do, ăn trưa hải sản, chiều về.',
            'highlights' => array(
                'Xe đưa đón',
                'Thời gian tắm tự do',
                'Ghế nằm (gói đủ)',
                'Trưa hải sản Bãi Sao',
                'Không chạy nhiều điểm',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Một ngày tại Bãi Sao',
                    'meals' => 'Trưa',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón sáng, tới Bãi Sao, tắm và nghỉ, ăn trưa, chiều về khách sạn trước giờ cao điểm.',
                ),
            ),
            'inclusions' => array(
                'Xe đưa đón',
                'Bữa trưa',
                'Ghế nằm (gói đủ)',
            ),
            'exclusions' => array(
                'Thuê SUP / kayak (có thể thêm)',
                'Đồ uống có cồn',
            ),
            'notes' => array(
                'Trưa nắng gắt — mang kem chống nắng và mũ.',
            ),
            'faqs' => array(),
            'galleryCount' => 5,
            'priceFrom' => 520000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'safari-phu-quoc-1-ngay',
            'title' => 'Vinpearl Safari Phú Quốc — 1 ngày bán hoang dã',
            'zoneSlug' => 'vinpearl-grand-world',
            'zone' => 'Vinpearl / Grand World',
            'zoneSlugs' => array(
                'vinpearl-grand-world',
                'duong-dong',
            ),
            'tourCode' => 'PQC1D-07',
            'duration' => '1 ngày',
            'days' => 1,
            'rating' => 4.8,
            'reviewCount' => 154,
            'badge' => 'Gia đình',
            'featured' => true,
            'styles' => array(
                'day-trip',
                'vui-choi-gia-dinh',
            ),
            'quote' => array(
                'text' => 'Xe bus xuyên bán đảo thú — trẻ em thích nhất chuyến đi.',
                'author' => 'Gia đình Hương & Tuấn',
            ),
            'places' => array(
                'Vinpearl Safari Phú Quốc',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Safari công viên động vật bán hoang dã: xe chuyên dụng, khu đi bộ, cho ăn một số loài theo lịch công viên.',
            'highlights' => array(
                'Vé Safari',
                'Xe đưa đón KS',
                'HDV hỗ trợ',
                'Phù hợp trẻ em',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Safari trong ngày',
                    'meals' => null,
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón sáng, cả buổi tại Safari (xe bus + khu walking), về chiều. Có thể kết hợp nửa ngày VinWonders (gói riêng).',
                ),
            ),
            'inclusions' => array(
                'Vé Safari',
                'Xe đưa đón',
                'HDV hỗ trợ',
            ),
            'exclusions' => array(
                'Ăn trong công viên',
                'Combo VinWonders (mua thêm)',
            ),
            'notes' => array(
                'Mang mũ và nước — trời nắng trên xe mở.',
            ),
            'faqs' => array(
                array(
                    'q' => 'Có nên mua combo Safari + VinWonders?',
                    'a' => 'Nếu chỉ 1 ngày rảnh: chọn một. Nếu ở 3–4 ngày: làm 2 ngày riêng sẽ đỡ mệt hơn combo nhồi.',
                ),
            ),
            'galleryCount' => 5,
            'priceFrom' => 890000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'honeymoon-bai-khem-ong-lang-3n2d',
            'title' => 'Trăng mật Bãi Khem / Ông Lang — 3 ngày 2 đêm',
            'zoneSlug' => 'bai-khem',
            'zone' => 'Bãi Khem',
            'zoneSlugs' => array(
                'bai-khem',
                'ong-lang',
                'duong-dong',
            ),
            'tourCode' => 'PQC3D-08',
            'duration' => '3 ngày 2 đêm',
            'days' => 3,
            'rating' => 5,
            'reviewCount' => 67,
            'badge' => 'Lãng mạn',
            'featured' => true,
            'styles' => array(
                '3n2d',
                'trang-mat-bien',
            ),
            'quote' => array(
                'text' => 'Bãi Khem yên và đẹp — thêm một buổi hoàng hôn Ông Lang là đủ kỷ niệm.',
                'author' => 'Cặp đôi Nam & Linh',
            ),
            'places' => array(
                'Bãi Khem',
                'Ông Lang',
                'Bãi Sao (tuỳ chọn)',
                'Sunset cruise (tuỳ chọn)',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Ở resort cao cấp khu Bãi Khem hoặc Ông Lang, một buổi spa đôi, một buổi biển riêng tư và một tối set menu hải sản.',
            'highlights' => array(
                '2 đêm resort 4–5*',
                'Đón sân bay riêng',
                'Spa đôi 60 phút',
                'Set tối hải sản',
                'Nhịp độ chậm, ít điểm đông',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Đón sân bay — Check-in resort',
                    'meals' => 'Tối',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => 'Bãi Khem / Ông Lang',
                    'content' => 'Đón PQC bằng xe riêng, nhận phòng, chiều nghỉ biển, tối set menu.',
                ),
                array(
                    'day' => 2,
                    'title' => 'Spa — Biển — Hoàng hôn',
                    'meals' => 'Sáng; Tối',
                    'transport' => array(
                        'car',
                        'boat',
                    ),
                    'overnight' => 'Bãi Khem / Ông Lang',
                    'content' => 'Sáng spa đôi, chiều tự do biển hoặc Bãi Sao riêng, chiều muộn ngắm hoàng hôn Ông Lang / thuyền sunset (tuỳ gói).',
                ),
                array(
                    'day' => 3,
                    'title' => 'Sáng tự do — Ra sân bay',
                    'meals' => 'Sáng',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Sáng nghỉ dưỡng, đúng giờ đưa ra sân bay PQC.',
                ),
            ),
            'inclusions' => array(
                'Resort 2 đêm',
                'Xe riêng sân bay',
                'Spa đôi',
                'Bữa theo chương trình',
                'Set tối ngày 1',
            ),
            'exclusions' => array(
                'Vé máy bay',
                'Đồ uống có cồn',
                'Vé VinWonders',
            ),
            'notes' => array(
                'Có thể thêm trang trí honeymoon phòng với phụ phí nhỏ.',
            ),
            'faqs' => array(),
            'galleryCount' => 6,
            'priceFrom' => 8900000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'gia-dinh-grand-world-vinwonders-2n1d',
            'title' => 'Gia đình Grand World & VinWonders — 2 ngày 1 đêm',
            'zoneSlug' => 'vinpearl-grand-world',
            'zone' => 'Vinpearl / Grand World',
            'zoneSlugs' => array(
                'vinpearl-grand-world',
                'duong-dong',
            ),
            'tourCode' => 'PQC2D-09',
            'duration' => '2 ngày 1 đêm',
            'days' => 2,
            'rating' => 4.9,
            'reviewCount' => 88,
            'badge' => 'Gia đình',
            'featured' => true,
            'styles' => array(
                '2n1d',
                'vui-choi-gia-dinh',
            ),
            'quote' => array(
                'text' => 'Ở gần Grand World tiện quá — tối xem show, sáng sang VinWonders không mất giờ di chuyển.',
                'author' => 'Chị Thanh Hằng',
            ),
            'places' => array(
                'Grand World',
                'VinWonders',
                'Vinpearl (khu nghỉ)',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Cuối tuần gia đình: 1 đêm gần Grand World / Vinpearl, 1 ngày VinWonders, tối phố đèn lồng và show.',
            'highlights' => array(
                '1 đêm KS/resort khu Grand World',
                'Vé VinWonders',
                'Xe đưa đón',
                'Định hướng show buổi tối',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Nhận phòng — Grand World buổi tối',
                    'meals' => 'Tối',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => 'Grand World / Vinpearl',
                    'content' => 'Đón sân bay hoặc KS khác, nhận phòng, tối dạo Grand World và xem show (vé show theo lịch).',
                ),
                array(
                    'day' => 2,
                    'title' => 'VinWonders — Kết thúc',
                    'meals' => 'Sáng',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Cả ngày VinWonders, chiều trả phòng / đưa về KS khác hoặc sân bay theo giờ.',
                ),
            ),
            'inclusions' => array(
                'KS 1 đêm',
                'Vé VinWonders',
                'Xe đưa đón chính',
                'HDV hỗ trợ',
            ),
            'exclusions' => array(
                'Ăn trong công viên',
                'Vé show đặc biệt',
                'Tip',
            ),
            'notes' => array(
                'Phòng gia đình nên đặt trước lễ 7–10 ngày.',
            ),
            'faqs' => array(),
            'galleryCount' => 5,
            'priceFrom' => 4200000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'kayak-rach-vem-nua-ngay',
            'title' => 'Kayak Rạch Vẹm — rừng ngập mặn nửa ngày',
            'zoneSlug' => 'ganh-dau-rach-vem',
            'zone' => 'Gành Dầu / Rạch Vẹm',
            'zoneSlugs' => array(
                'ganh-dau-rach-vem',
                'duong-dong',
            ),
            'tourCode' => 'PQCHD-10',
            'duration' => 'Nửa ngày (3–4 giờ)',
            'days' => 1,
            'rating' => 4.8,
            'reviewCount' => 76,
            'badge' => 'Thiên nhiên',
            'featured' => false,
            'styles' => array(
                'day-trip',
            ),
            'quote' => array(
                'text' => 'Chèo giữa đước và nghe chim — Phú Quốc yên khác hẳn khu Bãi Trường đông đúc.',
                'author' => 'Bạn Thuỳ Dương',
            ),
            'places' => array(
                'Rạch Vẹm',
                'Rừng ngập mặn',
                'Gành Dầu (tuỳ chọn hoàng hôn)',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Nửa ngày chèo kayak qua kênh rừng ngập mặn Rạch Vẹm — nhóm nhỏ, HDV địa phương, có thể ghép hoàng hôn Gành Dầu.',
            'highlights' => array(
                'Kayak đôi / đơn',
                'Áo phao & hướng dẫn',
                'Nhóm nhỏ',
                'Xe đưa đón',
                'Tuỳ chọn thêm Gành Dầu',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Kayak Rạch Vẹm',
                    'meals' => null,
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón KS, tới Rạch Vẹm, briefing, chèo 1.5–2 giờ, nghỉ nhẹ, về lại hoặc chuyển Gành Dầu xem hoàng hôn.',
                ),
            ),
            'inclusions' => array(
                'Xe đưa đón',
                'Kayak',
                'Áo phao',
                'HDV',
            ),
            'exclusions' => array(
                'Ăn uống',
                'Ảnh drone',
            ),
            'notes' => array(
                'Không đi khi mưa giông mạnh.',
                'Trẻ từ 8 tuổi kèm người lớn.',
            ),
            'faqs' => array(),
            'galleryCount' => 4,
            'priceFrom' => 450000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'lang-chai-ham-ninh-nua-ngay',
            'title' => 'Làng chài Hàm Ninh — hải sản & nhum nửa ngày',
            'zoneSlug' => 'bai-sao',
            'zone' => 'Bãi Sao',
            'zoneSlugs' => array(
                'bai-sao',
                'duong-dong',
            ),
            'tourCode' => 'PQCHD-11',
            'duration' => 'Nửa ngày',
            'days' => 1,
            'rating' => 4.7,
            'reviewCount' => 91,
            'badge' => 'Hải sản',
            'featured' => false,
            'styles' => array(
                'day-trip',
            ),
            'quote' => array(
                'text' => 'Nhum Hàm Ninh và ghẹ tươi — đúng lý do tôi luôn khuyên bạn bè ghé đông đảo.',
                'author' => 'Anh Minh Tuấn',
            ),
            'places' => array(
                'Làng chài Hàm Ninh',
                'Chợ hải sản ven bãi',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Buổi sáng hoặc chiều: làng chài phía đông, chọn hải sản / nhum, chế biến tại quán đối tác, hiểu nhịp ngư dân.',
            'highlights' => array(
                'Tham quan làng chài',
                'Hải sản / nhum theo gói',
                'HDV',
                'Xe đưa đón',
                'Dễ ghép sau Bãi Sao',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Hàm Ninh nửa ngày',
                    'meals' => 'Hải sản theo gói',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón KS, tới Hàm Ninh, dạo làng chài, dùng hải sản theo set, về lại chỗ nghỉ.',
                ),
            ),
            'inclusions' => array(
                'Xe',
                'HDV',
                '1 set hải sản theo gói',
            ),
            'exclusions' => array(
                'Đồ uống',
                'Món gọi thêm',
            ),
            'notes' => array(
                'Nhum theo mùa — nếu hết sẽ đổi set tương đương.',
            ),
            'faqs' => array(),
            'galleryCount' => 3,
            'priceFrom' => 390000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'sunset-cruise-ong-lang-bai-truong',
            'title' => 'Hoàng hôn trên biển — Ông Lang / Bãi Trường',
            'zoneSlug' => 'ong-lang',
            'zone' => 'Ông Lang',
            'zoneSlugs' => array(
                'ong-lang',
                'bai-truong',
                'duong-dong',
            ),
            'tourCode' => 'PQCHD-12',
            'duration' => 'Nửa ngày (2.5–3 giờ)',
            'days' => 1,
            'rating' => 4.9,
            'reviewCount' => 104,
            'badge' => 'Lãng mạn',
            'featured' => true,
            'styles' => array(
                'day-trip',
                'trang-mat-bien',
            ),
            'quote' => array(
                'text' => 'Mặt trời lặn phía vịnh Thái Lan — ly đồ uống trên thuyền, không cần filter.',
                'author' => 'Cặp đôi Đức & My',
            ),
            'places' => array(
                'Ông Lang',
                'Bãi Trường (nhìn từ biển)',
            ),
            'start' => 'Phú Quốc',
            'end' => 'Phú Quốc',
            'highlightsIntro' => 'Tour chiều chuyên golden hour: thuyền ngắm hoàng hôn phía tây đảo, đồ uống nhẹ, nhạc êm, nhóm vừa phải.',
            'highlights' => array(
                'Thuyền sunset',
                'Đồ uống nhẹ',
                'Góc chụp đẹp',
                'Đón tận KS khu tây',
                'Phù hợp couple',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Sunset cruise',
                    'meals' => 'Đồ uống nhẹ',
                    'transport' => array(
                        'boat',
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Đón chiều muộn (~16:00–16:30), lên thuyền, ra vịnh ngắm hoàng hôn, về khoảng 19:00.',
                ),
            ),
            'inclusions' => array(
                'Thuyền',
                'Đồ uống nhẹ theo gói',
                'Xe đưa đón khu tây',
            ),
            'exclusions' => array(
                'Đồ uống có cồn cao cấp',
                'Ăn tối đầy đủ',
            ),
            'notes' => array(
                'Phụ thuộc mây; mưa lớn có lịch thay thế hoặc hoàn.',
            ),
            'faqs' => array(),
            'galleryCount' => 4,
            'priceFrom' => 650000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'phu-quoc-tu-sai-gon-4n3d',
            'title' => 'Phú Quốc từ Sài Gòn — 4 ngày 3 đêm bay thẳng',
            'zoneSlug' => 'bai-truong',
            'zone' => 'Bãi Trường (Long Beach)',
            'zoneSlugs' => array(
                'bai-truong',
                'vinpearl-grand-world',
                'duong-dong',
            ),
            'tourCode' => 'PQC4D-13',
            'duration' => '4 ngày 3 đêm',
            'days' => 4,
            'rating' => 5,
            'reviewCount' => 143,
            'badge' => 'Trọn gói',
            'featured' => true,
            'styles' => array(
                '4n3d',
                'combo-dat-lien',
            ),
            'quote' => array(
                'text' => 'Bay sáng, chiều đã tắm Bãi Trường — lịch 4 ngày đủ VinWonders, Hòn Thơm và 4 đảo.',
                'author' => 'Anh Hoàng Long',
            ),
            'places' => array(
                'Bãi Trường',
                'VinWonders',
                'Hòn Thơm',
                '4 đảo',
                'Bãi Sao',
                'Dương Đông',
            ),
            'start' => 'TP.HCM',
            'end' => 'TP.HCM',
            'highlightsIntro' => 'Gói bay Sài Gòn–PQC: 3 đêm Bãi Trường, 1 ngày VinWonders hoặc Safari, 1 ngày nam đảo (Hòn Thơm / 4 đảo), 1 buổi Bãi Sao.',
            'highlights' => array(
                'Vé máy bay khứ hồi (tuỳ gói)',
                '3 đêm resort Bãi Trường',
                'VinWonders hoặc Safari',
                'Hòn Thơm hoặc tour 4 đảo',
                'Đưa đón sân bay',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Bay Sài Gòn — Phú Quốc — Nhận phòng',
                    'meals' => 'Tối',
                    'transport' => array(
                        'plane',
                        'car',
                    ),
                    'overnight' => 'Bãi Trường',
                    'content' => 'Bay SGN–PQC, đón sân bay, nhận phòng Bãi Trường, tối tự do / chợ đêm.',
                ),
                array(
                    'day' => 2,
                    'title' => 'VinWonders hoặc Safari',
                    'meals' => 'Sáng; Tối',
                    'transport' => array(
                        'car',
                    ),
                    'overnight' => 'Bãi Trường',
                    'content' => 'Cả ngày công viên giải trí / safari theo lựa chọn lúc đặt.',
                ),
                array(
                    'day' => 3,
                    'title' => 'Nam đảo — Hòn Thơm hoặc 4 đảo + Bãi Sao',
                    'meals' => 'Sáng; Trưa; Tối',
                    'transport' => array(
                        'car',
                        'boat',
                        'cable-car',
                    ),
                    'overnight' => 'Bãi Trường',
                    'content' => 'Ngày nam đảo: cáp treo hoặc thuyền 4 đảo; chiều muộn Bãi Sao nếu còn giờ.',
                ),
                array(
                    'day' => 4,
                    'title' => 'Tự do — Bay về Sài Gòn',
                    'meals' => 'Sáng',
                    'transport' => array(
                        'car',
                        'plane',
                    ),
                    'overnight' => null,
                    'content' => 'Sáng tự do / mua đặc sản, đưa ra PQC bay về Sài Gòn.',
                ),
            ),
            'inclusions' => array(
                '3 đêm KS',
                'Xe đưa đón & tour',
                'Vé VinWonders hoặc Safari',
                'Vé Hòn Thơm hoặc tour 4 đảo',
                'Bữa theo chương trình',
            ),
            'exclusions' => array(
                'Vé máy bay (có gói gồm / không gồm)',
                'Chi phí cá nhân',
                'Tip',
            ),
            'notes' => array(
                'Nên chọn giờ bay về chiều để còn sáng tự do ngày 4.',
            ),
            'faqs' => array(
                array(
                    'q' => 'Có thể đi tàu thay vì bay không?',
                    'a' => 'Có — xem tour kết hợp Rạch Giá. Bay thẳng nhanh hơn và phù hợp lịch 4 ngày gọn.',
                ),
            ),
            'galleryCount' => 8,
            'priceFrom' => 7800000,
            'currency' => 'VND',
        ),
        array(
            'slug' => 'rach-gia-phu-quoc-tau-cao-toc-3n2d',
            'title' => 'Rạch Giá — Phú Quốc tàu cao tốc — 3 ngày 2 đêm',
            'zoneSlug' => 'ket-hop-rach-gia',
            'zone' => 'Kết hợp Rạch Giá / Hà Tiên',
            'zoneSlugs' => array(
                'ket-hop-rach-gia',
                'duong-dong',
            ),
            'tourCode' => 'PQCRG3D-14',
            'duration' => '3 ngày 2 đêm',
            'days' => 3,
            'rating' => 4.8,
            'reviewCount' => 72,
            'badge' => null,
            'featured' => true,
            'styles' => array(
                '3n2d',
                'combo-dat-lien',
            ),
            'quote' => array(
                'text' => 'Không thích bay thì tàu Superdong Rạch Giá là lựa chọn ổn — sáng lên tàu, trưa đã trên đảo.',
                'author' => 'Nhóm bạn Cần Thơ',
            ),
            'places' => array(
                'Rạch Giá',
                'Phú Quốc',
                'Bãi Trường',
                'Bãi Sao',
                'Dương Đông',
            ),
            'start' => 'Rạch Giá',
            'end' => 'Rạch Giá',
            'highlightsIntro' => 'Combo cửa ngõ An Giang: tàu cao tốc Rạch Giá ↔ Phú Quốc, 2 đêm đảo, Bãi Sao + một trải nghiệm (4 đảo hoặc Hòn Thơm).',
            'highlights' => array(
                'Vé tàu khứ hồi (tuỳ gói)',
                '2 đêm Phú Quốc',
                'Đưa đón bến tàu Dương Đông / An Thới',
                'Bãi Sao + 1 hoạt động chính',
                'Hỗ trợ lịch tàu theo thủy triều',
            ),
            'itinerary' => array(
                array(
                    'day' => 1,
                    'title' => 'Tàu Rạch Giá — Phú Quốc — Nhận phòng',
                    'meals' => 'Tối',
                    'transport' => array(
                        'ferry',
                        'car',
                    ),
                    'overnight' => 'Phú Quốc',
                    'content' => 'Lên tàu cao tốc tại Rạch Giá, tới đảo, đưa về KS, tối Dương Đông.',
                ),
                array(
                    'day' => 2,
                    'title' => 'Bãi Sao + Hòn Thơm hoặc 4 đảo',
                    'meals' => 'Sáng; Trưa; Tối',
                    'transport' => array(
                        'car',
                        'boat',
                        'cable-car',
                    ),
                    'overnight' => 'Phú Quốc',
                    'content' => 'Ngày trải nghiệm chính theo gói đã chọn.',
                ),
                array(
                    'day' => 3,
                    'title' => 'Tàu về Rạch Giá',
                    'meals' => 'Sáng',
                    'transport' => array(
                        'ferry',
                        'car',
                    ),
                    'overnight' => null,
                    'content' => 'Sáng tự do ngắn, đúng giờ tàu về Rạch Giá.',
                ),
            ),
            'inclusions' => array(
                '2 đêm KS',
                'Vé tàu khứ hồi (gói đủ)',
                'Xe bến — KS',
                '1 hoạt động chính',
                'Bữa theo chương trình',
            ),
            'exclusions' => array(
                'Xe Sài Gòn — Rạch Giá (có thể thêm)',
                'Vé máy bay',
                'Tip',
            ),
            'notes' => array(
                'Lịch tàu phụ thuộc thời tiết — xác nhận trước khi thu tiền.',
                'Có thể xuất phát Hà Tiên thay Rạch Giá.',
            ),
            'faqs' => array(
                array(
                    'q' => 'Tàu mất bao lâu?',
                    'a' => 'Thường khoảng 1.5–2.5 giờ tuỳ hãng (Superdong, Phú Quốc Express…) và biển. Nên có mặt trước giờ xuất bến ít nhất 30–45 phút.',
                ),
            ),
            'galleryCount' => 5,
            'priceFrom' => 4200000,
            'currency' => 'VND',
        ),
    ),

    'cruises' => array(
        array(
            'slug' => 'thuyen-4-dao-phu-quoc',
            'title' => 'Thuyền 4 đảo Phú Quốc — snorkel trong ngày',
            'typeSlug' => 'thuyen-4-dao', 'typeName' => 'Thuyền 4 đảo Phú Quốc',
            'tourCode' => 'CR1D-01', 'duration' => '1 ngày', 'days' => 1,
            'rating' => 4.8, 'reviewCount' => 196, 'badge' => 'Được yêu thích',
            'styles' => array('day-trip', 'bien-nam-dao'),
            'quote' => array('text' => 'Thuyền gỗ, nước trong, trưa hải sản — đúng trải nghiệm nam đảo kinh điển.', 'author' => 'Chị Quỳnh Anh'),
            'places' => array('Hòn Mây Rút', 'Hòn Gầm Ghì', 'Hòn Móng Tay', 'Cảng An Thới'),
            'start' => 'Cảng An Thới', 'end' => 'Cảng An Thới',
            'departurePort' => 'Cảng An Thới', 'boatClass' => 'Tàu gỗ / ca nô du lịch', 'nightsOnBoard' => 0,
            'cabinTypes' => array(),
            'highlightsIntro' => 'Hải trình trong ngày quanh quần đảo phía nam: snorkel, tắm biển, ăn trưa trên thuyền.',
            'highlights' => array('3–4 điểm đảo', 'Snorkel 2–3 lần', 'Ăn trưa hải sản', 'Áo phao & HDV'),
            'itinerary' => array(
                array('day' => 1, 'title' => '4 đảo trong ngày', 'meals' => 'Trưa',
                    'transport' => array('boat'), 'overnight' => NULL,
                    'content' => 'Xuất bến ~08:00 từ An Thới, lần lượt các hòn, về ~15:30–16:00.'),
            ),
            'inclusions' => array('Thuyền cả ngày', 'Bữa trưa', 'Snorkel set cơ bản', 'Áo phao', 'HDV'),
            'exclusions' => array('Xe KS — cảng (có thể thêm)', 'Đồ uống', 'Ảnh dưới nước'),
            'notes' => array('Không có cabin ngủ — tour ngày.'),
            'faqs' => array(),
            'galleryCount' => 5, 'priceFrom' => 690000.0, 'currency' => 'VND',
        ),
        array(
            'slug' => 'thuyen-cau-muc-dem-phu-quoc',
            'title' => 'Thuyền câu mực đêm Phú Quốc',
            'typeSlug' => 'thuyen-cau-muc-dem', 'typeName' => 'Thuyền câu mực đêm',
            'tourCode' => 'CRNT-02', 'duration' => 'Buổi tối (2.5–3.5 giờ)', 'days' => 1,
            'rating' => 4.7, 'reviewCount' => 128, 'badge' => 'Đêm',
            'styles' => array('day-trip', 'vui-choi-gia-dinh'),
            'quote' => array('text' => 'Đèn mực trên vịnh tối — cả nhà vui khi kéo được con đầu tiên.', 'author' => 'Anh Tuấn'),
            'places' => array('Vùng biển đêm quanh Dương Đông / An Thới'),
            'start' => 'Cảng Dương Đông hoặc An Thới', 'end' => 'Cảng Dương Đông hoặc An Thới',
            'departurePort' => 'Cảng Dương Đông / An Thới', 'boatClass' => 'Thuyền câu địa phương', 'nightsOnBoard' => 0,
            'cabinTypes' => array(),
            'highlightsIntro' => 'Ra khơi ban đêm: câu mực, đồ nướng nhẹ trên thuyền, về trước nửa đêm.',
            'highlights' => array('Ngư cụ sẵn', 'Đồ nướng nhẹ', 'Áo phao', 'HDV / ngư dân hướng dẫn'),
            'itinerary' => array(
                array('day' => 1, 'title' => 'Câu mực đêm', 'meals' => 'Đồ nướng nhẹ',
                    'transport' => array('boat'), 'overnight' => NULL,
                    'content' => 'Tối lên thuyền, ra điểm câu ~2 giờ, về khoảng 21:30–22:30.'),
            ),
            'inclusions' => array('Thuyền', 'Cần câu', 'Đồ nướng nhẹ', 'Áo phao'),
            'exclusions' => array('Đồ uống có cồn', 'Xe đưa đón (có thể thêm)'),
            'notes' => array('Không đi khi sóng lớn / cảnh báo thời tiết.'),
            'faqs' => array(),
            'galleryCount' => 3, 'priceFrom' => 450000.0, 'currency' => 'VND',
        ),
        array(
            'slug' => 'thuyen-hoang-hon-phu-quoc',
            'title' => 'Thuyền ngắm hoàng hôn Phú Quốc',
            'typeSlug' => 'thuyen-hoang-hon', 'typeName' => 'Thuyền ngắm hoàng hôn',
            'tourCode' => 'CRSS-03', 'duration' => 'Buổi chiều (2.5–3 giờ)', 'days' => 1,
            'rating' => 4.9, 'reviewCount' => 87, 'badge' => 'Lãng mạn',
            'styles' => array('day-trip', 'trang-mat-bien'),
            'quote' => array('text' => 'Hoàng hôn phía vịnh Thái Lan trên thuyền — yên hơn ngồi quán trên Bãi Trường.', 'author' => 'Cặp đôi Mai & Phong'),
            'places' => array('Vịnh phía tây — Ông Lang / Bãi Trường'),
            'start' => 'Bến khu tây đảo', 'end' => 'Bến khu tây đảo',
            'departurePort' => 'Bến Ông Lang / Bãi Trường', 'boatClass' => 'Du thuyền nhỏ / catamaran ngày', 'nightsOnBoard' => 0,
            'cabinTypes' => array(),
            'highlightsIntro' => 'Du thuyền chiều: nhạc nhẹ, đồ uống, ngắm hoàng hôn — không qua đêm trên tàu.',
            'highlights' => array('View hoàng hôn trên biển', 'Welcome drink', 'Nhóm vừa phải', 'Đón khu tây'),
            'itinerary' => array(
                array('day' => 1, 'title' => 'Sunset on the water', 'meals' => 'Đồ uống nhẹ',
                    'transport' => array('boat'), 'overnight' => NULL,
                    'content' => 'Lên thuyền chiều muộn, ra vịnh, ngắm hoàng hôn, về sau khi trời tối.'),
            ),
            'inclusions' => array('Thuyền', 'Đồ uống nhẹ theo gói', 'Áo phao'),
            'exclusions' => array('Ăn tối đầy đủ', 'Đồ uống premium'),
            'notes' => array('Couple nên đặt chỗ view sớm cuối tuần.'),
            'faqs' => array(),
            'galleryCount' => 4, 'priceFrom' => 650000.0, 'currency' => 'VND',
        ),
        array(
            'slug' => 'thuyen-lan-nam-dao-phu-quoc',
            'title' => 'Thuyền lặn / snorkel nam đảo Phú Quốc',
            'typeSlug' => 'thuyen-lan-nam-dao', 'typeName' => 'Thuyền lặn nam đảo',
            'tourCode' => 'CR1D-04', 'duration' => '1 ngày', 'days' => 1,
            'rating' => 4.8, 'reviewCount' => 63, 'badge' => NULL,
            'styles' => array('day-trip', 'bien-nam-dao'),
            'quote' => array('text' => 'Thuyền nhỏ hơn tour 4 đảo đông — tập trung dưới nước, HDV chọn điểm trong.', 'author' => 'Anh Khoa Diving'),
            'places' => array('Các điểm rạn phía nam Phú Quốc'),
            'start' => 'Cảng An Thới', 'end' => 'Cảng An Thới',
            'departurePort' => 'Cảng An Thới', 'boatClass' => 'Dive / snorkel boat', 'nightsOnBoard' => 0,
            'cabinTypes' => array(),
            'highlightsIntro' => 'Thuyền chuyên dưới nước: 2–3 điểm snorkel hoặc fun dive (có chứng chỉ), ít điểm shopping.',
            'highlights' => array('2–3 điểm nước', 'Thiết bị cơ bản', 'HDV lặn', 'Trưa nhẹ trên thuyền', 'Nhóm nhỏ hơn tour đông'),
            'itinerary' => array(
                array('day' => 1, 'title' => 'Snorkel / dive day nam đảo', 'meals' => 'Trưa nhẹ',
                    'transport' => array('boat'), 'overnight' => NULL,
                    'content' => 'Xuất bến sáng, lần lượt điểm rạn tốt trong ngày, về chiều.'),
            ),
            'inclusions' => array('Thuyền', 'Thiết bị snorkel cơ bản', 'HDV', 'Trưa nhẹ'),
            'exclusions' => array('Fun dive bình khí (gói scuba báo riêng)', 'Ảnh GoPro'),
            'notes' => array('Có thể nâng cấp fun dive nếu có chứng chỉ OW.'),
            'faqs' => array(),
            'galleryCount' => 4, 'priceFrom' => 850000.0, 'currency' => 'VND',
        ),
    ),

    'blog_categories' => array(
        array('slug' => 'duong-dong', 'name' => 'Dương Đông', 'zoneSlug' => 'duong-dong', 'count' => 2),
        array('slug' => 'bai-sao', 'name' => 'Bãi Sao', 'zoneSlug' => 'bai-sao', 'count' => 1),
        array('slug' => 'an-thoi-hon-thom', 'name' => 'An Thới / Hòn Thơm', 'zoneSlug' => 'an-thoi-hon-thom', 'count' => 1),
        array('slug' => 'vinpearl-grand-world', 'name' => 'Vinpearl / Grand World', 'zoneSlug' => 'vinpearl-grand-world', 'count' => 1),
        array('slug' => 'rach-gia-cua-ngo', 'name' => 'Rạch Giá (cửa ngõ)', 'zoneSlug' => 'ket-hop-rach-gia', 'count' => 1),
    ),

    'popular_keywords' => array(
        'Kinh nghiệm du lịch Phú Quốc', 'Phú Quốc mùa nào đẹp nhất', 'Vé máy bay đi Phú Quốc',
        'Tour 4 đảo Phú Quốc', 'VinWonders Phú Quốc', 'Cáp treo Hòn Thơm',
        'Bãi Sao hay Bãi Trường', 'Tàu Rạch Giá đi Phú Quốc',
    ),

    'articles' => array(
        array(
            'slug' => 'tu-sai-gon-ha-noi-di-phu-quoc',
            'title' => 'Từ Sài Gòn / Hà Nội đi Phú Quốc thế nào? Bay PQC & tàu Rạch Giá 2026',
            'zoneSlug' => 'ket-hop-rach-gia', 'zone' => 'Kết hợp Rạch Giá / Hà Tiên',
            'category' => 'Rạch Giá (cửa ngõ)', 'categorySlug' => 'rach-gia-cua-ngo',
            'tags' => array('Di chuyển thế nào?', 'Mẹo du lịch'),
            'author' => 'Minh Trí', 'publishedAt' => '02/07/2026', 'updatedAt' => '18/07/2026',
            'views' => 2840, 'rating' => 4.9, 'ratingCount' => 78,
            'excerpt' => 'Bay thẳng tới sân bay Phú Quốc (Phú Quốc) hoặc đi tàu cao tốc từ Rạch Giá / Hà Tiên — so sánh thời gian, chi phí và mẹo đặt vé.',
            'content' => array(
                array('type' => 'p', 'text' => 'Phú Quốc có sân bay quốc tế (Phú Quốc) ngay trên đảo — khác nhiều đảo nhỏ phải phụ thuộc hoàn toàn vào tàu. Dưới đây là các cách phổ biến nhất năm 2026.'),
                array('type' => 'h2', 'id' => 'bay-thang', 'text' => 'I. Bay thẳng tới Phú Quốc (Phú Quốc)'),
                array('type' => 'p', 'text' => 'Từ Sài Gòn (SGN) khoảng 1 giờ; từ Hà Nội (Hà Nội) khoảng 2 giờ. Nhiều hãng khai thác hàng ngày. Đây là lựa chọn nhanh nhất cho kỳ nghỉ 3–4 ngày.'),
                array('type' => 'h2', 'id' => 'tau-rach-gia', 'text' => 'II. Tàu cao tốc Rạch Giá / Hà Tiên — Phú Quốc'),
                array('type' => 'p', 'text' => 'Superdong và Phú Quốc Express chạy từ Rạch Giá hoặc Hà Tiên. Phù hợp khách miền Tây, sợ bay, hoặc muốn kết hợp đất liền An Giang. Hành trình tàu thường 1.5–2.5 giờ tuỳ biển.'),
                array('type' => 'h2', 'id' => 'xe-noi', 'text' => 'III. Xe khách / limousine Sài Gòn — Rạch Giá nối tàu'),
                array('type' => 'p', 'text' => 'Nếu không bay, có thể xe đêm/sáng tới Rạch Giá rồi lên tàu. Cần buffer giờ trước xuất bến — đặc biệt mùa mưa sóng.'),
                array('type' => 'links', 'title' => 'Xem thêm:', 'links' => array(
                    array('label' => 'Tour Rạch Giá — Phú Quốc 3N2Đ', 'route' => array('tours.show', array('zone' => 'ket-hop-rach-gia', 'slug' => 'rach-gia-phu-quoc-tau-cao-toc-3n2d'))),
                    array('label' => 'Gói bay Sài Gòn 4N3Đ', 'route' => array('tours.show', array('zone' => 'bai-truong', 'slug' => 'phu-quoc-tu-sai-gon-4n3d'))),
                )),
            ),
            'faqs' => array(
                array('q' => 'Nên bay hay đi tàu?', 'a' => 'Bay nhanh và ổn định lịch hơn. Tàu hợp ngân sách / lịch trình miền Tây. Mùa mưa bão cần theo dõi hủy chuyến tàu sát hơn máy bay.'),
            ),
            'galleryCount' => 4,
        ),
        array(
            'slug' => 'phu-quoc-mua-nao-dep-nhat',
            'title' => 'Phú Quốc mùa nào đẹp nhất? Mưa nắng theo bờ đông — tây',
            'zoneSlug' => 'duong-dong', 'zone' => 'Dương Đông',
            'category' => 'Dương Đông', 'categorySlug' => 'duong-dong',
            'tags' => array('Mẹo du lịch', 'Chơi gì, xem gì?'),
            'author' => 'Lan Hương', 'publishedAt' => '10/06/2026', 'updatedAt' => '22/07/2026',
            'views' => 3120, 'rating' => 4.8, 'ratingCount' => 92,
            'excerpt' => 'Mùa khô khoảng tháng 11–4 thường đẹp để tắm biển phía đông; mùa mưa vẫn đi được nếu chọn đúng bờ và hoạt động trong nhà.',
            'content' => array(
                array('type' => 'p', 'text' => 'Phú Quốc có hai “mặt” thời tiết: bờ đông (Bãi Sao, Bãi Khem) và bờ tây (Bãi Trường, Ông Lang) không luôn đẹp cùng lúc.'),
                array('type' => 'h2', 'id' => 'mua-kho', 'text' => 'I. Mùa khô (khoảng tháng 11–4)'),
                array('type' => 'p', 'text' => 'Thời điểm đông khách nhất. Biển phía đông thường trong và êm — lý tưởng Bãi Sao, 4 đảo, Hòn Thơm.'),
                array('type' => 'h2', 'id' => 'mua-mua', 'text' => 'II. Mùa mưa (khoảng tháng 5–10)'),
                array('type' => 'p', 'text' => 'Có mưa buổi chiều. Bờ tây đôi khi dễ chịu hơn; VinWonders / Safari / Grand World vẫn chơi tốt. Giá phòng thường mềm hơn.'),
                array('type' => 'h2', 'id' => 'ket-luan', 'text' => 'III. Kết luận'),
                array('type' => 'p', 'text' => 'Muốn biển đẹp: ưu tiên mùa khô. Muốn tránh đông và săn giá: cân nhắc vai mùa mưa + kế hoạch linh hoạt.'),
            ),
            'faqs' => array(
                array('q' => 'Đi lễ 30/4–1/5 có đông không?', 'a' => 'Rất đông. Đặt vé máy bay + phòng trước vài tuần; VinWonders và cáp treo nên mua sớm.'),
            ),
            'galleryCount' => 5,
        ),
        array(
            'slug' => 'bai-sao-hay-bai-truong',
            'title' => 'Bãi Sao hay Bãi Trường? Chọn bãi nào để ở và tắm?',
            'zoneSlug' => 'bai-sao', 'zone' => 'Bãi Sao',
            'category' => 'Bãi Sao', 'categorySlug' => 'bai-sao',
            'tags' => array('Ở đâu?', 'Mẹo du lịch'),
            'author' => 'Minh Trí', 'publishedAt' => '15/06/2026', 'updatedAt' => '20/07/2026',
            'views' => 1980, 'rating' => 4.8, 'ratingCount' => 61,
            'excerpt' => 'Bãi Trường tiện nghỉ dưỡng và hoàng hôn; Bãi Sao đẹp tắm ban ngày — nhiều người ở Bãi Trường rồi dành một ngày đi Bãi Sao.',
            'content' => array(
                array('type' => 'p', 'text' => 'Đây là câu hỏi đặt phòng phổ biến nhất trên website Đảo Phú Quốc.'),
                array('type' => 'h2', 'id' => 'bai-truong', 'text' => 'I. Bãi Trường (Long Beach)'),
                array('type' => 'p', 'text' => 'Dải dài phía tây, nhiều resort, nhà hàng, gần Dương Đông và sân bay hơn. Hoàng hôn đẹp. Nước không phải lúc nào cũng trong như Bãi Sao.'),
                array('type' => 'h2', 'id' => 'bai-sao', 'text' => 'II. Bãi Sao'),
                array('type' => 'p', 'text' => 'Cát trắng mịn phía nam — đẹp để tắm và chụp ảnh. Ít tiện ích đêm hơn; thường là điểm day-trip nếu bạn ở Bãi Trường.'),
                array('type' => 'h2', 'id' => 'goi-y', 'text' => 'III. Gợi ý'),
                array('type' => 'ul', 'items' => array(
                    'Gia đình / lần đầu: ở Bãi Trường, day-trip Bãi Sao',
                    'Couple muốn yên: xét Ông Lang hoặc Bãi Khem',
                    'Fan công viên giải trí: gần Grand World / Vinpearl',
                )),
            ),
            'faqs' => array(),
            'galleryCount' => 4,
        ),
        array(
            'slug' => 'kinh-nghiem-vinwonders-hon-thom',
            'title' => 'Kinh nghiệm VinWonders & cáp treo Hòn Thơm: nên chơi ngày nào?',
            'zoneSlug' => 'vinpearl-grand-world', 'zone' => 'Vinpearl / Grand World',
            'category' => 'Vinpearl / Grand World', 'categorySlug' => 'vinpearl-grand-world',
            'tags' => array('Chơi gì, xem gì?', 'Chọn tour nào?'),
            'author' => 'Lan Hương', 'publishedAt' => '20/06/2026', 'updatedAt' => '05/07/2026',
            'views' => 2460, 'rating' => 4.9, 'ratingCount' => 74,
            'excerpt' => 'Đừng nhồi VinWonders + Hòn Thơm cùng một ngày — mỗi điểm cần 5–7 giờ để chơi đã.',
            'content' => array(
                array('type' => 'p', 'text' => 'Hai điểm “must” của nhiều đoàn gia đình dễ khiến lịch trình quá tải nếu xếp sai.'),
                array('type' => 'h2', 'id' => 'vinwonders', 'text' => 'I. VinWonders'),
                array('type' => 'p', 'text' => 'Nên dành trọn ngày. Đi sớm, ưu tiên công viên nước buổi sáng nếu trời nắng, trò cảm giác mạnh lúc dịu hơn.'),
                array('type' => 'h2', 'id' => 'hon-thom', 'text' => 'II. Cáp treo Hòn Thơm'),
                array('type' => 'p', 'text' => 'Một ngày riêng: di chuyển nam đảo + xếp hàng cáp treo + thời gian trên đảo. Có thể ghép Bãi Sao cùng ngày nếu bỏ công viên nước.'),
                array('type' => 'links', 'title' => 'Xem tour:', 'links' => array(
                    array('label' => 'VinWonders 1 ngày', 'route' => array('tours.show', array('zone' => 'vinpearl-grand-world', 'slug' => 'vinwonders-phu-quoc-1-ngay'))),
                    array('label' => 'Cáp treo Hòn Thơm 1 ngày', 'route' => array('tours.show', array('zone' => 'an-thoi-hon-thom', 'slug' => 'cap-treo-hon-thom-1-ngay'))),
                )),
            ),
            'faqs' => array(
                array('q' => 'Trẻ nhỏ nên chọn điểm nào trước?', 'a' => 'VinWonders / Safari thường “đã” hơn với trẻ; Hòn Thơm hợp mọi lứa tuổi nhưng sợ độ cao cần cân nhắc.'),
            ),
            'galleryCount' => 5,
        ),
        array(
            'slug' => 'chi-phi-du-lich-phu-quoc-3-ngay',
            'title' => 'Chi phí du lịch Phú Quốc 3 ngày 2 đêm hết bao nhiêu? Bảng dự trù 2026',
            'zoneSlug' => 'duong-dong', 'zone' => 'Dương Đông',
            'category' => 'Dương Đông', 'categorySlug' => 'duong-dong',
            'tags' => array('Mẹo du lịch', 'Chọn tour nào?'),
            'author' => 'Lan Hương', 'publishedAt' => '01/06/2026', 'updatedAt' => '15/06/2026',
            'views' => 4210, 'rating' => 4.9, 'ratingCount' => 118,
            'excerpt' => 'So sánh ba mức ngân sách — tiết kiệm, tầm trung, cao cấp — đã gồm ước lượng vé máy bay nội địa khứ hồi.',
            'content' => array(
                array('type' => 'p', 'text' => 'Câu hỏi phổ biến: "3 ngày Phú Quốc tốn bao nhiêu?". Dưới đây là dự trù/người (tham khảo 2026).'),
                array('type' => 'h2', 'id' => 'ba-muc', 'text' => 'I. Ba mức ngân sách'),
                array('type' => 'ul', 'items' => array(
                    'Tiết kiệm: ~4.5 – 6.5 triệu (bay promo, KS 2–3*, 4 đảo ghép, tự túc một phần ăn)',
                    'Tầm trung: ~7 – 10 triệu (KS 3–4* Bãi Trường, VinWonders hoặc Hòn Thơm, ăn hải sản vừa)',
                    'Cao cấp: từ ~12 triệu (resort 5*, spa, sunset cruise, private xe)',
                )),
                array('type' => 'h2', 'id' => 'toi-uu', 'text' => 'II. Cách tối ưu'),
                array('type' => 'p', 'text' => 'Đặt vé máy bay sớm, tránh lễ. Gộp đưa đón + tour với một đầu mối thường rẻ và đỡ lo hơn tự ghép lẻ mùa cao điểm.'),
            ),
            'faqs' => array(
                array('q' => 'Tour trọn gói có gồm vé máy bay không?', 'a' => 'Tuỳ gói — nhiều tour “trên đảo” chưa gồm bay; gói từ Sài Gòn thường có tuỳ chọn gồm khứ hồi. Kiểm tra inclusions trước khi thanh toán.'),
            ),
            'galleryCount' => 4,
        ),
        array(
            'slug' => 'an-gi-o-phu-quoc',
            'title' => 'Ăn gì ở Phú Quốc? Hải sản, bún kèn, nhà thùng và chợ đêm',
            'zoneSlug' => 'duong-dong', 'zone' => 'Dương Đông',
            'category' => 'Dương Đông', 'categorySlug' => 'duong-dong',
            'tags' => array('Ăn gì, uống gì?'),
            'author' => 'Minh Trí', 'publishedAt' => '25/06/2026', 'updatedAt' => '12/07/2026',
            'views' => 1670, 'rating' => 4.7, 'ratingCount' => 49,
            'excerpt' => 'Từ chợ đêm Dương Đông tới nhum Hàm Ninh và nước mắm nhà thùng — gợi ý ăn theo khu vực trên đảo.',
            'content' => array(
                array('type' => 'p', 'text' => 'Phú Quốc không chỉ resort — đặc sản và hải sản là một nửa lý do nhiều người quay lại.'),
                array('type' => 'h2', 'id' => 'cho-dem', 'text' => 'I. Chợ đêm Dương Đông'),
                array('type' => 'p', 'text' => 'Hải sản nướng, gỏi, sữa chua đất… giá đa dạng. Nên hỏi giá trước và chọn chỗ đông người địa phương.'),
                array('type' => 'h2', 'id' => 'dac-san', 'text' => 'II. Đặc sản nên thử'),
                array('type' => 'ul', 'items' => array('Bún kèn', 'Nhum / ghẹ Hàm Ninh', 'Sim rượu / nước tương / tiêu', 'Nước mắm Phú Quốc (nhà thùng)')),
                array('type' => 'h2', 'id' => 'hai-san', 'text' => 'III. Hải sản theo khu'),
                array('type' => 'p', 'text' => 'Bãi Sao và Hàm Ninh hợp ăn trưa biển; Bãi Trường / Ông Lang nhiều nhà hàng hoàng hôn; Grand World tiện ăn tối gia đình.'),
            ),
            'faqs' => array(),
            'galleryCount' => 4,
        ),
    ),

    'testimonials' => array(
        array('name' => 'Nguyễn Minh Anh', 'country' => 'Việt Nam', 'flag' => '🇻🇳', 'rating' => 5.0,
            'quote' => 'Ba ngày đủ VinWonders, Hòn Thơm và Bãi Sao — lịch trình không bị nhồi, xe đón sân bay đúng giờ.', 'photos' => 8, 'trip' => 'Phú Quốc 3 ngày 2 đêm', 'avatar' => NULL, 'photoUrls' => array()),
        array('name' => 'Sarah Mitchell', 'country' => 'Úc', 'flag' => '🇦🇺', 'rating' => 5.0,
            'quote' => 'Bai Sao was stunning, the Hon Thom cable car unforgettable — smooth airport transfers from PQC.', 'photos' => 10, 'trip' => 'Beach & Hon Thom', 'avatar' => NULL, 'photoUrls' => array()),
        array('name' => 'Đức Thành', 'country' => 'Việt Nam', 'flag' => '🇻🇳', 'rating' => 4.9,
            'quote' => 'Đi cùng hai con nhỏ — VinWonders và Safari là điểm nhấn, Grand World tối cũng tiện.', 'photos' => 6, 'trip' => 'Gia đình Grand World', 'avatar' => NULL, 'photoUrls' => array()),
        array('name' => 'David Chen', 'country' => 'Singapore', 'flag' => '🇸🇬', 'rating' => 5.0,
            'quote' => 'Clear booking for domestic flights into PQC plus a private sunset cruise — highly recommend.', 'photos' => 7, 'trip' => 'Honeymoon sunset', 'avatar' => NULL, 'photoUrls' => array()),
        array('name' => 'Nam & Linh', 'country' => 'Việt Nam', 'flag' => '🇻🇳', 'rating' => 5.0,
            'quote' => 'Resort Bãi Khem yên, spa đôi đáng tiền — hoàng hôn Ông Lang đẹp hơn kỳ vọng.', 'photos' => 5, 'trip' => 'Trăng mật Bãi Khem', 'avatar' => NULL, 'photoUrls' => array()),
        array('name' => 'Yuna Park', 'country' => 'Hàn Quốc', 'flag' => '🇰🇷', 'rating' => 4.8,
            'quote' => '4섬 투어와 케이블카가 좋았어요. 푸꾸옥 공항 픽업도 빨랐습니다.', 'photos' => 6, 'trip' => 'Tour 4 đảo & Hòn Thơm', 'avatar' => NULL, 'photoUrls' => array()),
    ),

    'team' => array(
        array(
            'slug' => 'nguyen-van-khang', 'name' => 'Nguyễn Văn Khang', 'role' => 'Giám đốc điều hành',
            'bio' => 'Hơn 12 năm vận hành tour và dịch vụ trên đảo Phú Quốc — tin rằng đảo ngọc cần lịch trình rõ ràng, không bán “tour ảo”...',
            'phone' => '+84 297 384 7777', 'email' => 'khang.nguyen@phuquocangiang.dev', 'area' => 'Phú Quốc, An Giang',
            'years_experience' => 12, 'languages' => array('Tiếng Việt', 'English'),
            'stat_clients' => 4200, 'stat_tours' => 860, 'stat_awards' => 3, 'is_verified' => true,
            'bio_html' => '<p>Nguyễn Văn Khang có hơn 12 năm kinh nghiệm kết nối máy bay PQC, tàu Rạch Giá và trải nghiệm trên đảo Phú Quốc.</p><p>Anh xây dựng Đảo Phú Quốc với triết lý minh bạch giá và ưu tiên đối tác bản địa.</p>',
            'bio_html_en' => '<p>Van Khang has 12 years connecting PQC flights, Rach Gia ferries and island experiences across Phu Quoc.</p>',
            'name_en' => 'Nguyen Van Khang', 'role_en' => 'Chief Executive Officer',
            'short_bio_en' => '12+ years connecting flights, ferries and island tours on Phu Quoc.',
            'achievements' => array('Xây dựng mạng lưới đối tác xe, thuyền và resort trên đảo', 'Đồng hành chương trình du lịch có trách nhiệm với rạn san hô nam đảo'),
            'skills' => array(
                array('skill' => 'Vận hành tour đảo & MICE nhỏ', 'percent' => 95),
                array('skill' => 'Quan hệ đối tác hàng không & tàu', 'percent' => 93),
                array('skill' => 'Du lịch bền vững', 'percent' => 88),
            ),
            'experiences' => array(array('title' => 'Giám đốc điều hành', 'company' => 'Đảo Phú Quốc', 'items' => array('Điều hành chiến lược sản phẩm tour & dịch vụ kết nối đảo ngọc'))),
            'degrees' => array(array('title' => 'Cử nhân Quản trị Du lịch', 'school' => 'Đại học Văn Hiến', 'items' => array())),
        ),
        array(
            'slug' => 'tran-thi-ngoc', 'name' => 'Trần Thị Ngọc', 'role' => 'Trưởng phòng thiết kế tour',
            'bio' => 'Ngọc thiết kế lịch trình cân bằng giữa biển, công viên giải trí và thời gian nghỉ — tránh nhồi VinWonders + Hòn Thơm cùng ngày...',
            'phone' => '+84 297 384 7788', 'email' => 'ngoc.tran@phuquocangiang.dev', 'area' => 'Phú Quốc & Bãi Trường',
            'years_experience' => 9, 'languages' => array('Tiếng Việt', 'English'),
            'stat_clients' => 2800, 'stat_tours' => 520, 'stat_awards' => 2, 'is_verified' => true,
            'bio_html' => '<p>Trần Thị Ngọc phụ trách tour gia đình, trăng mật và gói bay từ Sài Gòn / Hà Nội.</p>',
            'bio_html_en' => '<p>Thi Ngoc designs family, honeymoon and flight-inclusive itineraries with breathing room.</p>',
            'name_en' => 'Tran Thi Ngoc', 'role_en' => 'Head of Tour Design',
            'short_bio_en' => 'Designs balanced Phu Quoc itineraries — beach, parks and quiet time.',
            'achievements' => array('Tour tổng quan 3N2Đ đạt rating trung bình 4.9/5 trong 12 tháng'),
            'skills' => array(array('skill' => 'Thiết kế lịch trình đảo', 'percent' => 96), array('skill' => 'Sản phẩm gia đình & honeymoon', 'percent' => 93)),
            'experiences' => array(array('title' => 'Trưởng phòng thiết kế tour', 'company' => 'Đảo Phú Quốc', 'items' => array('Phụ trách sản phẩm tour đảo và gói bay'))),
            'degrees' => array(array('title' => 'Cử nhân Du lịch', 'school' => 'Đại học Hoa Sen', 'items' => array())),
        ),
        array(
            'slug' => 'le-minh-quan', 'name' => 'Lê Minh Quân', 'role' => 'Trưởng đội thuyền & trải nghiệm biển',
            'bio' => 'Quân điều phối thuyền 4 đảo, câu mực đêm và sunset cruise — ưu tiên an toàn khi gió mùa đổi hướng phía nam đảo...',
            'phone' => '+84 297 384 7799', 'email' => 'quan.le@phuquocangiang.dev', 'area' => 'An Thới & Dương Đông',
            'years_experience' => 11, 'languages' => array('Tiếng Việt', 'English cơ bản'),
            'stat_clients' => 3500, 'stat_tours' => 740, 'stat_awards' => 2, 'is_verified' => true,
            'bio_html' => '<p>Lê Minh Quân phụ trách đội thuyền snorkel/câu mực và phối hợp lịch cáp treo Hòn Thơm khi biển động.</p>',
            'bio_html_en' => '<p>Minh Quan coordinates snorkel boats, squid nights and works around Hon Thom schedules when seas pick up.</p>',
            'name_en' => 'Le Minh Quan', 'role_en' => 'Head of Boat & Sea Experiences',
            'short_bio_en' => 'Runs 4-island boats, night squid trips and sunset cruises safely.',
            'achievements' => array('Hơn 700 chuyến thuyền trải nghiệm vận hành an toàn không sự cố lớn'),
            'skills' => array(array('skill' => 'An toàn hàng hải', 'percent' => 97), array('skill' => 'Điều hành đội thuyền', 'percent' => 94)),
            'experiences' => array(array('title' => 'Trưởng đội thuyền & trải nghiệm biển', 'company' => 'Đảo Phú Quốc', 'items' => array('Phụ trách 4 đảo, câu mực đêm và sunset cruise'))),
            'degrees' => array(array('title' => 'Chứng chỉ thuyền trưởng nội thuỷ / Dive Rescue', 'school' => 'Đối tác đào tạo & Cục Đường thuỷ', 'items' => array())),
        ),
        array(
            'slug' => 'pham-thu-vy', 'name' => 'Phạm Thu Vỹ', 'role' => 'Chuyên gia tư vấn cao cấp',
            'bio' => 'Thành thạo tiếng Anh, Vỹ hỗ trợ khách lần đầu tới PQC — từ chọn Bãi Trường hay Bãi Khem tới giờ bay và vé VinWonders...',
            'phone' => '+84 297 384 7711', 'email' => 'vy.pham@phuquocangiang.dev', 'area' => 'Phú Quốc & TP.HCM',
            'years_experience' => 7, 'languages' => array('Tiếng Việt', 'English', '한국어 cơ bản'),
            'stat_clients' => 1900, 'stat_tours' => 380, 'stat_awards' => 1, 'is_verified' => true,
            'bio_html' => '<p>Phạm Thu Vỹ tư vấn gói bay và khách quốc tế, phản hồi nhanh trên Zalo/WhatsApp trước giờ bay.</p>',
            'bio_html_en' => '<p>Thu Vy advises first-time PQC travellers and international guests on beaches, parks and flight timing.</p>',
            'name_en' => 'Pham Thu Vy', 'role_en' => 'Senior Travel Consultant',
            'short_bio_en' => 'Helps first-time visitors pick beaches, park days and flight connections.',
            'achievements' => array('Đồng hành hơn 400 đoàn khách quốc tế và gia đình (2022–2026)'),
            'skills' => array(array('skill' => 'Tư vấn khách quốc tế', 'percent' => 95), array('skill' => 'Điều phối bay & phòng', 'percent' => 93)),
            'experiences' => array(array('title' => 'Chuyên gia tư vấn cao cấp', 'company' => 'Đảo Phú Quốc', 'items' => array('Phụ trách tư vấn và chăm sóc trước chuyến đi'))),
            'degrees' => array(array('title' => 'Cử nhân Ngôn ngữ Anh', 'school' => 'Đại học Khoa học Xã hội & Nhân văn TP.HCM', 'items' => array())),
        ),
    ),

    'videos' => array(
        array('title' => 'Bãi Sao Phú Quốc — cát trắng một ngày', 'description' => 'Nước trong và ghế nằm phía nam đảo.', 'date' => '18/07/2026', 'duration' => '07:20', 'tag' => 'Bãi Sao',
            'image' => 'https://i.ytimg.com/vi/PQC000000A1/hqdefault.jpg', 'imageSrcset' => NULL,
            'embedUrl' => 'https://www.youtube.com/embed/PQC000000A1?autoplay=1&rel=0&modestbranding=1&playsinline=1', 'provider' => 'youtube', 'youtubeId' => 'PQC000000A1'),
        array('title' => 'Cáp treo Hòn Thơm vượt biển', 'description' => 'View quần đảo An Thới từ cabin cáp treo.', 'date' => '05/07/2026', 'duration' => '09:40', 'tag' => 'Hòn Thơm',
            'image' => 'https://i.ytimg.com/vi/PQC000000A2/hqdefault.jpg', 'imageSrcset' => NULL,
            'embedUrl' => 'https://www.youtube.com/embed/PQC000000A2?autoplay=1&rel=0&modestbranding=1&playsinline=1', 'provider' => 'youtube', 'youtubeId' => 'PQC000000A2'),
        array('title' => 'VinWonders & Grand World về đêm', 'description' => 'Công viên ban ngày, phố đèn về tối.', 'date' => '22/06/2026', 'duration' => '08:15', 'tag' => 'Vinpearl',
            'image' => 'https://i.ytimg.com/vi/PQC000000A3/hqdefault.jpg', 'imageSrcset' => NULL,
            'embedUrl' => 'https://www.youtube.com/embed/PQC000000A3?autoplay=1&rel=0&modestbranding=1&playsinline=1', 'provider' => 'youtube', 'youtubeId' => 'PQC000000A3'),
    ),

    'gallery_albums' => array(
        array('title' => 'Gia đình Mitchell — VinWonders & Bãi Sao', 'photos' => 22, 'date' => '07/2026'),
        array('title' => 'Cặp đôi honeymoon — Bãi Khem & sunset', 'photos' => 18, 'date' => '06/2026'),
        array('title' => 'Đoàn 4 đảo — snorkel nam Phú Quốc', 'photos' => 26, 'date' => '06/2026'),
    ),

    'usps' => array(
        array('icon' => 'compass', 'sort' => 0,
            'vi' => array('title' => 'am hiểu đảo ngọc', 'description' => 'Đội ngũ làm việc lâu năm tại Phú Quốc — biết giờ bay PQC, lịch tàu Rạch Giá, điểm nước trong và chỗ ăn hải sản thật.'),




'en' => array('title' => 'pearl-island expertise', 'description' => 'Our team has years on Phu Quoc — they know PQC flight timing, Rach Gia ferries, clear-water days and real seafood spots.')),
        array('icon' => 'refund', 'sort' => 1,
            'vi' => array('title' => 'giá rõ ràng, minh bạch', 'description' => 'Báo giá trọn gói, không phí ẩn. Đổi lịch linh hoạt khi bay/tàu thay đổi vì thời tiết.'),




'en' => array('title' => 'clear, transparent pricing', 'description' => 'All-in pricing with no hidden fees. Flexible rescheduling when flights or ferries shift for weather.')),
        array('icon' => 'boat', 'sort' => 2,
            'vi' => array('title' => 'trải nghiệm biển đúng chỗ', 'description' => '4 đảo, Hòn Thơm, sunset cruise — chọn thuyền và khung giờ phù hợp thay vì tour đông nhồi điểm.'),




'en' => array('title' => 'the right sea experiences', 'description' => '4 islands, Hon Thom, sunset cruises — right boats and timing instead of overcrowded checklist tours.')),
        array('icon' => 'support', 'sort' => 3,
            'vi' => array('title' => 'hỗ trợ quanh giờ bay & tàu', 'description' => 'Đồng hành từ lúc chọn chuyến PQC hoặc tàu Rạch Giá tới khi bạn rời đảo.'),




'en' => array('title' => 'support around flights & ferries', 'description' => 'We help from choosing PQC flights or Rach Gia sailings through your island stay and departure.')),
    ),

    'offices' => array(
        array('city' => 'Dương Đông, Phú Quốc', 'address' => 'Trung tâm Dương Đông, gần chợ đêm / trục đường chính', 'phone' => '+84 297 384 7777'),
        array('city' => 'Rạch Giá (cửa ngõ đất liền)', 'address' => 'Khu vực bến tàu cao tốc / trung tâm Rạch Giá, An Giang', 'phone' => '+84 297 384 6666'),
    ),

    'values' => array(
        array('vi' => array('name' => 'Tận tâm', 'desc' => 'Mỗi chuyến đi được chăm chút như dành cho người thân'),



'en' => array('name' => 'Dedication', 'desc' => 'Every trip is crafted with the care we give our own family')),
        array('vi' => array('name' => 'Am hiểu đảo', 'desc' => 'Làm việc lâu năm tại Phú Quốc — hiểu bay, tàu, bãi và mùa'),



'en' => array('name' => 'Island expertise', 'desc' => 'Years on Phu Quoc — we know flights, ferries, beaches and seasons')),
        array('vi' => array('name' => 'Chân thành', 'desc' => 'Tư vấn trung thực, giá cả minh bạch'),



'en' => array('name' => 'Sincerity', 'desc' => 'Honest advice and transparent pricing')),
        array('vi' => array('name' => 'Trách nhiệm', 'desc' => 'Bảo vệ biển đảo và hỗ trợ đối tác bản địa'),



'en' => array('name' => 'Responsibility', 'desc' => 'Protecting the island sea and supporting local partners')),
    ),
    'value_definitions' => array(
        array('vi' => array('name' => 'Tận tâm', 'desc' => 'Mỗi chuyến đi được chăm chút như dành cho người thân'),



'en' => array('name' => 'Dedication', 'desc' => 'Every trip is crafted with the care we give our own family')),
        array('vi' => array('name' => 'Am hiểu đảo', 'desc' => 'Làm việc lâu năm tại Phú Quốc — hiểu bay, tàu, bãi và mùa'),



'en' => array('name' => 'Island expertise', 'desc' => 'Years on Phu Quoc — we know flights, ferries, beaches and seasons')),
        array('vi' => array('name' => 'Chân thành', 'desc' => 'Tư vấn trung thực, giá cả minh bạch'),



'en' => array('name' => 'Sincerity', 'desc' => 'Honest advice and transparent pricing')),
        array('vi' => array('name' => 'Trách nhiệm', 'desc' => 'Bảo vệ biển đảo và hỗ trợ đối tác bản địa'),



'en' => array('name' => 'Responsibility', 'desc' => 'Protecting the island sea and supporting local partners')),
    ),

    'reasons' => array(
        array('vi' => array('title' => 'Hướng dẫn viên và đối tác bản địa', 'desc' => 'Đội ngũ hiểu từng cung đường từ Dương Đông tới An Thới và giờ đẹp tại Bãi Sao.'),



'en' => array('title' => 'Local guides and partners', 'desc' => 'Our team knows every stretch from Duong Dong to An Thoi and the best light at Bai Sao.')),
        array('vi' => array('title' => 'Cam kết đổi lịch khi bay/tàu thay đổi', 'desc' => 'Chính sách đổi ngày/hoàn tiền rõ khi chuyến bay hoặc tàu cao tốc bị ảnh hưởng thời tiết.'),



'en' => array('title' => 'Clear weather change policy', 'desc' => 'Transparent rebooking and refunds when flights or ferries are disrupted by weather.')),
        array('vi' => array('title' => 'Làm việc trực tiếp với resort và chủ thuyền', 'desc' => 'Không qua nhiều tầng trung gian — giá tốt hơn, hỗ trợ nhanh hơn.'),



'en' => array('title' => 'Direct resort and boat partners', 'desc' => 'Fewer middlemen — better prices and faster support.')),
        array('vi' => array('title' => 'Hỗ trợ quanh giờ bay PQC', 'desc' => 'Hotline và Zalo người thật, phản hồi nhanh trước giờ bay và giờ tàu.'),



'en' => array('title' => 'Support around PQC timing', 'desc' => 'Real people on hotline and Zalo, responsive around flight and ferry schedules.')),
        array('vi' => array('title' => 'Du lịch có trách nhiệm với biển đảo', 'desc' => 'Ưu tiên thuyền vừa, hướng dẫn không đứng lên san hô, hạn chế nhựa dùng một lần.'),



'en' => array('title' => 'Sea-responsible travel', 'desc' => 'Right-sized boats, no standing on coral, and less single-use plastic.')),
    ),
    'reason_definitions' => array(
        array('vi' => array('title' => 'Hướng dẫn viên và đối tác bản địa', 'desc' => 'Đội ngũ hiểu từng cung đường từ Dương Đông tới An Thới và giờ đẹp tại Bãi Sao.'),



'en' => array('title' => 'Local guides and partners', 'desc' => 'Our team knows every stretch from Duong Dong to An Thoi and the best light at Bai Sao.')),
        array('vi' => array('title' => 'Cam kết đổi lịch khi bay/tàu thay đổi', 'desc' => 'Chính sách đổi ngày/hoàn tiền rõ khi chuyến bay hoặc tàu cao tốc bị ảnh hưởng thời tiết.'),



'en' => array('title' => 'Clear weather change policy', 'desc' => 'Transparent rebooking and refunds when flights or ferries are disrupted by weather.')),
        array('vi' => array('title' => 'Làm việc trực tiếp với resort và chủ thuyền', 'desc' => 'Không qua nhiều tầng trung gian — giá tốt hơn, hỗ trợ nhanh hơn.'),



'en' => array('title' => 'Direct resort and boat partners', 'desc' => 'Fewer middlemen — better prices and faster support.')),
        array('vi' => array('title' => 'Hỗ trợ quanh giờ bay PQC', 'desc' => 'Hotline và Zalo người thật, phản hồi nhanh trước giờ bay và giờ tàu.'),



'en' => array('title' => 'Support around PQC timing', 'desc' => 'Real people on hotline and Zalo, responsive around flight and ferry schedules.')),
        array('vi' => array('title' => 'Du lịch có trách nhiệm với biển đảo', 'desc' => 'Ưu tiên thuyền vừa, hướng dẫn không đứng lên san hô, hạn chế nhựa dùng một lần.'),



'en' => array('title' => 'Sea-responsible travel', 'desc' => 'Right-sized boats, no standing on coral, and less single-use plastic.')),
    ),

    'reference_persons' => array(
        array('name' => 'Ms. Yuna Park', 'country' => 'Hàn Quốc', 'email' => 'yuna@phuquoc.example', 'phone' => '+82 10 1234 5678', 'skype' => 'yuna.park.travel', 'image' => NULL, 'imageSrcset' => NULL),
        array('name' => 'Mr. David Chen', 'country' => 'Singapore', 'email' => 'david@phuquoc.example', 'phone' => '+65 9123 4567', 'skype' => 'david.chen.sg', 'image' => NULL, 'imageSrcset' => NULL),
        array('name' => 'Ms. Claire Dubois', 'country' => 'Pháp', 'email' => 'claire@phuquoc.example', 'phone' => '+33 6 98 76 54 32', 'skype' => 'claire.dubois.travel', 'image' => NULL, 'imageSrcset' => NULL),
    ),

    'about_page' => array(
        'vi' => array(
            'seo_title' => 'Về chúng tôi — Đảo Phú Quốc, kết nối du khách với đảo ngọc toàn diện',
            'seo_description' => 'Câu chuyện, sứ mệnh và đội ngũ Đảo Phú Quốc — thiết kế hành trình và kết nối dịch vụ trên đảo Phú Quốc (An Giang).',
            'page_title' => 'Về chúng tôi',
            'page_subtitle' => 'Hành trình chân thật trên đảo ngọc — thiết kế bởi người am hiểu Phú Quốc',
            'banner' => array('src' => NULL, 'srcset' => NULL, 'alt' => 'Ảnh banner: đội ngũ Đảo Phú Quốc'),
            'mission' => array('title' => 'Sứ mệnh của chúng tôi',
                'text' => 'Mang đến những hành trình chân thật giúp du khách chạm vào Bãi Sao, Hòn Thơm, VinWonders và nhịp sống Dương Đông — đồng thời góp phần bảo tồn biển đảo và sinh kế địa phương.',
                'image' => NULL, 'imageSrcset' => NULL),
            'vision' => array('title' => 'Tầm nhìn của chúng tôi',
                'text' => 'Trở thành cầu nối tin cậy nhất giữa du khách và đảo Phú Quốc — nơi mỗi người rời đi với cảm giác đã hiểu và yêu đảo ngọc hơn khi mới đến.',
                'image' => NULL, 'imageSrcset' => NULL),
            'sales_policy' => array('title' => 'Chính sách bán hàng minh bạch',
                'content' => 'Mọi báo giá của Đảo Phú Quốc đều liệt kê rõ từng hạng mục — không phụ phí ẩn. Trẻ em dưới 5 tuổi được miễn phí hầu hết dịch vụ mặt đất và thuyền gần bờ; trẻ 5–10 tuổi giảm 25% giá tour (trừ vé công viên có quy định riêng). Chính sách đổi ngày khi bay/tàu bị ảnh hưởng thời tiết được ghi rõ trong hợp đồng.',
                'cta_label' => 'Hỏi thêm về chính sách', 'cta_url' => NULL, 'image' => NULL, 'imageSrcset' => NULL),
            'values_section' => array('title' => 'Cam kết với giá trị cốt lõi', 'hub_label' => 'Giá trị cốt lõi', 'eyebrow' => 'Điều chúng tôi tin',
                'subtitle' => 'Bốn giá trị dẫn dắt mọi lịch trình chúng tôi thiết kế trên đảo Phú Quốc.'),
            'reasons_section' => array('title' => 'Vì sao chọn Đảo Phú Quốc?', 'eyebrow' => 'Lý do đồng hành',
                'subtitle' => 'Am hiểu đảo, minh bạch và luôn có người thật bên bạn.', 'cta_label' => 'Bắt đầu hành trình của bạn', 'cta_url' => NULL, 'image' => NULL, 'imageSrcset' => NULL),
            'reference_section' => array('title' => 'Người đại diện của chúng tôi tại nước ngoài', 'eyebrow' => 'Mạng lưới toàn cầu',
                'subtitle' => 'Bạn có thể trao đổi trực tiếp bằng ngôn ngữ của mình với đại diện Đảo Phú Quốc tại châu Á và châu Âu.'),
        ),




'en' => array(
            'seo_title' => 'About us — Đảo Phú Quốc, your complete travel & service hub for Phu Quoc Island',
            'seo_description' => 'Our story, mission and team at Đảo Phú Quốc — designing journeys and connecting services across Phu Quoc Island (An Giang).',
            'page_title' => 'About us',
            'page_subtitle' => 'Authentic journeys on the pearl island — designed by people who know Phu Quoc',
            'banner' => array('src' => NULL, 'srcset' => NULL, 'alt' => 'Đảo Phú Quốc team banner'),
            'mission' => array('title' => 'Our mission',
                'text' => 'To deliver authentic journeys that let travellers touch Bai Sao, Hon Thom, VinWonders and Duong Dong life — while supporting the island’s sea and local livelihoods.',
                'image' => NULL, 'imageSrcset' => NULL),
            'vision' => array('title' => 'Our vision',
                'text' => 'To become the most trusted bridge between travellers and Phu Quoc Island — where every guest leaves loving the pearl island more than when they arrived.',
                'image' => NULL, 'imageSrcset' => NULL),
            'sales_policy' => array('title' => 'Transparent sales policy',
                'content' => 'Every Đảo Phú Quốc quote lists each line item clearly — no hidden fees. Children under 5 travel free on most ground and nearshore boat services; ages 5–10 get 25% off (theme-park tickets follow park rules). Weather rescheduling terms for disrupted flights/ferries are written into the contract.',
                'cta_label' => 'Ask about our policy', 'cta_url' => NULL, 'image' => NULL, 'imageSrcset' => NULL),
            'values_section' => array('title' => 'Commitment to our core values', 'hub_label' => 'Core values', 'eyebrow' => 'What we believe',
                'subtitle' => 'Four values that guide every itinerary we design on Phu Quoc Island.'),
            'reasons_section' => array('title' => 'Why choose Đảo Phú Quốc?', 'eyebrow' => 'Why travel with us',
                'subtitle' => 'Deep island knowledge, clear pricing, and real people by your side.', 'cta_label' => 'Start your journey', 'cta_url' => NULL, 'image' => NULL, 'imageSrcset' => NULL),
            'reference_section' => array('title' => 'Our representatives abroad', 'eyebrow' => 'A global network',
                'subtitle' => 'Speak directly in your own language with Đảo Phú Quốc representatives across Asia and Europe.'),
        ),
    ),

    'hero_pills' => array(
        array('zone_slug' => 'bai-sao', 'vi' => array('label' => 'Bãi Sao'),



'en' => array('label' => 'Bai Sao'), 'url' => '/diem-den/bai-sao'),
        array('zone_slug' => 'vinpearl-grand-world', 'vi' => array('label' => 'VinWonders'),



'en' => array('label' => 'VinWonders'), 'url' => '/diem-den/vinpearl-grand-world'),
        array('zone_slug' => 'an-thoi-hon-thom', 'vi' => array('label' => 'Hòn Thơm'),



'en' => array('label' => 'Hon Thom'), 'url' => '/diem-den/an-thoi-hon-thom'),
    ),

    'home_sections' => array(
        'company_intro' => array(
            'vi' => array('key' => 'company_intro', 'eyebrow' => 'Chuyên gia đảo Phú Quốc', 'title' => 'Hành trình chân thật trên đảo ngọc', 'subtitle' => NULL,
                'body' => 'Đảo Phú Quốc là đơn vị lữ hành kết nối du khách với Bãi Sao, Bãi Trường, Hòn Thơm, VinWonders và nhịp sống Dương Đông. Chúng tôi không bán tour đóng gói sẵn — mỗi hành trình đều được <strong class="font-semibold text-ink">thiết kế riêng từ trải nghiệm thật</strong> trên đảo Phú Quốc (An Giang).',
                'metaLine' => 'Giấy phép kinh doanh dịch vụ lữ hành số 0297/2022/TCDL-GPLHQT', 'ctaLabel' => 'Tìm hiểu về chúng tôi', 'ctaUrl' => '/ve-chung-toi', 'image' => NULL, 'imageAlt' => 'Ảnh đội ngũ Đảo Phú Quốc'),




'en' => array('key' => 'company_intro', 'eyebrow' => 'Phu Quoc island experts', 'title' => 'Authentic journeys on the pearl island', 'subtitle' => NULL,
                'body' => 'Đảo Phú Quốc connects guests with Bai Sao, Long Beach, Hon Thom, VinWonders and Duong Dong life. We do not sell off-the-shelf packages — every itinerary is tailored from real experience on Phu Quoc (An Giang).',
                'metaLine' => 'Travel service license No. 0297/2022/TCDL-GPLHQT', 'ctaLabel' => 'Learn about us', 'ctaUrl' => '/ve-chung-toi', 'image' => NULL, 'imageAlt' => 'Đảo Phú Quốc team'),
        ),
        'featured_tours' => array(
            'vi' => array('key' => 'featured_tours', 'eyebrow' => 'Được yêu thích nhất', 'title' => 'Những tour được yêu cầu nhiều nhất', 'subtitle' => 'Những hành trình khách hàng đặt và đánh giá cao nhất trong 12 tháng qua.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'featured_tours', 'eyebrow' => 'Most popular', 'title' => 'Our most requested tours', 'subtitle' => 'Itineraries our guests book and rate highest over the past 12 months.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
        'featured_cruises' => array(
            'vi' => array('key' => 'featured_cruises', 'eyebrow' => 'Hành trình trên biển', 'title' => 'Thuyền 4 đảo, câu mực đêm & hoàng hôn', 'subtitle' => 'Những trải nghiệm thuyền được yêu thích nhất — nơi việc ra khơi trở thành một phần của chuyến đi.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'featured_cruises', 'eyebrow' => 'On the water', 'title' => '4-island boats, night squid fishing & sunsets', 'subtitle' => 'Our most loved boat experiences — where getting offshore becomes part of the trip.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
        'featured_trains' => array(
            'vi' => array('key' => 'featured_trains', 'eyebrow' => 'Ra đảo dễ dàng', 'title' => 'Vé tàu & phà Rạch Giá / Hà Tiên — Phú Quốc', 'subtitle' => 'Chọn theo tuyến: tàu cao tốc hoặc phà từ Rạch Giá / Hà Tiên — giữ chỗ trước khi ra cảng.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'featured_trains', 'eyebrow' => 'Easy island access', 'title' => 'Ferry & boat tickets Rach Gia / Ha Tien — Phu Quoc', 'subtitle' => 'Pick by route: high-speed boat or car ferry from Rach Gia / Ha Tien — reserve before you reach the port.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
        'support_services' => array(
            'vi' => array('key' => 'support_services', 'eyebrow' => 'Dịch vụ bổ trợ', 'title' => 'Chỉ chọn những gì bạn cần', 'subtitle' => 'Bay PQC, lưu trú, vui chơi và dịch vụ hỗ trợ trên đảo — linh hoạt đặt riêng theo kế hoạch của bạn.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'support_services', 'eyebrow' => 'Add-on services', 'title' => 'Choose only what you need', 'subtitle' => 'PQC flights, stays, activities, and island support — book à la carte around your plan.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
        'destinations' => array(
            'vi' => array('key' => 'destinations', 'eyebrow' => 'Khắp đảo Phú Quốc', 'title' => 'Những điểm đến được yêu thích nhất', 'subtitle' => 'Từ Dương Đông tới Bãi Sao, Hòn Thơm và Vinpearl — chọn nơi bạn muốn khám phá.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'destinations', 'eyebrow' => 'Across Phu Quoc Island', 'title' => 'Our most loved destinations', 'subtitle' => 'From Duong Dong to Bai Sao, Hon Thom and Vinpearl — choose where to explore.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
        'testimonials' => array(
            'vi' => array('key' => 'testimonials', 'eyebrow' => 'Khách hàng kể lại', 'title' => 'Trải nghiệm chân thật từ khách hàng', 'subtitle' => 'Hàng nghìn du khách đã đồng hành cùng chúng tôi trên đảo — đây là những gì họ kể lại.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => 'Xem tất cả cảm nhận', 'ctaUrl' => '/cam-nhan-khach-hang', 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'testimonials', 'eyebrow' => 'Guest stories', 'title' => 'Real experiences from our travellers', 'subtitle' => 'Thousands of guests have travelled with us on the island — here is what they say.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => 'Read all reviews', 'ctaUrl' => '/cam-nhan-khach-hang', 'image' => NULL, 'imageAlt' => NULL),
        ),
        'review_platforms' => array(
            'vi' => array('key' => 'review_platforms', 'eyebrow' => NULL, 'title' => 'Đảo Phú Quốc được đánh giá cao trên', 'subtitle' => NULL, 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'review_platforms', 'eyebrow' => NULL, 'title' => 'Đảo Phú Quốc is highly rated on', 'subtitle' => NULL, 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
        'team' => array(
            'vi' => array('key' => 'team', 'eyebrow' => 'Con người Đảo Phú Quốc', 'title' => 'Đội ngũ tận tâm của chúng tôi', 'subtitle' => 'Những con người am hiểu đảo ngọc — đồng hành từ lúc lên ý tưởng tới khi rời Phú Quốc.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => 'Gặp gỡ cả đội ngũ', 'ctaUrl' => '/doi-ngu', 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'team', 'eyebrow' => 'The Đảo Phú Quốc team', 'title' => 'Our dedicated local experts', 'subtitle' => 'People who know the pearl island — with you from the first idea until you leave.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => 'Meet the full team', 'ctaUrl' => '/doi-ngu', 'image' => NULL, 'imageAlt' => NULL),
        ),
        'videos' => array(
            'vi' => array('key' => 'videos', 'eyebrow' => 'Trải nghiệm thật', 'title' => 'Đảo Phú Quốc qua từng thước phim đẹp', 'subtitle' => 'Video chân thật do khách hàng và đội ngũ Đảo Phú Quốc ghi lại.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => 'Xem tất cả video', 'ctaUrl' => '/video-trai-nghiem', 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'videos', 'eyebrow' => 'Real experiences', 'title' => 'Phu Quoc Island in unforgettable frames', 'subtitle' => 'Authentic films from guests and our local team.', 'body' => NULL, 'metaLine' => NULL, 'ctaLabel' => 'View all videos', 'ctaUrl' => '/video-trai-nghiem', 'image' => NULL, 'imageAlt' => NULL),
        ),
        'quick_inquiry' => array(
            'vi' => array('key' => 'quick_inquiry', 'eyebrow' => 'Tư vấn miễn phí', 'title' => 'Gửi lời nhắn cho chúng tôi', 'subtitle' => NULL,
                'body' => 'Bạn chưa chắc nên chọn Bãi Trường hay Bãi Sao, mùa nào đẹp, bay hay tàu, ngân sách bao nhiêu? Để lại lời nhắn — đội ngũ Đảo Phú Quốc sẽ phản hồi trong vòng <strong class="font-semibold text-ink">24 giờ làm việc</strong>, hoàn toàn miễn phí.', 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),




'en' => array('key' => 'quick_inquiry', 'eyebrow' => 'Free advice', 'title' => 'Send us a message', 'subtitle' => NULL,
                'body' => 'Not sure between Long Beach or Bai Sao, which season, flight or ferry, or your budget? Leave a note — the Đảo Phú Quốc team will reply within <strong class="font-semibold text-ink">1 business day</strong>, free of charge.', 'metaLine' => NULL, 'ctaLabel' => NULL, 'ctaUrl' => NULL, 'image' => NULL, 'imageAlt' => NULL),
        ),
    ),

    'footer_columns' => array(
        array('title' => 'Đảo Phú Quốc', 'links' => array(
            array('label' => 'Về chúng tôi', 'route' => array('about')),
            array('label' => 'Cảm nhận khách hàng', 'route' => array('reviews')),
            array('label' => 'Đội ngũ của chúng tôi', 'route' => array('team')),
            array('label' => 'Thư viện khoảnh khắc', 'route' => array('gallery')),
            array('label' => 'Nhận báo giá miễn phí', 'route' => array('customize')),
        )),
        array('title' => 'Tour được yêu thích', 'links' => array(
            array('label' => 'Phú Quốc 3 ngày 2 đêm', 'route' => array('tours.show', array('zone' => 'duong-dong', 'slug' => 'phu-quoc-3-ngay-tong-quan-dao'))),
            array('label' => 'VinWonders 1 ngày', 'route' => array('tours.show', array('zone' => 'vinpearl-grand-world', 'slug' => 'vinwonders-phu-quoc-1-ngay'))),
            array('label' => 'Tour 4 đảo snorkel', 'route' => array('tours.show', array('zone' => 'an-thoi-hon-thom', 'slug' => 'tour-4-dao-snorkel-phu-quoc'))),
            array('label' => 'Cáp treo Hòn Thơm', 'route' => array('tours.show', array('zone' => 'an-thoi-hon-thom', 'slug' => 'cap-treo-hon-thom-1-ngay'))),
            array('label' => 'Bãi Sao 1 ngày', 'route' => array('tours.show', array('zone' => 'bai-sao', 'slug' => 'bai-sao-1-ngay-nghi-bien'))),
            array('label' => 'Combo Rạch Giá — Phú Quốc', 'route' => array('tours.show', array('zone' => 'ket-hop-rach-gia', 'slug' => 'rach-gia-phu-quoc-tau-cao-toc-3n2d'))),
        )),
        array('title' => 'Điểm đến nổi bật', 'links' => array(
            array('label' => 'Bãi Sao', 'route' => array('guide.zone', array('zone' => 'bai-sao'))),
            array('label' => 'Hòn Thơm', 'route' => array('cruises.index', array('type' => 'thuyen-4-dao'))),
            array('label' => 'Vinpearl / Grand World', 'route' => array('guide.zone', array('zone' => 'vinpearl-grand-world'))),
            array('label' => 'Ông Lang', 'route' => array('tours.show', array('zone' => 'ong-lang', 'slug' => 'sunset-cruise-ong-lang-bai-truong'))),
        )),
        array('title' => 'Cẩm nang du lịch', 'links' => array(
            array('label' => 'Từ Sài Gòn / Hà Nội đi Phú Quốc', 'route' => array('guide.show', array('zone' => 'ket-hop-rach-gia', 'slug' => 'tu-sai-gon-ha-noi-di-phu-quoc'))),
            array('label' => 'Phú Quốc mùa nào đẹp nhất?', 'route' => array('guide.show', array('zone' => 'duong-dong', 'slug' => 'phu-quoc-mua-nao-dep-nhat'))),
            array('label' => 'Bãi Sao hay Bãi Trường?', 'route' => array('guide.show', array('zone' => 'bai-sao', 'slug' => 'bai-sao-hay-bai-truong'))),
            array('label' => 'Chi phí du lịch Phú Quốc 3 ngày', 'route' => array('guide.show', array('zone' => 'duong-dong', 'slug' => 'chi-phi-du-lich-phu-quoc-3-ngay'))),
        )),
    ),

    'footer_seo_links' => array(
        array('label' => 'Cẩm nang du lịch Phú Quốc', 'route' => array('guide.zone', array('zone' => 'duong-dong'))),
        array('label' => 'Cẩm nang Bãi Sao', 'route' => array('guide.zone', array('zone' => 'bai-sao'))),
        array('label' => 'Tour Phú Quốc trọn gói', 'route' => array('tours.index', array('zone' => 'duong-dong'))),
        array('label' => 'Thuyền 4 đảo', 'route' => array('cruises.index', array('type' => 'thuyen-4-dao'))),
        array('label' => 'Thuyền ngắm hoàng hôn', 'route' => array('cruises.index', array('type' => 'thuyen-hoang-hon'))),
        array('label' => 'Thiết kế tour riêng', 'route' => array('customize')),
        array('label' => 'Video trải nghiệm', 'route' => array('videos')),
    ),

    /* ── Taxonomy tour — phân luồng Danh mục / Chủ đề (README §3) ───────────────
     | DANH MỤC = type=region — một trang cho mỗi vùng GEO trên đảo + combo cửa ngõ
     |            đất liền. Không đặt tên theo số ngày.
     | CHỦ ĐỀ   = type=theme, gắn hub zone `duong-dong`:
     |            (A) 5 chủ đề thời lượng: trong ngày · 2N1D · 3N2D · 4N3D · từ 5 ngày
     |            (B) insight / phân khúc: vui chơi gia đình, biển nam đảo (cross-zone),
     |                trăng mật biển, combo đất liền.
     | type=duration ĐÃ GỠ khỏi hub — trùng nhóm chủ đề thời lượng (A).
     | Chủ đề không clone tên zone GEO: không có theme "Bãi Sao" vì đã có zone `bai-sao`;
     | `bien-nam-dao` được giữ vì trải trên nhiều zone (An Thới / Hòn Thơm + Bãi Sao).
     | Quan hệ nhiều–nhiều: một tour gắn nhiều danh mục GEO và nhiều chủ đề qua
     | `packageSlugs[]`; `travel_styles` là mã filter khớp chủ đề, không tạo trang riêng.
     */
    'tour_categories' => array(
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'tour-duong-dong',
            'type' => 'region',
            'sort' => 0,
            'packageSlugs' => array(
                'phu-quoc-3-ngay-tong-quan-dao',
                'vuon-tieu-nuoc-mam-nha-tu-1-ngay',
            ),
            'name' => array(
                'vi' => 'Tour trung tâm Dương Đông',
                'en' => 'Duong Dong town tours',
            ),
            'subtitle' => array(
                'vi' => 'Chợ đêm, cảng cá, nhà thùng nước mắm và vườn tiêu quanh thị trấn.',
                'en' => 'Night market, fishing harbour, fish-sauce houses and pepper farms around town.',
            ),
            'seo_body' => array(
                'vi' => 'Dương Đông là cửa ngõ của đảo: hầu hết khách nhận phòng, thuê xe và bắt đầu hành trình từ đây. Các tour trong danh mục này khai thác phần "đời sống đảo" — chợ, cảng, nhà thùng và nghề tiêu — thay vì bãi tắm.',
                'en' => 'Duong Dong is the island gateway where most guests check in, rent transport and start their trip. Tours here focus on island life — markets, harbour, fish-sauce houses and pepper farms — rather than beaches.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'bai-truong',
            'slug' => 'tour-bai-truong',
            'type' => 'region',
            'sort' => 1,
            'packageSlugs' => array(
                'phu-quoc-tu-sai-gon-4n3d',
                'phu-quoc-3-ngay-tong-quan-dao',
                'sunset-cruise-ong-lang-bai-truong',
            ),
            'name' => array(
                'vi' => 'Tour Bãi Trường (Long Beach)',
                'en' => 'Bai Truong (Long Beach) tours',
            ),
            'subtitle' => array(
                'vi' => 'Dải resort phía tây — nền cho hầu hết gói nghỉ dưỡng nhiều ngày.',
                'en' => 'The west-coast resort strip — the base for most multi-day stays.',
            ),
            'seo_body' => array(
                'vi' => 'Bãi Trường là dải bãi dài nhất Phú Quốc và cũng là nơi tập trung resort, quán bar bãi biển và điểm ngắm hoàng hôn. Danh mục này gồm các gói lấy Bãi Trường làm điểm lưu trú chính rồi toả đi nam đảo hoặc Vinpearl.',
                'en' => 'Bai Truong is the island’s longest beach and the heart of its resort, beach-bar and sunset scene. This category collects packages that base at Bai Truong and radiate out to the south island or Vinpearl.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'bai-sao',
            'slug' => 'tour-bai-sao',
            'type' => 'region',
            'sort' => 2,
            'packageSlugs' => array(
                'bai-sao-1-ngay-nghi-bien',
                'lang-chai-ham-ninh-nua-ngay',
                'phu-quoc-3-ngay-tong-quan-dao',
            ),
            'name' => array(
                'vi' => 'Tour Bãi Sao & Hàm Ninh',
                'en' => 'Bai Sao & Ham Ninh tours',
            ),
            'subtitle' => array(
                'vi' => 'Cát trắng phía nam và làng chài hải sản phía đông nam.',
                'en' => 'Southern white sand and the southeast seafood fishing village.',
            ),
            'seo_body' => array(
                'vi' => 'Bãi Sao được nhắc tới nhiều nhất khi nói về bãi tắm Phú Quốc, thường đi trong ngày và ghép cùng làng chài Hàm Ninh. Danh mục vùng này gom mọi chương trình có điểm dừng chính ở bờ đông nam.',
                'en' => 'Bai Sao is the most talked-about swim stop on Phu Quoc, usually visited as a day trip paired with Ham Ninh fishing village. This zone category gathers every programme whose main stop is the southeast coast.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'bai-khem',
            'slug' => 'tour-bai-khem',
            'type' => 'region',
            'sort' => 3,
            'packageSlugs' => array(
                'honeymoon-bai-khem-ong-lang-3n2d',
            ),
            'name' => array(
                'vi' => 'Tour Bãi Khem',
                'en' => 'Bai Khem tours',
            ),
            'subtitle' => array(
                'vi' => 'Bãi cát trắng cao cấp phía đông nam — yên và sang.',
                'en' => 'The upscale white-sand beach in the southeast — quiet and polished.',
            ),
            'seo_body' => array(
                'vi' => 'Bãi Khem là lựa chọn của khách muốn bãi đẹp mà không đông: khu nghỉ cao cấp, cát trắng và đường ra cảng An Thới rất gần. Phù hợp couple và khách nghỉ dưỡng dài ngày.',
                'en' => 'Bai Khem suits guests who want a beautiful but uncrowded beach: upscale resorts, white sand and quick access to An Thoi harbour. Ideal for couples and longer resort stays.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'ong-lang',
            'slug' => 'tour-ong-lang',
            'type' => 'region',
            'sort' => 4,
            'packageSlugs' => array(
                'sunset-cruise-ong-lang-bai-truong',
                'honeymoon-bai-khem-ong-lang-3n2d',
            ),
            'name' => array(
                'vi' => 'Tour Ông Lang',
                'en' => 'Ong Lang tours',
            ),
            'subtitle' => array(
                'vi' => 'Bãi tây bắc yên tĩnh — boutique resort và hoàng hôn.',
                'en' => 'Quiet northwest beach — boutique resorts and sunsets.',
            ),
            'seo_body' => array(
                'vi' => 'Ông Lang giữ được nhịp chậm hơn Bãi Trường: bãi đá xen cát, boutique resort nhỏ và hoàng hôn nhìn thẳng ra biển. Danh mục này gồm các chương trình lấy bờ tây bắc làm trọng tâm.',
                'en' => 'Ong Lang keeps a slower pace than Bai Truong: mixed rock-and-sand shore, small boutique resorts and open-sea sunsets. This category covers programmes centred on the northwest coast.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'an-thoi-hon-thom',
            'slug' => 'tour-an-thoi-hon-thom',
            'type' => 'region',
            'sort' => 5,
            'packageSlugs' => array(
                'cap-treo-hon-thom-1-ngay',
                'tour-4-dao-snorkel-phu-quoc',
                'phu-quoc-3-ngay-tong-quan-dao',
                'thuyen-4-dao-phu-quoc',
                'thuyen-lan-nam-dao-phu-quoc',
            ),
            'name' => array(
                'vi' => 'Tour An Thới & Hòn Thơm',
                'en' => 'An Thoi & Hon Thom tours',
            ),
            'subtitle' => array(
                'vi' => 'Cảng nam đảo, cáp treo kỷ lục và quần đảo snorkel.',
                'en' => 'South harbour, the record cable car and the snorkel archipelago.',
            ),
            'seo_body' => array(
                'vi' => 'An Thới là điểm xuất phát của gần như mọi hoạt động dưới nước ở Phú Quốc: cáp treo ba dây sang Hòn Thơm, thuyền 4 đảo và các điểm lặn quanh quần đảo. Danh mục vùng này gom cả tour bộ và tour thuyền khởi hành từ cảng nam.',
                'en' => 'An Thoi is the launch point for nearly every water activity on Phu Quoc: the three-cable car to Hon Thom, four-island boats and the archipelago dive sites. This zone category gathers both land tours and boat trips leaving the south harbour.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'ganh-dau-rach-vem',
            'slug' => 'tour-ganh-dau-rach-vem',
            'type' => 'region',
            'sort' => 6,
            'packageSlugs' => array(
                'kayak-rach-vem-nua-ngay',
            ),
            'name' => array(
                'vi' => 'Tour Gành Dầu & Rạch Vẹm',
                'en' => 'Ganh Dau & Rach Vem tours',
            ),
            'subtitle' => array(
                'vi' => 'Mũi cực tây — kayak, rừng ngập mặn và hoàng hôn Gành Dầu.',
                'en' => 'The far-west cape — kayaking, mangroves and Ganh Dau sunsets.',
            ),
            'seo_body' => array(
                'vi' => 'Phía bắc — tây bắc đảo còn thưa khách: rừng ngập mặn Rạch Vẹm, bãi sao biển theo mùa và mũi Gành Dầu nhìn sang Campuchia. Danh mục này dành cho khách thích hoạt động nhẹ và cảnh vắng.',
                'en' => 'The island’s north and northwest stay quiet: Rach Vem mangroves, seasonal starfish flats and Ganh Dau cape looking across to Cambodia. This category suits guests who want light activity and empty scenery.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'vinpearl-grand-world',
            'slug' => 'tour-vinpearl-grand-world',
            'type' => 'region',
            'sort' => 7,
            'packageSlugs' => array(
                'vinwonders-phu-quoc-1-ngay',
                'safari-phu-quoc-1-ngay',
                'gia-dinh-grand-world-vinwonders-2n1d',
                'phu-quoc-3-ngay-tong-quan-dao',
                'phu-quoc-tu-sai-gon-4n3d',
            ),
            'name' => array(
                'vi' => 'Tour Vinpearl & Grand World',
                'en' => 'Vinpearl & Grand World tours',
            ),
            'subtitle' => array(
                'vi' => 'VinWonders, Safari, phố đêm Grand World và khu nghỉ Vinpearl.',
                'en' => 'VinWonders, Safari, the Grand World night street and Vinpearl resorts.',
            ),
            'seo_body' => array(
                'vi' => 'Cụm Vinpearl ở bắc đảo là khu giải trí lớn nhất Phú Quốc — công viên nước, safari bán hoang dã, show thực cảnh và phố đêm. Danh mục vùng này gom cả vé lẻ trong ngày lẫn gói nghỉ nhiều ngày quanh khu.',
                'en' => 'The Vinpearl cluster in the north is Phu Quoc’s largest entertainment zone — water park, semi-wild safari, live shows and a night street. This zone category covers both single-day visits and multi-day stays nearby.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'ket-hop-rach-gia',
            'slug' => 'combo-rach-gia-ha-tien',
            'type' => 'region',
            'sort' => 8,
            'packageSlugs' => array(
                'rach-gia-phu-quoc-tau-cao-toc-3n2d',
            ),
            'name' => array(
                'vi' => 'Combo Rạch Giá / Hà Tiên — Phú Quốc',
                'en' => 'Rach Gia / Ha Tien — Phu Quoc combos',
            ),
            'subtitle' => array(
                'vi' => 'Cửa ngõ đất liền — tàu cao tốc từ Rạch Giá hoặc Hà Tiên.',
                'en' => 'The mainland gateway — high-speed ferries from Rach Gia or Ha Tien.',
            ),
            'seo_body' => array(
                'vi' => 'Không bắt buộc phải bay tới Phú Quốc: tàu cao tốc từ Rạch Giá hoặc Hà Tiên thường rẻ hơn và dễ ghép với hành trình miền Tây. Danh mục combo này gồm các gói tính cả chặng đất liền và vé tàu khứ hồi.',
                'en' => 'Flying is not the only way in: high-speed ferries from Rach Gia or Ha Tien are usually cheaper and slot neatly into a Mekong Delta trip. These combos price the mainland leg and the return ferry together.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'tour-trong-ngay',
            'type' => 'theme',
            'sort' => 0,
            'minDays' => 1,
            'maxDays' => 1,
            'packageSlugs' => array(
                'vinwonders-phu-quoc-1-ngay',
                'cap-treo-hon-thom-1-ngay',
                'tour-4-dao-snorkel-phu-quoc',
                'vuon-tieu-nuoc-mam-nha-tu-1-ngay',
                'bai-sao-1-ngay-nghi-bien',
                'safari-phu-quoc-1-ngay',
                'kayak-rach-vem-nua-ngay',
                'lang-chai-ham-ninh-nua-ngay',
                'sunset-cruise-ong-lang-bai-truong',
            ),
            'name' => array(
                'vi' => 'Tour trong ngày',




'en' => 'Day tours',
            ),
            'subtitle' => array(
                'vi' => 'Trọn vẹn trong ngày — không qua đêm.',




'en' => 'Full day — no overnight.',
            ),
            'seo_body' => array(
                'vi' => 'Lọc theo thời lượng — khác trang danh mục theo từng vùng.',




'en' => 'Duration filter — distinct from per-zone GEO category pages.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'tour-2-ngay-1-dem',
            'type' => 'theme',
            'sort' => 1,
            'minDays' => 2,
            'maxDays' => 2,
            'packageSlugs' => array(
                'gia-dinh-grand-world-vinwonders-2n1d',
            ),
            'name' => array(
                'vi' => 'Tour 2 ngày 1 đêm',




'en' => '2 days 1 night',
            ),
            'subtitle' => array(
                'vi' => 'Cuối tuần ngắn, homestay hoặc resort một đêm.',




'en' => 'Short weekend, one-night homestay or resort.',
            ),
            'seo_body' => array(
                'vi' => 'Lựa chọn phổ biến 2 ngày 1 đêm — lọc theo số ngày.',




'en' => '2N1D sweet spot — hub duration filter.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'tour-3-ngay-2-dem',
            'type' => 'theme',
            'sort' => 2,
            'minDays' => 3,
            'maxDays' => 3,
            'packageSlugs' => array(
                'phu-quoc-3-ngay-tong-quan-dao',
                'honeymoon-bai-khem-ong-lang-3n2d',
                'rach-gia-phu-quoc-tau-cao-toc-3n2d',
            ),
            'name' => array(
                'vi' => 'Tour 3 ngày 2 đêm',




'en' => '3 days 2 nights',
            ),
            'subtitle' => array(
                'vi' => 'Khám phá vừa đủ — hai đêm nghỉ.',




'en' => 'Enough depth — two overnights.',
            ),
            'seo_body' => array(
                'vi' => 'Gói 3 ngày 2 đêm phổ biến — không trùng danh mục theo vùng.',




'en' => 'Popular 3N2D packages — not a GEO zone duplicate.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'tour-4-ngay-3-dem',
            'type' => 'theme',
            'sort' => 3,
            'minDays' => 4,
            'maxDays' => 4,
            'packageSlugs' => array(
                'phu-quoc-tu-sai-gon-4n3d',
            ),
            'name' => array(
                'vi' => 'Tour 4 ngày 3 đêm',




'en' => '4 days 3 nights',
            ),
            'subtitle' => array(
                'vi' => 'Khám phá sâu, ba đêm trải nghiệm.',




'en' => 'Deeper exploration, three nights.',
            ),
            'seo_body' => array(
                'vi' => 'Lịch 4 ngày 3 đêm — lọc theo thời lượng.',




'en' => '4N3D itineraries — hub duration filter.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'tour-tu-5-ngay',
            'type' => 'theme',
            'sort' => 4,
            'minDays' => 5,
            'maxDays' => null,
            'packageSlugs' => array(),
            'name' => array(
                'vi' => 'Tour từ 5 ngày',




'en' => '5+ day tours',
            ),
            'subtitle' => array(
                'vi' => 'Combo dài ngày, nhiều điểm đến.',




'en' => 'Extended combos and multi-destination trips.',
            ),
            'seo_body' => array(
                'vi' => 'Tour dài và combo — lọc theo thời lượng, không trùng danh mục vùng.',




'en' => 'Long tours & combos — duration insight, not a GEO page.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'bien-nam-dao',
            'type' => 'theme',
            'sort' => 11,
            'packageSlugs' => array(
                'tour-4-dao-snorkel-phu-quoc',
                'cap-treo-hon-thom-1-ngay',
                'bai-sao-1-ngay-nghi-bien',
                'thuyen-4-dao-phu-quoc',
                'thuyen-lan-nam-dao-phu-quoc',
            ),
            'name' => array(
                'vi' => 'Tour biển nam đảo',
                'en' => 'South-island sea tours',
            ),
            'subtitle' => array(
                'vi' => 'Snorkel 4 đảo, cáp treo Hòn Thơm và cát trắng Bãi Sao — trải trên nhiều vùng.',
                'en' => 'Four-island snorkelling, the Hon Thom cable car and Bai Sao white sand — across several zones.',
            ),
            'seo_body' => array(
                'vi' => 'Nửa phía nam Phú Quốc là nơi tập trung trải nghiệm biển: rạn san hô quanh quần đảo An Thới, cáp treo vượt vịnh sang Hòn Thơm và bãi tắm Bãi Sao. Đây là chủ đề xuyên vùng — gom tour và thuyền từ nhiều zone khác nhau, khác với trang danh mục theo từng vùng GEO.',
                'en' => 'Phu Quoc’s southern half holds the island’s best water experiences: reefs around the An Thoi archipelago, the bay-crossing cable car to Hon Thom and Bai Sao beach. This is a cross-zone theme that pulls tours and boats from several zones — distinct from the per-zone GEO category pages.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'vui-choi-gia-dinh',
            'type' => 'theme',
            'sort' => 10,
            'packageSlugs' => array(
                'vinwonders-phu-quoc-1-ngay',
                'safari-phu-quoc-1-ngay',
                'gia-dinh-grand-world-vinwonders-2n1d',
                'thuyen-cau-muc-dem-phu-quoc',
            ),
            'name' => array(
                'vi' => 'Tour vui chơi gia đình',
                'en' => 'Family fun tours',
            ),
            'subtitle' => array(
                'vi' => 'VinWonders, Safari, Grand World và câu mực đêm — lịch trình dễ đi cùng trẻ nhỏ.',
                'en' => 'VinWonders, Safari, Grand World and night squid fishing — itineraries that work with kids.',
            ),
            'seo_body' => array(
                'vi' => 'Đây là chủ đề dành cho khách đi cùng trẻ nhỏ: công viên nước và safari có lối đi xe điện, Grand World đi bộ được buổi tối, còn câu mực đêm là hoạt động trên thuyền lớn tương đối êm. Chủ đề gom tour từ nhiều vùng nên không trùng trang danh mục GEO.',
                'en' => 'A theme for travellers with children: the water park and safari have shuttle access, Grand World is walkable at night, and night squid fishing runs on larger, steadier boats. It pulls tours from several zones, so it never duplicates a GEO category page.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'trang-mat-bien',
            'type' => 'theme',
            'sort' => 12,
            'packageSlugs' => array(
                'honeymoon-bai-khem-ong-lang-3n2d',
                'sunset-cruise-ong-lang-bai-truong',
                'thuyen-hoang-hon-phu-quoc',
            ),
            'name' => array(
                'vi' => 'Tour trăng mật & nghỉ đôi',
                'en' => 'Honeymoon & couples tours',
            ),
            'subtitle' => array(
                'vi' => 'Bãi Khem, Ông Lang và thuyền hoàng hôn — riêng tư, ít di chuyển.',
                'en' => 'Bai Khem, Ong Lang and sunset boats — private, with little transfer time.',
            ),
            'seo_body' => array(
                'vi' => 'Chủ đề trăng mật chọn các bãi yên nhất đảo và giữ lịch trình thoáng: một buổi thuyền hoàng hôn, còn lại là thời gian nghỉ. Phù hợp couple, khách kỷ niệm và ai muốn tránh khu công viên đông người.',
                'en' => 'The honeymoon theme picks the island’s quietest beaches and keeps the schedule light: one sunset cruise, and the rest as resort time. It suits couples, anniversary trips and anyone avoiding the busy theme-park side.',
            ),
            'faqs' => array(),
        ),
        array(
            'zoneSlug' => 'duong-dong',
            'slug' => 'combo-dat-lien',
            'type' => 'theme',
            'sort' => 13,
            'packageSlugs' => array(
                'rach-gia-phu-quoc-tau-cao-toc-3n2d',
                'phu-quoc-tu-sai-gon-4n3d',
            ),
            'name' => array(
                'vi' => 'Combo từ đất liền',
                'en' => 'Mainland combo tours',
            ),
            'subtitle' => array(
                'vi' => 'Gói tính cả chặng Sài Gòn / Rạch Giá / Hà Tiên — bay thẳng hoặc tàu cao tốc.',
                'en' => 'Packages that price the Saigon / Rach Gia / Ha Tien leg — direct flight or high-speed ferry.',
            ),
            'seo_body' => array(
                'vi' => 'Chủ đề này dành cho khách khởi hành từ đất liền và muốn một báo giá duy nhất gồm cả chặng ra đảo. Có hai hướng: bay thẳng từ Sài Gòn cho nhanh, hoặc tàu cao tốc Rạch Giá / Hà Tiên để ghép thêm hành trình miền Tây.',
                'en' => 'This theme is for travellers starting on the mainland who want a single quote that includes the journey out. Two routes exist: a direct flight from Saigon for speed, or the Rach Gia / Ha Tien ferry to bolt on a Mekong Delta leg.',
            ),
            'faqs' => array(),
        ),
    ),

    'listing_faqs' => array(
        array('q' => 'Thời tiết Phú Quốc tháng nào đẹp nhất để đi tour trọn gói?', 'a' => 'Khoảng tháng 11–4 (mùa khô) thường đẹp để tắm biển phía đông (Bãi Sao, 4 đảo). Tháng 5–10 có mưa nhưng VinWonders / Safari / Grand World vẫn chơi tốt và giá thường mềm hơn.'),
        array('q' => 'Tour trọn gói đã bao gồm vé máy bay / tàu ra đảo chưa?', 'a' => 'Tuỳ tour — các gói “trên đảo” thường chưa gồm bay PQC hay tàu Rạch Giá; gói từ Sài Gòn hoặc combo cửa ngõ thường có tuỳ chọn gồm. Xem mục inclusions trước khi đặt.'),
        array('q' => 'Tôi có thể đặt tour riêng (private) cho gia đình không?', 'a' => 'Được. Xe riêng, thuyền snorkel và hầu hết lịch trình đều có phương án private — dùng form “Thiết kế tour riêng” để nhận báo giá trong 24 giờ.'),
        array('q' => 'Chính sách khi bay hoặc tàu bị ảnh hưởng thời tiết như thế nào?', 'a' => 'Được đổi ngày miễn phí hoặc hoàn theo điều kiện hãng bay / nhà tàu khi chuyến bị huỷ chính thức — chi tiết ghi trong hợp đồng/voucher.'),
        array('q' => 'Nên ở Bãi Trường, Bãi Sao hay gần Grand World?', 'a' => 'Bãi Trường tiện nghỉ và gần nhiều tiện ích; Bãi Sao đẹp tắm (thường day-trip); gần Grand World hợp gia đình mê công viên giải trí. Ông Lang / Bãi Khem hợp couple muốn yên.'),
    ),

    'duration_buckets' => array(
        'half-day' => 'Nửa ngày',
        '1-day' => '1 ngày',
        '2n1d' => '2 ngày 1 đêm',
        '3n2d' => '3 ngày 2 đêm',
        '4n3d' => '4 ngày 3 đêm',
        '5-plus-days' => 'Từ 5 ngày',
    ),

    'travel_style_labels' => array(
        'day-trip' => 'Tour trong ngày',
        '2n1d' => '2 ngày 1 đêm',
        '3n2d' => '3 ngày 2 đêm',
        '4n3d' => '4 ngày 3 đêm',
        '5-plus-days' => 'Từ 5 ngày',
        'vui-choi-gia-dinh' => 'Tour vui chơi gia đình',
        'bien-nam-dao' => 'Tour biển nam đảo',
        'trang-mat-bien' => 'Tour trăng mật & nghỉ đôi',
        'combo-dat-lien' => 'Combo từ đất liền',
    ),
);

/* ── company + catalogue dịch vụ (gom trong seed dự án — 1 file / 1 PROJECT_SEED) ── */
$__servicesSeed = array(
    'service_clusters' => array(
        array('code' => 'ferry', 'nav_label' => 'Tàu / Phà', 'label' => 'Vé tàu cao tốc & phà', 'icon' => 'ship', 'hub_key' => 'ferries_hub', 'sort' => 1),
        array('code' => 'flight', 'nav_label' => 'Máy bay & đưa đón', 'label' => 'Vé máy bay & đưa đón sân bay', 'icon' => 'plane', 'hub_key' => 'flights_hub', 'sort' => 2),
        array('code' => 'stay', 'nav_label' => 'Lưu trú', 'label' => 'Khách sạn, resort & homestay', 'icon' => 'building', 'hub_key' => 'stays_hub', 'sort' => 3),
        array('code' => 'experience', 'nav_label' => 'Vui chơi', 'label' => 'Vé vui chơi & trải nghiệm', 'icon' => 'sparkles', 'hub_key' => 'experiences_hub', 'sort' => 4),
        array('code' => 'other', 'nav_label' => 'Dịch vụ', 'label' => 'Dịch vụ khác', 'icon' => 'briefcase', 'hub_key' => 'extras_hub', 'sort' => 5),
    ),

    'service_categories' => array(
        // FERRY — phân theo tuyến / điểm đến (thương hiệu chi tiết trong bài cẩm nang)
        array('cluster' => 'ferry', 'slug' => 'tau-cao-toc-rach-gia-phu-quoc', 'name' => 'Tàu cao tốc Rạch Giá — Phú Quốc', 'sort' => 1, 'intro' => 'Vé tàu cao tốc tuyến Rạch Giá (An Giang) ↔ Phú Quốc — hành trình phổ biến từ đất liền; lịch theo thủy triều và thời tiết.'),
        array('cluster' => 'ferry', 'slug' => 'tau-cao-toc-ha-tien-phu-quoc', 'name' => 'Tàu cao tốc Hà Tiên — Phú Quốc', 'sort' => 2, 'intro' => 'Vé tàu cao tốc tuyến Hà Tiên ↔ Phú Quốc — cửa ngõ gần biên giới, hành trình thường ngắn hơn Rạch Giá.'),
        array('cluster' => 'ferry', 'slug' => 'pha-cao-toc-rach-gia-thanh-thoi', 'name' => 'Phà cao tốc Rạch Giá — Phú Quốc (Thạnh Thới)', 'sort' => 3, 'intro' => 'Phà cao tốc Thạnh Thới tuyến Rạch Giá ↔ Phú Quốc (Bãi Vòng) — chở khách, xe máy và ô tô.'),
        array('cluster' => 'ferry', 'slug' => 'pha-ha-tien-phu-quoc', 'name' => 'Phà Hà Tiên — Phú Quốc', 'sort' => 4, 'intro' => 'Phà từ Hà Tiên ra Phú Quốc — nhiều chuyến hơn tuyến Rạch Giá, phù hợp mang xe hoặc xuất phát khu biên giới.'),
        array('cluster' => 'ferry', 'slug' => 'xe-sai-gon-rach-gia', 'name' => 'Sài Gòn — Rạch Giá / Hà Tiên (nối tàu)', 'sort' => 5, 'intro' => 'Xe limousine / xe khách tới bến tàu hoặc bến phà trước giờ xuất bến ra Phú Quốc.'),
        // FLIGHT
        array('cluster' => 'flight', 'slug' => 'noi-dia-toi-pqc', 'name' => 'Vé nội địa tới Phú Quốc (Phú Quốc)', 'sort' => 1, 'intro' => 'Bay thẳng Sài Gòn/Hà Nội và các tỉnh thành tới sân bay quốc tế Phú Quốc.'),
        array('cluster' => 'flight', 'slug' => 'quoc-te-toi-pqc', 'name' => 'Vé quốc tế tới Phú Quốc (Phú Quốc)', 'sort' => 2, 'intro' => 'Chuyến bay quốc tế tới PQC (khi có lịch) hoặc nối chuyến qua Sài Gòn/Hà Nội.'),
        array('cluster' => 'flight', 'slug' => 'dua-don-san-bay-pqc', 'name' => 'Đưa đón sân bay Phú Quốc', 'sort' => 3, 'intro' => 'Xe riêng từ PQC tới resort / khách sạn trên đảo.'),
        // STAY
        array('cluster' => 'stay', 'slug' => 'resort-bai-truong-duong-dong', 'name' => 'Resort & KS Bãi Trường / Dương Đông', 'sort' => 1, 'intro' => 'Lưu trú sát Long Beach hoặc trung tâm Dương Đông — tiện nghi và gần tiện ích.'),
        array('cluster' => 'stay', 'slug' => 'resort-bai-sao', 'name' => 'Resort & bungalow Bãi Sao', 'sort' => 2, 'intro' => 'Nghỉ gần cát trắng phía nam — đẹp tắm, yên hơn khu tây đông đúc.'),
        array('cluster' => 'stay', 'slug' => 'resort-ong-lang', 'name' => 'Boutique resort Ông Lang', 'sort' => 3, 'intro' => 'Nghỉ yên tĩnh phía tây bắc — hoàng hôn và không gian riêng tư.'),
        array('cluster' => 'stay', 'slug' => 'vinpearl-resort', 'name' => 'Vinpearl / gần Grand World', 'sort' => 4, 'intro' => 'Khu nghỉ Vinpearl và khách sạn gần phố đêm Grand World.'),
        array('cluster' => 'stay', 'slug' => 'resort-bai-khem', 'name' => 'Resort cao cấp Bãi Khem', 'sort' => 5, 'intro' => 'Bãi cát trắng đông nam — phân khúc nghỉ dưỡng cao cấp.'),
        array('cluster' => 'stay', 'slug' => 'homestay-phu-quoc', 'name' => 'Homestay & nhà nghỉ Phú Quốc', 'sort' => 6, 'intro' => 'Giá mềm, gần chợ đêm hoặc khu dân cư Dương Đông.'),
        // EXPERIENCE
        array('cluster' => 'experience', 'slug' => 'vinwonders', 'name' => 'VinWonders Phú Quốc', 'sort' => 1, 'intro' => 'Vé công viên giải trí & công viên nước.'),
        array('cluster' => 'experience', 'slug' => 'safari-phu-quoc', 'name' => 'Vinpearl Safari', 'sort' => 2, 'intro' => 'Vé safari bán hoang dã — xe bus xuyên khu thú.'),
        array('cluster' => 'experience', 'slug' => 'cap-treo-hon-thom', 'name' => 'Cáp treo Hòn Thơm', 'sort' => 3, 'intro' => 'Vé cáp treo 3 dây vượt biển tới Hòn Thơm.'),
        array('cluster' => 'experience', 'slug' => 'tour-4-dao', 'name' => 'Tour 4 đảo snorkel', 'sort' => 4, 'intro' => 'Thuyền quanh quần đảo phía nam — ống thở & hải sản.'),
        array('cluster' => 'experience', 'slug' => 'cau-muc-dem', 'name' => 'Câu mực đêm', 'sort' => 5, 'intro' => 'Thuyền câu đêm cùng ngư dân.'),
        array('cluster' => 'experience', 'slug' => 'sunset-cruise', 'name' => 'Thuyền ngắm hoàng hôn', 'sort' => 6, 'intro' => 'Cruise chiều phía tây đảo.'),
        array('cluster' => 'experience', 'slug' => 'vuon-tieu', 'name' => 'Vườn tiêu Phú Quốc', 'sort' => 7, 'intro' => 'Tham quan / trải nghiệm vườn tiêu đặc sản.'),
        array('cluster' => 'experience', 'slug' => 'nha-thung-nuoc-mam', 'name' => 'Nhà thùng nước mắm', 'sort' => 8, 'intro' => 'Tham quan quy trình nước mắm truyền thống.'),
        array('cluster' => 'experience', 'slug' => 'nha-tu-phu-quoc', 'name' => 'Nhà tù Phú Quốc', 'sort' => 9, 'intro' => 'Vé / tour ngắn khu di tích nhà tù.'),
        array('cluster' => 'experience', 'slug' => 'kayak-rach-vem', 'name' => 'Kayak Rạch Vẹm', 'sort' => 10, 'intro' => 'Chèo kayak rừng ngập mặn.'),
        array('cluster' => 'experience', 'slug' => 'spa-phu-quoc', 'name' => 'Spa & wellness', 'sort' => 11, 'intro' => 'Spa resort và massage thư giãn.'),
        // OTHER
        array('cluster' => 'other', 'slug' => 'thue-xe-may', 'name' => 'Thuê xe máy', 'sort' => 1),
        array('cluster' => 'other', 'slug' => 'xe-rieng-tren-dao', 'name' => 'Xe riêng trên đảo', 'sort' => 2),
        array('cluster' => 'other', 'slug' => 'huong-dan-vien-dia-phuong', 'name' => 'Hướng dẫn viên địa phương', 'sort' => 3),
        array('cluster' => 'other', 'slug' => 'gui-hanh-ly', 'name' => 'Gửi hành lý', 'sort' => 4),
        array('cluster' => 'other', 'slug' => 'y-te-cap-cuu', 'name' => 'Y tế & cấp cứu', 'sort' => 5),
        array('cluster' => 'other', 'slug' => 'sim-esim', 'name' => 'SIM / eSIM du lịch', 'sort' => 6),
    ),

    'services' => array(
        // ── FERRY (theo tuyến / điểm đến) ─────────────────────────────────────
        array(
            'code' => 'ferry-tau-rach-gia-roundtrip', 'cluster' => 'ferry', 'category_slug' => 'tau-cao-toc-rach-gia-phu-quoc',
            'title' => 'Vé khứ hồi tàu cao tốc Rạch Giá ↔ Phú Quốc', 'slug' => 've-khu-hoi-tau-cao-toc-rach-gia-phu-quoc',
            'price_from' => 640000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 198,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Rạch Giá ↔ Phú Quốc',
            'summary' => 'Gói khứ hồi tàu cao tốc Rạch Giá — giữ chỗ cả chiều về, giảm lo hết vé cuối tuần và lễ.',
            'highlights' => array('Giữ chỗ 2 chiều', 'Phù hợp tour 2–3 ngày', 'Đổi ngày khi tàu tạm ngưng (theo chính sách)', 'Có thể chọn ngày về lệch'),
            'inclusions' => array('2 vé một chiều (đi + về)', 'Phí đặt vé'), 'exclusions' => array('Xe hai đầu', 'Ăn uống'),
            'notes' => array('Chiều về nên chừa buffer nếu có hoạt động sáng trên đảo.'),
            'attrs' => array('from' => 'Rạch Giá', 'to' => 'Phú Quốc', 'duration_hours' => 2.5, 'operator' => 'Theo chuyến đã chọn', 'vehicle_type' => 'tàu cao tốc'),
        ),
        array(
            'code' => 'ferry-tau-ha-tien-roundtrip', 'cluster' => 'ferry', 'category_slug' => 'tau-cao-toc-ha-tien-phu-quoc',
            'title' => 'Vé khứ hồi tàu cao tốc Hà Tiên ↔ Phú Quốc', 'slug' => 've-khu-hoi-tau-cao-toc-ha-tien-phu-quoc',
            'price_from' => 440000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 142,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Hà Tiên ↔ Phú Quốc',
            'summary' => 'Gói khứ hồi tàu cao tốc Hà Tiên — giữ chỗ đi và về trên cùng tuyến cửa ngõ biên giới.',
            'highlights' => array('2 chiều Hà Tiên', 'Phù hợp lịch ngắn', 'Hỗ trợ đổi ngày khi biển xấu', 'Có thể lệch ngày về'),
            'inclusions' => array('2 vé một chiều (đi + về)', 'Phí đặt vé'), 'exclusions' => array('Xe hai đầu', 'Ăn uống'),
            'notes' => array('Nếu mang ô tô / xe máy lớn nên xem danh mục phà Hà Tiên.'),
            'attrs' => array('from' => 'Hà Tiên', 'to' => 'Phú Quốc', 'duration_hours' => 1.5, 'operator' => 'Theo chuyến đã chọn', 'vehicle_type' => 'tàu cao tốc'),
        ),
        array(
            'code' => 'ferry-pha-rach-gia-thanh-thoi', 'cluster' => 'ferry', 'category_slug' => 'pha-cao-toc-rach-gia-thanh-thoi',
            'title' => 'Phà cao tốc Rạch Giá — Phú Quốc (Thạnh Thới)', 'slug' => 'pha-cao-toc-rach-gia-phu-quoc-thanh-thoi',
            'price_from' => 290000, 'currency' => 'VND', 'rating' => 4.5, 'review_count' => 268,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Mang được xe', 'location_label' => 'Bến phà Rạch Giá → Bãi Vòng',
            'summary' => 'Phà cao tốc Thạnh Thới tuyến Rạch Giá ↔ Phú Quốc (cập Bãi Vòng) — khoảng 3–3.5 giờ. Phù hợp mang xe máy / ô tô; cũng đi được chỉ hành khách.',
            'highlights' => array('Chở khách + xe máy + ô tô', 'Ổn định hơn tàu một thân khi sóng', 'Cập bến Bãi Vòng (Phú Quốc)', 'Đặt trước dịp lễ (slot xe hạn chế)'),
            'inclusions' => array('Vé hành khách / phương tiện theo hạng đã chọn', 'Phí đặt vé'), 'exclusions' => array('Xăng xe', 'Xe đưa đón hai đầu (có thể thêm)'),
            'notes' => array('Vé xe thường chưa gồm vé người lái — xác nhận khi đặt.', 'Tần suất ít hơn phà Hà Tiên; đặt sớm nếu mang ô tô.'),
            'attrs' => array('from' => 'Rạch Giá', 'to' => 'Phú Quốc (Bãi Vòng)', 'duration_hours' => 3.5, 'operator' => 'Thạnh Thới', 'vehicle_type' => 'phà cao tốc'),
            'options' => array(
                array('code' => 'pha-rg-pax', 'name' => 'Vé hành khách', 'price_from' => 290000, 'capacity' => 1),
                array('code' => 'pha-rg-xe-may', 'name' => 'Vé xe máy (+ người)', 'price_from' => 450000, 'capacity' => 1),
                array('code' => 'pha-rg-o-to', 'name' => 'Vé ô tô (theo loại xe)', 'price_from' => 1200000, 'capacity' => 1),
            ),
        ),
        array(
            'code' => 'ferry-pha-ha-tien', 'cluster' => 'ferry', 'category_slug' => 'pha-ha-tien-phu-quoc',
            'title' => 'Phà Hà Tiên — Phú Quốc', 'slug' => 'pha-ha-tien-phu-quoc',
            'price_from' => 185000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 340,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Bến phà Hà Tiên → Phú Quốc',
            'summary' => 'Phà từ Hà Tiên ra Phú Quốc — nhiều chuyến hơn tuyến Rạch Giá, hợp mang xe máy/ô tô hoặc xuất phát gần biên giới Campuchia.',
            'highlights' => array('Tần suất dày hơn Rạch Giá', 'Mang được xe máy / ô tô', 'Cửa ngõ Hà Tiên', 'Hỗ trợ đặt chiều về'),
            'inclusions' => array('Vé hành khách / phương tiện theo hạng', 'Phí đặt vé'), 'exclusions' => array('Xe Sài Gòn — Hà Tiên', 'Xăng xe'),
            'notes' => array('Nếu ở Sài Gòn và cần mang ô tô: cân nhắc lên Hà Tiên thay vì chờ slot phà Rạch Giá.'),
            'attrs' => array('from' => 'Hà Tiên', 'to' => 'Phú Quốc', 'duration_hours' => 2.75, 'operator' => 'Theo chuyến phà', 'vehicle_type' => 'phà cao tốc'),
            'options' => array(
                array('code' => 'pha-ht-pax', 'name' => 'Vé hành khách', 'price_from' => 185000, 'capacity' => 1),
                array('code' => 'pha-ht-xe-may', 'name' => 'Vé xe máy (+ người)', 'price_from' => 350000, 'capacity' => 1),
                array('code' => 'pha-ht-o-to', 'name' => 'Vé ô tô (theo loại xe)', 'price_from' => 950000, 'capacity' => 1),
            ),
        ),
        array(
            'code' => 'bus-sg-rach-gia-ferry-connect', 'cluster' => 'ferry', 'category_slug' => 'xe-sai-gon-rach-gia',
            'title' => 'Limousine Sài Gòn → bến tàu / phà Rạch Giá (nối Phú Quốc)', 'slug' => 'limousine-sai-gon-ben-tau-rach-gia',
            'price_from' => 280000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 245,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Nối tàu', 'location_label' => 'TP.HCM → Bến Rạch Giá',
            'summary' => 'Xe limousine/xe giường đón nội thành, đưa tới bến tàu hoặc bến phà Rạch Giá trước giờ xuất bến — giảm rủi ro trễ chuyến.',
            'highlights' => array('Đón khu vực trung tâm theo lịch', 'Tính giờ buffer trước tàu/phà', 'Có thể gộp đặt vé ra đảo', 'Phù hợp khách không bay'),
            'inclusions' => array('Vé xe một chiều', 'Hỗ trợ sắp giờ nối chuyến'), 'exclusions' => array('Vé tàu / phà ra đảo', 'Ăn trên xe'),
            'notes' => array('Nên đặt trước 24 giờ, đặc biệt cuối tuần.', 'Thường mất khoảng 5 giờ tuỳ giờ đón và giao thông.'),
            'attrs' => array('from' => 'TP.HCM', 'to' => 'Rạch Giá', 'duration_hours' => 5, 'operator' => 'Đối tác xe Đảo Phú Quốc', 'vehicle_type' => 'limousine / xe giường'),
        ),
        array(
            'code' => 'bus-sg-ha-tien-ferry-connect', 'cluster' => 'ferry', 'category_slug' => 'xe-sai-gon-rach-gia',
            'title' => 'Limousine Sài Gòn → bến tàu / phà Hà Tiên (nối Phú Quốc)', 'slug' => 'limousine-sai-gon-ben-tau-ha-tien',
            'price_from' => 300000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 178,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Nối tàu', 'location_label' => 'TP.HCM → Bến Hà Tiên',
            'summary' => 'Xe limousine/xe giường từ Sài Gòn tới bến tàu hoặc bến phà Hà Tiên — phù hợp tuyến Hà Tiên ↔ Phú Quốc (nhiều chuyến hơn Rạch Giá, đặc biệt khi mang xe).',
            'highlights' => array('Đón nội thành TP.HCM', 'Buffer trước giờ tàu/phà Hà Tiên', 'Có thể gộp vé khứ hồi ra đảo', 'Hợp kết hợp Campuchia / miền Tây'),
            'inclusions' => array('Vé xe một chiều', 'Hỗ trợ sắp giờ nối chuyến'), 'exclusions' => array('Vé tàu / phà ra đảo', 'Ăn trên xe'),
            'notes' => array('Nên đặt trước 24 giờ, đặc biệt cuối tuần và dịp lễ.', 'Thường mất khoảng 6 giờ tuỳ giờ đón — chọn chuyến tàu/phà chiều trưa hoặc chiều.'),
            'attrs' => array('from' => 'TP.HCM', 'to' => 'Hà Tiên', 'duration_hours' => 6, 'operator' => 'Đối tác xe Đảo Phú Quốc', 'vehicle_type' => 'limousine / xe giường'),
        ),

        // ── FLIGHT (5) ───────────────────────────────────────────────────────
        array(
            'code' => 'flight-sgn-pqc', 'cluster' => 'flight', 'category_slug' => 'noi-dia-toi-pqc',
            'title' => 'Vé máy bay Sài Gòn — Phú Quốc (Sài Gòn → Phú Quốc)', 'slug' => 've-may-bay-sai-gon-phu-quoc',
            'price_from' => 990000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 640,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Bay thẳng', 'location_label' => 'Sài Gòn → PQC',
            'summary' => 'Chuyến bay thẳng khoảng 1 giờ tới sân bay quốc tế Phú Quốc — lựa chọn phổ biến nhất từ miền Nam.',
            'highlights' => array('Nhiều khung giờ/ngày', 'Có thể gộp đưa đón sân bay', 'Tư vấn giờ bay hợp lịch tour'),
            'inclusions' => array('Vé economy một chiều', 'Thuế phí sân bay'), 'exclusions' => array('Hành lý mua thêm', 'Đưa đón'),
            'notes' => array('Giá tham khảo — báo lại theo ngày bay.'), 'attrs' => array('from' => 'SGN', 'to' => 'PQC', 'airlines' => array('Vietnam Airlines', 'Vietjet Air', 'Bamboo Airways'), 'flight_time' => '1h'),
        ),
        array(
            'code' => 'flight-han-pqc', 'cluster' => 'flight', 'category_slug' => 'noi-dia-toi-pqc',
            'title' => 'Vé máy bay Hà Nội — Phú Quốc (Hà Nội → Phú Quốc)', 'slug' => 've-may-bay-ha-noi-phu-quoc',
            'price_from' => 1650000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 412,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Bay thẳng', 'location_label' => 'Hà Nội → PQC',
            'summary' => 'Bay thẳng khoảng 2 giờ từ Hà Nội tới PQC — không cần quá cảnh.',
            'highlights' => array('Bay thẳng không nối chuyến', 'Nhiều hãng khai thác', 'Có thể đặt khứ hồi'),
            'inclusions' => array('Vé economy một chiều', 'Thuế phí'), 'exclusions' => array('Hành lý thêm', 'Đưa đón'),
            'notes' => array('Mùa lễ giá tăng mạnh — đặt sớm.'), 'attrs' => array('from' => 'HAN', 'to' => 'PQC', 'airlines' => array('Vietnam Airlines', 'Vietjet Air', 'Bamboo Airways'), 'flight_time' => '2h'),
        ),
        array(
            'code' => 'flight-intl-pqc', 'cluster' => 'flight', 'category_slug' => 'quoc-te-toi-pqc',
            'title' => 'Vé máy bay quốc tế tới Phú Quốc (Phú Quốc)', 'slug' => 've-may-bay-quoc-te-toi-phu-quoc',
            'price_from' => 3500000, 'currency' => 'VND', 'rating' => 4.5, 'review_count' => 88,
            'is_featured' => false, 'is_hot_deal' => false, 'location_label' => 'Quốc tế → PQC',
            'summary' => 'Tìm và giữ chỗ chuyến bay quốc tế tới PQC (khi có lịch trực tiếp) hoặc tư vấn nối chuyến qua Sài Gòn/Hà Nội.',
            'highlights' => array('Tư vấn lịch trực tiếp / nối chuyến', 'Hỗ trợ hành lý & visa lưu ý', 'Gộp đưa đón sân bay'),
            'inclusions' => array('Tư vấn & giữ chỗ', 'Báo giá theo ngày'), 'exclusions' => array('Phí visa', 'Bảo hiểm'),
            'notes' => array('Lịch quốc tế thay đổi theo mùa — xác nhận trước.'), 'attrs' => array('from' => 'International', 'to' => 'PQC', 'airlines' => array('Theo lịch khai thác'), 'flight_time' => 'tuỳ chặng'),
        ),
        array(
            'code' => 'transfer-pqc-bai-truong', 'cluster' => 'flight', 'category_slug' => 'dua-don-san-bay-pqc',
            'title' => 'Đưa đón sân bay PQC → Bãi Trường / Dương Đông', 'slug' => 'dua-don-san-bay-pqc-bai-truong',
            'price_from' => 250000, 'currency' => 'VND', 'rating' => 4.9, 'review_count' => 320,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'PQC → Bãi Trường / Dương Đông',
            'summary' => 'Xe riêng đón sảnh đến, đưa thẳng resort/khách sạn khu Bãi Trường hoặc Dương Đông.',
            'highlights' => array('Đón tận sảnh', 'Theo dõi chuyến bay', 'Hỗ trợ hành lý', 'Có thể đặt 2 chiều'),
            'inclusions' => array('Xe riêng 1 chiều', 'Hỗ trợ hành lý'), 'exclusions' => array('Phụ phí giờ đêm (nếu áp dụng)', 'Điểm dừng thêm'),
            'notes' => array('Gửi số hiệu chuyến bay trước 24 giờ.'), 'attrs' => array('from' => 'PQC', 'to' => 'Bai Truong / Duong Dong', 'duration_hours' => 0.5, 'operator' => 'Đối tác vận chuyển Đảo Phú Quốc', 'vehicle_type' => 'xe riêng'),
        ),
        array(
            'code' => 'transfer-pqc-nam-dao', 'cluster' => 'flight', 'category_slug' => 'dua-don-san-bay-pqc',
            'title' => 'Đưa đón sân bay PQC → Bãi Sao / Bãi Khem / An Thới', 'slug' => 'dua-don-san-bay-pqc-nam-dao',
            'price_from' => 450000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 142,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'PQC → Nam đảo',
            'summary' => 'Xe riêng ra khu nam / đông nam đảo — Bãi Sao, Bãi Khem, An Thới — khoảng 45–70 phút tuỳ điểm.',
            'highlights' => array('Phù hợp resort nam đảo', 'Tài xế bản địa', 'Có thể trả chiều về sân bay'),
            'inclusions' => array('Xe 1 chiều'), 'exclusions' => array('Phí cầu đường (nếu phát sinh theo thời điểm)', 'Điểm dừng tham quan'),
            'notes' => array('Báo tên resort chính xác để tài xế vào đúng cổng.'), 'attrs' => array('from' => 'PQC', 'to' => 'South island', 'duration_hours' => 1, 'operator' => 'Đối tác xe địa phương', 'vehicle_type' => 'xe riêng'),
        ),

        // ── STAY (8) ─────────────────────────────────────────────────────────
        array(
            'code' => 'stay-bai-truong-resort', 'cluster' => 'stay', 'category_slug' => 'resort-bai-truong-duong-dong', 'zone_slug' => 'bai-truong',
            'title' => 'Resort / khách sạn view biển Bãi Trường', 'slug' => 'resort-khach-san-bai-truong',
            'price_from' => 1400000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 410,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Gần biển', 'star_rating' => 4, 'location_label' => 'Bãi Trường, Phú Quốc',
            'summary' => 'Lưu trú sát Long Beach — đi bộ ra biển, gần nhà hàng và thuận tiện đi Dương Đông / Grand World.',
            'highlights' => array('Gần Bãi Trường', 'Hồ bơi (tuỳ cơ sở)', 'Hỗ trợ đặt tour', 'Wi-Fi'),
            'inclusions' => array('Phòng theo hạng', 'Wi-Fi', 'Phí đặt phòng'), 'exclusions' => array('Ăn sáng (tuỳ rate)', 'Minibar'),
            'notes' => array('Mùa lễ nên đặt trước 7–10 ngày.'),
            'content' => '<p>Chỗ nghỉ sát Bãi Trường (Long Beach) — khu tây đảo tiện đi Dương Đông, Grand World và sân bay hơn nam đảo.</p><h2>Hạng phòng</h2><p>Standard hoặc Ocean View. Hồ bơi tuỳ cơ sở; ăn sáng tuỳ gói rate.</p>',
            'attrs' => array(
                'amenities' => array('Gần biển', 'Hồ bơi', 'Nhà hàng gần', 'Wi-Fi'),
                'check_in' => '14:00', 'check_out' => '12:00', 'property_type' => 'resort',
                'nearby' => array(
                    array('name' => 'Bãi Trường', 'distance' => 'Đi bộ ra biển', 'icon' => 'umbrella'),
                    array('name' => 'Dương Đông / chợ đêm', 'distance' => '~10–15 phút xe', 'icon' => 'map-pin'),
                    array('name' => 'Sân bay Phú Quốc', 'distance' => '~15–25 phút', 'icon' => 'plane'),
                ),
            ),
            'options' => array(
                array('code' => 'bt-standard', 'name' => 'Standard', 'price_from' => 1400000, 'capacity' => 2, 'amenities' => array('Điều hoà', '28m²'), 'attrs' => array('bed' => '1 giường đôi', 'size_sqm' => 28)),
                array('code' => 'bt-ocean', 'name' => 'Ocean View', 'price_from' => 1900000, 'capacity' => 2, 'amenities' => array('Hướng biển', '32m²'), 'attrs' => array('bed' => '1 giường đôi', 'size_sqm' => 32, 'view' => 'Hướng biển')),
            ),
            'faqs' => array(
                array('q' => 'Bãi Trường có ồn không?', 'a' => 'Khu tây đông hơn Bãi Sao / Ông Lang vào mùa lễ. Muốn yên hơn chọn bungalow Bãi Sao hoặc boutique Ông Lang.'),
            ),
        ),
        array(
            'code' => 'stay-duong-dong-hotel', 'cluster' => 'stay', 'category_slug' => 'resort-bai-truong-duong-dong', 'zone_slug' => 'duong-dong',
            'title' => 'Khách sạn trung tâm Dương Đông', 'slug' => 'khach-san-trung-tam-duong-dong',
            'price_from' => 850000, 'currency' => 'VND', 'rating' => 4.5, 'review_count' => 228,
            'is_featured' => false, 'is_hot_deal' => false, 'star_rating' => 3, 'location_label' => 'Dương Đông',
            'summary' => 'Khách sạn trung tâm gần chợ đêm — giá mềm hơn mặt biển, thuận tiện ăn uống và thuê xe.',
            'highlights' => array('Gần chợ đêm', 'Giá hợp lý', 'Thuận thuê xe máy'),
            'inclusions' => array('Phòng', 'Wi-Fi'), 'exclusions' => array('Ăn sáng'),
            'notes' => array('Không phải view biển trực diện.'),
            'content' => '<p>Khách sạn trung tâm Dương Đông — gần chợ đêm, giá mềm hơn mặt biển. Không phải view biển trực diện; thuận thuê xe máy.</p>',
            'attrs' => array(
                'amenities' => array('Gần chợ', 'Wi-Fi', 'Thuê xe máy'),
                'check_in' => '14:00', 'check_out' => '12:00', 'property_type' => 'hotel',
                'nearby' => array(
                    array('name' => 'Chợ đêm Dương Đông', 'distance' => 'Đi bộ / vài phút xe', 'icon' => 'utensils'),
                    array('name' => 'Bãi Trường', 'distance' => '~10–15 phút xe', 'icon' => 'umbrella'),
                ),
            ),
            'options' => array(
                array('code' => 'dd-std', 'name' => 'Phòng 2 khách', 'price_from' => 850000, 'capacity' => 2, 'attrs' => array('bed' => '1 giường đôi', 'size_sqm' => 22)),
            ),
        ),
        array(
            'code' => 'stay-bai-sao-bungalow', 'cluster' => 'stay', 'category_slug' => 'resort-bai-sao', 'zone_slug' => 'bai-sao',
            'title' => 'Bungalow / resort gần Bãi Sao', 'slug' => 'bungalow-resort-bai-sao',
            'price_from' => 1600000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 156,
            'is_featured' => true, 'is_hot_deal' => false, 'star_rating' => 3, 'location_label' => 'Bãi Sao, Phú Quốc',
            'summary' => 'Nghỉ gần cát trắng Bãi Sao — buổi sáng ra biển ngay, ít ồn hơn khu Bãi Trường đông.',
            'highlights' => array('Gần Bãi Sao', 'Không gian yên', 'Phù hợp couple / gia đình nhỏ'),
            'inclusions' => array('Phòng/bungalow', 'Wi-Fi (nếu có)'), 'exclusions' => array('Ăn uống', 'Xe máy'),
            'notes' => array('Xa trung tâm — nên thuê xe hoặc đặt xe riêng.'),
            'content' => '<p>Bungalow / resort gần Bãi Sao — cát trắng, yên hơn Bãi Trường. Xa Dương Đông; nên thuê xe hoặc đặt xe riêng.</p>',
            'attrs' => array(
                'amenities' => array('Gần biển', 'Yên tĩnh'),
                'check_in' => '14:00', 'check_out' => '12:00', 'property_type' => 'bungalow',
                'nearby' => array(
                    array('name' => 'Bãi Sao', 'distance' => 'Gần bãi', 'icon' => 'umbrella'),
                    array('name' => 'Dương Đông', 'distance' => 'Cần xe máy / xe riêng', 'icon' => 'car'),
                ),
            ),
            'options' => array(
                array('code' => 'bs-bungalow', 'name' => 'Bungalow 2 khách', 'price_from' => 1600000, 'capacity' => 2, 'attrs' => array('bed' => '1 giường đôi', 'view' => 'Gần biển')),
            ),
            'faqs' => array(
                array('q' => 'Có cần thuê xe không?', 'a' => 'Nên thuê xe máy hoặc đặt xe riêng — Bãi Sao xa chợ đêm Dương Đông và nhiều điểm ăn uống hơn khu tây.'),
            ),
        ),
        array(
            'code' => 'stay-ong-lang-boutique', 'cluster' => 'stay', 'category_slug' => 'resort-ong-lang', 'zone_slug' => 'ong-lang',
            'title' => 'Boutique resort Ông Lang', 'slug' => 'boutique-resort-ong-lang',
            'price_from' => 2200000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 94,
            'is_featured' => true, 'is_hot_deal' => false, 'star_rating' => 4, 'location_label' => 'Ông Lang, Phú Quốc',
            'summary' => 'Resort boutique khu Ông Lang — hoàng hôn đẹp, số phòng hạn chế, hợp couple.',
            'highlights' => array('Yên tĩnh', 'Hoàng hôn đẹp', 'Thiết kế riêng tư', 'Gần bãi tắm'),
            'inclusions' => array('Phòng theo hạng', 'Wi-Fi'), 'exclusions' => array('Ăn sáng (tuỳ rate)', 'Spa'),
            'notes' => array('Đặt sớm mùa cao điểm — inventory ít.'),
            'content' => '<p>Boutique Ông Lang — hoàng hôn phía tây, số phòng hạn chế, hợp couple. Inventory ít mùa cao điểm.</p>',
            'attrs' => array(
                'amenities' => array('Boutique', 'Gần biển', 'Yên tĩnh', 'Wi-Fi'),
                'check_in' => '14:00', 'check_out' => '12:00', 'property_type' => 'boutique',
                'nearby' => array(
                    array('name' => 'Bãi Ông Lang', 'distance' => 'Gần bãi / hoàng hôn', 'icon' => 'umbrella'),
                    array('name' => 'Dương Đông', 'distance' => '~15–20 phút xe', 'icon' => 'map-pin'),
                ),
            ),
            'options' => array(
                array('code' => 'ol-deluxe', 'name' => 'Deluxe 2 khách', 'price_from' => 2200000, 'capacity' => 2, 'attrs' => array('bed' => '1 giường đôi', 'size_sqm' => 32, 'view' => 'Hướng biển / vườn')),
            ),
        ),
        array(
            'code' => 'stay-vinpearl', 'cluster' => 'stay', 'category_slug' => 'vinpearl-resort', 'zone_slug' => 'vinpearl-grand-world',
            'title' => 'Vinpearl Resort / khách sạn gần Grand World', 'slug' => 'vinpearl-resort-grand-world',
            'price_from' => 2800000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 380,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Gia đình', 'star_rating' => 5, 'location_label' => 'Vinpearl / Grand World',
            'summary' => 'Ở trong hệ sinh thái Vinpearl / gần Grand World — tiện VinWonders, Safari và phố đêm.',
            'highlights' => array('Gần công viên giải trí', 'Phù hợp gia đình', 'Tiện ích resort lớn', 'Đưa đón nội khu tuỳ cơ sở'),
            'inclusions' => array('Phòng theo hạng', 'Wi-Fi', 'Tiện ích resort cơ bản'), 'exclusions' => array('Vé VinWonders', 'Ăn buffet (tuỳ rate)'),
            'notes' => array('Có thể mua combo phòng + vé công viên.'),
            'content' => '<p>Lưu trú Vinpearl / gần Grand World — tiện VinWonders, Safari và phố đêm. Vé công viên không mặc định gồm trong giá phòng.</p><h2>Gia đình</h2><p>Có thể gộp combo phòng + vé — xác nhận trên báo giá, không tự ý hứa vé miễn phí.</p>',
            'attrs' => array(
                'amenities' => array('Hồ bơi', 'Gần Grand World', 'Family-friendly', 'Wi-Fi'),
                'check_in' => '14:00', 'check_out' => '12:00', 'property_type' => 'resort',
                'child_policy' => 'Phù hợp gia đình; extra bed / cũi báo giá riêng. Vé VinWonders không mặc định gồm trong phòng.',
                'nearby' => array(
                    array('name' => 'Grand World', 'distance' => 'Gần / nội khu tuỳ cơ sở', 'icon' => 'map-pin'),
                    array('name' => 'VinWonders', 'distance' => 'Nội khu / xe shuttle tuỳ gói', 'icon' => 'sparkles'),
                ),
            ),
            'options' => array(
                array('code' => 'vp-deluxe', 'name' => 'Deluxe 2 khách', 'price_from' => 2800000, 'capacity' => 2, 'attrs' => array('bed' => '1 giường đôi', 'size_sqm' => 38)),
                array('code' => 'vp-family', 'name' => 'Family 3–4 khách', 'price_from' => 3600000, 'capacity' => 4, 'attrs' => array('bed' => 'King + extra', 'size_sqm' => 48)),
            ),
            'faqs' => array(
                array('q' => 'Vé VinWonders đã gồm trong phòng chưa?', 'a' => 'Chưa — trừ khi báo giá ghi rõ combo. Có thể mua thêm vé hoặc combo phòng + công viên khi đặt.'),
            ),
        ),
        array(
            'code' => 'stay-bai-khem-luxury', 'cluster' => 'stay', 'category_slug' => 'resort-bai-khem', 'zone_slug' => 'bai-khem',
            'title' => 'Resort cao cấp Bãi Khem', 'slug' => 'resort-cao-cap-bai-khem',
            'price_from' => 4500000, 'currency' => 'VND', 'rating' => 4.9, 'review_count' => 126,
            'is_featured' => true, 'is_hot_deal' => false, 'star_rating' => 5, 'location_label' => 'Bãi Khem, Phú Quốc',
            'summary' => 'Resort 5* trên bãi cát trắng đông nam — yên, sang, hợp honeymoon và nghỉ dưỡng cao cấp.',
            'highlights' => array('Bãi riêng / gần bãi đẹp', 'Spa & hồ bơi', 'Nhà hàng trong resort', 'Xe đưa đón sân bay (tuỳ gói)'),
            'inclusions' => array('Phòng theo hạng', 'Wi-Fi', 'Tiện ích resort'), 'exclusions' => array('Ăn uống ngoài rate', 'Tour'),
            'notes' => array('Giá biến động mạnh theo mùa và hạng phòng.'),
            'content' => '<p>Resort 5* Bãi Khem — cát trắng đông nam, yên hơn khu tây. Đưa đón sân bay tuỳ gói; giá biến động mạnh theo mùa.</p>',
            'attrs' => array(
                'amenities' => array('Spa', 'Hồ bơi', 'Bãi biển', 'Nhà hàng', 'Wi-Fi'),
                'check_in' => '15:00', 'check_out' => '12:00', 'property_type' => 'resort',
                'nearby' => array(
                    array('name' => 'Bãi Khem', 'distance' => 'Sát resort / bãi riêng tuỳ cơ sở', 'icon' => 'umbrella'),
                    array('name' => 'Sân bay Phú Quốc', 'distance' => 'Xe đưa đón tuỳ gói', 'icon' => 'plane'),
                ),
            ),
            'options' => array(
                array('code' => 'bk-deluxe', 'name' => 'Deluxe Ocean View', 'price_from' => 4500000, 'capacity' => 2, 'amenities' => array('Hướng biển', '45m²'), 'attrs' => array('bed' => '1 giường king', 'size_sqm' => 45, 'view' => 'Hướng biển')),
                array('code' => 'bk-suite', 'name' => 'Suite', 'price_from' => 6800000, 'capacity' => 3, 'amenities' => array('Bồn tắm', '65m²'), 'attrs' => array('bed' => 'King', 'size_sqm' => 65, 'view' => 'Hướng biển')),
            ),
        ),
        array(
            'code' => 'stay-homestay-duong-dong', 'cluster' => 'stay', 'category_slug' => 'homestay-phu-quoc', 'zone_slug' => 'duong-dong',
            'title' => 'Homestay Dương Đông gần chợ đêm', 'slug' => 'homestay-duong-dong-gan-cho-dem',
            'price_from' => 450000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 190,
            'is_featured' => true, 'is_hot_deal' => false, 'star_rating' => 2, 'location_label' => 'Dương Đông',
            'summary' => 'Homestay sạch, gần chợ đêm — hợp ngân sách tiết kiệm và khách thích nhịp phố đảo.',
            'highlights' => array('Giá mềm', 'Gần chợ đêm', 'Chủ nhà hỗ trợ thuê xe', 'Wi-Fi cơ bản'),
            'inclusions' => array('Phòng/giường', 'Wi-Fi'), 'exclusions' => array('Ăn sáng'),
            'notes' => array('Không phải view biển.'),
            'content' => '<p>Homestay Dương Đông gần chợ đêm — giá mềm, chủ nhà hỗ trợ thuê xe. Không phải view biển.</p>',
            'attrs' => array(
                'amenities' => array('Gần chợ', 'Wi-Fi', 'Hỗ trợ xe máy'),
                'check_in' => 'Linh hoạt', 'check_out' => 'Linh hoạt', 'property_type' => 'homestay',
                'nearby' => array(
                    array('name' => 'Chợ đêm Dương Đông', 'distance' => 'Đi bộ / gần', 'icon' => 'utensils'),
                ),
            ),
            'options' => array(
                array('code' => 'hs-dd-fan', 'name' => 'Phòng quạt 2 khách', 'price_from' => 450000, 'capacity' => 2),
                array('code' => 'hs-dd-ac', 'name' => 'Phòng máy lạnh 2 khách', 'price_from' => 650000, 'capacity' => 2, 'amenities' => array('Máy lạnh')),
            ),
        ),
        array(
            'code' => 'stay-family-room-bai-truong', 'cluster' => 'stay', 'category_slug' => 'resort-bai-truong-duong-dong', 'zone_slug' => 'bai-truong',
            'title' => 'Phòng gia đình Bãi Trường (3–4 khách)', 'slug' => 'phong-gia-dinh-bai-truong',
            'price_from' => 2100000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 87,
            'is_featured' => false, 'is_hot_deal' => true, 'discount_badge' => 'Gia đình', 'star_rating' => 4, 'location_label' => 'Bãi Trường',
            'summary' => 'Phòng rộng cho 3–4 khách — giảm chi phí/người so với đặt 2 phòng riêng.',
            'highlights' => array('Sức chứa 3–4', 'Gần biển', 'Phù hợp cuối tuần gia đình'),
            'inclusions' => array('Phòng family', 'Wi-Fi'), 'exclusions' => array('Ăn sáng'),
            'notes' => array('Số phòng hạn chế — đặt sớm lễ.'),
            'content' => '<p>Phòng gia đình Bãi Trường cho 3–4 khách — inventory ít, đặt sớm lễ.</p>',
            'attrs' => array(
                'amenities' => array('Family room', 'Gần biển', 'Wi-Fi'),
                'check_in' => '14:00', 'check_out' => '12:00', 'property_type' => 'hotel',
                'child_policy' => 'Phù hợp 3–4 khách kể cả trẻ em; không thêm người ngoài sức chứa đã xác nhận.',
                'nearby' => array(array('name' => 'Bãi Trường', 'distance' => 'Gần', 'icon' => 'umbrella')),
            ),
            'options' => array(
                array('code' => 'bt-family', 'name' => 'Family 3–4 khách', 'price_from' => 2100000, 'capacity' => 4, 'attrs' => array('bed' => '1 đôi + extra / 2 giường', 'size_sqm' => 38)),
            ),
        ),

        // ── EXPERIENCE (10) ──────────────────────────────────────────────────
        array(
            'code' => 'exp-vinwonders-ticket', 'cluster' => 'experience', 'category_slug' => 'vinwonders', 'zone_slug' => 'vinpearl-grand-world',
            'title' => 'Vé VinWonders Phú Quốc', 'slug' => 've-vinwonders-phu-quoc',
            'price_from' => 850000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 520,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Gia đình', 'location_label' => 'VinWonders Phú Quốc',
            'summary' => 'Vé vào cổng VinWonders theo hạng người lớn / trẻ em — có thể gộp xe đưa đón.',
            'highlights' => array('Công viên nước & trò chơi', 'Show biểu diễn', 'E-ticket / giữ chỗ', 'Có thể thêm xe đưa đón'),
            'inclusions' => array('Vé vào cổng theo hạng'), 'exclusions' => array('Ăn uống', 'Ảnh trả phí', 'Xe đưa đón (tuỳ gói)'),
            'notes' => array('Giá theo chiều cao/độ tuổi quy định công viên.'), 'attrs' => array('duration_hours' => 8, 'activity' => 'theme_park', 'location' => 'VinWonders Phu Quoc'),
        ),
        array(
            'code' => 'exp-safari-ticket', 'cluster' => 'experience', 'category_slug' => 'safari-phu-quoc', 'zone_slug' => 'vinpearl-grand-world',
            'title' => 'Vé Vinpearl Safari Phú Quốc', 'slug' => 've-vinpearl-safari-phu-quoc',
            'price_from' => 550000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 310,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Vinpearl Safari',
            'summary' => 'Vé Safari bán hoang dã — xe bus xuyên khu thú và khu đi bộ.',
            'highlights' => array('Xe safari', 'Khu walking', 'Phù hợp trẻ em', 'Có combo với VinWonders'),
            'inclusions' => array('Vé Safari'), 'exclusions' => array('Ăn trong công viên', 'Xe đưa đón (tuỳ gói)'),
            'notes' => array('Mang mũ và nước.'), 'attrs' => array('duration_hours' => 4, 'activity' => 'safari', 'location' => 'Vinpearl Safari'),
        ),
        array(
            'code' => 'exp-hon-thom-cable', 'cluster' => 'experience', 'category_slug' => 'cap-treo-hon-thom', 'zone_slug' => 'an-thoi-hon-thom',
            'title' => 'Vé cáp treo Hòn Thơm', 'slug' => 've-cap-treo-hon-thom',
            'price_from' => 650000, 'currency' => 'VND', 'rating' => 4.9, 'review_count' => 440,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Kỷ lục', 'location_label' => 'An Thới — Hòn Thơm',
            'summary' => 'Vé cáp treo khứ hồi vượt biển tới Hòn Thơm — có hạng gồm công viên nước tuỳ chọn.',
            'highlights' => array('Cáp treo 3 dây', 'View quần đảo', 'Tuỳ chọn công viên nước', 'E-ticket'),
            'inclusions' => array('Vé cáp treo theo hạng'), 'exclusions' => array('Xe đưa đón', 'Ăn uống'),
            'notes' => array('Xếp hàng đông cuối tuần — đi sớm.'), 'attrs' => array('duration_hours' => 5, 'activity' => 'cable_car', 'location' => 'Hon Thom'),
        ),
        array(
            'code' => 'exp-4-island-boat', 'cluster' => 'experience', 'category_slug' => 'tour-4-dao', 'zone_slug' => 'an-thoi-hon-thom',
            'title' => 'Tour thuyền 4 đảo snorkel', 'slug' => 'tour-thuyen-4-dao-snorkel',
            'price_from' => 690000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 390,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Nam Phú Quốc',
            'summary' => 'Thuyền cả ngày: snorkel, tắm biển, ăn trưa hải sản quanh các hòn phía nam.',
            'highlights' => array('2–3 điểm snorkel', 'Ăn trưa hải sản', 'Thiết bị ống thở', 'Áo phao'),
            'inclusions' => array('Thuyền', 'Snorkel set', 'Bữa trưa', 'HDV'), 'exclusions' => array('Xe KS — cảng (có thể thêm)', 'Đồ uống có cồn'),
            'notes' => array('Điểm đảo có thể đổi theo biển.'), 'attrs' => array('duration_hours' => 7, 'activity' => 'snorkeling', 'location' => 'South Phu Quoc islets'),
        ),
        array(
            'code' => 'exp-squid-night', 'cluster' => 'experience', 'category_slug' => 'cau-muc-dem', 'zone_slug' => 'duong-dong',
            'title' => 'Câu mực đêm Phú Quốc', 'slug' => 'cau-muc-dem-phu-quoc',
            'price_from' => 450000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 168,
            'is_featured' => false, 'is_hot_deal' => false, 'location_label' => 'Biển đêm Phú Quốc',
            'summary' => 'Thuyền câu đêm 2.5–3.5 giờ — cần câu sẵn, đồ nướng nhẹ, trải nghiệm nghề cá.',
            'highlights' => array('Ngư cụ sẵn', 'Đồ nướng nhẹ', 'Áo phao', 'Phù hợp gia đình'),
            'inclusions' => array('Thuyền', 'Ngư cụ', 'Đồ nướng nhẹ'), 'exclusions' => array('Đồ uống có cồn', 'Xe đưa đón'),
            'notes' => array('Huỷ khi sóng lớn.'), 'attrs' => array('duration_hours' => 3, 'activity' => 'fishing', 'location' => 'Phu Quoc'),
        ),
        array(
            'code' => 'exp-sunset-cruise', 'cluster' => 'experience', 'category_slug' => 'sunset-cruise', 'zone_slug' => 'ong-lang',
            'title' => 'Thuyền ngắm hoàng hôn Phú Quốc', 'slug' => 'thuyen-ngam-hoang-hon-phu-quoc',
            'price_from' => 650000, 'currency' => 'VND', 'rating' => 4.9, 'review_count' => 112,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Ông Lang / Bãi Trường',
            'summary' => 'Cruise chiều phía tây: đồ uống nhẹ, nhạc êm, ngắm mặt trời lặn trên vịnh.',
            'highlights' => array('Golden hour trên biển', 'Welcome drink', 'Nhóm vừa phải', 'Hợp couple'),
            'inclusions' => array('Thuyền', 'Đồ uống nhẹ theo gói'), 'exclusions' => array('Ăn tối đầy đủ', 'Đồ uống premium'),
            'notes' => array('Phụ thuộc mây / mưa.'), 'attrs' => array('duration_hours' => 3, 'activity' => 'sunset_cruise', 'location' => 'West Phu Quoc'),
        ),
        array(
            'code' => 'exp-pepper-garden', 'cluster' => 'experience', 'category_slug' => 'vuon-tieu', 'zone_slug' => 'duong-dong',
            'title' => 'Tham quan vườn tiêu Phú Quốc', 'slug' => 'tham-quan-vuon-tieu-phu-quoc',
            'price_from' => 150000, 'currency' => 'VND', 'rating' => 4.5, 'review_count' => 96,
            'is_featured' => false, 'is_hot_deal' => false, 'location_label' => 'Vườn tiêu Phú Quốc',
            'summary' => 'Tham quan vườn tiêu đặc sản — tìm hiểu quy trình và thưởng thức (mua mang về tự nguyện).',
            'highlights' => array('HDV giới thiệu', 'Thời lượng ngắn', 'Dễ ghép tour văn hoá'),
            'inclusions' => array('Vé/tham quan theo gói'), 'exclusions' => array('Mua tiêu mang về', 'Xe riêng'),
            'notes' => array('Không ép mua hàng.'), 'attrs' => array('duration_hours' => 1, 'activity' => 'sightseeing', 'location' => 'Phu Quoc pepper farm'),
        ),
        array(
            'code' => 'exp-fish-sauce', 'cluster' => 'experience', 'category_slug' => 'nha-thung-nuoc-mam', 'zone_slug' => 'duong-dong',
            'title' => 'Tham quan nhà thùng nước mắm Phú Quốc', 'slug' => 'tham-quan-nha-thung-nuoc-mam',
            'price_from' => 100000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 84,
            'is_featured' => false, 'is_hot_deal' => false, 'location_label' => 'Nhà thùng nước mắm',
            'summary' => 'Xem quy trình ủ nước mắm truyền thống — đặc sản biểu tượng của đảo.',
            'highlights' => array('Quy trình truyền thống', 'Tour ngắn', 'Ghép dễ với nhà tù / vườn tiêu'),
            'inclusions' => array('Tham quan theo gói'), 'exclusions' => array('Chai nước mắm mua thêm'),
            'notes' => array('Mùi đặc trưng — bình thường với nhà thùng.'), 'attrs' => array('duration_hours' => 1, 'activity' => 'sightseeing', 'location' => 'Phu Quoc fish sauce'),
        ),
        array(
            'code' => 'exp-prison-museum', 'cluster' => 'experience', 'category_slug' => 'nha-tu-phu-quoc', 'zone_slug' => 'duong-dong',
            'title' => 'Vé / tour ngắn nhà tù Phú Quốc', 'slug' => 've-tour-nha-tu-phu-quoc',
            'price_from' => 120000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 150,
            'is_featured' => false, 'is_hot_deal' => false, 'location_label' => 'Nhà tù Phú Quốc',
            'summary' => 'Tham quan khu di tích nhà tù — bài học lịch sử quan trọng của đảo.',
            'highlights' => array('Di tích lịch sử', 'HDV (gói đủ)', 'Thời lượng 1–1.5 giờ'),
            'inclusions' => array('Vé vào cổng / HDV theo gói'), 'exclusions' => array('Xe đưa đón (tuỳ gói)'),
            'notes' => array('Nên mặc lịch sự, tôn trọng không gian tưởng niệm.'), 'attrs' => array('duration_hours' => 1.5, 'activity' => 'museum', 'location' => 'Phu Quoc Prison'),
        ),
        array(
            'code' => 'exp-kayak-rach-vem', 'cluster' => 'experience', 'category_slug' => 'kayak-rach-vem', 'zone_slug' => 'ganh-dau-rach-vem',
            'title' => 'Kayak Rạch Vẹm — rừng ngập mặn', 'slug' => 'kayak-rach-vem-rung-ngap-man',
            'price_from' => 450000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 76,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Rạch Vẹm',
            'summary' => 'Chèo kayak qua kênh đước — nhóm nhỏ, áo phao, HDV địa phương.',
            'highlights' => array('Kayak đôi/đơn', 'Áo phao', 'Nhóm nhỏ', 'Xe đưa đón (gói đủ)'),
            'inclusions' => array('Kayak', 'Áo phao', 'HDV'), 'exclusions' => array('Ăn uống', 'Ảnh drone'),
            'notes' => array('Không đi khi mưa giông.'), 'attrs' => array('duration_hours' => 3, 'activity' => 'kayaking', 'location' => 'Rach Vem'),
        ),
        array(
            'code' => 'exp-spa', 'cluster' => 'experience', 'category_slug' => 'spa-phu-quoc', 'zone_slug' => 'bai-truong',
            'title' => 'Spa & massage thư giãn Phú Quốc', 'slug' => 'spa-massage-phu-quoc',
            'price_from' => 450000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 132,
            'is_featured' => false, 'is_hot_deal' => true, 'discount_badge' => 'Sau biển', 'location_label' => 'Bãi Trường / resort',
            'summary' => 'Massage / spa 60–90 phút tại đối tác đã kiểm duyệt — thường đặt sau ngày tour dài.',
            'highlights' => array('60–90 phút', 'Đặt linh hoạt', 'Có gói đôi'),
            'inclusions' => array('Gói spa/massage', 'Trà'), 'exclusions' => array('Tip'),
            'notes' => array('Đặt trước buổi tối cao điểm.'), 'attrs' => array('service_type' => 'spa', 'duration_minutes' => 60),
            'options' => array(array('code' => 'spa-60', 'name' => '60 phút', 'price_from' => 450000), array('code' => 'spa-90', 'name' => '90 phút', 'price_from' => 650000)),
        ),

        // ── OTHER (6) ────────────────────────────────────────────────────────
        array(
            'code' => 'other-motorbike-rental', 'cluster' => 'other', 'category_slug' => 'thue-xe-may', 'zone_slug' => 'duong-dong',
            'title' => 'Thuê xe máy Phú Quốc', 'slug' => 'thue-xe-may-phu-quoc',
            'price_from' => 150000, 'currency' => 'VND', 'rating' => 4.5, 'review_count' => 480,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Giao nhận Dương Đông / Bãi Trường',
            'summary' => 'Xe máy thuê theo ngày — cách phổ biến để tự khám phá đảo. Có giao nhận tận nơi khu trung tâm.',
            'highlights' => array('Giao nhận tận nơi khu trung tâm', 'Mũ bảo hiểm', 'Bản đồ điểm chính'),
            'inclusions' => array('Xe/ngày', 'Mũ bảo hiểm'), 'exclusions' => array('Xăng', 'Hư hỏng do người thuê'),
            'notes' => array('Mang GPLX; chạy chậm đoạn đường đông / mưa.'), 'attrs' => array('service_type' => 'vehicle_rental', 'rental_modes' => array('motorbike')),
            'options' => array(array('code' => 'rent-xe-so', 'name' => 'Xe số/ngày', 'price_from' => 150000), array('code' => 'rent-xe-ga', 'name' => 'Xe tay ga/ngày', 'price_from' => 180000)),
        ),
        array(
            'code' => 'other-private-car', 'cluster' => 'other', 'category_slug' => 'xe-rieng-tren-dao', 'zone_slug' => 'duong-dong',
            'title' => 'Thuê xe riêng có tài xế trên đảo', 'slug' => 'thue-xe-rieng-co-tai-xe-phu-quoc',
            'price_from' => 1200000, 'currency' => 'VND', 'rating' => 4.8, 'review_count' => 210,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Toàn đảo Phú Quốc',
            'summary' => 'Xe 4–7 chỗ có tài xế theo nửa ngày / cả ngày — lộ trình linh hoạt Bãi Sao, Hòn Thơm, Grand World…',
            'highlights' => array('Giá theo xe', 'Tài xế bản địa', 'Lộ trình linh hoạt', 'Phù hợp gia đình'),
            'inclusions' => array('Xe + tài xế theo khung giờ'), 'exclusions' => array('Vé tham quan', 'Ăn của tài xế (tuỳ gói dài ngày)'),
            'notes' => array('Báo số khách và điểm dừng để chọn đúng loại xe.'), 'attrs' => array('service_type' => 'private_car', 'duration_hours' => 8),
        ),
        array(
            'code' => 'other-local-guide', 'cluster' => 'other', 'category_slug' => 'huong-dan-vien-dia-phuong', 'zone_slug' => 'duong-dong',
            'title' => 'Hướng dẫn viên địa phương (ngày)', 'slug' => 'huong-dan-vien-dia-phuong-phu-quoc',
            'price_from' => 900000, 'currency' => 'VND', 'rating' => 4.9, 'review_count' => 76,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Toàn đảo',
            'summary' => 'HDV bản địa theo ngày — hỗ trợ lịch trình riêng, phiên dịch và đặt chỗ ăn.',
            'highlights' => array('8 giờ/ngày', 'Tiếng Anh cơ bản–khá', 'Am hiểu điểm vui chơi & giờ bay'),
            'inclusions' => array('HDV 8 giờ'), 'exclusions' => array('Vé/thuê xe', 'Ăn của HDV'),
            'notes' => array('Lễ Tết phụ phí 20–30%.'), 'attrs' => array('service_type' => 'local_guide', 'languages' => array('vi', 'en')),
        ),
        array(
            'code' => 'other-luggage-storage', 'cluster' => 'other', 'category_slug' => 'gui-hanh-ly', 'zone_slug' => 'duong-dong',
            'title' => 'Gửi hành lý Dương Đông / gần sân bay', 'slug' => 'gui-hanh-ly-phu-quoc',
            'price_from' => 80000, 'currency' => 'VND', 'rating' => 4.6, 'review_count' => 58,
            'is_featured' => false, 'is_hot_deal' => false, 'location_label' => 'Dương Đông / gần PQC',
            'summary' => 'Gửi vali khi check-out sớm hoặc trước giờ bay — nhận lại theo biên nhận.',
            'highlights' => array('Biên nhận rõ', 'Phù hợp ngày cuối', 'Vali ≤20kg'),
            'inclusions' => array('Ký gửi trong ngày'), 'exclusions' => array('Quá cân', 'Đồ dễ vỡ không đóng gói'),
            'notes' => array('Đặt trước 3 giờ.'), 'attrs' => array('service_type' => 'luggage_storage', 'max_weight_kg' => 20),
        ),
        array(
            'code' => 'other-medical-emergency', 'cluster' => 'other', 'category_slug' => 'y-te-cap-cuu', 'zone_slug' => 'duong-dong',
            'title' => 'Hỗ trợ y tế & cấp cứu du lịch Phú Quốc', 'slug' => 'ho-tro-y-te-cap-cuu-phu-quoc',
            'price_from' => 0, 'currency' => 'VND', 'rating' => 5.0, 'review_count' => 34,
            'is_featured' => true, 'is_hot_deal' => false, 'location_label' => 'Toàn đảo — 24/7',
            'summary' => 'Hotline hỗ trợ khách đặt qua Đảo Phú Quốc — tai nạn xe máy/biển, mất giấy tờ, phối hợp cơ sở y tế trên đảo.',
            'highlights' => array('Hotline 24/7', 'Phối hợp bệnh viện / phòng khám', 'Miễn phí khách đã đặt dịch vụ'),
            'inclusions' => array('Hotline', 'Coordination cơ bản'), 'exclusions' => array('Chi phí khám chữa', 'Vận chuyển y tế đường dài'),
            'notes' => array('Không thay 115 khi nguy hiểm tính mạng.'), 'attrs' => array('service_type' => 'medical_assistance', 'availability' => '24/7', 'price_label' => 'Liên hệ'),
        ),
        array(
            'code' => 'other-sim-esim', 'cluster' => 'other', 'category_slug' => 'sim-esim', 'zone_slug' => 'duong-dong',
            'title' => 'SIM / eSIM du lịch Phú Quốc', 'slug' => 'sim-esim-du-lich-phu-quoc',
            'price_from' => 90000, 'currency' => 'VND', 'rating' => 4.7, 'review_count' => 205,
            'is_featured' => true, 'is_hot_deal' => true, 'discount_badge' => 'Data', 'location_label' => 'Giao nhận / QR eSIM',
            'summary' => 'SIM vật lý hoặc eSIM data 3–15 ngày — giao tại sân bay PQC / khách sạn hoặc gửi QR trước chuyến bay.',
            'highlights' => array('eSIM nhận QR nhanh', 'SIM giao tận nơi', 'Gói data phổ biến', 'Hỗ trợ kích hoạt'),
            'inclusions' => array('SIM/eSIM theo gói', 'Hướng dẫn kích hoạt'), 'exclusions' => array('Cuộc gọi quốc tế ngoài gói', 'Thiết bị phát Wi-Fi'),
            'notes' => array('Máy cần hỗ trợ eSIM nếu chọn eSIM.'), 'attrs' => array('service_type' => 'sim_esim', 'delivery' => array('airport', 'hotel', 'qr')),
            'options' => array(array('code' => 'sim-3d', 'name' => 'Data 3 ngày', 'price_from' => 90000), array('code' => 'sim-7d', 'name' => 'Data 7 ngày', 'price_from' => 150000), array('code' => 'esim-7d', 'name' => 'eSIM 7 ngày', 'price_from' => 160000)),
        ),
    ),

    'service_listing_faqs' => array(
        array('q' => 'Giá "từ" trên trang dịch vụ có phải giá cố định không?', 'a' => 'Không — giá "từ" là mức tham khảo theo mùa thấp điểm hoặc hạng tiêu chuẩn. Đảo Phú Quốc báo giá chính xác sau khi nhận ngày đi, số khách và yêu cầu cụ thể.'),
        array('q' => 'Tôi có thể gộp vé máy bay + khách sạn + VinWonders trong một đơn không?', 'a' => 'Có. Chúng tôi thiết kế lịch trình tuỳ chỉnh — gộp bay PQC hoặc tàu Rạch Giá, lưu trú, trải nghiệm và dịch vụ hỗ trợ vào một báo giá, một đầu mối chăm sóc.'),
        array('q' => 'Chính sách hoàn/hủy khi bay hoặc tàu bị ảnh hưởng thời tiết?', 'a' => 'Vé máy bay theo điều kiện hãng. Vé tàu và tour thuyền thường được đổi ngày miễn phí hoặc hoàn nếu chuyến bị huỷ chính thức. Lưu trú/spa áp dụng điều kiện riêng ghi trên voucher.'),
        array('q' => 'Đảo Phú Quốc có bán vé máy bay / tàu trực tiếp trên website không?', 'a' => 'Website hiển thị tham khảo và form yêu cầu báo giá. Sau khi bạn gửi yêu cầu, tư vấn viên xác nhận chỗ, giá và gửi link thanh toán — không phí ẩn.'),
        array('q' => 'Nên ở Bãi Trường, Bãi Sao hay gần Grand World?', 'a' => 'Bãi Trường tiện nghi và gần nhiều hoạt động; Bãi Sao đẹp tắm (thường day-trip nếu ở tây đảo); gần Grand World hợp gia đình mê VinWonders. Ông Lang / Bãi Khem hợp couple muốn yên.'),
    ),
);

$__companySeed = array(
    'name' => 'Đảo Phú Quốc',
    'legal_name' => 'Công ty TNHH Du lịch Đảo Phú Quốc',
    'tagline' => 'Đảo ngọc An Giang — biển xanh, cát trắng, nắng vàng',
    'slogan' => '"Khám phá Phú Quốc như người bản địa"',
    'license_number' => '0297/2022/TCDL-GPLHQT',
    'contact' => array(
        'email' => 'hello@phuquocangiang.com',
        'phone' => '+84 297 384 7777',
        'whatsapp' => '+84 912 297 777',
        'zalo' => '+84 297 384 7777',
        'hotline_label' => 'Hotline',
    ),
    'address' => array(
        'street' => 'Trung tâm Dương Đông, Phú Quốc',
        'locality' => 'Phú Quốc, An Giang',
        'region' => 'An Giang',
        'postal' => '920000',
        'country' => 'VN',
    ),
    'social' => array(
        'facebook' => array('label' => 'Facebook', 'icon' => 'facebook', 'url' => 'https://www.facebook.com/phuquocangiang'),
        'youtube' => array('label' => 'YouTube', 'icon' => 'play', 'url' => 'https://www.youtube.com/@phuquocangiang'),
        'instagram' => array('label' => 'Instagram', 'icon' => 'photo', 'url' => 'https://www.instagram.com/phuquocangiang'),
        'tiktok' => array('label' => 'TikTok', 'icon' => 'share', 'url' => 'https://www.tiktok.com/@phuquocangiang'),
    ),
    'schema' => array(
        'available_language' => array('Vietnamese', 'English', 'Korean'),
        'contact_type' => 'customer service',
        'logo' => null,
    ),
    'footer' => array(
        'copyright' => '© :year Đảo Phú Quốc. Giấy phép kinh doanh dịch vụ lữ hành số :license.',
        'show_dmca_badge' => true,
    ),
);

return array_merge(
    $__phuquocSeed,
    $__servicesSeed,
    array('company' => $__companySeed),
    array('customize_form' => array(
        'destinations_label' => array(
            'vi' => 'Bạn muốn khám phá khu vực nào trên đảo?',




'en' => 'Which parts of the island would you like to explore?',
        ),
        'accommodation_label' => array(
            'vi' => 'Bạn thích loại lưu trú nào?',




'en' => 'What kind of stay do you prefer?',
        ),
        'budget_note' => array(
            'vi' => 'Ngân sách dự kiến (chưa gồm vé máy bay PQC / tàu cao tốc cửa ngõ)',




'en' => 'Estimated budget (excluding PQC flights / gateway ferries)',
        ),
        'accommodation' => array(
            'vi' => array(
                'Homestay / KS Dương Đông',
                'Resort Bãi Trường (Long Beach)',
                'Bãi Sao / Bãi Khem',
                'Ông Lang / boutique',
                'Vinpearl / gần Grand World',
                'Nhờ tư vấn giúp tôi',
            ),




'en' => array(
                'Homestay / hotel in Duong Dong',
                'Resort at Bai Truong (Long Beach)',
                'Bai Sao / Bai Khem',
                'Ong Lang / boutique',
                'Vinpearl / near Grand World',
                'Please advise me',
            ),
        ),
    )),
    array('nav' => array(
        'about_group' => array(
            'vi' => 'Về Đảo Phú Quốc',




'en' => 'About Đảo Phú Quốc',
        ),
        'cruise' => array(
            'label' => array('vi' => 'Trải nghiệm',



'en' => 'Experiences'),
            'all_label' => array('vi' => 'Tất cả thuyền / trải nghiệm biển',



'en' => 'All boat & sea experiences'),
            'all_meta' => array('vi' => '4 đảo, câu mực đêm, hoàng hôn & lặn nam đảo',



'en' => '4 islands, night squid fishing, sunsets & south snorkels'),
            'search_hint' => array('vi' => 'Tour, điểm đến, thuyền, cẩm nang…',



'en' => 'Tours, places, boats, guides…'),
            'search_placeholder' => array('vi' => 'Tìm tour, điểm đến, thuyền, bài viết…',



'en' => 'Search tours, places, boats, articles…'),
            'hub_title' => array('vi' => 'Thuyền & trải nghiệm biển',



'en' => 'Boats & sea experiences'),
            'hub_subtitle' => array('vi' => '4 đảo, câu mực đêm, hoàng hôn và lặn nam đảo — chọn trải nghiệm trên mặt nước phù hợp.',



'en' => '4 islands, night squid fishing, sunsets and south snorkels — pick a water experience that fits.'),
        ),
        'tours' => array(
            'label' => array('vi' => 'Tour',



'en' => 'Tours'),
        ),
    )),
    array('listing_hubs' => array(
        'tours_hub' => array(
            'vi' => array(
                'seo_body' => 'Trang tour của :brand tập hợp các hành trình khám phá đảo Phú Quốc — từ Dương Đông, Bãi Sao, Hòn Thơm tới Grand World. Mỗi lịch trình do chuyên gia bản địa thiết kế và có thể tuỳ chỉnh theo nhu cầu của bạn.',
            ),




'en' => array(
                'seo_body' => ':brand tours cover Phu Quoc Island — from Duong Dong and Bai Sao to Hon Thom and Grand World. Every itinerary is designed by local experts and can be tailored to your trip.',
            ),
        ),
        'cruises_hub' => array(
            'vi' => array(
                'seo_body' => 'Trang thuyền & trải nghiệm biển của :brand gồm tour 4 đảo, câu mực đêm, hoàng hôn và lặn nam đảo — chọn trải nghiệm trên mặt nước phù hợp lịch trình của bạn.',
            ),




'en' => array(
                'seo_body' => ':brand boat & sea experiences include 4-island trips, night squid fishing, sunsets and south-island snorkels — pick what fits your schedule.',
            ),
        ),
        'ferries_hub' => array(
            'vi' => array(
                'seo_body' => 'Đặt vé tàu cao tốc, phà và xe nối cửa ngõ ra Phú Quốc qua :brand — lịch chạy rõ ràng, đổi ngày linh hoạt và hỗ trợ e-ticket.',
            ),




'en' => array(
                'seo_body' => 'Book high-speed boats, car ferries and gateway transfers to Phu Quoc via :brand — clear schedules, flexible date changes and e-ticket support.',
            ),
        ),
        'flights_hub' => array(
            'vi' => array(
                'seo_body' => 'Vé máy bay PQC và đưa đón sân bay Phú Quốc qua :brand — báo giá nhanh, chọn giờ bay phù hợp tour đảo.',
            ),




'en' => array(
                'seo_body' => 'PQC flights and Phu Quoc airport transfers via :brand — fast quotes and flight times that fit your island itinerary.',
            ),
        ),
        'stays_hub' => array(
            'vi' => array(
                'seo_body' => 'Khách sạn, resort và homestay Phú Quốc được :brand tuyển chọn theo khu vực — Bãi Trường, Bãi Sao, Dương Đông, Ông Lang…',
            ),




'en' => array(
                'seo_body' => 'Hotels, resorts and homestays on Phu Quoc curated by :brand by area — Long Beach, Bai Sao, Duong Dong, Ong Lang and more.',
            ),
        ),
        'experiences_hub' => array(
            'vi' => array(
                'seo_body' => 'Vé vui chơi & trải nghiệm Phú Quốc — VinWonders, cáp treo Hòn Thơm, safari và hoạt động biển — đặt qua :brand.',
            ),




'en' => array(
                'seo_body' => 'Phu Quoc tickets & experiences — VinWonders, Hon Thom cable car, safari and sea activities — book via :brand.',
            ),
        ),
        'extras_hub' => array(
            'vi' => array(
                'seo_body' => 'Dịch vụ hỗ trợ trên đảo Phú Quốc: thuê xe, HDV riêng, spa và hỗ trợ trong chuyến đi — đồng hành cùng :brand.',
            ),




'en' => array(
                'seo_body' => 'On-island support on Phu Quoc: vehicle hire, private guides, spa and trip assistance — with :brand.',
            ),
        ),
    )),
);
