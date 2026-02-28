<?php
/**
 * Script to create or update admin user
 * Run this with: php create_admin.php
 * 
 * Default credentials after running:
 * Email: admin@gsu.ac.zw
 * Password: admin123
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$email = 'admin@gsu.ac.zw';
$password = 'admin123'; // Change this to your desired password

$user = User::firstOrNew(['email' => $email]);
$user->name = 'Admin User';
$user->password = Hash::make($password);
$user->role = 'admin';
$user->save();

echo "Admin user created/updated successfully!\n";
echo "Email: $email\n";
echo "Password: $password\n";
echo "\nYou can now login at http://localhost:3000/admin/login\n";
