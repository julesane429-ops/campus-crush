<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Donne `$this->authorize()` à tous les contrôleurs : les contrôles
    // d'appartenance (anti-IDOR) passent par les Policies de app/Policies.
    use AuthorizesRequests;
}
