@extends('layouts.app')
@section('title', 'Catégories')
@section('content')
<div class="page-content">
    <div class="page-heading"><div><div class="eyebrow">VOTRE ORGANISATION</div><h1>Catégories<span class="heading-period">.</span></h1><p>Créez vos propres repères pour classer les opérations.</p></div></div>
    <section class="panel form-panel">
        <div class="panel-heading"><div><div class="eyebrow">NOUVELLE CATÉGORIE</div><h2>Ajouter un repère</h2></div></div>
        <form method="POST" action="{{ route('categories.store') }}" class="operation-form category-form">@csrf
            <label>Nom<input type="text" name="name" value="{{ old('name') }}" maxlength="80" placeholder="Ex. Animaux, voyages…" required></label>
            <label>Type<select name="type" required><option value="expense" @selected(old('type', 'expense') === 'expense')>Dépense</option><option value="income" @selected(old('type') === 'income')>Revenu</option></select></label>
            <label class="form-span-two">Description <span class="optional-label">facultatif</span><input type="text" name="description" value="{{ old('description') }}" maxlength="200" placeholder="À quoi sert cette catégorie ?"></label>
            <div class="form-submit"><button class="button button-primary" type="submit">Ajouter <span>→</span></button></div>
            @if ($errors->any())<div class="form-errors">{{ $errors->first() }}</div>@endif
        </form>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading"><div><div class="eyebrow">VOS REPÈRES</div><h2>{{ $categories->count() }} {{ \Illuminate\Support\Str::plural('catégorie', $categories->count()) }}</h2></div></div>
        <div class="category-list">
            @forelse ($categories as $category)
                <div class="managed-category"><span class="category-dot dot-{{ $loop->index % 6 }}"></span><div class="managed-category-copy"><strong>{{ $category->name }}</strong>@if ($category->description)<small>{{ $category->description }}</small>@endif</div><span class="category-type {{ $category->type }}">{{ $category->type === 'income' ? 'Revenu' : 'Dépense' }}</span><span class="category-usage">{{ $category->transactions_count }} opération{{ $category->transactions_count === 1 ? '' : 's' }}</span><form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Supprimer cette catégorie ? Les opérations resteront enregistrées sans catégorie.')">@csrf @method('DELETE')<button class="icon-button" type="submit" aria-label="Supprimer {{ $category->name }}">×</button></form></div>
            @empty
                <div class="empty-state">Aucune catégorie pour le moment. Ajoutez votre premier repère ci-dessus.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection