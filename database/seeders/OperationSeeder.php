<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OperationSeeder extends Seeder
{
    private const OPERATIONS = [
        ['type' => 'income', 'category' => 'Salaire', 'amount' => 3200, 'description' => 'Salaire mensuel', 'source' => 'Employeur', 'day' => 0],
        ['type' => 'income', 'category' => 'Activité indépendante', 'amount' => 240, 'description' => 'Mission freelance', 'source' => 'Client', 'day' => 11],
        ['type' => 'expense', 'category' => 'Logement', 'amount' => 1120, 'description' => 'Loyer', 'source' => null, 'day' => 1],
        ['type' => 'expense', 'category' => 'Factures', 'amount' => 143.77, 'description' => 'Factures du mois', 'source' => null, 'day' => 4],
        ['type' => 'expense', 'category' => 'Courses', 'amount' => 86.42, 'description' => 'Courses alimentaires', 'source' => null, 'day' => 7],
        ['type' => 'expense', 'category' => 'Transport', 'amount' => 38, 'description' => 'Transport en commun', 'source' => null, 'day' => 9],
        ['type' => 'expense', 'category' => 'Santé', 'amount' => 19.90, 'description' => 'Pharmacie', 'source' => null, 'day' => 14],
        ['type' => 'expense', 'category' => 'Loisirs', 'amount' => 28, 'description' => 'Sortie cinéma', 'source' => null, 'day' => 17],
    ];

    public function run(): void
    {
        User::query()->each(fn (User $user) => $this->seedForUser($user));
    }

    private function seedForUser(User $user): void
    {
        foreach (self::OPERATIONS as $operation) {
            $this->seedOperation($user, $operation);
        }
    }

    private function seedOperation(User $user, array $operation): void
    {
        $category = $this->operationCategory($user, $operation);
        if (! $category) {
            return;
        }

        $this->createOperation($user, $category, $operation);
    }

    private function operationCategory(User $user, array $operation): ?Category
    {
        return $user->categories()
            ->where('name', $operation['category'])
            ->where('type', $operation['type'])
            ->first();
    }

    private function createOperation(User $user, Category $category, array $operation): void
    {
        $date = $this->operationDate($operation['day']);
        $user->transactions()
            ->whereDate('transaction_date', $date->toDateString())
            ->firstOrCreate(
                ['description' => $operation['description']],
                [
                    'category_id' => $category->id,
                    'type' => $operation['type'],
                    'amount' => $operation['amount'],
                    'source' => $operation['source'],
                ]
            );
    }

    private function operationDate(int $day): Carbon
    {
        return Carbon::now()->startOfMonth()->addDays(min($day, now()->day - 1));
    }
}