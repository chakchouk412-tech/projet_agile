@extends('layouts.app')
@section('title', 'Connexion')
@section('content')
<section class="auth-panel"><div class="eyebrow">VOTRE ESPACE FINANCIER</div><h1>Ravi de vous<br>retrouver.</h1><p class="muted">Reprenez le fil de vos finances.</p>
    <form method="POST" action="{{ route('login.store') }}" class="form-stack">@csrf
        <label>Adresse e-mail<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label>Mot de passe<input type="password" name="password" autocomplete="current-password" required>@error('password')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label class="check-label"><input type="checkbox" name="remember"> Rester connecté</label>
        <button class="button button-primary button-wide" type="submit">Se connecter <span>→</span></button>
    </form><p class="auth-switch">Nouveau ici ? <a href="{{ route('register') }}">Créer un compte</a></p>
</section>
@endsection