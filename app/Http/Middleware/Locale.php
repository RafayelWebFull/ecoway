<?php
namespace App\Http\Middleware;
use App\Enums\LangEnum;
use Closure;
class Locale
{
    public function handle($request, Closure $next): mixed
    {
        $lang = $request->segment(1);
        $langs = array_column(LangEnum::cases(), 'value');
        if(!in_array($lang, $langs)) {
            $lang = LangEnum::AM->value;
        }
        app()->setLocale($lang);
        session()->put('locale', $lang);
        return $next($request);
    }
}
