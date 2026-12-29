<details class="panel create-admin-panel">
    <summary><span><span class="eyebrow">Elevated access</span><strong>+ Create Admin</strong></span><span class="create-admin-hint">Create a new administrator account</span></summary>
    <form class="form-grid" method="POST" action="{{ route('admin.accounts.create-admin') }}">
        @csrf
        <label class="field"><span>Full name</span><input name="name" value="{{ old('name') }}" required maxlength="255"></label>
        <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required></label>
        <div class="field-wide"><button class="button button-dark" type="submit">Create admin account</button></div>
    </form>
</details>

<section class="panel users-panel">
    <div class="panel-heading"><div><span class="eyebrow">Account access</span><h2>Manage Users <span class="count-pill">{{ $users->total() }}</span></h2></div></div>
    @include('website-pages.partials.listing-toolbar', ['listingRoute' => 'admin.accounts'])
    <div class="table-wrap">
        <table class="users-table">
            <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td class="account-user-cell"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></td>
                        <td><span class="account-role">{{ ucfirst($user->role) }}</span>@if($user->role === 'photographer' && ($user->photographerProfile?->cancellation_strikes ?? 0) >= 1)<span class="account-strike-badge">{{ $user->photographerProfile->cancellation_strikes }} cancellation strike(s)</span>@if($user->photographerProfile->cancellation_strikes >= 3)<span class="account-risk-badge">High Risk (3+ strikes)</span>@endif @endif</td>
                        <td><span class="account-status account-status-{{ $user->status }}">{{ ucfirst($user->status) }}</span>@if($user->suspended_until)<small class="account-status-until">Until {{ $user->suspended_until->format('M j, Y · g:i A') }}</small>@endif</td>
                        <td>
                            @if($user->is(auth()->user()))
                                <span class="muted-line">Protected</span>
                            @else
                                <button class="button button-outline account-manage-button" type="button" data-account-dialog-open="account-actions-{{ $user->id }}">Manage</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">
                        @if ($listing['active'])
                            @include('website-pages.partials.listing-empty', ['listingRoute' => 'admin.accounts'])
                        @else
                            No users found.
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('website-pages.partials.listing-pagination', ['records' => $users])
</section>

@foreach($users as $user)
    @unless($user->is(auth()->user()))
        <dialog class="account-actions-dialog" id="account-actions-{{ $user->id }}" aria-labelledby="account-actions-title-{{ $user->id }}">
            <header class="account-dialog-header"><div><span class="eyebrow">Account details</span><h2 id="account-actions-title-{{ $user->id }}">{{ $user->name }}</h2><p>{{ $user->email }}</p></div><form method="dialog"><button class="button button-outline account-dialog-close" type="submit">Close</button></form></header>

            @php
                $phoneDigits = preg_replace('/\\D+/', '', (string) $user->phone);
                if (str_starts_with($phoneDigits, '00')) {
                    $phoneDigits = substr($phoneDigits, 2);
                } elseif (str_starts_with($phoneDigits, '0')) {
                    $phoneDigits = '60'.substr($phoneDigits, 1);
                }
                $whatsappNumber = strlen($phoneDigits) >= 9 && strlen($phoneDigits) <= 15 ? $phoneDigits : null;
            @endphp
            <section class="account-user-information" aria-labelledby="account-info-title-{{ $user->id }}">
                <h3 id="account-info-title-{{ $user->id }}">User information</h3>
                <div class="account-info-layout">
                    <div class="account-info-avatar">
                        @if($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }} profile photo" loading="lazy" decoding="async">
                        @else
                            <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <dl class="account-info-grid">
                        <div><dt>Role</dt><dd><span class="account-role">{{ ucfirst($user->role) }}</span></dd></div>
                        <div>
                            <dt>Phone number</dt>
                            <dd>
                                @if($user->phone)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $user->phone) }}">{{ $user->phone }}</a>
                                    @if($whatsappNumber)
                                        <a class="account-whatsapp-link" href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer">WhatsApp <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>
                                    @endif
                                @else
                                    <span class="account-info-muted">Not provided</span>
                                @endif
                            </dd>
                        </div>
                        <div class="account-info-email"><dt>Email</dt><dd><a href="mailto:{{ $user->email }}">{{ $user->email }}</a><button class="account-copy-button" type="button" data-copy-email="{{ $user->email }}">Copy</button></dd></div>
                        <div>
                            <dt>Account status</dt>
                            <dd>
                                <span class="account-status account-status-{{ $user->status }}">{{ ucfirst($user->status) }}</span>
                                @if($user->suspended_until)
                                    <small class="account-info-subtext">Until {{ $user->suspended_until->format('M j, Y · g:i A') }}</small>
                                @endif
                                @if($user->status_reason)
                                    <small class="account-info-subtext">{{ $user->status_reason }}</small>
                                @endif
                            </dd>
                        </div>
                        @if($user->role === 'photographer')
                            <div><dt>Verification</dt><dd><span class="account-status account-status-{{ $user->photographerProfile?->verification_status ?? 'pending' }}">{{ ucfirst($user->photographerProfile?->verification_status ?? 'pending') }}</span></dd></div>
                            <div>
                                <dt>Base location / area</dt>
                                <dd>
                                    {{ $user->photographerProfile?->location_name ?: $user->photographerProfile?->location ?: 'Not provided' }}
                                    @if($user->photographerProfile?->coverage_radius_km)
                                        <small class="account-info-subtext">Coverage radius: {{ $user->photographerProfile->coverage_radius_km }} km</small>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div><dt>Joined</dt><dd>{{ $user->created_at?->format('M j, Y') ?? '—' }}</dd></div>
                        <div>
                            <dt>Activity summary</dt>
                            <dd>
                                {{ $user->customer_bookings_count + $user->photographer_bookings_count }} bookings
                                @if($user->role === 'photographer')
                                    <small class="account-info-subtext">
                                        {{ $user->completed_sessions_count }} completed sessions ·
                                        {{ $user->photographer_reviews_count ? number_format((float) $user->photographer_reviews_avg_rating, 1).' rating' : 'Not rated' }}
                                    </small>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <div class="account-state-actions">
                <h3>Account status</h3>
                @if($user->status === 'active')
                    <form method="POST" action="{{ route('admin.accounts.suspend', $user) }}">
                        @csrf
                        <label class="field"><span>Suspend until</span><input type="datetime-local" name="suspended_until" min="{{ now()->format('Y-m-d\\TH:i') }}" required></label>
                        <label class="field"><span>Reason</span><input name="reason" required maxlength="1000"></label>
                        <button class="button button-outline" type="submit">Suspend account</button>
                    </form>
                @else
                    <p class="account-current-state">Currently {{ $user->status }}
                        @if($user->status_reason)
                            : {{ $user->status_reason }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('admin.accounts.activate', $user) }}">@csrf<button class="button button-outline" type="submit">Activate account</button></form>
                @endif
            </div>

            <div class="account-danger-actions">
                <h3>Restricted actions</h3>
                <form method="POST" action="{{ route('admin.accounts.ban', $user) }}">
                    @csrf
                    <label class="field"><span>Ban reason</span><input name="reason" required maxlength="1000"></label>
                    <button class="button button-danger" type="submit">Ban account</button>
                </form>
                <form method="POST" action="{{ route('admin.accounts.delete', $user) }}" onsubmit="return confirm('Delete this user account? Accounts with history cannot be deleted.')">
                    @csrf @method('DELETE')
                    <button class="button button-danger button-outline" type="submit">Delete account</button>
                </form>
            </div>
        </dialog>
    @endunless
@endforeach
