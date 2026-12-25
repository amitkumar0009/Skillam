<?php
/**
 * Public Website Content & CMS Data Layer
 *
 * Queries `cms_content` and `batches` from `skil3775_admission` with safe
 * fallback to verified Skillam content. Never invents fake stats or credentials.
 */

declare(strict_types=1);

/**
 * Fetch published CMS sections for a given page_slug, keyed by section_key.
 *
 * @return array<string, array<string, mixed>>
 */
function skillam_get_cms_sections(string $pageSlug): array
{
    static $cache = [];
    if (isset($cache[$pageSlug])) {
        return $cache[$pageSlug];
    }

    $result = [];
    try {
        $rows = Database::fetchAll(
            'SELECT section_key, title, subtitle, body, media_path, meta_json, sort_order
             FROM cms_content
             WHERE page_slug = ? AND is_published = 1
             ORDER BY sort_order ASC, id ASC',
            [$pageSlug]
        );
        foreach ($rows as $row) {
            if (!empty($row['meta_json']) && is_string($row['meta_json'])) {
                $decoded = json_decode($row['meta_json'], true);
                $row['meta'] = is_array($decoded) ? $decoded : [];
            } else {
                $row['meta'] = [];
            }
            $result[$row['section_key']] = $row;
        }
    } catch (Throwable $e) {
        // Safe fallback to static verified content if DB or table is unavailable
        $result = [];
    }

    $cache[$pageSlug] = $result;
    return $result;
}

/**
 * Get a single CMS section or return null if not present.
 *
 * @return array<string, mixed>|null
 */
function skillam_cms_section(string $pageSlug, string $sectionKey): ?array
{
    $sections = skillam_get_cms_sections($pageSlug);
    return $sections[$sectionKey] ?? null;
}

/**
 * Fetch upcoming/active batches from DB with safe fallback.
 *
 * @return array<int, array<string, mixed>>
 */
function skillam_get_upcoming_batches(?string $courseCode = null, int $limit = 6): array
{
    try {
        if ($courseCode !== null && $courseCode !== '') {
            $rows = Database::fetchAll(
                "SELECT batch_code, batch_name, course_code, schedule_text, start_date, end_date, capacity, status
                 FROM batches
                 WHERE status IN ('upcoming', 'active') AND course_code = ?
                 ORDER BY CASE WHEN start_date IS NULL THEN 1 ELSE 0 END, start_date ASC
                 LIMIT ?",
                [$courseCode, $limit]
            );
        } else {
            $rows = Database::fetchAll(
                "SELECT batch_code, batch_name, course_code, schedule_text, start_date, end_date, capacity, status
                 FROM batches
                 WHERE status IN ('upcoming', 'active')
                 ORDER BY CASE WHEN start_date IS NULL THEN 1 ELSE 0 END, start_date ASC
                 LIMIT ?",
                [$limit]
            );
        }
        if (!empty($rows)) {
            return $rows;
        }
    } catch (Throwable $e) {
        // Fallback below
    }

    // Verified static batch schedule fallback (no fake dates)
    $fallback = [
        [
            'batch_code'    => 'AVN-NEXT',
            'batch_name'    => 'Aviation, Cabin Crew & Ground Staff',
            'course_code'   => 'aviation',
            'schedule_text' => 'Weekday & Weekend Offline Batches (Delhi & Kanpur)',
            'start_date'    => null,
            'status'        => 'upcoming',
        ],
        [
            'batch_code'    => 'ENG-NEXT',
            'batch_name'    => 'Spoken English & Personality Development',
            'course_code'   => 'english',
            'schedule_text' => 'Morning & Evening Interactive Batches',
            'start_date'    => null,
            'status'        => 'upcoming',
        ],
        [
            'batch_code'    => 'CMP-NEXT',
            'batch_name'    => 'Basic & Advanced Computer Lab',
            'course_code'   => 'computer',
            'schedule_text' => '100% Practical Lab Sessions (Weekday & Weekend)',
            'start_date'    => null,
            'status'        => 'upcoming',
        ],
    ];

    if ($courseCode !== null && $courseCode !== '') {
        return array_values(array_filter($fallback, static fn ($b) => $b['course_code'] === $courseCode));
    }

    return $fallback;
}

