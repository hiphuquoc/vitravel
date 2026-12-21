<?php

/**
 * ============================================================================
 * DỮ LIỆU ViTravel — profile `vitravel` (project:seed / migrate --seed)
 * ============================================================================
 *
 * Một file seed / một dự án: chứa đủ tours, company, catalogue dịch vụ (không require seed_company / seed_services).
 *
 * ---------------------------------------------------------------------------
 * TAXONOMY TOUR — NGOẠI LỆ đa quốc gia (xem project/README.md §3):
 * - DANH MỤC vùng: type=region (miền Bắc/Trung/Nam…) + type=package (combo Đông Dương).
 * - Thời lượng: GIỮ type=duration theo từng quốc gia (khác hub 1 điểm đến).
 * - CHỦ ĐỀ: type=theme = intent (di sản, nghỉ dưỡng, gia đình, trăng mật, trekking…).
 * - Package ↔ category: nhiều–nhiều qua packageSlugs[].
 * - travel_styles: mã intent/filter — không ép bộ day-trip/2n1d của hub.
 * ---------------------------------------------------------------------------
 * COUNTRIES / ĐIỂM ĐẾN (SEO type=country KHÔNG có parent; URL /{slug} — không /tours/{slug}):
 * Quốc gia thật (stay/experience dùng country_slug):
 *   viet-nam — hành trình trong nước từ Bắc tới Nam
 *   campuchia — Angkor, Phnom Penh, Tonlé Sap
 *   bali — đảo thần Indonesia
 *   thai-lan — Bangkok, biển, chùa vàng
 *   lao — Luang Prabang / Mekong nhịp chậm
 * Combo only (KHÔNG phải quốc gia nghỉ chân; show_in_customize_form=false):
 *   tour-ket-hop — package xuyên biên giới Đông Dương (type=package)
 * Services (inbound Việt Nam, cửa ngõ Hà Nội): stay/experience/other → country_slug=viet-nam;
 * train/flight → KHÔNG country_slug. Tour nhiều ngày và cruise ngủ đêm không lặp trong 5 cụm dịch vụ.
 * ---------------------------------------------------------------------------
 *
 * Schema: project/README.md | Loader: App\Support\ProjectSeed::useProfile('vitravel')
 *
 * @return array<string, mixed>
 */

