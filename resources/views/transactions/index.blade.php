@extends('layouts.app')
@section('title', 'Opérations')
@section('content')
<div class="page-content">
    <div class="page-heading"><div><div class="eyebrow">REVENUS & DÉPENSES</div><h1>Opérations<span class="heading-period">.</span></h1><p>Chaque mouvement compte. Gardez une trace de tout.</p></div></div>
    <section class="panel form-panel"><div class="panel-heading"><div><div class="eyebrow">AJOUT RAPIDE</div><h2>Nouvelle opération</h2></div></div>
        <form method="POST" action="{{ route('transactions.store') }}" class="operation-form">@csrf
            <label>Type<select name="type" id="transaction-type" required><option value="expense" @selected(old('type', 'expense') === 'expense')>Dépense</option><option value="income" @selected(old('type') === 'income')>Revenu</option></select></label>
            <label>Montant (€)<input type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" placeholder="0,00" required></label>
            <label>Date<input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required></label>
            <label>Catégorie<select name="category_id" id="transaction-category"><option value="">Sans catégorie</option>@foreach ($categories as $category)<option value="{{ $category->id }}" data-type="{{ $category->type }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="form-span-two">Libellé / description<input type="text" name="description" value="{{ old('description') }}" maxlength="500" placeholder="Ex. Courses du marché"></label>
            <label>Source du revenu<input type="text" name="source" value="{{ old('source') }}" maxlength="160" placeholder="Ex. Salaire"></label>
            <div class="form-submit"><button class="button button-primary" type="submit">Enregistrer <span>→</span></button></div>
            @if ($errors->any())<div class="form-errors">{{ $errors->first() }}</div>@endif
        </form>
    </section>
    <section class="panel table-panel"><div class="panel-heading"><div><div class="eyebrow">HISTORIQUE</div><h2>Toutes les opérations</h2></div><form method="GET" class="filter-form"><select name="type" aria-label="Filtrer par type" onchange="this.form.submit()"><option value="">Tous les mouvements</option><option value="expense" @selected(request('type') === 'expense')>Dépenses</option><option value="income" @selected(request('type') === 'income')>Revenus</option></select></form></div>
        <div class="table-scroll"><table><thead><tr><th>Opération</th><th>Catégorie</th><th>Date</th><th class="align-right">Montant</th><th></th></tr></thead><tbody>
            @forelse ($transactions as $transaction)<tr><td><strong>{{ $transaction->description ?: ($transaction->source ?: ($transaction->type === 'income' ? 'Revenu' : 'Dépense')) }}</strong><small>{{ $transaction->type === 'income' ? 'Revenu' : 'Dépense' }}</small></td><td>{{ $transaction->category?->name ?? '—' }}</td><td>{{ $transaction->transaction_date->translatedFormat('d M Y') }}</td><td class="align-right amount-cell {{ $transaction->type }}">{{ $transaction->type === 'income' ? '+' : '−' }}{{ number_format((float) $transaction->amount, 2, ',', ' ') }} €</td><td class="align-right"><form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('Supprimer cette opération ?')">@csrf @method('DELETE')<button class="icon-button" type="submit" aria-label="Supprimer">×</button></form></td></tr>
            @empty<tr><td colspan="5" class="table-empty">Aucune opération enregistrée.</td></tr>@endforelse
        </tbody></table></div><div class="pagination-wrap">{{ $transactions->links() }}</div>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('transaction-type');
    const categorySelect = document.getElementById('transaction-category');
    const filterCategories = () => {
        for (const option of categorySelect.options) {
            if (!option.value) continue;
            option.hidden = option.dataset.type !== typeSelect.value;
            option.disabled = option.hidden;
            if (option.selected && option.disabled) categorySelect.value = '';
        }
    };
    typeSelect.addEventListener('change', filterCategories);
    filterCategories();
});
</script>
@endsection