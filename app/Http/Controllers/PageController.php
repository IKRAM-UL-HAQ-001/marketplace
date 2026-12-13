<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function show(string $page)
    {
        abort_unless(in_array($page, ['about', 'safety', 'privacy', 'terms', 'cookies', 'compliance'], true), 404);

        return view('pages.'.$page, ['page' => $page]);
    }
}