$__vitravelSeed = array (
  'meta' => 
  array (
    'schema' => 1,
    'brand' => 'ViTravel',
    'tagline' => 'Hài lòng hơn cả mong đợi',
    'admin' => 
    array (
      'email' => 'admin@vitravel.dev',
      'name' => 'Admin ViTravel',
      'password' => '111111',
    ),
    'country_codes' => 
    array (
      'viet-nam' => 'VN',
      'campuchia' => 'KH',
      'bali' => 'ID',
      'thai-lan' => 'TH',
      'lao' => 'LA',
      'tour-ket-hop' => 'COMBO',
    ),
    'exported_at' => '2026-07-31T04:16:51+00:00',
  ),
  'price_guest_types' =>
  array (
    0 =>
    array (
      'code' => 'adult',
      'sort' => 10,
      'age_min' => 12,
      'age_max' => 59,
      'name' =>
      array (
        'vi' => 'Người lớn',
        'en' => 'Adult',
      ),
    ),
    1 =>
    array (
      'code' => 'child',
      'sort' => 20,
      'age_min' => 2,
      'age_max' => 11,
      'name' =>
      array (
        'vi' => 'Trẻ em',
        'en' => 'Child',
      ),
    ),
    2 =>
    array (
      'code' => 'senior',
      'sort' => 30,
      'age_min' => 60,
      'age_max' => NULL,
      'name' =>
      array (
        'vi' => 'Cao tuổi (60+)',
        'en' => 'Senior (60+)',
      ),
    ),
  ),
  'price_table_defaults' =>
  array (
    'unit' => 'per_person',
    'notes' => 'Giá tham khảo theo người. Trẻ em và cao tuổi giảm theo bảng. Liên hệ để chốt báo giá chính xác.',
    'guest_multipliers' =>
    array (
      'adult' => 1,
      'child' => 0.7,
      'senior' => 0.85,
    ),
    'cluster_units' =>
    array (
      'stay' => 'per_room',
    ),
    'periods' =>
    array (
      0 =>
      array (
        'kind' => 'year',
        'label' => 'Giá năm {year}',
        'is_promo' => false,
        'priority' => 0,
      ),
      1 =>
      array (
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
  'content_tag_map' => 
  array (
    'Ăn gì, uống gì?' => 'where-to-eat',
    'Ngủ ở đâu?' => 'where-to-stay',
    'Chơi gì, xem gì?' => 'what-to-do',
    'Mẹo du lịch' => 'travel-tips',
    'Chuyến đi thế nào?' => 'trip-report',
    'Chọn tour nào?' => 'which-tour',
  ),
  'travel_styles' => 
  array (
    'long-duration' => 
    array (
      'vi' => 'Tour dài ngày',
      'en' => 'Long duration',
    ),
    'heritage-rich' => 
    array (
      'vi' => 'Nhiều di sản',
      'en' => 'Heritage rich',
    ),
    'nature-homestay' => 
    array (
      'vi' => 'Thiên nhiên & homestay',
      'en' => 'Nature & homestay',
    ),
    'culture-history' => 
    array (
      'vi' => 'Văn hoá & lịch sử',
      'en' => 'Culture & history',
    ),
    'balanced' => 
    array (
      'vi' => 'Kỳ nghỉ cân bằng',
      'en' => 'Balanced',
    ),
    'beach' => 
    array (
      'vi' => 'Nghỉ dưỡng biển',
      'en' => 'Beach',
    ),
    'honeymoon' => 
    array (
      'vi' => 'Trăng mật',
      'en' => 'Honeymoon',
    ),
    'family' => 
    array (
      'vi' => 'Gia đình',
      'en' => 'Family',
    ),
    'trekking' => 
    array (
      'vi' => 'Trekking & khám phá',
      'en' => 'Trekking',
    ),
    'multi-country-combo' => 
    array (
      'vi' => 'Tour kết hợp nhiều nước',
      'en' => 'Multi-country combo',
    ),
    'small-group' => 
    array (
      'vi' => 'Nhóm nhỏ',
      'en' => 'Small group',
    ),
  ),
  'content_tags' => 
  array (
    'where-to-eat' => 
    array (
      'vi' => 'Ăn uống ở đâu?',
      'en' => 'Where to eat & drink?',
    ),
    'where-to-stay' => 
    array (
      'vi' => 'Ở đâu?',
      'en' => 'Where to stay?',
    ),
    'what-to-do' => 
    array (
      'vi' => 'Làm gì & xem gì?',
      'en' => 'What to do & see?',
    ),
    'travel-tips' => 
    array (
      'vi' => 'Mẹo du lịch',
      'en' => 'Travel tips',
    ),
    'trip-report' => 
    array (
      'vi' => 'Cảm nhận chuyến đi',
      'en' => 'How was the trip?',
    ),
    'which-tour' => 
    array (
      'vi' => 'Chọn tour nào?',
      'en' => 'Which tour to choose?',
    ),
  ),
  'review_platforms' => 
  array (
    0 => 
    array (
      'code' => 'tripadvisor',
      'name' => 'Tripadvisor',
      'rating' => 4.9,
      'review_count' => 320,
      'sort' => 0,
      'quote' => 'Xếp hạng 5/5 từ hơn 900 đánh giá — Giải thưởng Travelers\' Choice 3 năm liên tiếp.',
      'link_label' => 'Đọc đánh giá trên Tripadvisor',
      'url' => 'https://www.tripadvisor.com',
    ),
    1 => 
    array (
      'code' => 'google',
      'name' => 'Google',
      'rating' => 4.8,
      'review_count' => 210,
      'sort' => 1,
      'quote' => '4.9/5 trên Google Maps với hơn 600 nhận xét từ du khách khắp thế giới.',
      'link_label' => 'Xem đánh giá trên Google',
      'url' => 'https://www.google.com/maps',
    ),
    2 => 
    array (
      'code' => 'trustpilot',
      'name' => 'Trustpilot',
      'rating' => 4.7,
      'review_count' => 95,
      'sort' => 2,
      'quote' => 'Điểm "Xuất sắc" trên Trustpilot — 96% khách hàng chấm 5 sao.',
      'link_label' => 'Đọc đánh giá trên Trustpilot',
      'url' => 'https://www.trustpilot.com',
    ),
  ),
  'cruise_types' => 
  array (
    0 => 
    array (
      'slug' => 'du-thuyen-ha-long',
      'name' => 'Du thuyền Hạ Long',
      'count' => 14,
      'image' => NULL,
      'imageHero' => NULL,
      'imageSrcset' => NULL,
      'sort' => 10,
    ),
    1 => 
    array (
      'slug' => 'du-thuyen-mekong',
      'name' => 'Du thuyền Mekong',
      'count' => 8,
      'image' => NULL,
      'imageHero' => NULL,
      'imageSrcset' => NULL,
      'sort' => 20,
    ),
    2 => 
    array (
      'slug' => 'du-thuyen-lan-ha',
      'name' => 'Du thuyền Lan Hạ',
      'count' => 6,
      'image' => NULL,
      'imageHero' => NULL,
      'imageSrcset' => NULL,
      'sort' => 30,
    ),
  ),
  'home_slides' => 
  array (
    0 => 
    array (
      'sort' => 0,
      'text_align' => 'center',
      'link_url' => '/viet-nam',
      'vi' => 
      array (
        'title' => 'Du lịch Việt Nam',
        'title_accent' => 'theo cách của bạn',
        'description' => 'Tour trọn gói & hành trình riêng qua Hạ Long, Sa Pa, Ninh Bình, Hà Giang — thiết kế bởi chuyên gia bản địa.',
        'button_label' => 'Khám phá tour Việt Nam',
        'image_alt' => 'Vịnh Hạ Long lúc hoàng hôn',
      ),
      'en' => 
      array (
        'title' => 'Vietnam Travel',
        'title_accent' => 'your way',
        'description' => 'Fully inclusive tours & private journeys through Halong, Sapa, Ninh Binh and Ha Giang — designed by local experts.',
        'button_label' => 'Explore Vietnam tours',
        'image_alt' => 'Halong Bay at sunset',
      ),
    ),
    1 => 
    array (
      'sort' => 1,
      'text_align' => 'center',
      'link_url' => '/campuchia',
      'vi' => 
      array (
        'title' => 'Campuchia huyền bí',
        'title_accent' => 'Angkor & Tonlé Sap',
        'description' => 'Khám phá đền Angkor, Phnom Penh và làng nổi — hành trình Đông Dương đầy cảm xúc.',
        'button_label' => 'Xem tour Campuchia',
        'image_alt' => 'Angkor Wat bình minh',
      ),
      'en' => 
      array (
        'title' => 'Mystical Cambodia',
        'title_accent' => 'Angkor & Tonlé Sap',
        'description' => 'Discover Angkor temples, Phnom Penh and floating villages — an emotional Indochina journey.',
        'button_label' => 'View Cambodia tours',
        'image_alt' => 'Angkor Wat at sunrise',
      ),
    ),
  ),
  // Countries = quốc gia thật + tour-ket-hop (combo only). SEO country: parent_id=null; URL /{slug}.
  // stay/experience dùng country_slug; train/flight không gắn country_slug.
  'countries' => 
  array (
    0 => 
    array (
      'slug' => 'viet-nam',
      'name' => 'Việt Nam',
      'size' => 'large',
      'tourCount' => 42,
      'tagline' => 'Từ vịnh Hạ Long tới đồng bằng sông Cửu Long',
    ),
    1 => 
    array (
      'slug' => 'campuchia',
      'name' => 'Campuchia',
      'size' => 'normal',
      'tourCount' => 18,
      'tagline' => 'Angkor huyền bí & biển hồ Tonlé Sap',
    ),
    2 => 
    array (
      'slug' => 'bali',
      'name' => 'Bali (Indonesia)',
      'size' => 'normal',
      'tourCount' => 9,
      'tagline' => 'Đảo của các vị thần',
    ),
    3 => 
    array (
      'slug' => 'thai-lan',
      'name' => 'Thái Lan',
      'size' => 'normal',
      'tourCount' => 21,
      'tagline' => 'Xứ sở chùa vàng',
    ),
    4 => 
    array (
      'slug' => 'lao',
      'name' => 'Lào',
      'size' => 'normal',
      'tourCount' => 12,
      'tagline' => 'Nhịp sống chậm bên dòng Mekong',
    ),
    5 => 
    array (
      'slug' => 'tour-ket-hop',
      'name' => 'Tour kết hợp',
      'size' => 'normal',
      'tourCount' => 15,
      'tagline' => 'Combo xuyên biên giới — không phải điểm nghỉ chân',
      'show_in_customize_form' => false,
    ),
  ),
  'country_translations' => 
  array (
    'viet-nam' => 
    array (
      'vi' => 'Việt Nam',
      'en' => 'Vietnam',
      'tagline' => 
      array (
        'vi' => 'Từ vịnh Hạ Long tới đồng bằng sông Cửu Long',
        'en' => 'From Halong Bay to the Mekong Delta',
      ),
    ),
    'campuchia' => 
    array (
      'vi' => 'Campuchia',
      'en' => 'Cambodia',
      'tagline' => 
      array (
        'vi' => 'Angkor huyền bí & biển hồ Tonlé Sap',
        'en' => 'Mystical Angkor & Tonlé Sap',
      ),
    ),
    'bali' => 
    array (
      'vi' => 'Bali (Indonesia)',
      'en' => 'Bali (Indonesia)',
      'tagline' => 
      array (
        'vi' => 'Đảo của các vị thần',
        'en' => 'Island of the Gods',
      ),
    ),
    'thai-lan' => 
    array (
      'vi' => 'Thái Lan',
      'en' => 'Thailand',
      'tagline' => 
      array (
        'vi' => 'Xứ sở chùa vàng',
        'en' => 'Land of golden temples',
      ),
    ),
    'lao' => 
    array (
      'vi' => 'Lào',
      'en' => 'Laos',
      'tagline' => 
      array (
        'vi' => 'Nhịp sống chậm bên dòng Mekong',
        'en' => 'Slow life along the Mekong',
      ),
    ),
    'tour-ket-hop' => 
    array (
      'vi' => 'Tour kết hợp',
      'en' => 'Multi-country Tours',
      'tagline' => 
      array (
        'vi' => 'Combo xuyên biên giới — không phải điểm nghỉ chân',
        'en' => 'Cross-border combo itineraries — not a stay destination',
      ),
    ),
  ),
  'tours' => 
  array (
    0 => 
    array (
      'slug' => 'viet-nam-10-ngay-di-san-mien-bac',
      'title' => 'Việt Nam 10 ngày — Di sản miền Bắc & vịnh Hạ Long',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'tourCode' => 'VN10D-01',
      'duration' => '10 ngày 9 đêm',
      'days' => 10,
      'rating' => 5.0,
      'reviewCount' => 128,
      'badge' => 'Ưu đãi đặc biệt',
      'featured' => true,
      'styles' => 
      array (
        0 => 'heritage-rich',
        1 => 'culture-history',
        2 => 'balanced',
        3 => 'family',
      ),
      'quote' => 
      array (
        'text' => 'Hành trình tuyệt vời, hướng dẫn viên tận tâm và lịch trình rất hợp lý cho gia đình tôi.',
        'author' => 'Chị Minh Anh',
      ),
      'places' => 
      array (
        0 => 'Hà Nội',
        1 => 'Ninh Bình',
        2 => 'Vịnh Hạ Long',
        3 => 'Sa Pa',
        4 => 'Mai Châu',
      ),
      'start' => 'Hà Nội',
      'end' => 'Hà Nội',
      'highlightsIntro' => 'Tour Việt Nam 10 ngày là lựa chọn lý tưởng cho lần đầu khám phá miền Bắc: đủ chậm để cảm nhận văn hoá bản địa, đủ trọn vẹn để đi qua những di sản nổi tiếng nhất.',
      'highlights' => 
      array (
        0 => 'Ngủ đêm trên du thuyền giữa vịnh Hạ Long — di sản thiên nhiên thế giới',
        1 => 'Đạp xe qua làng cổ và chèo thuyền nan ở Tràng An, Ninh Bình',
        2 => 'Trekking bản Cát Cát – Lao Chải giữa ruộng bậc thang Sa Pa',
        3 => 'Một đêm homestay nhà sàn người Thái ở Mai Châu',
        4 => 'Ẩm thực phố cổ Hà Nội cùng nghệ nhân địa phương',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Hà Nội — Chào đón & dạo phố cổ',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Đón sân bay Nội Bài, về khách sạn nghỉ ngơi. Chiều đi bộ 36 phố phường, thưởng thức cà phê trứng và bữa tối ẩm thực đường phố cùng hướng dẫn viên.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Hà Nội — Thành phố ngàn năm văn hiến',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'walking',
            1 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Thăm Văn Miếu – Quốc Tử Giám, Hoàng thành Thăng Long, chùa Trấn Quốc. Chiều tự do khám phá hồ Gươm, xem múa rối nước.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Ninh Bình — Tràng An & Hang Múa',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
            1 => 'boat',
            2 => 'bike',
          ),
          'overnight' => 'Ninh Bình',
          'content' => 'Chèo thuyền nan xuyên hang động Tràng An, đạp xe đường làng Tam Cốc, leo 500 bậc Hang Múa ngắm hoàng hôn toàn cảnh.',
        ),
        3 => 
        array (
          'day' => 4,
          'title' => 'Vịnh Hạ Long — Lên du thuyền',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'car',
            1 => 'cruise',
          ),
          'overnight' => 'Du thuyền Hạ Long',
          'content' => 'Nhận cabin, ăn trưa trên du thuyền giữa vịnh. Chèo kayak khu Luồn Bò, lớp học nấu ăn hoàng hôn trên boong tàu.',
        ),
        4 => 
        array (
          'day' => 5,
          'title' => 'Hạ Long — Hang Sửng Sốt — về Hà Nội',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'cruise',
            1 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Thái cực quyền đón bình minh, thăm hang Sửng Sốt, trả phòng và về Hà Nội, tối tự do.',
        ),
        5 => 
        array (
          'day' => 6,
          'title' => 'Sa Pa — Thị trấn trong sương',
          'meals' => 'Sáng; Tối',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Sa Pa',
          'content' => 'Di chuyển cao tốc Hà Nội – Lào Cai. Chiều dạo nhà thờ đá, chợ Sa Pa; tối thưởng thức lẩu cá hồi bản địa.',
        ),
        6 => 
        array (
          'day' => 7,
          'title' => 'Sa Pa — Trekking Lao Chải – Tả Van',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'trekking',
          ),
          'overnight' => 'Sa Pa',
          'content' => 'Trekking 8km qua ruộng bậc thang, ăn trưa tại nhà người H\'Mông, giao lưu văn hoá bản địa.',
        ),
        7 => 
        array (
          'day' => 8,
          'title' => 'Mai Châu — Thung lũng xanh',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'car',
            1 => 'bike',
          ),
          'overnight' => 'Homestay Mai Châu',
          'content' => 'Về Mai Châu, đạp xe bản Lác – Pom Coọng, đêm văn nghệ xoè Thái và ngủ nhà sàn.',
        ),
        8 => 
        array (
          'day' => 9,
          'title' => 'Hà Nội — Ngày tự do & mua sắm',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Về Hà Nội, chiều tự do mua quà: lụa Vạn Phúc, cà phê, đồ thủ công. Tối tiệc chia tay.',
        ),
        9 => 
        array (
          'day' => 10,
          'title' => 'Tạm biệt Việt Nam',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
            1 => 'plane',
          ),
          'overnight' => NULL,
          'content' => 'Xe đưa ra sân bay Nội Bài. Kết thúc hành trình — hẹn gặp lại!',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Khách sạn 4* trung tâm + du thuyền cabin ban công + homestay tiêu chuẩn',
        1 => 'Toàn bộ bữa ăn theo chương trình (B/L/D)',
        2 => 'Xe riêng đời mới, lái xe kinh nghiệm',
        3 => 'Hướng dẫn viên tiếng Việt/Anh suốt tuyến',
        4 => 'Vé tham quan, thuyền nan, kayak, vé tàu hỏa leo núi',
        5 => 'Nước uống & khăn lạnh mỗi ngày trên xe',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay quốc tế đến/đi Việt Nam',
        1 => 'Đồ uống ngoài chương trình, chi phí cá nhân',
        2 => 'Tiền tip cho hướng dẫn viên và lái xe',
        3 => 'Bảo hiểm du lịch (khuyến nghị mua)',
      ),
      'notes' => 
      array (
        0 => 'Lịch trình có thể thay đổi thứ tự tuỳ điều kiện thời tiết, vẫn đảm bảo đầy đủ điểm tham quan.',
        1 => 'Tour ghép nhóm nhỏ tối đa 12 khách; có thể đặt tour riêng (private) với phụ phí.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Thời điểm nào đẹp nhất để đi tour miền Bắc 10 ngày?',
          'a' => 'Tháng 9 – 11 và tháng 3 – 5 là hai khoảng thời gian lý tưởng: trời khô ráo, mát mẻ, lúa chín vàng ở Sa Pa vào cuối tháng 9.',
        ),
        1 => 
        array (
          'q' => 'Tour có phù hợp với trẻ nhỏ và người lớn tuổi không?',
          'a' => 'Có. Ngày trekking Sa Pa có phương án đi xe thay thế; du thuyền và homestay đều an toàn cho trẻ em từ 4 tuổi.',
        ),
        2 => 
        array (
          'q' => 'Tôi có thể tùy chỉnh lịch trình không?',
          'a' => 'Hoàn toàn được — hãy dùng form "Thiết kế tour riêng", chuyên gia của chúng tôi sẽ điều chỉnh theo nhu cầu trong 24 giờ.',
        ),
      ),
      'galleryCount' => 6,
      'priceFrom' => 28000000.0,
      'currency' => 'VND',
      'price_table' =>
      array (
        'currency' => 'VND',
        'unit' => 'per_person',
        'variants' =>
        array (
          0 =>
          array (
            'code' => 'standard',
            'name' => 'Tiêu chuẩn',
            'source' => 'custom',
            'sort' => 0,
            'is_active' => true,
          ),
        ),
        'periods' =>
        array (
          0 =>
          array (
            'kind' => 'year',
            'year' => 2026,
            'label' => 'Giá năm 2026',
            'is_promo' => false,
            'priority' => 0,
            'rates' =>
            array (
              0 =>
              array (
                'variant_code' => 'standard',
                'guest_type_code' => 'adult',
                'amount' => 28000000,
              ),
              1 =>
              array (
                'variant_code' => 'standard',
                'guest_type_code' => 'child',
                'amount' => 19600000,
              ),
              2 =>
              array (
                'variant_code' => 'standard',
                'guest_type_code' => 'senior',
                'amount' => 23800000,
              ),
            ),
          ),
          1 =>
          array (
            'kind' => 'range',
            'starts_on' => '2026-06-01',
            'ends_on' => '2026-08-31',
            'label' => 'Ưu đãi hè 2026',
            'is_promo' => true,
            'priority' => 10,
            'rates' =>
            array (
              0 =>
              array (
                'variant_code' => 'standard',
                'guest_type_code' => 'adult',
                'amount' => 25200000,
                'compare_at_amount' => 28000000,
              ),
              1 =>
              array (
                'variant_code' => 'standard',
                'guest_type_code' => 'child',
                'amount' => 17640000,
                'compare_at_amount' => 19600000,
              ),
              2 =>
              array (
                'variant_code' => 'standard',
                'guest_type_code' => 'senior',
                'amount' => 21420000,
                'compare_at_amount' => 23800000,
              ),
            ),
          ),
        ),
      ),
    ),
    1 => 
    array (
      'slug' => 'viet-nam-2-tuan-bac-trung-nam',
      'title' => 'Việt Nam 2 tuần — Xuyên Việt Bắc Trung Nam',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'tourCode' => 'VN14D-02',
      'duration' => '14 ngày 13 đêm',
      'days' => 14,
      'rating' => 4.9,
      'reviewCount' => 96,
      'badge' => NULL,
      'featured' => true,
      'styles' => 
      array (
        0 => 'long-duration',
        1 => 'heritage-rich',
        2 => 'balanced',
      ),
      'quote' => 
      array (
        'text' => 'Hai tuần hoàn hảo — từ Hạ Long tới Mekong, mọi khâu tổ chức đều chỉn chu.',
        'author' => 'Anh Quốc Bảo',
      ),
      'places' => 
      array (
        0 => 'Hà Nội',
        1 => 'Hạ Long',
        2 => 'Huế',
        3 => 'Hội An',
        4 => 'TP. Hồ Chí Minh',
        5 => 'Cần Thơ',
      ),
      'start' => 'Hà Nội',
      'end' => 'TP. Hồ Chí Minh',
      'highlightsIntro' => 'Hành trình xuyên Việt kinh điển dành cho ai muốn thấy trọn vẹn ba miền trong một chuyến đi.',
      'highlights' => 
      array (
        0 => 'Ngủ đêm du thuyền vịnh Hạ Long',
        1 => 'Kinh thành Huế & thuyền rồng sông Hương',
        2 => 'Phố cổ Hội An về đêm với đèn lồng',
        3 => 'Chợ nổi Cái Răng lúc bình minh',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Hà Nội — Xin chào Việt Nam',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Đón sân bay, city tour buổi chiều và bữa tối chào mừng.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Hà Nội — Vịnh Hạ Long',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'car',
            1 => 'cruise',
          ),
          'overnight' => 'Du thuyền',
          'content' => 'Lên du thuyền, kayak và lớp nấu ăn trên boong.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Hạ Long — bay vào Huế',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'cruise',
            1 => 'plane',
          ),
          'overnight' => 'Huế',
          'content' => 'Ngắm bình minh trên vịnh, chiều bay vào Huế.',
        ),
        3 => 
        array (
          'day' => 4,
          'title' => 'Huế — Kinh thành & lăng tẩm',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
            1 => 'boat',
          ),
          'overnight' => 'Huế',
          'content' => 'Đại Nội, lăng Minh Mạng, nghe ca Huế trên sông Hương.',
        ),
        4 => 
        array (
          'day' => 5,
          'title' => 'Đèo Hải Vân — Hội An',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Hội An',
          'content' => 'Vượt đèo Hải Vân, dừng chân Lăng Cô, chiều dạo phố cổ Hội An.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Khách sạn 4* + du thuyền',
        1 => 'Bữa ăn theo chương trình',
        2 => 'Vé máy bay nội địa 2 chặng',
        3 => 'Hướng dẫn viên suốt tuyến',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay quốc tế',
        1 => 'Chi phí cá nhân',
        2 => 'Tip',
      ),
      'notes' => 
      array (
        0 => 'Lịch trình đầy đủ 14 ngày sẽ gửi kèm báo giá chi tiết.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Có bao nhiêu chặng bay nội địa trong tour?',
          'a' => 'Hai chặng: Hải Phòng/Hà Nội – Huế và Đà Nẵng – TP.HCM, đã bao gồm trong giá tour.',
        ),
        1 => 
        array (
          'q' => '14 ngày có đủ để đi hết ba miền?',
          'a' => 'Đủ cho các điểm nổi bật nhất. Nếu muốn thêm Phú Quốc hoặc Đà Lạt, nên cân nhắc lịch trình 3 tuần.',
        ),
      ),
      'galleryCount' => 5,
      'priceFrom' => 39200000.0,
      'currency' => 'VND',
    ),
    2 => 
    array (
      'slug' => 'viet-nam-campuchia-15-ngay',
      'title' => 'Việt Nam & Campuchia 15 ngày — Mekong nối hai miền di sản',
      'countrySlug' => 'tour-ket-hop',
      'countrySlugs' => 
      array (
        0 => 'tour-ket-hop',
        1 => 'viet-nam',
        2 => 'campuchia',
      ),
      'country' => 'Tour kết hợp',
      'tourCode' => 'VNKH15D-03',
      'duration' => '15 ngày 14 đêm',
      'days' => 15,
      'rating' => 5.0,
      'reviewCount' => 74,
      'badge' => 'Bán chạy nhất',
      'featured' => true,
      'styles' => 
      array (
        0 => 'multi-country-combo',
        1 => 'long-duration',
        2 => 'heritage-rich',
      ),
      'quote' => 
      array (
        'text' => 'Angkor Wat lúc bình minh là khoảnh khắc không thể quên. Cảm ơn đội ngũ đã sắp xếp hoàn hảo!',
        'author' => 'Cô Thanh Hà',
      ),
      'places' => 
      array (
        0 => 'Hà Nội',
        1 => 'Hạ Long',
        2 => 'Hội An',
        3 => 'TP. Hồ Chí Minh',
        4 => 'Phnom Penh',
        5 => 'Siem Reap',
      ),
      'start' => 'Hà Nội',
      'end' => 'Siem Reap',
      'highlightsIntro' => 'Kết hợp tinh hoa Việt Nam với quần thể Angkor kỳ vĩ — hành trình được yêu cầu nhiều nhất của chúng tôi.',
      'highlights' => 
      array (
        0 => 'Bình minh Angkor Wat & nụ cười Bayon',
        1 => 'Du thuyền trên sông Mekong qua biên giới',
        2 => 'Phố cổ Hội An và ẩm thực miền Trung',
        3 => 'Cung điện Hoàng gia Phnom Penh',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Hà Nội — Điểm khởi đầu',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Đón sân bay, nhận phòng, tối dạo hồ Gươm.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Vịnh Hạ Long',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'car',
            1 => 'cruise',
          ),
          'overnight' => 'Du thuyền',
          'content' => 'Ngủ đêm trên vịnh di sản.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Bay vào Đà Nẵng — Hội An',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Hội An',
          'content' => 'Chiều thả đèn hoa đăng sông Hoài.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Khách sạn 4-5*',
        1 => 'Vé máy bay nội địa & liên tuyến',
        2 => 'Visa Campuchia',
        3 => 'Hướng dẫn viên hai nước',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay quốc tế',
        1 => 'Chi phí cá nhân',
      ),
      'notes' => 
      array (
        0 => 'Hộ chiếu cần còn hạn ít nhất 6 tháng.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Thủ tục visa Campuchia thế nào?',
          'a' => 'Chúng tôi hỗ trợ e-visa trọn gói, chỉ cần ảnh hộ chiếu — phí đã bao gồm trong giá tour.',
        ),
      ),
      'galleryCount' => 5,
      'priceFrom' => 42000000.0,
      'currency' => 'VND',
    ),
    3 => 
    array (
      'slug' => 'sa-pa-trekking-4-ngay',
      'title' => 'Sa Pa 4 ngày — Trekking bản làng & ruộng bậc thang',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'tourCode' => 'VN4D-04',
      'duration' => '4 ngày 3 đêm',
      'days' => 4,
      'rating' => 4.8,
      'reviewCount' => 52,
      'badge' => NULL,
      'featured' => false,
      'styles' => 
      array (
        0 => 'trekking',
        1 => 'nature-homestay',
        2 => 'small-group',
      ),
      'quote' => 
      array (
        'text' => 'Đêm homestay ở Tả Van ấm áp như ở nhà. Trải nghiệm trekking đáng giá từng bước chân.',
        'author' => 'Bạn Hoài Nam',
      ),
      'places' => 
      array (
        0 => 'Hà Nội',
        1 => 'Sa Pa',
        2 => 'Lao Chải',
        3 => 'Tả Van',
        4 => 'Bản Hồ',
      ),
      'start' => 'Hà Nội',
      'end' => 'Hà Nội',
      'highlightsIntro' => 'Dành cho đôi chân ưa khám phá: 3 ngày trekking xuyên thung lũng Mường Hoa với 2 đêm homestay bản địa.',
      'highlights' => 
      array (
        0 => 'Trekking 25km qua 5 bản làng',
        1 => 'Homestay người H\'Mông & người Giáy',
        2 => 'Chinh phục đồi Fansipan bằng cáp treo (tuỳ chọn)',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Hà Nội — Sa Pa',
          'meals' => 'Trưa; Tối',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Sa Pa',
          'content' => 'Khởi hành sớm, chiều làm quen thị trấn.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Lao Chải — Tả Van',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'trekking',
          ),
          'overnight' => 'Homestay Tả Van',
          'content' => 'Trekking 10km men theo suối Mường Hoa.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Tả Van — Bản Hồ',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'trekking',
          ),
          'overnight' => 'Homestay Bản Hồ',
          'content' => 'Băng rừng trúc, thác Lavie, tắm suối nước nóng.',
        ),
        3 => 
        array (
          'day' => 4,
          'title' => 'Về Hà Nội',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => NULL,
          'content' => 'Sáng thư giãn, trưa khởi hành về Hà Nội.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Xe limousine khứ hồi',
        1 => 'Homestay + khách sạn 3*',
        2 => 'Porter hành lý khi trekking',
      ),
      'exclusions' => 
      array (
        0 => 'Cáp treo Fansipan',
        1 => 'Đồ uống',
      ),
      'notes' => 
      array (
        0 => 'Cần giày trekking chống trượt; độ khó trung bình.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Tôi chưa từng trekking, có tham gia được không?',
          'a' => 'Được — cung đường được thiết kế cho người mới, có xe hỗ trợ tại các điểm giữa chặng.',
        ),
      ),
      'galleryCount' => 4,
      'priceFrom' => 11200000.0,
      'currency' => 'VND',
    ),
    4 => 
    array (
      'slug' => 'viet-nam-3-tuan-tron-ven',
      'title' => 'Việt Nam 3 tuần — Trọn vẹn từ địa đầu tới đất mũi',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'tourCode' => 'VN21D-05',
      'duration' => '21 ngày 20 đêm',
      'days' => 21,
      'rating' => 5.0,
      'reviewCount' => 38,
      'badge' => 'Ưu đãi đặc biệt',
      'featured' => false,
      'styles' => 
      array (
        0 => 'long-duration',
        1 => 'balanced',
        2 => 'nature-homestay',
      ),
      'quote' => 
      array (
        'text' => 'Ba tuần đi chậm, ở sâu — đúng chất một chuyến đi để đời.',
        'author' => 'Ông Văn Thịnh',
      ),
      'places' => 
      array (
        0 => 'Hà Giang',
        1 => 'Hà Nội',
        2 => 'Huế',
        3 => 'Hội An',
        4 => 'Đà Lạt',
        5 => 'TP. Hồ Chí Minh',
        6 => 'Cà Mau',
      ),
      'start' => 'Hà Nội',
      'end' => 'TP. Hồ Chí Minh',
      'highlightsIntro' => 'Lịch trình sâu nhất của chúng tôi: đèo Mã Pí Lèng, cố đô Huế, cao nguyên Đà Lạt và rừng ngập mặn Cà Mau.',
      'highlights' => 
      array (
        0 => 'Vòng cung Hà Giang 3 ngày',
        1 => 'Đêm cắm trại Đà Lạt',
        2 => 'Xuồng ba lá rừng U Minh',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Hà Nội — Khởi hành',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Hà Nội',
          'content' => 'Đón khách, họp đoàn, tiệc chào mừng.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Hà Giang — Cổng trời Quản Bạ',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Hà Giang',
          'content' => 'Ngược quốc lộ 2 lên cao nguyên đá.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Khách sạn 4* & homestay tuyển chọn',
        1 => '3 chặng bay nội địa',
        2 => 'Hướng dẫn viên chuyên tuyến',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay quốc tế',
        1 => 'Chi phí cá nhân',
      ),
      'notes' => 
      array (
        0 => 'Lịch trình chi tiết 21 ngày gửi kèm báo giá.',
      ),
      'faqs' => 
      array (
      ),
      'galleryCount' => 5,
      'priceFrom' => 58800000.0,
      'currency' => 'VND',
    ),
    5 => 
    array (
      'slug' => 'phu-quoc-nghi-duong-5-ngay',
      'title' => 'Phú Quốc 5 ngày — Nghỉ dưỡng biển & khám phá đảo ngọc',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'tourCode' => 'VN5D-06',
      'duration' => '5 ngày 4 đêm',
      'days' => 5,
      'rating' => 4.9,
      'reviewCount' => 61,
      'badge' => NULL,
      'featured' => false,
      'styles' => 
      array (
        0 => 'beach',
        1 => 'honeymoon',
        2 => 'family',
      ),
      'quote' => 
      array (
        'text' => 'Kỳ trăng mật hoàn hảo — resort tuyệt đẹp và tour 4 đảo rất vui.',
        'author' => 'Vợ chồng Tú & Ngân',
      ),
      'places' => 
      array (
        0 => 'Phú Quốc',
        1 => 'Hòn Thơm',
        2 => 'Rạch Vẹm',
        3 => 'Bãi Sao',
      ),
      'start' => 'Phú Quốc',
      'end' => 'Phú Quốc',
      'highlightsIntro' => 'Resort ven biển, cano 4 đảo, lặn ngắm san hô và hoàng hôn Sunset Town.',
      'highlights' => 
      array (
        0 => 'Cáp treo Hòn Thơm dài nhất thế giới',
        1 => 'Lặn ngắm san hô Nam đảo',
        2 => 'Chợ đêm Phú Quốc',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Đảo ngọc chào đón',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Phú Quốc',
          'content' => 'Nhận resort, chiều tự do tắm biển.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Cano 4 đảo phía Nam',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'boat',
          ),
          'overnight' => 'Phú Quốc',
          'content' => 'Lặn san hô, câu cá, BBQ hải sản trên đảo.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Resort 5* sát biển',
        1 => 'Tour cano 4 đảo',
        2 => 'Đưa đón sân bay',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay',
        1 => 'Spa & minibar',
      ),
      'notes' => 
      array (
        0 => 'Mùa đẹp nhất: tháng 11 – tháng 4.',
      ),
      'faqs' => 
      array (
      ),
      'galleryCount' => 4,
      'priceFrom' => 14000000.0,
      'currency' => 'VND',
    ),
    6 => 
    array (
      'slug' => 'bali-7-ngay-ubud-bien',
      'title' => 'Bali 7 ngày — Ubud, đền thiêng & biển Seminyak',
      'countrySlug' => 'bali',
      'country' => 'Bali (Indonesia)',
      'tourCode' => 'BL7D-01',
      'duration' => '7 ngày 6 đêm',
      'days' => 7,
      'rating' => 4.9,
      'reviewCount' => 47,
      'badge' => 'Mới',
      'featured' => false,
      'styles' => 
      array (
        0 => 'culture-history',
        1 => 'beach',
        2 => 'balanced',
        3 => 'honeymoon',
      ),
      'quote' => 
      array (
        'text' => 'Ubud rất thơ, Tanah Lot lúc hoàng hôn đẹp không tưởng. Cảm ơn ViTravel đã sắp xếp chỉn chu.',
        'author' => 'Chị Lan Phương',
      ),
      'places' => 
      array (
        0 => 'Denpasar',
        1 => 'Ubud',
        2 => 'Tegalalang',
        3 => 'Tanah Lot',
        4 => 'Seminyak',
        5 => 'Uluwatu',
      ),
      'start' => 'Denpasar (DPS)',
      'end' => 'Denpasar (DPS)',
      'highlightsIntro' => 'Một tuần Bali cân bằng văn hoá đền chùa ở Ubud với ngày nghỉ biển Seminyak — lịch trình gọn, nhịp vừa phải cho cặp đôi và gia đình.',
      'highlights' => 
      array (
        0 => 'Ruộng bậc thang Tegalalang & làng nghệ nhân Ubud',
        1 => 'Hoàng hôn đền Tanah Lot trên đá biển',
        2 => 'Lớp nấu ăn Bali với nguyên liệu chợ địa phương',
        3 => '2 đêm resort biển Seminyak + đền Uluwatu & Kecak',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Denpasar — Ubud chào đón',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Ubud',
          'content' => 'Đón sân bay DPS, về Ubud nhận villa. Chiều dạo trung tâm, tối thưởng thức ẩm thực Bali.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Ubud — Tegalalang & nghệ thuật',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Ubud',
          'content' => 'Ngắm ruộng bậc thang, thăm làng bạc Celuk và xưởng batik; chiều tự do spa hoặc yoga.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Ubud — Lớp nấu ăn & đền thiêng',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Ubud',
          'content' => 'Mua nguyên liệu ở chợ, học nấu món Bali; chiều thăm Tirta Empul hoặc Goa Gajah.',
        ),
        3 => 
        array (
          'day' => 4,
          'title' => 'Tanah Lot — Seminyak',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Seminyak',
          'content' => 'Hoàng hôn Tanah Lot, về resort biển Seminyak nghỉ dưỡng.',
        ),
        4 => 
        array (
          'day' => 5,
          'title' => 'Seminyak — Ngày biển',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'walking',
          ),
          'overnight' => 'Seminyak',
          'content' => 'Tự do tắm biển, hồ bơi; chiều dạo Beach Walk hoặc massage truyền thống.',
        ),
        5 => 
        array (
          'day' => 6,
          'title' => 'Uluwatu & Kecak',
          'meals' => 'Sáng; Tối',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Seminyak',
          'content' => 'Chiều đền Uluwatu trên vách đá, xem múa Kecak hoàng hôn; tối hải sản Jimbaran.',
        ),
        6 => 
        array (
          'day' => 7,
          'title' => 'Tạm biệt Bali',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
            1 => 'plane',
          ),
          'overnight' => NULL,
          'content' => 'Tuỳ giờ bay: mua sắm hoặc spa ngắn, xe đưa ra sân bay DPS.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Villa/resort 4* (3 đêm Ubud + 2 đêm Seminyak + 1 đêm tuỳ lịch)',
        1 => 'Xe riêng đời mới & tài xế tiếng Anh cơ bản',
        2 => 'Hướng dẫn viên địa phương các ngày tham quan',
        3 => 'Vé đền, lớp nấu ăn, show Kecak theo chương trình',
        4 => 'Bữa ăn ghi trong lịch trình',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay quốc tế đến/đi Bali',
        1 => 'Visa on arrival / e-VOA (nếu áp dụng)',
        2 => 'Đồ uống, tip, chi phí cá nhân',
        3 => 'Bảo hiểm du lịch',
      ),
      'notes' => 
      array (
        0 => 'Nên mặc lịch sự khi vào đền (có thể thuê sarong tại chỗ).',
        1 => 'Mùa khô đẹp nhất: tháng 4 – tháng 10.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Tour Bali 7 ngày có phù hợp trăng mật không?',
          'a' => 'Có — lịch trình kết hợp Ubud lãng mạn và resort biển; có thể nâng cấp villa riêng với phụ phí.',
        ),
        1 => 
        array (
          'q' => 'Có cần visa Indonesia không?',
          'a' => 'Công dân nhiều nước được e-VOA hoặc miễn thị thực ngắn hạn — chúng tôi hướng dẫn trước khi đi.',
        ),
      ),
      'galleryCount' => 5,
      'en' => 
      array (
        'title' => 'Bali 7 Days — Ubud, Sacred Temples & Seminyak Beach',
        'start' => 'Denpasar (DPS)',
        'end' => 'Denpasar (DPS)',
        'places' => 
        array (
          0 => 'Denpasar',
          1 => 'Ubud',
          2 => 'Tegalalang',
          3 => 'Tanah Lot',
          4 => 'Seminyak',
          5 => 'Uluwatu',
        ),
        'quote' => 
        array (
          'text' => 'Ubud was poetic and Tanah Lot at sunset unforgettable. Thank you ViTravel for a seamless trip.',
          'author' => 'Lan Phuong',
        ),
        'highlightsIntro' => 'A balanced Bali week: temple culture in Ubud and beach time in Seminyak — an easy pace for couples and families.',
        'highlights' => 
        array (
          0 => 'Tegalalang rice terraces & Ubud artisan villages',
          1 => 'Sunset at Tanah Lot sea temple',
          2 => 'Hands-on Balinese cooking class',
          3 => 'Two nights at Seminyak beach + Uluwatu & Kecak',
        ),
        'itinerary' => 
        array (
          0 => 
          array (
            'day' => 1,
            'title' => 'Denpasar — Welcome to Ubud',
            'meals' => 'Dinner',
            'transport' => 
            array (
              0 => 'plane',
              1 => 'car',
            ),
            'overnight' => 'Ubud',
            'content' => 'Airport pickup, check in at your Ubud villa. Evening stroll and Balinese dinner.',
          ),
          1 => 
          array (
            'day' => 2,
            'title' => 'Ubud — Tegalalang & crafts',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Ubud',
            'content' => 'Rice terraces, Celuk silver village and batik workshop; free afternoon for spa or yoga.',
          ),
          2 => 
          array (
            'day' => 3,
            'title' => 'Ubud — Cooking & temples',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Ubud',
            'content' => 'Market shopping and cooking class; afternoon at Tirta Empul or Goa Gajah.',
          ),
          3 => 
          array (
            'day' => 4,
            'title' => 'Tanah Lot — Seminyak',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Seminyak',
            'content' => 'Tanah Lot sunset, then check in at your Seminyak beach resort.',
          ),
          4 => 
          array (
            'day' => 5,
            'title' => 'Seminyak — Beach day',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'walking',
            ),
            'overnight' => 'Seminyak',
            'content' => 'Free day for beach, pool and optional massage.',
          ),
          5 => 
          array (
            'day' => 6,
            'title' => 'Uluwatu & Kecak',
            'meals' => 'Breakfast; Dinner',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Seminyak',
            'content' => 'Cliff-top Uluwatu temple, Kecak dance at sunset, seafood dinner in Jimbaran.',
          ),
          6 => 
          array (
            'day' => 7,
            'title' => 'Farewell Bali',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'car',
              1 => 'plane',
            ),
            'overnight' => NULL,
            'content' => 'Transfer to DPS airport according to your flight time.',
          ),
        ),
        'inclusions' => 
        array (
          0 => '4* villa/resort (Ubud + Seminyak nights as per itinerary)',
          1 => 'Private modern car & driver',
          2 => 'Local guide on sightseeing days',
          3 => 'Temple tickets, cooking class and Kecak show as listed',
          4 => 'Meals indicated in the itinerary',
        ),
        'exclusions' => 
        array (
          0 => 'International flights to/from Bali',
          1 => 'Visa on arrival / e-VOA if required',
          2 => 'Drinks, tips and personal expenses',
          3 => 'Travel insurance',
        ),
        'notes' => 
        array (
          0 => 'Dress modestly at temples (sarong rental available on site).',
          1 => 'Best dry season: April–October.',
        ),
        'faqs' => 
        array (
          0 => 
          array (
            'q' => 'Is this Bali tour good for honeymoons?',
            'a' => 'Yes — Ubud romance plus beach resort nights; private villa upgrades are available.',
          ),
          1 => 
          array (
            'q' => 'Do I need a visa for Indonesia?',
            'a' => 'Many nationalities use e-VOA or short-stay visa exemption — we guide you before departure.',
          ),
        ),
      ),
      'priceFrom' => 19600000.0,
      'currency' => 'VND',
    ),
    7 => 
    array (
      'slug' => 'thai-lan-10-ngay-bac-trung-nam',
      'title' => 'Thái Lan 10 ngày — Chiang Mai, Bangkok & biển phía Nam',
      'countrySlug' => 'thai-lan',
      'country' => 'Thái Lan',
      'tourCode' => 'TH10D-01',
      'duration' => '10 ngày 9 đêm',
      'days' => 10,
      'rating' => 4.9,
      'reviewCount' => 58,
      'badge' => 'Bán chạy',
      'featured' => false,
      'styles' => 
      array (
        0 => 'culture-history',
        1 => 'beach',
        2 => 'balanced',
        3 => 'long-duration',
      ),
      'quote' => 
      array (
        'text' => 'Chiang Mai dịu dàng, Bangkok sôi động, biển Phuket trong xanh — đúng một Thái Lan trọn vẹn.',
        'author' => 'Anh Đức Minh',
      ),
      'places' => 
      array (
        0 => 'Chiang Mai',
        1 => 'Ayutthaya',
        2 => 'Bangkok',
        3 => 'Phuket',
        4 => 'Phi Phi',
      ),
      'start' => 'Chiang Mai (CNX)',
      'end' => 'Phuket (HKT)',
      'highlightsIntro' => 'Hành trình Bắc – Trung – Nam kinh điển: văn hoá Lanna ở Chiang Mai, chùa vàng Bangkok và đảo biển phía Nam trong 10 ngày.',
      'highlights' => 
      array (
        0 => 'Đoàn xe đạp/xe tuk-tuk quanh cổ thành & đền Doi Suthep',
        1 => 'Chợ đêm Chiang Mai & lớp nấu ăn Thái',
        2 => 'Grand Palace, Wat Pho & du thuyền Chao Phraya',
        3 => 'Cano / speedboat vịnh Phuket – quần đảo Phi Phi',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Chiang Mai — Xin chào xứ Lanna',
          'meals' => 'Tối',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Chiang Mai',
          'content' => 'Đón sân bay CNX, nhận khách sạn. Chiều dạo cổ thành, tối chợ đêm.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Chiang Mai — Đền & đồi',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Chiang Mai',
          'content' => 'Wat Phra Singh, Wat Chedi Luang; chiều lên Doi Suthep ngắm toàn cảnh.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Chiang Mai — Ẩm thực & thủ công',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Chiang Mai',
          'content' => 'Lớp nấu ăn Thái; chiều làng thủ công hoặc trekking nhẹ tuỳ chọn.',
        ),
        3 => 
        array (
          'day' => 4,
          'title' => 'Bay về Bangkok',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Bangkok',
          'content' => 'Bay nội địa CNX–BKK, chiều tự do Siam / rooftop.',
        ),
        4 => 
        array (
          'day' => 5,
          'title' => 'Bangkok — Cung điện & chùa vàng',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
            1 => 'boat',
          ),
          'overnight' => 'Bangkok',
          'content' => 'Grand Palace, Wat Pho; chiều thuyền dài trên kênh khlong.',
        ),
        5 => 
        array (
          'day' => 6,
          'title' => 'Ayutthaya trong ngày',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'car',
          ),
          'overnight' => 'Bangkok',
          'content' => 'Di sản Ayutthaya, chiều về Bangkok — tối tự do Iconsiam hoặc Asiatique.',
        ),
        6 => 
        array (
          'day' => 7,
          'title' => 'Bay vào Phuket',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'plane',
            1 => 'car',
          ),
          'overnight' => 'Phuket',
          'content' => 'Bay BKK–HKT, nhận resort biển; chiều tắm biển Patong/Kata.',
        ),
        7 => 
        array (
          'day' => 8,
          'title' => 'Phi Phi / vịnh Phang Nga',
          'meals' => 'Sáng; Trưa',
          'transport' => 
          array (
            0 => 'boat',
          ),
          'overnight' => 'Phuket',
          'content' => 'Tour đảo trong ngày (Phi Phi hoặc Phang Nga tuỳ mùa), lặn ngắm san hô.',
        ),
        8 => 
        array (
          'day' => 9,
          'title' => 'Phuket — Ngày nghỉ',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'walking',
          ),
          'overnight' => 'Phuket',
          'content' => 'Tự do resort, spa hoặc Old Town Phuket về đêm.',
        ),
        9 => 
        array (
          'day' => 10,
          'title' => 'Tạm biệt Thái Lan',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'car',
            1 => 'plane',
          ),
          'overnight' => NULL,
          'content' => 'Xe đưa sân bay HKT theo giờ bay quốc tế.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Khách sạn 4* (Chiang Mai + Bangkok + Phuket)',
        1 => 'Vé máy bay nội địa CNX–BKK và BKK–HKT',
        2 => 'Xe riêng / guide các ngày tham quan',
        3 => 'Tour đảo 1 ngày phía Nam',
        4 => 'Bữa ăn theo chương trình',
      ),
      'exclusions' => 
      array (
        0 => 'Vé máy bay quốc tế đến Chiang Mai / về từ Phuket',
        1 => 'Visa Thái (nếu cần)',
        2 => 'Đồ uống, tip, chi phí cá nhân',
        3 => 'Bảo hiểm du lịch',
      ),
      'notes' => 
      array (
        0 => 'Hộ chiếu còn hạn tối thiểu 6 tháng.',
        1 => 'Mùa biển phía Nam đẹp: tháng 11 – tháng 4.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Có thể đổi điểm biển Phuket sang Krabi không?',
          'a' => 'Được — báo khi đặt tour, chuyên gia sẽ điều chỉnh vé và khách sạn trong 24 giờ.',
        ),
        1 => 
        array (
          'q' => 'Trẻ em tham gia tour đảo có an toàn không?',
          'a' => 'Có, chọn tour phù hợp độ tuổi; áo phao và hướng dẫn viên trên tàu luôn có.',
        ),
      ),
      'galleryCount' => 5,
      'en' => 
      array (
        'title' => 'Thailand 10 Days — Chiang Mai, Bangkok & Southern Beaches',
        'start' => 'Chiang Mai (CNX)',
        'end' => 'Phuket (HKT)',
        'places' => 
        array (
          0 => 'Chiang Mai',
          1 => 'Ayutthaya',
          2 => 'Bangkok',
          3 => 'Phuket',
          4 => 'Phi Phi',
        ),
        'quote' => 
        array (
          'text' => 'Gentle Chiang Mai, buzzing Bangkok and crystal Phuket — a complete Thailand in one trip.',
          'author' => 'Duc Minh',
        ),
        'highlightsIntro' => 'The classic north–centre–south route: Lanna culture in Chiang Mai, Bangkok temples and southern islands in 10 days.',
        'highlights' => 
        array (
          0 => 'Old city temples & Doi Suthep viewpoint',
          1 => 'Chiang Mai night market & Thai cooking class',
          2 => 'Grand Palace, Wat Pho & Chao Phraya cruise',
          3 => 'Phuket bay / Phi Phi island day trip',
        ),
        'itinerary' => 
        array (
          0 => 
          array (
            'day' => 1,
            'title' => 'Chiang Mai — Welcome to Lanna',
            'meals' => 'Dinner',
            'transport' => 
            array (
              0 => 'plane',
              1 => 'car',
            ),
            'overnight' => 'Chiang Mai',
            'content' => 'CNX pickup, hotel check-in, old city stroll and night market.',
          ),
          1 => 
          array (
            'day' => 2,
            'title' => 'Chiang Mai — Temples & hills',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Chiang Mai',
            'content' => 'Wat Phra Singh, Wat Chedi Luang; afternoon at Doi Suthep.',
          ),
          2 => 
          array (
            'day' => 3,
            'title' => 'Chiang Mai — Food & crafts',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Chiang Mai',
            'content' => 'Thai cooking class; optional craft village or light trek.',
          ),
          3 => 
          array (
            'day' => 4,
            'title' => 'Fly to Bangkok',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'plane',
              1 => 'car',
            ),
            'overnight' => 'Bangkok',
            'content' => 'Domestic flight CNX–BKK; free afternoon in the city.',
          ),
          4 => 
          array (
            'day' => 5,
            'title' => 'Bangkok — Palaces & temples',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'car',
              1 => 'boat',
            ),
            'overnight' => 'Bangkok',
            'content' => 'Grand Palace, Wat Pho; long-tail boat on the khlongs.',
          ),
          5 => 
          array (
            'day' => 6,
            'title' => 'Ayutthaya day trip',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'car',
            ),
            'overnight' => 'Bangkok',
            'content' => 'UNESCO Ayutthaya ruins; evening free in Bangkok.',
          ),
          6 => 
          array (
            'day' => 7,
            'title' => 'Fly to Phuket',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'plane',
              1 => 'car',
            ),
            'overnight' => 'Phuket',
            'content' => 'Flight BKK–HKT, beach resort check-in.',
          ),
          7 => 
          array (
            'day' => 8,
            'title' => 'Phi Phi / Phang Nga bay',
            'meals' => 'Breakfast; Lunch',
            'transport' => 
            array (
              0 => 'boat',
            ),
            'overnight' => 'Phuket',
            'content' => 'Island day trip with snorkeling (route by season).',
          ),
          8 => 
          array (
            'day' => 9,
            'title' => 'Phuket — Free day',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'walking',
            ),
            'overnight' => 'Phuket',
            'content' => 'Resort time, spa or Phuket Old Town by night.',
          ),
          9 => 
          array (
            'day' => 10,
            'title' => 'Farewell Thailand',
            'meals' => 'Breakfast',
            'transport' => 
            array (
              0 => 'car',
              1 => 'plane',
            ),
            'overnight' => NULL,
            'content' => 'Transfer to HKT for your international flight.',
          ),
        ),
        'inclusions' => 
        array (
          0 => '4* hotels in Chiang Mai, Bangkok and Phuket',
          1 => 'Domestic flights CNX–BKK and BKK–HKT',
          2 => 'Private transfers / guides on touring days',
          3 => 'One southern island day trip',
          4 => 'Meals as listed in the itinerary',
        ),
        'exclusions' => 
        array (
          0 => 'International flights into Chiang Mai / out of Phuket',
          1 => 'Thailand visa if required',
          2 => 'Drinks, tips and personal expenses',
          3 => 'Travel insurance',
        ),
        'notes' => 
        array (
          0 => 'Passport must be valid at least 6 months.',
          1 => 'Best southern sea season: November–April.',
        ),
        'faqs' => 
        array (
          0 => 
          array (
            'q' => 'Can we swap Phuket for Krabi?',
            'a' => 'Yes — tell us when booking and we will adjust flights and hotels within 24 hours.',
          ),
          1 => 
          array (
            'q' => 'Are island tours safe for children?',
            'a' => 'Yes — we choose age-appropriate boats with life jackets and onboard guides.',
          ),
        ),
      ),
      'priceFrom' => 28000000.0,
      'currency' => 'VND',
    ),
  ),
  'cruises' => 
  array (
    0 => 
    array (
      'slug' => 'du-thuyen-ha-long-2-ngay',
      'title' => 'Du thuyền Hạ Long 5* — 2 ngày 1 đêm giữa kỳ quan',
      'typeSlug' => 'du-thuyen-ha-long',
      'typeName' => 'Du thuyền Hạ Long',
      'tourCode' => 'CR2D-01',
      'duration' => '2 ngày 1 đêm',
      'days' => 2,
      'rating' => 5.0,
      'reviewCount' => 89,
      'badge' => 'Ưu đãi đặc biệt',
      'styles' => 
      array (
        0 => 'balanced',
        1 => 'honeymoon',
      ),
      'quote' => 
      array (
        'text' => 'Cabin ban công nhìn thẳng ra vịnh, đồ ăn xuất sắc — vượt xa mong đợi.',
        'author' => 'Chị Kiều Trang',
      ),
      'places' => 
      array (
        0 => 'Tuần Châu',
        1 => 'Hang Sửng Sốt',
        2 => 'Đảo Titop',
        3 => 'Làng chài Cửa Vạn',
      ),
      'start' => 'Cảng Tuần Châu',
      'end' => 'Cảng Tuần Châu',
      'departurePort' => 'Cảng quốc tế Tuần Châu',
      'boatClass' => 'Luxury 5*',
      'nightsOnBoard' => 1,
      'cabinTypes' => 
      array (
        0 => 
        array (
          'name' => 'Deluxe Balcony',
          'capacity' => 2,
          'note' => 'Ban công riêng, 28m²',
        ),
        1 => 
        array (
          'name' => 'Family Suite',
          'capacity' => 4,
          'note' => 'Cửa sổ toàn cảnh, 40m²',
        ),
        2 => 
        array (
          'name' => 'Executive Suite',
          'capacity' => 2,
          'note' => 'Bồn tắm view vịnh, 52m²',
        ),
      ),
      'highlightsIntro' => 'Một đêm trọn vẹn giữa di sản: kayak, lớp nấu ăn, tiệc hoàng hôn và bình minh thái cực quyền trên boong.',
      'highlights' => 
      array (
        0 => 'Cabin ban công riêng hướng vịnh',
        1 => 'Kayak & thuyền nan làng chài',
        2 => 'Tiệc BBQ hoàng hôn trên boong',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Lên tàu — khám phá vịnh',
          'meals' => 'Trưa; Tối',
          'transport' => 
          array (
            0 => 'cruise',
            1 => 'kayak',
          ),
          'overnight' => 'Trên du thuyền',
          'content' => 'Đón khách tại cảng, ăn trưa hải sản, chiều chèo kayak, tối tiệc hoàng hôn và câu mực đêm.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Bình minh trên vịnh — trả khách',
          'meals' => 'Sáng; Trưa nhẹ',
          'transport' => 
          array (
            0 => 'cruise',
          ),
          'overnight' => NULL,
          'content' => 'Thái cực quyền đón bình minh, thăm hang Sửng Sốt, brunch và về lại cảng.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Cabin theo hạng chọn',
        1 => 'Toàn bộ bữa ăn trên tàu',
        2 => 'Kayak, lớp nấu ăn, câu mực',
        3 => 'Vé thắng cảnh vịnh',
      ),
      'exclusions' => 
      array (
        0 => 'Xe đưa đón Hà Nội (đặt thêm)',
        1 => 'Đồ uống',
        2 => 'Spa trên tàu',
      ),
      'notes' => 
      array (
        0 => 'Nhận phòng 12:15, trả phòng 10:30 hôm sau.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Có xe đưa đón từ Hà Nội không?',
          'a' => 'Có, xe limousine khứ hồi Hà Nội – Tuần Châu với phụ phí nhỏ, đặt cùng lúc với vé du thuyền.',
        ),
      ),
      'galleryCount' => 5,
      'priceFrom' => 5600000.0,
      'currency' => 'VND',
    ),
    1 => 
    array (
      'slug' => 'du-thuyen-lan-ha-3-ngay',
      'title' => 'Du thuyền Lan Hạ 3 ngày — Vịnh xanh vắng dấu chân người',
      'typeSlug' => 'du-thuyen-lan-ha',
      'typeName' => 'Du thuyền Lan Hạ',
      'tourCode' => 'CR3D-02',
      'duration' => '3 ngày 2 đêm',
      'days' => 3,
      'rating' => 4.9,
      'reviewCount' => 47,
      'badge' => NULL,
      'styles' => 
      array (
        0 => 'nature-homestay',
        1 => 'small-group',
      ),
      'quote' => 
      array (
        'text' => 'Lan Hạ yên tĩnh hơn Hạ Long rất nhiều — đúng nơi để trốn khỏi đám đông.',
        'author' => 'Anh Đức Huy',
      ),
      'places' => 
      array (
        0 => 'Bến Bèo',
        1 => 'Vịnh Lan Hạ',
        2 => 'Đảo Cát Bà',
        3 => 'Hang Sáng Tối',
      ),
      'start' => 'Cảng Bèo, Cát Bà',
      'end' => 'Cảng Bèo, Cát Bà',
      'departurePort' => 'Cảng Bèo (Cát Bà)',
      'boatClass' => 'Boutique 4*',
      'nightsOnBoard' => 2,
      'cabinTypes' => 
      array (
        0 => 
        array (
          'name' => 'Ocean View',
          'capacity' => 2,
          'note' => 'Cửa sổ lớn, 22m²',
        ),
        1 => 
        array (
          'name' => 'Balcony Suite',
          'capacity' => 3,
          'note' => 'Ban công gỗ, 34m²',
        ),
      ),
      'highlightsIntro' => 'Ba ngày len lỏi giữa 400 hòn đảo đá vôi ít người biết, kết hợp đạp xe làng Việt Hải.',
      'highlights' => 
      array (
        0 => 'Bãi tắm hoang Ba Trái Đào',
        1 => 'Đạp xe làng chài Việt Hải',
        2 => 'Chèo kayak Hang Sáng Tối',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Lên tàu tại Cát Bà',
          'meals' => 'Trưa; Tối',
          'transport' => 
          array (
            0 => 'cruise',
          ),
          'overnight' => 'Trên du thuyền',
          'content' => 'Hải trình qua vịnh Lan Hạ, tắm biển bãi Ba Trái Đào.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Việt Hải — Hang Sáng Tối',
          'meals' => 'Sáng; Trưa; Tối',
          'transport' => 
          array (
            0 => 'bike',
            1 => 'kayak',
          ),
          'overnight' => 'Trên du thuyền',
          'content' => 'Đạp xe xuyên rừng quốc gia, chiều kayak hang Sáng Tối.',
        ),
        2 => 
        array (
          'day' => 3,
          'title' => 'Bình minh — trả khách',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'cruise',
          ),
          'overnight' => NULL,
          'content' => 'Ngắm bình minh, brunch, về lại cảng Bèo.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Cabin 2 đêm',
        1 => 'Bữa ăn trên tàu',
        2 => 'Xe đạp, kayak',
        3 => 'Vé vườn quốc gia',
      ),
      'exclusions' => 
      array (
        0 => 'Đồ uống',
        1 => 'Tip',
      ),
      'notes' => 
      array (
        0 => 'Phù hợp khách đã từng đi Hạ Long, muốn trải nghiệm vắng hơn.',
      ),
      'faqs' => 
      array (
      ),
      'galleryCount' => 4,
      'priceFrom' => 8400000.0,
      'currency' => 'VND',
    ),
    2 => 
    array (
      'slug' => 'du-thuyen-mekong-cai-be-can-tho',
      'title' => 'Du thuyền Mekong — Cái Bè đến Cần Thơ 2 ngày',
      'typeSlug' => 'du-thuyen-mekong',
      'typeName' => 'Du thuyền Mekong',
      'tourCode' => 'CR2D-03',
      'duration' => '2 ngày 1 đêm',
      'days' => 2,
      'rating' => 4.8,
      'reviewCount' => 33,
      'badge' => NULL,
      'styles' => 
      array (
        0 => 'culture-history',
        1 => 'nature-homestay',
      ),
      'quote' => 
      array (
        'text' => 'Buổi sáng ở chợ nổi Cái Răng nhìn từ boong tàu là trải nghiệm rất riêng của miền Tây.',
        'author' => 'Chị Phương Dung',
      ),
      'places' => 
      array (
        0 => 'Cái Bè',
        1 => 'Vĩnh Long',
        2 => 'Chợ nổi Cái Răng',
        3 => 'Cần Thơ',
      ),
      'start' => 'Bến Cái Bè',
      'end' => 'Bến Ninh Kiều, Cần Thơ',
      'departurePort' => 'Bến tàu Cái Bè',
      'boatClass' => 'Classic gỗ truyền thống',
      'nightsOnBoard' => 1,
      'cabinTypes' => 
      array (
        0 => 
        array (
          'name' => 'Standard',
          'capacity' => 2,
          'note' => 'Cửa sổ sông, 16m²',
        ),
        1 => 
        array (
          'name' => 'Superior',
          'capacity' => 2,
          'note' => 'Đầu mũi tàu, 20m²',
        ),
      ),
      'highlightsIntro' => 'Xuôi dòng Mekong trên du thuyền gỗ truyền thống, ghé lò cốm, vườn trái cây và chợ nổi.',
      'highlights' => 
      array (
        0 => 'Chợ nổi Cái Răng bình minh',
        1 => 'Xuồng ba lá rạch nhỏ',
        2 => 'Đờn ca tài tử trên tàu',
      ),
      'itinerary' => 
      array (
        0 => 
        array (
          'day' => 1,
          'title' => 'Cái Bè — xuôi dòng',
          'meals' => 'Trưa; Tối',
          'transport' => 
          array (
            0 => 'cruise',
            1 => 'sampan',
          ),
          'overnight' => 'Trên du thuyền',
          'content' => 'Thăm làng nghề, cù lao An Bình, đêm neo giữa sông.',
        ),
        1 => 
        array (
          'day' => 2,
          'title' => 'Chợ nổi Cái Răng — Cần Thơ',
          'meals' => 'Sáng',
          'transport' => 
          array (
            0 => 'cruise',
          ),
          'overnight' => NULL,
          'content' => 'Dậy sớm đi chợ nổi, cập bến Ninh Kiều.',
        ),
      ),
      'inclusions' => 
      array (
        0 => 'Cabin máy lạnh',
        1 => 'Bữa ăn đặc sản miền Tây',
        2 => 'Xuồng ba lá & vé tham quan',
      ),
      'exclusions' => 
      array (
        0 => 'Xe từ TP.HCM (đặt thêm)',
        1 => 'Đồ uống',
      ),
      'notes' => 
      array (
        0 => 'Có thể nối tuyến sang Phnom Penh (Campuchia).',
      ),
      'faqs' => 
      array (
      ),
      'galleryCount' => 4,
      'priceFrom' => 5600000.0,
      'currency' => 'VND',
    ),
  ),
  'blog_categories' => 
  array (
    0 => 
    array (
      'slug' => 'ha-noi',
      'name' => 'Hà Nội',
      'countrySlug' => 'viet-nam',
      'count' => 24,
    ),
    1 => 
    array (
      'slug' => 'sa-pa',
      'name' => 'Sa Pa',
      'countrySlug' => 'viet-nam',
      'count' => 17,
    ),
    2 => 
    array (
      'slug' => 'hue',
      'name' => 'Huế',
      'countrySlug' => 'viet-nam',
      'count' => 12,
    ),
    3 => 
    array (
      'slug' => 'hoi-an',
      'name' => 'Hội An',
      'countrySlug' => 'viet-nam',
      'count' => 19,
    ),
    4 => 
    array (
      'slug' => 'phu-quoc',
      'name' => 'Phú Quốc',
      'countrySlug' => 'viet-nam',
      'count' => 11,
    ),
    5 => 
    array (
      'slug' => 'siem-reap',
      'name' => 'Siem Reap',
      'countrySlug' => 'campuchia',
      'count' => 14,
    ),
    6 => 
    array (
      'slug' => 'phnom-penh',
      'name' => 'Phnom Penh',
      'countrySlug' => 'campuchia',
      'count' => 9,
    ),
    7 => 
    array (
      'slug' => 'bangkok',
      'name' => 'Bangkok',
      'countrySlug' => 'thai-lan',
      'count' => 13,
    ),
    8 => 
    array (
      'slug' => 'luang-prabang',
      'name' => 'Luang Prabang',
      'countrySlug' => 'lao',
      'count' => 8,
    ),
  ),
  'popular_keywords' => 
  array (
    0 => 'Kinh nghiệm du lịch Việt Nam',
    1 => 'Tour Việt Nam 10 ngày',
    2 => 'Du lịch Campuchia tự túc',
    3 => 'Tour Việt Nam 2 tuần',
    4 => 'Chi phí du lịch Sa Pa',
    5 => 'Đặc sản Hội An',
    6 => 'Du thuyền Hạ Long giá tốt',
    7 => 'Lịch trình xuyên Việt',
    8 => 'Angkor Wat mấy giờ mở cửa',
  ),
  'articles' => 
  array (
    0 => 
    array (
      'slug' => 'sa-pa-mua-nao-dep-nhat',
      'title' => 'Sa Pa mùa nào đẹp nhất? Cẩm nang chọn thời điểm cho từng kiểu du khách',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'category' => 'Sa Pa',
      'categorySlug' => 'sa-pa',
      'tags' => 
      array (
        0 => 'Mẹo du lịch',
        1 => 'Chơi gì, xem gì?',
      ),
      'author' => 'Lan Hương',
      'publishedAt' => '12/06/2026',
      'updatedAt' => '20/07/2026',
      'views' => 1284,
      'rating' => 4.9,
      'ratingCount' => 41,
      'excerpt' => 'Mùa lúa chín, mùa săn mây hay mùa tuyết rơi — mỗi thời điểm Sa Pa lại mang một gương mặt khác. Bài viết giúp bạn chọn đúng mùa cho đúng trải nghiệm.',
      'content' => 
      array (
        0 => 
        array (
          'type' => 'p',
          'text' => 'Sa Pa nằm ở độ cao 1.500m so với mực nước biển, khí hậu ôn đới quanh năm mát mẻ nhưng thay đổi rất rõ theo mùa. Chọn đúng thời điểm sẽ quyết định 70% chất lượng chuyến đi của bạn — đặc biệt nếu bạn nhắm tới ruộng bậc thang mùa lúa chín hay những biển mây cuối đông.',
        ),
        1 => 
        array (
          'type' => 'h2',
          'id' => 'khi-hau-tong-quan',
          'text' => 'I. Khí hậu Sa Pa tổng quan theo bốn mùa',
        ),
        2 => 
        array (
          'type' => 'p',
          'text' => 'Xuân (tháng 2 – 5) là mùa hoa đào, hoa mận nở trắng thung lũng, nhiệt độ 15 – 18°C. Hè (tháng 6 – 8) mát mẻ nhất miền Bắc nhưng có mưa rào bất chợt. Thu (tháng 9 – 11) là mùa vàng của ruộng bậc thang. Đông (tháng 12 – 1) lạnh sâu, có năm xuất hiện băng tuyết trên đỉnh Fansipan.',
        ),
        3 => 
        array (
          'type' => 'image',
          'caption' => 'Ruộng bậc thang Mường Hoa vào cuối tháng 9 — thời điểm được săn đón nhất năm.',
        ),
        4 => 
        array (
          'type' => 'h3',
          'id' => 'mua-lua-chin',
          'text' => '1. Mùa lúa chín (giữa tháng 9 – đầu tháng 10)',
        ),
        5 => 
        array (
          'type' => 'p',
          'text' => 'Đây là "mùa vàng" theo đúng nghĩa đen. Thung lũng Mường Hoa, bản Lao Chải, Tả Van phủ một màu vàng óng. Lưu ý đặt phòng trước ít nhất 3 tuần vì đây là mùa cao điểm của cả khách trong nước lẫn quốc tế.',
        ),
        6 => 
        array (
          'type' => 'h3',
          'id' => 'mua-san-may',
          'text' => '2. Mùa săn mây (tháng 11 – tháng 3)',
        ),
        7 => 
        array (
          'type' => 'p',
          'text' => 'Biển mây thường xuất hiện sau những ngày mưa nhỏ, trời hửng nắng. Các điểm săn mây đẹp nhất: đỉnh Fansipan, đèo Ô Quy Hồ, Hàm Rồng. Nên xem dự báo độ ẩm trên 85% và chênh lệch nhiệt độ ngày đêm lớn.',
        ),
        8 => 
        array (
          'type' => 'links',
          'title' => 'Xem thêm:',
          'links' => 
          array (
            0 => 
            array (
              'label' => 'Tour Sa Pa 4 ngày trekking bản làng',
              'route' => 
              array (
                0 => 'tours.show',
                1 => 
                array (
                  'country' => 'viet-nam',
                  'slug' => 'sa-pa-trekking-4-ngay',
                ),
              ),
            ),
            1 => 
            array (
              'label' => 'Kinh nghiệm trekking Lao Chải – Tả Van',
              'route' => 
              array (
                0 => 'guide.country',
                1 => 
                array (
                  'country' => 'viet-nam',
                ),
              ),
            ),
            2 => 
            array (
              'label' => 'Tour Việt Nam 10 ngày có Sa Pa',
              'route' => 
              array (
                0 => 'tours.show',
                1 => 
                array (
                  'country' => 'viet-nam',
                  'slug' => 'viet-nam-10-ngay-di-san-mien-bac',
                ),
              ),
            ),
          ),
        ),
        9 => 
        array (
          'type' => 'h2',
          'id' => 'goi-y-theo-kieu-du-khach',
          'text' => 'II. Gợi ý theo kiểu du khách',
        ),
        10 => 
        array (
          'type' => 'ul',
          'items' => 
          array (
            0 => 'Gia đình có trẻ nhỏ: tháng 3 – 5, thời tiết ôn hoà, ít mưa.',
            1 => 'Nhiếp ảnh gia: cuối tháng 9 (lúa chín) hoặc tháng 12 – 1 (biển mây).',
            2 => 'Người mê trekking: tháng 10 – 11, đường khô ráo, trời trong.',
            3 => 'Cặp đôi trăng mật: tháng 12, se lạnh, phố núi lãng mạn trong sương.',
          ),
        ),
        11 => 
        array (
          'type' => 'h2',
          'id' => 'ket-luan',
          'text' => 'III. Kết luận',
        ),
        12 => 
        array (
          'type' => 'p',
          'text' => 'Không có mùa "xấu" ở Sa Pa — chỉ có mùa phù hợp với bạn hay không. Nếu vẫn phân vân, hãy để chuyên gia bản địa của chúng tôi tư vấn lịch trình miễn phí qua form thiết kế tour riêng.',
        ),
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Sa Pa có tuyết vào tháng nào?',
          'a' => 'Nếu có, tuyết thường rơi cuối tháng 12 đến giữa tháng 1, tập trung ở đỉnh Fansipan và đèo Ô Quy Hồ. Đây là hiện tượng không chắc chắn hằng năm.',
        ),
        1 => 
        array (
          'q' => 'Đi Sa Pa 2 ngày cuối tuần có kịp không?',
          'a' => 'Kịp với cao tốc Hà Nội – Lào Cai (5 giờ xe). Tuy nhiên 3 – 4 ngày sẽ thoải mái hơn nếu bạn muốn trekking và nghỉ homestay.',
        ),
        2 => 
        array (
          'q' => 'Nên ở khách sạn trung tâm hay homestay trong bản?',
          'a' => 'Kết hợp cả hai: 1 đêm trung tâm để dạo phố, 1 – 2 đêm homestay Tả Van để trải nghiệm văn hoá bản địa.',
        ),
      ),
      'galleryCount' => 5,
    ),
    1 => 
    array (
      'slug' => 'an-gi-o-hoi-an-24-gio',
      'title' => 'Ăn gì ở Hội An trong 24 giờ? Bản đồ ẩm thực từ sáng tới khuya',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'category' => 'Hội An',
      'categorySlug' => 'hoi-an',
      'tags' => 
      array (
        0 => 'Ăn gì, uống gì?',
      ),
      'author' => 'Minh Trí',
      'publishedAt' => '02/07/2026',
      'updatedAt' => '15/07/2026',
      'views' => 956,
      'rating' => 4.8,
      'ratingCount' => 28,
      'excerpt' => 'Cao lầu, bánh mì Phượng, cơm gà bà Buội, chè bắp Cẩm Nam — lịch ăn dày đặc cho một ngày trọn vẹn ở phố Hội.',
      'content' => 
      array (
        0 => 
        array (
          'type' => 'p',
          'text' => 'Hội An nhỏ nhưng mật độ món ngon trên mỗi mét vuông có lẽ cao nhất Việt Nam. Bài viết này xếp lịch ăn theo khung giờ để bạn không bỏ lỡ món nào trong 24 giờ.',
        ),
        1 => 
        array (
          'type' => 'h2',
          'id' => 'buoi-sang',
          'text' => 'I. Buổi sáng: cao lầu và cà phê phố cổ',
        ),
        2 => 
        array (
          'type' => 'p',
          'text' => 'Bắt đầu với tô cao lầu sợi mì vàng ươm — món chỉ đúng vị khi nước được lấy từ giếng Bá Lễ. Sau đó là cà phê muối ở một quán gác gỗ nhìn xuống đường Trần Phú.',
        ),
        3 => 
        array (
          'type' => 'h2',
          'id' => 'buoi-chieu-toi',
          'text' => 'II. Chiều tối: chợ đêm và ăn vặt bờ sông',
        ),
        4 => 
        array (
          'type' => 'p',
          'text' => 'Từ 17h, khu chợ đêm Nguyễn Hoàng lên đèn. Nhất định thử bánh bao – bánh vạc "hoa hồng trắng" và kết thúc bằng chè bắp Cẩm Nam.',
        ),
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Cao lầu khác mì Quảng thế nào?',
          'a' => 'Cao lầu sợi dày, dai, ít nước dùng và ăn kèm xá xíu; mì Quảng sợi mềm hơn, nhiều nước lèo và đậu phộng.',
        ),
      ),
      'galleryCount' => 4,
    ),
    2 => 
    array (
      'slug' => 'angkor-wat-kinh-nghiem-binh-minh',
      'title' => 'Kinh nghiệm ngắm bình minh Angkor Wat: đi mấy giờ, đứng ở đâu?',
      'countrySlug' => 'campuchia',
      'country' => 'Campuchia',
      'category' => 'Siem Reap',
      'categorySlug' => 'siem-reap',
      'tags' => 
      array (
        0 => 'Chơi gì, xem gì?',
        1 => 'Mẹo du lịch',
      ),
      'author' => 'Lan Hương',
      'publishedAt' => '28/06/2026',
      'updatedAt' => '10/07/2026',
      'views' => 1731,
      'rating' => 5.0,
      'ratingCount' => 52,
      'excerpt' => 'Vị trí hồ sen phía trái cổng Tây, có mặt trước 5h15, và những mẹo nhỏ để có khung hình phản chiếu hoàn hảo.',
      'content' => 
      array (
        0 => 
        array (
          'type' => 'p',
          'text' => 'Bình minh Angkor Wat là khoảnh khắc được chờ đợi nhất ở Siem Reap — nhưng cũng đông đúc nhất. Chuẩn bị đúng sẽ giúp bạn có trải nghiệm trọn vẹn thay vì chen chúc.',
        ),
        1 => 
        array (
          'type' => 'h2',
          'id' => 'gio-vang',
          'text' => 'I. Khung giờ vàng và vé vào cửa',
        ),
        2 => 
        array (
          'type' => 'p',
          'text' => 'Cổng bán vé mở từ 4h30. Hãy mua vé Angkor Pass từ chiều hôm trước để sáng hôm sau đi thẳng vào cổng, có mặt tại hồ sen trước 5h15.',
        ),
        3 => 
        array (
          'type' => 'h2',
          'id' => 'vi-tri-dep',
          'text' => 'II. Vị trí đứng đẹp nhất',
        ),
        4 => 
        array (
          'type' => 'p',
          'text' => 'Hồ nước phía trái lối vào chính (hướng Tây) cho khung hình 5 ngọn tháp phản chiếu. Đứng lệch trái 10m so với đám đông, bạn sẽ có tiền cảnh hoa sen.',
        ),
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Vé Angkor Pass giá bao nhiêu?',
          'a' => 'Vé 1 ngày 37 USD, 3 ngày 62 USD, 7 ngày 72 USD — thanh toán được bằng thẻ quốc tế.',
        ),
      ),
      'galleryCount' => 5,
    ),
    3 => 
    array (
      'slug' => 'ha-noi-36-pho-phuong-mot-ngay',
      'title' => 'Một ngày lang thang 36 phố phường Hà Nội: lộ trình đi bộ chi tiết',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'category' => 'Hà Nội',
      'categorySlug' => 'ha-noi',
      'tags' => 
      array (
        0 => 'Chơi gì, xem gì?',
      ),
      'author' => 'Minh Trí',
      'publishedAt' => '18/06/2026',
      'updatedAt' => '01/07/2026',
      'views' => 842,
      'rating' => 4.7,
      'ratingCount' => 19,
      'excerpt' => 'Từ Hàng Mã rực rỡ tới Tạ Hiện về đêm — lộ trình đi bộ 6km xuyên trái tim phố cổ kèm điểm dừng ăn uống.',
      'content' => 
      array (
        0 => 
        array (
          'type' => 'p',
          'text' => 'Phố cổ Hà Nội đẹp nhất khi đi bộ. Lộ trình dưới đây dài khoảng 6km, bắt đầu từ chợ Đồng Xuân và kết thúc ở bia hơi Tạ Hiện.',
        ),
        1 => 
        array (
          'type' => 'h2',
          'id' => 'buoi-sang',
          'text' => 'I. Buổi sáng: chợ Đồng Xuân — Hàng Mã — Hàng Bạc',
        ),
        2 => 
        array (
          'type' => 'p',
          'text' => 'Ăn sáng phở gánh trong chợ, dạo phố Hàng Mã và nghe câu chuyện nghề kim hoàn trăm năm ở Hàng Bạc.',
        ),
      ),
      'faqs' => 
      array (
      ),
      'galleryCount' => 4,
    ),
    4 => 
    array (
      'slug' => 'chi-phi-du-lich-viet-nam-10-ngay',
      'title' => 'Chi phí du lịch Việt Nam 10 ngày hết bao nhiêu? Bảng dự trù 2026',
      'countrySlug' => 'viet-nam',
      'country' => 'Việt Nam',
      'category' => 'Hà Nội',
      'categorySlug' => 'ha-noi',
      'tags' => 
      array (
        0 => 'Mẹo du lịch',
        1 => 'Chọn tour nào?',
      ),
      'author' => 'Lan Hương',
      'publishedAt' => '05/06/2026',
      'updatedAt' => '25/06/2026',
      'views' => 2103,
      'rating' => 4.9,
      'ratingCount' => 63,
      'excerpt' => 'So sánh chi tiết ba mức ngân sách — tiết kiệm, tầm trung, cao cấp — cho hành trình 10 ngày phổ biến nhất.',
      'content' => 
      array (
        0 => 
        array (
          'type' => 'p',
          'text' => 'Câu hỏi chúng tôi nhận nhiều nhất: "10 ngày ở Việt Nam tốn bao nhiêu?". Câu trả lời phụ thuộc phong cách đi, nhưng bảng dự trù dưới đây sẽ cho bạn con số sát thực tế.',
        ),
        1 => 
        array (
          'type' => 'h2',
          'id' => 'ba-muc-ngan-sach',
          'text' => 'I. Ba mức ngân sách phổ biến',
        ),
        2 => 
        array (
          'type' => 'ul',
          'items' => 
          array (
            0 => 'Tiết kiệm: 450 – 600 USD/người (hostel, xe khách, ăn địa phương).',
            1 => 'Tầm trung: 900 – 1.300 USD/người (khách sạn 3-4*, tour ghép, 1 chặng bay nội địa).',
            2 => 'Cao cấp: từ 2.000 USD/người (khách sạn 5*, du thuyền, xe riêng, hướng dẫn viên riêng).',
          ),
        ),
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Đặt tour trọn gói có rẻ hơn tự túc?',
          'a' => 'Với nhóm 2 khách trở lên và lịch trình nhiều điểm, tour trọn gói thường tối ưu hơn 10 – 15% nhờ giá đối tác khách sạn và vận chuyển.',
        ),
      ),
      'galleryCount' => 4,
    ),
    5 => 
    array (
      'slug' => 'luang-prabang-cham-binh-minh-khat-thuc',
      'title' => 'Luang Prabang: nghi lễ khất thực bình minh và những điều nên biết',
      'countrySlug' => 'lao',
      'country' => 'Lào',
      'category' => 'Luang Prabang',
      'categorySlug' => 'luang-prabang',
      'tags' => 
      array (
        0 => 'Chơi gì, xem gì?',
        1 => 'Mẹo du lịch',
      ),
      'author' => 'Minh Trí',
      'publishedAt' => '22/05/2026',
      'updatedAt' => '30/05/2026',
      'views' => 617,
      'rating' => 4.8,
      'ratingCount' => 15,
      'excerpt' => 'Tak Bat là nghi lễ thiêng liêng, không phải hoạt cảnh du lịch — cách tham dự tôn trọng và những điều tuyệt đối tránh.',
      'content' => 
      array (
        0 => 
        array (
          'type' => 'p',
          'text' => 'Mỗi sáng từ 5h30, hàng trăm nhà sư áo cam đi khất thực dọc phố cổ Luang Prabang. Là du khách, bạn được chào đón quan sát — với điều kiện hiểu và tôn trọng quy tắc.',
        ),
        1 => 
        array (
          'type' => 'h2',
          'id' => 'quy-tac',
          'text' => 'I. Quy tắc ứng xử khi xem Tak Bat',
        ),
        2 => 
        array (
          'type' => 'ul',
          'items' => 
          array (
            0 => 'Giữ khoảng cách tối thiểu 3m, không chắn lối đi của đoàn sư.',
            1 => 'Tắt flash, không dí máy ảnh sát mặt các nhà sư.',
            2 => 'Ăn mặc kín vai và gối; ngồi thấp hơn các nhà sư nếu dâng lễ.',
          ),
        ),
      ),
      'faqs' => 
      array (
      ),
      'galleryCount' => 4,
    ),
  ),
  'testimonials' => 
  array (
    0 => 
    array (
      'name' => 'Nguyễn Minh Anh',
      'country' => 'Việt Nam',
      'flag' => '🇻🇳',
      'rating' => 5.0,
      'quote' => 'Từ lúc lên lịch trình đến khi kết thúc chuyến đi, mọi thứ đều chỉn chu. Hướng dẫn viên am hiểu và cực kỳ nhiệt tình.',
      'photos' => 5,
      'trip' => 'Việt Nam 10 ngày',
      'avatar' => NULL,
      'photoUrls' => 
      array (
      ),
    ),
    1 => 
    array (
      'name' => 'Sarah Mitchell',
      'country' => 'Úc',
      'flag' => '🇦🇺',
      'rating' => 5.0,
      'quote' => 'Chuyến đi Việt Nam – Campuchia 15 ngày vượt xa kỳ vọng. Angkor lúc bình minh thật sự kỳ diệu.',
      'photos' => 8,
      'trip' => 'Việt Nam & Campuchia 15 ngày',
      'avatar' => NULL,
      'photoUrls' => 
      array (
      ),
    ),
    2 => 
    array (
      'name' => 'Trần Quốc Bảo',
      'country' => 'Việt Nam',
      'flag' => '🇻🇳',
      'rating' => 4.9,
      'quote' => 'Du thuyền Lan Hạ yên tĩnh, đồ ăn ngon, nhân viên chu đáo. Sẽ quay lại cùng gia đình.',
      'photos' => 4,
      'trip' => 'Du thuyền Lan Hạ 3 ngày',
      'avatar' => NULL,
      'photoUrls' => 
      array (
      ),
    ),
    3 => 
    array (
      'name' => 'Claude Millet',
      'country' => 'Pháp',
      'flag' => '🇫🇷',
      'rating' => 5.0,
      'quote' => 'Đội ngũ tư vấn phản hồi trong vòng vài giờ và điều chỉnh lịch trình theo đúng mong muốn của chúng tôi.',
      'photos' => 6,
      'trip' => 'Xuyên Việt 2 tuần',
      'avatar' => NULL,
      'photoUrls' => 
      array (
      ),
    ),
    4 => 
    array (
      'name' => 'Lê Hoài Nam',
      'country' => 'Việt Nam',
      'flag' => '🇻🇳',
      'rating' => 4.8,
      'quote' => 'Trekking Sa Pa 4 ngày là trải nghiệm đáng nhớ nhất năm của tôi. Homestay ấm cúng, cảnh đẹp mê hồn.',
      'photos' => 7,
      'trip' => 'Sa Pa trekking 4 ngày',
      'avatar' => NULL,
      'photoUrls' => 
      array (
      ),
    ),
    5 => 
    array (
      'name' => 'Emma Rossi',
      'country' => 'Ý',
      'flag' => '🇮🇹',
      'rating' => 5.0,
      'quote' => 'Một công ty địa phương thực sự hiểu khách châu Âu. Mọi khách sạn đều được chọn rất tinh tế.',
      'photos' => 3,
      'trip' => 'Việt Nam 3 tuần',
      'avatar' => NULL,
      'photoUrls' => 
      array (
      ),
    ),
  ),
  'team' => 
  array (
    0 => 
    array (
      'slug' => 'pham-thu-trang',
      'name' => 'Phạm Thu Trang',
      'role' => 'Giám đốc điều hành',
      'bio' => 'Hơn 15 năm dẫn dắt các đoàn khách quốc tế khắp Đông Nam Á, Trang tin rằng mỗi hành trình phải kể một câu chuyện riêng...',
      'phone' => '+84 24 3999 8888',
      'email' => 'trang.pham@vitravel.dev',
      'area' => 'Hà Nội, Việt Nam',
      'years_experience' => 15,
      'languages' => 
      array (
        0 => 'Tiếng Việt',
        1 => 'English',
        2 => 'Français',
      ),
      'stat_clients' => 3200,
      'stat_tours' => 480,
      'stat_awards' => 6,
      'is_verified' => true,
      'bio_html' => '<p>Hơn 15 năm dẫn dắt các đoàn khách quốc tế khắp Đông Nam Á, Phạm Thu Trang tin rằng mỗi hành trình phải kể một câu chuyện riêng — không phải bản sao của lịch trình có sẵn.</p><p>Với bề dày kinh nghiệm điều hành và thiết kế tour cao cấp, Trang xây dựng ViTravel như một đội ngũ bản địa đồng hành sát sao từ lúc lên ý tưởng đến khi khách về nhà.</p>',
      'bio_html_en' => '<p>With over 15 years guiding international groups across Southeast Asia, Thu Trang believes every journey should tell its own story.</p><p>She built ViTravel as a local expert team that stays close from the first idea to the moment guests return home.</p>',
      'name_en' => 'Pham Thu Trang',
      'role_en' => 'Chief Executive Officer',
      'short_bio_en' => 'Over 15 years leading international groups across Southeast Asia — every journey must tell its own story.',
      'achievements' => 
      array (
        0 => 'Giải Travelers\' Choice TripAdvisor 3 năm liên tiếp (cùng đội ngũ ViTravel)',
        1 => 'Thiết kế hơn 200 hành trình riêng cho khách châu Âu & Úc',
        2 => 'Diễn giả khách mời tại diễn đàn du lịch bền vững Hà Nội 2024',
      ),
      'skills' => 
      array (
        0 => 
        array (
          'skill' => 'Thiết kế tour cao cấp',
          'percent' => 95,
        ),
        1 => 
        array (
          'skill' => 'Quản trị trải nghiệm khách',
          'percent' => 92,
        ),
        2 => 
        array (
          'skill' => 'Đàm phán đối tác địa phương',
          'percent' => 90,
        ),
        3 => 
        array (
          'skill' => 'Du lịch bền vững',
          'percent' => 88,
        ),
      ),
      'experiences' => 
      array (
        0 => 
        array (
          'title' => 'Giám đốc điều hành',
          'company' => 'ViTravel',
          'items' => 
          array (
            0 => 'Điều hành chiến lược sản phẩm tour & du thuyền Đông Nam Á',
            1 => 'Xây dựng tiêu chuẩn dịch vụ và quy trình chăm sóc khách',
          ),
        ),
        1 => 
        array (
          'title' => 'Trưởng phòng sản phẩm',
          'company' => 'Đại lý du lịch inbound',
          'items' => 
          array (
            0 => 'Phát triển các tuyến xuyên Việt và Campuchia cho thị trường châu Âu',
          ),
        ),
      ),
      'degrees' => 
      array (
        0 => 
        array (
          'title' => 'Cử nhân Quản trị Du lịch',
          'school' => 'Đại học Khoa học Xã hội & Nhân văn',
          'items' => 
          array (
            0 => 'Chuyên ngành Lữ hành quốc tế',
          ),
        ),
        1 => 
        array (
          'title' => 'Chứng chỉ hướng dẫn viên quốc tế',
          'school' => 'Tổng cục Du lịch Việt Nam',
          'items' => 
          array (
          ),
        ),
      ),
    ),
    1 => 
    array (
      'slug' => 'do-viet-cuong',
      'name' => 'Đỗ Việt Cường',
      'role' => 'Trưởng phòng thiết kế tour',
      'bio' => 'Cường đã đặt chân tới 63 tỉnh thành và tự tay vẽ từng lịch trình để mỗi ngày của khách đều có một điểm chạm đáng nhớ...',
      'phone' => '+84 24 3999 8812',
      'email' => 'cuong.do@vitravel.dev',
      'area' => 'Hà Nội & toàn quốc',
      'years_experience' => 12,
      'languages' => 
      array (
        0 => 'Tiếng Việt',
        1 => 'English',
      ),
      'stat_clients' => 2100,
      'stat_tours' => 650,
      'stat_awards' => 3,
      'is_verified' => true,
      'bio_html' => '<p>Đỗ Việt Cường đã đặt chân tới 63 tỉnh thành và tự tay vẽ từng lịch trình để mỗi ngày của khách đều có một điểm chạm đáng nhớ — từ quán cà phê góc phố đến bình minh trên đèo.</p><p>Anh chuyên cân bằng nhịp độ chuyến đi: vừa đủ khám phá, vừa đủ nghỉ ngơi, và luôn chừa chỗ cho bất ngờ đẹp.</p>',
      'bio_html_en' => '<p>Viet Cuong has traveled all 63 provinces and handcrafts each itinerary so every day has a memorable touchpoint.</p>',
      'name_en' => 'Do Viet Cuong',
      'role_en' => 'Head of Tour Design',
      'short_bio_en' => 'Has set foot in all 63 provinces — crafting itineraries with a memorable touch every day.',
      'achievements' => 
      array (
        0 => 'Thiết kế tuyến xuyên Việt 21 ngày được khách Ý bình chọn cao nhất 2025',
        1 => 'Khảo sát thực địa hơn 120 điểm đến phụ tại miền núi phía Bắc',
      ),
      'skills' => 
      array (
        0 => 
        array (
          'skill' => 'Lập lịch trình đa quốc gia',
          'percent' => 96,
        ),
        1 => 
        array (
          'skill' => 'Khảo sát thực địa',
          'percent' => 94,
        ),
        2 => 
        array (
          'skill' => 'Tối ưu logistics đoàn',
          'percent' => 90,
        ),
        3 => 
        array (
          'skill' => 'Kể chuyện điểm đến',
          'percent' => 85,
        ),
      ),
      'experiences' => 
      array (
        0 => 
        array (
          'title' => 'Trưởng phòng thiết kế tour',
          'company' => 'ViTravel',
          'items' => 
          array (
            0 => 'Phụ trách sản phẩm tour trọn gói 5 quốc gia Đông Nam Á',
            1 => 'Đào tạo đội tư vấn về cấu trúc lịch trình và nhịp độ chuyến đi',
          ),
        ),
      ),
      'degrees' => 
      array (
        0 => 
        array (
          'title' => 'Thạc sĩ Địa lý Du lịch',
          'school' => 'Đại học Khoa học Tự nhiên',
          'items' => 
          array (
            0 => 'Luận văn: Hành lang di sản miền núi phía Bắc',
          ),
        ),
      ),
    ),
    2 => 
    array (
      'slug' => 'le-mai-chi',
      'name' => 'Lê Mai Chi',
      'role' => 'Chuyên gia tư vấn cao cấp',
      'bio' => 'Thành thạo ba ngoại ngữ, Chi là người bạn đồng hành tin cậy của các gia đình châu Âu khi đến Việt Nam lần đầu...',
      'phone' => '+84 28 3888 9901',
      'email' => 'chi.le@vitravel.dev',
      'area' => 'TP. Hồ Chí Minh',
      'years_experience' => 10,
      'languages' => 
      array (
        0 => 'Tiếng Việt',
        1 => 'English',
        2 => 'Italiano',
        3 => 'Français',
      ),
      'stat_clients' => 1800,
      'stat_tours' => 410,
      'stat_awards' => 2,
      'is_verified' => true,
      'bio_html' => '<p>Thành thạo nhiều ngoại ngữ, Lê Mai Chi là người bạn đồng hành tin cậy của các gia đình châu Âu khi đến Việt Nam lần đầu.</p><p>Chi lắng nghe nhu cầu tinh tế — từ nhịp nghỉ của trẻ nhỏ đến sở thích ẩm thực — rồi chuyển thành lịch trình vừa vặn và ấm áp.</p>',
      'bio_html_en' => '<p>Fluent in multiple languages, Mai Chi is a trusted companion for European families visiting Vietnam for the first time.</p>',
      'name_en' => 'Le Mai Chi',
      'role_en' => 'Senior Travel Consultant',
      'short_bio_en' => 'Fluent in three languages — a trusted companion for European families visiting Vietnam.',
      'achievements' => 
      array (
        0 => 'Đồng hành hơn 400 gia đình khách châu Âu (2018–2026)',
        1 => 'Tỷ lệ giới thiệu lại (referral) trên 70% trong phân khúc gia đình',
      ),
      'skills' => 
      array (
        0 => 
        array (
          'skill' => 'Tư vấn gia đình & đa thế hệ',
          'percent' => 97,
        ),
        1 => 
        array (
          'skill' => 'Giao tiếp đa ngôn ngữ',
          'percent' => 95,
        ),
        2 => 
        array (
          'skill' => 'Thiết kế tour riêng',
          'percent' => 90,
        ),
        3 => 
        array (
          'skill' => 'Chăm sóc khách VIP',
          'percent' => 88,
        ),
      ),
      'experiences' => 
      array (
        0 => 
        array (
          'title' => 'Chuyên gia tư vấn cao cấp',
          'company' => 'ViTravel',
          'items' => 
          array (
            0 => 'Phụ trách thị trường Ý, Pháp và khách nói tiếng Anh',
            1 => 'Thiết kế tour riêng theo sở thích ẩm thực & nhịp nghỉ gia đình',
          ),
        ),
      ),
      'degrees' => 
      array (
        0 => 
        array (
          'title' => 'Cử nhân Ngôn ngữ Anh',
          'school' => 'Đại học Sư phạm TP.HCM',
          'items' => 
          array (
            0 => 'Chứng chỉ tiếng Ý B2',
          ),
        ),
      ),
    ),
    3 => 
    array (
      'slug' => 'hoang-anh-tuan',
      'name' => 'Hoàng Anh Tuấn',
      'role' => 'Điều hành tuyến miền Bắc',
      'bio' => 'Sinh ra ở Lào Cai, Tuấn thuộc từng khúc cua trên đèo Ô Quy Hồ và biết chính xác bản nào có mùa lúa đẹp nhất...',
      'phone' => '+84 214 3888 112',
      'email' => 'tuan.hoang@vitravel.dev',
      'area' => 'Lào Cai — Hà Giang — Sa Pa',
      'years_experience' => 14,
      'languages' => 
      array (
        0 => 'Tiếng Việt',
        1 => 'English',
        2 => 'H\'Mông (cơ bản)',
      ),
      'stat_clients' => 2500,
      'stat_tours' => 720,
      'stat_awards' => 4,
      'is_verified' => true,
      'bio_html' => '<p>Sinh ra ở Lào Cai, Hoàng Anh Tuấn thuộc từng khúc cua trên đèo Ô Quy Hồ và biết chính xác bản nào có mùa lúa đẹp nhất trong năm.</p><p>Tuấn điều hành các đoàn trekking và tour văn hóa miền núi với tiêu chí an toàn trước, trải nghiệm sâu sau — luôn tôn trọng cộng đồng địa phương.</p>',
      'bio_html_en' => '<p>Born in Lao Cai, Anh Tuan knows every bend of O Quy Ho Pass and which village has the best rice season.</p>',
      'name_en' => 'Hoang Anh Tuan',
      'role_en' => 'Northern Routes Operations',
      'short_bio_en' => 'Born in Lao Cai — knows every bend of O Quy Ho Pass and the best rice-season villages.',
      'achievements' => 
      array (
        0 => 'Hơn 700 đoàn trekking / văn hóa miền Bắc an toàn không sự cố lớn',
        1 => 'Đối tác lâu năm với cộng đồng bản ở Sa Pa, Hà Giang',
      ),
      'skills' => 
      array (
        0 => 
        array (
          'skill' => 'Trekking & an toàn núi',
          'percent' => 98,
        ),
        1 => 
        array (
          'skill' => 'Điều hành đoàn thực địa',
          'percent' => 95,
        ),
        2 => 
        array (
          'skill' => 'Hiểu biết văn hóa dân tộc',
          'percent' => 92,
        ),
        3 => 
        array (
          'skill' => 'Logistics miền núi',
          'percent' => 90,
        ),
      ),
      'experiences' => 
      array (
        0 => 
        array (
          'title' => 'Điều hành tuyến miền Bắc',
          'company' => 'ViTravel',
          'items' => 
          array (
            0 => 'Phụ trách Sa Pa, Hà Giang, Cao Bằng và các tuyến kết hợp',
            1 => 'Huấn luyện hướng dẫn viên địa phương về tiêu chuẩn an toàn',
          ),
        ),
        1 => 
        array (
          'title' => 'Hướng dẫn viên quốc tế',
          'company' => 'Độc lập / đối tác inbound',
          'items' => 
          array (
            0 => 'Dẫn đoàn trekking Fansipan và vòng cung Đông Bắc',
          ),
        ),
      ),
      'degrees' => 
      array (
        0 => 
        array (
          'title' => 'Chứng chỉ hướng dẫn viên quốc tế',
          'school' => 'Sở Du lịch Lào Cai',
          'items' => 
          array (
            0 => 'Chuyên tuyến trekking & văn hóa dân tộc',
          ),
        ),
      ),
    ),
  ),
  'videos' => 
  array (
    0 => 
    array (
      'title' => 'Hành trình xuyên Việt 14 ngày cùng gia đình chị Sarah',
      'description' => 'Những khoảnh khắc chân thật trên cung đường dài.',
      'date' => '05/07/2026',
      'duration' => '12:40',
      'tag' => 'Xuyên Việt',
      'image' => 'https://i.ytimg.com/vi/LXb3EKWsInQ/hqdefault.jpg',
      'imageSrcset' => NULL,
      'embedUrl' => 'https://www.youtube.com/embed/LXb3EKWsInQ?autoplay=1&rel=0&modestbranding=1&playsinline=1',
      'provider' => 'youtube',
      'youtubeId' => 'LXb3EKWsInQ',
    ),
    1 => 
    array (
      'title' => 'Một đêm trên du thuyền vịnh Lan Hạ',
      'description' => 'Bình minh trên vịnh — góc nhìn từ boong tàu.',
      'date' => '21/06/2026',
      'duration' => '08:15',
      'tag' => 'Vịnh Lan Hạ',
      'image' => 'https://i.ytimg.com/vi/sNPnbDn9b4k/hqdefault.jpg',
      'imageSrcset' => NULL,
      'embedUrl' => 'https://www.youtube.com/embed/sNPnbDn9b4k?autoplay=1&rel=0&modestbranding=1&playsinline=1',
      'provider' => 'youtube',
      'youtubeId' => 'sNPnbDn9b4k',
    ),
    2 => 
    array (
      'title' => 'Trekking mùa lúa chín Sa Pa — nhật ký bằng hình',
      'description' => 'Leo núi, bản làng và mùa vàng.',
      'date' => '02/06/2026',
      'duration' => '10:02',
      'tag' => 'Sa Pa',
      'image' => 'https://i.ytimg.com/vi/C0DPdy98e4c/hqdefault.jpg',
      'imageSrcset' => NULL,
      'embedUrl' => 'https://www.youtube.com/embed/C0DPdy98e4c?autoplay=1&rel=0&modestbranding=1&playsinline=1',
      'provider' => 'youtube',
      'youtubeId' => 'C0DPdy98e4c',
    ),
    3 => 
    array (
      'title' => 'Bình minh Angkor Wat qua ống kính khách hàng',
      'description' => 'Khoảnh khắc thiêng liêng trước đền tháp.',
      'date' => '18/05/2026',
      'duration' => '06:47',
      'tag' => 'Angkor',
      'image' => 'https://i.ytimg.com/vi/ScMzIvxBSi4/hqdefault.jpg',
      'imageSrcset' => NULL,
      'embedUrl' => 'https://www.youtube.com/embed/ScMzIvxBSi4?autoplay=1&rel=0&modestbranding=1&playsinline=1',
      'provider' => 'youtube',
      'youtubeId' => 'ScMzIvxBSi4',
    ),
  ),
  'gallery_albums' => 
  array (
    0 => 
    array (
      'title' => 'Gia đình Mitchell — Việt Nam & Campuchia 15 ngày',
      'photos' => 24,
      'date' => '07/2026',
    ),
    1 => 
    array (
      'title' => 'Đoàn khách Ý — Xuyên Việt 3 tuần',
      'photos' => 36,
      'date' => '06/2026',
    ),
    2 => 
    array (
      'title' => 'Trăng mật Tú & Ngân — Phú Quốc',
      'photos' => 18,
      'date' => '06/2026',
    ),
    3 => 
    array (
      'title' => 'Nhóm trekking Sa Pa mùa lúa',
      'photos' => 29,
      'date' => '05/2026',
    ),
    4 => 
    array (
      'title' => 'Du thuyền Hạ Long — kỷ niệm 20 năm ngày cưới',
      'photos' => 15,
      'date' => '04/2026',
    ),
    5 => 
    array (
      'title' => 'Đoàn khách Pháp — Mekong hai quốc gia',
      'photos' => 31,
      'date' => '03/2026',
    ),
  ),
  'usps' => 
  array (
    0 => 
    array (
      'icon' => 'expert',
      'sort' => 0,
      'vi' => 
      array (
        'title' => 'trải nghiệm bản địa',
        'description' => 'Hành trình do chuyên gia địa phương thiết kế, chọn đúng mùa đẹp, tuyến điểm hay và trải nghiệm văn hoá chân thực.',
      ),
      'en' => 
      array (
        'title' => 'local-led experiences',
        'description' => 'Curated by local experts who pick the best seasons, routes, and truly authentic cultural moments.',
      ),
    ),
    1 => 
    array (
      'icon' => 'refund',
      'sort' => 1,
      'vi' => 
      array (
        'title' => 'giá rõ ràng, minh bạch',
        'description' => 'Báo giá trọn gói, không chi phí ẩn. Chính sách huỷ linh hoạt và hoàn tiền rõ ràng ngay từ đầu.',
      ),
      'en' => 
      array (
        'title' => 'clear, transparent pricing',
        'description' => 'All-in pricing with no hidden fees. Flexible cancellation and clear refund terms from the start.',
      ),
    ),
    2 => 
    array (
      'icon' => 'value',
      'sort' => 2,
      'vi' => 
      array (
        'title' => 'giá trị xứng đáng',
        'description' => 'Dịch vụ chọn lọc chất lượng cao, tối ưu chi phí để bạn nhận được trải nghiệm tốt nhất trong ngân sách.',
      ),
      'en' => 
      array (
        'title' => 'best value for your trip',
        'description' => 'Carefully selected quality services to give you the best travel experience within your budget.',
      ),
    ),
    3 => 
    array (
      'icon' => 'support',
      'sort' => 3,
      'vi' => 
      array (
        'title' => 'hỗ trợ xuyên suốt',
        'description' => 'Đội ngũ đồng hành trước, trong và sau chuyến đi, hỗ trợ nhanh chóng để hành trình luôn suôn sẻ.',
      ),
      'en' => 
      array (
        'title' => 'seamless travel support',
        'description' => 'Dedicated support before, during, and after your trip, ensuring everything runs smoothly.',
      ),
    ),
  ),
  'offices' => 
  array (
    0 => 
    array (
      'city' => 'Hà Nội, Việt Nam',
      'address' => 'Tầng 5, 88 Xã Đàn, Đống Đa',
      'phone' => '+84 24 3999 8888',
    ),
    1 => 
    array (
      'city' => 'TP. Hồ Chí Minh, Việt Nam',
      'address' => '125 Nguyễn Huệ, Quận 1',
      'phone' => '+84 28 3888 9999',
    ),
    2 => 
    array (
      'city' => 'Siem Reap, Campuchia',
      'address' => 'Sivutha Blvd, Svay Dangkum',
      'phone' => '+855 63 96 8888',
    ),
  ),
  'values' => 
  array (
    0 => 
    array (
      'vi' => 
      array (
        'name' => 'Tận tâm',
        'desc' => 'Mỗi chuyến đi được chăm chút như dành cho người thân',
      ),
      'en' => 
      array (
        'name' => 'Dedication',
        'desc' => 'Every trip is crafted with the care we give our own family',
      ),
    ),
    1 => 
    array (
      'vi' => 
      array (
        'name' => 'Thấu cảm',
        'desc' => 'Lắng nghe để hiểu điều bạn thực sự mong muốn',
      ),
      'en' => 
      array (
        'name' => 'Empathy',
        'desc' => 'We listen to understand what you truly want',
      ),
    ),
    2 => 
    array (
      'vi' => 
      array (
        'name' => 'Chân thành',
        'desc' => 'Tư vấn trung thực, giá cả minh bạch',
      ),
      'en' => 
      array (
        'name' => 'Sincerity',
        'desc' => 'Honest advice and transparent pricing',
      ),
    ),
    3 => 
    array (
      'vi' => 
      array (
        'name' => 'Trách nhiệm',
        'desc' => 'Du lịch bền vững, tôn trọng cộng đồng bản địa',
      ),
      'en' => 
      array (
        'name' => 'Responsibility',
        'desc' => 'Sustainable travel that respects local communities',
      ),
    ),
  ),
  'value_definitions' => 
  array (
    0 => 
    array (
      'vi' => 
      array (
        'name' => 'Tận tâm',
        'desc' => 'Mỗi chuyến đi được chăm chút như dành cho người thân',
      ),
      'en' => 
      array (
        'name' => 'Dedication',
        'desc' => 'Every trip is crafted with the care we give our own family',
      ),
    ),
    1 => 
    array (
      'vi' => 
      array (
        'name' => 'Thấu cảm',
        'desc' => 'Lắng nghe để hiểu điều bạn thực sự mong muốn',
      ),
      'en' => 
      array (
        'name' => 'Empathy',
        'desc' => 'We listen to understand what you truly want',
      ),
    ),
    2 => 
    array (
      'vi' => 
      array (
        'name' => 'Chân thành',
        'desc' => 'Tư vấn trung thực, giá cả minh bạch',
      ),
      'en' => 
      array (
        'name' => 'Sincerity',
        'desc' => 'Honest advice and transparent pricing',
      ),
    ),
    3 => 
    array (
      'vi' => 
      array (
        'name' => 'Trách nhiệm',
        'desc' => 'Du lịch bền vững, tôn trọng cộng đồng bản địa',
      ),
      'en' => 
      array (
        'name' => 'Responsibility',
        'desc' => 'Sustainable travel that respects local communities',
      ),
    ),
  ),
  'reasons' => 
  array (
    0 => 
    array (
      'vi' => 
      array (
        'title' => 'Chuyên gia bản địa thiết kế tour riêng',
        'desc' => 'Đội ngũ sinh ra và lớn lên tại điểm đến, hiểu từng cung đường và mùa đẹp nhất.',
      ),
      'en' => 
      array (
        'title' => 'Local experts design private journeys',
        'desc' => 'Our team grew up at the destinations — we know every road and the best season to go.',
      ),
    ),
    1 => 
    array (
      'vi' => 
      array (
        'title' => 'Cam kết hoàn tiền rõ ràng',
        'desc' => 'Chính sách huỷ/hoàn minh bạch, được ghi rõ trong hợp đồng trước khi thanh toán.',
      ),
      'en' => 
      array (
        'title' => 'Clear refund commitment',
        'desc' => 'Transparent cancellation and refund terms written into the contract before payment.',
      ),
    ),
    2 => 
    array (
      'vi' => 
      array (
        'title' => 'Giá trị vượt trội trên từng đồng chi phí',
        'desc' => 'Làm việc trực tiếp với khách sạn, nhà thuyền — không qua trung gian.',
      ),
      'en' => 
      array (
        'title' => 'Outstanding value for every dollar',
        'desc' => 'We work directly with hotels and boat owners — no middlemen.',
      ),
    ),
    3 => 
    array (
      'vi' => 
      array (
        'title' => 'Hỗ trợ 24/7 trong suốt hành trình',
        'desc' => 'Hotline và WhatsApp trực người thật, phản hồi trong vòng 15 phút.',
      ),
      'en' => 
      array (
        'title' => '24/7 support throughout your trip',
        'desc' => 'Real people on hotline and WhatsApp, responding within 15 minutes.',
      ),
    ),
    4 => 
    array (
      'vi' => 
      array (
        'title' => 'Du lịch có trách nhiệm & bền vững',
        'desc' => 'Ưu tiên homestay bản địa, hạn chế nhựa dùng một lần trên mọi tour.',
      ),
      'en' => 
      array (
        'title' => 'Responsible & sustainable travel',
        'desc' => 'We favour local homestays and minimise single-use plastic on every tour.',
      ),
    ),
  ),
  'reason_definitions' => 
  array (
    0 => 
    array (
      'vi' => 
      array (
        'title' => 'Chuyên gia bản địa thiết kế tour riêng',
        'desc' => 'Đội ngũ sinh ra và lớn lên tại điểm đến, hiểu từng cung đường và mùa đẹp nhất.',
      ),
      'en' => 
      array (
        'title' => 'Local experts design private journeys',
        'desc' => 'Our team grew up at the destinations — we know every road and the best season to go.',
      ),
    ),
    1 => 
    array (
      'vi' => 
      array (
        'title' => 'Cam kết hoàn tiền rõ ràng',
        'desc' => 'Chính sách huỷ/hoàn minh bạch, được ghi rõ trong hợp đồng trước khi thanh toán.',
      ),
      'en' => 
      array (
        'title' => 'Clear refund commitment',
        'desc' => 'Transparent cancellation and refund terms written into the contract before payment.',
      ),
    ),
    2 => 
    array (
      'vi' => 
      array (
        'title' => 'Giá trị vượt trội trên từng đồng chi phí',
        'desc' => 'Làm việc trực tiếp với khách sạn, nhà thuyền — không qua trung gian.',
      ),
      'en' => 
      array (
        'title' => 'Outstanding value for every dollar',
        'desc' => 'We work directly with hotels and boat owners — no middlemen.',
      ),
    ),
    3 => 
    array (
      'vi' => 
      array (
        'title' => 'Hỗ trợ 24/7 trong suốt hành trình',
        'desc' => 'Hotline và WhatsApp trực người thật, phản hồi trong vòng 15 phút.',
      ),
      'en' => 
      array (
        'title' => '24/7 support throughout your trip',
        'desc' => 'Real people on hotline and WhatsApp, responding within 15 minutes.',
      ),
    ),
    4 => 
    array (
      'vi' => 
      array (
        'title' => 'Du lịch có trách nhiệm & bền vững',
        'desc' => 'Ưu tiên homestay bản địa, hạn chế nhựa dùng một lần trên mọi tour.',
      ),
      'en' => 
      array (
        'title' => 'Responsible & sustainable travel',
        'desc' => 'We favour local homestays and minimise single-use plastic on every tour.',
      ),
    ),
  ),
  'reference_persons' => 
  array (
    0 => 
    array (
      'name' => 'Mr. Claude Millet',
      'country' => 'Pháp',
      'email' => 'claude@vitravel.example',
      'phone' => '+33 6 12 34 56 78',
      'skype' => 'claude.millet',
      'image' => NULL,
      'imageSrcset' => NULL,
    ),
    1 => 
    array (
      'name' => 'Ms. Emma Rossi',
      'country' => 'Ý',
      'email' => 'emma@vitravel.example',
      'phone' => '+39 320 123 4567',
      'skype' => 'emma.rossi.travel',
      'image' => NULL,
      'imageSrcset' => NULL,
    ),
    2 => 
    array (
      'name' => 'Mr. David Chen',
      'country' => 'Úc',
      'email' => 'david@vitravel.example',
      'phone' => '+61 4 1234 5678',
      'skype' => 'david.chen.au',
      'image' => NULL,
      'imageSrcset' => NULL,
    ),
  ),
  'about_page' => 
  array (
    'vi' => 
    array (
      'seo_title' => 'Về chúng tôi — ViTravel, kết nối du khách quốc tế với Việt Nam & Đông Nam Á',
      'seo_description' => 'Câu chuyện, sứ mệnh và đội ngũ ViTravel — thiết kế hành trình riêng tại Việt Nam và các điểm đến Đông Nam Á cho du khách quốc tế.',
      'page_title' => 'Về chúng tôi',
      'page_subtitle' => 'Hành trình chân thật tại Việt Nam & Đông Nam Á — thiết kế bởi người bản địa yêu nghề',
      'banner' => 
      array (
        'src' => NULL,
        'srcset' => NULL,
        'alt' => 'Ảnh banner: đội ngũ ViTravel',
      ),
      'mission' => 
      array (
        'title' => 'Sứ mệnh của chúng tôi',
        'text' => 'Mang đến những hành trình chân thật giúp du khách quốc tế chạm vào đời sống, văn hoá và thiên nhiên Việt Nam cùng Đông Nam Á — đồng thời tạo sinh kế bền vững cho cộng đồng tại mỗi điểm đến chúng tôi đi qua.',
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'vision' => 
      array (
        'title' => 'Tầm nhìn của chúng tôi',
        'text' => 'Trở thành cầu nối tin cậy giữa du khách quốc tế với Việt Nam và Đông Nam Á — nơi mỗi người rời đi với cảm giác "hài lòng hơn cả mong đợi" và mang theo một phần trái tim của vùng đất đã đi qua.',
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'sales_policy' => 
      array (
        'title' => 'Chính sách bán hàng minh bạch',
        'content' => 'Mọi báo giá của ViTravel đều liệt kê rõ từng hạng mục — không phụ phí ẩn, không "giá từ" gây hiểu lầm. Trẻ em dưới 4 tuổi được miễn phí dịch vụ mặt đất; trẻ 4–10 tuổi giảm 25% giá tour khi ngủ chung giường với bố mẹ. Chính sách huỷ/hoàn tiền được ghi rõ trong hợp đồng: miễn phí trước 30 ngày, minh bạch theo từng mốc thời gian.',
        'cta_label' => 'Hỏi thêm về chính sách',
        'cta_url' => NULL,
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'values_section' => 
      array (
        'title' => 'Cam kết với giá trị cốt lõi',
        'hub_label' => 'Giá trị cốt lõi',
        'eyebrow' => 'Điều chúng tôi tin',
        'subtitle' => 'Bốn giá trị dẫn dắt mọi lịch trình chúng tôi thiết kế tại Việt Nam và Đông Nam Á.',
      ),
      'reasons_section' => 
      array (
        'title' => 'Vì sao chọn ViTravel?',
        'eyebrow' => 'Lý do đồng hành',
        'subtitle' => 'Am hiểu điểm đến, minh bạch và luôn có người bản địa bên bạn.',
        'cta_label' => 'Bắt đầu hành trình của bạn',
        'cta_url' => NULL,
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'reference_section' => 
      array (
        'title' => 'Người đại diện của chúng tôi tại nước ngoài',
        'eyebrow' => 'Mạng lưới toàn cầu',
        'subtitle' => 'Bạn có thể trao đổi trực tiếp bằng ngôn ngữ của mình với đại diện ViTravel tại châu Âu và châu Úc.',
      ),
    ),
    'en' => 
    array (
      'seo_title' => 'About us — ViTravel, connecting international travellers with Vietnam & Southeast Asia',
      'seo_description' => 'Our story, mission and team at ViTravel — designing private journeys across Vietnam and Southeast Asia for international guests.',
      'page_title' => 'About us',
      'page_subtitle' => 'Authentic journeys in Vietnam & Southeast Asia — designed by locals who love their craft',
      'banner' => 
      array (
        'src' => NULL,
        'srcset' => NULL,
        'alt' => 'ViTravel team banner',
      ),
      'mission' => 
      array (
        'title' => 'Our mission',
        'text' => 'To deliver authentic journeys that let international travellers touch local life, culture and nature across Vietnam and Southeast Asia — while creating sustainable livelihoods for communities along every route we travel.',
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'vision' => 
      array (
        'title' => 'Our vision',
        'text' => 'To become the trusted bridge between international guests and Vietnam & Southeast Asia — where every traveller leaves feeling “more than satisfied” and carries a piece of the places they visited.',
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'sales_policy' => 
      array (
        'title' => 'Transparent sales policy',
        'content' => 'Every ViTravel quote lists each line item clearly — no hidden fees, no misleading “from” prices. Children under 4 travel free on ground services; ages 4–10 get 25% off the tour price when sharing a bed with parents. Cancellation and refund terms are written into the contract: free before 30 days, transparent by each deadline.',
        'cta_label' => 'Ask about our policy',
        'cta_url' => NULL,
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'values_section' => 
      array (
        'title' => 'Commitment to our core values',
        'hub_label' => 'Core values',
        'eyebrow' => 'What we believe',
        'subtitle' => 'Four values that guide every itinerary we design across Vietnam and Southeast Asia.',
      ),
      'reasons_section' => 
      array (
        'title' => 'Why choose ViTravel?',
        'eyebrow' => 'Why travel with us',
        'subtitle' => 'Deep destination knowledge, clear pricing, and local people by your side.',
        'cta_label' => 'Start your journey',
        'cta_url' => NULL,
        'image' => NULL,
        'imageSrcset' => NULL,
      ),
      'reference_section' => 
      array (
        'title' => 'Our representatives abroad',
        'eyebrow' => 'A global network',
        'subtitle' => 'Speak directly in your own language with ViTravel representatives in Europe and Australia.',
      ),
    ),
  ),
  'hero_pills' => 
  array (
    0 => 
    array (
      'category_slug' => 'viet-nam-3-tuan',
      'vi' => 
      array (
        'label' => 'Việt Nam 3 tuần',
      ),
      'en' => 
      array (
        'label' => 'Vietnam 3 Weeks',
      ),
      'url' => '/viet-nam/viet-nam-3-tuan',
    ),
    1 => 
    array (
      'country_slug' => 'tour-ket-hop',
      'vi' => 
      array (
        'label' => 'Tour kết hợp',
      ),
      'en' => 
      array (
        'label' => 'Combined Tours',
      ),
      'url' => '/tour-ket-hop',
    ),
  ),
  'home_sections' => 
  array (
    'company_intro' => 
    array (
      'vi' => 
      array (
        'key' => 'company_intro',
        'eyebrow' => 'Chuyên gia du lịch Việt',
        'title' => 'Hành trình chân thật, thiết kế bởi người bản địa',
        'subtitle' => NULL,
        'body' => 'ViTravel là đại lý lữ hành đặt trụ sở tại Việt Nam, kết nối du khách quốc tế với Việt Nam và Đông Nam Á. Chúng tôi không bán những tour đóng gói sẵn — mỗi hành trình đều được <strong class="font-semibold text-ink">thiết kế riêng từ trải nghiệm thật</strong> của đội ngũ chuyên gia bản địa tại từng điểm đến.',
        'metaLine' => 'Giấy phép lữ hành quốc tế số 01-2234/TCDL-GP-LHQT',
        'ctaLabel' => 'Tìm hiểu về chúng tôi',
        'ctaUrl' => '/ve-chung-toi',
        'image' => NULL,
        'imageAlt' => 'Ảnh đội ngũ ViTravel tại văn phòng',
      ),
      'en' => 
      array (
        'key' => 'company_intro',
        'eyebrow' => 'Vietnam travel experts',
        'title' => 'Authentic journeys, designed by locals',
        'subtitle' => NULL,
        'body' => 'ViTravel is a Vietnam-based travel agency connecting international guests with Vietnam and Southeast Asia. We do not sell off-the-shelf packages — every itinerary is tailored from real on-the-ground experience.',
        'metaLine' => 'International travel license No. 01-2234/TCDL-GP-LHQT',
        'ctaLabel' => 'Learn about us',
        'ctaUrl' => '/ve-chung-toi',
        'image' => NULL,
        'imageAlt' => 'ViTravel team at our office',
      ),
    ),
    'featured_tours' => 
    array (
      'vi' => 
      array (
        'key' => 'featured_tours',
        'eyebrow' => 'Được yêu thích nhất',
        'title' => 'Những tour được yêu cầu nhiều nhất',
        'subtitle' => 'Ba hành trình được khách hàng đặt và đánh giá cao nhất trong 12 tháng qua.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'featured_tours',
        'eyebrow' => 'Most popular',
        'title' => 'Our most requested tours',
        'subtitle' => 'Three itineraries our guests book and rate highest over the past 12 months.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'featured_cruises' => 
    array (
      'vi' => 
      array (
        'key' => 'featured_cruises',
        'eyebrow' => 'Hành trình biển',
        'title' => 'Trải nghiệm trên mặt nước đáng nhớ',
        'subtitle' => 'Những hải trình được yêu thích nhất — nơi việc di chuyển trở thành một phần của trải nghiệm, mở ra góc nhìn trọn vẹn về biển đảo.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'featured_cruises',
        'eyebrow' => 'Sea journeys',
        'title' => 'Memorable experiences on the water',
        'subtitle' => 'Our most loved voyages — where getting there becomes part of the experience, opening a fuller view of islands and sea.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'featured_trains' => 
    array (
      'vi' => 
      array (
        'key' => 'featured_trains',
        'eyebrow' => 'Vé tàu hỏa',
        'title' => 'Di chuyển nhanh, đặt vé linh hoạt',
        'subtitle' => 'Chọn hạng ghế hoặc giường nằm theo từng tuyến. Chủ động thời gian, dễ dàng tích hợp vào lịch trình riêng của bạn.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'featured_trains',
        'eyebrow' => 'Train tickets',
        'title' => 'Travel fast, book with flexibility',
        'subtitle' => 'Choose seat or sleeper by route. Stay in control of your schedule and fit tickets into your own itinerary.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'support_services' => 
    array (
      'vi' => 
      array (
        'key' => 'support_services',
        'eyebrow' => 'Dịch vụ bổ trợ',
        'title' => 'Chỉ chọn những gì bạn cần',
        'subtitle' => 'Lưu trú, vui chơi và các dịch vụ hỗ trợ — linh hoạt đặt riêng theo kế hoạch, tối ưu trải nghiệm du lịch trọn vẹn hơn.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'support_services',
        'eyebrow' => 'Add-on services',
        'title' => 'Choose only what you need',
        'subtitle' => 'Stays, activities, and support services — book à la carte around your plan for a more complete trip.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'destinations' => 
    array (
      'vi' => 
      array (
        'key' => 'destinations',
        'eyebrow' => 'Điểm đến Đông Nam Á',
        'title' => 'Những điểm đến được yêu thích nhất',
        'subtitle' => 'Từ Việt Nam tới Campuchia, Thái Lan, Lào và Bali — chọn nơi bạn muốn lắng nghe câu chuyện bản địa.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'destinations',
        'eyebrow' => 'Southeast Asia destinations',
        'title' => 'Our most loved destinations',
        'subtitle' => 'From Vietnam to Cambodia, Thailand, Laos and Bali — choose where you want to hear local stories.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'testimonials' => 
    array (
      'vi' => 
      array (
        'key' => 'testimonials',
        'eyebrow' => 'Khách hàng kể lại',
        'title' => 'Trải nghiệm chân thật từ khách hàng',
        'subtitle' => 'Hơn 5.000 du khách đã đồng hành cùng chúng tôi — đây là những gì họ kể lại.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => 'Xem tất cả cảm nhận',
        'ctaUrl' => '/cam-nhan-khach-hang',
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'testimonials',
        'eyebrow' => 'Guest stories',
        'title' => 'Real experiences from our travellers',
        'subtitle' => 'Over 5,000 guests have travelled with us — here is what they say.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => 'Read all reviews',
        'ctaUrl' => '/cam-nhan-khach-hang',
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'review_platforms' => 
    array (
      'vi' => 
      array (
        'key' => 'review_platforms',
        'eyebrow' => NULL,
        'title' => 'ViTravel được đánh giá cao trên',
        'subtitle' => NULL,
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'review_platforms',
        'eyebrow' => NULL,
        'title' => 'ViTravel is highly rated on',
        'subtitle' => NULL,
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'team' => 
    array (
      'vi' => 
      array (
        'key' => 'team',
        'eyebrow' => 'Con người ViTravel',
        'title' => 'Đội ngũ tận tâm của chúng tôi',
        'subtitle' => 'Những con người bản địa hiểu điểm đến hơn bất kỳ ai — và sẽ đồng hành cùng bạn từ lúc lên ý tưởng tới khi về nhà.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => 'Gặp gỡ cả đội ngũ',
        'ctaUrl' => '/doi-ngu',
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'team',
        'eyebrow' => 'The ViTravel team',
        'title' => 'Our dedicated local experts',
        'subtitle' => 'People who know the destinations better than anyone — with you from the first idea until you are home.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => 'Meet the full team',
        'ctaUrl' => '/doi-ngu',
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'videos' => 
    array (
      'vi' => 
      array (
        'key' => 'videos',
        'eyebrow' => 'Trải nghiệm thật',
        'title' => 'Hành trình qua từng thước phim đẹp',
        'subtitle' => 'Video chân thật do khách hàng và đội ngũ ViTravel ghi lại — chọn một khoảnh khắc để xem toàn màn hình.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => 'Xem tất cả video',
        'ctaUrl' => '/video-trai-nghiem',
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'videos',
        'eyebrow' => 'Real experiences',
        'title' => 'Journeys in unforgettable frames',
        'subtitle' => 'Authentic films from guests and our local team — tap any moment to watch full screen.',
        'body' => NULL,
        'metaLine' => NULL,
        'ctaLabel' => 'View all videos',
        'ctaUrl' => '/video-trai-nghiem',
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
    'quick_inquiry' => 
    array (
      'vi' => 
      array (
        'key' => 'quick_inquiry',
        'eyebrow' => 'Tư vấn miễn phí',
        'title' => 'Gửi lời nhắn cho chúng tôi',
        'subtitle' => NULL,
        'body' => 'Bạn chưa chắc nên đi đâu, đi mùa nào, ngân sách bao nhiêu? Để lại lời nhắn — chuyên gia bản địa của chúng tôi sẽ phản hồi trong vòng <strong class="font-semibold text-ink">24 giờ làm việc</strong>, hoàn toàn miễn phí.',
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
      'en' => 
      array (
        'key' => 'quick_inquiry',
        'eyebrow' => 'Free advice',
        'title' => 'Send us a message',
        'subtitle' => NULL,
        'body' => 'Not sure where to go, which season, or your budget? Leave a note — our local experts will reply within <strong class="font-semibold text-ink">1 business day</strong>, free of charge.',
        'metaLine' => NULL,
        'ctaLabel' => NULL,
        'ctaUrl' => NULL,
        'image' => NULL,
        'imageAlt' => NULL,
      ),
    ),
  ),
  'footer_columns' => 
  array (
    0 => 
    array (
      'title' => 'ViTravel',
      'links' => 
      array (
        0 => 
        array (
          'label' => 'Về chúng tôi',
          'route' => 
          array (
            0 => 'about',
          ),
        ),
        1 => 
        array (
          'label' => 'Cảm nhận khách hàng',
          'route' => 
          array (
            0 => 'reviews',
          ),
        ),
        2 => 
        array (
          'label' => 'Đội ngũ của chúng tôi',
          'route' => 
          array (
            0 => 'team',
          ),
        ),
        3 => 
        array (
          'label' => 'Thư viện khoảnh khắc',
          'route' => 
          array (
            0 => 'gallery',
          ),
        ),
        4 => 
        array (
          'label' => 'Nhận báo giá miễn phí',
          'route' => 
          array (
            0 => 'customize',
          ),
        ),
      ),
    ),
    1 => 
    array (
      'title' => 'Tour được yêu thích',
      'links' => 
      array (
        0 => 
        array (
          'label' => 'Việt Nam 10 ngày',
          'route' => 
          array (
            0 => 'tours.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'viet-nam-10-ngay-di-san-mien-bac',
            ),
          ),
        ),
        1 => 
        array (
          'label' => 'Xuyên Việt 2 tuần',
          'route' => 
          array (
            0 => 'tours.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'viet-nam-2-tuan-bac-trung-nam',
            ),
          ),
        ),
        2 => 
        array (
          'label' => 'Việt Nam & Campuchia 15 ngày',
          'route' => 
          array (
            0 => 'tours.show',
            1 => 
            array (
              'country' => 'tour-ket-hop',
              'slug' => 'viet-nam-campuchia-15-ngay',
            ),
          ),
        ),
        3 => 
        array (
          'label' => 'Việt Nam 3 tuần trọn vẹn',
          'route' => 
          array (
            0 => 'tours.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'viet-nam-3-tuan-tron-ven',
            ),
          ),
        ),
      ),
    ),
    2 => 
    array (
      'title' => 'Điểm đến nổi bật',
      'links' => 
      array (
        0 => 
        array (
          'label' => 'Vịnh Hạ Long',
          'route' => 
          array (
            0 => 'cruises.index',
            1 => 
            array (
              'type' => 'du-thuyen-ha-long',
            ),
          ),
        ),
        1 => 
        array (
          'label' => 'Sa Pa',
          'route' => 
          array (
            0 => 'tours.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'sa-pa-trekking-4-ngay',
            ),
          ),
        ),
        2 => 
        array (
          'label' => 'Hội An',
          'route' => 
          array (
            0 => 'guide.country',
            1 => 
            array (
              'country' => 'viet-nam',
            ),
          ),
        ),
        3 => 
        array (
          'label' => 'Phú Quốc',
          'route' => 
          array (
            0 => 'tours.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'phu-quoc-nghi-duong-5-ngay',
            ),
          ),
        ),
        4 => 
        array (
          'label' => 'Đồng bằng sông Cửu Long',
          'route' => 
          array (
            0 => 'cruises.index',
            1 => 
            array (
              'type' => 'du-thuyen-mekong',
            ),
          ),
        ),
      ),
    ),
    3 => 
    array (
      'title' => 'Cẩm nang du lịch',
      'links' => 
      array (
        0 => 
        array (
          'label' => 'Chi phí du lịch Việt Nam 10 ngày',
          'route' => 
          array (
            0 => 'guide.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'chi-phi-du-lich-viet-nam-10-ngay',
            ),
          ),
        ),
        1 => 
        array (
          'label' => 'Sa Pa mùa nào đẹp nhất?',
          'route' => 
          array (
            0 => 'guide.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'sa-pa-mua-nao-dep-nhat',
            ),
          ),
        ),
        2 => 
        array (
          'label' => 'Ăn gì ở Hội An trong 24 giờ',
          'route' => 
          array (
            0 => 'guide.show',
            1 => 
            array (
              'country' => 'viet-nam',
              'slug' => 'an-gi-o-hoi-an-24-gio',
            ),
          ),
        ),
        3 => 
        array (
          'label' => 'Bình minh Angkor Wat',
          'route' => 
          array (
            0 => 'guide.show',
            1 => 
            array (
              'country' => 'campuchia',
              'slug' => 'angkor-wat-kinh-nghiem-binh-minh',
            ),
          ),
        ),
      ),
    ),
  ),
  'footer_seo_links' => 
  array (
    0 => 
    array (
      'label' => 'Cẩm nang du lịch Việt Nam',
      'route' => 
      array (
        0 => 'guide.country',
        1 => 
        array (
          'country' => 'viet-nam',
        ),
      ),
    ),
    1 => 
    array (
      'label' => 'Cẩm nang du lịch Campuchia',
      'route' => 
      array (
        0 => 'guide.country',
        1 => 
        array (
          'country' => 'campuchia',
        ),
      ),
    ),
    2 => 
    array (
      'label' => 'Cẩm nang du lịch Lào',
      'route' => 
      array (
        0 => 'guide.country',
        1 => 
        array (
          'country' => 'lao',
        ),
      ),
    ),
    3 => 
    array (
      'label' => 'Tour Việt Nam trọn gói',
      'route' => 
      array (
        0 => 'tours.index',
        1 => 
        array (
          'country' => 'viet-nam',
        ),
      ),
    ),
    4 => 
    array (
      'label' => 'Du thuyền Hạ Long',
      'route' => 
      array (
        0 => 'cruises.index',
        1 => 
        array (
          'type' => 'du-thuyen-ha-long',
        ),
      ),
    ),
    5 => 
    array (
      'label' => 'Du thuyền Mekong',
      'route' => 
      array (
        0 => 'cruises.index',
        1 => 
        array (
          'type' => 'du-thuyen-mekong',
        ),
      ),
    ),
    6 => 
    array (
      'label' => 'Thiết kế tour riêng',
      'route' => 
      array (
        0 => 'customize',
      ),
    ),
    7 => 
    array (
      'label' => 'Video trải nghiệm',
      'route' => 
      array (
        0 => 'videos',
      ),
    ),
  ),
  /* ── Taxonomy tour — NGOẠI LỆ đa quốc gia (README §3) ───────────────────────
   | vitravel không phải hub một điểm đến, nên KHÔNG áp quy tắc "cấm type=duration".
   | Ở đây `countries` = quốc gia (Việt Nam, Campuchia, Bali, Thái Lan, Lào, Tour kết hợp),
   | không phải zone trong một đảo/tỉnh. Vì vậy:
   |
   | type=duration  → GIỮ. Trang thời lượng theo từng quốc gia ("Tour Việt Nam 10 ngày",
   |                  "Tour Campuchia 7 ngày") là nhu cầu tìm kiếm chính của khách outbound
   |                  và không trùng với bất kỳ layer nào khác. minDays/maxDays lọc trong
   |                  phạm vi quốc gia của category.
   | type=region    → miền trong một quốc gia (miền Bắc / Trung / Nam) — layer GEO.
   | type=theme     → ý định chuyến đi (intent), khớp `travel_styles`: di sản, nghỉ dưỡng
   |                  biển, gia đình, trăng mật, trekking & thiên nhiên.
   | type=package   → combo xuyên biên giới Đông Dương dưới country `tour-ket-hop`.
   |
   | KHÔNG chuyển duration → theme trên profile này (khác các hub phuquoc / phuquy / …).
   | Quan hệ nhiều–nhiều: một tour gắn đồng thời duration + region + theme qua
   | `packageSlugs[]`; tour xuyên quốc gia dùng `countrySlugs[]` để hiện ở nhiều nước.
   */
  'tour_categories' => 
  array (
    0 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'viet-nam-10-ngay',
      'type' => 'duration',
      'sort' => 0,
      'minDays' => 9,
      'maxDays' => 11,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-10-ngay-di-san-mien-bac',
      ),
      'name' => 
      array (
        'vi' => 'Tour Việt Nam 10 ngày',
        'en' => 'Vietnam 10 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Lựa chọn phổ biến nhất cho lần đầu khám phá Việt Nam — đủ thời gian đi Hà Nội, Hạ Long và Sa Pa.',
        'en' => 'The most popular choice for first-time visitors — enough time for Hanoi, Halong Bay and Sapa.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Việt Nam 10 ngày là lịch trình lý tưởng để cảm nhận miền Bắc: di sản, ẩm thực và cảnh quan thiên nhiên trong một hành trình cân bằng.',
        'en' => 'A 10-day Vietnam tour is the ideal itinerary to experience the north: heritage, cuisine and nature in one balanced journey.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Tour 10 ngày Việt Nam đi được những đâu?',
          'a' => 'Thường gồm Hà Nội, Ninh Bình, vịnh Hạ Long, Sa Pa hoặc Mai Châu — có thể tùy chỉnh thêm Hội An nếu bay nội địa.',
        ),
        1 => 
        array (
          'q' => '10 ngày có đủ cho gia đình có trẻ nhỏ?',
          'a' => 'Có. Lịch trình có ngày nghỉ xen kẽ, trekking Sa Pa có phương án đi xe thay thế.',
        ),
      ),
    ),
    1 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'viet-nam-2-tuan',
      'type' => 'duration',
      'sort' => 1,
      'minDays' => 12,
      'maxDays' => 16,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-2-tuan-bac-trung-nam',
      ),
      'name' => 
      array (
        'vi' => 'Tour Việt Nam 2 tuần',
        'en' => 'Vietnam 2 Weeks Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Xuyên Việt Bắc – Trung – Nam trong 14 ngày, phù hợp ai muốn thấy trọn vẹn ba miền.',
        'en' => 'Cross Vietnam north to south in 14 days — ideal for seeing all three regions.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Việt Nam 2 tuần kết nối Hà Nội, Huế, Hội An và TP. Hồ Chí Minh — hành trình kinh điển được đặt nhiều nhất.',
        'en' => 'A two-week Vietnam tour links Hanoi, Hue, Hoi An and Ho Chi Minh City — our classic best-selling route.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Tour 2 tuần có mấy chặng bay nội địa?',
          'a' => 'Thường 1–2 chặng (Hà Nội–Huế/Đà Nẵng và Đà Nẵng–TP.HCM), đã bao gồm trong giá tour trọn gói.',
        ),
      ),
    ),
    2 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'viet-nam-15-ngay',
      'type' => 'duration',
      'sort' => 2,
      'minDays' => 14,
      'maxDays' => 16,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-2-tuan-bac-trung-nam',
      ),
      'name' => 
      array (
        'vi' => 'Tour Việt Nam 15 ngày',
        'en' => 'Vietnam 15 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Thêm thời gian cho miền Trung và Đồng bằng sông Cửu Long so với lịch trình 10 ngày.',
        'en' => 'Extra time for central Vietnam and the Mekong Delta compared to a 10-day plan.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Việt Nam 15 ngày cho phép đi chậm hơn, ở lâu hơn ở Hội An và khám phá sâu miền Tây.',
        'en' => 'A 15-day Vietnam tour lets you travel slower, stay longer in Hoi An and explore the Mekong in depth.',
      ),
      'faqs' => 
      array (
      ),
    ),
    3 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'viet-nam-3-tuan',
      'type' => 'duration',
      'sort' => 3,
      'minDays' => 17,
      'maxDays' => 25,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-3-tuan-tron-ven',
      ),
      'name' => 
      array (
        'vi' => 'Tour Việt Nam 3 tuần',
        'en' => 'Vietnam 3 Weeks Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Hành trình trọn vẹn nhất: Hà Giang, cố đô Huế, Đà Lạt và mũi Cà Mau.',
        'en' => 'The most complete journey: Ha Giang, imperial Hue, Da Lat and Ca Mau cape.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Việt Nam 3 tuần dành cho du khách muốn trải nghiệm sâu từng vùng miền mà không vội vàng.',
        'en' => 'A 3-week Vietnam tour is for travellers who want an in-depth, unhurried experience of every region.',
      ),
      'faqs' => 
      array (
      ),
    ),
    4 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'duoi-7-ngay',
      'type' => 'duration',
      'sort' => 4,
      'minDays' => 1,
      'maxDays' => 8,
      'packageSlugs' => 
      array (
        0 => 'sa-pa-trekking-4-ngay',
        1 => 'phu-quoc-nghi-duong-5-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour Việt Nam dưới 7 ngày',
        'en' => 'Vietnam Short Tours (under 7 days)',
      ),
      'subtitle' => 
      array (
        'vi' => 'Tour ngắn ngày: Sa Pa trekking, Phú Quốc nghỉ dưỡng, Hạ Long 2N1D.',
        'en' => 'Short breaks: Sapa trekking, Phu Quoc beach, Halong 2D1N.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Các tour Việt Nam dưới 7 ngày phù hợp nghỉ phép ngắn hoặc kết hợp công tác.',
        'en' => 'Vietnam tours under 7 days suit short holidays or business-trip extensions.',
      ),
      'faqs' => 
      array (
      ),
    ),
    5 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'mien-bac',
      'type' => 'region',
      'sort' => 10,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-10-ngay-di-san-mien-bac',
        1 => 'sa-pa-trekking-4-ngay',
        2 => 'viet-nam-2-tuan-bac-trung-nam',
        3 => 'viet-nam-3-tuan-tron-ven',
        4 => 'du-thuyen-ha-long-2-ngay',
        5 => 'du-thuyen-lan-ha-3-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour miền Bắc',
        'en' => 'Northern Vietnam Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Hà Nội, Hạ Long, Sa Pa, Ninh Bình và các vùng cao nguyên phía Bắc.',
        'en' => 'Hanoi, Halong Bay, Sapa, Ninh Binh and the northern highlands.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Miền Bắc Việt Nam nổi bật với di sản thiên nhiên Hạ Long, văn hoá bản địa Tây Bắc và ẩm thực phố cổ.',
        'en' => 'Northern Vietnam is known for Halong Bay, northwest ethnic culture and Hanoi street food.',
      ),
      'faqs' => 
      array (
      ),
    ),
    6 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'mien-trung',
      'type' => 'region',
      'sort' => 11,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-2-tuan-bac-trung-nam',
        1 => 'viet-nam-3-tuan-tron-ven',
      ),
      'name' => 
      array (
        'vi' => 'Tour miền Trung',
        'en' => 'Central Vietnam Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Huế, Đà Nẵng, Hội An và di sản miền Trung.',
        'en' => 'Hue, Da Nang, Hoi An and central heritage sites.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Miền Trung mang đến cố đô Huế, phố cổ Hội An và bãi biển Mỹ Khê — trái tim di sản Việt Nam.',
        'en' => 'Central Vietnam offers imperial Hue, ancient Hoi An and My Khe beach — the heart of Vietnamese heritage.',
      ),
      'faqs' => 
      array (
      ),
    ),
    7 => 
    array (
      'countrySlug' => 'campuchia',
      'slug' => 'campuchia-7-ngay',
      'type' => 'duration',
      'sort' => 0,
      'minDays' => 5,
      'maxDays' => 9,
      'name' => 
      array (
        'vi' => 'Tour Campuchia 7 ngày',
        'en' => 'Cambodia 7 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Siem Reap & Angkor trong một tuần — lịch trình gọn cho người bận rộn.',
        'en' => 'Siem Reap & Angkor in one week — a compact itinerary for busy travellers.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Campuchia 7 ngày tập trung vào quần thể Angkor và làng nổi Tonlé Sap.',
        'en' => 'A 7-day Cambodia tour focuses on the Angkor complex and Tonlé Sap floating villages.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => '7 ngày ở Campuchia có cần visa không?',
          'a' => 'Khách Việt Nam được miễn visa. Khách quốc tịch khác có thể làm e-visa online — chúng tôi hỗ trợ trọn gói.',
        ),
      ),
    ),
    8 => 
    array (
      'countrySlug' => 'campuchia',
      'slug' => 'campuchia-10-ngay',
      'type' => 'duration',
      'sort' => 1,
      'minDays' => 9,
      'maxDays' => 14,
      'name' => 
      array (
        'vi' => 'Tour Campuchia 10 ngày',
        'en' => 'Cambodia 10 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Angkor, Phnom Penh và biển hồ Sihanoukville hoặc Kampot.',
        'en' => 'Angkor, Phnom Penh and the coast at Sihanoukville or Kampot.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Campuchia 10 ngày kết hợp di sản Khmer và nhịp sống thủ đô Phnom Penh.',
        'en' => 'A 10-day Cambodia tour combines Khmer heritage with the rhythm of capital Phnom Penh.',
      ),
      'faqs' => 
      array (
      ),
    ),
    9 => 
    array (
      'countrySlug' => 'campuchia',
      'slug' => 'di-san-angkor',
      'type' => 'theme',
      'sort' => 2,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-campuchia-15-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour di sản Angkor',
        'en' => 'Angkor Heritage Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Chuyên sâu đền tháp Angkor Wat, Bayon, Ta Prohm và Banteay Srei.',
        'en' => 'In-depth temples: Angkor Wat, Bayon, Ta Prohm and Banteay Srei.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Các tour di sản Angkor được thiết kế cho người yêu lịch sử và nhiếp ảnh — bình minh tại Angkor Wat là điểm nhấn.',
        'en' => 'Angkor heritage tours are designed for history and photography lovers — sunrise at Angkor Wat is the highlight.',
      ),
      'faqs' => 
      array (
      ),
    ),
    10 => 
    array (
      'countrySlug' => 'bali',
      'slug' => 'bali-7-ngay',
      'type' => 'duration',
      'sort' => 0,
      'minDays' => 5,
      'maxDays' => 9,
      'name' => 
      array (
        'vi' => 'Tour Bali 7 ngày',
        'en' => 'Bali 7 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Ubud, đền Tanah Lot và bãi biển Seminyak trong một tuần.',
        'en' => 'Ubud, Tanah Lot temple and Seminyak beach in one week.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Bali 7 ngày cân bằng giữa văn hoá đền chùa và thời gian thư giãn bên biển.',
        'en' => 'A 7-day Bali tour balances temple culture with beach relaxation.',
      ),
      'faqs' => 
      array (
      ),
      'packageSlugs' => 
      array (
        0 => 'bali-7-ngay-ubud-bien',
      ),
    ),
    11 => 
    array (
      'countrySlug' => 'bali',
      'slug' => 'bali-10-ngay',
      'type' => 'duration',
      'sort' => 1,
      'minDays' => 9,
      'maxDays' => 14,
      'name' => 
      array (
        'vi' => 'Tour Bali 10 ngày',
        'en' => 'Bali 10 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Khám phá Ubud, Nusa Penida và các resort biển phía nam.',
        'en' => 'Explore Ubud, Nusa Penida and southern beach resorts.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Bali 10 ngày cho phép thêm ngày nghỉ resort và chuyến đi Nusa Penida trong ngày.',
        'en' => 'A 10-day Bali tour adds resort time and a Nusa Penida day trip.',
      ),
      'faqs' => 
      array (
      ),
    ),
    12 => 
    array (
      'countrySlug' => 'bali',
      'slug' => 'nghi-duong-bali',
      'type' => 'theme',
      'sort' => 2,
      'packageSlugs' => 
      array (
        0 => 'bali-7-ngay-ubud-bien',
      ),
      'name' => 
      array (
        'vi' => 'Tour nghỉ dưỡng Bali',
        'en' => 'Bali Beach & Wellness Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Resort 5 sao, spa và bãi biển riêng tư — lý tưởng trăng mật.',
        'en' => '5-star resorts, spa and private beaches — ideal for honeymoons.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Các tour nghỉ dưỡng Bali kết hợp villa hướng biển, yoga và ẩm thực healthy tại Ubud.',
        'en' => 'Bali wellness tours combine ocean-view villas, yoga and healthy cuisine in Ubud.',
      ),
      'faqs' => 
      array (
      ),
    ),
    13 => 
    array (
      'countrySlug' => 'thai-lan',
      'slug' => 'thai-lan-7-ngay',
      'type' => 'duration',
      'sort' => 0,
      'minDays' => 5,
      'maxDays' => 9,
      'name' => 
      array (
        'vi' => 'Tour Thái Lan 7 ngày',
        'en' => 'Thailand 7 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Bangkok, Ayutthaya và một điểm biển (Phuket hoặc Krabi).',
        'en' => 'Bangkok, Ayutthaya and a beach stop (Phuket or Krabi).',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Thái Lan 7 ngày là lựa chọn phổ biến kết hợp chùa vàng Bangkok với biển đảo phía nam.',
        'en' => 'A 7-day Thailand tour is the popular mix of Bangkok temples and southern islands.',
      ),
      'faqs' => 
      array (
      ),
    ),
    14 => 
    array (
      'countrySlug' => 'thai-lan',
      'slug' => 'thai-lan-10-ngay',
      'type' => 'duration',
      'sort' => 1,
      'minDays' => 9,
      'maxDays' => 14,
      'packageSlugs' => 
      array (
        0 => 'thai-lan-10-ngay-bac-trung-nam',
      ),
      'name' => 
      array (
        'vi' => 'Tour Thái Lan 10 ngày',
        'en' => 'Thailand 10 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Bắc – Trung – Nam: Chiang Mai, Bangkok và biển phía nam.',
        'en' => 'North to south: Chiang Mai, Bangkok and southern beaches.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Thái Lan 10 ngày khám phá cả văn hoá Lanna ở Chiang Mai lẫn sự sôi động của Bangkok.',
        'en' => 'A 10-day Thailand tour covers Lanna culture in Chiang Mai and vibrant Bangkok.',
      ),
      'faqs' => 
      array (
      ),
    ),
    15 => 
    array (
      'countrySlug' => 'lao',
      'slug' => 'lao-7-ngay',
      'type' => 'duration',
      'sort' => 0,
      'minDays' => 5,
      'maxDays' => 9,
      'name' => 
      array (
        'vi' => 'Tour Lào 7 ngày',
        'en' => 'Laos 7 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Luang Prabang, Pak Ou và thác Kuang Si — nhịp sống chậm bên Mekong.',
        'en' => 'Luang Prabang, Pak Ou caves and Kuang Si falls — slow life on the Mekong.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Lào 7 ngày tập trung vào Luang Prabang — di sản UNESCO và chợ đêm ven sông.',
        'en' => 'A 7-day Laos tour focuses on UNESCO Luang Prabang and riverside night markets.',
      ),
      'faqs' => 
      array (
      ),
    ),
    16 => 
    array (
      'countrySlug' => 'lao',
      'slug' => 'lao-10-ngay',
      'type' => 'duration',
      'sort' => 1,
      'minDays' => 9,
      'maxDays' => 14,
      'name' => 
      array (
        'vi' => 'Tour Lào 10 ngày',
        'en' => 'Laos 10 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Luang Prabang, Vang Vieng và Vientiane — khám phá trọn miền trung Lào.',
        'en' => 'Luang Prabang, Vang Vieng and Vientiane — central Laos in depth.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Lào 10 ngày thêm thời gian cho Vang Vieng và thủ đô Vientiane so với lịch trình 7 ngày.',
        'en' => 'A 10-day Laos tour adds Vang Vieng and capital Vientiane to the 7-day route.',
      ),
      'faqs' => 
      array (
      ),
    ),
    17 => 
    array (
      'countrySlug' => 'tour-ket-hop',
      'slug' => 'dong-duong-15-ngay',
      'type' => 'package',
      'sort' => 0,
      'minDays' => 13,
      'maxDays' => 17,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-campuchia-15-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour Đông Dương 15 ngày',
        'en' => 'Indochina 15 Days Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Việt Nam & Campuchia trong một hành trình — Angkor và Mekong.',
        'en' => 'Vietnam & Cambodia in one journey — Angkor and the Mekong.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Đông Dương 15 ngày là hành trình bán chạy nhất, kết nối di sản Việt Nam với Angkor Wat.',
        'en' => 'The 15-day Indochina tour is our bestseller, linking Vietnamese heritage with Angkor Wat.',
      ),
      'faqs' => 
      array (
        0 => 
        array (
          'q' => 'Tour kết hợp có cần visa cả hai nước?',
          'a' => 'Chúng tôi hỗ trợ e-visa Campuchia trọn gói; khách Việt Nam miễn visa Campuchia.',
        ),
      ),
    ),
    18 => 
    array (
      'countrySlug' => 'tour-ket-hop',
      'slug' => 'dong-duong-3-tuan',
      'type' => 'package',
      'sort' => 1,
      'minDays' => 18,
      'maxDays' => 25,
      'name' => 
      array (
        'vi' => 'Tour Đông Dương 3 tuần',
        'en' => 'Indochina 3 Weeks Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Việt Nam, Campuchia, Lào và Thái Lan — trọn vẹn Đông Dương.',
        'en' => 'Vietnam, Cambodia, Laos and Thailand — full Indochina.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Tour Đông Dương 3 tuần dành cho ai muốn một chuyến đi để đời xuyên suốt bán đảo.',
        'en' => 'A 3-week Indochina tour is for travellers wanting a once-in-a-lifetime peninsula journey.',
      ),
      'faqs' => 
      array (
      ),
    ),
    19 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'mien-nam',
      'type' => 'region',
      'sort' => 12,
      'packageSlugs' => 
      array (
        0 => 'phu-quoc-nghi-duong-5-ngay',
        1 => 'viet-nam-2-tuan-bac-trung-nam',
        2 => 'viet-nam-3-tuan-tron-ven',
        3 => 'du-thuyen-mekong-cai-be-can-tho',
      ),
      'name' => 
      array (
        'vi' => 'Tour miền Nam',
        'en' => 'Southern Vietnam Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'TP. Hồ Chí Minh, đồng bằng sông Cửu Long, Phú Quốc và Côn Đảo.',
        'en' => 'Ho Chi Minh City, the Mekong Delta, Phu Quoc and Con Dao.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Miền Nam là nơi hành trình xuyên Việt kết lại: nhịp đô thị Sài Gòn, chợ nổi và kênh rạch miền Tây, rồi những ngày nghỉ biển ở Phú Quốc. Khí hậu khô ráo từ tháng 12 đến tháng 4 nên đây cũng là vùng dễ đi nhất vào mùa cao điểm.',
        'en' => 'The south is where a cross-Vietnam journey lands: the urban pace of Saigon, floating markets and Mekong canals, then beach days on Phu Quoc. It stays dry from December to April, making it the easiest region to travel in high season.',
      ),
      'faqs' => 
      array (
      ),
    ),
    20 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'di-san',
      'type' => 'theme',
      'sort' => 20,
      'packageSlugs' => 
      array (
        0 => 'viet-nam-10-ngay-di-san-mien-bac',
        1 => 'viet-nam-2-tuan-bac-trung-nam',
        2 => 'viet-nam-3-tuan-tron-ven',
        3 => 'du-thuyen-mekong-cai-be-can-tho',
      ),
      'name' => 
      array (
        'vi' => 'Tour di sản & văn hoá',
        'en' => 'Heritage & Culture Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Hạ Long, Tràng An, cố đô Huế và phố cổ Hội An — trọng tâm di sản UNESCO.',
        'en' => 'Halong Bay, Trang An, imperial Hue and ancient Hoi An — a UNESCO-led route.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Chủ đề này gom các hành trình lấy di sản làm trục chính thay vì nghỉ dưỡng: đi chậm ở Huế và Hội An, có hướng dẫn viên kể lịch sử và thời gian đủ để vào bảo tàng, đền chùa. Khớp với `travel_styles` heritage-rich và culture-history — lọc theo ý định, không theo số ngày hay theo miền.',
        'en' => 'This theme gathers itineraries built around heritage rather than resort time: slower days in Hue and Hoi An, guides who tell the history and enough hours for museums and temples. It maps to the heritage-rich and culture-history travel styles — filtered by intent, not by duration or region.',
      ),
      'faqs' => 
      array (
      ),
    ),
    21 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'nghi-duong-bien',
      'type' => 'theme',
      'sort' => 21,
      'packageSlugs' => 
      array (
        0 => 'phu-quoc-nghi-duong-5-ngay',
        1 => 'du-thuyen-ha-long-2-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour nghỉ dưỡng biển',
        'en' => 'Beach & Resort Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Phú Quốc, Nha Trang, Đà Nẵng — resort, spa và lịch trình thoáng.',
        'en' => 'Phu Quoc, Nha Trang, Da Nang — resorts, spa and a light schedule.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Dành cho khách muốn ít di chuyển và nhiều thời gian ở một chỗ: mỗi điểm dừng tối thiểu hai đêm, hoạt động là tuỳ chọn chứ không bắt buộc. Khớp `travel_styles` beach — thường được ghép vào cuối một hành trình di sản để "hạ nhiệt".',
        'en' => 'For travellers who want less transit and more time in one place: at least two nights per stop and activities offered rather than scheduled. It maps to the beach travel style and often closes out a heritage itinerary as a wind-down.',
      ),
      'faqs' => 
      array (
      ),
    ),
    22 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'gia-dinh',
      'type' => 'theme',
      'sort' => 22,
      'packageSlugs' => 
      array (
        0 => 'phu-quoc-nghi-duong-5-ngay',
        1 => 'viet-nam-10-ngay-di-san-mien-bac',
      ),
      'name' => 
      array (
        'vi' => 'Tour gia đình',
        'en' => 'Family Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Nhịp vừa phải, có ngày nghỉ xen kẽ và phương án thay thế cho chặng đi bộ dài.',
        'en' => 'A moderate pace, rest days between highlights and alternatives to long walks.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Chủ đề gia đình không đổi điểm đến mà đổi cách đi: rút ngắn chặng xe, thêm ngày nghỉ giữa các điểm nhấn và luôn có phương án xe thay cho đoạn trekking. Khớp `travel_styles` family — phòng ba/bốn khách và giá trẻ em được áp dụng trên cùng lịch trình.',
        'en' => 'The family theme changes how you travel rather than where: shorter road legs, rest days between highlights and a vehicle alternative wherever there is trekking. It maps to the family travel style, with triple/quad rooms and child rates on the same itineraries.',
      ),
      'faqs' => 
      array (
      ),
    ),
    23 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'trang-mat',
      'type' => 'theme',
      'sort' => 23,
      'packageSlugs' => 
      array (
        0 => 'phu-quoc-nghi-duong-5-ngay',
        1 => 'du-thuyen-ha-long-2-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour trăng mật',
        'en' => 'Honeymoon Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Riêng tư, phòng hạng cao và du thuyền — hành trình cho hai người.',
        'en' => 'Private guiding, upgraded rooms and cruises — journeys for two.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Các hành trình trăng mật đều chạy dạng private: xe riêng, hướng dẫn viên riêng, phòng hạng cao và một đêm du thuyền làm điểm nhấn. Khớp `travel_styles` honeymoon — có thể ghép thêm Bali hoặc Phú Quốc ở cuối chuyến.',
        'en' => 'Honeymoon itineraries all run private: own vehicle, own guide, upgraded rooms and a cruise night as the centrepiece. It maps to the honeymoon travel style and can be extended with Bali or Phu Quoc at the end.',
      ),
      'faqs' => 
      array (
      ),
    ),
    24 => 
    array (
      'countrySlug' => 'viet-nam',
      'slug' => 'trekking-thien-nhien',
      'type' => 'theme',
      'sort' => 24,
      'packageSlugs' => 
      array (
        0 => 'sa-pa-trekking-4-ngay',
        1 => 'viet-nam-3-tuan-tron-ven',
        2 => 'du-thuyen-lan-ha-3-ngay',
      ),
      'name' => 
      array (
        'vi' => 'Tour trekking & thiên nhiên',
        'en' => 'Trekking & Nature Tours',
      ),
      'subtitle' => 
      array (
        'vi' => 'Sa Pa, Hà Giang, Ninh Bình — homestay bản làng và nhóm nhỏ.',
        'en' => 'Sapa, Ha Giang, Ninh Binh — village homestays and small groups.',
      ),
      'seo_body' => 
      array (
        'vi' => 'Chủ đề dành cho khách muốn đi bộ thật và ngủ ở bản: chặng trekking 4–6 giờ mỗi ngày, homestay của người Dao hoặc H’Mông, nhóm giới hạn để không phá nhịp làng. Khớp `travel_styles` trekking, nature-homestay và small-group.',
        'en' => 'For travellers who want real walking and village nights: four to six hours of trekking a day, Dao or H’Mong homestays and capped group sizes so village life is not overwhelmed. It maps to the trekking, nature-homestay and small-group travel styles.',
      ),
      'faqs' => 
      array (
      ),
    ),
  ),
  'listing_faqs' => 
  array (
    0 => 
    array (
      'q' => 'Thời tiết Việt Nam tháng nào đẹp nhất để đi tour trọn gói?',
      'a' => 'Tháng 9 – 11 và tháng 3 – 4 là thời điểm dễ chịu trên cả ba miền. Miền Bắc đẹp nhất mùa thu, miền Nam khô ráo từ tháng 12 đến tháng 4.',
    ),
    1 => 
    array (
      'q' => 'Tour trọn gói đã bao gồm vé máy bay quốc tế chưa?',
      'a' => 'Chưa — giá tour bao gồm toàn bộ dịch vụ mặt đất, bữa ăn theo chương trình và các chặng bay nội địa (nếu có ghi rõ). Chúng tôi có thể hỗ trợ săn vé quốc tế giá tốt.',
    ),
    2 => 
    array (
      'q' => 'Tôi có thể đặt tour riêng (private) cho gia đình không?',
      'a' => 'Được. Mọi tour trên website đều có phương án private với xe riêng và hướng dẫn viên riêng — dùng form "Thiết kế tour riêng" để nhận báo giá trong 24 giờ.',
    ),
    3 => 
    array (
      'q' => 'Chính sách huỷ tour như thế nào?',
      'a' => 'Miễn phí huỷ trước 30 ngày khởi hành; trước 15 ngày thu 25%; trước 7 ngày thu 50%. Chi tiết được ghi rõ trong hợp đồng.',
    ),
    4 => 
    array (
      'q' => 'Có cần visa khi đi tour kết hợp Việt Nam – Campuchia?',
      'a' => 'Khách Việt Nam được miễn visa Campuchia. Khách quốc tịch khác được chúng tôi hỗ trợ e-visa trọn gói, thường có kết quả trong 3 ngày làm việc.',
    ),
  ),
  'duration_buckets' => 
  array (
    'lt7' => 'Dưới 7 ngày',
    '7-10' => '7 – 10 ngày',
    '11-15' => '11 – 15 ngày',
    'gt16' => 'Trên 16 ngày',
  ),
  'travel_style_labels' => 
  array (
    'long-duration' => 'Tour dài ngày',
    'heritage-rich' => 'Nhiều di sản',
    'nature-homestay' => 'Thiên nhiên & homestay',
    'culture-history' => 'Văn hoá & lịch sử',
    'balanced' => 'Kỳ nghỉ cân bằng',
    'beach' => 'Nghỉ dưỡng biển',
    'honeymoon' => 'Trăng mật',
    'family' => 'Gia đình',
    'trekking' => 'Trekking & khám phá',
    'multi-country-combo' => 'Tour kết hợp nhiều nước',
    'small-group' => 'Nhóm nhỏ',
  ),
);

