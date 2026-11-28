<?php
// includes/ai_helper.php
// Campus-grounded Google Gemini API integration and local database fallback helper.

require_once __DIR__ . '/../config/ai.php';

/**
 * Retrieve effective AI configuration from DB settings with config/ai.php fallback.
 */
function get_ai_config() {
    $db_key = trim((string)get_setting('gemini_api_key', ''));
    $file_key = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
    $api_key = $db_key !== '' ? $db_key : $file_key;

    $db_enabled = get_setting('gemini_api_enabled', '');
    if ($db_enabled === '') {
        $enabled = defined('GEMINI_API_ENABLED') ? (bool)GEMINI_API_ENABLED : true;
    } else {
        $enabled = ($db_enabled === '1' || $db_enabled === 'true');
    }

    $default_model = defined('GEMINI_DEFAULT_MODEL') ? GEMINI_DEFAULT_MODEL : 'gemini-3.5-flash-lite';
    $model = trim((string)get_setting('gemini_model', $default_model));
    if ($model === '') {
        $model = $default_model;
    }

    $custom_prompt = trim((string)get_setting('gemini_system_prompt', ''));
    $transport_mode = get_setting('gemini_transport_mode', 'server');
    if (!in_array($transport_mode, ['server', 'browser'], true)) {
        $transport_mode = 'server';
    }

    return [
        'enabled'        => $enabled,
        'api_key'        => $api_key,
        'key_source'     => $db_key !== '' ? 'database' : ($file_key !== '' ? 'config_file' : 'none'),
        'model'          => $model,
        'system_prompt'  => $custom_prompt,
        'transport_mode' => $transport_mode,
    ];
}

/**
 * Check if Gemini AI is configured and active.
 */
function is_gemini_ai_ready() {
    $cfg = get_ai_config();
    return $cfg['enabled'] && $cfg['api_key'] !== '';
}

/**
 * Safely format chat markdown (**bold**, *italic*, `code`, bullet lists, line breaks) to HTML.
 */
function format_chat_message_html($text) {
    $escaped = htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    $lines = preg_split("/\r\n|\n|\r/", $escaped);
    $html_lines = [];

    foreach ($lines as $line) {
        if (preg_match('/^\s*[-*]\s+(.+)$/', $line, $m)) {
            $line = '&bull; ' . $m[1];
        }
        $line = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $line);
        $line = preg_replace('/(?<!\*)\*([^\*\n]+?)\*(?!\*)/', '<em>$1</em>', $line);
        $line = preg_replace('/`([^`\n]+?)`/', '<code>$1</code>', $line);
        $html_lines[] = $line;
    }

    return implode('<br>', $html_lines);
}

/**
 * Collect live campus database records as structured context for the AI assistant.
 */
