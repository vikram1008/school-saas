<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ComponentShowcaseController extends Controller
{
    /**
     * Display the UI Storybook & Component Explorer page.
     */
    public function index(): View
    {
        return view('storybook.index');
    }
}
