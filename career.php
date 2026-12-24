<?php
$pageTitle = "Career | Bhavika Welfare Foundation";
$pageDescription = "Explore open roles and submit your job application to join Bhavika Welfare Foundation in Haldwani, Uttarakhand.";
$activePage = "career";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$pdo = db();
$jobs = $pdo->query("SELECT * FROM job_openings WHERE status = 'open' ORDER BY id DESC")->fetchAll();

$feedback = null;
$old = ['job_id' => '', 'full_name' => '', 'email' => '', 'phone' => '', 'qualification' => '', 'experience_years' => '', 'cover_note' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = clean_str($_POST[$k] ?? '', 1500);
    }

    if (!verify_csrf()) {
        $feedback = ['type' => 'danger', 'msg' => 'Security verification failed. Please try again.'];
    } elseif ($old['full_name'] === '' || !valid_email($old['email']) || !valid_phone($old['phone']) || $old['qualification'] === '') {
        $feedback = ['type' => 'danger', 'msg' => 'Please enter valid name, email, phone number, and qualification.'];
    } else {
        $resumePath = null;
        if (!empty($_FILES['resume']['name'])) {
            $upload = upload_file_secure($_FILES['resume'], 'resumes', [
                'application/pdf' => 'pdf',
                'application/msword' => 'doc',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            ], 5 * 1024 * 1024);
            if (!$upload['ok']) {
                $feedback = ['type' => 'danger', 'msg' => 'Resume upload error: ' . $upload['error']];
            } else {
                $resumePath = $upload['relative_path'];
            }
        }

        if ($feedback === null) {
            $jobId = ctype_digit($old['job_id']) && (int)$old['job_id'] > 0 ? (int)$old['job_id'] : null;
            $stmt = $pdo->prepare(
                'INSERT INTO job_applications (job_id, full_name, email, phone, qualification, experience_years, cover_note, resume_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $jobId,
                $old['full_name'],
                strtolower($old['email']),
                $old['phone'],
                $old['qualification'],
                $old['experience_years'] ?: null,
                $old['cover_note'] ?: null,
                $resumePath,
            ]);
            $feedback = ['type' => 'success', 'msg' => 'Application submitted successfully! Our HR & Administration desk will review your profile.'];
            $old = array_map(static fn() => '', $old);
        }
    }
}
?>

<?php render_page_header('Join Our Team', 'Careers at <span class="text-gradient">Bhavika Welfare Foundation</span>', 'Build a meaningful career serving Healthcare, Education, and Women Empowerment initiatives in Uttarakhand.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5" data-aos="fade-right">
                    <span class="eyebrow-tag mb-3">Open Positions</span>
                    <h2 class="fw-bold h3 mb-4">Current Opportunities</h2>
                    <?php if (empty($jobs)): ?>
                        <div class="card-corporate p-4 mb-4">
                            <p class="text-muted small mb-0">No specific openings are listed right now, but you may submit a general application using the form.</p>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3 mb-4">
                            <?php foreach ($jobs as $job): ?>
                                <div class="card-corporate p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h4 class="h5 fw-bold mb-0"><?php echo e($job['title']); ?></h4>
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill"><?php echo e($job['employment_type']); ?></span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        <i class="fa-solid fa-building text-success me-1"></i> <?php echo e($job['department']); ?>
                                        <span class="mx-2">|</span>
                                        <i class="fa-solid fa-location-dot text-success me-1"></i> <?php echo e($job['location']); ?>
                                    </div>
                                    <p class="small text-muted mb-2"><?php echo e($job['description']); ?></p>
                                    <?php if (!empty($job['requirements'])): ?>
                                        <p class="small text-dark mb-0"><strong>Requirements:</strong> <?php echo e($job['requirements']); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="card-corporate p-4 bg-white">
                        <h5 class="h6 fw-bold mb-2"><i class="fa-solid fa-hands-helping text-success me-2"></i>Looking to Volunteer Instead?</h5>
                        <p class="small text-muted mb-3">Register for field drives, Vriddha Ashram visits, or mentoring support.</p>
                        <a href="volunteer.php" class="btn btn-sm btn-pill btn-pill-outline">Volunteer Registration</a>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-left">
                    <div class="card-corporate p-4 p-md-5">
                        <h3 class="fw-bold h4 mb-4">Submit Job Application</h3>
                        <?php if ($feedback): ?>
                            <div class="alert alert-<?php echo e($feedback['type']); ?> rounded-3"><?php echo e($feedback['msg']); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="career.php" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Position Applied For</label>
                                    <select name="job_id" class="form-select">
                                        <option value="">General Application</option>
                                        <?php foreach ($jobs as $job): ?>
                                            <option value="<?php echo (int)$job['id']; ?>" <?php echo ((string)$job['id'] === $old['job_id']) ? 'selected' : ''; ?>>
                                                <?php echo e($job['title'] . ' (' . $job['location'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo e($old['full_name']); ?>" required maxlength="120">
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
                                    <label class="form-label small fw-bold">Highest Qualification *</label>
                                    <input type="text" name="qualification" class="form-control" placeholder="e.g. MSW / B.A. / B.Sc." value="<?php echo e($old['qualification']); ?>" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Experience (Years)</label>
                                    <input type="text" name="experience_years" class="form-control" placeholder="e.g. Fresher or 2 years" value="<?php echo e($old['experience_years']); ?>" maxlength="40">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Resume / CV (PDF or DOCX, max 5 MB)</label>
                                    <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Cover Note / Relevant Skills</label>
                                    <textarea name="cover_note" rows="4" class="form-control" maxlength="1500"><?php echo e($old['cover_note']); ?></textarea>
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
