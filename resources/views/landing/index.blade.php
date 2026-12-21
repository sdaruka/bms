@extends('layouts.main')
@section('title', 'Smart Tailoring Workflows')
@section('meta_description', 'Streamline your tailoring business with BoutiqueIQ. Manage orders, customers, measurements, and finances easily.')
@section('meta_keywords', 'tailor management software, tailoring business, boutique software, tailor shop system, order management')
@section('content')
<!-------------------------------
    BoutiqueIQ Landing Page
    Dark Luxury | Bootstrap 5
-------------------------------->

<!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"> -->
<link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

<style>
    body{
        background: #0e0e0e !important; color:#fff; font-family: "Inter", sans-serif; margin:0; padding:0;
    }
    .text-gold{color:#c19d53 !important;}
    .btn-gold{background:#c19d53;color:#0e0e0e !important;border:none;}
    .btn-gold:hover{background:#a78644;color:#fff !important;}
    .gradient-line{
        height:4px;background:linear-gradient(90deg,#c19d53,transparent);
        width:120px;margin-bottom:20px;border-radius:4px;
    }
    .pricing-card{background:#111 !important;border:1px solid #1f1f1f;color:#fff !important;}
    .pricing-card:hover{transform:translateY(-5px);transition:.3s;border-color:#c19d53;}
    .pricing-card ul { background: transparent !important; padding-left: 0; }
    .pricing-card ul li{color:#fff !important; background: transparent !important;}
    .badge-coming-soon{
        background: rgba(193, 157, 83, 0.16);
        color: #c19d53;
        border: 1px solid rgba(193, 157, 83, 0.55);
        font-size: 0.72rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        font-weight: 600;
    }
    .whatsapp-btn{
        position:fixed;right:20px;bottom:20px;background:#25d366!important;
        color:#fff;border-radius:50px;padding:12px 18px;z-index:999;
        display:flex;gap:6px;align-items:center;font-weight:600;
    }
    
    .bg-black{background: #000 !important;}
    @media (min-width: 992px) {
        .navbar-collapse {
            display: flex !important;
            visibility: visible !important;
        }
    }
    /* Fix conflict between Tailwind 4 and Bootstrap collapse */
    .collapse.show, .collapsing {
        visibility: visible !important;
    }
    /* Fix form floating labels on focus */
    .form-floating > label {
        color: #6c757d !important;
    }
    .form-floating > .form-control:focus ~ label,
    .form-floating > .form-control:not(:placeholder-shown) ~ label {
        color: #6c757d !important;
    }
</style>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-black border-bottom border-dark" style="position:relative; z-index:999;">
    <div class="container-fluid px-lg-5 px-3">
        <a class="navbar-brand d-flex align-items-center gap-3" href="#">
            <img src="{{ asset('images/logo.png') }}" width="55" >
            <span class="fw-bold fs-4 text-gold">BoutiqueIQ</span>
        </a>

        <button class="navbar-toggler"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#navMenu"
        aria-expanded="false"
        aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
</button>


        <div class="collapse navbar-collapse text-center" id="navMenu">
        <a href="{{ route('login') }}" class="btn btn-gold ms-lg-4 mt-3 mt-lg-0">Login</a>    
        <ul class="navbar-nav ms-auto">
                <li class="nav-item mx-2"><a href="#features" class="nav-link text-white">Features</a></li>
                <li class="nav-item mx-2"><a href="#pricing" class="nav-link text-white">Pricing</a></li>
                <li class="nav-item mx-2"><a href="#faq" class="nav-link text-white">FAQ</a></li>
            </ul>
            <a href="{{ route('register.business') }}" class="btn btn-gold ms-lg-4 mt-3 mt-lg-0">Start Free Trial</a>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="py-5 text-center" style="background:url('{{ asset('images/landing/background.png') }}') center/cover no-repeat;background-blend-mode:overlay;background-color:rgba(0,0,0,.65);">
    <div class="container py-5" data-aos="fade-up">
        <div class="gradient-line mx-auto"></div>
        <h1 class="display-4 fw-bold text-gold">Grow Your Boutique With Confidence</h1>
        <p class="lead mx-auto mt-3" style="max-width:650px;">
            BoutiqueIQ empowers fashion designers, tailoring boutiques & couture studios to manage orders,
            measurements, staff, billing & deliveries — effortlessly.
        </p>
        <div class="mt-4">
            <a href="{{ route('register.business') }}" class="btn btn-gold btn-lg fw-bold px-4">Start 14-Day Free Trial</a>
        </div>
    </div>
</section>

<!-- FEATURES -->
<section id="features" class="py-5 bg-black">
    <div class="container">
        <h2 class="text-center fw-bold text-gold" data-aos="fade-up">What You Can Manage</h2>
        <p class="text-center mb-5">Everything your boutique needs — in one system.</p>

        <div class="row g-4">
            @foreach([
                ['🧵','Order Workflow & Stitching Status'],
                ['📐','Customer Measurements Digitally Saved Forever'],
                ['💸','Billing, GST Invoices & Payment Tracking'],
                ['👗','Stock, Fabrics, Accessories & Material Inventory'],
                ['🧍‍♂️','Tailor Assignments & Salary/Commission Insights'],
                ['📲','WhatsApp Delivery & Update Notifications'],
            ] as $f)
            <div class="col-lg-4 col-md-6">
                <div class="p-4 rounded-4 text-center pricing-card h-100" data-aos="fade-up">
                    <div class="fs-1">{{ $f[0] }}</div>
                    <h5 class="fw-bold mt-3">{{ $f[1] }}</h5>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-5 pt-3">
            <div class="text-center mb-4" data-aos="fade-up">
                <span class="badge rounded-pill badge-coming-soon px-3 py-2 mb-2">Coming Soon</span>
                <h3 class="fw-bold text-gold mb-1">Next-Gen AI Tailoring Tools</h3>
                <p class="text-light opacity-75 mb-0">Intelligent automation currently in development for upcoming releases.</p>
            </div>

            <div class="row g-4">
                @foreach([
                    ['📸', 'AI Photo Body Measurements', 'Extract accurate measurements directly from customer photos.'],
                    ['🤖', 'AI / ML Pose & Fit Detection', 'Automated keypoint & posture analysis for precision tailoring.'],
                    ['✨', 'AI Style & Smart Insights', 'Intelligent fit suggestions and automated workflow assistance.'],
                ] as $ai)
                <div class="col-lg-4 col-md-6">
                    <div class="p-4 rounded-4 text-center pricing-card h-100 d-flex flex-column justify-content-between" data-aos="fade-up">
                        <div>
                            <div class="d-flex justify-content-end mb-2">
                                <span class="badge rounded-pill badge-coming-soon px-2 py-1">Coming Soon</span>
                            </div>
                            <div class="fs-1">{{ $ai[0] }}</div>
                            <h5 class="fw-bold mt-3 text-white">{{ $ai[1] }}</h5>
                            <p class="text-light opacity-75 small mb-0 mt-2">{{ $ai[2] }}</p>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="py-5">
    <div class="container text-center">
        <h2 class="text-gold fw-bold" data-aos="fade-up">How BoutiqueIQ Works</h2>
        <div class="row mt-5 g-4">
            <div class="col-md-4" data-aos="fade-up">
                <h1 class="text-gold">01</h1>
                <h5>Sign Up & Add Your Boutique</h5>
            </div>
            <div class="col-md-4" data-aos="fade-up">
                <h1 class="text-gold">02</h1>
                <h5>Add Orders, Measurements, Tailors</h5>
            </div>
            <div class="col-md-4" data-aos="fade-up">
                <h1 class="text-gold">03</h1>
                <h5>Track → Deliver → Get Paid</h5>
            </div>
        </div>
    </div>
</section>

<!-- PRICING -->
<section id="pricing" class="py-5 bg-black">
    <div class="container">
        <h2 class="text-center fw-bold text-gold" data-aos="fade-up">Pricing Plans</h2>
        <p class="text-center mb-5 text-light">Choose what fits your business stage.</p>

        <div class="row g-4">
            @forelse($plans as $plan)
            <div class="col-lg-3 col-md-6">
                <div class="p-4 rounded-4 pricing-card h-100 d-flex flex-column" data-aos="fade-up">
                    <h4 class="fw-bold text-gold">{{ $plan->name }}</h4>
                    <div class="fs-3 fw-bold mt-2">
                        @if($plan->discount_percent > 0)
                            <span class="text-decoration-line-through text-light opacity-50 fs-6">₹{{ number_format($plan->base_price, 0) }}</span>
                            ₹{{ number_format($plan->final_price, 0) }}
                        @else
                            ₹{{ number_format($plan->final_price, 0) }}
                        @endif
                        <span class="fs-6 text-light opacity-75 fw-normal">/ {{ $plan->billing_cycle == 'trial' ? 'one-time' : $plan->billing_cycle }}</span>
                    </div>
                    
                    <ul class="list-unstyled mt-4 mb-4 flex-grow-1">
                        @if(is_array($plan->features) && count($plan->features) > 0)
                            @foreach($plan->features as $key => $value)
                                @php
                                    $isActiveFlag = ($value === true || $value === 1 || $value === '1');
                                    $label = null;
                                    if ($key === 'order_limit') {
                                        $label = ($value ?? 'Unlimited') . ' Orders';
                                    } elseif ($isActiveFlag) {
                                        $label = $key === 'ai_measurement'
                                            ? 'AI Measurements'
                                            : ucwords(str_replace('_', ' ', (string) $key));
                                    } elseif (is_string($value) && trim($value) !== '') {
                                        $label = $value;
                                    }
                                    $isAiFeature = $label && (
                                        str_starts_with(strtolower((string) $key), 'ai_')
                                        || preg_match('/\b(ai|ml|artificial intelligence)\b/i', $label)
                                    );
                                @endphp
                                @if($label)
                                    <li class="mb-2 d-flex align-items-center flex-wrap gap-1">
                                        @if($isAiFeature)
                                            <i class="fa-solid fa-wand-magic-sparkles text-gold me-1"></i>
                                            <span class="text-white-50">{{ $label }}</span>
                                            <span class="badge rounded-pill badge-coming-soon ms-1">Coming Soon</span>
                                        @else
                                            <i class="fa-solid fa-check text-gold me-2"></i>
                                            <span class="text-white">{{ $label }}</span>
                                        @endif
                                    </li>
                                @endif
                            @endforeach
                        @else
                            <li class="mb-2 text-muted small">Standard features included</li>
                        @endif
                    </ul>
                    
                    <hr class="border-secondary">
                    <a href="{{ route('register.business', ['plan' => $plan->id]) }}" class="btn btn-gold w-100 mt-3">Choose Plan</a>
                </div>
            </div>
            @empty
            <div class="col-12 text-center text-light">
                <p>No pricing plans available at the moment.</p>
            </div>
            @endforelse
        </div>
        <p class="text-center mt-4 fst-italic text-light">Quarterly: 25% OFF • Yearly: 50% OFF</p>
    </div>
</section>

<!-- FAQ -->
<section id="faq" class="py-5">
    <div class="container">
        <h2 class="text-center text-gold fw-bold mb-4">Frequently Asked Questions</h2>
        <div class="accordion" id="accordionFaq">
            @foreach([
                ['Can I cancel anytime?','Yes, you can cancel anytime. No lock-in.'],
                ['Is my data secure?','Yes, data is encrypted & backed up regularly.'],
                ['Do I need to install software?','No — run it on mobile, tablet, or PC.'],
                ['Will I get customer support?','WhatsApp & email support included.']
            ] as $i => $q)
            <div class="accordion-item bg-black border-dark text-white">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed bg-black text-white"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#faq{{ $i }}"
        aria-expanded="false"
        aria-controls="faq{{ $i }}">
                        {{ $q[0] }}
                    </button>
                </h2>
                <div id="faq{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#accordionFaq">
                    <div class="accordion-body">{{ $q[1] }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- CONTACT FORM -->
<section id="contact" class="py-5 bg-dark">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card bg-black border-gold shadow-lg" data-aos="fade-up">
                    <div class="card-body p-5">
                        <h2 class="text-center text-gold fw-bold mb-4">Get in Touch</h2>
                        <p class="text-center text-light mb-5">Have questions? We'd love to hear from you.</p>

                        @if(session('success'))
                            <div class="alert alert-success bg-success text-white border-0 mb-4">
                                {{ session('success') }}
                            </div>
                        @endif

                        <form action="{{ route('contact.submit') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control bg-dark text-white border-secondary" id="name" name="name" placeholder="Your Name" required>
                                        <label for="name" class="text-light">Your Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="email" class="form-control bg-dark text-white border-secondary" id="email" name="email" placeholder="Your Email" required>
                                        <label for="email" class="text-light">Your Email</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating">
                                        <textarea class="form-control bg-dark text-white border-secondary" placeholder="Leave a message here" id="message" name="message" style="height: 150px" required></textarea>
                                        <label for="message" class="text-light">Message</label>
                                    </div>
                                </div>
                                <div class="col-12 text-center mt-4">
                                    <button class="btn btn-gold btn-lg px-5" type="submit">Send Message</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="bg-black pt-5 pb-4 border-top border-dark mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <a class="navbar-brand d-flex align-items-center gap-3 mb-3" href="#">
                    <img src="{{ asset('images/logo.png') }}" width="45" >
                    <span class="fw-bold fs-4 text-gold">BoutiqueIQ</span>
                </a>
                <p class="text-light" style="max-width: 300px;">
                    Empowering fashion boutiques with smart management tools for orders, measurements, and billing.
                </p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="text-gold fs-5"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" class="text-gold fs-5"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="text-gold fs-5"><i class="fa-brands fa-twitter"></i></a>
                </div>
                
                <div class="mt-4 pt-3 border-top border-dark" style="max-width: 300px;">
                    <p class="text-light small mb-2">Share BoutiqueIQ:</p>
                    <div class="d-flex gap-3">
                        <a href="https://api.whatsapp.com/send?text={{ urlencode('Streamline your tailoring business with BoutiqueIQ. Manage orders, customers, and finances easily: ' . url('/')) }}" target="_blank" class="text-success fs-5 hover-gold" title="Share on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url('/')) }}" target="_blank" class="text-primary fs-5 hover-gold" title="Share on Facebook"><i class="fa-brands fa-facebook"></i></a>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(url('/')) }}&text={{ urlencode('Check out BoutiqueIQ - The ultimate software for tailors and boutiques!') }}" target="_blank" class="text-info fs-5 hover-gold" title="Share on Twitter/X"><i class="fa-brands fa-twitter"></i></a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url('/')) }}" target="_blank" class="text-primary fs-5 hover-gold" title="Share on LinkedIn"><i class="fa-brands fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6">
                <h5 class="fw-bold text-white mb-4">Quick Links</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#features" class="text-light text-decoration-none hover-gold">Features</a></li>
                    <li class="mb-2"><a href="#pricing" class="text-light text-decoration-none hover-gold">Pricing</a></li>
                    <li class="mb-2"><a href="#faq" class="text-light text-decoration-none hover-gold">FAQ</a></li>
                    <li class="mb-2"><a href="{{ route('contact') }}" class="text-light text-decoration-none hover-gold">Contact Us</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5 class="fw-bold text-white mb-4">Legal</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="{{ route('privacy') }}" class="text-light text-decoration-none hover-gold">Privacy Policy</a></li>
                    <li class="mb-2"><a href="{{ route('terms') }}" class="text-light text-decoration-none hover-gold">Terms of Service</a></li>
                    <li class="mb-2"><a href="{{ route('legal') }}" class="text-light text-decoration-none hover-gold">Legal Notice</a></li>
                    <li class="mb-2"><a href="{{ route('cookies') }}" class="text-light text-decoration-none hover-gold">Cookie Policy</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5 class="fw-bold text-white mb-4">Contact</h5>
                <p class="text-light mb-2">
                    <i class="fa-solid fa-location-dot text-gold me-2"></i>
                    WZ 1164, RANI BAGH, DELHI 110034
                </p>
                <p class="text-secondary mb-2">
                    <i class="fa-solid fa-envelope text-gold me-2"></i>
                    support@boutiqueiq.com
                </p>
                <p class="text-light">
                    <i class="fa-solid fa-phone text-gold me-2"></i>
                    +91 9717587083
                </p>
            </div>
        </div>
        <hr class="border-dark my-4">
        <div class="text-center text-light small">
            © {{ date('Y') }} BoutiqueIQ — Powered by Bhumi's. All rights reserved.
        </div>
    </div>
</footer>

<style>
    .hover-gold:hover { color: #c19d53 !important; transition: 0.3s; }
</style>

<!-- WHATSAPP FLOAT -->
<a href="https://wa.me/919717587083?text=Hi%20I%20want%20to%20know%20about%20BoutiqueIQ" class="whatsapp-btn shadow">
    <i class="bi bi-whatsapp"></i> Chat Support
</a>


<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        AOS.init();
    });
</script>

@endsection
