<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();

// 1. Roles
$roles = [
    ['super_admin', 'Super Administrator'],
    ['admin', 'Administrator'],
    ['hr_manager', 'HR & Administration'],
    ['finance', 'Finance & Donations'],
    ['staff', 'Program Staff'],
];
$roleStmt = $pdo->prepare('INSERT IGNORE INTO roles (slug, name) VALUES (?, ?)');
foreach ($roles as $r) {
    $roleStmt->execute($r);
}

// 2. Initial Super Admin (only if none exists)
$superRoleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = 'super_admin' LIMIT 1")->fetchColumn();
$adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if ($adminCount === 0 && $superRoleId > 0) {
    $defaultPass = $_ENV['ADMIN_INIT_PASSWORD'] ?? 'Bhavika@2026#Admin';
    $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
    $pdo->prepare(
        'INSERT INTO admin_users (role_id, full_name, email, phone, password_hash, status) VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([
        $superRoleId,
        'Bhavika System Administrator',
        'admin@bhavikafoundation.in',
        '+91 8865944833',
        $hash,
        'active',
    ]);
}

// 3. Site Settings (Verified Foundation Details Only)
$settings = [
    'org_name' => 'Bhavika Welfare Foundation',
    'org_legal_structure' => 'Section 8 Company',
    'org_incorporation_date' => '30 July 2026',
    'org_tagline' => 'HEALING LIVES, BUILDING HOPE',
    'org_address' => 'Near Kali Chour Temple, Kathgodam Road, Haldwani, Uttarakhand, India',
    'org_phone' => '+91 8865944833',
    'org_alt_phone' => '+91 8057750966',
    'org_email' => 'bhavikawelfarefoundation@gmail.com',
    'cin_number' => 'U88900UT2026NPL021986',
    'registration_no' => '021986',
    'section8_licence_no' => '189318',
    'pan_number' => 'AAPCB0009E',
    'tan_number' => 'MRTB1083F',
    'darpan_id' => 'UK/2026/1165289',
    'ticker_text' => 'Bhavika Welfare Foundation — Healing Lives, Building Hope | Healthcare, Education & Women Empowerment across Uttarakhand.',
];
$setStmt = $pdo->prepare('INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)');
foreach ($settings as $k => $v) {
    $setStmt->execute([$k, $v]);
}

// 4. Verified Board of Directors
$directors = [
    [
        'DIR-BWF-001',
        'Babita Singh',
        'Director',
        'bhavikawelfarefoundation@gmail.com',
        '+91 8865944833',
        'Leading Bhavika Welfare Foundation\'s strategic governance, women empowerment programs, and community welfare centers across Haldwani and Uttarakhand.',
        'images/director_babita.jpg',
        '2026-07-30',
        1,
    ],
    [
        'DIR-BWF-002',
        'Brij Mohan',
        'Director',
        'bhavikawelfarefoundation@gmail.com',
        '+91 8057750966',
        'Overseeing grassroots field operations, healthcare relief outreach, elderly care visits, and community partnerships across Uttarakhand.',
        'images/director_brij_mohan.jpg',
        '2026-07-30',
        2,
    ],
];
$dirStmt = $pdo->prepare(
    'INSERT IGNORE INTO directors (director_code, full_name, designation, email, phone, bio, photo_path, appointment_date, status, display_order)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, "active", ?)'
);
foreach ($directors as $d) {
    $dirStmt->execute($d);
}

// 5. Departments
$departments = [
    ['Healthcare & Medical Relief', 'HLTH', 'Brij Mohan'],
    ['Education & Youth Literacy', 'EDU', 'Babita Singh'],
    ['Women Empowerment & Livelihoods', 'WMN', 'Babita Singh'],
    ['HR & Administration', 'HRA', 'Babita Singh'],
    ['CSR & Donor Relations', 'CSR', 'Brij Mohan'],
];
$deptStmt = $pdo->prepare('INSERT IGNORE INTO departments (name, code, head_name) VALUES (?, ?, ?)');
foreach ($departments as $dep) {
    $deptStmt->execute($dep);
}

