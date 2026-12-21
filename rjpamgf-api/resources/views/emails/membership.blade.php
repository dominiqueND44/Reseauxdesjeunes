<!doctype html>
<html lang="fr">
<body style="font-family: Inter, Arial, Helvetica, sans-serif; color:#161616;">
    <h2 style="color:#1a6b3a;">Nouvelle candidature : {{ mb_strtolower($membership->typeLabel()) }}</h2>
    <p><strong>Nom :</strong> {{ $membership->name }}</p>
    <p><strong>E-mail :</strong> {{ $membership->email }}</p>
    @if ($membership->phone)<p><strong>Téléphone :</strong> {{ $membership->phone }}</p>@endif
    @if ($membership->region_slug)<p><strong>Région :</strong> {{ config('rjpamgf.regions.'.$membership->region_slug) }}</p>@endif
    @if ($membership->organization)<p><strong>Structure :</strong> {{ $membership->organization }}@if ($membership->organizationTypeLabel()) ({{ $membership->organizationTypeLabel() }})@endif</p>@endif
    @if ($membership->website)<p><strong>Site internet :</strong> {{ $membership->website }}</p>@endif
    @if ($membership->age)<p><strong>Âge :</strong> {{ $membership->age }} ans</p>@endif
    @if ($membership->association)<p><strong>Association :</strong> {{ $membership->association }}</p>@endif
    <p><strong>{{ $membership->isPartner() ? 'Proposition de partenariat' : 'Motivation' }} :</strong></p>
    <p style="white-space: pre-line;">{{ $membership->motivation }}</p>
    <hr>
    <p style="font-size:12px;color:#666;">Reçu le {{ $membership->created_at->format('d/m/Y à H:i') }} depuis le site. Également visible dans l'espace d'administration.</p>
</body>
</html>
