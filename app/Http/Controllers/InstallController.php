<?php

namespace App\Http\Controllers;

use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class InstallController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render(User::query()->exists() ? 'Welcome' : 'Install');
    }
}
