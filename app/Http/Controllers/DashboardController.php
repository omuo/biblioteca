<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard', ['libraries' => $request->user()->libraries()->orderBy('name')->get()]);
    }
}
