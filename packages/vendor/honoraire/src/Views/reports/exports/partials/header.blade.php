{{--
    En-tete commun aux etats d'honoraires.
    Variables: $client, $title
--}}
<div class="header">
    @if($client->logo)
        <img src="{{ public_path('storage/' . $client->logo) }}" alt="" class="client-logo">
    @endif
    <div class="client-name">{{ $client->raison_sociale }}</div>
    <div class="title">{{ $title }}</div>
</div>
