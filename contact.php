<?php
$pageTitle = 'Contact Us';
require_once 'header.php';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // In production, send email via mail() or SMTP
    $sent = true;
}
?>
<div class="page-hero"><div class="container"><h1 class="h3 fw-bold mb-1"><i class="fas fa-envelope me-2"></i>Contact Us</h1><p class="mb-0 opacity-75">We're here to help you, 24/7.</p></div></div>
<div class="container py-5">
    <div class="row g-5 justify-content-center">
        <div class="col-lg-5">
            <h4 class="fw-bold mb-4" style="font-family:'Syne',sans-serif">Get in Touch</h4>
            <?php if ($sent): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Message sent! We'll reply within 24 hours.</div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3"><label class="form-label fw-600 small">Full Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-600 small">Email</label><input type="email" name="email" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-600 small">Subject</label><input type="text" name="subject" class="form-control"></div>
                <div class="mb-3"><label class="form-label fw-600 small">Message</label><textarea name="message" class="form-control" rows="5" required></textarea></div>
                <button type="submit" class="btn btn-primary px-4 fw-bold" style="background:var(--primary);border:none;border-radius:10px">Send Message <i class="fas fa-paper-plane ms-2"></i></button>
            </form>
        </div>
        <div class="col-lg-4">
            <h4 class="fw-bold mb-4" style="font-family:'Syne',sans-serif">Our Info</h4>
            <ul class="list-unstyled">
                <li class="mb-3 d-flex gap-3"><i class="fas fa-map-marker-alt text-primary mt-1"></i><span>Ghorahi, Dang, Nepal</span></li>
                <li class="mb-3 d-flex gap-3"><i class="fas fa-phone text-primary mt-1"></i><a href="tel:+9779745228714">+977 9745228714</a></li>
                <li class="mb-3 d-flex gap-3"><i class="fas fa-envelope text-primary mt-1"></i><a href="mailto:support@sajilobazar.com.np">support@sajilobazar.com.np</a></li>
                <li class="mb-3 d-flex gap-3"><i class="fas fa-clock text-primary mt-1"></i><span>Mon–Sat, 9:00 AM – 6:00 PM (NST)</span></li>
            </ul>
        </div>
    </div>
</div>
<?php require_once 'footer.php'; ?>
