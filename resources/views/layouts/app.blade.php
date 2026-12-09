<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tableau de bord') · Clair</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/categories.css') }}">
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
    @vite('resources/css/app.css')
</head>
<body>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">c</span><span>clair<span class="brand-dot">.</span></span></a>
        <div class="side-label">ESPACE PERSONNEL</div>
        <nav class="main-nav" aria-label="Navigation principale">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-symbol">◫</span> Vue d’ensemble</a>
            <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}"><span class="nav-symbol">↕</span> Opérations</a>
            <a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}"><span class="nav-symbol">＋</span> Catégories</a>
            <a class="nav-link {{ request()->routeIs('budgets.*') ? 'active' : '' }}" href="{{ route('budgets.index') }}"><span class="nav-symbol">▤</span> Budgets</a>
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><span class="nav-symbol">▥</span> Rapports</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="profile-chip"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span class="profile-name">{{ auth()->user()->name }}</span></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Déconnexion <span>↗</span></button></form>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar"><span>{{ now()->translatedFormat('l j F Y') }}</span><span class="topbar-note">Vos finances, en clair <i></i></span></header>
        @if (session('status'))<div class="flash-message">{{ session('status') }}</div>@endif
        @yield('content')
    </main>
</div>
@else
<main class="auth-shell">
    <a class="brand auth-brand" href="{{ route('login') }}"><span class="brand-mark">c</span><span>clair<span class="brand-dot">.</span></span></a>
    @yield('content')
</main>
@endauth
</body>
</html>