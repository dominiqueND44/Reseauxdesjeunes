<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Association;
use App\Models\Document;
use App\Models\Event;
use App\Models\Membership;
use App\Models\News;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\PageView;
use App\Models\Project;
use App\Models\ProjectIdea;
use App\Models\Video;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->toDateString();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Visites ce mois-ci', 'value' => PageView::where('visited_on', '>=', now()->startOfMonth()->toDateString())->distinct()->count(DB::raw("CONCAT(visited_on, '|', visitor_hash)"))],
                ['label' => 'Actualités publiées', 'value' => News::where('status', 'published')->count()],
                ['label' => 'Actualités en relecture', 'value' => News::where('status', 'pending')->count()],
                ['label' => 'Projets', 'value' => Project::count()],
                ['label' => 'Pages du site', 'value' => Page::count()],
                ['label' => 'Événements à venir', 'value' => Event::online()->whereRaw('COALESCE(end_date, start_date) >= ?', [$today])->count()],
                ['label' => 'Documents', 'value' => Document::where('visible', true)->count()],
                ['label' => 'Albums photos', 'value' => Album::where('visible', true)->count()],
                ['label' => 'Vidéos', 'value' => Video::where('visible', true)->count()],
                ['label' => 'Associations membres', 'value' => Association::where('visible', true)->count()],
                ['label' => 'Idées de projet à traiter', 'value' => ProjectIdea::whereNull('handled_at')->count()],
                ['label' => 'Candidatures à traiter', 'value' => Membership::whereNull('handled_at')->count()],
                ['label' => 'Inscrits à la lettre', 'value' => NewsletterSubscriber::whereNull('unsubscribed_at')->count()],
            ],
            'pending' => News::where('status', 'pending')->latest()->limit(5)->get(),
            'ideas' => ProjectIdea::latest()->limit(5)->get(),
            'memberships' => Membership::latest()->limit(5)->get(),
        ]);
    }
}
