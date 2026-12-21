<!doctype html>
<html lang="fr">
<body style="font-family: Inter, Arial, Helvetica, sans-serif; color:#161616;">
    <h2 style="color:#1a6b3a;">Nouvelle idée de projet</h2>
    <p><strong>Nom :</strong> {{ $idea->name }}</p>
    <p><strong>E-mail :</strong> {{ $idea->email }}</p>
    @if ($idea->phone)<p><strong>Téléphone :</strong> {{ $idea->phone }}</p>@endif
    <p><strong>Message :</strong></p>
    <p style="white-space: pre-line;">{{ $idea->message }}</p>
    <hr>
    <p style="font-size:12px;color:#666;">Reçu le {{ $idea->created_at->format('d/m/Y à H:i') }} depuis le site. Également visible dans l'espace d'administration.</p>
</body>
</html>
