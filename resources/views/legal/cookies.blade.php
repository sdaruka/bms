@extends('layouts.main')
@section('title', 'Cookie Policy')  
@section('meta_description', 'Information about how BoutiqueIQ uses cookies and tracking technologies.')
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
        <h1 class="mb-4">Cookie Policy</h1>
        <p>Last Updated: {{ date('F d, Y') }}</p>
        
        <section class="mt-5">
            <h2>What are Cookies?</h2>
            <p>Cookies are small text files that are used to store small pieces of information. They are stored on your device when the website is loaded on your browser.</p>
        </section>

        <section class="mt-4">
            <h2>How We Use Cookies</h2>
            <p>We use first-party and third-party cookies for several purposes. First-party cookies are mostly necessary for the website to function the right way, and they do not collect any of your personally identifiable data.</p>
        </section>

        <div class="mt-5">
            <a href="{{ route('landing') }}" class="btn btn-outline-warning">Back to Home</a>
        </div>
    </div>
</div>
@endsection
