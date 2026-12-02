@php
    // An icon for each card, picked by its title. A card whose title is not
    // listed, such as a plan the owner adds later, gets the membership card.
    // Pass 'icons' => false to show the cards without them (the Members pages).
    $cardIcons = [
        'Total Members' => 'group',
        'Total Check-ins' => 'how_to_reg',
        'Active Members' => 'verified_user',
        'Active' => 'verified_user',
        'Inactive' => 'person_off',
        'Total Staff' => 'badge',
        'Check-ins Today' => 'login',
        'Check-ins' => 'login',
        'Check-outs Today' => 'logout',
        'Check-outs' => 'logout',
        'Still in Gym' => 'fitness_center',
        'Currently In' => 'fitness_center',
        'Manual Entries' => 'edit_note',
        'Total Sales' => 'point_of_sale',
        'Payments' => 'receipt_long',
        'Memberships' => 'card_membership',
        'Walk-ins' => 'directions_walk',
        'Regular' => 'person',
        'Students' => 'school',
        'Seniors' => 'elderly',
    ];
@endphp

<div class="cards">
    @foreach ($cards as $card)
        @php $icon = $cardIcons[$card[0]] ?? (str_starts_with($card[0], 'Revenue') ? 'payments' : 'card_membership'); @endphp
        <div class="card">
            @if ($icons ?? true)
                <span class="card-icon material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
            @endif
            <span>{{ $card[0] }}</span>
            <strong>{{ $card[1] }}</strong>
            <small @class(['bad' => $card[3] ?? false])>{{ $card[2] }}</small>
        </div>
    @endforeach
</div>