/* ── company + catalogue dịch vụ (gom trong seed dự án — 1 file / 1 PROJECT_SEED) ── */
/*
 * ViTravel inbound — khách nước ngoài vào Việt Nam, cửa ngõ chính Hà Nội, rồi đi các điểm nổi bật.
 * Ranh giới chống trùng trang:
 * - Tour = hành trình nhiều ngày. Du thuyền = cruise ngủ đêm Hạ Long / Lan Hạ / Mekong.
 * - train = chỉ vé tàu hỏa. flight = chỉ vé máy bay. Đưa đón / xe / limousine thuộc other.
 * - stay = khách sạn trên bờ, ưu tiên Hà Nội rồi các điểm ngủ tiếp. Không cabin cruise.
 * - experience = vé / workshop / tour trong ngày. Không tour nhiều ngày, không cruise qua đêm.
 * - other = visa, fast track, xe, HDV thuê riêng, SIM, bảo hiểm, spa, MICE, khẩn cấp.
 * Nội dung chi tiết để khung mẫu — AI bổ sung sau. Quan trọng là đủ loại dịch vụ và đúng cụm.
 * stay/experience/other → country_slug=viet-nam; train/flight → không country_slug.
 */
$__servicesSeed = [
    'service_clusters' => [
        [
            'code' => 'train',
            'nav_label' => 'Tàu',
            'label' => 'Vé tàu hỏa',
            'icon' => 'train',
            'hub_key' => 'trains_hub',
            'sort' => 1,
        ],
        [
            'code' => 'flight',
            'nav_label' => 'Máy bay',
            'label' => 'Vé máy bay',
            'icon' => 'plane',
            'hub_key' => 'flights_hub',
            'sort' => 2,
        ],
        [
            'code' => 'stay',
            'nav_label' => 'Lưu trú',
            'label' => 'Khách sạn & nơi nghỉ',
            'icon' => 'building',
            'hub_key' => 'stays_hub',
            'sort' => 3,
        ],
        [
            'code' => 'experience',
            'nav_label' => 'Vui chơi',
            'label' => 'Vé vui chơi & trải nghiệm trong ngày',
            'icon' => 'sparkles',
            'hub_key' => 'experiences_hub',
            'sort' => 4,
        ],
        [
            'code' => 'other',
            'nav_label' => 'Dịch vụ',
            'label' => 'Dịch vụ inbound & hỗ trợ hành trình',
            'icon' => 'briefcase',
            'hub_key' => 'extras_hub',
            'sort' => 5,
        ],
    ],
    'service_categories' => [
        [
            'cluster' => 'train',
            'slug' => 'ha-noi-lao-cai',
            'name' => 'Hà Nội — Lào Cai (cửa ngõ Sa Pa)',
            'sort' => 1,
            'intro' => 'Tàu đêm tới Lào Cai rồi nối xe lên Sa Pa — tuyến đường sắt inbound phổ biến nhất từ Hà Nội.',
            'seo_body' => 'Khách nước ngoài thường chọn tàu đêm Hà Nội — Lào Cai thay vì đi bộ đường dài. :brand hỗ trợ giường nằm ĐSVN và cabin tàu khách.',
        ],
        [
            'cluster' => 'train',
            'slug' => 'ha-noi-hai-phong',
            'name' => 'Hà Nội — Hải Phòng',
            'sort' => 2,
            'intro' => 'Tàu ngày nối cửa ngõ Cát Bà / Hải Phòng — phù hợp khách muốn đi đường sắt thay vì cao tốc.',
            'seo_body' => 'Tuyến ngắn Hà Nội — Hải Phòng dành cho khách nối Cát Bà. Không thay thế tàu cao tốc ra đảo.',
        ],
        [
            'cluster' => 'train',
            'slug' => 'ha-noi-hue',
            'name' => 'Hà Nội — Huế',
            'sort' => 3,
            'intro' => 'Giường nằm đêm Bắc — Trung, vào thẳng cố đô Huế.',
            'seo_body' => 'Tuyến đêm Hà Nội — Huế giúp tiết kiệm một đêm khách sạn trước khi khám phá miền Trung.',
        ],
        [
            'cluster' => 'train',
            'slug' => 'ha-noi-da-nang',
            'name' => 'Hà Nội — Đà Nẵng',
            'sort' => 4,
            'intro' => 'Tàu Thống Nhất Bắc — Trung, nối Hội An / Đà Nẵng sau Hà Nội.',
            'seo_body' => 'Phù hợp khách muốn đi chậm và ngắm cảnh thay vì bay thẳng.',
        ],
        [
            'cluster' => 'train',
            'slug' => 'hue-da-nang',
            'name' => 'Huế — Đà Nẵng (đèo Hải Vân)',
            'sort' => 5,
            'intro' => 'Đoạn tàu cảnh đẹp nhất miền Trung — 2,5–3,5 giờ qua đèo Hải Vân.',
            'seo_body' => 'Tàu di sản HD hoặc tàu Thống Nhất ban ngày giữa Huế và Đà Nẵng.',
        ],
        [
            'cluster' => 'train',
            'slug' => 'xuyen-viet-bac-nam',
            'name' => 'Hà Nội — Sài Gòn',
            'sort' => 6,
            'intro' => 'Tuyến xuyên Việt trên đường sắt Thống Nhất.',
            'seo_body' => 'Dành cho khách muốn trải nghiệm đất nước hình chữ S bằng tàu, có thể xuống ga giữa đường.',
        ],
        [
            'cluster' => 'train',
            'slug' => 'mien-trung-mien-nam',
            'name' => 'Đà Nẵng / Nha Trang — Sài Gòn',
            'sort' => 7,
            'intro' => 'Nối miền Trung và Nam sau khi rời Hà Nội.',
            'seo_body' => 'Các chặng tàu phổ biến khi hành trình đi dần vào Nam.',
        ],
        [
            'cluster' => 'flight',
            'slug' => 'tu-ha-noi',
            'name' => 'Nội địa từ Hà Nội',
            'sort' => 1,
            'intro' => 'Bay từ Nội Bài tới các cửa ngõ du lịch: Đà Nẵng, Huế, Sài Gòn, Phú Quốc, Nha Trang, Đà Lạt, Hải Phòng, Vân Đồn.',
            'seo_body' => 'Sau vài ngày Hà Nội, khách inbound thường bay vào miền Trung hoặc Nam. :brand báo giá vé nội địa theo ngày đi.',
        ],
        [
            'cluster' => 'flight',
            'slug' => 'noi-mien-trung-nam',
            'name' => 'Nối miền Trung & Nam',
            'sort' => 2,
            'intro' => 'Các chặng bay khi hành trình đã rời Hà Nội.',
            'seo_body' => 'Đà Nẵng — Sài Gòn, Sài Gòn — Phú Quốc và các nối chuyến nội địa khác.',
        ],
        [
            'cluster' => 'flight',
            'slug' => 'quoc-te-vao-cua-ngo',
            'name' => 'Quốc tế vào Việt Nam',
            'sort' => 3,
            'intro' => 'Tư vấn vé quốc tế hạ cánh Nội Bài, Tân Sơn Nhất hoặc Đà Nẵng.',
            'seo_body' => 'Hỗ trợ chọn cửa ngõ phù hợp hành trình — không bán tour nước ngoài.',
        ],
        [
            'cluster' => 'flight',
            'slug' => 'charter-noi-dia',
            'name' => 'Thuê máy bay nội địa',
            'sort' => 4,
            'intro' => 'Charter cho đoàn, VIP và lịch trình gấp trong nước.',
            'seo_body' => 'Báo giá theo hành trình, loại tàu bay và slot sân bay.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'ha-noi',
            'name' => 'Hà Nội',
            'sort' => 1,
            'intro' => 'Cửa ngõ inbound: boutique phố cổ, khách sạn Pháp cổ và hồ Tây.',
            'seo_body' => 'Hà Nội là nơi khách nước ngoài ngủ đầu và cuối hành trình. :brand chọn chỗ nghỉ theo khu: phố cổ, Hoàn Kiếm, hồ Tây.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'ninh-binh',
            'name' => 'Ninh Bình',
            'sort' => 2,
            'intro' => 'Resort và boutique gần Tràng An, Tam Cốc — ngủ lại thay vì chỉ đi trong ngày.',
            'seo_body' => 'Phù hợp khách muốn chậm lại sau Hà Nội trước khi ra vịnh hoặc bay vào Trung.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'ha-long-cat-ba',
            'name' => 'Hạ Long & Cát Bà',
            'sort' => 3,
            'intro' => 'Khách sạn đất liền trước/sau đêm vịnh — không phải cabin du thuyền.',
            'seo_body' => 'Cabin ngủ đêm thuộc trang Du thuyền. Ở đây chỉ lưu trú trên bờ.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'sa-pa',
            'name' => 'Sa Pa',
            'sort' => 4,
            'intro' => 'Khách sạn thị trấn, ecolodge và homestay bản làng.',
            'seo_body' => 'Ngủ Sa Pa sau tàu Lào Cai hoặc xe từ Hà Nội.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'ha-giang',
            'name' => 'Hà Giang',
            'sort' => 5,
            'intro' => 'Nhà nghỉ / homestay cho vòng cung đá.',
            'seo_body' => 'Dành cho khách đi loop Hà Giang, không trùng tour trọn gói.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'hue',
            'name' => 'Huế',
            'sort' => 6,
            'intro' => 'Boutique và resort gần sông Hương.',
            'seo_body' => 'Điểm nghỉ miền Trung trước khi qua đèo Hải Vân.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'da-nang-hoi-an',
            'name' => 'Đà Nẵng & Hội An',
            'sort' => 7,
            'intro' => 'Resort biển Mỹ Khê và boutique phố cổ Hội An.',
            'seo_body' => 'Cụm nghỉ phổ biến nhất miền Trung với khách inbound.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'nha-trang',
            'name' => 'Nha Trang & vịnh Ninh Vân',
            'sort' => 8,
            'intro' => 'Biển miền Trung — Nam, resort vịnh riêng tư.',
            'seo_body' => 'Điểm dừng biển sau Huế / Hội An hoặc trước khi vào Nam.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'da-lat',
            'name' => 'Đà Lạt',
            'sort' => 9,
            'intro' => 'Cao nguyên mát, villa và khách sạn trung tâm.',
            'seo_body' => 'Nhánh nghỉ dưỡng trên cao sau Nha Trang hoặc Sài Gòn.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'tp-ho-chi-minh',
            'name' => 'TP. Hồ Chí Minh',
            'sort' => 10,
            'intro' => 'Cửa ngõ miền Nam: Quận 1 và khách sạn gần sông.',
            'seo_body' => 'Điểm kết thúc hoặc nối Mekong / Phú Quốc.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'mekong-can-tho',
            'name' => 'Cần Thơ & Mekong',
            'sort' => 11,
            'intro' => 'Nghỉ bên sông trước chợ nổi Cái Răng.',
            'seo_body' => 'Không trùng du thuyền Mekong nhiều ngày — đây là khách sạn trên bờ.',
        ],
        [
            'cluster' => 'stay',
            'slug' => 'phu-quoc',
            'name' => 'Phú Quốc',
            'sort' => 12,
            'intro' => 'Resort biển kết thúc hành trình inbound.',
            'seo_body' => 'Đảo ngọc thường là chặng nghỉ cuối trước khi bay về nước.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'ha-noi-tham-quan',
            'name' => 'Tham quan Hà Nội',
            'sort' => 1,
            'intro' => 'Đi bộ, cyclo, bảo tàng — hoạt động trong ngày tại thủ đô.',
            'seo_body' => 'Không thay tour Hà Nội nhiều ngày. Đây là trải nghiệm lẻ khi khách đã có khách sạn.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'ha-noi-am-thuc-dem',
            'name' => 'Ẩm thực & đêm Hà Nội',
            'sort' => 2,
            'intro' => 'Street food, lớp nấu ăn, múa rối nước.',
            'seo_body' => 'Sản phẩm giữ chân khách buổi tối — nhu cầu inbound còn thiếu.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'ngoai-o-ha-noi',
            'name' => 'Ngoại ô Hà Nội',
            'sort' => 3,
            'intro' => 'Hương Tích, Bát Tràng, Đường Lâm — nửa ngày hoặc một ngày từ trung tâm.',
            'seo_body' => 'Vòng ngắn quanh thủ đô trước khi đi tỉnh.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'ninh-binh-trong-ngay',
            'name' => 'Ninh Bình trong ngày',
            'sort' => 4,
            'intro' => 'Thuyền Tràng An, Tam Cốc, đạp xe — về Hà Nội trong ngày hoặc tự túc tại chỗ.',
            'seo_body' => 'Tour Ninh Bình ngủ đêm thuộc trang Tour. Ở đây chỉ hoạt động trong ngày.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'ha-long-cat-ba-trong-ngay',
            'name' => 'Hạ Long & Cát Bà trong ngày',
            'sort' => 5,
            'intro' => 'Du thuyền ngày, kayak — không ngủ đêm trên vịnh.',
            'seo_body' => 'Cruise 2N1Đ / 3N2Đ nằm ở trang Du thuyền, không lặp tại đây.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'sa-pa-trong-ngay',
            'name' => 'Sa Pa trong ngày',
            'sort' => 6,
            'intro' => 'Cáp treo Fansipan, Cát Cát, đi bản nửa ngày.',
            'seo_body' => 'Trekking Sa Pa nhiều ngày thuộc trang Tour.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'hue-di-san',
            'name' => 'Di sản Huế',
            'sort' => 7,
            'intro' => 'Đại Nội, sông Hương, lăng tẩm — vé và thuyền trong ngày.',
            'seo_body' => 'Không thay tour miền Trung nhiều ngày.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'hoi-an-da-nang',
            'name' => 'Hội An & Đà Nẵng',
            'sort' => 8,
            'intro' => 'Bà Nà, phố cổ, thuyền hoa đăng, Mỹ Sơn, lớp nấu ăn.',
            'seo_body' => 'Hoạt động lẻ khi khách đã nghỉ Đà Nẵng hoặc Hội An.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'nam-bo-trong-ngay',
            'name' => 'Sài Gòn & miền Tây trong ngày',
            'sort' => 9,
            'intro' => 'Địa đạo Củ Chi, Mekong trong ngày, tham quan Sài Gòn.',
            'seo_body' => 'Cruise Mekong ngủ đêm thuộc trang Du thuyền.',
        ],
        [
            'cluster' => 'experience',
            'slug' => 'bien-dao-ve',
            'name' => 'Biển đảo & công viên',
            'sort' => 10,
            'intro' => 'Vinpearl Nha Trang, Hòn Thơm, snorkel Phú Quốc.',
            'seo_body' => 'Vé vui chơi khi khách đã ở điểm biển — không phải tour nghỉ dưỡng nhiều ngày.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'visa-nhap-canh',
            'name' => 'Visa & nhập cảnh',
            'sort' => 1,
            'intro' => 'E-visa, thư mời, chỉnh sửa hồ sơ — bước đầu của khách nước ngoài.',
            'seo_body' => 'Không thay fast track sân bay. Visa xử lý trước khi bay.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'fast-track-san-bay',
            'name' => 'Fast track sân bay',
            'sort' => 2,
            'intro' => 'Ưu tiên nhập/xuất cảnh Nội Bài, Tân Sơn Nhất, Đà Nẵng, Cam Ranh, Phú Quốc.',
            'seo_body' => 'Khác đưa đón sân bay: đây là hỗ trợ thủ tục trong nhà ga.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'dua-don-san-bay',
            'name' => 'Đưa đón sân bay',
            'sort' => 3,
            'intro' => 'Xe đón tiễn Nội Bài, Đà Nẵng, Tân Sơn Nhất về khách sạn.',
            'seo_body' => 'Không gồm vé máy bay. Chỉ mặt đất cửa ngõ.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'xe-lien-tinh',
            'name' => 'Xe liên tỉnh từ Hà Nội',
            'sort' => 4,
            'intro' => 'Xe riêng / limousine Hà Nội — Hạ Long, Ninh Bình, Sa Pa.',
            'seo_body' => 'Khác vé tàu: đây là đường bộ. Tàu nằm cụm Tàu hỏa.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'thue-xe-co-lai',
            'name' => 'Thuê xe có lái',
            'sort' => 5,
            'intro' => 'Xe theo giờ/ngày trong thành phố hoặc liên tỉnh có tài xế.',
            'seo_body' => 'Khách inbound hiếm khi tự lái — ưu tiên xe có lái.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'huong-dan-vien',
            'name' => 'Hướng dẫn viên riêng',
            'sort' => 6,
            'intro' => 'Thuê HDV theo giờ/ngày, nhiều ngôn ngữ — không kèm lịch trình đóng sẵn.',
            'seo_body' => 'Tour và trải nghiệm đã có HDV nằm cụm khác. Đây là thuê người dẫn riêng.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'sim-esim',
            'name' => 'SIM & eSIM',
            'sort' => 7,
            'intro' => 'Kết nối 4G/5G ngay khi hạ cánh.',
            'seo_body' => 'Tiện ích thiết yếu của khách nước ngoài.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'bao-hiem',
            'name' => 'Bảo hiểm du lịch',
            'sort' => 8,
            'intro' => 'Bảo hiểm inbound theo ngày lưu trú tại Việt Nam.',
            'seo_body' => 'Tư vấn gói phù hợp hoạt động trekking / biển.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'spa-wellness',
            'name' => 'Spa & wellness',
            'sort' => 9,
            'intro' => 'Spa Hà Nội và điểm đến chính — đặt lịch, không bán tour.',
            'seo_body' => 'Gộp massage / trị liệu vào một danh mục để tránh trùng.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'dat-ban-am-thuc',
            'name' => 'Đặt bàn ẩm thực',
            'sort' => 10,
            'intro' => 'Giữ bàn nhà hàng Hà Nội và điểm đến — không phải tour ẩm thực.',
            'seo_body' => 'Tour street food / cooking class thuộc cụm Vui chơi.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'gui-hanh-ly',
            'name' => 'Hành lý',
            'sort' => 11,
            'intro' => 'Gửi đồ, chuyển vali giữa thành phố khi khách đi tàu / bay.',
            'seo_body' => 'Hữu ích khi hành trình Bắc — Trung — Nam.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'mice-doan',
            'name' => 'Đoàn & MICE',
            'sort' => 12,
            'intro' => 'Mặt đất đoàn, hội nghị, gala tại Hà Nội.',
            'seo_body' => 'Dành đối tác và đoàn inbound, không phải khách lẻ FIT.',
        ],
        [
            'cluster' => 'other',
            'slug' => 'ho-tro-khan-cap',
            'name' => 'Y tế & khẩn cấp 24/7',
            'sort' => 13,
            'intro' => 'Hotline sự cố, hỗ trợ y tế cơ bản trong hành trình.',
            'seo_body' => 'Gộp y tế và khẩn cấp — một đầu mối.',
        ],
    ],
    'services' => [
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-lc-dsvn',
            'cluster' => 'train',
            'category_slug' => 'ha-noi-lao-cai',
            'title' => 'Tàu đêm Hà Nội → Lào Cai (giường nằm ĐSVN)',
            'slug' => 'tau-dem-ha-noi-lao-cai-giuong-nam',
            'price_from' => 650000,
            'location_label' => 'Ga Hà Nội → Ga Lào Cai',
            'summary' => 'Tàu đêm Đường sắt Việt Nam tới Lào Cai — cửa ngõ lên Sa Pa. Khung mẫu, giờ tàu xác nhận khi đặt.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Lào Cai',
                'duration_hours' => 8,
                'operator' => 'Đường sắt Việt Nam',
                'train_class' => 'giường nằm',
            ],
            'options' => [
                [
                    'code' => 'han-lc-4berth',
                    'name' => 'Giường nằm khoang 4',
                    'price_from' => 650000,
                ],
                [
                    'code' => 'han-lc-2berth',
                    'name' => 'Giường VIP khoang 2',
                    'price_from' => 980000,
                ],
            ],
            'en' => [
                'title' => 'Hanoi to Lao Cai overnight train (VNR sleeper)',
                'summary' => 'Overnight Vietnam Railways sleeper to Lao Cai, the rail gateway for Sapa.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => true,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-lc-tourist',
            'cluster' => 'train',
            'category_slug' => 'ha-noi-lao-cai',
            'title' => 'Cabin tàu khách Hà Nội → Lào Cai (Sa Pa)',
            'slug' => 'cabin-tau-khach-ha-noi-lao-cai',
            'price_from' => 1200000,
            'discount_badge' => 'Phổ biến inbound',
            'location_label' => 'Ga Hà Nội → Ga Lào Cai',
            'summary' => 'Toa khách gắn tàu đêm: cabin 2–4 chỗ, phù hợp cặp đôi và gia đình đi Sa Pa.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Lào Cai',
                'duration_hours' => 8,
                'train_class' => 'cabin tàu khách',
            ],
            'options' => [
                [
                    'code' => 'han-lc-cabin-4',
                    'name' => 'Cabin 4 chỗ',
                    'price_from' => 1200000,
                ],
                [
                    'code' => 'han-lc-cabin-2',
                    'name' => 'Cabin 2 chỗ',
                    'price_from' => 2800000,
                ],
            ],
            'en' => [
                'title' => 'Hanoi to Lao Cai tourist sleeper cabin',
                'summary' => 'Tourist sleeper cabin on the Hanoi–Lao Cai night train for Sapa.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-hph',
            'cluster' => 'train',
            'category_slug' => 'ha-noi-hai-phong',
            'title' => 'Tàu Hà Nội → Hải Phòng (ghế mềm)',
            'slug' => 'tau-ha-noi-hai-phong-ghe-mem',
            'price_from' => 180000,
            'location_label' => 'Ga Hà Nội → Ga Hải Phòng',
            'summary' => 'Tàu ngày ngắn nối cửa ngõ Cát Bà. Không gồm tàu cao tốc ra đảo.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Hải Phòng',
                'duration_hours' => 2.5,
                'train_class' => 'ghế mềm',
            ],
            'en' => [
                'title' => 'Hanoi to Hai Phong train (soft seat)',
                'summary' => 'Day train from Hanoi to Hai Phong, gateway toward Cat Ba.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-hue-sleeper',
            'cluster' => 'train',
            'category_slug' => 'ha-noi-hue',
            'title' => 'Tàu đêm Hà Nội → Huế (giường nằm)',
            'slug' => 'tau-dem-ha-noi-hue-giuong-nam',
            'price_from' => 900000,
            'location_label' => 'Ga Hà Nội → Ga Huế',
            'summary' => 'Giường nằm đêm vào cố đô — tiết kiệm một đêm khách sạn.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Huế',
                'duration_hours' => 13,
                'train_class' => 'giường nằm',
            ],
            'en' => [
                'title' => 'Hanoi to Hue overnight sleeper',
                'summary' => 'Overnight sleeper from Hanoi to Hue.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-hue-tourist',
            'cluster' => 'train',
            'category_slug' => 'ha-noi-hue',
            'title' => 'Cabin tàu khách Hà Nội → Huế',
            'slug' => 'cabin-tau-khach-ha-noi-hue',
            'price_from' => 1800000,
            'location_label' => 'Ga Hà Nội → Ga Huế',
            'summary' => 'Toa khách trên tàu đêm Bắc — Trung, cabin riêng tư hơn giường ĐSVN.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Huế',
                'train_class' => 'cabin tàu khách',
            ],
            'en' => [
                'title' => 'Hanoi to Hue tourist sleeper cabin',
                'summary' => 'Tourist cabin on the overnight Hanoi–Hue train.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-dad-sleeper',
            'cluster' => 'train',
            'category_slug' => 'ha-noi-da-nang',
            'title' => 'Tàu Hà Nội → Đà Nẵng (giường nằm)',
            'slug' => 'tau-ha-noi-da-nang-giuong-nam',
            'price_from' => 950000,
            'location_label' => 'Ga Hà Nội → Ga Đà Nẵng',
            'summary' => 'Tàu Thống Nhất đêm tới Đà Nẵng, cửa ngõ Hội An.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Đà Nẵng',
                'duration_hours' => 16,
                'train_class' => 'giường nằm',
            ],
            'en' => [
                'title' => 'Hanoi to Da Nang sleeper train',
                'summary' => 'Overnight Reunification Express sleeper to Da Nang.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-hue-dad-heritage',
            'cluster' => 'train',
            'category_slug' => 'hue-da-nang',
            'title' => 'Tàu Huế ↔ Đà Nẵng qua đèo Hải Vân',
            'slug' => 'tau-hue-da-nang-deo-hai-van',
            'price_from' => 180000,
            'discount_badge' => 'Cảnh đẹp',
            'location_label' => 'Ga Huế ↔ Ga Đà Nẵng',
            'summary' => 'Đoạn tàu ban ngày đẹp nhất miền Trung — chọn chiều ngồi đúng hướng biển.',
            'attrs' => [
                'from' => 'Huế',
                'to' => 'Đà Nẵng',
                'duration_hours' => 3,
                'train_class' => 'ghế mềm / tàu di sản',
            ],
            'en' => [
                'title' => 'Hue to Da Nang train via Hai Van Pass',
                'summary' => 'Scenic daytime train between Hue and Da Nang over Hai Van Pass.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-han-sgn-sleeper',
            'cluster' => 'train',
            'category_slug' => 'xuyen-viet-bac-nam',
            'title' => 'Tàu Hà Nội → Sài Gòn (giường nằm xuyên Việt)',
            'slug' => 'tau-ha-noi-sai-gon-giuong-nam',
            'price_from' => 1450000,
            'location_label' => 'Ga Hà Nội → Ga Sài Gòn',
            'summary' => 'Hành trình đường sắt Bắc — Nam khoảng 32 giờ. Có thể tư vấn xuống ga giữa đường.',
            'attrs' => [
                'from' => 'Hà Nội',
                'to' => 'Sài Gòn',
                'duration_hours' => 32,
                'train_class' => 'giường nằm',
            ],
            'en' => [
                'title' => 'Hanoi to Ho Chi Minh City sleeper train',
                'summary' => 'North–south sleeper train from Hanoi to Ho Chi Minh City.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-dad-sgn',
            'cluster' => 'train',
            'category_slug' => 'mien-trung-mien-nam',
            'title' => 'Tàu Đà Nẵng → Sài Gòn (giường nằm)',
            'slug' => 'tau-da-nang-sai-gon-giuong-nam',
            'price_from' => 850000,
            'location_label' => 'Ga Đà Nẵng → Ga Sài Gòn',
            'summary' => 'Chặng Trung — Nam sau khi khách rời Hội An / Đà Nẵng.',
            'attrs' => [
                'from' => 'Đà Nẵng',
                'to' => 'Sài Gòn',
                'duration_hours' => 17,
                'train_class' => 'giường nằm',
            ],
            'en' => [
                'title' => 'Da Nang to Ho Chi Minh City sleeper',
                'summary' => 'Sleeper train from Da Nang to Ho Chi Minh City.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'train-sgn-ntr',
            'cluster' => 'train',
            'category_slug' => 'mien-trung-mien-nam',
            'title' => 'Tàu Sài Gòn ↔ Nha Trang (giường nằm)',
            'slug' => 'tau-sai-gon-nha-trang-giuong-nam',
            'price_from' => 550000,
            'location_label' => 'Ga Sài Gòn ↔ Ga Nha Trang',
            'summary' => 'Tàu đêm nối cửa ngõ Nam với biển Nha Trang.',
            'attrs' => [
                'from' => 'Sài Gòn',
                'to' => 'Nha Trang',
                'duration_hours' => 8,
                'train_class' => 'giường nằm',
            ],
            'en' => [
                'title' => 'Ho Chi Minh City to Nha Trang sleeper',
                'summary' => 'Overnight train between Ho Chi Minh City and Nha Trang.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-dad',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Đà Nẵng',
            'slug' => 've-bay-ha-noi-da-nang',
            'price_from' => 1450000,
            'location_label' => 'HAN → DAD',
            'summary' => 'Vé máy bay HAN → DAD — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'DAD',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-dad-eco',
                    'name' => 'Economy',
                    'price_from' => 1450000,
                ],
                [
                    'code' => 'flight-han-dad-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 3190000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Da Nang',
                'summary' => 'Flight HAN to DAD — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-hui',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Huế',
            'slug' => 've-bay-ha-noi-hue',
            'price_from' => 1350000,
            'location_label' => 'HAN → HUI',
            'summary' => 'Vé máy bay HAN → HUI — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'HUI',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-hui-eco',
                    'name' => 'Economy',
                    'price_from' => 1350000,
                ],
                [
                    'code' => 'flight-han-hui-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 2970000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Hue',
                'summary' => 'Flight HAN to HUI — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-sgn',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Sài Gòn',
            'slug' => 've-bay-ha-noi-sai-gon',
            'price_from' => 1650000,
            'location_label' => 'HAN → SGN',
            'summary' => 'Vé máy bay HAN → SGN — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'SGN',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-sgn-eco',
                    'name' => 'Economy',
                    'price_from' => 1650000,
                ],
                [
                    'code' => 'flight-han-sgn-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 3630000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Ho Chi Minh City',
                'summary' => 'Flight HAN to SGN — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-pqc',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Phú Quốc',
            'slug' => 've-bay-ha-noi-phu-quoc',
            'price_from' => 1950000,
            'location_label' => 'HAN → PQC',
            'summary' => 'Vé máy bay HAN → PQC — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'PQC',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-pqc-eco',
                    'name' => 'Economy',
                    'price_from' => 1950000,
                ],
                [
                    'code' => 'flight-han-pqc-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 4290000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Phu Quoc',
                'summary' => 'Flight HAN to PQC — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-cxr',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Nha Trang (Cam Ranh)',
            'slug' => 've-bay-ha-noi-nha-trang',
            'price_from' => 1550000,
            'location_label' => 'HAN → CXR',
            'summary' => 'Vé máy bay HAN → CXR — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'CXR',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-cxr-eco',
                    'name' => 'Economy',
                    'price_from' => 1550000,
                ],
                [
                    'code' => 'flight-han-cxr-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 3410000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Nha Trang',
                'summary' => 'Flight HAN to CXR — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-dli',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Đà Lạt',
            'slug' => 've-bay-ha-noi-da-lat',
            'price_from' => 1500000,
            'location_label' => 'HAN → DLI',
            'summary' => 'Vé máy bay HAN → DLI — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'DLI',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-dli-eco',
                    'name' => 'Economy',
                    'price_from' => 1500000,
                ],
                [
                    'code' => 'flight-han-dli-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 3300000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Da Lat',
                'summary' => 'Flight HAN to DLI — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-hph',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Hải Phòng (Cát Bi)',
            'slug' => 've-bay-ha-noi-hai-phong',
            'price_from' => 990000,
            'location_label' => 'HAN → HPH',
            'summary' => 'Vé máy bay HAN → HPH — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'HPH',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-hph-eco',
                    'name' => 'Economy',
                    'price_from' => 990000,
                ],
                [
                    'code' => 'flight-han-hph-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 2178000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Hai Phong',
                'summary' => 'Flight HAN to HPH — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-han-vdo',
            'cluster' => 'flight',
            'category_slug' => 'tu-ha-noi',
            'title' => 'Vé máy bay Hà Nội → Vân Đồn',
            'slug' => 've-bay-ha-noi-van-don',
            'price_from' => 1100000,
            'location_label' => 'HAN → VDO',
            'summary' => 'Vé máy bay HAN → VDO — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'HAN',
                'to' => 'VDO',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-han-vdo-eco',
                    'name' => 'Economy',
                    'price_from' => 1100000,
                ],
                [
                    'code' => 'flight-han-vdo-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 2420000,
                ],
            ],
            'en' => [
                'title' => 'Flight Hanoi to Van Don',
                'summary' => 'Flight HAN to VDO — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-dad-sgn',
            'cluster' => 'flight',
            'category_slug' => 'noi-mien-trung-nam',
            'title' => 'Vé máy bay Đà Nẵng → Sài Gòn',
            'slug' => 've-bay-da-nang-sai-gon',
            'price_from' => 1250000,
            'location_label' => 'DAD → SGN',
            'summary' => 'Vé máy bay DAD → SGN — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'DAD',
                'to' => 'SGN',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-dad-sgn-eco',
                    'name' => 'Economy',
                    'price_from' => 1250000,
                ],
                [
                    'code' => 'flight-dad-sgn-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 2750000,
                ],
            ],
            'en' => [
                'title' => 'Flight Da Nang to Ho Chi Minh City',
                'summary' => 'Flight DAD to SGN — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-sgn-pqc',
            'cluster' => 'flight',
            'category_slug' => 'noi-mien-trung-nam',
            'title' => 'Vé máy bay Sài Gòn → Phú Quốc',
            'slug' => 've-bay-sai-gon-phu-quoc',
            'price_from' => 1150000,
            'location_label' => 'SGN → PQC',
            'summary' => 'Vé máy bay SGN → PQC — khung mẫu, hạng ghế và giờ bay báo giá theo ngày.',
            'attrs' => [
                'from' => 'SGN',
                'to' => 'PQC',
                'cabin' => 'economy',
            ],
            'options' => [
                [
                    'code' => 'flight-sgn-pqc-eco',
                    'name' => 'Economy',
                    'price_from' => 1150000,
                ],
                [
                    'code' => 'flight-sgn-pqc-biz',
                    'name' => 'Business (nếu có)',
                    'price_from' => 2530000,
                ],
            ],
            'en' => [
                'title' => 'Flight Ho Chi Minh City to Phu Quoc',
                'summary' => 'Flight SGN to PQC — sample fare, quoted by travel date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-intl-inbound',
            'cluster' => 'flight',
            'category_slug' => 'quoc-te-vao-cua-ngo',
            'title' => 'Tư vấn vé quốc tế vào Việt Nam',
            'slug' => 'tu-van-ve-quoc-te-vao-viet-nam',
            'price_from' => 0,
            'location_label' => 'Hạ cánh HAN / SGN / DAD',
            'summary' => 'Tư vấn cửa ngõ hạ cánh phù hợp hành trình inbound. Giá vé theo ngày và thành phố đi.',
            'attrs' => [
                'service_type' => 'intl_inbound',
                'price_label' => 'Liên hệ',
            ],
            'en' => [
                'title' => 'International flights into Vietnam',
                'summary' => 'Advice on arrival gateway — Hanoi, Ho Chi Minh City or Da Nang — with fares quoted by date.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'flight-charter-domestic',
            'cluster' => 'flight',
            'category_slug' => 'charter-noi-dia',
            'title' => 'Thuê máy bay nội địa theo đoàn',
            'slug' => 'thue-may-bay-noi-dia-theo-doan',
            'price_from' => 0,
            'location_label' => 'Nội địa Việt Nam',
            'summary' => 'Charter nội địa cho đoàn VIP / lịch gấp. Báo giá theo tàu bay và slot.',
            'attrs' => [
                'service_type' => 'charter',
                'price_label' => 'Liên hệ',
            ],
            'en' => [
                'title' => 'Domestic private flight charter',
                'summary' => 'Domestic charter for VIP or tight group schedules.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-la-siesta-hang-be',
            'category_slug' => 'ha-noi',
            'star_rating' => 4,
            'title' => 'La Siesta Premium Hang Be — boutique phố cổ',
            'slug' => 'la-siesta-premium-hang-be',
            'price_from' => 2200000,
            'location_label' => 'Phố cổ Hà Nội',
            'summary' => 'Boutique đi bộ ra Hồ Gươm — lựa chọn inbound phổ biến khi ngủ trung tâm.',
            'attrs' => [
                'property_type' => 'boutique',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Hang Be, Hoan Kiem, Ha Noi',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-la-siesta-hang-be-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 2200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'La Siesta Premium Hang Be',
                'summary' => 'Old Quarter boutique within walking distance of Hoan Kiem Lake.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-sofitel-metropole',
            'category_slug' => 'ha-noi',
            'star_rating' => 5,
            'title' => 'Sofitel Legend Metropole Hanoi',
            'slug' => 'sofitel-legend-metropole-hanoi',
            'price_from' => 6500000,
            'location_label' => 'Khu phố Pháp, Hoàn Kiếm',
            'summary' => 'Khách sạn di sản khu Pháp — phân khúc cao cấp trung tâm Hà Nội.',
            'attrs' => [
                'property_type' => 'hotel',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => '15 Ngo Quyen, Hoan Kiem, Ha Noi',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-sofitel-metropole-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 6500000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Sofitel Legend Metropole Hanoi',
                'summary' => 'Heritage luxury hotel in Hanoi’s French Quarter.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-intercontinental-westlake',
            'category_slug' => 'ha-noi',
            'star_rating' => 5,
            'title' => 'InterContinental Hanoi Westlake',
            'slug' => 'intercontinental-hanoi-westlake',
            'price_from' => 4200000,
            'location_label' => 'Hồ Tây, Hà Nội',
            'summary' => 'Resort giữa hồ Tây — yên hơn phố cổ, hợp khách ở dài ngày.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Tay Ho, Ha Noi',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-intercontinental-westlake-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 4200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'InterContinental Hanoi Westlake',
                'summary' => 'West Lake resort, quieter than the Old Quarter.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-emeralda-ninh-binh',
            'category_slug' => 'ninh-binh',
            'star_rating' => 5,
            'title' => 'Emeralda Resort Ninh Bình',
            'slug' => 'emeralda-resort-ninh-binh',
            'price_from' => 2800000,
            'location_label' => 'Vân Long, Ninh Bình',
            'summary' => 'Resort làng quê gần đầm Vân Long — ngủ lại Ninh Bình.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Van Long, Gia Vien, Ninh Binh',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-emeralda-ninh-binh-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 2800000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Emeralda Resort Ninh Binh',
                'summary' => 'Countryside resort near Van Long wetland.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-tam-coc-garden',
            'category_slug' => 'ninh-binh',
            'star_rating' => 3,
            'title' => 'Tam Coc Garden — boutique gần Tam Cốc',
            'slug' => 'tam-coc-garden-ninh-binh',
            'price_from' => 1600000,
            'location_label' => 'Tam Cốc, Ninh Bình',
            'summary' => 'Boutique nhỏ gần cánh đồng lúa và bến thuyền Tam Cốc.',
            'attrs' => [
                'property_type' => 'boutique',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Tam Coc, Ninh Binh',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-tam-coc-garden-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 1600000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Tam Coc Garden',
                'summary' => 'Small boutique stay near Tam Coc rice fields.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-vinpearl-ha-long',
            'category_slug' => 'ha-long-cat-ba',
            'star_rating' => 5,
            'title' => 'Vinpearl Resort & Spa Hạ Long',
            'slug' => 'vinpearl-resort-spa-ha-long',
            'price_from' => 3200000,
            'location_label' => 'Đảo Rều, Hạ Long',
            'summary' => 'Resort đất liền / đảo gần vịnh — ngủ bờ trước hoặc sau cruise.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Reu Island, Ha Long, Quang Ninh',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-vinpearl-ha-long-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 3200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Vinpearl Resort & Spa Halong',
                'summary' => 'Shore resort near Halong Bay, before or after an overnight cruise.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-cat-ba-island-hotel',
            'category_slug' => 'ha-long-cat-ba',
            'star_rating' => 4,
            'title' => 'Khách sạn trung tâm đảo Cát Bà',
            'slug' => 'khach-san-trung-tam-dao-cat-ba',
            'price_from' => 1200000,
            'location_label' => 'Thị trấn Cát Bà',
            'summary' => 'Lưu trú trên đảo — khác cabin ngủ vịnh.',
            'attrs' => [
                'property_type' => 'hotel',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Cat Ba town, Hai Phong',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-cat-ba-island-hotel-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 1200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Cat Ba town hotel',
                'summary' => 'Island-town hotel, distinct from overnight bay cabins.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-hotel-de-la-coupole-sapa',
            'category_slug' => 'sa-pa',
            'star_rating' => 5,
            'title' => 'Hotel de la Coupole — MGallery Sa Pa',
            'slug' => 'hotel-de-la-coupole-sapa',
            'price_from' => 3800000,
            'location_label' => 'Thị trấn Sa Pa',
            'summary' => 'Khách sạn trung tâm Sa Pa — khung lưu trú mẫu.',
            'attrs' => [
                'property_type' => 'hotel',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Sapa town, Lao Cai',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-hotel-de-la-coupole-sapa-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 3800000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Hotel de la Coupole MGallery Sapa',
                'summary' => 'Central Sapa hotel sample listing.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-topas-ecolodge',
            'category_slug' => 'sa-pa',
            'star_rating' => 4,
            'title' => 'Topas Ecolodge Sa Pa',
            'slug' => 'topas-ecolodge-sapa',
            'price_from' => 4500000,
            'location_label' => 'Ngoài thị trấn Sa Pa',
            'summary' => 'Ecolodge nhìn thung lũng — hợp khách muốn yên tĩnh.',
            'attrs' => [
                'property_type' => 'bungalow',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Thanh Kim, Sapa, Lao Cai',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-topas-ecolodge-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 4500000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Topas Ecolodge Sapa',
                'summary' => 'Valley-view ecolodge outside Sapa town.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-sapa-village-homestay',
            'category_slug' => 'sa-pa',
            'star_rating' => 2,
            'title' => 'Homestay bản làng Sa Pa',
            'slug' => 'homestay-ban-lang-sa-pa',
            'price_from' => 450000,
            'location_label' => 'Tả Van / Lao Chải',
            'summary' => 'Ngủ nhà dân bản làng — trải nghiệm khác khách sạn thị trấn.',
            'attrs' => [
                'property_type' => 'homestay',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Ta Van, Sapa, Lao Cai',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-sapa-village-homestay-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 450000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Sapa village homestay',
                'summary' => 'Village homestay around Ta Van or Lao Chai.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-ha-giang-homestay',
            'category_slug' => 'ha-giang',
            'star_rating' => 2,
            'title' => 'Homestay / nhà nghỉ Hà Giang',
            'slug' => 'homestay-ha-giang',
            'price_from' => 400000,
            'location_label' => 'TP. Hà Giang / Đồng Văn',
            'summary' => 'Chỗ ngủ cho khách đi vòng cung đá — khung mẫu.',
            'attrs' => [
                'property_type' => 'homestay',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Ha Giang',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-ha-giang-homestay-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 400000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Ha Giang homestay',
                'summary' => 'Sample stay for the Ha Giang loop.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-la-residence-hue',
            'category_slug' => 'hue',
            'star_rating' => 5,
            'title' => 'La Residence Hue Hotel & Spa',
            'slug' => 'la-residence-hue',
            'price_from' => 3500000,
            'location_label' => 'Bờ nam sông Hương, Huế',
            'summary' => 'Boutique heritage bên sông Hương.',
            'attrs' => [
                'property_type' => 'boutique',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Hue',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-la-residence-hue-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 3500000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'La Residence Hue Hotel & Spa',
                'summary' => 'Heritage boutique on the Perfume River.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-furama-resort-danang',
            'category_slug' => 'da-nang-hoi-an',
            'star_rating' => 5,
            'title' => 'Furama Resort Danang',
            'slug' => 'furama-resort-danang',
            'price_from' => 3800000,
            'location_label' => 'Bãi biển Mỹ Khê, Đà Nẵng',
            'summary' => 'Resort biển Đà Nẵng — khung lưu trú mẫu.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Vo Nguyen Giap, Da Nang',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-furama-resort-danang-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 3800000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Furama Resort Danang',
                'summary' => 'Beach resort sample listing in Da Nang.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-anantara-hoi-an',
            'category_slug' => 'da-nang-hoi-an',
            'star_rating' => 5,
            'title' => 'Anantara Hoi An Resort',
            'slug' => 'anantara-hoi-an-resort',
            'price_from' => 4200000,
            'location_label' => 'Bờ sông Thu Bồn, Hội An',
            'summary' => 'Resort gần phố cổ Hội An.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Hoi An, Quang Nam',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-anantara-hoi-an-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 4200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Anantara Hoi An Resort',
                'summary' => 'Riverside resort near Hoi An Ancient Town.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-six-senses-ninh-van-bay',
            'category_slug' => 'nha-trang',
            'star_rating' => 5,
            'title' => 'Six Senses Ninh Van Bay',
            'slug' => 'six-senses-ninh-van-bay',
            'price_from' => 12000000,
            'location_label' => 'Vịnh Ninh Vân, gần Nha Trang',
            'summary' => 'Resort vịnh riêng — phân khúc siêu cao cấp.',
            'attrs' => [
                'property_type' => 'villa',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Ninh Van Bay, Khanh Hoa',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-six-senses-ninh-van-bay-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 12000000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Six Senses Ninh Van Bay',
                'summary' => 'Private-bay luxury resort near Nha Trang.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-nha-trang-beach-hotel',
            'category_slug' => 'nha-trang',
            'star_rating' => 4,
            'title' => 'Khách sạn biển Trần Phú, Nha Trang',
            'slug' => 'khach-san-bien-tran-phu-nha-trang',
            'price_from' => 1800000,
            'location_label' => 'Trần Phú, Nha Trang',
            'summary' => 'Khách sạn mặt biển trung tâm — khung mẫu.',
            'attrs' => [
                'property_type' => 'hotel',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Tran Phu, Nha Trang',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-nha-trang-beach-hotel-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 1800000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Nha Trang beachfront hotel',
                'summary' => 'Central beachfront hotel sample in Nha Trang.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-dalat-palace',
            'category_slug' => 'da-lat',
            'star_rating' => 5,
            'title' => 'Dalat Palace Heritage Hotel',
            'slug' => 'dalat-palace-heritage-hotel',
            'price_from' => 3200000,
            'location_label' => 'Trung tâm Đà Lạt',
            'summary' => 'Khách sạn di sản trung tâm Đà Lạt.',
            'attrs' => [
                'property_type' => 'hotel',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Da Lat, Lam Dong',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-dalat-palace-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 3200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Dalat Palace Heritage Hotel',
                'summary' => 'Heritage hotel in central Da Lat.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-park-hyatt-saigon',
            'category_slug' => 'tp-ho-chi-minh',
            'star_rating' => 5,
            'title' => 'Park Hyatt Saigon',
            'slug' => 'park-hyatt-saigon',
            'price_from' => 5500000,
            'location_label' => 'Quận 1, TP. Hồ Chí Minh',
            'summary' => 'Khách sạn trung tâm cửa ngõ miền Nam.',
            'attrs' => [
                'property_type' => 'hotel',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'District 1, Ho Chi Minh City',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-park-hyatt-saigon-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 5500000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Park Hyatt Saigon',
                'summary' => 'Central hotel in Ho Chi Minh City District 1.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-hcmc-district1-boutique',
            'category_slug' => 'tp-ho-chi-minh',
            'star_rating' => 4,
            'title' => 'Boutique Quận 1, Sài Gòn',
            'slug' => 'boutique-quan-1-sai-gon',
            'price_from' => 1800000,
            'location_label' => 'Quận 1, TP. Hồ Chí Minh',
            'summary' => 'Boutique tầm trung cho khách inbound ở Sài Gòn.',
            'attrs' => [
                'property_type' => 'boutique',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'District 1, Ho Chi Minh City',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-hcmc-district1-boutique-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 1800000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'District 1 boutique hotel Saigon',
                'summary' => 'Mid-range District 1 boutique for inbound guests.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-azerai-can-tho',
            'category_slug' => 'mekong-can-tho',
            'star_rating' => 5,
            'title' => 'Azerai Can Tho',
            'slug' => 'azerai-can-tho',
            'price_from' => 4800000,
            'location_label' => 'Cồn Ấu, Cần Thơ',
            'summary' => 'Resort đảo trên sông — ngủ bờ Mekong, không phải cruise.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Can Tho',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-azerai-can-tho-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 4800000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'Azerai Can Tho',
                'summary' => 'Island resort on the river — shore stay, not a cruise.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-intercontinental-phu-quoc',
            'category_slug' => 'phu-quoc',
            'star_rating' => 5,
            'title' => 'InterContinental Phu Quoc Long Beach Resort',
            'slug' => 'intercontinental-phu-quoc-long-beach',
            'price_from' => 6500000,
            'location_label' => 'Bãi Dài, Phú Quốc',
            'summary' => 'Resort biển Phú Quốc — khung mẫu chặng nghỉ cuối.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Bai Dai, Phu Quoc',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-intercontinental-phu-quoc-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 6500000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'InterContinental Phu Quoc Long Beach Resort',
                'summary' => 'Phu Quoc beach resort sample for the closing beach stay.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'stay-jw-marriott-phu-quoc',
            'category_slug' => 'phu-quoc',
            'star_rating' => 5,
            'title' => 'JW Marriott Phu Quoc Emerald Bay',
            'slug' => 'jw-marriott-phu-quoc-emerald-bay',
            'price_from' => 7200000,
            'location_label' => 'Bãi Khem, Phú Quốc',
            'summary' => 'Resort vịnh phía Nam đảo.',
            'attrs' => [
                'property_type' => 'resort',
                'check_in' => '14:00',
                'check_out' => '12:00',
                'amenities' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                    'Lễ tân',
                ],
                'highlight_badges' => [
                    'WiFi miễn phí',
                    'Điều hoà',
                ],
                'address' => 'Bai Khem, Phu Quoc',
            ],
            'cluster' => 'stay',
            'country_slug' => 'viet-nam',
            'options' => [
                [
                    'code' => 'stay-jw-marriott-phu-quoc-std',
                    'name' => 'Hạng phòng tiêu chuẩn',
                    'price_from' => 7200000,
                    'capacity' => 2,
                    'amenities' => [
                        'Wi-Fi',
                        'Điều hoà',
                    ],
                    'attrs' => [
                        'unit_type' => 'hotel_room',
                    ],
                ],
            ],
            'content' => '<p>Khung lưu trú mẫu — nội dung chi tiết sẽ được bổ sung sau.</p>',
            'en' => [
                'title' => 'JW Marriott Phu Quoc Emerald Bay',
                'summary' => 'South-island bay resort on Phu Quoc.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hanoi-old-quarter-walk',
            'category_slug' => 'ha-noi-tham-quan',
            'title' => 'Đi bộ phố cổ Hà Nội & Hồ Gươm',
            'slug' => 'di-bo-pho-co-ha-noi-ho-guom',
            'price_from' => 450000,
            'location_label' => 'Hoàn Kiếm, Hà Nội',
            'summary' => 'Nửa ngày đi bộ có hướng dẫn — hoạt động lẻ, không phải tour Hà Nội nhiều ngày.',
            'attrs' => [
                'duration_hours' => 3.5,
                'activity' => 'walking',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi Old Quarter and Hoan Kiem walking',
                'summary' => 'Half-day guided walk, not a multi-day Hanoi tour.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hanoi-cyclo',
            'category_slug' => 'ha-noi-tham-quan',
            'title' => 'Xích lô phố cổ Hà Nội',
            'slug' => 'xich-lo-pho-co-ha-noi',
            'price_from' => 350000,
            'location_label' => 'Phố cổ Hà Nội',
            'summary' => 'Vòng xích lô khoảng 1 giờ quanh 36 phố phường.',
            'attrs' => [
                'duration_hours' => 1,
                'activity' => 'cyclo',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi Old Quarter cyclo',
                'summary' => 'About one hour cyclo loop in the Old Quarter.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hanoi-ethnology',
            'category_slug' => 'ha-noi-tham-quan',
            'title' => 'Bảo tàng Dân tộc học Việt Nam',
            'slug' => 'bao-tang-dan-toc-hoc-viet-nam',
            'price_from' => 280000,
            'location_label' => 'Cầu Giấy, Hà Nội',
            'summary' => 'Vé và hướng dẫn tham quan bảo tàng — nửa ngày.',
            'attrs' => [
                'duration_hours' => 2.5,
                'activity' => 'museum',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Vietnam Museum of Ethnology visit',
                'summary' => 'Museum visit with ticket support.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => true,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hanoi-street-food',
            'category_slug' => 'ha-noi-am-thuc-dem',
            'title' => 'Street food Hà Nội buổi tối',
            'slug' => 'street-food-ha-noi-buoi-toi',
            'price_from' => 650000,
            'location_label' => 'Phố cổ Hà Nội',
            'summary' => 'Đi ăn tối nhiều điểm — khác dịch vụ đặt bàn nhà hàng.',
            'attrs' => [
                'duration_hours' => 3.5,
                'activity' => 'food',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi evening street food tour',
                'summary' => 'Evening tasting walk, distinct from restaurant reservations.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hanoi-cooking',
            'category_slug' => 'ha-noi-am-thuc-dem',
            'title' => 'Lớp nấu ăn Hà Nội',
            'slug' => 'lop-nau-an-ha-noi',
            'price_from' => 750000,
            'location_label' => 'Hà Nội',
            'summary' => 'Workshop nấu món Bắc — nửa ngày, có đi chợ hoặc không tùy gói.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'cooking',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi cooking class',
                'summary' => 'Northern Vietnamese cooking workshop.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hanoi-water-puppet',
            'category_slug' => 'ha-noi-am-thuc-dem',
            'title' => 'Vé múa rối nước Thăng Long',
            'slug' => 've-mua-roi-nuoc-thang-long',
            'price_from' => 200000,
            'location_label' => 'Đinh Tiên Hoàng, Hà Nội',
            'summary' => 'Vé xem show tối — trải nghiệm đêm đặc trưng thủ đô.',
            'attrs' => [
                'duration_hours' => 1,
                'activity' => 'show',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Thang Long water puppet tickets',
                'summary' => 'Evening water puppet show tickets.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-perfume-pagoda',
            'category_slug' => 'ngoai-o-ha-noi',
            'title' => 'Chùa Hương trong ngày từ Hà Nội',
            'slug' => 'chua-huong-trong-ngay-tu-ha-noi',
            'price_from' => 950000,
            'location_label' => 'Mỹ Đức, Hà Nội',
            'summary' => 'Đi trong ngày: thuyền suối Yến và chùa Hương. Về Hà Nội buổi chiều.',
            'attrs' => [
                'duration_hours' => 8,
                'activity' => 'day_trip',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Perfume Pagoda day trip from Hanoi',
                'summary' => 'Day trip by boat to the Perfume Pagoda.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-bat-trang',
            'category_slug' => 'ngoai-o-ha-noi',
            'title' => 'Làng gốm Bát Tràng nửa ngày',
            'slug' => 'lang-gom-bat-trang-nua-ngay',
            'price_from' => 450000,
            'location_label' => 'Bát Tràng, Hà Nội',
            'summary' => 'Workshop gốm và tham quan làng nghề.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'craft',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Bat Trang pottery half day',
                'summary' => 'Pottery workshop in Bat Trang village.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-duong-lam',
            'category_slug' => 'ngoai-o-ha-noi',
            'title' => 'Làng cổ Đường Lâm trong ngày',
            'slug' => 'lang-co-duong-lam-trong-ngay',
            'price_from' => 850000,
            'location_label' => 'Sơn Tây, Hà Nội',
            'summary' => 'Làng cổ ngoại thành — kiến trúc đất và đời sống làng Bắc Bộ.',
            'attrs' => [
                'duration_hours' => 7,
                'activity' => 'day_trip',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Duong Lam ancient village day trip',
                'summary' => 'Ancient village day trip west of Hanoi.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-trang-an-boat',
            'category_slug' => 'ninh-binh-trong-ngay',
            'title' => 'Thuyền Tràng An',
            'slug' => 'thuyen-trang-an',
            'price_from' => 350000,
            'location_label' => 'Tràng An, Ninh Bình',
            'summary' => 'Vé thuyền tuyến Tràng An — dành cho khách đã ở Ninh Bình.',
            'attrs' => [
                'duration_hours' => 3,
                'activity' => 'boat',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Trang An boat trip',
                'summary' => 'Trang An boat ticket for guests already in Ninh Binh.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-tam-coc-cycling',
            'category_slug' => 'ninh-binh-trong-ngay',
            'title' => 'Tam Cốc thuyền & đạp xe',
            'slug' => 'tam-coc-thuyen-dap-xe',
            'price_from' => 550000,
            'location_label' => 'Tam Cốc, Ninh Bình',
            'summary' => 'Thuyền Tam Cốc kết hợp đạp xe đồng lúa.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'boat_cycle',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Tam Coc boat and cycling',
                'summary' => 'Tam Coc boat ride plus countryside cycling.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => true,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-ninh-binh-day-hanoi',
            'category_slug' => 'ninh-binh-trong-ngay',
            'title' => 'Ninh Bình trong ngày từ Hà Nội',
            'slug' => 'ninh-binh-trong-ngay-tu-ha-noi',
            'price_from' => 1250000,
            'location_label' => 'Hà Nội → Ninh Bình',
            'summary' => 'Hoa Lư, thuyền, Hang Múa — về Hà Nội trong ngày. Không ngủ đêm.',
            'attrs' => [
                'duration_hours' => 10,
                'activity' => 'day_trip',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Ninh Binh day trip from Hanoi',
                'summary' => 'Hoa Lu, boat and Mua Cave as a day trip from Hanoi.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-halong-day-cruise',
            'category_slug' => 'ha-long-cat-ba-trong-ngay',
            'title' => 'Du thuyền Hạ Long trong ngày',
            'slug' => 'du-thuyen-ha-long-trong-ngay',
            'price_from' => 1450000,
            'location_label' => 'Vịnh Hạ Long',
            'summary' => 'Cruise ngày, về bờ buổi chiều — không ngủ đêm. Cruise qua đêm xem trang Du thuyền.',
            'attrs' => [
                'duration_hours' => 8,
                'activity' => 'day_cruise',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Halong Bay day cruise',
                'summary' => 'Day cruise only; overnight cruises live on the Cruises pages.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-lan-ha-day-kayak',
            'category_slug' => 'ha-long-cat-ba-trong-ngay',
            'title' => 'Kayak vịnh Lan Hạ trong ngày',
            'slug' => 'kayak-vinh-lan-ha-trong-ngay',
            'price_from' => 850000,
            'location_label' => 'Vịnh Lan Hạ / Cát Bà',
            'summary' => 'Kayak và đảo nhỏ trong ngày — không thay cruise ngủ đêm.',
            'attrs' => [
                'duration_hours' => 6,
                'activity' => 'kayak',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Lan Ha Bay day kayak',
                'summary' => 'Day kayaking on Lan Ha Bay.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-fansipan',
            'category_slug' => 'sa-pa-trong-ngay',
            'title' => 'Vé cáp treo Fansipan',
            'slug' => 've-cap-treo-fansipan',
            'price_from' => 850000,
            'location_label' => 'Sa Pa, Lào Cai',
            'summary' => 'Vé cáp treo lên đỉnh Fansipan — hoạt động trong ngày tại Sa Pa.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'cable_car',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Fansipan cable car tickets',
                'summary' => 'Fansipan cable car tickets for a Sapa day.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-cat-cat',
            'category_slug' => 'sa-pa-trong-ngay',
            'title' => 'Bản Cát Cát nửa ngày',
            'slug' => 'ban-cat-cat-nua-ngay',
            'price_from' => 250000,
            'location_label' => 'Cát Cát, Sa Pa',
            'summary' => 'Vé bản và tham quan nửa ngày gần thị trấn.',
            'attrs' => [
                'duration_hours' => 3,
                'activity' => 'village',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Cat Cat village half day',
                'summary' => 'Half-day visit to Cat Cat village.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-sapa-village-halfday',
            'category_slug' => 'sa-pa-trong-ngay',
            'title' => 'Đi bản Lao Chải — Tả Van nửa ngày',
            'slug' => 'di-ban-lao-chai-ta-van-nua-ngay',
            'price_from' => 650000,
            'location_label' => 'Sa Pa',
            'summary' => 'Đi bộ bản nửa ngày — khác trekking Sa Pa nhiều ngày trên trang Tour.',
            'attrs' => [
                'duration_hours' => 5,
                'activity' => 'trek',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Lao Chai Ta Van half-day walk',
                'summary' => 'Half-day village walk, not a multi-day Sapa trek.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hue-imperial',
            'category_slug' => 'hue-di-san',
            'title' => 'Vé Đại Nội Huế',
            'slug' => 've-dai-noi-hue',
            'price_from' => 250000,
            'location_label' => 'Kinh thành Huế',
            'summary' => 'Vé tham quan Đại Nội — có thể kèm hướng dẫn.',
            'attrs' => [
                'duration_hours' => 2.5,
                'activity' => 'heritage',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hue Imperial City tickets',
                'summary' => 'Imperial City entrance with optional guide.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hue-perfume-river',
            'category_slug' => 'hue-di-san',
            'title' => 'Thuyền sông Hương buổi chiều',
            'slug' => 'thuyen-song-huong-buoi-chieu',
            'price_from' => 450000,
            'location_label' => 'Sông Hương, Huế',
            'summary' => 'Thuyền sông, có thể kết hợp ca Huế tùy gói.',
            'attrs' => [
                'duration_hours' => 2,
                'activity' => 'boat',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Perfume River afternoon boat',
                'summary' => 'Perfume River boat, optional royal music.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hue-royal-tombs',
            'category_slug' => 'hue-di-san',
            'title' => 'Lăng Tự Đức & Khải Định',
            'slug' => 'lang-tu-duc-khai-dinh',
            'price_from' => 550000,
            'location_label' => 'Huế',
            'summary' => 'Cụm lăng tẩm nửa ngày — vé và xe nội thành.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'heritage',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Tu Duc and Khai Dinh tombs',
                'summary' => 'Half-day royal tombs visit.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-ba-na',
            'category_slug' => 'hoi-an-da-nang',
            'title' => 'Vé Bà Nà Hills & Cầu Vàng',
            'slug' => 've-ba-na-hills-cau-vang',
            'price_from' => 950000,
            'location_label' => 'Bà Nà, Đà Nẵng',
            'summary' => 'Vé cáp treo và công viên Bà Nà — trong ngày từ Đà Nẵng / Hội An.',
            'attrs' => [
                'duration_hours' => 7,
                'activity' => 'cable_car',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Ba Na Hills and Golden Bridge tickets',
                'summary' => 'Ba Na Hills cable car and park tickets.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hoi-an-old-town',
            'category_slug' => 'hoi-an-da-nang',
            'title' => 'Vé tham quan phố cổ Hội An',
            'slug' => 've-tham-quan-pho-co-hoi-an',
            'price_from' => 120000,
            'location_label' => 'Hội An',
            'summary' => 'Vé di sản phố cổ — tham quan tự túc hoặc kèm hướng dẫn.',
            'attrs' => [
                'duration_hours' => 3,
                'activity' => 'heritage',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hoi An Ancient Town ticket',
                'summary' => 'Ancient Town heritage ticket.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hoi-an-lantern-boat',
            'category_slug' => 'hoi-an-da-nang',
            'title' => 'Thuyền hoa đăng sông Hoài',
            'slug' => 'thuyen-hoa-dang-song-hoai',
            'price_from' => 150000,
            'location_label' => 'Sông Hoài, Hội An',
            'summary' => 'Thuyền tối thả hoa đăng — trải nghiệm đêm Hội An.',
            'attrs' => [
                'duration_hours' => 0.5,
                'activity' => 'boat',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hoai River lantern boat',
                'summary' => 'Evening lantern boat on the Hoai River.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hoi-an-cooking',
            'category_slug' => 'hoi-an-da-nang',
            'title' => 'Lớp nấu ăn Hội An',
            'slug' => 'lop-nau-an-hoi-an',
            'price_from' => 700000,
            'location_label' => 'Hội An',
            'summary' => 'Workshop ẩm thực Hội An — nửa ngày.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'cooking',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hoi An cooking class',
                'summary' => 'Hoi An cooking workshop.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-my-son',
            'category_slug' => 'hoi-an-da-nang',
            'title' => 'Mỹ Sơn trong ngày từ Hội An',
            'slug' => 'my-son-trong-ngay-tu-hoi-an',
            'price_from' => 750000,
            'location_label' => 'Mỹ Sơn, Quảng Nam',
            'summary' => 'Thánh địa Mỹ Sơn nửa ngày hoặc trong ngày.',
            'attrs' => [
                'duration_hours' => 5,
                'activity' => 'heritage',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'My Son day trip from Hoi An',
                'summary' => 'My Son sanctuary as a half or full day.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-cu-chi',
            'category_slug' => 'nam-bo-trong-ngay',
            'title' => 'Địa đạo Củ Chi trong ngày',
            'slug' => 'dia-dao-cu-chi-trong-ngay',
            'price_from' => 650000,
            'location_label' => 'Củ Chi, TP. Hồ Chí Minh',
            'summary' => 'Tour trong ngày từ trung tâm Sài Gòn.',
            'attrs' => [
                'duration_hours' => 6,
                'activity' => 'day_trip',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Cu Chi Tunnels day trip',
                'summary' => 'Day trip from central Ho Chi Minh City.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-mekong-day-hcmc',
            'category_slug' => 'nam-bo-trong-ngay',
            'title' => 'Mekong trong ngày từ Sài Gòn',
            'slug' => 'mekong-trong-ngay-tu-sai-gon',
            'price_from' => 850000,
            'location_label' => 'Mỹ Tho / Bến Tre',
            'summary' => 'Sông nước trong ngày — không ngủ đêm. Cruise Mekong nhiều ngày xem trang Du thuyền.',
            'attrs' => [
                'duration_hours' => 8,
                'activity' => 'day_trip',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Mekong day trip from Ho Chi Minh City',
                'summary' => 'Day trip only; overnight Mekong cruises are listed under Cruises.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hcmc-city',
            'category_slug' => 'nam-bo-trong-ngay',
            'title' => 'Tham quan Sài Gòn nửa ngày',
            'slug' => 'tham-quan-sai-gon-nua-ngay',
            'price_from' => 550000,
            'location_label' => 'Quận 1, TP. Hồ Chí Minh',
            'summary' => 'Các điểm trung tâm nửa ngày — hoạt động lẻ khi đã có khách sạn.',
            'attrs' => [
                'duration_hours' => 4,
                'activity' => 'city',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Ho Chi Minh City half-day tour',
                'summary' => 'Half-day city highlights.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-vinpearl-nha-trang',
            'category_slug' => 'bien-dao-ve',
            'title' => 'Vé Vinpearl / cáp treo Nha Trang',
            'slug' => 've-vinpearl-cap-treo-nha-trang',
            'price_from' => 950000,
            'location_label' => 'Hòn Tre, Nha Trang',
            'summary' => 'Vé vui chơi đảo — khi khách đã nghỉ Nha Trang.',
            'attrs' => [
                'duration_hours' => 6,
                'activity' => 'theme_park',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Vinpearl Nha Trang cable car tickets',
                'summary' => 'Island park tickets for guests staying in Nha Trang.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-hon-thom',
            'category_slug' => 'bien-dao-ve',
            'title' => 'Cáp treo Hòn Thơm Phú Quốc',
            'slug' => 'cap-treo-hon-thom-phu-quoc',
            'price_from' => 700000,
            'location_label' => 'An Thới, Phú Quốc',
            'summary' => 'Vé cáp treo vượt biển phía Nam đảo.',
            'attrs' => [
                'duration_hours' => 5,
                'activity' => 'cable_car',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hon Thom cable car Phu Quoc',
                'summary' => 'South-island cable car tickets.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'exp-pq-snorkel',
            'category_slug' => 'bien-dao-ve',
            'title' => 'Snorkel / cano đảo Phú Quốc trong ngày',
            'slug' => 'snorkel-cano-dao-phu-quoc',
            'price_from' => 850000,
            'location_label' => 'Phú Quốc',
            'summary' => 'Tour biển trong ngày — không thay tour nghỉ dưỡng nhiều ngày.',
            'attrs' => [
                'duration_hours' => 7,
                'activity' => 'snorkel',
            ],
            'cluster' => 'experience',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Phu Quoc island snorkel day trip',
                'summary' => 'Day boat and snorkel, not a multi-day beach package.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-evisa-standard',
            'category_slug' => 'visa-nhap-canh',
            'title' => 'E-visa Việt Nam tiêu chuẩn',
            'slug' => 'e-visa-viet-nam-tieu-chuan',
            'price_from' => 1050000,
            'location_label' => 'Nhập cảnh Việt Nam',
            'summary' => 'Hỗ trợ hồ sơ e-visa diện phổ thông — khung mẫu, lệ phí nhà nước tách khi báo giá.',
            'attrs' => [
                'service_type' => 'evisa',
                'processing' => 'standard',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Vietnam e-visa standard',
                'summary' => 'Standard e-visa assistance; government fee confirmed at quote.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => true,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-evisa-urgent',
            'category_slug' => 'visa-nhap-canh',
            'title' => 'E-visa Việt Nam khẩn',
            'slug' => 'e-visa-viet-nam-khan',
            'price_from' => 1850000,
            'location_label' => 'Nhập cảnh Việt Nam',
            'summary' => 'Hồ sơ e-visa xử lý nhanh trước ngày bay.',
            'attrs' => [
                'service_type' => 'evisa',
                'processing' => 'urgent',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Vietnam e-visa urgent',
                'summary' => 'Urgent e-visa handling before departure.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-fast-track-noibai',
            'category_slug' => 'fast-track-san-bay',
            'title' => 'Fast track sân bay Nội Bài',
            'slug' => 'fast-track-san-bay-noi-bai',
            'price_from' => 650000,
            'location_label' => 'Sân bay Nội Bài (HAN)',
            'summary' => 'Ưu tiên nhập hoặc xuất cảnh — khác xe đưa đón.',
            'attrs' => [
                'service_type' => 'fast_track',
                'airport' => 'HAN',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Noi Bai airport fast track',
                'summary' => 'Arrival or departure fast track, separate from car transfer.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-fast-track-south',
            'category_slug' => 'fast-track-san-bay',
            'title' => 'Fast track Tân Sơn Nhất / Đà Nẵng / Phú Quốc',
            'slug' => 'fast-track-tan-son-nhat-da-nang-phu-quoc',
            'price_from' => 650000,
            'location_label' => 'SGN / DAD / PQC / CXR',
            'summary' => 'Fast track các cửa ngõ còn lại trên hành trình.',
            'attrs' => [
                'service_type' => 'fast_track',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Fast track SGN / DAD / PQC',
                'summary' => 'Fast track at other Vietnam gateways.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-transfer-noibai-hanoi',
            'category_slug' => 'dua-don-san-bay',
            'title' => 'Đưa đón Nội Bài ↔ trung tâm Hà Nội',
            'slug' => 'dua-don-noi-bai-trung-tam-ha-noi',
            'price_from' => 350000,
            'location_label' => 'Nội Bài ↔ Hà Nội',
            'summary' => 'Xe đón tiễn sân bay — theo dõi chuyến bay. Không gồm vé máy bay.',
            'attrs' => [
                'service_type' => 'airport_transfer',
                'airport' => 'HAN',
            ],
            'options' => [
                [
                    'code' => 'han-tf-sedan',
                    'name' => 'Sedan 1–3 khách',
                    'price_from' => 350000,
                ],
                [
                    'code' => 'han-tf-van',
                    'name' => 'Van 4–7 khách',
                    'price_from' => 490000,
                ],
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Noi Bai airport transfer to Hanoi',
                'summary' => 'Airport car transfer with flight tracking.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-transfer-dad',
            'category_slug' => 'dua-don-san-bay',
            'title' => 'Đưa đón sân bay Đà Nẵng',
            'slug' => 'dua-don-san-bay-da-nang',
            'price_from' => 250000,
            'location_label' => 'DAD ↔ Đà Nẵng / Hội An',
            'summary' => 'Xe sân bay Đà Nẵng về khách sạn Đà Nẵng hoặc Hội An.',
            'attrs' => [
                'service_type' => 'airport_transfer',
                'airport' => 'DAD',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Da Nang airport transfer',
                'summary' => 'Transfer from Da Nang airport to Da Nang or Hoi An.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-transfer-sgn',
            'category_slug' => 'dua-don-san-bay',
            'title' => 'Đưa đón sân bay Tân Sơn Nhất',
            'slug' => 'dua-don-san-bay-tan-son-nhat',
            'price_from' => 280000,
            'location_label' => 'SGN ↔ Quận 1',
            'summary' => 'Xe đón tiễn cửa ngõ miền Nam.',
            'attrs' => [
                'service_type' => 'airport_transfer',
                'airport' => 'SGN',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Tan Son Nhat airport transfer',
                'summary' => 'Airport transfer in Ho Chi Minh City.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-car-hn-halong',
            'category_slug' => 'xe-lien-tinh',
            'title' => 'Xe riêng Hà Nội → Hạ Long',
            'slug' => 'xe-rieng-ha-noi-ha-long',
            'price_from' => 2200000,
            'location_label' => 'Hà Nội → Hạ Long',
            'summary' => 'Xe có lái liên tỉnh ra vịnh — khác vé tàu hỏa.',
            'attrs' => [
                'service_type' => 'intercity_car',
                'from' => 'Hà Nội',
                'to' => 'Hạ Long',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Private car Hanoi to Halong',
                'summary' => 'Private road transfer to Halong, not a train ticket.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-car-hn-ninhbinh',
            'category_slug' => 'xe-lien-tinh',
            'title' => 'Xe riêng Hà Nội → Ninh Bình',
            'slug' => 'xe-rieng-ha-noi-ninh-binh',
            'price_from' => 1800000,
            'location_label' => 'Hà Nội → Ninh Bình',
            'summary' => 'Xe một chiều hoặc chờ trong ngày tùy gói.',
            'attrs' => [
                'service_type' => 'intercity_car',
                'from' => 'Hà Nội',
                'to' => 'Ninh Bình',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Private car Hanoi to Ninh Binh',
                'summary' => 'Private car to Ninh Binh.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-limo-hn-sapa',
            'category_slug' => 'xe-lien-tinh',
            'title' => 'Limousine / xe Hà Nội → Sa Pa',
            'slug' => 'limousine-ha-noi-sa-pa',
            'price_from' => 450000,
            'location_label' => 'Hà Nội → Sa Pa',
            'summary' => 'Đường bộ lên Sa Pa — lựa chọn thay tàu Lào Cai.',
            'attrs' => [
                'service_type' => 'intercity_car',
                'from' => 'Hà Nội',
                'to' => 'Sa Pa',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi to Sapa limousine or car',
                'summary' => 'Road transfer to Sapa as an alternative to the train.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-car-driver-hanoi-day',
            'category_slug' => 'thue-xe-co-lai',
            'title' => 'Xe có lái theo ngày tại Hà Nội',
            'slug' => 'xe-co-lai-theo-ngay-ha-noi',
            'price_from' => 1400000,
            'location_label' => 'Hà Nội',
            'summary' => 'Xe và tài xế 8–10 giờ — khách tự do lịch, không kèm HDV.',
            'attrs' => [
                'service_type' => 'car_with_driver',
            ],
            'options' => [
                [
                    'code' => 'hn-car-4',
                    'name' => 'Sedan 4 chỗ / ngày',
                    'price_from' => 1400000,
                ],
                [
                    'code' => 'hn-car-7',
                    'name' => 'Van 7 chỗ / ngày',
                    'price_from' => 1800000,
                ],
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi car with driver full day',
                'summary' => 'Full-day car and driver without a guide.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-car-driver-intercity',
            'category_slug' => 'thue-xe-co-lai',
            'title' => 'Xe có lái liên tỉnh theo ngày',
            'slug' => 'xe-co-lai-lien-tinh-theo-ngay',
            'price_from' => 2200000,
            'location_label' => 'Toàn quốc',
            'summary' => 'Thuê xe có lái nhiều ngày cho hành trình tự túc.',
            'attrs' => [
                'service_type' => 'car_with_driver',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Intercity car with driver',
                'summary' => 'Multi-day car and driver for independent itineraries.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-guide-en-hanoi',
            'category_slug' => 'huong-dan-vien',
            'title' => 'HDV tiếng Anh tại Hà Nội (theo ngày)',
            'slug' => 'hdv-tieng-anh-ha-noi-theo-ngay',
            'price_from' => 1200000,
            'location_label' => 'Hà Nội',
            'summary' => 'Thuê HDV riêng theo ngày — không phải tour đóng sẵn.',
            'attrs' => [
                'service_type' => 'private_guide',
                'language' => 'en',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'English-speaking guide in Hanoi',
                'summary' => 'Private guide hire, not a packaged tour.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-guide-multilang',
            'category_slug' => 'huong-dan-vien',
            'title' => 'HDV Pháp / Nhật / Hàn / Trung',
            'slug' => 'hdv-phap-nhat-han-trung',
            'price_from' => 1600000,
            'location_label' => 'Hà Nội và toàn quốc',
            'summary' => 'HDV theo ngôn ngữ thị trường inbound chính.',
            'attrs' => [
                'service_type' => 'private_guide',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'French, Japanese, Korean or Chinese guide',
                'summary' => 'Guides for key inbound language markets.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-esim',
            'category_slug' => 'sim-esim',
            'title' => 'eSIM / SIM du lịch Việt Nam',
            'slug' => 'esim-sim-du-lich-viet-nam',
            'price_from' => 250000,
            'location_label' => 'Nhận tại sân bay hoặc eSIM',
            'summary' => 'Gói data cho khách nước ngoài — khung mẫu theo số ngày.',
            'attrs' => [
                'service_type' => 'esim',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Vietnam travel eSIM or SIM',
                'summary' => 'Data pack for foreign visitors.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-insurance',
            'category_slug' => 'bao-hiem',
            'title' => 'Bảo hiểm du lịch inbound Việt Nam',
            'slug' => 'bao-hiem-du-lich-inbound-viet-nam',
            'price_from' => 180000,
            'location_label' => 'Toàn quốc',
            'summary' => 'Tư vấn gói bảo hiểm theo số ngày và hoạt động.',
            'attrs' => [
                'service_type' => 'insurance',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Inbound travel insurance Vietnam',
                'summary' => 'Travel insurance quoted by days and activities.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-spa-hanoi',
            'category_slug' => 'spa-wellness',
            'title' => 'Spa & massage Hà Nội',
            'slug' => 'spa-massage-ha-noi',
            'price_from' => 450000,
            'location_label' => 'Hà Nội',
            'summary' => 'Đặt lịch spa / massage — gộp wellness, không tách danh mục trùng.',
            'attrs' => [
                'service_type' => 'spa',
            ],
            'options' => [
                [
                    'code' => 'spa-60',
                    'name' => '60 phút',
                    'price_from' => 450000,
                ],
                [
                    'code' => 'spa-90',
                    'name' => '90 phút',
                    'price_from' => 650000,
                ],
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi spa and massage',
                'summary' => 'Spa booking in Hanoi.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-dining-hanoi',
            'category_slug' => 'dat-ban-am-thuc',
            'title' => 'Đặt bàn nhà hàng Hà Nội',
            'slug' => 'dat-ban-nha-hang-ha-noi',
            'price_from' => 0,
            'location_label' => 'Hà Nội',
            'summary' => 'Giữ bàn nhà hàng — khác tour street food.',
            'attrs' => [
                'service_type' => 'dining',
                'price_label' => 'Liên hệ',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi restaurant reservation',
                'summary' => 'Restaurant reservation, not a food tour.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-luggage',
            'category_slug' => 'gui-hanh-ly',
            'title' => 'Gửi & chuyển hành lý giữa thành phố',
            'slug' => 'gui-chuyen-hanh-ly-giua-thanh-pho',
            'price_from' => 150000,
            'location_label' => 'Hà Nội và liên tỉnh',
            'summary' => 'Gửi vali khi đi Sa Pa / vịnh hoặc chuyển đồ theo hành trình.',
            'attrs' => [
                'service_type' => 'luggage',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Luggage storage and city-to-city transfer',
                'summary' => 'Luggage storage or transfer along the route.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => false,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-mice-hanoi',
            'category_slug' => 'mice-doan',
            'title' => 'Mặt đất đoàn & MICE Hà Nội',
            'slug' => 'mat-dat-doan-mice-ha-noi',
            'price_from' => 0,
            'location_label' => 'Hà Nội',
            'summary' => 'Điều hành đoàn, hội nghị, gala — báo giá theo chương trình.',
            'attrs' => [
                'service_type' => 'mice',
                'price_label' => 'Liên hệ',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Hanoi group and MICE ground handling',
                'summary' => 'Ground handling for groups and MICE.',
            ],
        ],
        [
            'currency' => 'VND',
            'rating' => 4.7,
            'review_count' => 80,
            'is_featured' => true,
            'is_hot_deal' => false,
            'highlights' => [
                'Khung dịch vụ mẫu — AI bổ sung chi tiết sau',
            ],
            'inclusions' => [
                'Dịch vụ theo gói đã chọn',
                'Phí hỗ trợ ViTravel',
            ],
            'exclusions' => [
                'Chi phí cá nhân',
                'Tip',
            ],
            'notes' => [
                'Giá “từ” là tham khảo — báo giá lại theo ngày và số khách.',
            ],
            'faqs' => [
                [
                    'q' => 'Có đặt lẻ dịch vụ này không?',
                    'a' => 'Có. Gửi ngày dùng, số khách và yêu cầu — ViTravel báo giá trước khi xác nhận.',
                ],
            ],
            'code' => 'other-emergency',
            'category_slug' => 'ho-tro-khan-cap',
            'title' => 'Hỗ trợ y tế & khẩn cấp 24/7',
            'slug' => 'ho-tro-y-te-khan-cap-247',
            'price_from' => 0,
            'location_label' => 'Toàn quốc',
            'summary' => 'Một đầu mối sự cố, giấy tờ, y tế cơ bản trong hành trình.',
            'attrs' => [
                'service_type' => 'emergency',
                'availability' => '24/7',
                'price_label' => 'Liên hệ',
            ],
            'cluster' => 'other',
            'country_slug' => 'viet-nam',
            'en' => [
                'title' => 'Medical and 24/7 emergency support',
                'summary' => 'Single contact for incidents and basic medical help.',
            ],
        ],
    ],
    'service_listing_faqs' => [
        [
            'q' => 'Giá “từ” trên trang dịch vụ có phải giá cố định không?',
            'a' => 'Không. Đó là mức tham khảo. ViTravel báo giá lại theo ngày dùng, số khách và hạng dịch vụ trước khi xác nhận.',
        ],
        [
            'q' => 'Dịch vụ lẻ khác tour và du thuyền thế nào?',
            'a' => 'Tour là hành trình nhiều ngày. Du thuyền là cruise ngủ đêm trên vịnh hoặc Mekong. Các cụm Tàu, Máy bay, Lưu trú, Vui chơi, Dịch vụ là sản phẩm đặt riêng để ghép vào hành trình inbound.',
        ],
        [
            'q' => 'Tôi đến Hà Nội rồi đi tiếp các nơi khác thì đặt gì trước?',
            'a' => 'Thường làm e-visa, đón Nội Bài, khách sạn Hà Nội, rồi mới ghép tàu/bay, xe liên tỉnh và trải nghiệm trong ngày tại từng điểm.',
        ],
        [
            'q' => 'Có kết hợp nhiều dịch vụ trong một báo giá không?',
            'a' => 'Có. Một đầu mối gộp visa, xe, khách sạn, vé tàu/bay và trải nghiệm — form yêu cầu báo giá, chưa thanh toán trên website.',
        ],
        [
            'q' => 'Cruise ngủ đêm có nằm trong cụm Vui chơi hoặc Lưu trú không?',
            'a' => 'Không. Cruise qua đêm thuộc trang Du thuyền. Cụm Vui chơi chỉ có cruise/kayak trong ngày; Lưu trú chỉ khách sạn trên bờ.',
        ],
        [
            'q' => 'Fast track khác đưa đón sân bay thế nào?',
            'a' => 'Fast track hỗ trợ thủ tục trong nhà ga. Đưa đón là xe từ sân bay về khách sạn. Hai dịch vụ đặt riêng hoặc cùng lúc.',
        ],
    ],
];

$__companySeed = [
    'name' => 'ViTravel',
    'legal_name' => 'Công ty TNHH Du lịch ViTravel',
    'tagline' => 'Hài lòng hơn cả mong đợi',
    'slogan' => '“Hài lòng hơn cả mong đợi”',
    'license_number' => '01-2234/TCDL-GP-LHQT',
    'contact' => [
        'email' => 'hello@vitravel.vn',
        'phone' => '+84 24 3999 8888',
        'whatsapp' => '+84 912 345 678',
        'zalo' => '+84 24 3999 8888',
        'hotline_label' => 'Hotline',
    ],
    'address' => [
        'street' => '88 Xã Đàn, Đống Đa',
        'locality' => 'Hà Nội',
        'region' => 'Hà Nội',
        'postal' => '100000',
        'country' => 'VN',
    ],
    'social' => [
        'facebook' => [
            'label' => 'Facebook',
            'icon' => 'facebook',
            'url' => 'https://www.facebook.com/vitravel',
        ],
        'youtube' => [
            'label' => 'YouTube',
            'icon' => 'play',
            'url' => 'https://www.youtube.com/@vitravel',
        ],
        'instagram' => [
            'label' => 'Instagram',
            'icon' => 'photo',
            'url' => 'https://www.instagram.com/vitravel',
        ],
        'tiktok' => [
            'label' => 'TikTok',
            'icon' => 'share',
            'url' => 'https://www.tiktok.com/@vitravel',
        ],
    ],
    'schema' => [
        'available_language' => ['Vietnamese', 'English'],
        'contact_type' => 'customer service',
        'logo' => null,
    ],
    'footer' => [
        'copyright' => '© :year ViTravel. Giấy phép lữ hành quốc tế số :license.',
        'show_dmca_badge' => true,
    ],
];

return array_merge(
    $__vitravelSeed,
    $__servicesSeed,
    ['company' => $__companySeed],
    ['customize_form' => [
        'destinations_label' => [
            'vi' => 'Bạn muốn ghé thăm quốc gia nào?',
            'en' => 'Which countries would you like to visit?',
        ],
        'accommodation_label' => [
            'vi' => 'Bạn thích loại lưu trú nào?',
            'en' => 'What kind of accommodation do you prefer?',
        ],
        'budget_note' => [
            'vi' => 'Ngân sách dự kiến (chưa gồm vé máy bay quốc tế)',
            'en' => 'Estimated budget (excluding international flights)',
        ],
        'accommodation' => [
            'vi' => [
                'Tiêu chuẩn (khách sạn 3*)',
                'Cao cấp (khách sạn 4*)',
                'Sang trọng (khách sạn 5*)',
                'Nhờ tư vấn giúp tôi',
            ],
            'en' => [
                'Standard (3* hotel)',
                'Superior (4* hotel)',
                'Deluxe (5* hotel)',
                'Please advise me',
            ],
        ],
    ]],
    ['nav' => [
        'about_group' => [
            'vi' => 'Về ViTravel',
            'en' => 'About ViTravel',
        ],
        'cruise' => [
            'label' => ['vi' => 'Du thuyền', 'en' => 'Cruises'],
            'all_label' => ['vi' => 'Tất cả du thuyền', 'en' => 'All cruises'],
            'all_meta' => ['vi' => 'Xem toàn bộ lịch trình du thuyền', 'en' => 'Browse all cruise itineraries'],
            'search_hint' => ['vi' => 'Tour, điểm đến, du thuyền, cẩm nang…', 'en' => 'Tours, destinations, cruises, guides…'],
            'search_placeholder' => ['vi' => 'Tìm tour, điểm đến, du thuyền, bài viết…', 'en' => 'Search tours, destinations, cruises, articles…'],
            'hub_title' => ['vi' => 'Du thuyền', 'en' => 'Cruises'],
            'hub_subtitle' => ['vi' => 'Chọn lịch trình du thuyền phù hợp với bạn.', 'en' => 'Choose a cruise itinerary that fits you.'],
        ],
    ]],
    ['listing_hubs' => [
        'tours_hub' => [
            'vi' => ['seo_body' => 'Trang tour trọn gói của :brand tập hợp hành trình Đông Nam Á — Việt Nam, Campuchia, Lào, Thái Lan và Bali. Mỗi lịch trình do chuyên gia bản địa thiết kế và có thể tuỳ chỉnh 100%.'],
            'en' => ['seo_body' => ':brand package tours across Southeast Asia — Vietnam, Cambodia, Laos, Thailand and Bali. Every itinerary is designed by local experts and fully customisable.'],
        ],
        'cruises_hub' => [
            'vi' => ['seo_body' => 'Trang du thuyền của :brand tuyển chọn hành trình ngủ đêm trên vịnh — Hạ Long, Lan Hạ và Mekong.'],
            'en' => ['seo_body' => ':brand cruises feature overnight bay journeys — Halong, Lan Ha and the Mekong.'],
        ],
        'trains_hub' => [
            'vi' => ['seo_body' => 'Vé tàu hỏa Việt Nam qua :brand — Hà Nội đi Lào Cai (Sa Pa), Huế, Đà Nẵng, Hải Phòng và tuyến xuyên Việt. Chỉ vé đường sắt; xe limousine thuộc cụm Dịch vụ.'],
            'en' => ['seo_body' => 'Vietnam train tickets via :brand — Hanoi to Lao Cai (Sapa), Hue, Da Nang, Hai Phong and the north–south line. Rail only; limousines sit under Services.'],
        ],
        'flights_hub' => [
            'vi' => ['seo_body' => 'Vé máy bay nội địa từ Hà Nội và các chặng nối miền Trung — Nam qua :brand. Đưa đón sân bay không nằm ở cụm này.'],
            'en' => ['seo_body' => 'Domestic flights from Hanoi and onward Central–South sectors via :brand. Airport transfers are listed separately.'],
        ],
        'stays_hub' => [
            'vi' => ['seo_body' => 'Khách sạn & nơi nghỉ do :brand tuyển chọn — Hà Nội trước, rồi Ninh Bình, Hạ Long, Sa Pa, Huế, Hội An, miền Nam và Phú Quốc. Cabin du thuyền thuộc trang Du thuyền.'],
            'en' => ['seo_body' => 'Hotels curated by :brand — Hanoi first, then Ninh Binh, Halong, Sapa, Hue, Hoi An, the south and Phu Quoc. Overnight cruise cabins stay on the Cruises pages.'],
        ],
        'experiences_hub' => [
            'vi' => ['seo_body' => 'Vé vui chơi & trải nghiệm trong ngày: Hà Nội, Ninh Bình, vịnh trong ngày, Sa Pa, Huế, Hội An, miền Nam và biển đảo. Tour nhiều ngày và cruise ngủ đêm không lặp tại đây.'],
            'en' => ['seo_body' => 'Day tickets and experiences in Hanoi, Ninh Binh, the bay, Sapa, Hue, Hoi An, the south and the islands. Multi-day tours and overnight cruises are listed elsewhere.'],
        ],
        'extras_hub' => [
            'vi' => ['seo_body' => 'Dịch vụ inbound của :brand: e-visa, fast track, đưa đón sân bay, xe liên tỉnh, HDV riêng, eSIM, bảo hiểm, spa và hỗ trợ 24/7.'],
            'en' => ['seo_body' => ':brand inbound services: e-visa, fast track, airport transfers, intercity cars, private guides, eSIM, insurance, spa and 24/7 support.'],
        ],
    ]],
);
