@extends('layouts.main')
@section('title', 'Legal Notice')
@section('meta_description', 'Legal notices, corporate information, and intellectual property statements for BoutiqueIQ.')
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
        <h1 class="mb-4">Legal Notice</h1>
        
        <section class="mt-5">
            <h2>Company Information</h2>
            <p><strong>BoutiqueIQ</strong></p>
            <p>Address: WZ 1164, RANI BAGH, DELHI 110034</p>
            <p>Email: support@boutiqueiq.com</p>
        </section>

        <section class="mt-4">
            <h2>Intellectual Property</h2>
            <p>All content, trademarks, and data on this website, including software, databases, text, graphics, icons, and hyperlinks are the property of or licensed to BoutiqueIQ.</p>
        </section>

        <div class="mt-5">
            <a href="{{ route('landing') }}" class="btn btn-outline-warning">Back to Home</a>
        </div>
    </div>
</div>
@endsection
