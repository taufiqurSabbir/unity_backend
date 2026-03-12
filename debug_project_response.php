<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = App\Models\User::where('phone', '01711111111')->first();
$group = $user->groups()->first();
$projects = App\Models\Project::where('group_id', $group->id)->orderBy('created_at', 'desc')->paginate(20);

$responseData = [
    'success' => true,
    'data' => $projects,
    'is_manager' => $user->isActiveManager(),
];

echo json_encode($responseData, JSON_PRETTY_PRINT);
echo "\n\n--- is_manager type: " . gettype($user->isActiveManager()) . " value: " . var_export($user->isActiveManager(), true) . "\n";
