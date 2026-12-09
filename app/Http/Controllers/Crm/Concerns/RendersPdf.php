<?php

namespace App\Http\Controllers\Crm\Concerns;

use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Staff PDFs (clinical documents, the printed schedule): opened in the browser, never stored or cached. */
trait RendersPdf
{
    private function locale(Request $request, ?string $default = null): string
    {
        $locale = (string) $request->query('lang', $default ?? app()->getLocale());

        return in_array($locale, config('optica.locales'), true) ? $locale : config('app.fallback_locale');
    }

    private function pdf(string $view, array $data, string $locale, string $name): Response
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            $logo = public_path('images/logo-optofarm.png');
            $html = view($view, $data + [
                'locale' => $locale,
                'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
                'phones' => (array) Settings::get('site.booking_phones', []),
                'tz' => config('optica.clinic_timezone'),
            ])->render();
        } finally {
            app()->setLocale($previous);
        }

        return Pdf::loadHTML($html)->setPaper('a4')->setOption(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->stream(Str::slug($name).'.pdf', ['Attachment' => false])
            ->withHeaders(['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