// 6. Real Documented Projects & Activities (No fabricated metrics)
$projects = [
    [
        'BWF-PRJ-001',
        'Vriddha Ashram Elderly Care & Warmth Drive',
        'vriddha-ashram-elderly-care-drive',
        'Community Welfare',
        'Haldwani, Uttarakhand',
        'Direct Foundation Initiative',
        '2026-08-15',
        'active',
        'Regular community visits to Vriddha Ashram providing warm shawls, sweets, refreshments, companionship, and essential daily care for senior citizens.',
        'images/vriddha_ashram_gathering.jpg',
        1,
    ],
    [
        'BWF-PRJ-002',
        'Grassroots Child Medical Relief Outreach',
        'grassroots-child-medical-relief',
        'Healthcare',
        'Haldwani & Nearby Villages, Uttarakhand',
        'Direct Foundation Initiative',
        '2026-09-01',
        'active',
        'Home-visit health assessments, post-surgical wound/stoma care support, and medical aid coordination for children from underprivileged families.',
        'images/medical_aid_home_visit_1.jpg',
        1,
    ],
    [
        'BWF-PRJ-003',
        'Women Skill Development & Self-Reliance Program',
        'women-skill-development-self-reliance',
        'Women Empowerment',
        'Haldwani, Uttarakhand',
        'Direct Foundation Initiative',
        '2026-08-05',
        'active',
        'Community-level vocational training, tailoring, cottage-industry skills, and self-help group orientation to support women\'s financial independence.',
        'images/foundation_team_group.jpg',
        1,
    ],
    [
        'BWF-PRJ-004',
        'Rural Education & Digital Awareness Initiative',
        'rural-education-digital-awareness',
        'Education',
        'Haldwani, Uttarakhand',
        'Direct Foundation Initiative',
        '2026-08-20',
        'active',
        'Connecting children and youth in Haldwani and surrounding rural areas with foundational learning resources, mentoring, and basic computer awareness.',
        'images/foundation_ribbon_cutting.jpg',
        1,
    ],
];
$projStmt = $pdo->prepare(
    'INSERT IGNORE INTO csr_projects (project_code, title, slug, focus_area, location, partner_company, start_date, status, summary, cover_image, is_featured)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($projects as $p) {
    $projStmt->execute($p);
}

// 7. Real News & Updates
$news = [
    [
        'Bhavika Welfare Foundation Incorporated as a Section 8 Company',
        'section-8-incorporation-july-2026',
        'Governance',
        'Haldwani, Uttarakhand',
        '2026-07-30',
        'Bhavika Welfare Foundation was officially incorporated on 30 July 2026 as a Section 8 non-profit company under Directors Babita Singh and Brij Mohan.',
        'Bhavika Welfare Foundation was incorporated on 30 July 2026 as a Section 8 Company committed to "Healing Lives, Building Hope" through transparent grassroots initiatives in healthcare, education, women empowerment, and community welfare.',
        'images/foundation_welcome_bouquet.jpg',
    ],
    [
        'Inauguration of Community Welfare Center in Haldwani',
        'haldwani-welfare-center-inauguration',
        'Events & Center',
        'Kathgodam Road, Haldwani',
        '2026-08-05',
        'Leadership, community members, and volunteers gathered for the official ribbon-cutting inauguration of the foundation center.',
        'Our team inaugurated the community welfare center in Haldwani to coordinate grassroots programs, volunteer orientation, and community support drives.',
        'images/foundation_ribbon_cutting.jpg',
    ],
    [
        'Elderly Care Visit & Shawl Distribution at Vriddha Ashram',
        'vriddha-ashram-elderly-care-visit',
        'Community Welfare',
        'Haldwani, Uttarakhand',
        '2026-09-10',
        'Volunteers visited Vriddha Ashram to distribute warm shawls and sweets and spend meaningful time with senior residents.',
        'Foundation representatives visited Vriddha Ashram to share refreshments, distribute warm shawls, and listen to the healthcare and companionship needs of elderly residents.',
        'images/elders_blessing_volunteer.jpg',
    ],
    [
        'Home-Visit Medical Aid Support for Pediatric Patient',
        'pediatric-medical-relief-home-visit',
        'Healthcare',
        'Uttarakhand',
        '2026-10-12',
        'Field volunteers conducted home visits to document and coordinate surgical and stoma-care assistance for a young child.',
        'Through direct home visits, our healthcare outreach team evaluated ongoing post-operative care requirements and mobilized medical supplies and family support.',
        'images/medical_aid_home_visit_2.jpg',
    ],
];
$newsStmt = $pdo->prepare(
    'INSERT IGNORE INTO news_updates (title, slug, category, location, event_date, summary, content, cover_image, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, "published")'
);
foreach ($news as $n) {
    $newsStmt->execute($n);
}

