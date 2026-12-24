<?php
$pageTitle = "Contact Us | Bhavika Welfare Foundation";
$pageDescription = "Contact Bhavika Welfare Foundation at Near Kali Chour Temple, Kathgodam Road, Haldwani, Uttarakhand, India.";
$activePage = "contact";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$feedback = null;
$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = clean_str($_POST[$k] ?? '', 2000);
    }

    if (!verify_csrf()) {
        $feedback = ['type' => 'danger', 'msg' => 'Security verification failed. Please reload and try again.'];
    } elseif ($old['first_name'] === '' || $old['last_name'] === '' || !valid_email($old['email']) || !valid_phone($old['phone']) || $old['subject'] === '' || $old['message'] === '') {
        $feedback = ['type' => 'danger', 'msg' => 'Please complete all required fields with a valid email and phone number.'];
    } else {
        $stmt = db()->prepare(
            'INSERT INTO contact_inquiries (first_name, last_name, email, phone, subject, message)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $old['first_name'],
            $old['last_name'],
            strtolower($old['email']),
            $old['phone'],
            $old['subject'],
            $old['message'],
        ]);
        $feedback = ['type' => 'success', 'msg' => 'Thank you! Your message has been saved and forwarded to our Haldwani office team.'];
        $old = array_map(static fn() => '', $old);
    }
}

$addr = get_setting('org_address', ORG_ADDRESS);
$phone1 = get_setting('org_alt_phone', ORG_ALT_PHONE);
$phone2 = get_setting('org_phone', ORG_PHONE);
$email = get_setting('org_email', ORG_EMAIL);
?>

<?php render_page_header('Reach Out', 'Contact <span class="text-gradient">Bhavika Welfare Foundation</span>', 'Have questions about our programs, CSR partnerships, volunteering, or document verification? Connect with our Haldwani office.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5" data-aos="fade-right">
                    <span class="eyebrow-tag mb-3">Head Office</span>
                    <h2 class="fw-bold mb-3">Office Details</h2>
                    <p class="text-muted lh-lg mb-4">We coordinate our grassroots operations across Uttarakhand from our registered office in Haldwani.</p>

                    <div class="d-flex flex-column gap-3">
                        <div class="card-corporate p-4 border-start border-4 border-success d-flex flex-row gap-3 align-items-start">
                            <i class="fa-solid fa-location-dot text-success fs-4 mt-1"></i>
                            <div>
                                <h4 class="fw-bold h6 mb-1">Registered Address</h4>
                                <p class="text-muted small mb-0"><?php echo e($addr); ?></p>
                            </div>
                        </div>
                        <div class="card-corporate p-4 border-start border-4 border-success d-flex flex-row gap-3 align-items-start">
                            <i class="fa-solid fa-phone text-success fs-4 mt-1"></i>
                            <div>
                                <h4 class="fw-bold h6 mb-1">Phone</h4>
                                <p class="text-muted small mb-0"><?php echo e($phone1 . ' / ' . $phone2); ?></p>
                            </div>
                        </div>
                        <div class="card-corporate p-4 border-start border-4 border-success d-flex flex-row gap-3 align-items-start">
                            <i class="fa-solid fa-envelope text-success fs-4 mt-1"></i>
                            <div>
                                <h4 class="fw-bold h6 mb-1">Official Email</h4>
                                <p class="text-muted small mb-0"><?php echo e($email); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-left">
                    <div class="card-corporate p-4 p-md-5">
                        <h3 class="fw-bold h4 mb-4">Send Us a Message</h3>
                        <?php if ($feedback): ?>
                            <div class="alert alert-<?php echo e($feedback['type']); ?> rounded-3"><?php echo e($feedback['msg']); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="contact.php">
                            <?php echo csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">First Name *</label>
                                    <input type="text" name="first_name" class="form-control" value="<?php echo e($old['first_name']); ?>" required maxlength="80">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" value="<?php echo e($old['last_name']); ?>" required maxlength="80">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Email Address *</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo e($old['email']); ?>" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Phone Number *</label>
                                    <input type="tel" name="phone" class="form-control" value="<?php echo e($old['phone']); ?>" required maxlength="20">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Subject *</label>
                                    <select name="subject" class="form-select" required>
                                        <option value="" disabled <?php echo $old['subject'] === '' ? 'selected' : ''; ?>>Select subject</option>
                                        <?php foreach (['General Inquiry', 'Volunteering', 'Corporate CSR Partnership', 'Donation Question', 'Medical Relief Referral'] as $subj): ?>
                                            <option value="<?php echo e($subj); ?>" <?php echo $old['subject'] === $subj ? 'selected' : ''; ?>><?php echo e($subj); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Message *</label>
                                    <textarea name="message" rows="4" class="form-control" required maxlength="2000"><?php echo e($old['message']); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-pill btn-pill-primary w-100 py-3">
                                        Send Message <i class="fa-solid fa-paper-plane ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding bg-white border-top">
        <div class="container">
            <div class="text-center mb-4">
                <span class="eyebrow-tag mb-2">Location</span>
                <h3 class="fw-bold">Find Us in Haldwani</h3>
                <p class="text-muted small"><?php echo e($addr); ?></p>
            </div>
            <div class="rounded-4 overflow-hidden shadow border" style="height: 400px;">
                <iframe src="https://maps.google.com/maps?q=Kali%20Chour%20Temple%2C%20Kathgodam%20Road%2C%20Haldwani%2C%20Uttarakhand&t=&z=14&ie=UTF8&iwloc=&output=embed" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
