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
            if (function_exists('notifyInquiryGroup')) {
                notifyInquiryGroup($companyName, $contactPerson, $mobile);
            }
            $success = 'Thank you! Your inquiry has been submitted. We will contact you soon.';
        } else {
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$inventory = readCSV(INVENTORY_CSV);
$dealers = readCSV(DEALERS_CSV);
$orders = readCSV(ORDERS_CSV);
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
    <style>
        .hero-section { position: relative; overflow: hidden; }
        .hero-bg-animation {
            position: absolute; inset: 0; z-index: 0; overflow: hidden;
        }
        .hero-bg-animation .circle {
            position: absolute; border-radius: 50%; opacity: 0.08;
            background: #fff; animation: floatUp linear infinite;
        }
        @keyframes floatUp {
            0% { transform: translateY(100vh) scale(0); opacity: 0; }
            10% { opacity: 0.08; }
            90% { opacity: 0.08; }
            100% { transform: translateY(-100vh) scale(1); opacity: 0; }
        }
        .hero-bg-animation .wave {
            position: absolute; bottom: -5%; left: -5%; width: 110%; height: 200px;
            background: rgba(255,255,255,0.04); border-radius: 50%;
            animation: waveMove 8s ease-in-out infinite alternate;
        }
        .hero-bg-animation .wave:nth-child(2) {
            bottom: -8%; animation-duration: 10s; animation-delay: 1s;
            background: rgba(255,255,255,0.03);
        }
        .hero-bg-animation .wave:nth-child(3) {
            bottom: -12%; animation-duration: 12s; animation-delay: 2s;
            background: rgba(255,255,255,0.02);
        }
        @keyframes waveMove {
            0% { transform: translateX(-3%) rotate(-2deg); }
            100% { transform: translateX(3%) rotate(2deg); }
        }
        .hero-bg-animation .glow {
            position: absolute; border-radius: 50%;
            background: radial-gradient(circle, rgba(52,211,153,0.3) 0%, transparent 70%);
            animation: pulseGlow 6s ease-in-out infinite alternate;
        }
        @keyframes pulseGlow {
            0% { transform: scale(0.8); opacity: 0.3; }
            100% { transform: scale(1.2); opacity: 0.6; }
        }
        .counter-value { display: inline-block; }
        .stats-section { background: #064e3b; color: #fff; padding: 60px 0; }
        .stats-section .stat-item { text-align: center; padding: 20px; }
        .stats-section .stat-num { font-size: 2.5rem; font-weight: 900; letter-spacing: -1px; }
        .stats-section .stat-text { font-size: 0.85rem; opacity: 0.8; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-top: 4px; }
        .process-step { text-align: center; padding: 32px 20px; position: relative; }
        .process-step-num { width: 48px; height: 48px; border-radius: 50%; background: var(--primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.2rem; margin: 0 auto 16px; }
        .process-step h5 { font-weight: 700; font-size: 1rem; }
        .process-step p { font-size: 0.85rem; color: var(--text-secondary); }
        .process-connector { display: none; }
        @media (min-width: 768px) {
            .process-connector { display: block; position: absolute; top: 44px; right: -20px; width: 40px; height: 2px; background: var(--border); }
        }
        .testimonial-card { border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 28px; background: #fff; height: 100%; }
        .testimonial-card .stars { color: #f59e0b; margin-bottom: 12px; }
        .testimonial-card p { font-size: 0.9rem; color: var(--text-secondary); font-style: italic; line-height: 1.7; }
        .testimonial-card .author { font-weight: 700; font-size: 0.85rem; color: var(--text-primary); }
        .testimonial-card .role { font-size: 0.78rem; color: var(--text-muted); }
        .cta-section { background: linear-gradient(135deg, #064e3b, #059669); color: #fff; padding: 80px 0; text-align: center; }
        .cta-section h2 { font-size: 2.2rem; font-weight: 900; letter-spacing: -0.5px; }
        .fade-in { opacity: 0; transform: translateY(30px); transition: all 0.7s ease; }
        .fade-in.visible { opacity: 1; transform: translateY(0); }
    </style>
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
                    <li class="nav-item"><a class="nav-link" href="#process">How It Works</a></li>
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
        <div class="hero-bg-animation">
            <div class="wave"></div>
            <div class="wave"></div>
            <div class="wave"></div>
            <div class="glow" style="width:400px; height:400px; top:-100px; right:-100px;"></div>
            <div class="glow" style="width:300px; height:300px; bottom:-50px; left:-50px;"></div>
        </div>
        <div class="container position-relative" style="z-index:2;">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <span class="badge px-3 py-2 mb-3 fw-normal" style="border-radius:100px; font-size:0.85rem; background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.25);">
                        <i class="bi bi-stars"></i> Trusted by <?php echo count($dealers); ?>+ Dealers Across India
                    </span>
                    <h1>Premium Fertilizer<br>Solutions for India</h1>
                    <p class="lead mt-3 mb-4">Empowering Agriculture with Quality Products, Real-time Tracking,<br class="d-none d-md-block"> and Seamless Supply Chain Management Since 1995</p>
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

    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-6 col-md-3">
                    <div class="stat-item">
                        <div class="stat-num counter-value" data-target="<?php echo count($dealers); ?>">0</div>+
                        <div class="stat-text">Active Dealers</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-item">
                        <div class="stat-num counter-value" data-target="<?php echo count($inventory); ?>">0</div>+
                        <div class="stat-text">Products</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-item">
                        <div class="stat-num counter-value" data-target="<?php echo count($orders); ?>">0</div>+
                        <div class="stat-text">Orders Fulfilled</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-item">
                        <div class="stat-num counter-value" data-target="15">0</div>+
                        <div class="stat-text">States Covered</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="public-section">
        <div class="container">
            <h2 class="section-title fade-in">Why Choose FertilizerPro</h2>
            <p class="section-subtitle fade-in">We combine quality products with cutting-edge technology to deliver the best fertilizer solutions in India.</p>
            <div class="row g-4">
                <div class="col-md-4 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#ecfdf5; color:#059669;"><i class="bi bi-truck"></i></div>
                        <h5>Pan-India Delivery</h5>
                        <p class="text-muted mb-0">Reliable logistics network ensuring timely delivery across all states with real-time GPS tracking of every shipment.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#eff6ff; color:#3b82f6;"><i class="bi bi-shield-check"></i></div>
                        <h5>Quality Assured</h5>
                        <p class="text-muted mb-0">ISO certified products meeting the highest agricultural standards. Every batch is lab-tested for guaranteed purity and effectiveness.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-graph-up-arrow"></i></div>
                        <h5>Smart Technology</h5>
                        <p class="text-muted mb-0">Digital order management, live tracking, WhatsApp notifications, and data-driven insights for efficient operations.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#f3e8ff; color:#7c3aed;"><i class="bi bi-cash-stack"></i></div>
                        <h5>Competitive Pricing</h5>
                        <p class="text-muted mb-0">Best market prices with transparent billing. No hidden charges. Direct from manufacturer to dealer for maximum margins.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#fce7f3; color:#db2777;"><i class="bi bi-headset"></i></div>
                        <h5>Dedicated Support</h5>
                        <p class="text-muted mb-0">24/7 customer support with dedicated relationship managers for every dealer. Quick issue resolution guaranteed.</p>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon" style="background:#fef2f2; color:#ef4444;"><i class="bi bi-clipboard-data"></i></div>
                        <h5>Easy Ordering</h5>
                        <p class="text-muted mb-0">Place orders from anywhere using our digital system. Track order status in real-time from placement to delivery.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="process" class="public-section" style="background:#f0fdf4;">
        <div class="container">
            <h2 class="section-title fade-in">How It Works</h2>
            <p class="section-subtitle fade-in">Simple 4-step process from order to delivery</p>
            <div class="row g-4 justify-content-center">
                <div class="col-md-3 fade-in">
                    <div class="process-step">
                        <div class="process-step-num">1</div>
                        <h5>Place Order</h5>
                        <p>Our sales team visits your location and places an order through the digital system.</p>
                        <div class="process-connector"></div>
                    </div>
                </div>
                <div class="col-md-3 fade-in">
                    <div class="process-step">
                        <div class="process-step-num">2</div>
                        <h5>MD Approval</h5>
                        <p>Managing Director reviews and approves the order instantly via WhatsApp notification.</p>
                        <div class="process-connector"></div>
                    </div>
                </div>
                <div class="col-md-3 fade-in">
                    <div class="process-step">
                        <div class="process-step-num">3</div>
                        <h5>Dispatch</h5>
                        <p>Dispatcher assigns driver, vehicle and route. Receipt is sent to the driver via WhatsApp.</p>
                        <div class="process-connector"></div>
                    </div>
                </div>
                <div class="col-md-3 fade-in">
                    <div class="process-step">
                        <div class="process-step-num">4</div>
                        <h5>Delivery</h5>
                        <p>Goods delivered to your doorstep. Track entire journey with real-time GPS tracking.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="products" class="public-section" style="background:#fafafa;">
        <div class="container">
            <h2 class="section-title fade-in">Our Products</h2>
            <p class="section-subtitle fade-in">High-quality fertilizers for every crop and soil type at competitive prices.</p>
            <div class="row g-4">
                <?php foreach ($inventory as $item): ?>
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="product-card">
                        <div class="product-icon"><i class="bi bi-box-seam"></i></div>
                        <h5><?php echo htmlspecialchars($item['fertilizer_name']); ?></h5>
                        <p class="text-muted mb-1" style="font-size:0.85rem;">Available: <?php echo htmlspecialchars($item['stock_bags']); ?> Bags</p>
                        <?php if (floatval($item['price_per_bag'] ?? 0) > 0): ?>
                        <p class="fw-bold text-success mb-0" style="font-size:0.95rem;">&#8377; <?php echo number_format(floatval($item['price_per_bag']), 0); ?>/Bag</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="public-section">
        <div class="container">
            <h2 class="section-title fade-in">What Our Dealers Say</h2>
            <p class="section-subtitle fade-in">Trusted by dealers across India for quality and reliability.</p>
            <div class="row g-4">
                <div class="col-md-4 fade-in">
                    <div class="testimonial-card">
                        <div class="stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                        <p>"FertilizerPro has transformed our business. The digital ordering system and real-time tracking give us complete visibility. Highly recommended!"</p>
                        <div class="author">Ramesh Agarwal</div>
                        <div class="role">Agri Traders Pvt Ltd, Vashi</div>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="testimonial-card">
                        <div class="stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                        <p>"Best fertilizer supplier we have worked with. Quick approvals, timely delivery, and competitive pricing. Their WhatsApp updates keep us informed at every step."</p>
                        <div class="author">Sunil Mehra</div>
                        <div class="role">Kisan Fertilizers, Bhilwara</div>
                    </div>
                </div>
                <div class="col-md-4 fade-in">
                    <div class="testimonial-card">
                        <div class="stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i></div>
                        <p>"The quality of products is excellent and consistent. Their dedicated support team resolves any issue within hours. A truly reliable partner for our agri business."</p>
                        <div class="author">Prakash Jain</div>
                        <div class="role">Green Fields Supply, Jaipur</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <h2 class="mb-3">Ready to Grow Your Business?</h2>
            <p class="mb-4" style="font-size:1.1rem; opacity:0.9;">Join our network of successful dealers and get access to premium fertilizers at the best prices.</p>
            <a href="#dealer-form" class="btn btn-light btn-lg px-5"><i class="bi bi-arrow-down-circle"></i> Apply Now</a>
        </div>
    </section>

    <section id="dealer-form" class="public-section dealer-form-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="dealer-form-card fade-in">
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
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <div class="footer-brand"><i class="bi bi-flower1"></i> FertilizerPro</div>
                    <p class="mt-2 mb-0" style="font-size:0.85rem; color:#9ca3af;">Premium Fertilizer Solutions for Indian Agriculture. Delivering quality products to farmers through our trusted dealer network since 1995.</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6 style="color:#fff; font-weight:700; margin-bottom:12px;">Quick Links</h6>
                    <ul style="list-style:none; padding:0; margin:0;">
                        <li style="margin-bottom:8px;"><a href="#products" style="color:#9ca3af; text-decoration:none; font-size:0.85rem;"><i class="bi bi-chevron-right"></i> Products</a></li>
                        <li style="margin-bottom:8px;"><a href="#about" style="color:#9ca3af; text-decoration:none; font-size:0.85rem;"><i class="bi bi-chevron-right"></i> About Us</a></li>
                        <li style="margin-bottom:8px;"><a href="#process" style="color:#9ca3af; text-decoration:none; font-size:0.85rem;"><i class="bi bi-chevron-right"></i> How It Works</a></li>
                        <li><a href="#dealer-form" style="color:#9ca3af; text-decoration:none; font-size:0.85rem;"><i class="bi bi-chevron-right"></i> Become a Dealer</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 style="color:#fff; font-weight:700; margin-bottom:12px;">Contact</h6>
                    <p style="font-size:0.85rem; color:#9ca3af; margin-bottom:6px;"><i class="bi bi-telephone"></i> +91 98765 43210</p>
                    <p style="font-size:0.85rem; color:#9ca3af; margin-bottom:6px;"><i class="bi bi-envelope"></i> info@fertilizerpro.com</p>
                    <p style="font-size:0.85rem; color:#9ca3af; margin-bottom:0;"><i class="bi bi-geo-alt"></i> Mumbai, Maharashtra, India</p>
                </div>
            </div>
            <hr style="border-color:rgba(255,255,255,0.1); margin:24px 0 16px;">
            <div class="text-center">
                <p class="mb-0" style="font-size:0.8rem; color:#6b7280;">&copy; <?php echo date('Y'); ?> FertilizerPro. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function() {
        var container = document.querySelector('.hero-bg-animation');
        if (container) {
            for (var i = 0; i < 15; i++) {
                var circle = document.createElement('div');
                circle.classList.add('circle');
                var size = Math.random() * 80 + 20;
                circle.style.width = size + 'px';
                circle.style.height = size + 'px';
                circle.style.left = Math.random() * 100 + '%';
                circle.style.animationDuration = (Math.random() * 15 + 10) + 's';
                circle.style.animationDelay = (Math.random() * 10) + 's';
                container.appendChild(circle);
            }
        }
    })();

    var counters = document.querySelectorAll('.counter-value');
    var counterDone = false;
    function animateCounters() {
        if (counterDone) return;
        counters.forEach(function(el) {
            var rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight) {
                counterDone = true;
                var target = parseInt(el.dataset.target);
                var step = Math.max(1, Math.ceil(target / 60));
                var current = 0;
                var timer = setInterval(function() {
                    current += step;
                    if (current >= target) { current = target; clearInterval(timer); }
                    el.textContent = current;
                }, 30);
            }
        });
    }
    window.addEventListener('scroll', animateCounters);
    animateCounters();

    var fadeEls = document.querySelectorAll('.fade-in');
    function checkFade() {
        fadeEls.forEach(function(el) {
            if (el.getBoundingClientRect().top < window.innerHeight - 60) {
                el.classList.add('visible');
            }
        });
    }
    window.addEventListener('scroll', checkFade);
    checkFade();
    </script>
</body>
</html>
