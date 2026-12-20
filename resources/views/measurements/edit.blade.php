@extends('layouts.main')

@section('title', 'Edit Measurement')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Edit Measurement</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('measurements.update', $measurement->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="name" class="form-label">Measurement Name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                value="{{ old('name', $measurement->name) }}" required>
                            @error('name')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-warning w-100">Update Measurement</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