/**
 * Verified Skillam Branches & Contact Details.
 *
 * @return array<string, array<string, string>>
 */
function skillam_branches(): array
{
    return [
        'delhi' => [
            'name'    => 'Delhi Branch (Dwarka Mor)',
            'address' => 'Metro Pillar No. 796, Dwarka Mor, Plot No. 456 1st Floor, New Delhi, Delhi 110078',
            'phone1'  => '011-4506 6413',
            'phone2'  => '+91 81308 46706',
            'tel1'    => '01145066413',
            'tel2'    => '+918130846706',
            'email'   => 'Info@skillamedtech.in',
            'map_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3502.3544868518443!2d77.02373029678955!3d28.619135999999994!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390d05eb7542b41b%3A0xda54a26bb29a46f0!2sSkillam%20Education%20and%20Technology!5e0!3m2!1sen!2sin!4v1744286611968!5m2!1sen!2sin',
        ],
        'kanpur' => [
            'name'    => 'Kanpur Branch (Barra)',
            'address' => 'Ground Floor, C-915, Thana Road, near Little Gems School, New, Barra, Kanpur, Uttar Pradesh 208027',
            'phone1'  => '011-4506 6413',
            'phone2'  => '+91 88400 32052',
            'tel1'    => '01145066413',
            'tel2'    => '+918840032052',
            'email'   => 'Info@skillamedtech.in',
            'map_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3572.916074614512!2d80.29815247525411!3d26.42618477694054!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x399c47c7c6c274c7%3A0x96246d0cd5a59170!2sSkillam%20Education%20and%20Technology!5e0!3m2!1sen!2sin!4v1759064351138!5m2!1sen!2sin',
        ],
    ];
}

/**
 * Verified Skillam Stats (with CMS override support).
 *
 * @return array<int, array<string, string|int>>
 */
function skillam_stats(): array
{
    $cms = skillam_cms_section('home', 'stats');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        ['value' => 1500, 'suffix' => '+', 'display' => '1,500+', 'label' => 'Total Students Trained', 'icon' => 'images/students.webp'],
        ['value' => 7,    'suffix' => '+', 'display' => '7+',     'label' => 'Years of Experience',     'icon' => 'images/experience.webp'],
        ['value' => 20,   'suffix' => '+', 'display' => '20+',    'label' => 'Industry Awards',         'icon' => 'images/awards.webp'],
        ['value' => 200,  'suffix' => '+', 'display' => '200+',   'label' => 'Successful Placements',   'icon' => 'images/team leader.webp'],
    ];
}

/**
 * Verified Airline Partners.
 *
 * @return array<int, array<string, string>>
 */
function skillam_airlines(): array
{
    return [
        ['name' => 'IndiGo',             'logo' => 'images/Indigo.webp',                     'url' => 'https://www.goindigo.in/'],
        ['name' => 'Emirates',           'logo' => 'images/Emirates.webp',                   'url' => 'https://www.emirates.com/'],
        ['name' => 'Qatar Airways',      'logo' => 'images/Qatar Airways.webp',              'url' => 'https://www.qatarairways.com/'],
        ['name' => 'SpiceJet',           'logo' => 'images/SpiceJet.webp',                   'url' => 'https://www.spicejet.com/'],
        ['name' => 'Lufthansa',          'logo' => 'images/lufthansa.webp',                  'url' => 'https://www.lufthansa.com/'],
        ['name' => 'Air India',          'logo' => 'images/air india.webp',                  'url' => 'https://www.airindia.com/'],
        ['name' => 'Air India SATS',     'logo' => 'images/AIR INDIA SATS NEW LOGO.png',     'url' => 'https://www.aisats.in/'],
        ['name' => 'Akasa Air',          'logo' => 'images/Akasa-Air-Logo.png',              'url' => 'https://www.akasaair.com/'],
        ['name' => 'Etihad Airways',     'logo' => 'images/Etihad-Airways-Logo.jpg.jpeg',    'url' => 'https://www.etihad.com/'],
        ['name' => 'Singapore Airlines', 'logo' => 'images/Singapore-Airlines-logo.jpg.jpeg','url' => 'https://www.singaporeair.com/'],
    ];
}

