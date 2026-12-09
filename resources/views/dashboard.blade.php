@extends('layouts.app')
@section('title', 'Vue d’ensemble')
@section('content')
<div class="page-content">
    <div class="page-heading"><div><div class="eyebrow">VOTRE MOIS EN UN COUP D’ŒIL</div><h1>Bonjour {{ explode(' ', auth()->user()->name)[0] }}<span class="heading-period">.</span></h1><p>Une vue simple de ce qui entre et de ce qui sort.</p></div><a class="button button-dark" href="{{ route('transactions.index') }}">+ Nouvelle opération</a></div>
    <section class="summary-grid" aria-label="Résumé du mois">
        <article class="summary-card summary-income"><div class="summary-label"><span class="summary-icon">↗</span> Revenus du mois</div><div class="summary-value">{{ number_format($income, 2, ',', ' ') }} <small>€</small></div><div class="summary-foot">Depuis le 1<sup>er</sup> {{ now()->translatedFormat('F') }}</div></article>
        <article class="summary-card summary-expense"><div class="summary-label"><span class="summary-icon">↘</span> Dépenses du mois</div><div class="summary-value">{{ number_format($expenses, 2, ',', ' ') }} <small>€</small></div><div class="summary-foot">{{ $income > 0 ? number_format($expenses / $income * 100, 0) : 0 }} % de vos revenus</div></article>
        <article class="summary-card summary-balance"><div class="summary-label"><span class="summary-icon">＝</span> Épargne réelle</div><div class="summary-value">{{ number_format($income - $expenses, 2, ',', ' ') }} <small>€</small></div><div class="summary-foot">Objectif : {{ number_format((float) $budget->savings_target, 2, ',', ' ') }} €</div></article>
    </section>
    <section class="panel mt-4 p-5 shadow-sm sm:p-6" aria-labelledby="weekly-flow-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><div class="eyebrow">DU LUNDI AUJOURD’HUI</div><h2 id="weekly-flow-title" class="mt-1 font-display text-2xl font-medium text-[#1d302d]">Le rythme de la semaine</h2></div>
            <div class="flex gap-4 text-xs font-medium text-[#75817d]"><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-sm bg-emerald-700"></i> Revenus</span><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-sm bg-rose-300"></i> Dépenses</span></div>
        </div>
        <div class="mt-7 grid h-40 grid-cols-7 gap-2 border-b border-[#e7eae3] pb-3 sm:gap-4">
            @foreach ($weeklyFlow as $day)
                <div class="flex min-w-0 flex-col items-center justify-end gap-2">
                    <div class="flex h-28 w-full items-end justify-center gap-1" aria-label="{{ $day['label'] }} : {{ number_format($day['income'], 2, ',', ' ') }} euros de revenus, {{ number_format($day['expenses'], 2, ',', ' ') }} euros de dépenses">
                        <span class="w-3 max-w-[40%] rounded-t bg-emerald-700 transition-all duration-300" style="height: {{ $day['income_height'] }}%" title="Revenus : {{ number_format($day['income'], 2, ',', ' ') }} €"></span>
                        <span class="w-3 max-w-[40%] rounded-t bg-rose-300 transition-all duration-300" style="height: {{ $day['expense_height'] }}%" title="Dépenses : {{ number_format($day['expenses'], 2, ',', ' ') }} €"></span>
                    </div>
                    <span class="text-[10px] {{ $day['is_today'] ? 'font-semibold text-emerald-800' : 'text-[#75817d]' }}">{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>
        <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-[#75817d]"><span>Entrées : <strong class="font-semibold text-emerald-800">{{ number_format((float) $weeklyFlow->sum('income'), 2, ',', ' ') }} €</strong></span><span>Sorties : <strong class="font-semibold text-rose-700">{{ number_format((float) $weeklyFlow->sum('expenses'), 2, ',', ' ') }} €</strong></span></div>
    </section>
    <div class="content-grid">
        <section class="panel transaction-panel"><div class="panel-heading"><div><div class="eyebrow">RÉCENT</div><h2>Dernières opérations</h2></div><a class="text-link" href="{{ route('transactions.index') }}">Tout voir <span>→</span></a></div>
            @forelse ($recent as $transaction)
                <div class="transaction-row"><span class="transaction-mark {{ $transaction->type }}">{{ $transaction->type === 'income' ? '+' : '−' }}</span><div class="transaction-description"><strong>{{ $transaction->category?->name ?? ($transaction->description ?: 'Sans catégorie') }}</strong><small>{{ $transaction->transaction_date->translatedFormat('d M') }}@if($transaction->description) · {{ $transaction->description }}@endif</small></div><span class="transaction-amount {{ $transaction->type }}">{{ $transaction->type === 'income' ? '+' : '−' }}{{ number_format((float) $transaction->amount, 2, ',', ' ') }} €</span></div>
            @empty <div class="empty-state">Aucune opération pour le moment.<br><a href="{{ route('transactions.index') }}">Ajouter votre première opération →</a></div> @endforelse
        </section>
        <section class="panel breakdown-panel"><div class="panel-heading"><div><div class="eyebrow">CE MOIS-CI</div><h2>Où va votre argent ?</h2></div><span class="period-tag">{{ now()->translatedFormat('M Y') }}</span></div>
            @php($maxCategory = max((float) $categoryTotals->max('total'), 1))
            @forelse ($categoryTotals as $item)
                <div class="category-bar"><div class="category-line"><span>{{ $item->category?->name ?? 'Sans catégorie' }}</span><strong>{{ number_format((float) $item->total, 2, ',', ' ') }} €</strong></div><div class="bar-track"><span style="width: {{ min((float) $item->total / $maxCategory * 100, 100) }}%"></span></div></div>
            @empty <div class="empty-state">Les catégories apparaîtront ici<br>à mesure que vous ajoutez des dépenses.</div> @endforelse
            <a class="panel-footer-link" href="{{ route('reports.index') }}">Consulter le rapport du mois <span>↗</span></a>
        </section>
    </div>
</div>
@endsection