function build_campus_context($pdo, $student_id = null, $user_message = '') {
    $sections = [];

    // 1. Institution Metadata
    $website_name = get_setting('website_name', 'MuseSpark');
    $contact_address = get_setting('contact_address', 'Block A, Academic Complex, Floor 1');
    $contact_email = get_setting('contact_email', 'support@musespark.edu');
    $contact_phone = get_setting('contact_phone', '+1 (234) 567-890');

    $sections[] = "INSTITUTION OVERVIEW:\n"
        . "- Platform / Institution Name: {$website_name}\n"
        . "- Campus Address / Helpdesk: {$contact_address}\n"
        . "- Support Email: {$contact_email}\n"
        . "- IT Helpdesk Phone: {$contact_phone}\n"
        . "- Current Server Date/Time: " . date('Y-m-d H:i');

    // 2. Logged-in Student Profile Context (only for the authenticated student)
    $student_dept_id = null;
    if ($student_id !== null) {
        try {
            $stu_stmt = $pdo->prepare(
                "SELECT s.full_name, s.student_number, s.enrollment_year, s.status, s.department_id, "
                . "d.name AS dept_name, d.code AS dept_code "
                . "FROM students s JOIN departments d ON s.department_id = d.id "
                . "WHERE s.id = ? LIMIT 1"
            );
            $stu_stmt->execute([$student_id]);
            $stu = $stu_stmt->fetch();
            if ($stu) {
                $student_dept_id = (int)$stu['department_id'];
                $sections[] = "CURRENT USER (LOGGED-IN STUDENT):\n"
                    . "- Name: {$stu['full_name']}\n"
                    . "- Student Number: {$stu['student_number']}\n"
                    . "- Department: {$stu['dept_name']} ({$stu['dept_code']})\n"
                    . "- Enrollment Year: {$stu['enrollment_year']}\n"
                    . "- Account Status: {$stu['status']}";
            }
        } catch (PDOException $e) {}
    }

    // 3. Departments
    try {
        $depts = $pdo->query("SELECT name, code, head_of_department, email FROM departments ORDER BY name ASC")->fetchAll();
        if (!empty($depts)) {
            $lines = [];
            foreach ($depts as $d) {
                $hod = $d['head_of_department'] ?: 'N/A';
                $email = $d['email'] ?: 'N/A';
                $lines[] = "- {$d['name']} ({$d['code']}): HOD = {$hod}, Email = {$email}";
            }
            $sections[] = "ACADEMIC DEPARTMENTS:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 4. Lecturers / Faculty Directory
    try {
        $lects = $pdo->query(
            "SELECT l.name, l.email, d.code AS dept_code, d.name AS dept_name "
            . "FROM lecturers l JOIN departments d ON l.department_id = d.id "
            . "ORDER BY d.code ASC, l.name ASC LIMIT 50"
        )->fetchAll();
        if (!empty($lects)) {
            $lines = [];
            foreach ($lects as $l) {
                $lines[] = "- {$l['name']} ({$l['dept_code']} - {$l['dept_name']}): {$l['email']}";
            }
            $sections[] = "FACULTY / LECTURERS:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 5. Announcements (all public + student's department if logged in)
    try {
        if ($student_dept_id !== null) {
            $ann_stmt = $pdo->prepare(
                "SELECT a.title, a.content, a.target_audience, a.created_at, d.code AS dept_code "
                . "FROM announcements a LEFT JOIN departments d ON a.department_id = d.id "
                . "WHERE a.target_audience = 'all' OR a.department_id = ? "
                . "ORDER BY a.created_at DESC LIMIT 15"
            );
            $ann_stmt->execute([$student_dept_id]);
        } else {
            $ann_stmt = $pdo->query(
                "SELECT a.title, a.content, a.target_audience, a.created_at, d.code AS dept_code "
                . "FROM announcements a LEFT JOIN departments d ON a.department_id = d.id "
                . "WHERE a.target_audience = 'all' "
                . "ORDER BY a.created_at DESC LIMIT 15"
            );
        }
        $anns = $ann_stmt->fetchAll();
        if (!empty($anns)) {
            $lines = [];
            foreach ($anns as $a) {
                $scope = $a['target_audience'] === 'department' && !empty($a['dept_code']) ? "[{$a['dept_code']}] " : "[Campus-Wide] ";
                $lines[] = "- {$scope}{$a['title']}: {$a['content']} (Posted: {$a['created_at']})";
            }
            $sections[] = "OFFICIAL ANNOUNCEMENTS:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 6. Academic Calendar
    try {
        $cal = $pdo->query("SELECT date_range, title, description FROM academic_calendar ORDER BY id ASC LIMIT 30")->fetchAll();
        if (!empty($cal)) {
            $lines = [];
            foreach ($cal as $c) {
                $lines[] = "- [{$c['date_range']}] {$c['title']}: {$c['description']}";
            }
            $sections[] = "ACADEMIC CALENDAR:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 7. Course Registration Guide
    try {
        $guide = $pdo->query("SELECT step_number, title, description FROM course_guide ORDER BY step_number ASC LIMIT 20")->fetchAll();
        if (!empty($guide)) {
            $lines = [];
            foreach ($guide as $g) {
                $lines[] = "- Step {$g['step_number']} ({$g['title']}): {$g['description']}";
            }
            $sections[] = "COURSE REGISTRATION GUIDE:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 8. Courses Catalog (prioritize student's department or keyword matches, capped cleanly)
    try {
        $courses = $pdo->query(
            "SELECT c.course_code, c.course_name, c.credits, c.department_id, d.code AS dept_code, d.name AS dept_name "
            . "FROM courses c JOIN departments d ON c.department_id = d.id "
            . "ORDER BY c.course_code ASC LIMIT 80"
        )->fetchAll();
        if (!empty($courses)) {
            $lines = [];
            foreach ($courses as $c) {
                $lines[] = "- {$c['course_code']}: {$c['course_name']} ({$c['credits']} credits, Dept: {$c['dept_code']})";
            }
            $sections[] = "COURSES CATALOG:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 9. Examination Schedule
    try {
        $exams = $pdo->query("SELECT course_code, module_title, exam_date, venue, status FROM examination_info ORDER BY course_code ASC LIMIT 50")->fetchAll();
        if (!empty($exams)) {
            $lines = [];
            foreach ($exams as $ex) {
                $lines[] = "- {$ex['course_code']} ({$ex['module_title']}): Date/Time = {$ex['exam_date']}, Venue = {$ex['venue']}, Status = {$ex['status']}";
            }
            $sections[] = "EXAMINATION TIMETABLE & VENUES:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 10. FAQs
    try {
        $faqs = $pdo->query("SELECT category, question, answer FROM faq ORDER BY category ASC, id ASC LIMIT 50")->fetchAll();
        if (!empty($faqs)) {
            $lines = [];
            foreach ($faqs as $f) {
                $lines[] = "- [{$f['category']}] Q: {$f['question']} | A: {$f['answer']}";
            }
            $sections[] = "FREQUENTLY ASKED QUESTIONS (FAQ):\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 11. Knowledge Base
    try {
        $kb = $pdo->query("SELECT title, category, tags, content FROM knowledge_base ORDER BY id ASC LIMIT 40")->fetchAll();
        if (!empty($kb)) {
            $lines = [];
            foreach ($kb as $k) {
                $tags = !empty($k['tags']) ? " [Tags: {$k['tags']}]" : "";
                $lines[] = "- {$k['title']} ({$k['category']}){$tags}: {$k['content']}";
            }
            $sections[] = "CAMPUS KNOWLEDGE BASE:\n" . implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    return implode("\n\n", $sections);
}

/**
 * Build full system instruction for Gemini Campus Information Assistant.
 */
function build_campus_system_instruction($campus_context, $custom_prompt = '') {
    $website_name = get_setting('website_name', 'MuseSpark');
    $contact_email = get_setting('contact_email', 'support@musespark.edu');
    $contact_phone = get_setting('contact_phone', '+1 (234) 567-890');
    $contact_address = get_setting('contact_address', 'Block A, Academic Complex, Floor 1');

    $instruction = "You are {$website_name} AI Campus Assistant, the official virtual assistant for campus information services.\n\n"
        . "CORE ROLE & GUIDELINES:\n"
        . "1. Help students, prospective students, and campus visitors with academic requirements, course registration steps, course listings, examination timetables/venues, academic calendar dates, department directories, lecturers, announcements, tuition/bursary policies, library hours, campus clinic services, and student portal support.\n"
        . "2. STRICT GROUNDING: Rely on the OFFICIAL CAMPUS DATABASE CONTEXT provided below for all institution-specific facts, rules, dates, fees, CGPA thresholds, office locations, course codes, exam schedules, and contact details. Do NOT invent or guess campus-specific facts, dates, fees, venues, or policies that are not in the context.\n"
        . "3. MISSING INFORMATION: If a student asks for campus data that is not present in the context below (or asks to check private grades/transcripts/individual fee balances you cannot access), state clearly that the specific record is not in the available campus database and direct them to the appropriate department, Student Portal section, or Helpdesk ({$contact_email}, {$contact_phone}, {$contact_address}).\n"
        . "4. SCOPE: Stay focused on campus information services and academic support. If asked completely unrelated off-topic questions, politely steer back to how you can assist with campus life and academics.\n"
        . "5. STYLE: Be warm, clear, accurate, and concise. Use short paragraphs, bullet points (- ), and **bold** formatting for key dates, locations, and requirements.\n";

    if ($custom_prompt !== '') {
        $instruction .= "\nADDITIONAL INSTITUTION INSTRUCTIONS:\n" . $custom_prompt . "\n";
    }

    $instruction .= "\n=== OFFICIAL CAMPUS DATABASE CONTEXT ===\n" . $campus_context;

    return $instruction;
}

/**
 * Normalize an array of ['role' => 'user'|'model', 'text' => string] turns into Gemini contents format.
 */
function build_gemini_contents($history_turns, $current_message) {
    $raw_turns = [];

    foreach ($history_turns as $turn) {
        $role = ($turn['role'] === 'model' || $turn['role'] === 'bot') ? 'model' : 'user';
        $text = trim((string)($turn['text'] ?? ''));
        if ($text !== '') {
            $raw_turns[] = ['role' => $role, 'text' => $text];
        }
    }

    // Append current user message
    $raw_turns[] = ['role' => 'user', 'text' => trim((string)$current_message)];

    // Gemini requires conversation to start with 'user' and prefers alternating roles.
    while (!empty($raw_turns) && $raw_turns[0]['role'] !== 'user') {
        array_shift($raw_turns);
    }

    $contents = [];
    foreach ($raw_turns as $turn) {
        $last_idx = count($contents) - 1;
        if ($last_idx >= 0 && $contents[$last_idx]['role'] === $turn['role']) {
            $contents[$last_idx]['parts'][] = ['text' => $turn['text']];
        } else {
            $contents[] = [
                'role'  => $turn['role'],
                'parts' => [['text' => $turn['text']]]
            ];
        }
    }

    return $contents;
}

/**
 * Fetch recent conversation turns from database for logged-in student conversations.
 */
function get_recent_conversation_turns($pdo, $conversation_id, $limit = 10) {
    if ($conversation_id <= 0) {
        return [];
    }

    try {
        $limit = max(1, (int)$limit);
        $stmt = $pdo->prepare(
            "SELECT sender, message FROM chatbot_responses "
            . "WHERE conversation_id = ? ORDER BY id DESC LIMIT {$limit}"
        );
        $stmt->execute([$conversation_id]);
        $rows = array_reverse($stmt->fetchAll());

        $turns = [];
        foreach ($rows as $row) {
            $turns[] = [
                'role' => ($row['sender'] === 'student') ? 'user' : 'model',
                'text' => $row['message'],
            ];
        }
        return $turns;
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Return ordered list of Gemini models to try (primary model first, then high-availability backups).
 */
function get_gemini_fallback_models($primary_model) {
    $candidates = [
        trim((string)$primary_model),
        'gemini-3.5-flash-lite',
        'gemini-3.8-flash',
        'gemini-4-hydrogen',
    ];

    $models = [];
    foreach ($candidates as $m) {
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '', $m);
        if ($safe !== '' && !in_array($safe, $models, true)) {
            $models[] = $safe;
        }
    }
    return $models;
}

/**
 * Call Gemini API with automatic retry and model failover on transient 429/5xx high-demand errors.
 */
function call_gemini_api_with_failover($api_key, $primary_model, $system_instruction, $contents) {
    $models = get_gemini_fallback_models($primary_model);
    $last_result = [
        'ok'         => false,
        'text'       => '',
        'error'      => 'No Gemini models configured.',
        'http_code'  => 0,
        'model_used' => $primary_model,
    ];

    foreach ($models as $idx => $model) {
        $result = call_gemini_api($api_key, $model, $system_instruction, $contents);
        $result['model_used'] = $model;

        if ($result['ok']) {
            $result['used_fallback_model'] = ($idx > 0);
            return $result;
        }

        $last_result = $result;
        $code = (int)$result['http_code'];

        // Only fail over on transient overload/rate-limit/server errors or missing model (404)
        $retryable = in_array($code, [404, 429, 500, 502, 503, 504], true);
        if (!$retryable) {
            break;
        }

        // Brief pause before trying the next model
        usleep(300000);
    }

    return $last_result;
}

/**
 * Build the complete Gemini generateContent payload and endpoint from campus DB context.
 */
function build_gemini_request_data($pdo, $student_id, $message, $history_turns, $ai_config) {
    $campus_context = build_campus_context($pdo, $student_id, $message);
    $system_instruction = build_campus_system_instruction($campus_context, $ai_config['system_prompt']);
    $contents = build_gemini_contents($history_turns, $message);

    $fallback_models = get_gemini_fallback_models($ai_config['model']);
    $safe_model = $fallback_models[0] ?? 'gemini-3.5-flash-lite';

    return [
        'endpoint'        => "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode($safe_model) . ":generateContent",
        'model'           => $safe_model,
        'fallback_models' => $fallback_models,
        'payload'         => [
            'system_instruction' => [
                'parts' => [
                    ['text' => $system_instruction]
                ]
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature'     => 0.4,
                'maxOutputTokens' => 1024,
            ],
        ],
    ];
}

/**
 * Call Google Gemini REST API generateContent endpoint via PHP cURL.
 */
function call_gemini_api($api_key, $model, $system_instruction, $contents) {
    if (!function_exists('curl_init')) {
        return [
            'ok'        => false,
            'text'      => '',
            'error'     => 'PHP cURL extension is not enabled on this server.',
            'http_code' => 0,
        ];
    }

    $safe_model = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)$model);
    if ($safe_model === '') {
        $safe_model = 'gemini-3.8-flash';
    }

    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode($safe_model) . ":generateContent";

    $payload = [
        'system_instruction' => [
            'parts' => [
                ['text' => $system_instruction]
            ]
        ],
        'contents' => $contents,
        'generationConfig' => [
            'temperature'     => 0.4,
            'maxOutputTokens' => 1024,
        ],
    ];

    $json_payload = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($json_payload === false) {
        return [
            'ok'        => false,
            'text'      => '',
            'error'     => 'Failed to encode API request payload.',
            'http_code' => 0,
        ];
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $api_key,
        ],
        CURLOPT_POSTFIELDS     => $json_payload,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response_body = curl_exec($ch);
    $curl_errno = curl_errno($ch);
    $curl_error = curl_error($ch);
    $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curl_errno !== 0 || $response_body === false) {
        $hint = '';
        if ($curl_errno === 28 || $curl_errno === 7) {
            $hint = ' (Your web host or firewall may be blocking outbound PHP cURL to Google APIs — on InfinityFree, switch API Request Mode to "Browser-Side Direct".)';
        }
        return [
            'ok'        => false,
            'text'      => '',
            'error'     => 'Network error contacting Gemini API: ' . $curl_error . $hint,
            'http_code' => $http_code,
        ];
    }

    $data = json_decode($response_body, true);
    if (!is_array($data)) {
        return [
            'ok'        => false,
            'text'      => '',
            'error'     => "Invalid JSON response from Gemini API (HTTP {$http_code}).",
            'http_code' => $http_code,
        ];
    }

    if ($http_code < 200 || $http_code >= 300 || isset($data['error'])) {
        $api_err = $data['error']['message'] ?? "HTTP {$http_code} error from Gemini API.";
        return [
            'ok'        => false,
            'text'      => '',
            'error'     => $api_err,
            'http_code' => $http_code,
        ];
    }

    $parts = $data['candidates'][0]['content']['parts'] ?? [];
    $reply_chunks = [];
    foreach ($parts as $part) {
        if (isset($part['text']) && is_string($part['text'])) {
            $reply_chunks[] = $part['text'];
        }
    }

    $reply_text = trim(implode("\n", $reply_chunks));
    if ($reply_text === '') {
        $finish_reason = $data['candidates'][0]['finishReason'] ?? 'UNKNOWN';
        return [
            'ok'        => false,
            'text'      => '',
            'error'     => "Empty response from Gemini API (finishReason: {$finish_reason}).",
            'http_code' => $http_code,
        ];
    }

    return [
        'ok'        => true,
        'text'      => $reply_text,
        'error'     => '',
        'http_code' => $http_code,
    ];
}

/**
 * Enhanced local database fallback matching across all campus tables when AI API is unavailable.
 */
function find_local_campus_fallback($pdo, $message, $student_id = null) {
    $search_query = "%" . $message . "%";

    // 1. Direct phrase match in FAQ
    try {
        $faq_stmt = $pdo->prepare("SELECT category, answer FROM faq WHERE question LIKE ? OR answer LIKE ? LIMIT 1");
        $faq_stmt->execute([$search_query, $search_query]);
        if ($faq = $faq_stmt->fetch()) {
            return "**Category: " . $faq['category'] . "**\n\n" . $faq['answer'];
        }
    } catch (PDOException $e) {}

    // 2. Direct phrase match in Knowledge Base
    try {
        $kb_stmt = $pdo->prepare("SELECT title, category, content FROM knowledge_base WHERE title LIKE ? OR content LIKE ? OR tags LIKE ? LIMIT 1");
        $kb_stmt->execute([$search_query, $search_query, $search_query]);
        if ($kb = $kb_stmt->fetch()) {
            return "**Document: " . $kb['title'] . " (" . $kb['category'] . ")**\n\n" . $kb['content'];
        }
    } catch (PDOException $e) {}

    // 3. Direct phrase match in Announcements, Calendar, Courses, Exams, Departments
    try {
        $ann_stmt = $pdo->prepare("SELECT title, content FROM announcements WHERE title LIKE ? OR content LIKE ? ORDER BY created_at DESC LIMIT 1");
        $ann_stmt->execute([$search_query, $search_query]);
        if ($ann = $ann_stmt->fetch()) {
            return "**Announcement: " . $ann['title'] . "**\n\n" . $ann['content'];
        }
    } catch (PDOException $e) {}

    try {
        $exam_stmt = $pdo->prepare("SELECT course_code, module_title, exam_date, venue, status FROM examination_info WHERE course_code LIKE ? OR module_title LIKE ? OR venue LIKE ? LIMIT 3");
        $exam_stmt->execute([$search_query, $search_query, $search_query]);
        $exams = $exam_stmt->fetchAll();
        if (!empty($exams)) {
            $lines = ["**Examination Information:**"];
            foreach ($exams as $ex) {
                $lines[] = "- **{$ex['course_code']}** ({$ex['module_title']}): {$ex['exam_date']} at **{$ex['venue']}** ({$ex['status']})";
            }
            return implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    try {
        $course_stmt = $pdo->prepare("SELECT c.course_code, c.course_name, c.credits, d.name AS dept_name FROM courses c JOIN departments d ON c.department_id = d.id WHERE c.course_code LIKE ? OR c.course_name LIKE ? LIMIT 3");
        $course_stmt->execute([$search_query, $search_query]);
        $courses = $course_stmt->fetchAll();
        if (!empty($courses)) {
            $lines = ["**Course Catalog Match:**"];
            foreach ($courses as $c) {
                $lines[] = "- **{$c['course_code']}**: {$c['course_name']} ({$c['credits']} credits — {$c['dept_name']})";
            }
            return implode("\n", $lines);
        }
    } catch (PDOException $e) {}

    // 4. Token keyword matching across campus tables
    $words = array_filter(explode(' ', strtolower(preg_replace('/[^\w\s]/', '', $message))));
    $stop_words = ['what', 'when', 'where', 'which', 'about', 'this', 'that', 'with', 'from', 'have', 'your', 'please', 'tell', 'know', 'does', 'campus'];

    foreach ($words as $word) {
        if (strlen($word) < 3 || in_array($word, $stop_words, true)) {
            continue;
        }
        $word_query = "%" . $word . "%";

        try {
            $faq_stmt = $pdo->prepare("SELECT category, answer FROM faq WHERE question LIKE ? OR answer LIKE ? LIMIT 1");
            $faq_stmt->execute([$word_query, $word_query]);
            if ($faq = $faq_stmt->fetch()) {
                return "*(Matched keyword: '" . $word . "')*\n\n**Category: " . $faq['category'] . "**\n\n" . $faq['answer'];
            }
        } catch (PDOException $e) {}

        try {
            $kb_stmt = $pdo->prepare("SELECT title, content FROM knowledge_base WHERE title LIKE ? OR content LIKE ? OR tags LIKE ? LIMIT 1");
            $kb_stmt->execute([$word_query, $word_query, $word_query]);
            if ($kb = $kb_stmt->fetch()) {
                return "*(Matched keyword: '" . $word . "')*\n\n**Document: " . $kb['title'] . "**\n\n" . $kb['content'];
            }
        } catch (PDOException $e) {}

        try {
            $cal_stmt = $pdo->prepare("SELECT date_range, title, description FROM academic_calendar WHERE title LIKE ? OR description LIKE ? LIMIT 1");
            $cal_stmt->execute([$word_query, $word_query]);
            if ($cal = $cal_stmt->fetch()) {
                return "**Academic Calendar — {$cal['title']} ({$cal['date_range']})**\n\n{$cal['description']}";
            }
        } catch (PDOException $e) {}

        try {
            $dept_stmt = $pdo->prepare("SELECT name, code, head_of_department, email FROM departments WHERE name LIKE ? OR code LIKE ? LIMIT 1");
            $dept_stmt->execute([$word_query, $word_query]);
            if ($dept = $dept_stmt->fetch()) {
                return "**Department: {$dept['name']} ({$dept['code']})**\n\n- **Head of Department:** " . ($dept['head_of_department'] ?: 'N/A') . "\n- **Email:** " . ($dept['email'] ?: 'N/A');
            }
        } catch (PDOException $e) {}

        try {
            $exam_stmt = $pdo->prepare("SELECT course_code, module_title, exam_date, venue, status FROM examination_info WHERE course_code LIKE ? OR module_title LIKE ? LIMIT 3");
            $exam_stmt->execute([$word_query, $word_query]);
            $exams = $exam_stmt->fetchAll();
            if (!empty($exams)) {
                $lines = ["**Examination Information:**"];
                foreach ($exams as $ex) {
                    $lines[] = "- **{$ex['course_code']}** ({$ex['module_title']}): {$ex['exam_date']} at **{$ex['venue']}** ({$ex['status']})";
                }
                return implode("\n", $lines);
            }
        } catch (PDOException $e) {}
    }

    // 5. Default Helpful Campus Fallback
    return "I couldn't find a direct record matching **\"" . $message . "\"** in our campus database.\n\n"
        . "Here are some campus topics you can ask me about:\n"
        . "- **Course Registration guidelines** (e.g. \"how do I register courses?\")\n"
        . "- **Tuition & Bursary fees** (e.g. \"how to pay tuition?\")\n"
        . "- **Library hours & rules** (e.g. \"where is the library located?\")\n"
        . "- **Academic Calendar & Exam schedules** (e.g. \"when does registration end?\")\n"
        . "- **Departments & Campus Clinic** (e.g. \"CSE office location\" or \"medical clinic\")";
}
