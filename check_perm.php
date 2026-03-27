<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Auth;

$user = User::where('email', 'hallo.imancangga@gmail.com')->first();
Auth::login($user);

echo "User: " . $user->email . "\n";
echo "Can view PO: " . ($user->can('view purchase orders in') ? 'YES' : 'NO') . "\n";
echo "Roles: " . implode(', ', $user->getRoleNames()->toArray()) . "\n";
echo "Permissions count: " . $user->getAllPermissions()->count() . "\n";
