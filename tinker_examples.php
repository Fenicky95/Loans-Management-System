<?php

// Sample code to run in Tinker for creating database entries

// Create a single user
$user = new App\Models\User();
$user->name = 'Custom User';
$user->email = 'custom@example.com';
$user->password = bcrypt('password');
$user->email_verified_at = now();
$user->save();

// Create multiple users at once
App\Models\User::create([
    'name' => 'Batch User 1',
    'email' => 'batch1@example.com',
    'password' => bcrypt('password'),
    'email_verified_at' => now(),
]);

App\Models\User::create([
    'name' => 'Batch User 2',
    'email' => 'batch2@example.com',
    'password' => bcrypt('password'),
    'email_verified_at' => now(),
]);

// Using factory to create random users
App\Models\User::factory()->count(5)->create();

// Create user with specific attributes using factory
App\Models\User::factory()->create([
    'name' => 'Factory User',
    'email' => 'factory@example.com',
]);