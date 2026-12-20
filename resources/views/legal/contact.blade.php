@extends('layouts.main')
@section('title', 'Contact Us')
@section('meta_description', 'Get in touch with the BoutiqueIQ support team. We are here to help with your tailoring business needs.')
@section('content')
<style>
    body { background: #0e0e0e !important; color: #fff; font-family: "Inter", sans-serif; }
    .text-gold { color: #c19d53 !important; }
    .bg-black { background: #000 !important; }
    .legal-container { max-width: 800px; margin: 100px auto; padding: 40px; background: #111; border: 1px solid #1f1f1f; border-radius: 12px; }
    h1, h2, h3 { color: #c19d53; font-weight: bold; }
    p, li { line-height: 1.8; color: #ccc; }
    .contact-info i { color: #c19d53; margin-right: 10px; }
</style>

<div class="container">
    <div class="legal-container shadow-lg" data-aos="fade-up">
        <h1 class="mb-4">Contact Us</h1>
        <p>Have questions or need support? We're here to help.</p>
        
        <div class="row mt-5">
            <div class="col-md-6">
                <div class="contact-info mb-4">
                    <h3><i class="fa-solid fa-location-dot"></i> Address</h3>
                    <p>WZ 1164, RANI BAGH,<br>DELHI 110034</p>
                </div>
                <div class="contact-info mb-4">
                    <h3><i class="fa-solid fa-envelope"></i> Email</h3>
                    <p>support@boutiqueiq.com</p>
                </div>
                <div class="contact-info mb-4">
                    <h3><i class="fa-brands fa-whatsapp"></i> WhatsApp</h3>
                    <p>+91 9717587083</p>
                </div>
            </div>
            <div class="col-md-6">
                <form>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control bg-dark text-white border-secondary" rows="4"></textarea>
                    </div>
                    <button type="submit" class="btn btn-gold w-100">Send Message</button>
                </form>
            </div>
        </div>

        <div class="mt-5">
            <a href="{{ route('landing') }}" class="btn btn-outline-warning">Back to Home</a>
        </div>
    </div>
</div>
@endsection