// 8. Gallery Items (13 real photos, preserving blur on 3 clinical close-ups)
$existingGallery = (int)$pdo->query('SELECT COUNT(*) FROM gallery_items')->fetchColumn();
if ($existingGallery === 0) {
    $gallery = [
        ['Foundation Center Inauguration', 'Ribbon-cutting ceremony marking the launch of our community welfare center.', 'events', 'images/foundation_ribbon_cutting.jpg', 0, 1],
        ['Leadership & Community Team', 'Directors, volunteers, and community well-wishers together at our center launch.', 'events', 'images/foundation_team_group.jpg', 0, 2],
        ['Welcoming Our Dignitaries', 'Director Babita Singh greeting honored guests at the foundation ceremony.', 'events', 'images/foundation_welcome_bouquet.jpg', 0, 3],
        ['Vriddha Ashram Community Visit', 'Spending quality time and listening to elderly residents at the old age home.', 'elderly', 'images/vriddha_ashram_gathering.jpg', 0, 4],
        ['Blessings & Warmth Drive', 'Distributing warm shawls and receiving heartfelt blessings from senior residents.', 'elderly', 'images/elders_blessing_volunteer.jpg', 0, 5],
        ['Sweets & Refreshment Distribution', 'Sharing sweets and tea snacks with elderly residents during our care visit.', 'elderly', 'images/elders_sweets_distribution.jpg', 0, 6],
        ['Child Medical Relief Outreach', 'Home visit to assess urgent surgical and medical assistance for a young girl.', 'medical', 'images/medical_aid_home_visit_1.jpg', 0, 7],
        ['Family Care & Case Support', 'Standing beside underprivileged families to coordinate specialized treatment.', 'medical', 'images/medical_aid_home_visit_2.jpg', 0, 8],
        ['Post-Surgery Care & Support', 'Supporting ongoing wound care, hygiene supplies, and medical follow-ups at home.', 'medical', 'images/medical_aid_dressing_care.jpg', 0, 9],
        ['Medical Case Documentation (1)', 'Clinical documentation used to arrange urgent pediatric surgical care.', 'medical', 'images/medical_aid_closeup_1.jpg', 1, 10],
        ['Medical Case Documentation (2)', 'Field health assessment documented for medical aid sponsorship.', 'medical', 'images/medical_aid_closeup_2.jpg', 1, 11],
        ['Medical Case Documentation (3)', 'Medical review showing critical need for stoma supplies and follow-up treatment.', 'medical', 'images/medical_aid_closeup_3.jpg', 1, 12],
        ['Foundation Headquarters', 'Bhavika Welfare Foundation office and community support hub.', 'events', 'images/Bhavika_office.jpg', 0, 13],
    ];
    $galStmt = $pdo->prepare(
        'INSERT INTO gallery_items (title, caption, category, image_path, is_sensitive, display_order, status)
         VALUES (?, ?, ?, ?, ?, ?, "active")'
    );
    foreach ($gallery as $g) {
        $galStmt->execute($g);
    }
}

// 9. Career Openings (open positions)
$existingJobs = (int)$pdo->query('SELECT COUNT(*) FROM job_openings')->fetchColumn();
if ($existingJobs === 0) {
    $jobs = [
        [
            'Field Program Coordinator',
            'Healthcare & Community Welfare',
            'Haldwani, Uttarakhand',
            'Full-Time',
            'Coordinate community health visits, Vriddha Ashram drives, and grassroots beneficiary documentation across Haldwani and surrounding areas.',
            'Graduate in Social Work or related field; strong Hindi & English communication; field travel readiness.',
        ],
        [
            'Women Skill Development Trainer',
            'Women Empowerment',
            'Haldwani, Uttarakhand',
            'Part-Time',
            'Conduct practical vocational workshops and guide women self-help groups toward sustainable livelihoods.',
            'Certified vocational skill background; experience mentoring rural women groups.',
        ],
    ];
    $jobStmt = $pdo->prepare(
        'INSERT INTO job_openings (title, department, location, employment_type, description, requirements, status)
         VALUES (?, ?, ?, ?, ?, ?, "open")'
    );
    foreach ($jobs as $j) {
        $jobStmt->execute($j);
    }
}

echo "Database seeded successfully.\n";
