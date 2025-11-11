<?php

declare(strict_types=1);

use Hyperf\Database\Seeders\Seeder;
use Hyperf\DbConnection\Db;
use Ramsey\Uuid\Uuid;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
                'name' => 'João Silva',
                'balance' => 1000.00,
            ],
            [
                'id' => Uuid::uuid4()->toString(),
                'name' => 'Maria Santos',
                'balance' => 2500.50,
            ],
            [
                'id' => Uuid::uuid4()->toString(),
                'name' => 'Pedro Oliveira',
                'balance' => 500.00,
            ],
        ];

        foreach ($accounts as $account) {
            Db::table('account')->insert([
                'id' => $account['id'],
                'name' => $account['name'],
                'balance' => $account['balance'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        echo "✅ Seeded " . count($accounts) . " accounts\n";
    }
}
