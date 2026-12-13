<?php

namespace App\Http\Controllers;

use App\Support\Consent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class ConsentController extends Controller
{
    public function store(Request $request)
    {
        $choice = $request->input('choice') === 'all' ? 'all' : 'essential';
        $year = 60 * 24 * 365;

        Cookie::queue(Cookie::make(Consent::COOKIE, $choice, $year, '/', null, null, true, false, 'lax'));

        if ($choice === 'all') {
            Cookie::queue(Cookie::make(Consent::VISITOR_COOKIE, bin2hex(random_bytes(8)), $year, '/', null, null, true, false, 'lax'));
        } else {
            Cookie::queue(Cookie::forget(Consent::VISITOR_COOKIE));
        }

        $back = url()->previous();
        $sameHost = parse_url($back, PHP_URL_HOST) === $request->getHost();

        return redirect($sameHost ? $back : '/');
    }
}
