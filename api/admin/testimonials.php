<?php
/**
 * Admin Testimonials Management API (Admin-Only)
 *
 * Structure:
 *  - 3 Fixed Course Sections (undeletable):
 *      1. english  -> English & Communication (public/courses/english.php)
 *      2. aviation -> Aviation Training (public/courses/aviation.php)
 *      3. computer -> Computer & IT (public/courses/computer.php)
 *  - Testimonials stored in cms_content with page_slug = 'testimonial_item'
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

const TESTIMONIAL_SECTIONS = [
    'english' => [
        'key'   => 'english',
        'title' => 'English & Communication',
    ],
    'aviation' => [
        'key'   => 'aviation',
        'title' => 'Aviation Training',
    ],
    'computer' => [
        'key'   => 'computer',
        'title' => 'Computer & IT',
    ],
];

const TESTIMONIAL_ALLOWED_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

function testimonial_delete_uploaded_file(?string $mediaPath): void
{
    if (!$mediaPath || (!str_starts_with($mediaPath, 'uploads/testimonials/') && !str_starts_with($mediaPath, 'storage/uploads/testimonials/'))) {
        return;
    }
    $filename = basename($mediaPath);
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }
    $fullPath = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'testimonials' . DIRECTORY_SEPARATOR . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function testimonial_count_items(string $section): int
{
    if (!isset(TESTIMONIAL_SECTIONS[$section])) {
        return 0;
    }
    $rows = Database::fetchAll(
        "SELECT meta_json FROM cms_content WHERE page_slug = 'testimonial_item'"
    );
    $cnt = 0;
    foreach ($rows as $row) {
        $m = json_decode((string) ($row['meta_json'] ?? '{}'), true);
        if (is_array($m) && ($m['section'] ?? '') === $section) {
            $cnt++;
        }
    }
    return $cnt;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = trim((string) ($_GET['action'] ?? ''));
    if ($action === 'next_order') {
        $section = trim((string) ($_GET['section'] ?? ''));
        $count   = testimonial_count_items($section);
        Response::success([
            'count'      => $count,
            'next_order' => $count + 1,
        ]);
    }

    $rows = Database::fetchAll(
        "SELECT id, section_key, title, subtitle, body, media_path, meta_json, sort_order, is_published, updated_at
         FROM cms_content
         WHERE page_slug = 'testimonial_item'
         ORDER BY sort_order ASC, id DESC"
    );

    $items = [];
    foreach ($rows as $row) {
        $meta = json_decode((string) ($row['meta_json'] ?? '{}'), true);
        if (!is_array($meta)) {
            $meta = [];
        }
        $section = (string) ($meta['section'] ?? 'english');
        if (!isset(TESTIMONIAL_SECTIONS[$section])) {
            $section = 'english';
        }
        $items[] = [
            'id'           => (int) $row['id'],
            'section_key'  => (string) $row['section_key'],
            'section'      => $section,
            'name'         => (string) ($row['title'] ?? ''),
            'role'         => (string) ($row['subtitle'] ?? ''),
            'quote'        => (string) ($row['body'] ?? ''),
            'media_path'   => (string) ($row['media_path'] ?? ''),
            'sort_order'   => (int) $row['sort_order'],
            'is_published' => (int) $row['is_published'],
            'updated_at'   => (string) ($row['updated_at'] ?? ''),
        ];
    }

    Response::success([
        'sections' => array_values(TESTIMONIAL_SECTIONS),
        'items'    => $items,
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? '');

    if ($action === 'save_testimonial') {
        $id          = (int) ($input['id'] ?? 0);
        $section     = trim((string) ($input['section'] ?? ''));
        $name        = trim((string) ($input['name'] ?? ''));
        $role        = trim((string) ($input['role'] ?? ''));
        $quote       = trim((string) ($input['quote'] ?? ''));
        $mediaPath   = trim((string) ($input['media_path'] ?? ''));
        $sortOrder   = (int) ($input['sort_order'] ?? 1);
        $isPublished = isset($input['is_published']) ? (int) (bool) $input['is_published'] : 1;

        if (!isset(TESTIMONIAL_SECTIONS[$section])) {
            Response::error('Please select a valid course section.', 422);
        }
        if ($name === '') {
            Response::error('Student name is required.', 422);
        }
        if ($quote === '') {
            Response::error('Testimonial quote is required.', 422);
        }
        if ($role === '') {
            $role = 'Skillam Student';
        }

        $metaJson  = json_encode(['section' => $section, 'rating' => '5'], JSON_UNESCAPED_UNICODE);
        $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'testimonials';

        if ($id > 0) {
            $existing = Database::fetchOne(
                "SELECT id, media_path FROM cms_content WHERE id = ? AND page_slug = 'testimonial_item'",
                [$id]
            );
            if (!$existing) {
                Response::error('Testimonial not found.', 404);
            }

            if (isset($_FILES['image']) && (int) $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $up = Upload::handle($_FILES['image'], $targetDir, TESTIMONIAL_ALLOWED_MIMES);
                if (!$up['ok']) {
                    Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
                }
                testimonial_delete_uploaded_file((string) ($existing['media_path'] ?? ''));
                $mediaPath = 'uploads/testimonials/' . $up['filename'];
            } elseif ($mediaPath === '') {
                $mediaPath = (string) ($existing['media_path'] ?? '');
            }

            Database::execute(
                "UPDATE cms_content
                 SET title = ?, subtitle = ?, body = ?, media_path = ?, meta_json = ?, sort_order = ?, is_published = ?, updated_by = ?
                 WHERE id = ? AND page_slug = 'testimonial_item'",
                [$name, $role, $quote, $mediaPath, $metaJson, $sortOrder, $isPublished, Auth::id(), $id]
            );

            Auth::logAudit('testimonial.update', 'cms_content', (string) $id, ['section' => $section]);
            Response::success(['id' => $id], 'Testimonial updated.');
        }

        if (isset($_FILES['image']) && (int) $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $up = Upload::handle($_FILES['image'], $targetDir, TESTIMONIAL_ALLOWED_MIMES);
            if (!$up['ok']) {
                Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
            }
            $mediaPath = 'uploads/testimonials/' . $up['filename'];
        }

        $itemKey = 't_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
        $newId = Database::insert(
            "INSERT INTO cms_content (page_slug, section_key, title, subtitle, body, media_path, meta_json, sort_order, is_published, updated_by)
             VALUES ('testimonial_item', ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$itemKey, $name, $role, $quote, $mediaPath, $metaJson, $sortOrder, $isPublished, Auth::id()]
        );

        Auth::logAudit('testimonial.create', 'cms_content', (string) $newId, ['section' => $section]);
        Response::success(['id' => (int) $newId], 'Testimonial added.', 201);
    }

    if ($action === 'toggle_testimonial') {
        $id = (int) ($input['id'] ?? 0);
        $isPublished = (int) (bool) ($input['is_published'] ?? 1);
        if ($id <= 0) {
            Response::error('Invalid testimonial ID.', 422);
        }
        Database::execute(
            "UPDATE cms_content SET is_published = ?, updated_by = ? WHERE id = ? AND page_slug = 'testimonial_item'",
            [$isPublished, Auth::id(), $id]
        );
        Response::success([], 'Testimonial visibility updated.');
    }

    if ($action === 'delete_testimonial') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid testimonial ID.', 422);
        }
        $existing = Database::fetchOne(
            "SELECT id, media_path FROM cms_content WHERE id = ? AND page_slug = 'testimonial_item'",
            [$id]
        );
        if (!$existing) {
            Response::error('Testimonial not found.', 404);
        }
        testimonial_delete_uploaded_file((string) ($existing['media_path'] ?? ''));
        Database::execute("DELETE FROM cms_content WHERE id = ? AND page_slug = 'testimonial_item'", [$id]);
        Auth::logAudit('testimonial.delete', 'cms_content', (string) $id);
        Response::success([], 'Testimonial deleted.');
    }

    Response::error('Unknown action.', 422);
}

Response::error('Method not allowed.', 405);
