@extends('layouts.app')
@section('title', 'Budgets')
@section('content')
<div class="page-content">
    <div class="page-heading"><div><div class="eyebrow">ANTICIPER, SANS SE RESTREINDRE</div><h1>Budgets<span class="heading-period">.</span></h1><p>Donnez un cap à vos dépenses pour le mois.</p></div></div>
    <section class="panel budget-panel"><div class="panel-heading"><div><div class="eyebrow">PLAN MENSUEL</div><h2>Répartition par catégorie</h2></div><form class="period-form" method="GET"><select name="month" aria-label="Mois">@for ($month = 1; $month <= 12; $month++)<option value="{{ $month }}" @selected($budget->month === $month)>{{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}</option>@endfor</select><input name="year" type="number" min="2000" max="2100" value="{{ $budget->year }}" aria-label="Année"><button class="button button-light" type="submit">Afficher</button></form></div>
        <form method="POST" action="{{ route('budgets.update') }}" class="budget-form">@csrf @method('PUT')<input type="hidden" name="month" value="{{ $budget->month }}"><input type="hidden" name="year" value="{{ $budget->year }}">
            <div class="budget-intro"><span>Montant prévu par catégorie</span><span>Objectif d’épargne</span></div>
            @foreach ($categories as $category)
                @php($line = $budget->lines->firstWhere('category_id', $category->id))
                <label class="budget-line"><span class="category-dot dot-{{ $loop->index % 6 }}"></span><span class="budget-category">{{ $category->name }}</span><span class="currency-input"><input type="number" name="planned[{{ $category->id }}]" value="{{ old('planned.'.$category->id, $line?->planned_amount) }}" min="0" step="0.01" placeholder="0,00"><span>€</span></span></label>
            @endforeach
            <label class="savings-target"><span><strong>Objectif d’épargne</strong><small>Montant à mettre de côté ce mois-ci</small></span><span class="currency-input"><input type="number" name="savings_target" value="{{ old('savings_target', $budget->savings_target) }}" min="0" step="0.01" required><span>€</span></span></label>
            @if ($errors->any())<div class="form-errors">{{ $errors->first() }}</div>@endif
            <div class="budget-actions"><span>Les catégories non renseignées restent sans plafond.</span><button class="button button-primary" type="submit">Enregistrer le budget <span>→</span></button></div>
        </form>
    </section>
</div>
@endsection