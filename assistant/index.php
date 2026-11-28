<?php
// assistant/index.php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/ai_helper.php';

$website_name = get_setting('website_name', 'MuseSpark');
$website_logo = get_setting('website_logo', '');
$ai_active = is_gemini_ai_ready();

// Check if student is logged in
$student_id = null;
$conversations = [];
$active_conv_id = null;
$messages = [];

if (is_student_logged_in()) {
    $student_id = $_SESSION['student_id'];
    
    // Fetch conversations list
    try {
        $conv_stmt = $pdo->prepare("SELECT * FROM conversations WHERE student_id = ? ORDER BY created_at DESC");
        $conv_stmt->execute([$student_id]);
        $conversations = $conv_stmt->fetchAll();
    } catch (PDOException $e) {
        $conversations = [];
    }

    // Set active conversation
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $active_conv_id = (int)$_GET['id'];
        
        // Verify conversation ownership
        $owner_stmt = $pdo->prepare("SELECT id FROM conversations WHERE id = ? AND student_id = ? LIMIT 1");
        $owner_stmt->execute([$active_conv_id, $student_id]);
        if (!$owner_stmt->fetch()) {
            $active_conv_id = null; // Unauthorized or missing
        }
    }

    // Fallback to latest conversation if none selected
    if ($active_conv_id === null && !empty($conversations)) {
        $active_conv_id = $conversations[0]['id'];
    }

    // Fetch messages for active conversation
    if ($active_conv_id !== null) {
        try {
            $msg_stmt = $pdo->prepare("SELECT * FROM chatbot_responses WHERE conversation_id = ? ORDER BY created_at ASC");
            $msg_stmt->execute([$active_conv_id]);
            $messages = $msg_stmt->fetchAll();
        } catch (PDOException $e) {
            $messages = [];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitize_html($website_name); ?> AI Chatbot | Smart Campus Assistant</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Global CSS -->
    <link href="../assets/css/style.css?v=1.7" rel="stylesheet">
    <!-- Dashboard specific CSS (includes chat) -->
    <link href="../assets/css/dashboard.css?v=1.7" rel="stylesheet">
    <?php render_custom_colors_css(); ?>
    <style>
        body {
            height: 100vh;
            overflow: hidden;
        }
        .chat-wrapper {
            display: flex;
            height: 100vh;
            width: 100%;
        }
        #chat-sidebar {
            width: 300px;
            background-color: #0B131A;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }
        #chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
            background-color: var(--background);
            transition: all 0.3s ease;
        }
        .conv-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 18px;
            color: rgba(255, 255, 255, 0.7);
            border-radius: 8px;
            margin-bottom: 5px;
            text-decoration: none;
            transition: all 0.2s;
        }
        .conv-link:hover, .conv-link.active {
            color: #ffffff;
            background-color: rgba(20, 184, 166, 0.15);
        }
        /* Mobile sidebar toggles */
        @media (max-width: 767.98px) {
            #chat-sidebar {
                position: fixed;
                left: -300px;
                height: 100vh;
                z-index: 1000;
            }
            #chat-sidebar.active {
                left: 0;
            }
        }
    </style>
