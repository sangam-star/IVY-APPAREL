<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Send Feedback';

if (!isLoggedIn()) {
    $_SESSION['info'] = 'Please login to submit feedback.';
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();
    $rating = (int) ($_POST['rating'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $user_id = $_SESSION['user_id'];
    $name = $_SESSION['user_name'];
    $email = $_SESSION['user_email'];

    if (!$message) {
        $error = 'Please enter your message.';
    } elseif ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating.';
    } else {
        $pdo->prepare("INSERT INTO feedback (user_id, name, email, subject, message, rating) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$user_id, $name, $email, $subject, $message, $rating]);
        $pdo->prepare("INSERT INTO notifications (type, title, message, link) VALUES ('feedback', 'New Customer Feedback', 'A customer has submitted feedback.', '" . ADMIN_URL . "pages/feedback.php')")->execute();
        $_SESSION['success'] = 'Thank you for your feedback! We will review it shortly.';
        header('Location: feedback.php');
        exit;
    }
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item active">Feedback</li>
            </ol>
        </nav>
        <h1>We Value Your Feedback</h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-5">
                    <i class="bi bi-chat-square-quote" style="font-size: 3rem; color: var(--accent);"></i>
                    <h3 class="mt-3">Share Your Thoughts</h3>
                    <p class="text-muted">Help us improve Ivy Apparel. Your suggestions, compliments, or concerns are always welcome.</p>
                    <blockquote class="blockquote mt-4 mx-auto" style="max-width: 600px;">
                        <p class="fst-italic text-muted mb-1">&ldquo;The best way to predict the future is to create it.&rdquo;</p>
                        <footer class="blockquote-footer small">Peter Drucker</footer>
                    </blockquote>
                </div>

                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form method="POST">
                            <?php echo csrfField(); ?>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Rating <span class="text-danger">*</span></label>
                                    <div class="star-rating" id="starRating">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" <?php echo $i === 5 ? 'checked' : ''; ?>>
                                        <label for="star<?php echo $i; ?>" class="bi bi-star<?php echo $i <= 5 ? '-fill' : ''; ?>"></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subject</label>
                                    <select name="subject" class="form-select">
                                        <option value="">Select a topic...</option>
                                        <option value="Positive Suggestion">🌟 Positive Suggestion — what you love, what we should keep doing</option>
                                        <option value="Semi-negative Feedback">📈 Semi-negative Feedback — what could be improved, minor concerns</option>
                                        <option value="Product Suggestion">Product Suggestion</option>
                                        <option value="Quality Issue">Quality Issue</option>
                                        <option value="Delivery Experience">Delivery Experience</option>
                                        <option value="Website Feedback">Website Feedback</option>
                                        <option value="Compliment">Compliment</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <div class="text-center py-2">
                                        <small class="text-muted fst-italic">&ldquo;Every piece of feedback is a gift. We listen, we learn, we improve.&rdquo;</small>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="6" required placeholder="Tell us what's on your mind..."></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-dark px-5"><i class="bi bi-send me-2"></i>Submit Feedback</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 4px;
}
.star-rating input {
    display: none;
}
.star-rating label {
    font-size: 2rem;
    cursor: pointer;
    color: #ddd;
    transition: color 0.2s;
}
.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #f5c518;
}
</style>

<?php if (isLoggedIn()):
    $pdo->prepare("UPDATE feedback SET reply_read = 1 WHERE user_id = ? AND admin_reply IS NOT NULL AND reply_read = 0")
        ->execute([$_SESSION['user_id']]);
    $stmt = $pdo->prepare("SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $my_feedback = $stmt->fetchAll();
    if (!empty($my_feedback)):
?>
<section class="section-padding bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h4 class="mb-4">Your Previous Feedback</h4>
                <?php foreach ($my_feedback as $f): ?>
                <div class="card border-0 shadow-sm mb-3 <?php echo $f['status'] === 'replied' ? 'border-success border-start border-4' : ''; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <?php if ($f['subject']): ?>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($f['subject']); ?></span>
                                <?php endif; ?>
                                <span class="text-muted small ms-2"><?php echo date('M d, Y h:i A', strtotime($f['created_at'])); ?></span>
                                <?php if ($f['rating']): ?>
                                <span class="ms-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?php echo $i <= $f['rating'] ? '-fill' : ''; ?>" style="color: #f5c518; font-size: 0.85rem;"></i>
                                    <?php endfor; ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            <?php echo getStatusBadge($f['status']); ?>
                        </div>
                        <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($f['message'])); ?></p>
                        <?php if ($f['admin_reply']): ?>
                        <div class="mt-3 p-3 bg-success bg-opacity-10 rounded border-start border-success border-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-shield-check text-success"></i>
                                <strong class="small text-success">Ivy Apparel Response</strong>
                                <small class="text-muted"><?php echo date('M d, Y', strtotime($f['replied_at'])); ?></small>
                            </div>
                            <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($f['admin_reply'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php include_once __DIR__ . '/../app/views/footer.php'; ?>
