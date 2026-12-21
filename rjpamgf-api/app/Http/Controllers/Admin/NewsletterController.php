<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController extends Controller
{
    public function index(Request $request): View
    {
        $query = NewsletterSubscriber::latest();
        if ($q = trim((string) $request->query('q'))) {
            $query->where('email', 'like', "%$q%");
        }

        return view('admin.newsletter.index', [
            'subscribers' => $query->paginate(50)->withQueryString(),
            'active' => NewsletterSubscriber::whereNull('unsubscribed_at')->count(),
        ]);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->update(['unsubscribed_at' => now()]);

        return back()->with('status', $subscriber->email.' est désinscrit.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['E-mail', 'Langue', 'Inscription'], ';');
            NewsletterSubscriber::whereNull('unsubscribed_at')->orderBy('email')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    fputcsv($out, [$s->email, $s->lang, $s->created_at->format('Y-m-d')], ';');
                }
            });
            fclose($out);
        }, 'newsletter-inscrits-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
