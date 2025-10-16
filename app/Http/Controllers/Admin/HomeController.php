<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Posts;
use App\Models\Information;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $welcomeMessage = "Welcome, {$user->name}! Begin your work with the guidance of Al-Fatihah, seeking blessings and success.";

        return view('pages.admin.home.index', [
            'page' => 'Dashboard',
            'user' => $user,
            'welcomeMessage' => $welcomeMessage,
        ]);
    }
    
}
