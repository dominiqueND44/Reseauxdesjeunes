<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Inscriptions « S'engager » : partenaires, membres, bénévoles (même fonctionnement que les idées de projet) */
class MembershipController extends Controller
{
    public function index(Request $request): View
    {
        $query = Membership::latest();
        if (in_array($request->query('type'), array_keys(config('rjpamgf.membership_types')), true)) {
            $query->where('type', $request->query('type'));
        }

        return view('admin.memberships.index', ['memberships' => $query->paginate(25)->withQueryString()]);
    }

    public function show(Membership $membership): View
    {
        return view('admin.memberships.show', compact('membership'));
    }

    public function toggle(Membership $membership): RedirectResponse
    {
        $membership->update(['handled_at' => $membership->handled_at ? null : now()]);

        return back()->with('status', $membership->handled_at ? 'Marquée comme traitée.' : 'Marquée comme à traiter.');
    }

    public function destroy(Membership $membership): RedirectResponse
    {
        $membership->delete();

        return redirect()->route('admin.memberships.index')->with('status', 'Candidature supprimée.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM : accents corrects dans Excel
            fputcsv($out, ['Date', 'Type', 'Nom', 'E-mail', 'Téléphone', 'Région', 'Âge', 'Association', 'Structure', 'Type de structure', 'Site internet', 'Motivation', 'Langue', 'Traitée'], ';');
            Membership::latest()->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $m) {
                    fputcsv($out, [
                        $m->created_at->format('Y-m-d H:i'), $m->typeLabel(), $m->name, $m->email, $m->phone,
                        $m->region_slug ? config('rjpamgf.regions.'.$m->region_slug) : '', $m->age, $m->association, $m->organization, $m->organizationTypeLabel(), $m->website,
                        $m->motivation, $m->lang, $m->handled_at ? 'oui' : 'non',
                    ], ';');
                }
            });
            fclose($out);
        }, 'candidatures-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
