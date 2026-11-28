<?php
// admin/settings.php
$page_title = "System Settings";
$breadcrumb_active = "Settings";

require_once 'includes/header.php';
require_once '../includes/ai_helper.php';

$error = "";
$success_msg = "";
$ai_test_result = null;
$current_admin_id = $_SESSION['admin_id'];

// Process POST modifications
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['update_landing'])) {
            // Save landing page editor texts
            $hero_title = sanitize_input($_POST['hero_title']);
            $hero_desc = sanitize_input($_POST['hero_description']);
            $feat_title = sanitize_input($_POST['features_title']);
            $feat_desc = sanitize_input($_POST['features_description']);
            $web_name = sanitize_input($_POST['website_name']);
            $cont_address = sanitize_input($_POST['contact_address']);
            $cont_email = sanitize_input($_POST['contact_email']);
            $cont_phone = sanitize_input($_POST['contact_phone']);
            $test_title = sanitize_input($_POST['testimonials_title']);
            $test_desc = sanitize_input($_POST['testimonials_description']);
            $primary_color = sanitize_input($_POST['primary_color']);
            $secondary_color = sanitize_input($_POST['secondary_color']);
            $accent_color = sanitize_input($_POST['accent_color']);

            if (!preg_match('/^#[a-fA-F0-9]{6}$/', $primary_color) || 
                !preg_match('/^#[a-fA-F0-9]{6}$/', $secondary_color) || 
                !preg_match('/^#[a-fA-F0-9]{6}$/', $accent_color)) {
                $error = "Colors must be valid 6-digit hex values (e.g. #0F766E).";
            } else {
                set_setting('hero_title', $hero_title);
                set_setting('hero_description', $hero_desc);
                set_setting('features_title', $feat_title);
                set_setting('features_description', $feat_desc);
                set_setting('website_name', $web_name);
                set_setting('contact_address', $cont_address);
                set_setting('contact_email', $cont_email);
                set_setting('contact_phone', $cont_phone);
                set_setting('testimonials_title', $test_title);
                set_setting('testimonials_description', $test_desc);
                set_setting('primary_color', $primary_color);
                set_setting('secondary_color', $secondary_color);
                set_setting('accent_color', $accent_color);
            }

            // Handle Logo Image Upload
            if (isset($_FILES['website_logo']) && $_FILES['website_logo']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['website_logo']['tmp_name'];
                $file_name = $_FILES['website_logo']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
                
                if (in_array($ext, $allowed)) {
                    $new_name = 'logo_' . time() . '.' . $ext;
                    if (move_uploaded_file($file_tmp, '../assets/uploads/' . $new_name)) {
                        set_setting('website_logo', $new_name);
                    }
                } else {
                    $error = "Invalid logo file type. Supported: JPG, PNG, GIF, SVG.";
                }
            }

            // Handle Hero Image Upload
            if (isset($_FILES['hero_image']) && $_FILES['hero_image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['hero_image']['tmp_name'];
                $file_name = $_FILES['hero_image']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
                
                if (in_array($ext, $allowed)) {
                    $new_name = 'hero_' . time() . '.' . $ext;
                    if (move_uploaded_file($file_tmp, '../assets/uploads/' . $new_name)) {
                        set_setting('hero_image', $new_name);
                    }
                } else {
                    $error = "Invalid hero banner file type. Supported: JPG, PNG, GIF, SVG.";
                }
            }

            if (empty($error)) {
                set_flash_message('success', 'Landing Page content, branding, and images updated successfully!');
                header("Location: settings.php");
                exit;
            }
        } elseif (isset($_POST['upload_photo'])) {
            // Process admin photo upload
            if (isset($_FILES['admin_photo']) && $_FILES['admin_photo']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['admin_photo']['tmp_name'];
                $file_name = $_FILES['admin_photo']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($ext, $allowed)) {
                    $new_name = 'admin_' . $current_admin_id . '_' . time() . '.' . $ext;
                    $dest = '../assets/uploads/' . $new_name;

                    if (move_uploaded_file($file_tmp, $dest)) {
                        try {
                            $stmt = $pdo->prepare("UPDATE admin SET profile_pic = ? WHERE id = ?");
                            $stmt->execute([$new_name, $current_admin_id]);
                            
                            // Update active session parameter
                            $_SESSION['admin_profile_pic'] = $new_name;
                            
                            set_flash_message('success', 'Profile photo updated successfully!');
                            header("Location: settings.php");
                            exit;
                        } catch (PDOException $e) {
                            $error = "Failed to save to database: " . $e->getMessage();
                        }
                    } else {
                        $error = "Failed to save file on server.";
                    }
                } else {
                    $error = "Unsupported image format. Allowed: JPG, PNG, GIF.";
                }
            } else {
                $error = "Please choose a valid photo file to upload.";
            }
        } elseif (isset($_POST['update_ai_settings']) || isset($_POST['test_ai_connection'])) {
            $ai_enabled = isset($_POST['gemini_api_enabled']) ? '1' : '0';
            $new_api_key = trim((string)($_POST['gemini_api_key'] ?? ''));
            $clear_key = isset($_POST['clear_gemini_api_key']);
            $selected_model = sanitize_input($_POST['gemini_model'] ?? 'gemini-3.5-flash-lite');
            $custom_model = sanitize_input($_POST['gemini_model_custom'] ?? '');
            $final_model = ($selected_model === 'custom' && $custom_model !== '') ? $custom_model : ($selected_model === 'custom' ? 'gemini-3.5-flash-lite' : $selected_model);
            $custom_prompt = trim((string)($_POST['gemini_system_prompt'] ?? ''));
            $transport_mode = sanitize_input($_POST['gemini_transport_mode'] ?? 'server');
            if (!in_array($transport_mode, ['server', 'browser'], true)) {
                $transport_mode = 'server';
            }

            if (isset($_POST['test_ai_connection'])) {
                $existing_cfg = get_ai_config();
                $key_to_test = $new_api_key !== '' ? $new_api_key : $existing_cfg['api_key'];
                if ($key_to_test === '') {
                    $ai_test_result = [
                        'ok' => false,
                        'message' => 'Please enter a Google Gemini API key (or save one first) before testing.'
                    ];
                } else {
                    $test_contents = build_gemini_contents([], 'Reply in one short sentence confirming the campus information service API is connected.');
                    $test_res = call_gemini_api_with_failover(
                        $key_to_test,
                        $final_model,
                        'You are MuseSpark Campus Information Assistant. Reply briefly.',
                        $test_contents
                    );
                    if ($test_res['ok']) {
                        $used_model = $test_res['model_used'] ?? $final_model;
                        $note = !empty($test_res['used_fallback_model'])
                            ? " (Primary model '{$final_model}' was busy; automatically failed over to '{$used_model}'. Consider switching your default model to '{$used_model}'.)"
                            : "";
                        $ai_test_result = [
                            'ok' => true,
                            'message' => 'Connected to ' . $used_model . '!' . $note . ' Sample reply: ' . $test_res['text']
                        ];
                    } else {
                        $ai_test_result = [
                            'ok' => false,
                            'message' => 'Connection failed (' . ($test_res['http_code'] ?: 'network') . '): ' . $test_res['error']
                        ];
                    }
                }
            } else {
                set_setting('gemini_api_enabled', $ai_enabled);
                set_setting('gemini_model', $final_model);
                set_setting('gemini_system_prompt', $custom_prompt);
                set_setting('gemini_transport_mode', $transport_mode);

                if ($clear_key) {
                    set_setting('gemini_api_key', '');
                } elseif ($new_api_key !== '') {
                    set_setting('gemini_api_key', $new_api_key);
                }

                set_flash_message('success', 'AI Chatbot API settings updated successfully!');
                header("Location: settings.php");
                exit;
            }
        }
    }
}

