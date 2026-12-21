<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectIdea;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdeaController extends Controller
{
    public function index(): View
    {
        return view('admin.ideas.index', ['ideas' => ProjectIdea::latest()->paginate(25)]);
    }

    public function show(ProjectIdea $idea): View
    {
        return view('admin.ideas.show', compact('idea'));
    }

    public function toggle(ProjectIdea $idea): RedirectResponse
    {
        $idea->update(['handled_at' => $idea->handled_at ? null : now()]);

        return back()->with('status', $idea->handled_at ? 'Marquée comme traitée.' : 'Marquée comme à traiter.');
    }

    public function destroy(ProjectIdea $idea): RedirectResponse
    {
        $idea->delete();

        return redirect()->route('admin.ideas.index')->with('status', 'Message supprimé.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM : accents corrects dans Excel
            fputcsv($out, ['Date', 'Nom', 'E-mail', 'Téléphone', 'Message', 'Langue', 'Traitée'], ';');
            ProjectIdea::latest()->chunk(200, function ($ideas) use ($out) {
                foreach ($ideas as $i) {
                    fputcsv($out, [$i->created_at->format('Y-m-d H:i'), $i->name, $i->email, $i->phone, $i->message, $i->lang, $i->handled_at ? 'oui' : 'non'], ';');
                }
            });
            fclose($out);
        }, 'idees-de-projet-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