/**
 * Verified Faculty / Trainers (from existing Skillam about.html, with CMS override).
 *
 * @return array<int, array<string, string>>
 */
function skillam_faculty(): array
{
    $cms = skillam_cms_section('home', 'faculty');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        ['name' => 'Ankur',     'role' => 'Director',                        'bio' => 'Founder & head of Skillam Institute.',                                'image' => 'images/client1-optimized.webp'],
        ['name' => 'Sachin',    'role' => 'Aviation Trainer',                'bio' => 'Cabin crew & ground staff training expert.',                          'image' => 'images/client4-optimized.webp'],
        ['name' => 'Siddharth', 'role' => 'English Trainer',                 'bio' => 'Expert in spoken English, IELTS, and communication skills.',          'image' => 'images/Sids.webp'],
        ['name' => 'Aditya',    'role' => 'GD Trainer',                      'bio' => 'Trains students for group discussions & interview skills.',           'image' => 'images/client2-optimized.webp'],
        ['name' => 'Sagar',     'role' => 'Computer Instructor',             'bio' => 'Teaches basic to advanced computer skills & coding.',                 'image' => 'images/client3-optimized.webp'],
        ['name' => 'Ansul',     'role' => 'Personality Development Trainer', 'bio' => 'Focuses on confidence building & leadership skills.',                 'image' => 'images/client3-optimized.webp'],
        ['name' => 'Rohan',     'role' => 'Soft Skills Coach',               'bio' => 'Teaches etiquette, communication & business skills.',                 'image' => 'images/client4-optimized.webp'],
        ['name' => 'Vishal',    'role' => 'CAD Course Instructor',           'bio' => 'Expert in AutoCAD, 3D modeling, and design software.',                'image' => 'images/client2-optimized.webp'],
    ];
}

function skillam_normalize_course_category(string $rawCategory): string
{
    $cat = strtolower(trim($rawCategory));
    if (strpos($cat, 'aviation') !== false || strpos($cat, 'cabin') !== false || strpos($cat, 'ground') !== false) {
        return 'aviation';
    }
    if (strpos($cat, 'english') !== false || strpos($cat, 'language') !== false || strpos($cat, 'communication') !== false) {
        return 'english';
    }
    if (strpos($cat, 'computer') !== false || strpos($cat, 'it') !== false || strpos($cat, 'tech') !== false) {
        return 'computer';
    }
    return $cat !== '' ? $cat : 'computer';
}

/**
 * Verified Courses Catalog (Core Programs + Dynamic DB Courses).
 *
 * @return array<string, array<string, mixed>>
 */
