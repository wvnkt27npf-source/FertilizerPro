<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/csv_handler.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dealer_inquiry'])) {
    $companyName = trim($_POST['company_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');

    if (empty($companyName) || empty($contactPerson) || empty($mobile)) {
        $error = 'Please fill in all required fields.';
    } else {
        $nextId = getNextId(INQUIRIES_CSV, 'inquiry_id');
        $inquiry = [
            'inquiry_id' => $nextId,
            'company_name' => $companyName,
            'contact_person' => $contactPerson,
            'mobile' => $mobile,
            'email' => $email,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'timestamp' => date('Y-m-d H:i:s'),
            'status' => 'new'
        ];
        if (appendCSV(INQUIRIES_CSV, $inquiry)) {
            $success = 'Thank you! Your inquiry has been submitted. We will contact you soon.';
        } else {
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$inventory = readCSV(INVENTORY_CSV);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FertilizerPro - Premium Fertilizer Solutions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="public-navbar navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="/"><i class="bi bi-flower1"></i> FertilizerPro</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#products">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About Us</a></li>
                    <li class="nav-item"><a class="nav-link" href="#dealer-form">Become a Dealer</a></li>
                    <li class="nav-item ms-lg-2">
                        <a class="nav-link btn btn-outline-light px-3 py-2" href="/login.php" style="border-radius:10px;">
                            <i class="bi bi-person-circle"></i> Staff Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="hero-section text-center">
        <div class="container position-relative" style="z-index:2;">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <span class="badge px-3 py-2 mb-3 fw-normal" style="border-radius:100px; font-size:0.85rem; background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.25);">
                        <i class="bi bi-stars"></i> Trusted by 500+ Dealers Across India
                    </span>
                    <h1>Premium Fertilizer<br>Solutions</h1>
                    <p class="lead mt-3 mb-4">Empowering Indian Agriculture with Quality Fertilizers<br class="d-none d-md-block"> and Reliable Supply Chain Since 1995</p>
                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <a href="#dealer-form" class="btn btn-light btn-lg">
                            <i class="bi bi-handshake"></i> Become a Dealer
                        </a>
                        <a href="#products" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-box-seam"></i> View Products
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="public-section">
        <div class="container">
            <h2 class="section-title">Why Choose Us</h2>
            <p class="section-subtitle">We deliver quality fertilizers backed by decades of experience and a commitment to Indian agriculture.</p>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#ecfdf5; color:#059669;"><i class="bi bi-truck"></i></div>
                        <h5>Pan-India Delivery</h5>
                        <p class="text-muted mb-0">Reliable logistics network ensuring timely delivery across all states with real-time tracking.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#eff6ff; color:#3b82f6;"><i class="bi bi-shield-check"></i></div>
                        <h5>Quality Assured</h5>
                        <p class="text-muted mb-0">ISO certified products meeting the highest agricultural standards with lab-tested formulations.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-people"></i></div>
                        <h5>Dealer Network</h5>
                        <p class="text-muted mb-0">Growing network of 500+ dealers across major agricultural regions with dedicated support.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="products" class="public-section" style="background:#fafafa;">
        <div class="container">
            <h2 class="section-title">Our Products</h2>
            <p class="section-subtitle">High-quality fertilizers for every crop and soil type.</p>
            <div class="row g-4">
                <?php foreach ($inventory as $item): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="product-card">
                        <div class="product-icon"><i class="bi bi-box-seam"></i></div>
                        <h5><?php echo htmlspecialchars($item['fertilizer_name']); ?></h5>
                        <p class="text-muted mb-1" style="font-size:0.85rem;">Available: <?php echo htmlspecialchars($item['stock_mt']); ?> MT | <?php echo htmlspecialchars($item['stock_bags']); ?> Bags</p>
                        <?php if (floatval($item['price_per_mt']) > 0): ?>
                        <p class="fw-bold text-success mb-0" style="font-size:0.95rem;">INR <?php echo number_format(floatval($item['price_per_mt']), 0); ?>/MT</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="dealer-form" class="public-section dealer-form-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="dealer-form-card">
                        <div class="dealer-form-header">
                            <h3 class="mb-1"><i class="bi bi-handshake"></i> Become a Dealer</h3>
                            <p class="mb-0 opacity-75" style="font-size:0.9rem;">Join our growing network of dealers across India</p>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($success): ?>
                            <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?php echo $success; ?></div>
                            <?php endif; ?>
                            <?php if ($error): ?>
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?></div>
                            <?php endif; ?>
                            <form method="POST" action="/#dealer-form">
                                <input type="hidden" name="dealer_inquiry" value="1">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Company / Firm Name *</label>
                                        <input type="text" class="form-control" name="company_name" required placeholder="Enter company name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Contact Person *</label>
                                        <input type="text" class="form-control" name="contact_person" required placeholder="Full name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Mobile Number *</label>
                                        <input type="tel" class="form-control" name="mobile" required pattern="[0-9]{10}" placeholder="10-digit mobile number">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" placeholder="email@example.com">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Address</label>
                                        <textarea class="form-control" name="address" rows="2" placeholder="Full address"></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">City</label>
                                        <input type="text" class="form-control" name="city" placeholder="City">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">State</label>
                                        <input type="text" class="form-control" name="state" placeholder="State">
                                    </div>
                                    <div class="col-12 text-center mt-4">
                                        <button type="submit" class="btn btn-success btn-lg px-5">
                                            <i class="bi bi-send-fill"></i> Submit Inquiry
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="public-footer">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="footer-brand"><i class="bi bi-flower1"></i> FertilizerPro</div>
                    <p class="mb-0 mt-1" style="font-size:0.85rem;">Premium Fertilizer Solutions for Indian Agriculture</p>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <p class="mb-0" style="font-size:0.85rem;">&copy; <?php echo date('Y'); ?> FertilizerPro. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
