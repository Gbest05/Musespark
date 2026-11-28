<?php
// assistant/api.php
header('Content-Type: application/json');
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ai_helper.php';

// Action redirection: create a new conversation and redirect
if (isset($_GET['action']) && $_GET['action'] === 'new_conversation') {
    if (is_student_logged_in()) {
        $student_id = $_SESSION['student_id'];
        try {
            $stmt = $pdo->prepare("INSERT INTO conversations (student_id, title) VALUES (?, 'New Conversation')");
            $stmt->execute([$student_id]);
            $new_id = $pdo->lastInsertId();
            header("Location: index.php?id=" . $new_id);
            exit;
        } catch (PDOException $e) {
            header("Location: index.php");
            exit;
        }
    } else {
        header("Location: index.php");
        exit;
    }
}

// POST message processing (Gemini Campus AI + Local Campus DB Fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = isset($_POST['action']) ? sanitize_input($_POST['action']) : 'send_message';

    // Persist assistant reply produced in browser-direct mode
    if ($post_action === 'save_assistant_reply') {
        $reply_text = isset($_POST['reply']) ? trim((string)$_POST['reply']) : '';
        $conversation_id = isset($_POST['conversation_id']) ? (int)$_POST['conversation_id'] : 0;

        if ($reply_text === '') {
            echo json_encode(['status' => 'error', 'message' => 'Empty reply.']);
            exit;
        }

        $student_id = is_student_logged_in() ? (int)$_SESSION['student_id'] : null;
        $bot_message_id = null;

        if ($student_id !== null && $conversation_id > 0) {
            try {
                $owner_stmt = $pdo->prepare("SELECT id FROM conversations WHERE id = ? AND student_id = ? LIMIT 1");
                $owner_stmt->execute([$conversation_id, $student_id]);
                if ($owner_stmt->fetch()) {
                    $bot_stmt = $pdo->prepare("INSERT INTO chatbot_responses (conversation_id, sender, message) VALUES (?, 'bot', ?)");
                    $bot_stmt->execute([$conversation_id, $reply_text]);
                    $bot_message_id = $pdo->lastInsertId();
                }
            } catch (PDOException $e) {}
        }

        if ($bot_message_id === null) {
            $bot_message_id = rand(10000, 99999);
        }

        echo json_encode([
            'status'     => 'success',
            'message_id' => $bot_message_id,
        ]);
        exit;
    }

    $message = isset($_POST['message']) ? sanitize_input($_POST['message']) : '';
    $conversation_id = isset($_POST['conversation_id']) ? (int)$_POST['conversation_id'] : 0;

    if (empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Empty message.']);
        exit;
    }

    // Cap overly long messages to keep prompts clean
    if (function_exists('mb_strlen') && mb_strlen($message, 'UTF-8') > 2000) {
        $message = mb_substr($message, 0, 2000, 'UTF-8');
    } elseif (strlen($message) > 2000) {
        $message = substr($message, 0, 2000);
    }

    $student_id = is_student_logged_in() ? (int)$_SESSION['student_id'] : null;
    $new_conv_id = null;

    // Enforce conversation ownership for logged-in students; guest mode stays at 0
    if ($student_id === null) {
        $conversation_id = 0;
    } elseif ($conversation_id > 0) {
        try {
            $owner_stmt = $pdo->prepare("SELECT id FROM conversations WHERE id = ? AND student_id = ? LIMIT 1");
            $owner_stmt->execute([$conversation_id, $student_id]);
            if (!$owner_stmt->fetch()) {
                $conversation_id = 0;
            }
        } catch (PDOException $e) {
            $conversation_id = 0;
        }
    }

    // 1. Collect prior conversation turns before inserting the current user message
    $history_turns = [];
    if ($conversation_id > 0) {
        $history_turns = get_recent_conversation_turns($pdo, $conversation_id, 10);
    } elseif (isset($_POST['history']) && is_string($_POST['history'])) {
        $decoded_history = json_decode($_POST['history'], true);
        if (is_array($decoded_history)) {
            foreach (array_slice($decoded_history, -8) as $turn) {
                if (!is_array($turn) || empty($turn['text']) || !is_string($turn['text'])) {
                    continue;
                }
                $role = (isset($turn['role']) && $turn['role'] === 'model') ? 'model' : 'user';
                $history_turns[] = [
                    'role' => $role,
                    'text' => sanitize_input($turn['text']),
                ];
            }
        }
    }

    // 2. Manage/Create conversation if logged in and conversation_id is 0
    if ($student_id !== null && $conversation_id === 0) {
        $words = explode(' ', $message);
        $title = implode(' ', array_slice($words, 0, 5));
        if (strlen($title) > 50) $title = substr($title, 0, 47) . '...';
        if (empty($title)) $title = "New Chat";

        try {
            $conv_stmt = $pdo->prepare("INSERT INTO conversations (student_id, title) VALUES (?, ?)");
            $conv_stmt->execute([$student_id, $title]);
            $conversation_id = (int)$pdo->lastInsertId();
            $new_conv_id = $conversation_id;
        } catch (PDOException $e) {
            $conversation_id = 0;
        }
    }

    // Save Student Message if conversation_id is set
    if ($conversation_id > 0) {
        try {
            $msg_stmt = $pdo->prepare("INSERT INTO chatbot_responses (conversation_id, sender, message) VALUES (?, 'student', ?)");
            $msg_stmt->execute([$conversation_id, $message]);
        } catch (PDOException $e) {
            // Ignore error and proceed
        }
    }

    // 3. Generate Reply: Campus-Grounded Google Gemini API with Local Campus DB Fallback
    $reply = "";
    $reply_source = "local_db";
    $ai_config = get_ai_config();

    if ($ai_config['enabled'] && $ai_config['api_key'] !== '') {
        $request_data = build_gemini_request_data($pdo, $student_id, $message, $history_turns, $ai_config);

        if ($ai_config['transport_mode'] === 'browser') {
            $fallback_reply = find_local_campus_fallback($pdo, $message, $student_id);
            echo json_encode([
                'status'              => 'browser_ai',
                'endpoint'            => $request_data['endpoint'],
                'fallback_models'     => $request_data['fallback_models'],
                'api_key'             => $ai_config['api_key'],
                'payload'             => $request_data['payload'],
                'conversation_id'     => $conversation_id,
                'new_conversation_id' => $new_conv_id,
                'fallback_reply'      => $fallback_reply,
            ]);
            exit;
        }

        $system_instruction = $request_data['payload']['system_instruction']['parts'][0]['text'];
        $contents = $request_data['payload']['contents'];

        $ai_result = call_gemini_api_with_failover(
            $ai_config['api_key'],
            $ai_config['model'],
            $system_instruction,
            $contents
        );

        if ($ai_result['ok']) {
            $reply = $ai_result['text'];
            $reply_source = "gemini";
        } else {
            error_log("[MuseSpark Gemini API Fallback] " . $ai_result['error']);
        }
    }

    // Fallback to local campus database search if Gemini is disabled, unconfigured, or failed
    if ($reply === "") {
        $reply = find_local_campus_fallback($pdo, $message, $student_id);
        $reply_source = "local_db";
    }

    // Save Bot Reply if conversation_id is set
    $bot_message_id = null;
    if ($conversation_id > 0) {
        try {
            $bot_stmt = $pdo->prepare("INSERT INTO chatbot_responses (conversation_id, sender, message) VALUES (?, 'bot', ?)");
            $bot_stmt->execute([$conversation_id, $reply]);
            $bot_message_id = $pdo->lastInsertId();
        } catch (PDOException $e) {
            // Continue
        }
    } else {
        $bot_message_id = rand(10000, 99999);
    }

    echo json_encode([
        'status'              => 'success',
        'reply'               => $reply,
        'message_id'          => $bot_message_id,
        'new_conversation_id' => $new_conv_id,
        'source'              => $reply_source,
    ]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
exit;
?>