function skillam_courses(): array
{
    static $cachedCourses = null;
    if ($cachedCourses !== null) {
        return $cachedCourses;
    }

    $catalog = [
        'english-language' => [
            'slug'          => 'english-language',
            'title'         => 'English Language',
            'category'      => 'english',
            'tag'           => 'Communication',
            'duration'      => '3 Months',
            'mode'          => 'Offline',
            'eligibility'   => 'Beginners, Students & Working Professionals',
            'image'         => 'images/english-hero.jpg',
            'page_url'      => 'courses/english.php',
            'short_desc'    => 'Master fluent speaking, grammar, pronunciation, and personality development.',
            'highlights'    => [
                'Spoken English & Accent Clarity',
                'Public Speaking & Group Discussions',
                'Interview & Email Communication',
            ],
            'careers'       => ['Corporate Communication', 'Customer Relations', 'IELTS / TOEFL Prep', 'Interview Readiness'],
            'modules'       => [
                ['title' => 'Module 1: Basic Grammar & Vocabulary',         'duration' => '2 Weeks', 'topics' => 'Strong foundation in sentence structure, tenses, and everyday vocabulary.'],
                ['title' => 'Module 2: Listening & Pronunciation',          'duration' => '2 Weeks', 'topics' => 'Improve clarity, phonetics, and fluency through guided listening.'],
                ['title' => 'Module 3: Speaking Practice & Confidence',     'duration' => '3 Weeks', 'topics' => 'Daily conversation training, role-plays, and hesitation removal.'],
                ['title' => 'Module 4: Writing & Email Etiquette',          'duration' => '2 Weeks', 'topics' => 'Professional and casual writing techniques for workplace communication.'],
                ['title' => 'Module 5: Public Speaking & Presentations',    'duration' => '2 Weeks', 'topics' => 'Deliver speeches and group presentations with poise.'],
                ['title' => 'Module 6: Interview & Job Communication',      'duration' => '1 Week',  'topics' => 'Crack HR and airline interviews with structured answers.'],
            ],
        ],
        'aviation-training' => [
            'slug'          => 'aviation-training',
            'title'         => 'Aviation Training',
            'category'      => 'aviation',
            'tag'           => 'Flagship Program',
            'duration'      => '6 Months',
            'mode'          => 'Offline',
            'eligibility'   => '10+2 (Any Stream)',
            'image'         => 'images/Aviation Training.png',
            'page_url'      => 'courses/aviation.php',
            'short_desc'    => 'Comprehensive aviation career program covering airline operations, safety, and hospitality.',
            'highlights'    => [
                'Complete Airline & Airport Curriculum',
                'Grooming & Soft Skills Workshops',
                'Pay After Placement Option',
            ],
            'careers'       => ['Cabin Crew', 'Ground Staff', 'Airport Manager', 'Ticketing Executive'],
            'modules'       => [
                ['title' => 'Module 1: Aviation Industry & Airline Operations', 'duration' => '2 Months', 'topics' => 'Airline terminology, airport layout, and passenger lifecycle.'],
                ['title' => 'Module 2: In-Flight & Ground Hospitality',         'duration' => '2 Months', 'topics' => 'Passenger care, VIP handling, and international service etiquette.'],
                ['title' => 'Module 3: Grooming & Communication',               'duration' => '1 Month',  'topics' => 'Uniform presentation, body language, and spoken English fluency.'],
                ['title' => 'Module 4: Mock Interviews & Placement Prep',       'duration' => '1 Month',  'topics' => 'Group discussions, airline assessment rounds, and resume building.'],
            ],
        ],
        'cabin-crew' => [
            'slug'          => 'cabin-crew',
            'title'         => 'Cabin Crew Training',
            'category'      => 'aviation',
            'tag'           => 'Air Hostess / Steward',
            'duration'      => '6–12 Months',
            'mode'          => 'Offline',
            'eligibility'   => '10+2 (Any Stream)',
            'image'         => 'images/Cabin Crew Training.png',
            'page_url'      => 'courses/aviation.php#cabin',
            'short_desc'    => 'Prepare for in-flight service, safety drills, passenger care, and airline interviews.',
            'highlights'    => [
                'In-Flight Safety & Evacuation Drills',
                'Professional Grooming & Etiquette',
                'Mock Cabin & Airline Interviews',
            ],
            'careers'       => ['Cabin Crew', 'VIP Flight Attendant', 'Airline Customer Service', 'Airport Hospitality'],
            'modules'       => [
                ['title' => 'In-flight Safety & Security', 'duration' => '2 Months', 'topics' => 'Safety Equipment, Crew Coordination, Emergency Procedures'],
                ['title' => 'Customer Handling',           'duration' => '2 Months', 'topics' => 'Passenger Assistance, First-Class Service, Hospitality'],
                ['title' => 'Aircraft Familiarization',    'duration' => '1 Month',  'topics' => 'Aircraft Layout, Equipment Handling'],
                ['title' => 'Mock Flight & Exams',         'duration' => '1 Month',  'topics' => 'Simulated Flight Operations, Final Assessments'],
            ],
        ],
        'ground-staff' => [
            'slug'          => 'ground-staff',
            'title'         => 'Ground Staff Training',
            'category'      => 'aviation',
            'tag'           => 'Airport Operations',
            'duration'      => '6–12 Months',
            'mode'          => 'Offline',
            'eligibility'   => '10+2 (Any Stream)',
            'image'         => 'images/Ground Staff Training.png',
            'page_url'      => 'courses/aviation.php#ground',
            'short_desc'    => 'Master check-in counters, baggage handling, boarding, and passenger coordination.',
            'highlights'    => [
                'Check-In & Boarding Procedures',
                'Airport Security & Crisis Handling',
                'VIP Passenger Hospitality',
            ],
            'careers'       => ['Ground Staff', 'Airline Customer Service', 'Airport Security Officer', 'Check-in Executive'],
            'modules'       => [
                ['title' => 'Airport Operations',    'duration' => '2 Months', 'topics' => 'Airline Procedures, Check-in & Boarding'],
                ['title' => 'Security & Safety',     'duration' => '2 Months', 'topics' => 'Emergency Handling, Crisis Management'],
                ['title' => 'Customer Handling',     'duration' => '1 Month',  'topics' => 'Passenger Assistance, VIP Services'],
                ['title' => 'Mock Airport Training', 'duration' => '1 Month',  'topics' => 'Live Airport Operations, Practical Assessment'],
            ],
        ],
        'hospitality' => [
            'slug'          => 'hospitality',
            'title'         => 'Hospitality Training',
            'category'      => 'aviation',
            'tag'           => 'Hospitality',
            'duration'      => '6–12 Months',
            'mode'          => 'Offline',
            'eligibility'   => '10+2 (Any Stream)',
            'image'         => 'images/Hospitality Training.png',
            'page_url'      => 'courses/aviation.php#hospitality',
            'short_desc'    => 'Aviation & Hotel Hospitality training in guest relations, VIP lounge service, and customer care.',
            'highlights'    => [
                'Guest Relations & Lounge Care',
                'Front Office & Service Etiquette',
                'VIP Hospitality & Grooming',
            ],
            'careers'       => ['Guest Relations Executive', 'Lounge Coordinator', 'Customer Support Executive', 'Front Office Supervisor'],
            'modules'       => [
                ['title' => 'Hospitality Fundamentals',   'duration' => '2 Months', 'topics' => 'Aviation & Hotel Hospitality, Front Office Etiquette'],
                ['title' => 'Ticketing & Reservation',    'duration' => '2 Months', 'topics' => 'Guest Booking Software, Check-In & Concierge'],
                ['title' => 'Customer Service',           'duration' => '1 Month',  'topics' => 'Complaint Resolution, VIP Assistance'],
                ['title' => 'Practical Operations',       'duration' => '1 Month',  'topics' => 'Live Simulation & Final Assessment'],
            ],
        ],
        'basic-computer' => [
            'slug'          => 'basic-computer',
            'title'         => 'Basic Computer',
            'category'      => 'computer',
            'tag'           => 'IT Foundation',
            'duration'      => '3 Months',
            'mode'          => 'Practical Lab',
            'eligibility'   => '10th Pass / Basic English Knowledge',
            'image'         => 'images/course-basic-it.jpg',
            'page_url'      => 'courses/computer.php#basic',
            'short_desc'    => 'Build essential computer fluency in Windows, MS Office, internet, and digital tools.',
            'highlights'    => [
                'MS Word, Excel & PowerPoint',
                'Email & Digital Literacy',
                'Hands-On Lab Assignments',
            ],
            'careers'       => ['Data Entry Operator', 'Office Assistant', 'Customer Support Executive', 'Computer Lab Assistant'],
            'modules'       => [
                ['title' => 'Module 1: Introduction to Computers',               'duration' => '2 Weeks', 'topics' => 'Hardware & Software, Operating Systems, File Management'],
                ['title' => 'Module 2: Microsoft Office & Productivity Tools',   'duration' => '4 Weeks', 'topics' => 'MS Word, MS Excel Formulas & Pivot Tables, MS PowerPoint, Google Drive'],
                ['title' => 'Module 3: Internet & Digital Literacy',             'duration' => '2 Weeks', 'topics' => 'Email Writing, Online Safety, Cloud Storage'],
                ['title' => 'Module 4: Computer Networking & Security',          'duration' => '2 Weeks', 'topics' => 'LAN/WAN/WiFi, IP Addressing, Data Protection'],
                ['title' => 'Module 5: Career Readiness & Practical Projects',   'duration' => '2 Weeks', 'topics' => 'Resume Writing, Real-World Lab Assignments'],
            ],
        ],
        'advanced-computer' => [
            'slug'          => 'advanced-computer',
            'title'         => 'Advanced Computer',
            'category'      => 'computer',
            'tag'           => 'Career IT',
            'duration'      => '3–6 Months',
            'mode'          => 'Practical Lab',
            'eligibility'   => 'Basic Computer Knowledge / 10+2',
            'image'         => 'images/course-advanced-it.jpg',
            'page_url'      => 'courses/computer.php#advanced',
            'short_desc'    => 'Advance your office productivity, data handling, and IT capabilities for modern workplaces.',
            'highlights'    => [
                'Advanced Excel & Reporting',
                'Live Projects & Simulations',
                'Recognized Certification',
            ],
            'careers'       => ['Computer Operator', 'IT Support Executive', 'Office Administrator', 'Freelancer'],
            'modules'       => [
                ['title' => 'Module 1: Advanced OS & System Administration',      'duration' => '3 Weeks', 'topics' => 'Windows/macOS/Linux, Command Line, Cloud Basics'],
                ['title' => 'Module 2: Advanced MS Office & Data Management',     'duration' => '4 Weeks', 'topics' => 'Excel Macros, VBA, Data Analysis, MS Access'],
                ['title' => 'Module 3: Programming & Web Development',          'duration' => '5 Weeks', 'topics' => 'Python/OOP, HTML/CSS/JS, Database Management (MySQL)'],
                ['title' => 'Module 4: Networking, Security & Capstone Project',  'duration' => '4 Weeks', 'topics' => 'Firewall/Security, Technical Interviews, Hands-on Capstone'],
            ],
        ],
    ];

    // Merge active courses managed in the admin database (`courses` table)
    $umbrellaCodes = ['aviation', 'english', 'computer'];
    $defaultImages = [
        'aviation' => 'images/Aviation Training.png',
        'english'  => 'images/english-hero.jpg',
        'computer' => 'images/computer-hero.jpg',
    ];

    try {
        $dbCourses = Database::fetchAll(
            'SELECT course_code, title, category, duration, fees, eligibility, curriculum, description, is_active
             FROM courses
             ORDER BY id ASC'
        );

        foreach ($dbCourses as $row) {
            $code = strtolower(trim((string) ($row['course_code'] ?? '')));
            if ($code === '') {
                continue;
            }
            $isActive = (int) ($row['is_active'] ?? 1) === 1;

            if (isset($catalog[$code])) {
                if (!$isActive) {
                    unset($catalog[$code]);
                    continue;
                }
                if (!empty($row['title'])) {
                    $catalog[$code]['title'] = (string) $row['title'];
                }
                if (!empty($row['duration'])) {
                    $catalog[$code]['duration'] = (string) $row['duration'];
                }
                if (!empty($row['eligibility'])) {
                    $catalog[$code]['eligibility'] = (string) $row['eligibility'];
                }
                if (!empty($row['description'])) {
                    $catalog[$code]['short_desc'] = (string) $row['description'];
                }
                continue;
            }

            if (!$isActive || in_array($code, $umbrellaCodes, true)) {
                continue;
            }

            $normCat = skillam_normalize_course_category((string) ($row['category'] ?? ''));
            $lines   = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($row['curriculum'] ?? '')) ?: [])));
            $modules = [];
            foreach ($lines as $idx => $line) {
                $modules[] = [
                    'title'    => 'Module ' . ($idx + 1) . ': ' . $line,
                    'duration' => (string) ($row['duration'] ?: 'Included'),
                    'topics'   => $line,
                ];
            }

            $catalog[$code] = [
                'slug'        => $code,
                'title'       => (string) $row['title'],
                'category'    => $normCat,
                'tag'         => (string) ($row['category'] ?: ucfirst($normCat)),
                'duration'    => (string) ($row['duration'] ?: 'Flexible'),
                'mode'        => 'Offline',
                'eligibility' => (string) ($row['eligibility'] ?: 'Open to All'),
                'image'       => $defaultImages[$normCat] ?? 'images/computer.webp',
                'page_url'    => 'courses/detail.php?course=' . urlencode($code),
                'short_desc'  => (string) ($row['description'] ?: 'Career-focused practical training at Skillam.'),
                'highlights'  => array_slice($lines, 0, 3) ?: ['Practical Training', 'Expert Faculty', 'Skillam Certification'],
                'careers'     => [],
                'modules'     => $modules,
            ];
        }
    } catch (Throwable $e) {
        // Safe fallback to static catalog when DB is unavailable
    }

    $cachedCourses = $catalog;
    return $cachedCourses;
}

