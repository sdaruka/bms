@extends('layouts.main')
@section('title', 'Terms of Service')
@section('meta_description', 'Read the terms of service that govern your use of BoutiqueIQ.')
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
        <h1 class="mb-4">Terms of Service</h1>
        <p>Last Updated: {{ date('F d, Y') }}</p>
        
        <section class="mt-5">
            <h2>1. Acceptance of Terms</h2>
            <p>By accessing or using BoutiqueIQ, you agree to be bound by these Terms of Service and all applicable laws and regulations. If you do not agree with any of these terms, you are prohibited from using or accessing this site.</p>
        </section>

        <section class="mt-4">
            <h2>2. Use License</h2>
            <p>Permission is granted to temporarily use BoutiqueIQ for personal or commercial business management. This is the grant of a license, not a transfer of title, and under this license you may not:</p>
            <ul>
                <li>Modify or copy the materials;</li>
                <li>Use the materials for any commercial purpose other than your own business operations;</li>
                <li>Attempt to decompile or reverse engineer any software contained on BoutiqueIQ's website;</li>
                <li>Remove any copyright or other proprietary notations from the materials; or</li>
                <li>Transfer the materials to another person or "mirror" the materials on any other server.</li>
            </ul>
        </section>

        <section class="mt-4">
            <h2>3. Subscription & Payments</h2>
            <p>BoutiqueIQ offers subscription-based access. By subscribing, you agree to pay the fees associated with your chosen plan. Payments are non-refundable except as required by law. We reserve the right to change our pricing at any time with prior notice.</p>
        </section>

        <section class="mt-4">
            <h2>4. Disclaimer</h2>
            <p>The materials on BoutiqueIQ are provided on an 'as is' basis. BoutiqueIQ makes no warranties, expressed or implied, and hereby disclaims and negates all other warranties including, without limitation, implied warranties or conditions of merchantability, fitness for a particular purpose, or non-infringement of intellectual property or other violation of rights.</p>
        </section>

        <section class="mt-4">
            <h2>5. Limitations</h2>
            <p>In no event shall BoutiqueIQ or its suppliers be liable for any damages (including, without limitation, damages for loss of data or profit, or due to business interruption) arising out of the use or inability to use the materials on BoutiqueIQ's website.</p>
        </section>

        <div class="mt-5">
            <a href="{{ route('landing') }}" class="btn btn-outline-warning">Back to Home</a>
        </div>
    </div>
</div>
@endsection
