<?php
// index.php
require_once 'config/db.php';
require_once 'includes/functions.php';

$hero_title = get_setting('hero_title', 'Empowering Campus Knowledge');
$hero_description = get_setting('hero_description', 'Meet MuseSpark Campus Assistant—the next-generation chatbot built to answer academic requirements, departmental announcements, schedules, policies, and clinic locations in real-time.');
$features_title = get_setting('features_title', 'A Smarter Campus Experience');
$features_description = get_setting('features_description', 'MuseSpark bridges the gap between students and complex academic directories, ensuring everyone gets help in seconds.');
$website_name = get_setting('website_name', 'MuseSpark');
$website_logo = get_setting('website_logo', '');
$hero_image = get_setting('hero_image', '');

$contact_address = get_setting('contact_address', 'Block A, Academic Complex, Floor 1');
$contact_email = get_setting('contact_email', 'support@musespark.edu');
$contact_phone = get_setting('contact_phone', '+1 (234) 567-890');

$testimonials_title = get_setting('testimonials_title', 'Loved by Students & Faculty');
$testimonials_description = get_setting('testimonials_description', 'Read how MuseSpark has transformed support structures in our institution.');

$contact_success = "";
$contact_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $contact_error = "CSRF Token validation failed.";
    } else {
        $name = sanitize_input($_POST['full_name']);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $subject = sanitize_input($_POST['subject']);
        $msg = sanitize_input($_POST['message']);

        if (empty($name) || empty($email) || empty($subject) || empty($msg)) {
            $contact_error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $contact_error = "Please enter a valid email address.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO support_tickets (full_name, email, subject, message) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $subject, $msg]);
                $contact_success = "Support ticket submitted successfully! We will contact you soon.";
            } catch (PDOException $e) {
                $contact_error = "Failed to submit ticket. Please try again later.";
            }
        }
    }
}

