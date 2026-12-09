@extends('layouts.app')
@section('title', 'Créer un compte')
@section('content')
<section class="auth-panel"><div class="eyebrow">UN BON DÉPART</div><h1>Vos comptes.<br>Votre clarté.</h1><p class="muted">Créez un espace privé pour suivre votre argent.</p>
    <form method="POST" action="{{ route('register.store') }}" class="form-stack">@csrf
        <label>Nom<input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required>@error('name')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label>Adresse e-mail<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label>Mot de passe<input type="password" name="password" autocomplete="new-password" required>@error('password')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label>Confirmer le mot de passe<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <button class="button button-primary button-wide" type="submit">Créer mon espace <span>→</span></button>
    </form><p class="auth-switch">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
</section>
@endsection