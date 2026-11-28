<?php
// error.php
// Custom Error handler page for 403, 404, 500

$code = isset($_GET['code']) ? (int)$_GET['code'] : 404;

// Default titles & descriptions
$errors = [
    403 => [
        'title' => '403 Forbidden',
        'subtitle' => 'Access Denied',
        'desc' => 'You do not have permission to access this resource. Please make sure you are logged in with the correct credentials.',
        'icon' => 'fa-user-shield'
    ],
    404 => [
        'title' => '404 Not Found',
        'subtitle' => 'Page Not Found',
        'desc' => 'The page or resource you are looking for does not exist, has been removed, or is temporarily unavailable.',
        'icon' => 'fa-compass'
    ],
    500 => [
        'title' => '500 Server Error',
        'subtitle' => 'Internal Server Error',
        'desc' => 'Something went wrong on our end. Our administrators have been notified. Please try again later.',
        'icon' => 'fa-triangle-exclamation'
    ]
];

if (!array_key_exists($code, $errors)) {
    $code = 404;
}

$err = $errors[$code];

// Safe load of functions & db to get website name and colors
$website_name = "MuseSpark";
$website_logo = "";
$has_custom_colors = false;

try {
    // Determine path relative to root
    $root = __DIR__;
    if (file_exists($root . '/config/db.php') && file_exists($root . '/includes/functions.php')) {
        require_once $root . '/config/db.php';
        require_once $root . '/includes/functions.php';
        $website_name = get_setting('website_name', 'MuseSpark');
        $website_logo = get_setting('website_logo', '');
        $has_custom_colors = true;
    }
} catch (Throwable $e) {
    // Fail silently, use fallbacks
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($err['title']); ?> | <?php echo htmlspecialchars($website_name); ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <?php if ($has_custom_colors && function_exists('render_custom_colors_css')): ?>
        <?php render_custom_colors_css(); ?>
    <?php else: ?>
        <style>
            :root {
                --primary: #0F766E;
                --secondary: #14B8A6;
                --accent: #F59E0B;
                --background: #F8FAFC;
                --text-primary: #1E293B;
                --text-secondary: #64748B;
            }
        </style>
    <?php endif; ?>
    
    <style>
        body {
            background: radial-gradient(circle at 10% 20%, rgba(20, 184, 166, 0.03) 0%, rgba(255, 255, 255, 0) 90%);
            background-color: var(--background);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .error-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 20px 40px -10px rgba(15, 118, 110, 0.1);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            max-width: 550px;
            width: 100%;
        }
        .error-icon {
            font-size: 4.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 25px;
            animation: float 6s ease-in-out infinite;
        }
        .error-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 800;
            font-size: 2.2rem;
            margin-bottom: 10px;
            color: var(--text-primary);
        }
        .error-subtitle {
            font-weight: 600;
            color: var(--secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.95rem;
            margin-bottom: 20px;
        }
        .error-desc {
            color: var(--text-secondary);
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 35px;
        }
        .btn-primary-custom {
            background-color: var(--primary);
            border: none;
            color: #ffffff;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px 0 rgba(15, 118, 110, 0.3);
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary-custom:hover {
            background-color: var(--secondary);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(20, 184, 166, 0.4);
        }
        .btn-secondary-custom {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            font-weight: 600;
            padding: 10px 28px;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-secondary-custom:hover {
            background: rgba(15, 118, 110, 0.05);
            color: var(--primary);
            transform: translateY(-2px);
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        .logo-glow {
            font-family: 'Poppins', sans-serif;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>
<body>

    <div class="container px-4">
        <div class="d-flex justify-content-center">
            <div class="error-card">
                
                <div class="mb-4">
                    <span class="logo-glow fs-3"><i class="fas fa-microchip me-2"></i><?php echo htmlspecialchars($website_name); ?></span>
                </div>

                <div class="error-icon">
                    <i class="fas <?php echo htmlspecialchars($err['icon']); ?>"></i>
                </div>

                <h1 class="error-title"><?php echo htmlspecialchars($err['title']); ?></h1>
                <div class="error-subtitle"><?php echo htmlspecialchars($err['subtitle']); ?></div>
                
                <p class="error-desc">
                    <?php echo htmlspecialchars($err['desc']); ?>
                </p>

                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="/index.php" class="btn btn-primary-custom">
                        <i class="fas fa-house me-2"></i>Back to Home
                    </a>
                    <a href="/student/login.php" class="btn btn-secondary-custom">
                        <i class="fas fa-arrow-right-to-bracket me-2"></i>Portal Login
                    </a>
                </div>

            </div>
        </div>
    </div>

</body>
</html>
