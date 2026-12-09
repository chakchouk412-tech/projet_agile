<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport {{ \Carbon\Carbon::create($report->year, $report->month)->translatedFormat('F Y') }}</title>
    <style>
        @page { margin: 34px 38px; }
        body { color: #23332f; font: 10px DejaVu Sans, sans-serif; }
        .brand { color: #316a56; font-size: 11px; font-weight: bold; letter-spacing: 2px; }
        h1 { margin: 8px 0 3px; font-size: 25px; }
        .period { margin: 0; color: #75817d; font-size: 12px; }
        .summary { width: 100%; margin: 24px 0; border-collapse: separate; border-spacing: 8px 0; }
        .summary td { width: 33.33%; padding: 12px; background: #f3f6f1; }
        .summary .label { display: block; color: #68756f; font-size: 9px; }
        .summary .value { display: block; margin-top: 6px; font-size: 17px; font-weight: bold; }
        h2 { margin: 22px 0 8px; font-size: 14px; }
        table.data { width: 100%; border-collapse: collapse; }
        .data th { padding: 8px 6px; background: #eaf0e9; color: #52635b; text-align: left; font-size: 8px; }
        .data td { padding: 7px 6px; border-bottom: 1px solid #e8ece6; }
        .right { text-align: right !important; white-space: nowrap; }
        .income { color: #316a56; }
        .expense { color: #bd6658; }
        .muted { color: #75817d; }
        .total { margin-top: 14px; text-align: right; font-size: 12px; font-weight: bold; }
        .empty { padding: 14px 6px; color: #75817d; }
        .footer { margin-top: 28px; color: #75817d; font-size: 8px; }
    </style>
</head>
<body>
    <div class="brand">CLAIR · FINANCES PERSONNELLES</div>
    <h1>Rapport mensuel</h1>
    <p class="period">{{ \Carbon\Carbon::create($report->year, $report->month)->translatedFormat('F Y') }} · {{ auth()->user()->name }}</p>

    <table class="summary">
        <tr>
            <td><span class="label">Revenus</span><span class="value income">{{ number_format((float) $report->total_income, 2, ',', ' ') }} €</span></td>
            <td><span class="label">Dépenses</span><span class="value expense">{{ number_format((float) $report->total_expenses, 2, ',', ' ') }} €</span></td>
            <td><span class="label">Solde / épargne réelle</span><span class="value">{{ number_format((float) $report->balance, 2, ',', ' ') }} €</span></td>
        </tr>
    </table>

    <h2>Opérations du mois</h2>
    <table class="data">
        <thead><tr><th>Date</th><th>Type</th><th>Catégorie</th><th>Description</th><th class="right">Montant</th></tr></thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                    <td class="{{ $transaction->type }}">{{ $transaction->type === 'income' ? 'Revenu' : 'Dépense' }}</td>
                    <td>{{ $transaction->category?->name ?? 'Sans catégorie' }}</td>
                    <td>{{ $transaction->description ?: ($transaction->source ?: '—') }}</td>
                    <td class="right {{ $transaction->type }}">{{ $transaction->type === 'income' ? '+' : '−' }}{{ number_format((float) $transaction->amount, 2, ',', ' ') }} €</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="5">Aucune opération enregistrée pour cette période.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Dépenses par catégorie</h2>
    <table class="data">
        <thead><tr><th>Catégorie</th><th class="right">Prévu</th><th class="right">Réel</th><th class="right">Écart</th></tr></thead>
        <tbody>
            @forelse ($report->lines as $line)
                <tr>
                    <td>{{ $line->category_name }}</td>
                    <td class="right">{{ number_format((float) $line->planned_amount, 2, ',', ' ') }} €</td>
                    <td class="right">{{ number_format((float) $line->actual_amount, 2, ',', ' ') }} €</td>
                    <td class="right {{ $line->variance > 0 ? 'expense' : 'income' }}">{{ $line->variance > 0 ? '+' : '' }}{{ number_format((float) $line->variance, 2, ',', ' ') }} €</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="4">Aucune dépense enregistrée pour cette période.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Document généré le {{ now()->format('d/m/Y à H:i') }} · Clair</p>
</body>
</html>