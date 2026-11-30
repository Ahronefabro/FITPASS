{{-- Opens the renew dialog for $member. Used by both the table and the grid view. --}}
<button class="icon-btn" title="Renew membership" data-open="renew-member"
    data-id="{{ $member->id }}"
    data-name="{{ $member->name }}"
    data-plan="{{ $member->plan }}"
    data-expires="{{ $member->expires_at->format('M j, Y') }}{{ $member->status === 'Expired' ? ' (expired)' : '' }}"
    data-until="{{ $member->renewedUntil()->format('M j, Y') }}"
    data-amount="₱{{ number_format($prices[$member->plan] ?? $member->amount) }}">
    <span class="material-symbols-outlined">autorenew</span>
</button>
