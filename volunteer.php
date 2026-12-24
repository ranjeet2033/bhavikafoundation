<?php
$pageTitle = "Volunteer Registration | Bhavika Welfare Foundation";
$pageDescription = "Join Bhavika Welfare Foundation as a volunteer for healthcare outreach, education mentoring, and community drives in Uttarakhand.";
$activePage = "volunteer";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$feedback = null;
$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'interest_area' => '', 'availability' => '', 'experience' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = clean_str($_POST[$k] ?? '', 1500);
    }

    if (!verify_csrf()) {
        $feedback = ['type' => 'danger', 'msg' => 'Security verification failed. Please reload and try again.'];
    } elseif ($old['first_name'] === '' || $old['last_name'] === '' || !valid_email($old['email']) || !valid_phone($old['phone']) || $old['interest_area'] === '' || $old['availability'] === '' || $old['experience'] === '') {
        $feedback = ['type' => 'danger', 'msg' => 'Please complete all required fields with a valid email and phone number.'];
    } else {
        $stmt = db()->prepare(
            'INSERT INTO volunteer_applications (first_name, last_name, email, phone, interest_area, availability, experience)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $old['first_name'],
            $old['last_name'],
            strtolower($old['email']),
            $old['phone'],
            $old['interest_area'],
            $old['availability'],
            $old['experience'],
        ]);
        $feedback = ['type' => 'success', 'msg' => 'Thank you for registering as a volunteer! Our Haldwani coordinators will review your application and contact you soon.'];
        $old = array_map(static fn() => '', $old);
    }
}
?>

<?php render_page_header('Join Our Mission', 'Volunteer <span class="text-gradient">Registration</span>', 'Contribute your time and skills to healthcare outreach, education support, women empowerment, and elderly care in Uttarakhand.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5" data-aos="fade-right">
                    <span class="eyebrow-tag mb-3">Why Volunteer?</span>
                    <h2 class="fw-bold mb-3">Make a Direct Difference</h2>
                    <p class="text-muted lh-lg mb-4">Our grassroots outreach depends on compassionate volunteers who stand alongside families, children, and elders in Haldwani and surrounding areas.</p>
                    <div class="d-flex flex-column gap-3">
                        <div class="card-corporate p-4 border-start border-4 border-success">
                            <h4 class="fw-bold h6 mb-1"><i class="fa-solid fa-chalkboard-user text-success me-2"></i>Education &amp; Mentorship</h4>
                            <p class="text-muted small mb-0">Support children's learning, youth digital literacy, and community awareness sessions.</p>
                        </div>
                        <div class="card-corporate p-4 border-start border-4 border-success">
                            <h4 class="fw-bold h6 mb-1"><i class="fa-solid fa-people-group text-success me-2"></i>Field Relief &amp; Elderly Care</h4>
                            <p class="text-muted small mb-0">Assist during Vriddha Ashram care drives, medical relief visits, and community logistics.</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-left">
                    <div class="card-corporate p-4 p-md-5">
                        <h3 class="fw-bold h4 mb-4">Volunteer Application Form</h3>
                        <?php if ($feedback): ?>
                            <div class="alert alert-<?php echo e($feedback['type']); ?> rounded-3"><?php echo e($feedback['msg']); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="volunteer.php">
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
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Area of Interest *</label>
                                    <select name="interest_area" class="form-select" required>
                                        <option value="" disabled <?php echo $old['interest_area'] === '' ? 'selected' : ''; ?>>Select an area</option>
                                        <?php foreach (['Healthcare & Medical Relief', 'Education & Mentoring', 'Women Empowerment', 'Elderly Care & Community Welfare'] as $opt): ?>
                                            <option value="<?php echo e($opt); ?>" <?php echo $old['interest_area'] === $opt ? 'selected' : ''; ?>><?php echo e($opt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Availability *</label>
                                    <select name="availability" class="form-select" required>
                                        <option value="" disabled <?php echo $old['availability'] === '' ? 'selected' : ''; ?>>Select availability</option>
                                        <?php foreach (['Weekdays (Morning)', 'Weekdays (Evening)', 'Weekends', 'Flexible'] as $av): ?>
                                            <option value="<?php echo e($av); ?>" <?php echo $old['availability'] === $av ? 'selected' : ''; ?>><?php echo e($av); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Tell us about your skills &amp; experience *</label>
                                    <textarea name="experience" rows="4" class="form-control" required maxlength="1500"><?php echo e($old['experience']); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-pill btn-pill-primary w-100 py-3">
                                        Submit Application <i class="fa-solid fa-paper-plane ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
