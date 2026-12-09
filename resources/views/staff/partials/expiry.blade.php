{{-- A member's expiry date with how far off it is, coloured like their status:
     orange when expiring within a week, red once expired. Needs: $member. --}}
<span @class(['expiry', 'orange' => $member->status === 'Expiring soon', 'red' => $member->status === 'Expired'])>
    {{ $member->expires_at?->format('M j, Y') ?? '----' }}
    @if ($member->expires_in)
        <small>{{ $member->expires_in }}</small>
    @endif
</span>
