<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\MembershipReceived;
use App\Mail\ProjectIdeaReceived;
use App\Models\Membership;
use App\Models\NewsletterSubscriber;
use App\Models\ProjectIdea;
use App\Support\Lang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FormController extends Controller
{
    public function projectIdea(Request $request): JsonResponse
    {
        // Piège à robots : on répond « succès » sans rien enregistrer
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $idea = ProjectIdea::create($data + ['lang' => Lang::current(), 'ip' => $request->ip()]);

        try {
            Mail::to(config('rjpamgf.team_email'))->send(new ProjectIdeaReceived($idea));
        } catch (\Throwable $e) {
            // L'idée est enregistrée même si l'e-mail échoue ; elle reste visible dans l'administration
            Log::warning('Envoi e-mail idée de projet impossible : '.$e->getMessage());
        }

        return response()->json(['ok' => true], 201);
    }

    /** Formulaire unique « S'engager » : partenaire, membre ou bénévole */
    public function membership(Request $request): JsonResponse
    {
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true]);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(config('rjpamgf.membership_types')))],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'region' => ['nullable', Rule::in(array_keys(config('rjpamgf.regions')))],
            'age' => ['nullable', 'integer', 'between:12,99'],
            'association' => ['nullable', 'string', 'max:191'],
            'organization' => ['nullable', 'required_if:type,partenaire', 'string', 'max:191'],
            'organization_type' => ['nullable', Rule::in(array_keys(config('rjpamgf.partner_types')))],
            'organization_website' => ['nullable', 'url', 'max:255'],
            'motivation' => ['required', 'string', 'max:5000'],
            'consent' => ['accepted'],
        ]);
        $isPartner = $data['type'] === 'partenaire';

        $membership = Membership::create([
            'type' => $data['type'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'region_slug' => $data['region'] ?? null,
            'age' => $isPartner ? null : ($data['age'] ?? null),
            'association' => $isPartner ? null : ($data['association'] ?? null),
            'organization' => $isPartner ? $data['organization'] : null,
            'organization_type' => $isPartner ? ($data['organization_type'] ?? null) : null,
            'website' => $isPartner ? ($data['organization_website'] ?? null) : null,
            'motivation' => $data['motivation'],
            'consent' => true,
            'lang' => Lang::current(),
            'ip' => $request->ip(),
        ]);

        try {
            Mail::to(config('rjpamgf.team_email'))->send(new MembershipReceived($membership));
        } catch (\Throwable $e) {
            // La candidature est enregistrée même si l'e-mail échoue
            Log::warning('Envoi e-mail candidature impossible : '.$e->getMessage());
        }

        return response()->json(['ok' => true], 201);
    }

    public function newsletter(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:191']]);
        $email = Str::lower(trim($data['email']));

        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);
        $subscriber->lang = Lang::current();
        $subscriber->token ??= Str::random(48);
        $subscriber->unsubscribed_at = null;
        $subscriber->save();

        // Même réponse que l'adresse soit nouvelle ou déjà inscrite
        return response()->json(['ok' => true], 201);
    }

    /** Lien de désinscription (à placer dans les e-mails envoyés) */
    public function unsubscribe(string $token): JsonResponse
    {
        NewsletterSubscriber::where('token', $token)->update(['unsubscribed_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
