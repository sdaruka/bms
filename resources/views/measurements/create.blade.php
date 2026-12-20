@extends('layouts.main')

@section('title', 'Create Measurement')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Create New Measurement</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('measurements.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">Measurement Name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                value="{{ old('name') }}" required>
                            @error('name')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-warning w-100">Save Measurement</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
