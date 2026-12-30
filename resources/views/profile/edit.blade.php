@extends($layout)
@section('title', 'Profile & Password')
@section('header', 'Profile & Security')
@section('content')
<div class="mx-auto max-w-3xl py-6 px-4 sm:px-0 grid gap-6 md:grid-cols-2">
    <div class="card p-6">
        <h2 class="text-base font-bold text-[#181D23] mb-4">Account Details</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="form-label">Full Name</label>
                <input name="name" value="{{ old('name', $user->name) }}" required class="form-input">
            </div>
            <div>
                <label class="form-label">Email</label>
                <input value="{{ $user->email }}" disabled class="form-input">
            </div>
            <div>
                <label class="form-label">Phone</label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Role</label>
                <input value="{{ $user->role?->name ?? 'User' }}" disabled class="form-input">
            </div>
            <button type="submit" class="btn-primary">Save Profile</button>
        </form>
    </div>
    <div class="card p-6">
        <h2 class="text-base font-bold text-[#181D23] mb-4">Change Password</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="form-label">Current Password</label>
                <input name="current_password" type="password" required class="form-input">
            </div>
            <div>
                <label class="form-label">New Password</label>
                <input name="password" type="password" required class="form-input">
            </div>
            <div>
                <label class="form-label">Confirm New Password</label>
                <input name="password_confirmation" type="password" required class="form-input">
            </div>
            <button type="submit" class="btn-accent">Update Password</button>
        </form>
    </div>
</div>
@endsection
