<?php

namespace App\Http\Middleware;

use App\Support\Lang;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lit ?lang=fr|en (repli sur le français) */
class SetApiLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->query('lang');
        app()->setLocale(in_array($lang, Lang::SUPPORTED, true) ? $lang : Lang::DEFAULT);

        return $next($request);
    }
}
