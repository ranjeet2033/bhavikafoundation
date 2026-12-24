<?php
$pageTitle = "Donate | Bhavika Welfare Foundation";
$pageDescription = "Support Bhavika Welfare Foundation via Razorpay online payment, UPI, or official IndusInd Bank QR transfer.";
$activePage = "donate";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$pdo = db();
$activeProjects = $pdo->query("SELECT id, title, focus_area FROM csr_projects WHERE status IN ('active','planned') ORDER BY id ASC")->fetchAll();
$activeCampaigns = $pdo->query("SELECT * FROM fundraising_campaigns WHERE status = 'active' ORDER BY id DESC")->fetchAll();
$razorpayKeyId = RAZORPAY_KEY_ID;
?>

<?php render_page_header('Support Our Mission', 'Make a <span class="text-gradient">Donation</span>', 'Every contribution directly supports Healthcare, Education, Women Empowerment, and Community Development in Uttarakhand.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <?php if (!empty($activeCampaigns)): ?>
                <div class="mb-5">
                    <h2 class="h4 fw-bold text-center mb-4">Active Fundraising Campaigns</h2>
                    <div class="row g-4">
                        <?php foreach ($activeCampaigns as $cmp): ?>
                            <?php $pct = $cmp['goal_amount'] > 0 ? min(100, round(((float)$cmp['raised_amount'] / (float)$cmp['goal_amount']) * 100)) : 0; ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card-corporate p-4 h-100 border-top border-4 border-success">
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill mb-2"><?php echo e($cmp['campaign_code']); ?></span>
                                    <h3 class="h6 fw-bold mb-2"><?php echo e($cmp['title']); ?></h3>
                                    <p class="small text-muted mb-3"><?php echo e($cmp['description']); ?></p>
                                    <div class="progress mb-2" style="height: 8px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $pct; ?>%;"></div>
                                    </div>
                                    <div class="d-flex justify-content-between small fw-semibold">
                                        <span class="text-success">Raised: ₹<?php echo number_format((float)$cmp['raised_amount'], 0); ?></span>
                                        <span class="text-muted">Goal: ₹<?php echo number_format((float)$cmp['goal_amount'], 0); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-5">
                <div class="col-lg-5" data-aos="fade-right">
                    <span class="eyebrow-tag mb-3">Accountable Giving</span>
                    <h2 class="fw-bold mb-3">Healing Lives, Building Hope</h2>
                    <p class="text-muted lh-lg mb-4">
                        Bhavika Welfare Foundation is incorporated as a Section 8 non-profit company. Verified donations are logged in our ledger and issued a QR-verifiable PDF receipt.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <div class="card-corporate p-4 border-start border-4 border-success">
                            <h4 class="fw-bold h6 mb-1"><i class="fa-solid fa-lock text-success me-2"></i>Razorpay Sandbox / Gateway</h4>
                            <p class="text-muted small mb-0">Supports UPI (GPay, PhonePe, Paytm), Debit/Credit Cards, and NetBanking with server-side signature verification.</p>
                        </div>
                        <div class="card-corporate p-4 border-start border-4 border-success">
                            <h4 class="fw-bold h6 mb-1"><i class="fa-solid fa-qrcode text-success me-2"></i>QR-Verifiable Receipt</h4>
                            <p class="text-muted small mb-0">Instant receipt reference verifiable anytime on our <a href="verify/" class="text-success fw-semibold">Verification Portal</a>.</p>
                        </div>
                        <div class="card-corporate p-4 border-start border-4 border-success">
                            <h4 class="fw-bold h6 mb-1"><i class="fa-solid fa-file-invoice text-success me-2"></i>80G Compliance Notice</h4>
                            <p class="text-muted small mb-0">
                                <?php if (IS_80G_REGISTERED && REG_80G_NUMBER !== ''): ?>
                                    Donations are eligible under Section 80G (Reg. No.: <?php echo e(REG_80G_NUMBER); ?>) as per applicable Income Tax rules.
                                <?php else: ?>
                                    Official foundation receipts are issued for all verified donations. Tax exemption under Section 80G applies only where active 80G registration is in force.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-left">
                    <div class="card-corporate p-4 p-md-5">
                        <ul class="nav nav-pills nav-justified mb-4 p-1 bg-light rounded-pill border" id="donationTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active rounded-pill fw-bold" id="razorpay-tab" data-bs-toggle="tab" data-bs-target="#razorpay-panel" type="button" role="tab">
                                    <i class="fa-solid fa-credit-card me-2"></i> Online Payment / UPI
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill fw-bold" id="bank-tab" data-bs-toggle="tab" data-bs-target="#bank-panel" type="button" role="tab">
                                    <i class="fa-solid fa-building-columns me-2"></i> Bank &amp; UPI QR
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content" id="donationTabContent">
                            <div class="tab-pane fade show active" id="razorpay-panel" role="tabpanel">
                                <form id="razorpayDonationForm" onsubmit="handleRazorpayPayment(event)">
                                    <label class="form-label fw-bold text-dark mb-2">Donation Amount (INR ₹) *</label>
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <button type="button" class="btn btn-success btn-amount-preset rounded-pill px-3 py-2 fw-bold active" onclick="setDonationAmount(500, this)">₹500</button>
                                        <button type="button" class="btn btn-outline-success btn-amount-preset rounded-pill px-3 py-2 fw-bold" onclick="setDonationAmount(1000, this)">₹1,000</button>
                                        <button type="button" class="btn btn-outline-success btn-amount-preset rounded-pill px-3 py-2 fw-bold" onclick="setDonationAmount(2500, this)">₹2,500</button>
                                        <button type="button" class="btn btn-outline-success btn-amount-preset rounded-pill px-3 py-2 fw-bold" onclick="setDonationAmount(5000, this)">₹5,000</button>
                                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-bold" onclick="enableCustomAmount()">Custom</button>
                                    </div>

                                    <div class="input-group mb-3">
                                        <span class="input-group-text bg-light fw-bold text-success fs-5">₹</span>
                                        <input type="number" id="donationAmount" class="form-control form-control-lg fs-5 fw-bold" value="500" min="10" required placeholder="Enter amount">
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Donation Purpose *</label>
                                            <select id="donationPurpose" class="form-select" required>
                                                <option value="General Welfare Fund">General Welfare Fund</option>
                                                <option value="Healthcare & Medical Relief">Healthcare &amp; Medical Relief</option>
                                                <option value="Education & Youth Guidance">Education &amp; Youth Guidance</option>
                                                <option value="Women Empowerment">Women Empowerment</option>
                                                <option value="Community Development & Elderly Care">Community Development &amp; Elderly Care</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Project / Campaign (Optional)</label>
                                            <select id="donorProjectId" class="form-select">
                                                <option value="">General Fund</option>
                                                <?php foreach ($activeProjects as $ap): ?>
                                                    <option value="proj:<?php echo (int)$ap['id']; ?>"><?php echo e($ap['title']); ?></option>
                                                <?php endforeach; ?>
                                                <?php foreach ($activeCampaigns as $cmp): ?>
                                                    <option value="camp:<?php echo (int)$cmp['id']; ?>">Campaign: <?php echo e($cmp['title']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Donor Name *</label>
                                            <input type="text" id="donorName" class="form-control" placeholder="e.g. Rahul Sharma" required maxlength="120">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Mobile Number *</label>
                                            <input type="tel" id="donorPhone" class="form-control" placeholder="10-digit Mobile No." pattern="[0-9]{10}" required>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Email Address *</label>
                                            <input type="email" id="donorEmail" class="form-control" placeholder="name@example.com" required maxlength="150">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">PAN Number (Optional)</label>
                                            <input type="text" id="donorPan" class="form-control text-uppercase" placeholder="ABCDE1234F" maxlength="10">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-muted">Message (Optional)</label>
                                        <textarea id="donorMessage" rows="2" class="form-control" placeholder="Any note for our team..." maxlength="500"></textarea>
                                    </div>

                                    <div class="form-check mb-4">
                                        <input class="form-check-input" type="checkbox" id="donorConsent" required>
                                        <label class="form-check-label small text-muted" for="donorConsent">
                                            I confirm that this voluntary contribution is made in accordance with Bhavika Welfare Foundation's <a href="privacy.php" target="_blank">Privacy Policy</a> and <a href="terms.php" target="_blank">Terms</a>.
                                        </label>
                                    </div>

                                    <button type="submit" class="btn btn-pill btn-pill-accent btn-lg w-100 py-3 fw-bold shadow-sm">
                                        <i class="fa-solid fa-shield-heart me-2"></i> Proceed to Secure Payment
                                    </button>
                                </form>
                            </div>

                            <div class="tab-pane fade" id="bank-panel" role="tabpanel">
                                <div class="p-4 rounded-4 mb-4 bg-white border shadow-sm">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                        <h5 class="fw-bold text-success mb-0"><i class="fa-solid fa-building-columns me-2"></i>IndusInd Bank Details</h5>
                                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill">Official Account</span>
                                    </div>
                                    <div class="d-flex flex-column gap-2 small">
                                        <div class="d-flex justify-content-between border-bottom pb-2"><span class="text-muted">Account Name</span><strong>Bhavika Welfare Foundation</strong></div>
                                        <div class="d-flex justify-content-between border-bottom pb-2"><span class="text-muted">Bank &amp; Branch</span><strong>IndusInd Bank, Haldwani (Bhotia Parao)</strong></div>
                                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                            <span class="text-muted">Account Number</span>
                                            <span><strong>151165289952</strong> <button type="button" class="btn btn-sm btn-light border ms-2 py-0" onclick="copyToClipboard('151165289952','Account Number copied!')">Copy</button></span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                            <span class="text-muted">IFSC Code</span>
                                            <span><strong>INDB0000827</strong> <button type="button" class="btn btn-sm btn-light border ms-2 py-0" onclick="copyToClipboard('INDB0000827','IFSC Code copied!')">Copy</button></span>
                                        </div>
                                        <div class="d-flex justify-content-between border-bottom pb-2"><span class="text-muted">MICR Code</span><strong>263234002</strong></div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted">UPI ID</span>
                                            <span><strong>pos.5389120@indus</strong> <button type="button" class="btn btn-sm btn-light border ms-2 py-0" onclick="copyToClipboard('pos.5389120@indus','UPI ID copied!')">Copy</button></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-4 rounded-4 bg-light border text-center">
                                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-qrcode text-success me-2"></i>Official Foundation UPI QR</h6>
                                    <a href="images/indusind_upi_qr.jpg" target="_blank" class="d-inline-block mb-3 rounded-3 overflow-hidden border shadow-sm" style="max-width: 240px;">
                                        <img src="images/indusind_upi_qr.jpg" alt="Bhavika Welfare Foundation Official UPI QR Code" class="img-fluid">
                                    </a>
                                    <div>
                                        <a href="images/indusind_upi_qr.jpg" download="Bhavika_Welfare_Foundation_UPI_QR.jpg" class="btn btn-sm btn-pill btn-pill-outline">
                                            <i class="fa-solid fa-download me-1"></i> Download Official UPI QR
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Payment Success Modal -->
    <div class="modal fade" id="paymentSuccessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header bg-success text-white border-0 py-4 rounded-top-4">
                    <div class="text-center w-100">
                        <i class="fa-solid fa-circle-check fs-1 mb-2"></i>
                        <h4 class="modal-title fw-bold mb-0 text-white">Donation Verified!</h4>
                    </div>
                </div>
                <div class="modal-body p-4 text-center">
                    <p class="text-muted small mb-4">Thank you for supporting Bhavika Welfare Foundation. Keep your receipt and transaction ID for verification.</p>
                    <div class="bg-light p-3 rounded-3 text-start small mb-4">
                        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Receipt No.:</span><strong id="receiptNoText" class="text-dark"></strong></div>
                        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Transaction ID:</span><strong id="receiptTxnId" class="text-dark"></strong></div>
                        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Payment Ref:</span><strong id="receiptPaymentId" class="text-dark"></strong></div>
                        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Donor Name:</span><strong id="receiptName" class="text-dark"></strong></div>
                        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Amount Paid:</span><strong id="receiptAmount" class="text-success"></strong></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Date &amp; Time:</span><strong id="receiptDate" class="text-dark"></strong></div>
                    </div>
                    <div class="d-flex justify-content-center gap-2">
                        <a id="receiptVerifyLink" href="verify/" class="btn btn-pill btn-pill-outline btn-sm">Verify Receipt</a>
                        <button type="button" class="btn btn-pill btn-pill-primary btn-sm" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        const BWF_CSRF = <?php echo json_encode(csrf_token()); ?>;

        function setDonationAmount(val, btn) {
            document.getElementById('donationAmount').value = val;
            document.querySelectorAll('.btn-amount-preset').forEach(b => {
                b.classList.remove('active', 'btn-success');
                b.classList.add('btn-outline-success');
            });
            btn.classList.remove('btn-outline-success');
            btn.classList.add('active', 'btn-success');
        }

        function enableCustomAmount() {
            const input = document.getElementById('donationAmount');
            input.focus();
            input.select();
            document.querySelectorAll('.btn-amount-preset').forEach(b => {
                b.classList.remove('active', 'btn-success');
                b.classList.add('btn-outline-success');
            });
        }

        async function handleRazorpayPayment(e) {
            e.preventDefault();
            if (!document.getElementById('donorConsent').checked) {
                alert('Please accept the consent checkbox to proceed.');
                return;
            }
            const amount = document.getElementById('donationAmount').value;
            const target = document.getElementById('donorProjectId').value;
            const purpose = document.getElementById('donationPurpose').value;
            const message = document.getElementById('donorMessage').value;
            const name = document.getElementById('donorName').value;
            const email = document.getElementById('donorEmail').value;
            const phone = document.getElementById('donorPhone').value;
            const pan = document.getElementById('donorPan').value;
            const submitBtn = e.target.querySelector('button[type="submit"]');

            let projectId = '';
            let campaignId = '';
            if (target.startsWith('proj:')) projectId = target.slice(5);
            if (target.startsWith('camp:')) campaignId = target.slice(5);

            const originalBtnText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Creating Secure Order...';

            try {
                const orderResponse = await fetch('create-order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': BWF_CSRF },
                    body: JSON.stringify({ amount, project_id: projectId, campaign_id: campaignId, purpose, message, consent: true, name, email, phone, pan, _csrf: BWF_CSRF })
                });

                const orderData = await orderResponse.json();
                if (!orderData.success) {
                    alert('Error creating order: ' + (orderData.message || 'Server error'));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                    return;
                }

                const options = {
                    "key": orderData.key_id,
                    "amount": orderData.amount,
                    "currency": orderData.currency || "INR",
                    "name": "Bhavika Welfare Foundation",
                    "description": purpose,
                    "image": "images/logo.jpg",
                    "order_id": orderData.is_fallback ? undefined : orderData.order_id,
                    "handler": async function (response) {
                        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Verifying Signature...';
                        try {
                            const verifyResponse = await fetch('verify-payment.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': BWF_CSRF },
                                body: JSON.stringify({
                                    _csrf: BWF_CSRF,
                                    local_order_id: orderData.order_id,
                                    razorpay_payment_id: response.razorpay_payment_id,
                                    razorpay_order_id: response.razorpay_order_id || orderData.order_id,
                                    razorpay_signature: response.razorpay_signature || ''
                                })
                            });
                            const verifyData = await verifyResponse.json();
                            if (verifyData.success) {
                                document.getElementById('receiptNoText').innerText = verifyData.receipt_no || 'N/A';
                                document.getElementById('receiptTxnId').innerText = verifyData.transaction_id || 'N/A';
                                document.getElementById('receiptPaymentId').innerText = verifyData.payment_id;
                                document.getElementById('receiptName').innerText = verifyData.donor_name;
                                document.getElementById('receiptAmount').innerText = '₹' + Number(verifyData.amount).toLocaleString('en-IN');
                                document.getElementById('receiptDate').innerText = verifyData.date;
                                if (verifyData.qr_token) {
                                    document.getElementById('receiptVerifyLink').href = 'verify/?t=' + encodeURIComponent(verifyData.qr_token);
                                }
                                new bootstrap.Modal(document.getElementById('paymentSuccessModal')).show();
                                document.getElementById('razorpayDonationForm').reset();
                                document.getElementById('donationAmount').value = 500;
                            } else {
                                alert('Payment verification failed: ' + (verifyData.message || 'Invalid signature'));
                            }
                        } catch (err) {
                            alert('Verification network error. Please contact us with your payment ID.');
                        } finally {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalBtnText;
                        }
                    },
                    "prefill": { "name": name, "email": email, "contact": phone },
                    "theme": { "color": "#14532D" },
                    "modal": {
                        "ondismiss": function() {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalBtnText;
                        }
                    }
                };

                const rzp = new Razorpay(options);
                rzp.on('payment.failed', function (response){
                    alert("Payment Failed: " + (response.error.description || "Transaction cancelled"));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                });
                rzp.open();
            } catch (error) {
                alert('Could not connect to payment server. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        }

        function copyToClipboard(text, msg) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => alert(msg));
            }
        }
    </script>

<?php include __DIR__ . '/includes/footer.php'; ?>
