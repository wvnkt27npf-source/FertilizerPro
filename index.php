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
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/"><i class="bi bi-flower1"></i> FertilizerPro</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#products">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#dealer-form">Become a Dealer</a></li>
                    <li class="nav-item"><a class="nav-link btn btn-outline-light ms-2 px-3" href="/login.php">Staff Login</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="hero-section text-center">
        <div class="container">
            <h1>Premium Fertilizer Solutions</h1>
            <p class="lead mt-3 mb-4">Empowering Indian Agriculture with Quality Fertilizers Since 1995</p>
            <a href="#dealer-form" class="btn btn-light btn-lg px-4 fw-semibold">Become a Dealer</a>
            <a href="#products" class="btn btn-outline-light btn-lg px-4 ms-2">Our Products</a>
        </div>
    </section>

    <section id="about" class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card card">
                        <div class="feature-icon bg-success bg-opacity-10 text-success"><i class="bi bi-truck"></i></div>
                        <h5>Pan-India Delivery</h5>
                        <p class="text-muted">Reliable logistics network ensuring timely delivery across all states.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card card">
                        <div class="feature-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-shield-check"></i></div>
                        <h5>Quality Assured</h5>
                        <p class="text-muted">ISO certified products meeting the highest agricultural standards.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card card">
                        <div class="feature-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-people"></i></div>
                        <h5>Dealer Network</h5>
                        <p class="text-muted">Growing network of 500+ dealers across major agricultural regions.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="products" class="py-5 bg-white">
        <div class="container">
            <h2 class="text-center mb-4 fw-bold">Our Products</h2>
            <div class="row g-4">
                <?php foreach ($inventory as $item): ?>
                <div class="col-md-4 col-sm-6">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="feature-icon bg-success bg-opacity-10 text-success mb-3" style="margin:0 auto;">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($item['fertilizer_name']); ?></h5>
                            <p class="text-muted mb-1">Available Stock: <?php echo htmlspecialchars($item['stock_mt']); ?> MT</p>
                            <p class="text-muted"><?php echo htmlspecialchars($item['stock_bags']); ?> Bags</p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="dealer-form" class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-success text-white text-center py-3">
                            <h3 class="mb-0"><i class="bi bi-handshake"></i> Become a Dealer</h3>
                            <p class="mb-0 mt-1">Join our growing network of dealers across India</p>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($success): ?>
                            <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?php echo $success; ?></div>
                            <?php endif; ?>
                            <?php if ($error): ?>
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?></div>
                            <?php endif; ?>
                            <form method="POST" action="/#dealer-form">
                                <input type="hidden" name="dealer_inquiry" value="1">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Company / Firm Name *</label>
                                        <input type="text" class="form-control" name="company_name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Contact Person *</label>
                                        <input type="text" class="form-control" name="contact_person" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Mobile Number *</label>
                                        <input type="tel" class="form-control" name="mobile" required pattern="[0-9]{10}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Email</label>
                                        <input type="email" class="form-control" name="email">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Address</label>
                                        <textarea class="form-control" name="address" rows="2"></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">City</label>
                                        <input type="text" class="form-control" name="city">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">State</label>
                                        <input type="text" class="form-control" name="state">
                                    </div>
                                    <div class="col-12 text-center mt-3">
                                        <button type="submit" class="btn btn-success btn-lg px-5">
                                            <i class="bi bi-send"></i> Submit Inquiry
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

    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-1"><i class="bi bi-flower1"></i> FertilizerPro &copy; <?php echo date('Y'); ?></p>
            <p class="mb-0 text-muted small">Premium Fertilizer Solutions for Indian Agriculture</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
