<?php

namespace Cachet\Http\Controllers\Setup;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

class SetupController extends Controller
{
    /** @return View */
    public function index()
    {
        return view('cachet::setup.index', [
            'title' => __('Setup Cachet'),
        ]);
    }
}
