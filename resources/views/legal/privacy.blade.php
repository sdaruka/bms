@extends('layouts.main')
    
@section('title', 'Privacy Policy')
@section('meta_description', 'Learn how BoutiqueIQ collects, uses, and protects your personal and business data.')
@section('content')
<style>
    body { background: #0e0e0e !important; color: #fff; font-family: "Inter", sans-serif; }
    .text-gold { color: #c19d53 !important; }
    .bg-black { background: #000 !important; }
    .legal-container { max-width: 800px; margin: 100px auto; padding: 40px; background: #111; border: 1px solid #1f1f1f; border-radius: 12px; }
    h1, h2, h3 { color: #c19d53; font-weight: bold; }
    p, li { line-height: 1.8; color: #ccc; }
</style>

<div class="container">
    <div class="legal-container shadow-lg" data-aos="fade-up">
        <h1 class="mb-4">Privacy Policy</h1>
        <p>Last Updated: {{ date('F d, Y') }}</p>
        
        <section class="mt-5">
            <h2>1. Information We Collect</h2>
            <p>At BoutiqueIQ, we collect information to provide better services to our users. This includes:</p>
            <ul>
                <li><strong>Personal Information:</strong> Name, email address, phone number, and business details provided during registration.</li>
                <li><strong>Usage Data:</strong> Information about how you use our services, such as access times, pages viewed, and device information.</li>
                <li><strong>Customer Data:</strong> Data you input about your customers (measurements, orders) is stored securely and is your property.</li>
            </ul>
        </section>

        <section class="mt-4">
            <h2>2. How We Use Information</h2>
            <p>We use the information we collect to:</p>
            <ul>
                <li>Provide, maintain, and improve our services.</li>
                <li>Process transactions and send related information, including confirmations and invoices.</li>
                <li>Send you technical notices, updates, security alerts, and support messages.</li>
                <li>Respond to your comments, questions, and requests.</li>
            </ul>
        </section>

        <section class="mt-4">
            <h2>3. Data Security</h2>
            <p>We implement a variety of security measures to maintain the safety of your personal information. Your data is encrypted in transit and at rest. We use secure servers and firewalls to protect against unauthorized access.</p>
        </section>

        <section class="mt-4">
            <h2>4. Information Sharing</h2>
            <p>We do not share personal information with companies, organizations, or individuals outside of BoutiqueIQ unless one of the following circumstances applies:</p>
            <ul>
                <li><strong>With your consent:</strong> We will share personal information with companies, organizations, or individuals outside of BoutiqueIQ when we have your consent to do so.</li>
                <li><strong>For legal reasons:</strong> We will share personal information with companies, organizations, or individuals outside of BoutiqueIQ if we have a good-faith belief that access, use, preservation, or disclosure of the information is reasonably necessary to meet any applicable law, regulation, legal process, or enforceable governmental request.</li>
            </ul>
        </section>

        <div class="mt-5">
            <a href="{{ route('landing') }}" class="btn btn-outline-warning">Back to Home</a>
        </div>
    </div>
</div>
@endsection
