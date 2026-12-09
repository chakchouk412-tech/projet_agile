<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['name' => 'Logement', 'type' => 'expense', 'description' => 'Loyer, crédit immobilier et charges'],
        ['name' => 'Factures', 'type' => 'expense', 'description' => 'Électricité, eau, internet et téléphone'],
        ['name' => 'Courses', 'type' => 'expense', 'description' => 'Alimentation et produits du quotidien'],
        ['name' => 'Restaurants', 'type' => 'expense', 'description' => 'Repas et sorties au restaurant'],
        ['name' => 'Transport', 'type' => 'expense', 'description' => 'Transports, carburant et entretien'],
        ['name' => 'Santé', 'type' => 'expense', 'description' => 'Soins, pharmacie et mutuelle'],
        ['name' => 'Éducation', 'type' => 'expense', 'description' => 'Études, fournitures et formations'],
        ['name' => 'Vêtements', 'type' => 'expense', 'description' => 'Vêtements et accessoires'],
        ['name' => 'Loisirs', 'type' => 'expense', 'description' => 'Activités, culture et divertissement'],
        ['name' => 'Abonnements', 'type' => 'expense', 'description' => 'Services et abonnements récurrents'],
        ['name' => 'Voyages', 'type' => 'expense', 'description' => 'Déplacements et hébergements'],
        ['name' => 'Autres dépenses', 'type' => 'expense', 'description' => 'Dépenses diverses'],
        ['name' => 'Salaire', 'type' => 'income', 'description' => 'Salaire et primes'],
        ['name' => 'Activité indépendante', 'type' => 'income', 'description' => 'Missions, ventes et prestations'],
        ['name' => 'Revenus locatifs', 'type' => 'income', 'description' => 'Loyers perçus'],
        ['name' => 'Investissements', 'type' => 'income', 'description' => 'Intérêts, dividendes et placements'],
        ['name' => 'Aides et allocations', 'type' => 'income', 'description' => 'Aides, allocations et prestations'],
        ['name' => 'Remboursements', 'type' => 'income', 'description' => 'Remboursements et remboursements de frais'],
        ['name' => 'Autres revenus', 'type' => 'income', 'description' => 'Revenus divers'],
    ];

    public function run(): void
    {
        User::query()->each(fn (User $user) => $this->seedForUser($user));
    }

    public function seedForUser(User $user): void
    {
        foreach (self::CATEGORIES as $category) {
            $user->categories()->firstOrCreate(
                ['name' => $category['name']],
                ['type' => $category['type'], 'description' => $category['description']]
            );
        }
    }
}