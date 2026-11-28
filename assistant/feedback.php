<?php
// chatbot/feedback.php
header('Content-Type: application/json');
require_once '../config/db.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_id = isset($_POST['message_id']) ? (int)$_POST['message_id'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : null;
    $feedback = isset($_POST['feedback']) ? sanitize_input($_POST['feedback']) : '';

    if ($message_id <= 0 || ($rating !== 1 && $rating !== -1)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
        exit;
    }

    try {
        // Update rating for the response message
        $stmt = $pdo->prepare("UPDATE chatbot_responses SET rating = ?, rating_feedback = ? WHERE id = ? LIMIT 1");
        $stmt->execute([$rating, $feedback, $message_id]);

        echo json_encode(['status' => 'success', 'message' => 'Feedback saved.']);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database update failed.']);
        exit;
    }
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
exit;
?>
