@extends('layouts.app')

@section('title', 'Perfil')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div class="rounded-2xl bg-white p-6 shadow">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-2xl border border-red-200 bg-white p-6 shadow">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
@endsection