try {
    $test_stmt = $pdo->query("SELECT * FROM testimonials ORDER BY id ASC");
    $testimonials = $test_stmt->fetchAll();
} catch (PDOException $e) {
    $testimonials = [];
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MuseSpark Campus Assistant | Smart AI Information Services</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Global Stylesheet -->
    <link href="assets/css/style.css?v=1.5" rel="stylesheet">
    <?php render_custom_colors_css(); ?>
</head>
<body>

    <!-- Page Loading Screen -->
    <div id="loader-wrapper">
        <div class="text-center">
            <div class="loader-spinner mb-3"></div>
            <h5 class="logo-glow">MuseSpark</h5>
            <p class="text-muted small">Loading Smart Campus Experience...</p>
        </div>
    </div>

    <!-- Sticky Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top glass-nav shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <?php if (!empty($website_logo) && file_exists('assets/uploads/' . $website_logo)): ?>
                    <img src="assets/uploads/<?php echo $website_logo; ?>" alt="Logo" class="me-2" style="height: 36px; max-width: 120px; object-fit: contain;">
                <?php else: ?>
                    <i class="fas fa-microchip text-teal me-2 fs-3" style="color: var(--primary);"></i>
                <?php endif; ?>
                <span class="logo-glow fs-4"><?php echo sanitize_html($website_name); ?></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#how-it-works">How It Works</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#testimonials">Testimonials</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#faq">FAQ</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="btn btn-secondary-custom px-3 py-1" href="student/login.php">
                            Portal Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary-custom" href="assistant/">
                            <i class="fas fa-comments me-2"></i>Ask MuseSpark
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section d-flex align-items-center">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <div class="badge badge-custom badge-teal mb-3">
                        <i class="fas fa-sparkles me-2"></i>Powered by Generative AI
                    </div>
                    <h1 class="hero-title mb-4"><?php echo sanitize_html($hero_title); ?></h1>
                    <p class="text-secondary fs-5 mb-4">
                        <?php echo sanitize_html($hero_description); ?>
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="assistant/" class="btn btn-primary-custom btn-lg px-4 py-3 fs-6">
                            <i class="fas fa-rocket me-2"></i>Start Chatting Now
                        </a>
                        <a href="student/register.php" class="btn btn-secondary-custom btn-lg px-4 py-3 fs-6">
                            Create Student Account
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <div class="hero-img-container">
                        <!-- AI Chatbot SVG Graphic or Custom Hero Image -->
                        <?php if (!empty($hero_image) && file_exists('assets/uploads/' . $hero_image)): ?>
                            <img src="assets/uploads/<?php echo $hero_image; ?>" alt="Hero Graphic" class="img-fluid rounded-4 shadow-lg border border-light" style="max-height: 400px; object-fit: cover; animation: float 6s ease-in-out infinite;">
                        <?php else: ?>
                            <svg viewBox="0 0 500 500" width="100%" height="auto" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="grad1" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color:#0F766E;stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:#14B8A6;stop-opacity:1" />
                                    </linearGradient>
                                    <linearGradient id="grad2" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color:#F59E0B;stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:#D97706;stop-opacity:1" />
                                    </linearGradient>
                                    <filter id="glow" x="-20%" y="-20%" width="140%" height="140%">
                                        <feGaussianBlur stdDeviation="8" result="blur" />
                                        <feComposite in="SourceGraphic" in2="blur" operator="over" />
                                    </filter>
                                </defs>
                                <!-- Background Glowing Circle -->
                                <circle cx="250" cy="250" r="180" fill="url(#grad1)" opacity="0.08" />
                                <circle cx="250" cy="250" r="130" fill="url(#grad1)" opacity="0.12" filter="url(#glow)"/>
                                <!-- Laptop Frame -->
                                <rect x="90" y="140" width="320" height="200" rx="12" fill="#1E293B" />
                                <rect x="100" y="150" width="300" height="180" rx="6" fill="#0B131A" />
                                <!-- Laptop Keyboard Base -->
                                <path d="M60 340 H440 L460 370 H40 Z" fill="#475569" />
                                <rect x="220" y="340" width="60" height="6" rx="3" fill="#1E293B" />
                                <!-- AI Floating Robot Character -->
                                <g transform="translate(180, 80)">
                                    <!-- Robot Body -->
                                    <rect x="30" y="50" width="80" height="70" rx="20" fill="url(#grad1)" filter="url(#glow)" />
                                    <!-- Robot Head -->
                                    <rect x="40" y="10" width="60" height="50" rx="15" fill="url(#grad1)" />
                                    <!-- Eyes -->
                                    <ellipse cx="58" cy="35" rx="6" ry="3" fill="#ffffff" />
                                    <ellipse cx="82" cy="35" rx="6" ry="3" fill="#ffffff" />
                                    <ellipse cx="58" cy="35" rx="3" ry="3" fill="#22D3EE" />
                                    <ellipse cx="82" cy="35" rx="3" ry="3" fill="#22D3EE" />
                                    <!-- Smile -->
                                    <path d="M 60 48 Q 70 55 80 48" stroke="#ffffff" stroke-width="3" fill="none" />
                                    <!-- Antennas -->
                                    <line x1="70" y1="10" x2="70" y2="0" stroke="url(#grad2)" stroke-width="4" />
                                    <circle cx="70" cy="0" r="6" fill="url(#grad2)" />
                                    <!-- Floating Sparks -->
                                    <circle cx="-20" cy="20" r="4" fill="#F59E0B" />
                                    <circle cx="150" cy="40" r="6" fill="#14B8A6" />
                                    <circle cx="130" cy="-10" r="3" fill="#0F766E" />
                                </g>
                                <!-- Chat Bubble overlaying laptop -->
                                <rect x="220" y="220" width="160" height="50" rx="10" fill="#0F766E" />
                                <text x="235" y="250" fill="#ffffff" font-family="Inter" font-weight="bold" font-size="12">Hi! Ask me anything.</text>
                                <polygon points="250,270 260,270 255,278" fill="#0F766E" />
                            </svg>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Counter Section -->
    <section class="py-5" style="background-color: rgba(15, 118, 110, 0.02); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-4 mb-4 mb-md-0">
                    <div class="p-3">
                        <h2 class="display-5 text-teal" style="color:#0F766E;">25,000+</h2>
                        <p class="text-secondary mb-0 fw-semibold">Questions Resolved</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <div class="p-3">
                        <h2 class="display-5 text-teal" style="color:#0F766E;">100%</h2>
                        <p class="text-secondary mb-0 fw-semibold">Department Coverage</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3">
                        <h2 class="display-5 text-teal" style="color:#0F766E;">4.8 / 5</h2>
                        <p class="text-secondary mb-0 fw-semibold">Student Satisfaction</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2 class="fs-1"><?php echo sanitize_html($features_title); ?></h2>
                <p class="text-secondary max-width-600 mx-auto"><?php echo sanitize_html($features_description); ?></p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="glass-card p-4 h-100">
                        <div class="widget-icon widget-icon-teal mb-3">
                            <i class="fas fa-search"></i>
                        </div>
                        <h4>Intelligent FAQ Retrieval</h4>
                        <p class="text-secondary">Instantly answers queries about registration deadlines, billing cycles, library guidelines, and student requirements.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="glass-card p-4 h-100">
                        <div class="widget-icon widget-icon-orange mb-3">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h4>Department Alerts</h4>
                        <p class="text-secondary">Stay updated with instant notices filtered by your specific department, class year, or university courses.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="glass-card p-4 h-100">
                        <div class="widget-icon widget-icon-blue mb-3">
                            <i class="fas fa-shield-halved"></i>
                        </div>
                        <h4>Secure Student Portal</h4>
                        <p class="text-secondary">Protected by state-of-the-art session encryption, SQL injection protection, and student authorization controls.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="py-5 bg-white" style="border-top: 1px solid var(--border-color);">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2>Three Steps to Spark Success</h2>
                <p class="text-secondary">Getting information from MuseSpark is faster than emailing an advisor.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card bg-light h-100">
                        <div class="step-num">01</div>
                        <h4 class="mt-3">Log In or Chat Free</h4>
                        <p class="text-secondary">Use your standard university student number or try out public chatbot features directly from the web landing page.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card bg-light h-100">
                        <div class="step-num">02</div>
                        <h4 class="mt-3">Type or Speak Prompts</h4>
                        <p class="text-secondary">Input your question via keyboard or use your voice. You can even upload guidelines/PDFs for real-time analysis.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card bg-light h-100">
                        <div class="step-num">03</div>
                        <h4 class="mt-3">Get Contextual Replies</h4>
                        <p class="text-secondary">Receive accurate answers backed by the central university knowledge base, and rate the response to improve bot training.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section id="testimonials" class="py-5">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2><?php echo sanitize_html($testimonials_title); ?></h2>
                <p class="text-secondary"><?php echo sanitize_html($testimonials_description); ?></p>
            </div>
            <div class="row g-4">
                <?php if (empty($testimonials)): ?>
                    <div class="col-12 text-center text-secondary small">No testimonials added yet.</div>
                <?php else: ?>
                    <?php foreach ($testimonials as $t): ?>
                        <div class="col-md-4">
                            <div class="glass-card testimonial-card p-4 h-100">
                                <p class="text-secondary italic">"<?php echo sanitize_html($t['quote']); ?>"</p>
                                <div class="d-flex align-items-center mt-3">
                                    <?php if (!empty($t['image_path']) && file_exists('assets/uploads/' . $t['image_path'])): ?>
                                        <img src="assets/uploads/<?php echo $t['image_path']; ?>" class="rounded-circle border me-3" width="48" height="48" style="object-fit: cover;" alt="<?php echo sanitize_html($t['name']); ?> pic">
                                    <?php else: ?>
                                        <div class="avatar-circle <?php echo sanitize_html($t['bg_color_class']); ?> text-white rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                            <i class="<?php echo sanitize_html($t['icon_class']); ?>"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="mb-0"><?php echo sanitize_html($t['name']); ?></h6>
                                        <small class="text-muted"><?php echo sanitize_html($t['role_designation']); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section id="faq" class="py-5 bg-white" style="border-top:1px solid var(--border-color);">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2>Frequently Asked Questions</h2>
                <p class="text-secondary">Answers to common questions about the platform's security and integrations.</p>
            </div>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="accordion" id="accordionFAQ">
                        <div class="accordion-item accordion-custom-item">
                            <h2 class="accordion-header" id="headingOne">
                                <button class="accordion-button accordion-custom-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                    Is my private data secure on MuseSpark?
                                </button>
                            </h2>
                            <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#accordionFAQ">
                                <div class="accordion-body text-secondary">
                                    Absolutely. Student logins use session encryption, password hashing via bcrypt, and strict SQL injection preventions with PDO prepared statements. Your chat logs are only accessible to you and authorized system auditors.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item accordion-custom-item">
                            <h2 class="accordion-header" id="headingTwo">
                                <button class="accordion-button accordion-custom-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                    Can I connect to the chatbot without logging in?
                                </button>
                            </h2>
                            <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionFAQ">
                                <div class="accordion-body text-secondary">
                                    Yes, the main chatbot interface supports general questions (campus maps, library hours, department contacts) without logging in. To view class schedules, department-specific notices, or save chat logs, you must register as a student.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item accordion-custom-item">
                            <h2 class="accordion-header" id="headingThree">
                                <button class="accordion-button accordion-custom-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                    How is knowledge added to the chatbot?
                                </button>
                            </h2>
                            <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionFAQ">
                                <div class="accordion-body text-secondary">
                                    Administrators use the secure Knowledge Base CRUD panel to add policies, departments, and announcements. MuseSpark's matching algorithm processes student inquiries in natural language, searches keyword tables, and returns the highest scoring context.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5" style="border-top:1px solid var(--border-color);">
        <div class="container py-5">
            <div class="row g-5">
                <div class="col-lg-5">
                    <h2 class="mb-4">Get In Touch With Us</h2>
                    <p class="text-secondary mb-4">Have questions about integrating MuseSpark with your department or need technical assistance with your student portal credentials? Reach out to our IT services team.</p>
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-location-dot text-primary fs-4 me-3"></i>
                        <div>
                            <h6 class="mb-0">Campus Address</h6>
                            <small class="text-secondary"><?php echo sanitize_html($contact_address); ?></small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-envelope text-primary fs-4 me-3"></i>
                        <div>
                            <h6 class="mb-0">Support Email</h6>
                            <small class="text-secondary"><?php echo sanitize_html($contact_email); ?></small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-phone text-primary fs-4 me-3"></i>
                        <div>
                            <h6 class="mb-0">IT Helpdesk</h6>
                            <small class="text-secondary"><?php echo sanitize_html($contact_phone); ?></small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="glass-card p-4">
                        <h4 class="mb-4">Send a Support Ticket</h4>
                        
                        <?php if (!empty($contact_success)): ?>
                            <div class="alert alert-success"><i class="fas fa-circle-check me-2"></i><?php echo sanitize_html($contact_success); ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($contact_error)): ?>
                            <div class="alert alert-danger"><i class="fas fa-triangle-exclamation me-2"></i><?php echo sanitize_html($contact_error); ?></div>
                        <?php endif; ?>

                        <form action="index.php#contact" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="submit_ticket" value="1">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">FULL NAME</label>
                                    <input type="text" class="form-control rounded-3" name="full_name" placeholder="John Doe" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">EMAIL ADDRESS</label>
                                    <input type="email" class="form-control rounded-3" name="email" placeholder="john@student.edu" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-secondary small fw-bold">SUBJECT</label>
                                    <input type="text" class="form-control rounded-3" name="subject" placeholder="Portal Login Issue" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-secondary small fw-bold">MESSAGE</label>
                                    <textarea class="form-control rounded-3" name="message" rows="4" placeholder="How can we help you?" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary-custom w-100 py-3">Submit Inquiry</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Professional Footer -->
    <footer class="py-5 text-white">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-microchip text-teal me-2 fs-3" style="color: #14B8A6;"></i>
                        <span class="logo-glow fs-4">MuseSpark</span>
                    </div>
                    <p class="text-secondary small">Empowering higher education with fast, secure, and intuitive natural language campus information systems.</p>
                </div>
                <div class="col-6 col-lg-2">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#features">Features</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#testimonials">Testimonials</a></li>
                        <li><a href="#faq">FAQ</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h5>Resources</h5>
                    <ul class="list-unstyled">
                        <li><a href="student/login.php">Student Portal</a></li>
                        <li><a href="assistant/">Public Chat</a></li>
                        <li><a href="#contact">Support Ticket</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <h5>Connect With Us</h5>
                    <div class="d-flex justify-content-lg-end gap-3 mb-3">
                        <a href="#" class="fs-4 text-white"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="fs-4 text-white"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="fs-4 text-white"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="fs-4 text-white"><i class="fab fa-github"></i></a>
                    </div>
                    <p class="text-secondary small">&copy; 2026 MuseSpark. All Rights Reserved. Built for Higher Education.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Main JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>
