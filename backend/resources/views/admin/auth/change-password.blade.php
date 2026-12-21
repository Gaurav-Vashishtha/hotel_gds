@extends('admin.layouts.app')
@section('title', 'Account & password')
@section('page_title', 'Account & password')

@section('content')
    <x-admin.page-header title="Account & password" subtitle="Update the e-mail address and password of the account you are signed in with."
        :breadcrumbs="['Account & password' => null]"/>

    <form method="POST" action="{{ route('admin.change-password.update') }}" class="card mt-6 max-w-2xl" novalidate autocomplete="off">
        @csrf
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <span class="label">Login ID</span>
                <p class="input bg-slate-50 font-mono text-slate-600">{{ $userid }}</p>
            </div>
            <x-admin.field name="email" label="E-mail" type="email" :value="$email" :required="!\App\Support\AdminAuth::isSuperAdmin()" span="sm:col-span-2" maxlength="200"/>
            <x-admin.field name="new_password" label="New password" type="password" help="6–30 characters. Leave empty to keep the current password." autocomplete="new-password"/>
            <x-admin.field name="new_password_confirmation" label="Confirm new password" type="password" autocomplete="new-password"/>
            <x-admin.field name="current_password" label="Current password" type="password" required help="Required to save any change." span="sm:col-span-2" autocomplete="current-password"/>
        </div>
        <div class="flex justify-end border-t border-slate-100 px-5 py-3">
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save changes</button>
        </div>
    </form>
@endsection