// Fetch current settings values
$hero_title = get_setting('hero_title', 'Empowering Campus Knowledge');
$hero_description = get_setting('hero_description', '');
$features_title = get_setting('features_title', 'A Smarter Campus Experience');
$features_description = get_setting('features_description', '');
$website_name = get_setting('website_name', 'MuseSpark');
$website_logo = get_setting('website_logo', '');
$hero_image = get_setting('hero_image', '');
$contact_address = get_setting('contact_address', 'Block A, Academic Complex, Floor 1');
$contact_email = get_setting('contact_email', 'support@musespark.edu');
$contact_phone = get_setting('contact_phone', '+1 (234) 567-890');
$testimonials_title = get_setting('testimonials_title', 'Loved by Students & Faculty');
$testimonials_description = get_setting('testimonials_description', 'Read how MuseSpark has transformed support structures in our institution.');
$primary_color = get_setting('primary_color', '#0F766E');
$secondary_color = get_setting('secondary_color', '#14B8A6');
$accent_color = get_setting('accent_color', '#F59E0B');

// Fetch AI Chatbot API configuration
$ai_config = get_ai_config();
$known_gemini_models = ['gemini-3.8-flash', 'gemini-3.5-flash-lite', 'gemini-4-hydrogen'];
$is_custom_model = !in_array($ai_config['model'], $known_gemini_models, true);
$masked_api_key = '';
if ($ai_config['api_key'] !== '') {
    $len = strlen($ai_config['api_key']);
    $masked_api_key = $len > 8
        ? substr($ai_config['api_key'], 0, 4) . str_repeat('•', 12) . substr($ai_config['api_key'], -4)
        : str_repeat('•', $len);
}