/**
 * Fetch courses belonging to a specific category ('computer', 'aviation', 'english').
 *
 * @return array<string, array<string, mixed>>
 */
function skillam_courses_by_category(string $category): array
{
    $norm = skillam_normalize_course_category($category);
    return array_filter(
        skillam_courses(),
        static fn (array $course): bool => ($course['category'] ?? '') === $norm
    );
}

/**
 * Verified Testimonials (with CMS override support).
 *
 * @return array<int, array<string, string>>
 */
function skillam_testimonials(): array
{
    $cms = skillam_cms_section('home', 'testimonials');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        [
            'name'   => 'Muskan',
            'role'   => 'Skillam Student',
            'image'  => 'images/aviation1.webp',
            'quote'  => 'I truly enjoyed my time here. The environment is very welcoming, and everyone is supportive which makes the overall experience smooth and stress-free.',
            'rating' => '5',
        ],
        [
            'name'   => 'Rahul',
            'role'   => 'Skillam Student',
            'image'  => 'images/aviation15.webp',
            'quote'  => 'The institute maintains a high level of professionalism. From the way they guide to the way they handle every detail, everything feels well organized and reliable.',
            'rating' => '5',
        ],
        [
            'name'   => 'Nisha',
            'role'   => 'Skillam Student',
            'image'  => 'images/testi4.webp',
            'quote'  => 'I felt motivated and confident throughout. The atmosphere is positive, and they genuinely focus on making sure each individual feels valued.',
            'rating' => '5',
        ],
        [
            'name'   => 'Chavi',
            'role'   => 'Skillam Student',
            'image'  => 'images/testi5.webp',
            'quote'  => "It's rare to find such a friendly and helpful place. They pay attention to every small detail and make you feel comfortable from day one.",
            'rating' => '5',
        ],
        [
            'name'   => 'Kashish',
            'role'   => 'Skillam Student',
            'image'  => 'images/testi7.webp',
            'quote'  => 'I am very happy with the experience. The people here are approachable, encouraging, and always ready to provide the right guidance whenever needed.',
            'rating' => '5',
        ],
    ];
}