</head>
<body>

    <div class="chat-wrapper">
        
        <!-- Chat Left Sidebar (Conversations History) -->
        <div id="chat-sidebar">
            <div class="sidebar-header p-4 border-bottom border-secondary border-opacity-10 d-flex align-items-center justify-content-between">
                <a href="../index.php" class="d-flex align-items-center text-white text-decoration-none">
                    <?php if (!empty($website_logo) && file_exists('../assets/uploads/' . $website_logo)): ?>
                        <img src="../assets/uploads/<?php echo $website_logo; ?>" alt="Logo" class="me-2" style="height: 28px; max-width: 90px; object-fit: contain;">
                    <?php else: ?>
                        <i class="fas fa-microchip text-teal me-2 fs-4" style="color:#14B8A6;"></i>
                    <?php endif; ?>
                    <span class="logo-glow fs-4"><?php echo sanitize_html($website_name); ?></span>
                </a>
                <button class="btn btn-sm text-white d-md-none" onclick="document.getElementById('chat-sidebar').classList.toggle('active')"><i class="fas fa-times"></i></button>
            </div>

            <div class="p-3">
                <?php if ($student_id !== null): ?>
                    <a href="api.php?action=new_conversation" class="btn btn-outline-light w-100 py-2 rounded-3 text-start mb-3"><i class="fas fa-plus me-2 text-teal"></i>New Chat</a>
                <?php else: ?>
                    <div class="alert bg-dark text-secondary small border-0 mb-3">
                        <i class="fas fa-circle-info me-2 text-teal"></i>Login to save and reload conversation histories.
                        <a href="../student/login.php" class="text-teal d-block mt-1 fw-bold">Login Portal</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Conversations History List -->
            <div class="flex-grow-1 overflow-y-auto px-3">
                <div class="text-secondary small fw-bold mb-2 uppercase px-2">CHATS HISTORY</div>
                <?php if ($student_id === null): ?>
                    <p class="text-secondary small px-2">Operating in public demo mode.</p>
                <?php elseif (empty($conversations)): ?>
                    <p class="text-secondary small px-2">No past conversations.</p>
                <?php else: ?>
                    <div class="d-flex flex-column">
                        <?php foreach ($conversations as $conv): ?>
                            <a href="index.php?id=<?php echo $conv['id']; ?>" class="conv-link <?php echo ($active_conv_id === (int)$conv['id']) ? 'active' : ''; ?>">
                                <span class="text-truncate me-2 small"><i class="far fa-message me-2 text-secondary"></i><?php echo sanitize_html($conv['title']); ?></span>
                                <span class="small text-secondary" style="font-size:0.75rem;"><?php echo date("m/d", strtotime($conv['created_at'])); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="p-3 border-top border-secondary border-opacity-10">
                <?php if ($student_id !== null): ?>
                    <a href="../student/dashboard.php" class="btn btn-outline-teal btn-sm w-100 py-2 text-white border-secondary border-opacity-50" style="border: 1px solid var(--secondary);"><i class="fas fa-graduation-cap me-2"></i>Student Portal</a>
                <?php else: ?>
                    <a href="../index.php" class="btn btn-outline-light btn-sm w-100 py-2"><i class="fas fa-arrow-left me-2"></i>Home Page</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile Sidebar Backdrop Overlay -->
        <div id="chat-sidebar-overlay" class="d-md-none" onclick="document.getElementById('chat-sidebar').classList.remove('active')"></div>

        <!-- Chat Right Main Panel -->
        <div id="chat-main">
            <!-- Header bar -->
            <header class="d-flex align-items-center dashboard-navbar px-4 py-3" style="position: -webkit-sticky; position: sticky; top: 0; z-index: 1020; margin-bottom: 0;">
                <button class="btn border-0 text-white d-md-none me-3" onclick="document.getElementById('chat-sidebar').classList.add('active')">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div>
                    <h5 class="mb-0 text-white fw-bold"><?php echo sanitize_html($website_name); ?> Assistant</h5>
                    <small class="text-white opacity-75"><i class="fas fa-circle text-success me-1" style="font-size:0.55rem;"></i><?php echo $ai_active ? 'Gemini AI &amp; Campus Knowledge Online' : 'Campus Knowledge Server Online'; ?></small>
                </div>

                <div class="ms-auto d-flex align-items-center gap-3">
                    <!-- Light / Dark Mode Toggle button -->
                    <button class="btn btn-light rounded-circle border-0 shadow-sm" id="theme-toggle-btn" title="Toggle Futuristic Dark Mode" style="width:40px; height:40px; background: rgba(255,255,255,0.15); color: #ffffff;">
                        <i class="fas fa-moon"></i>
                    </button>

                    <?php if ($student_id !== null): ?>
                        <div class="d-flex align-items-center text-white">
                            <div class="bg-teal text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px; font-weight: bold; background-color: var(--secondary);">
                                <?php echo strtoupper(substr($_SESSION['student_name'], 0, 1)); ?>
                            </div>
                            <span class="small fw-semibold d-none d-sm-inline-block text-white"><?php echo sanitize_html($_SESSION['student_name']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Active Conversation ID Hidden input -->
            <input type="hidden" id="active-conversation-id" value="<?php echo ($active_conv_id) ? $active_conv_id : '0'; ?>">

            <!-- Chat History Messages Panel -->
            <div class="chat-history flex-grow-1" id="chat-history">
                
                <?php if (empty($messages)): ?>
                    <!-- Welcome Graphic and suggestions if chat is empty -->
                    <div class="text-center py-5 max-width-600 mx-auto">
                        <div class="avatar-circle bg-teal text-white p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-4" style="width: 80px; height: 80px; font-size: 2.5rem; background-color: #0F766E;">
                            <i class="fas fa-robot"></i>
                        </div>
                        <h2 class="mb-2">Spark Up A Conversation!</h2>
                        <p class="text-secondary mb-5">Ask me about academic course registrations, exam guidelines, department locations, library opening hours, and policies.</p>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="glass-card p-3 text-start suggest-chip h-100 bg-white border border-light">
                                    <h6 class="mb-1 text-teal fw-bold">Academic Requirements</h6>
                                    <small class="text-muted">What is the minimum CGPA required?</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="glass-card p-3 text-start suggest-chip h-100 bg-white border border-light">
                                    <h6 class="mb-1 text-teal fw-bold">Facilities & Library</h6>
                                    <small class="text-muted">Where is the library located?</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="glass-card p-3 text-start suggest-chip h-100 bg-white border border-light">
                                    <h6 class="mb-1 text-teal fw-bold">Important Calendars</h6>
                                    <small class="text-muted">When does registration end?</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="glass-card p-3 text-start suggest-chip h-100 bg-white border border-light">
                                    <h6 class="mb-1 text-teal fw-bold">Department Directory</h6>
                                    <small class="text-muted">CSE department office details.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Render actual database logs -->
                    <?php foreach ($messages as $msg): ?>
                        <div class="chat-message <?php echo ($msg['sender'] === 'student') ? 'student' : 'bot'; ?>">
                            <div class="chat-avatar shadow-sm">
                                <i class="fas <?php echo ($msg['sender'] === 'student') ? 'fa-user' : 'fa-robot'; ?>"></i>
                            </div>
                            <div class="message-bubble shadow-sm">
                                <span><?php echo format_chat_message_html($msg['message']); ?></span>
                                
                                <?php if ($msg['sender'] === 'bot' && $msg['id']): ?>
                                    <!-- Dynamic rating rendering -->
                                    <div class="feedback-actions mt-2">
                                        <button class="feedback-btn <?php echo ($msg['rating'] == 1) ? 'active' : ''; ?>" onclick="rateMessage(<?php echo $msg['id']; ?>, 1, this)">
                                            <i class="far fa-thumbs-up"></i> Helpful
                                        </button>
                                        <button class="feedback-btn <?php echo ($msg['rating'] == -1) ? 'active' : ''; ?>" onclick="rateMessage(<?php echo $msg['id']; ?>, -1, this)">
                                            <i class="far fa-thumbs-down"></i> Not Helpful
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Suggested chips footer prompt chips -->
            <div class="suggest-chips-container">
                <button class="suggest-chip">Gpa requirements</button>
                <button class="suggest-chip">Library hours</button>
                <button class="suggest-chip">registration deadline</button>
                <button class="suggest-chip">CSE office location</button>
                <button class="suggest-chip">How do I pay fees?</button>
            </div>

            <!-- Input area form console -->
            <div class="chat-input-area">
                <div class="chat-input-wrapper">
                    <!-- File input hidden -->
                    <input type="file" id="file-input-field" class="d-none" accept=".pdf,.doc,.docx,.txt,.jpg,.png">
                    <button class="chat-action-btn" id="file-upload-btn" title="Upload document / image for AI analysis">
                        <i class="fas fa-paperclip"></i>
                    </button>
                    
                    <input type="text" id="chat-input" class="chat-input-field" placeholder="Ask MuseSpark a question..." autocomplete="off">
                    
                    <button class="chat-action-btn" id="voice-input-btn" title="Voice Input (Speech to Text)">
                        <i class="fas fa-microphone"></i>
                    </button>
                    
                    <button class="chat-action-btn send-btn" id="send-btn" title="Send message">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
                <div class="text-center text-secondary mt-2" style="font-size:0.75rem;">
                    MuseSpark is an AI-powered helper. Verify critical policies with advisors.
                </div>
            </div>

        </div>

    </div>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Main JS helper -->
    <script src="../assets/js/main.js"></script>
    <!-- Chat controller JS -->
    <script src="../assets/js/assistant.js?v=2.0"></script>
</body>
</html>
