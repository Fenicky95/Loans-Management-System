<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateDatabaseEntries extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:create-entries {--count=5 : Number of entries to create} {--type=users : Type of entries to create}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create sample database entries for testing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = $this->option('count');
        $type = $this->option('type');

        $this->info("Creating {$count} {$type} entries...");

        switch ($type) {
            case 'users':
                $this->createUsers($count);
                break;
            default:
                $this->error("Unknown type: {$type}");
                return 1;
        }

        $this->info("Successfully created {$count} {$type}!");
        return 0;
    }

    private function createUsers(int $count)
    {
        for ($i = 1; $i <= $count; $i++) {
            User::create([
                'name' => "Sample User {$i}",
                'email' => "user{$i}@example.com",
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]);
        }
    }
}