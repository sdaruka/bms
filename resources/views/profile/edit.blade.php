@extends('layouts.main')
@section('title', 'Edit Profile')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Edit Profile</h2>

            <a href="{{ route('users.index') }}" class="btn btn-warning fw-semibold">
                <i class="fa-solid fa-backward me-1"></i> Back
            </a>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('profile.update', $user) }}" enctype="multipart/form-data"
            class="card shadow-sm p-4">
            @method('PUT') <!-- Use PUT method for updates -->
            @csrf

            <div class="mb-3">

                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                @error('name')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="mb-3">

                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}"
                    placeholder="email">
                @error('email')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="mb-3">

                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                @error('phone')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            @php
                $enumRoles = DB::select("SHOW COLUMNS FROM users WHERE Field = 'role'");
                preg_match('/enum\((.*)\)/', $enumRoles[0]->Type, $matches);
                $roles = collect(explode(',', str_replace(["'", '"'], '', $matches[1])));
            @endphp

            <div class="mb-3">
                <select name="role" class="form-select" id="role">
                    <option value="" disabled>Select role</option>
                    @if (auth()->user()->role == 'admin')
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption }}"
                                {{ old('role', $user->role) === $roleOption ? 'selected' : '' }}>
                                {{ ucfirst($roleOption) }}
                            </option>
                        @endforeach
                    @else
                        @foreach ($roles as $roleOption)
                            @if ($roleOption !== 'admin')
                                <option value="{{ $roleOption }}"
                                    {{ old('role', $user->role) === $roleOption ? 'selected' : '' }}>
                                    {{ ucfirst($roleOption) }}
                                </option>
                            @endif
                        @endforeach
                    @endif
                </select>
                @error('role')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <label for="customer_group_id" class="form-label">Customer Group</label>
                <select class="form-select @error('customer_group_id') is-invalid @enderror" id="customer_group_id"
                    name="customer_group_id">
                    <option value="">-- No Group --</option>
                    @foreach ($customerGroups as $group)
                        <option value="{{ $group->id }}"
                            {{ old('customer_group_id', $user->customer_group_id ?? '') == $group->id ? 'selected' : '' }}>
                            {{ $group->name }}
                        </option>
                    @endforeach
                </select>
                @error('customer_group_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <input type="radio" name="is_active" value="1" {{ $user->is_active ? 'checked' : '' }}>
                <label for="is_active">Active</label>
                <input type="radio" name="is_active" value="0" {{ !$user->is_active ? 'checked' : '' }}>
                <label for="is_inactive">Inactive</label>
            </div>

            @if(auth()->user()->is_super_admin)
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_super_admin" id="is_super_admin" value="1" {{ old('is_super_admin', $user->is_super_admin) ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-danger" for="is_super_admin">
                            <i class="fas fa-crown me-1"></i> Super Admin Status
                        </label>
                    </div>
                    <small class="text-muted">Granting this will allow the user to manage all companies.</small>
                </div>

                <div class="mb-3">
                    <label for="companies" class="form-label fw-bold">Assign Companies</label>
                    <select name="companies[]" id="companies" class="form-select select2" multiple>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" 
                                {{ (is_array(old('companies', $user->companies->pluck('id')->toArray())) && in_array($company->id, old('companies', $user->companies->pluck('id')->toArray()))) ? 'selected' : '' }}>
                                {{ $company->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Select one or more companies this user can access.</small>
                    @error('companies')
                        <br><small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
            @endif

            <div class="mb-3">

                <input type="text" name="address" class="form-control" value="{{ old('address', $user->address) }}">
                @error('address')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">

                <input type="text" name="country" class="form-control" value="{{ old('country', $user->country) }}">
                @error('country')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Country Code (for WhatsApp)</label>
                <input type="text" name="country_code" class="form-control"
                    value="{{ old('country_code', $user->country_code ?? '+91') }}">
                @error('country_code')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            @if(in_array($user->role, ['staff', 'tailor', 'artisan']))
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Duty Check-In Time</label>
                        <input type="time" name="attendance_check_in" class="form-control" value="{{ old('attendance_check_in', $user->attendance_check_in ? \Carbon\Carbon::parse($user->attendance_check_in)->format('H:i') : '') }}">
                        <small class="text-muted small">Leave blank to use company default.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Duty Check-Out Time</label>
                        <input type="time" name="attendance_check_out" class="form-control" value="{{ old('attendance_check_out', $user->attendance_check_out ? \Carbon\Carbon::parse($user->attendance_check_out)->format('H:i') : '') }}">
                        <small class="text-muted small">Leave blank to use company default.</small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Joining Date</label>
                        <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', $user->joining_date ? $user->joining_date->format('Y-m-d') : '') }}">
                        @error('joining_date')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Leaving/Resignation Date</label>
                        <input type="date" name="leaving_date" class="form-control" value="{{ old('leaving_date', $user->leaving_date ? $user->leaving_date->format('Y-m-d') : '') }}">
                        @error('leaving_date')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                </div>
            @endif
            <div class="mb-3">
                <span class="text-warning">Max upload size: 2MB</span>
                <input type="file" name="profile_picture" class="form-control">
                @error('profile_picture')
                    <small class="text-danger">{{ $message }}</small>
                @enderror

                @if ($user->profile_picture)
                    <div class="mt-2">
                        <img src="{{ asset($user->profile_picture) }}" class="rounded" width="80" height="80"
                            alt="Current photo">
                    </div>
                @endif
            </div>
            <hr>
            <h5 class="mb-3">Change Password (optional)</h5>

            <div class="mb-3">

                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
                @error('password')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="mb-3">

                <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm new password">
            </div>


            <button type="submit" class="btn btn-danger">Update Profile</button>
        </form>
    </div>
@endsection