// Fetch admin profile
try {
    $admin_stmt = $pdo->prepare("SELECT profile_pic FROM admin WHERE id = ? LIMIT 1");
    $admin_stmt->execute([$current_admin_id]);
    $admin_pic = $admin_stmt->fetchColumn();
} catch (PDOException $e) {
    $admin_pic = null;
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-12">
        <h2 class="mb-1 text-dark"><i class="fas fa-sliders text-teal me-2" style="color:#0F766E;"></i>System Settings</h2>
        <p class="text-secondary small mb-0">Modify landing page elements, website branding/logo/hero graphics, and change profile photos.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<?php if ($ai_test_result !== null): ?>
    <div class="alert <?php echo $ai_test_result['ok'] ? 'alert-success' : 'alert-danger'; ?> alert-dismissible fade show mb-4" role="alert">
        <strong><i class="fas <?php echo $ai_test_result['ok'] ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?> me-2"></i>AI Connection Test:</strong>
        <?php echo sanitize_html($ai_test_result['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Forms -->
    <div class="col-lg-8">
        
        <!-- Profile Photo Uploader -->
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Administrator Profile Photo</h4>
            <form action="settings.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="upload_photo" value="1">
                
                <div class="d-flex align-items-center flex-wrap gap-4">
                    <div class="profile-pic-preview">
                        <?php if (!empty($admin_pic)): ?>
                            <img src="../assets/uploads/<?php echo $admin_pic; ?>" class="rounded-circle shadow-sm border" width="90" height="90" alt="Admin pic">
                        <?php else: ?>
                            <div class="bg-warning text-dark rounded-circle shadow-sm border d-flex align-items-center justify-content-center" style="width:90px; height:90px; font-size:2rem; font-weight:bold;">
                                <?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow-1" style="min-width: 250px;">
                        <label class="form-label text-secondary small fw-bold">CHOOSE PHOTO FILE</label>
                        <input class="form-control rounded-3 mb-2" type="file" name="admin_photo" accept="image/*" required>
                        <button type="submit" class="btn btn-primary-custom btn-sm">Upload Photo <i class="fas fa-arrow-up-from-bracket ms-1"></i></button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Landing Page Editor & Branding -->
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Branding & Landing Page Customizer</h4>
            <p class="text-secondary small mb-4">Edit name, logo, custom hero graphics, and text modules shown on the home page.</p>
            
            <form action="settings.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="update_landing" value="1">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">WEBSITE NAME</label>
                        <input type="text" class="form-control rounded-3" name="website_name" value="<?php echo sanitize_html($website_name); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">WEBSITE LOGO IMAGE</label>
                        <input type="file" class="form-control rounded-3" name="website_logo" accept="image/*">
                        <?php if (!empty($website_logo)): ?>
                            <small class="text-secondary">Current: <a href="../assets/uploads/<?php echo $website_logo; ?>" target="_blank"><?php echo sanitize_html($website_logo); ?></a></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">CUSTOM HERO BANNER IMAGE (Replaces default AI vector graphic)</label>
                        <input type="file" class="form-control rounded-3" name="hero_image" accept="image/*">
                        <?php if (!empty($hero_image)): ?>
                            <small class="text-secondary">Current: <a href="../assets/uploads/<?php echo $hero_image; ?>" target="_blank"><?php echo sanitize_html($hero_image); ?></a></small>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-bold">PRIMARY THEME COLOR</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="color" class="form-control form-control-color border rounded-3" name="primary_color" value="<?php echo sanitize_html($primary_color); ?>" style="width: 55px; height: 38px; padding: 4px;" required>
                            <input type="text" class="form-control rounded-3" value="<?php echo sanitize_html($primary_color); ?>" readonly style="font-family: monospace;">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-bold">SECONDARY THEME COLOR</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="color" class="form-control form-control-color border rounded-3" name="secondary_color" value="<?php echo sanitize_html($secondary_color); ?>" style="width: 55px; height: 38px; padding: 4px;" required>
                            <input type="text" class="form-control rounded-3" value="<?php echo sanitize_html($secondary_color); ?>" readonly style="font-family: monospace;">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-bold">ACCENT THEME COLOR</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="color" class="form-control form-control-color border rounded-3" name="accent_color" value="<?php echo sanitize_html($accent_color); ?>" style="width: 55px; height: 38px; padding: 4px;" required>
                            <input type="text" class="form-control rounded-3" value="<?php echo sanitize_html($accent_color); ?>" readonly style="font-family: monospace;">
                        </div>
                    </div>
                    
                    <div class="col-12 border-top pt-3 mt-4">
                        <label class="form-label text-secondary small fw-bold">HERO SECTION TITLE</label>
                        <input type="text" class="form-control rounded-3" name="hero_title" value="<?php echo sanitize_html($hero_title); ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">HERO DESCRIPTION</label>
                        <textarea class="form-control rounded-3" name="hero_description" rows="4" required><?php echo sanitize_html($hero_description); ?></textarea>
                    </div>
                    <div class="col-12 border-top pt-3 mt-4">
                        <label class="form-label text-secondary small fw-bold">FEATURES SECTION TITLE</label>
                        <input type="text" class="form-control rounded-3" name="features_title" value="<?php echo sanitize_html($features_title); ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">FEATURES DESCRIPTION</label>
                        <textarea class="form-control rounded-3" name="features_description" rows="3" required><?php echo sanitize_html($features_description); ?></textarea>
                    </div>
                    
                    <div class="col-12 border-top pt-3 mt-4">
                        <label class="form-label text-secondary small fw-bold">TESTIMONIALS SECTION TITLE</label>
                        <input type="text" class="form-control rounded-3" name="testimonials_title" value="<?php echo sanitize_html($testimonials_title); ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">TESTIMONIALS DESCRIPTION</label>
                        <textarea class="form-control rounded-3" name="testimonials_description" rows="3" required><?php echo sanitize_html($testimonials_description); ?></textarea>
                    </div>

                    <div class="col-12 border-top pt-3 mt-4">
                        <label class="form-label text-secondary small fw-bold">CAMPUS CONTACT ADDRESS</label>
                        <input type="text" class="form-control rounded-3" name="contact_address" value="<?php echo sanitize_html($contact_address); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">SUPPORT EMAIL ADDRESS</label>
                        <input type="email" class="form-control rounded-3" name="contact_email" value="<?php echo sanitize_html($contact_email); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">IT HELPDESK PHONE NUMBER</label>
                        <input type="text" class="form-control rounded-3" name="contact_phone" value="<?php echo sanitize_html($contact_phone); ?>" required>
                    </div>

                    <div class="col-12 mt-4 text-end">
                        <button type="submit" class="btn btn-primary-custom px-5">Save Customizations</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- AI Chatbot API Integration (Google Gemini) -->
        <div class="glass-card p-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h4 class="mb-0"><i class="fas fa-robot text-teal me-2" style="color:#0F766E;"></i>Campus AI Chatbot API (Google Gemini)</h4>
                <?php if ($ai_config['enabled'] && $ai_config['api_key'] !== ''): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                        <i class="fas fa-circle-check me-1"></i>Gemini AI Active
                    </span>
                <?php else: ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill">
                        <i class="fas fa-database me-1"></i>Local Campus DB Fallback
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-secondary small mb-4">
                Connect Google Gemini API to power intelligent campus information responses grounded in your FAQs, Knowledge Base, Announcements, Calendar, Courses, Exams, and Departments. Leave key blank to keep the existing key, or get a free key at <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a>.
            </p>

            <form action="settings.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="row g-3">
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="gemini_api_enabled" name="gemini_api_enabled" value="1" <?php echo $ai_config['enabled'] ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-semibold text-dark" for="gemini_api_enabled">
                                Enable Google Gemini AI API (falls back to Local Campus DB automatically if unavailable)
                            </label>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <label class="form-label text-secondary small fw-bold">GOOGLE GEMINI API KEY</label>
                        <div class="input-group">
                            <input type="password" class="form-control rounded-start-3" id="gemini_api_key_input" name="gemini_api_key"
                                placeholder="<?php echo $masked_api_key !== '' ? 'Saved: ' . $masked_api_key . ' (enter new key to replace)' : 'AIza...'; ?>"
                                autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" id="toggle-gemini-key" title="Show/Hide API Key">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if ($masked_api_key !== ''): ?>
                            <div class="d-flex align-items-center justify-content-between mt-1">
                                <small class="text-success"><i class="fas fa-key me-1"></i>Key configured (source: <?php echo sanitize_html($ai_config['key_source']); ?>)</small>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="clear_gemini_api_key" name="clear_gemini_api_key" value="1">
                                    <label class="form-check-label small text-danger" for="clear_gemini_api_key">Clear saved key</label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label text-secondary small fw-bold">GEMINI MODEL</label>
                        <select class="form-select rounded-3" name="gemini_model" id="gemini_model_select">
                            <option value="gemini-3.5-flash-lite" <?php echo ($ai_config['model'] === 'gemini-3.5-flash-lite') ? 'selected' : ''; ?>>gemini-3.5-flash-lite (Recommended — Fast &amp; High Availability)</option>
                            <option value="gemini-3.8-flash" <?php echo ($ai_config['model'] === 'gemini-3.8-flash') ? 'selected' : ''; ?>>gemini-3.8-flash (Standard)</option>
                            <option value="gemini-4-hydrogen" <?php echo ($ai_config['model'] === 'gemini-4-hydrogen') ? 'selected' : ''; ?>>gemini-4-hydrogen (Advanced)</option>
                            <option value="custom" <?php echo $is_custom_model ? 'selected' : ''; ?>>Custom Model ID...</option>
                        </select>
                        <input type="text" class="form-control rounded-3 mt-2 <?php echo $is_custom_model ? '' : 'd-none'; ?>"
                            id="gemini_model_custom" name="gemini_model_custom"
                            value="<?php echo $is_custom_model ? sanitize_html($ai_config['model']) : ''; ?>"
                            placeholder="e.g. gemini-3.5-flash-lite">
                    </div>

                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">API REQUEST MODE</label>
                        <select class="form-select rounded-3" name="gemini_transport_mode" id="gemini_transport_mode_select">
                            <option value="server" <?php echo ($ai_config['transport_mode'] === 'server') ? 'selected' : ''; ?>>Server-Side PHP cURL (Recommended for XAMPP / VPS / Paid Hosting — keeps key private)</option>
                            <option value="browser" <?php echo ($ai_config['transport_mode'] === 'browser') ? 'selected' : ''; ?>>Browser-Side Direct Fetch (Use on InfinityFree / hosts that block outbound PHP cURL)</option>
                        </select>
                        <div id="browser-mode-warning" class="alert alert-warning py-2 px-3 small mt-2 mb-0 <?php echo ($ai_config['transport_mode'] === 'browser') ? '' : 'd-none'; ?>">
                            <i class="fas fa-shield-halved me-1"></i><strong>InfinityFree Security Tip:</strong> Browser-Side mode sends requests directly from the student's browser to Google so InfinityFree's firewall cannot block them. Restrict your API key to your website domain (<em>HTTP referrers</em>) in Google Cloud Console.
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">CUSTOM CAMPUS INSTRUCTIONS (OPTIONAL)</label>
                        <textarea class="form-control rounded-3" name="gemini_system_prompt" rows="2"
                            placeholder="e.g. Always mention the Fall 2026 semester portal deadline or greet students with campus motto..."><?php echo sanitize_html($ai_config['system_prompt']); ?></textarea>
                    </div>

                    <div class="col-12">
                        <div id="browser-ai-test-alert" class="alert d-none mb-0 small" role="alert"></div>
                    </div>

                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2 mt-3">
                        <button type="button" id="test-browser-ai-btn" class="btn btn-outline-teal px-3" style="border: 1px solid #0F766E; color: #0F766E;">
                            <i class="fas fa-globe me-1"></i>Test in Browser (InfinityFree)
                        </button>
                        <button type="submit" name="test_ai_connection" value="1" class="btn btn-outline-secondary px-4">
                            <i class="fas fa-server me-1"></i>Test via Server (PHP)
                        </button>
                        <button type="submit" name="update_ai_settings" value="1" class="btn btn-primary-custom px-4">
                            <i class="fas fa-save me-1"></i>Save AI Settings
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Institution mock Settings -->
        <div class="glass-card p-4">
            <h4 class="mb-4">Global Parameters (Protected)</h4>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">INSTITUTION NAME</label>
                    <input type="text" class="form-control rounded-3" value="MuseSpark University" disabled>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">SUPPORT / CONTACT EMAIL</label>
                    <input type="email" class="form-control rounded-3" value="support@musespark.edu" disabled>
                </div>
            </div>
        </div>

    </div>

    <!-- Right Column: Quick Info -->
    <div class="col-lg-4">
        <div class="glass-card p-4">
            <h4 class="mb-3">System Version</h4>
            <div class="d-flex flex-column gap-2 small">
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">Version</span>
                    <strong class="text-dark">v1.2.0-Prod</strong>
                </div>
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">PHP Version</span>
                    <strong class="text-dark"><?php echo phpversion(); ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">DB Connection</span>
                    <strong class="text-success"><i class="fas fa-circle-check me-1"></i>Connected</strong>
                </div>
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">AI Chatbot API</span>
                    <?php if ($ai_config['enabled'] && $ai_config['api_key'] !== ''): ?>
                        <strong class="text-success"><i class="fas fa-robot me-1"></i>Gemini Ready</strong>
                    <?php else: ?>
                        <strong class="text-warning"><i class="fas fa-database me-1"></i>Local Fallback</strong>
                    <?php endif; ?>
                </div>
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">AI Request Mode</span>
                    <strong class="text-dark"><?php echo $ai_config['transport_mode'] === 'browser' ? 'Browser Direct' : 'Server PHP cURL'; ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">PHP cURL</span>
                    <?php if (function_exists('curl_init')): ?>
                        <strong class="text-success">Enabled</strong>
                    <?php else: ?>
                        <strong class="text-danger">Disabled</strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('input[type="color"]').forEach(picker => {
    picker.addEventListener('input', function() {
        const textInput = this.nextElementSibling;
        if (textInput) {
            textInput.value = this.value.toUpperCase();
        }
    });
});

const modelSelect = document.getElementById('gemini_model_select');
const customModelInput = document.getElementById('gemini_model_custom');
if (modelSelect && customModelInput) {
    modelSelect.addEventListener('change', function() {
        if (this.value === 'custom') {
            customModelInput.classList.remove('d-none');
            customModelInput.focus();
        } else {
            customModelInput.classList.add('d-none');
        }
    });
}

const toggleKeyBtn = document.getElementById('toggle-gemini-key');
const keyInput = document.getElementById('gemini_api_key_input');
if (toggleKeyBtn && keyInput) {
    toggleKeyBtn.addEventListener('click', function() {
        const isPassword = keyInput.type === 'password';
        keyInput.type = isPassword ? 'text' : 'password';
        this.innerHTML = isPassword ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
    });
}

const transportSelect = document.getElementById('gemini_transport_mode_select');
const browserWarning = document.getElementById('browser-mode-warning');
if (transportSelect && browserWarning) {
    transportSelect.addEventListener('change', function() {
        if (this.value === 'browser') {
            browserWarning.classList.remove('d-none');
        } else {
            browserWarning.classList.add('d-none');
        }
    });
}

const testBrowserBtn = document.getElementById('test-browser-ai-btn');
const browserAlert = document.getElementById('browser-ai-test-alert');
if (testBrowserBtn && browserAlert) {
    testBrowserBtn.addEventListener('click', async function() {
        const apiKey = keyInput ? keyInput.value.trim() : '';
        if (!apiKey) {
            browserAlert.className = 'alert alert-warning mb-0 small';
            browserAlert.textContent = 'Paste your Google Gemini API key into the key field above first, then click "Test in Browser (InfinityFree)".';
            browserAlert.classList.remove('d-none');
            return;
        }
        let primaryModel = modelSelect ? modelSelect.value : 'gemini-3.5-flash-lite';
        if (primaryModel === 'custom' && customModelInput && customModelInput.value.trim()) {
            primaryModel = customModelInput.value.trim();
        }
        const candidates = [primaryModel, 'gemini-3.5-flash-lite', 'gemini-3.8-flash', 'gemini-4-hydrogen']
            .filter((v, i, a) => v && v !== 'custom' && a.indexOf(v) === i);

        browserAlert.className = 'alert alert-info mb-0 small';
        browserAlert.textContent = 'Testing connection directly from your browser to ' + candidates[0] + '...';
        browserAlert.classList.remove('d-none');

        let lastError = 'Unknown error';
        for (let i = 0; i < candidates.length; i++) {
            const m = candidates[i];
            try {
                const url = 'https://generativelanguage.googleapis.com/v1beta/models/' + encodeURIComponent(m) + ':generateContent';
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'x-goog-api-key': apiKey
                    },
                    body: JSON.stringify({
                        contents: [{ role: 'user', parts: [{ text: 'Reply in one short sentence confirming the campus assistant API works.' }] }],
                        generationConfig: { maxOutputTokens: 100 }
                    })
                });
                const data = await res.json();
                if (res.ok && data.candidates && data.candidates[0]) {
                    const reply = (data.candidates[0].content.parts || []).map(p => p.text || '').join(' ').trim();
                    const note = (i > 0) ? (' (Primary "' + candidates[0] + '" was busy; auto-switched to "' + m + '")') : '';
                    browserAlert.className = 'alert alert-success mb-0 small';
                    browserAlert.textContent = 'Browser test succeeded with ' + m + '!' + note + ' Reply: ' + reply;
                    return;
                }
                lastError = (data.error && data.error.message) ? data.error.message : ('HTTP ' + res.status);
                if (![404, 429, 500, 502, 503, 504].includes(res.status)) {
                    break;
                }
            } catch (err) {
                lastError = err.message;
                break;
            }
        }
        browserAlert.className = 'alert alert-danger mb-0 small';
        browserAlert.textContent = 'Google Gemini rejected the request: ' + lastError;
    });
}
</script>
<?php
require_once 'includes/footer.php';
?>