/**
 * Verified FAQs (with CMS override support).
 *
 * @return array<int, array<string, string>>
 */
function skillam_faqs(string $category = 'all'): array
{
    $cms = skillam_cms_section('faqs', 'items');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        $items = $cms['meta']['items'];
    } else {
        $items = [
            ['category' => 'english',  'q' => 'What courses does Skillam offer for English learning?', 'a' => 'Skillam provides Spoken English, Business English, IELTS Preparation, and Personality Development courses.'],
            ['category' => 'english',  'q' => 'How long does it take to become fluent in English?', 'a' => 'It depends on your current level, but with regular practice and our structured courses, you can see improvement within 3–6 months.'],
            ['category' => 'aviation', 'q' => 'What courses does Skillam Aviation offer?', 'a' => 'Skillam Aviation offers Cabin Crew Training, Ground Staff Training, and Hospitality Training.'],
            ['category' => 'general',  'q' => 'What teaching methods does Skillam use?', 'a' => 'We use interactive learning techniques, role-playing, real-life conversations, practical simulations, and personalized coaching.'],
            ['category' => 'general',  'q' => 'Who can join Skillam?', 'a' => 'Anyone! Our courses are designed for beginners, 10+2 students, graduates, and working professionals looking to upskill.'],
            ['category' => 'general',  'q' => 'Do I get a certificate after completion?', 'a' => 'Yes! All Skillam courses come with a verified certificate upon successful completion.'],
            ['category' => 'aviation', 'q' => 'Does Skillam Aviation provide placement assistance?', 'a' => 'Yes, we offer dedicated placement support including resume building, mock interviews, and airline interview connections.'],
            ['category' => 'general',  'q' => 'How can I enroll in a course at Skillam?', 'a' => 'You can visit our Delhi or Kanpur centre, call 011-45066413, or submit the admission enquiry form on our website.'],
            ['category' => 'computer', 'q' => 'What is the eligibility for Basic & Advanced Computer courses?', 'a' => '10th Pass with basic English knowledge for Basic Computer (3 months), and basic computer familiarity or 10+2 for Advanced Computer (3–6 months).'],
            ['category' => 'english',  'q' => 'Will I get speaking practice in the English course?', 'a' => 'Yes, our courses include interactive speaking exercises, group discussions, and live practice sessions.'],
        ];
    }

    if ($category === 'all') {
        return $items;
    }

    return array_values(array_filter($items, static fn ($item) => ($item['category'] ?? 'general') === $category));
}

