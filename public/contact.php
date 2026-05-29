<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Contact Us';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $user_id = isLoggedIn() ? $_SESSION['user_id'] : null;

    if ($name && $email && $message) {
        $pdo->prepare("INSERT INTO feedback (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)")
            ->execute([$user_id, $name, $email, $subject, $message]);
        $_SESSION['success'] = 'Thank you for your feedback! We will get back to you soon.';
        header('Location: contact.php');
        exit;
    } else {
        $_SESSION['error'] = 'Please fill in all required fields.';
    }
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item active">Contact Us</li>
            </ol>
        </nav>
        <h1>Contact Us</h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6">
                <h3>Get in Touch</h3>
                <p class="text-muted">Have a question, suggestion, or just want to say hello? We'd love to hear from you!</p>
                <div class="mt-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-light rounded-circle p-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-geo-alt text-dark"></i>
                        </div>
                        <div>
                            <strong>Address</strong><br>
                            <span class="text-muted"><?php echo htmlspecialchars($settings['site_address'] ?? 'Kathmandu, Nepal'); ?></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-light rounded-circle p-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-envelope text-dark"></i>
                        </div>
                        <div>
                            <strong>Email</strong><br>
                            <span class="text-muted"><?php echo htmlspecialchars($settings['site_email'] ?? 'info@ivyapparel.com'); ?></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-light rounded-circle p-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-telephone text-dark"></i>
                        </div>
                        <div>
                            <strong>Phone</strong><br>
                            <span class="text-muted"><?php echo htmlspecialchars($settings['site_phone'] ?? '+977-98XXXXXXXX'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h4>Send us a Message</h4>
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="<?php echo isLoggedIn() ? htmlspecialchars($_SESSION['user_name']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" value="<?php echo isLoggedIn() ? htmlspecialchars($_SESSION['user_email']) : ''; ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subject</label>
                                    <input type="text" name="subject" class="form-control" placeholder="How can we help?">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="5" required placeholder="Your message..."></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-dark px-4">Send Message</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include_once __DIR__ . '/../app/views/footer.php'; ?>