/**
 * Verified Gallery Items (with CMS override support).
 *
 * @return array<int, array<string, string>>
 */
function skillam_gallery_items(): array
{
    $cms = skillam_cms_section('gallery', 'items');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        ['src' => 'images/aviation1.webp',  'category' => 'aviation',     'label' => 'Aviation Training',     'alt' => 'Aviation Training at Skillam'],
        ['src' => 'images/aviation2.webp',  'category' => 'aviation',     'label' => 'Aviation Training',     'alt' => 'Cabin Crew Grooming Session'],
        ['src' => 'images/aviation6.webp',  'category' => 'practical',    'label' => 'Practical Sessions',    'alt' => 'Practical Aviation Session'],
        ['src' => 'images/aviation9.webp',  'category' => 'practical',    'label' => 'Practical Sessions',    'alt' => 'In-Flight Mock Training'],
        ['src' => 'images/picture1.webp',   'category' => 'classroom',    'label' => 'Classroom Activities',  'alt' => 'English Classroom Session'],
        ['src' => 'images/picture4.webp',   'category' => 'classroom',    'label' => 'Classroom Activities',  'alt' => 'Group Discussion Practice'],
        ['src' => 'images/picture3.webp',   'category' => 'practical',    'label' => 'Computer Lab',          'alt' => 'Computer Lab Practical'],
        ['src' => 'images/aviation10.webp', 'category' => 'events',       'label' => 'Student Events',        'alt' => 'Student Workshop Event'],
        ['src' => 'images/aviation12.webp', 'category' => 'events',       'label' => 'Student Events',        'alt' => 'Skillam Student Event'],
        ['src' => 'images/aviation15.webp', 'category' => 'achievements', 'label' => 'Student Achievements',  'alt' => 'Student Achievement'],
        ['src' => 'images/aviation16.webp', 'category' => 'achievements', 'label' => 'Student Achievements',  'alt' => 'Certification & Recognition'],
        ['src' => 'images/aviation17.webp', 'category' => 'aviation',     'label' => 'Aviation Training',     'alt' => 'Ground Staff Training'],
        ['src' => 'images/picture2.webp',   'category' => 'aviation',     'label' => 'Aviation Training',     'alt' => 'Aviation Classroom Training'],
        ['src' => 'images/picture5.webp',   'category' => 'classroom',    'label' => 'Classroom Activities',  'alt' => 'Interactive Learning Session'],
        ['src' => 'images/picture6.webp',   'category' => 'practical',    'label' => 'Computer Lab',          'alt' => 'Advanced Computer Lab'],
        ['src' => 'images/picture7.webp',   'category' => 'classroom',    'label' => 'Classroom Activities',  'alt' => 'Spoken English Session'],
        ['src' => 'images/picture8.webp',   'category' => 'aviation',     'label' => 'Aviation Training',     'alt' => 'Grooming & Etiquette'],
        ['src' => 'images/picture10.webp',  'category' => 'events',       'label' => 'Student Events',        'alt' => 'Workshop & Seminar'],
        ['src' => 'images/picture12.webp',  'category' => 'classroom',    'label' => 'Classroom Activities',  'alt' => 'Personality Development'],
        ['src' => 'images/picture15.webp',  'category' => 'achievements', 'label' => 'Student Achievements',  'alt' => 'Student Certification'],
        ['src' => 'images/picture18.webp',  'category' => 'events',       'label' => 'Student Events',        'alt' => 'Campus Celebration'],
        ['src' => 'images/picture22.webp',  'category' => 'practical',    'label' => 'Computer Lab',          'alt' => 'IT Practical Session'],
        ['src' => 'images/picture25.webp',  'category' => 'achievements', 'label' => 'Student Achievements',  'alt' => 'Placement Celebration'],
        ['src' => 'images/picture30.webp',  'category' => 'aviation',     'label' => 'Aviation Training',     'alt' => 'Airline Interview Prep'],
    ];
}
