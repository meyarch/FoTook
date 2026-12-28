<nav class="verification-tabs" aria-label="Verification sections">
    @foreach (['pending' => 'Pending Review', 'verified' => 'Verified Photographers', 'history' => 'Decision History'] as $tab => $label)
        <a href="{{ route('admin.verify', ['tab' => $tab]) }}" @if ($verificationTab === $tab) aria-current="page" @endif>
            {{ $label }}
            @if ($tab !== 'history')
                <span>{{ $tab === 'pending' ? $pendingVerificationCount : $verifiedPhotographerCount }}</span>
            @endif
        </a>
    @endforeach
</nav>
@if ($verificationTab !== 'pending')
    @include('website-pages.partials.listing-toolbar', [
        'listingRoute' => 'admin.verify',
        'listingTab' => $verificationTab,
        'listingResetParameters' => ['tab' => $verificationTab],
    ])
@endif

@if ($verificationTab === 'pending')
    <div class="verification-grid">
        @forelse ($verifications as $verification)
            <article class="panel verify-card">
                <div class="verify-top">
                    <span class="user-avatar">{{ strtoupper(substr($verification->photographer->name, 0, 1)) }}</span>
                    <span class="status status-warm">Pending review</span>
                </div>
                <h2>{{ $verification->photographer->photographerProfile?->display_name ?: $verification->photographer->name }}</h2>
                <p>{{ $verification->photographer->photographerProfile?->location }}</p>
                <div class="document-list">
                    @foreach ($verification->documents ?? [] as $index => $path)
                        <a href="{{ route('admin.verifications.evidence', [$verification, $index]) }}" target="_blank" rel="noopener">View credential {{ $index + 1 }} <svg class="link-arrow" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></a>
                    @endforeach
                </div>
                <form class="form-stack" method="POST" action="{{ route('admin.verifications.review', $verification) }}">
                    @csrf
                    <label class="field"><span>Review note</span><textarea name="review_notes" rows="2" maxlength="2000"></textarea></label>
                    <div class="verify-actions">
                        <button class="button button-outline" name="decision" value="reject" type="submit">Reject</button>
                        <button class="button button-dark" name="decision" value="approve" type="submit">Approve</button>
                    </div>
                </form>
            </article>
        @empty
            <div class="empty-state"><strong>No pending verification requests.</strong></div>
        @endforelse
    </div>
    @include('website-pages.partials.listing-pagination', ['records' => $verifications])
@elseif ($verificationTab === 'verified')
    <div class="verification-grid">
        @forelse ($verifiedPhotographers as $profile)
            <article class="panel verify-card">
                <div class="verify-top">
                    <span class="user-avatar">{{ strtoupper(substr($profile->user->name, 0, 1)) }}</span>
                    @include('website-pages.partials.payment-badge', ['status' => 'released', 'label' => 'Verified'])
                </div>
                <h2>{{ $profile->user->name }}</h2>
                <dl class="verification-details">
                    <div><dt>Email</dt><dd>{{ $profile->user->email }}</dd></div>
                    <div><dt>Location</dt><dd>{{ $profile->location_name ?: $profile->location ?: 'Not provided' }}</dd></div>
                    <div><dt>Date verified</dt><dd>{{ $profile->verified_at?->format('M j, Y') ?: 'Unavailable' }}</dd></div>
                </dl>
                <details class="revoke-verification">
                    <summary>Revoke verification</summary>
                    <form class="form-stack" method="POST" action="{{ route('admin.verifications.revoke', $profile) }}">
                        @csrf
                        <p>Remove verification and new booking eligibility? Existing bookings will stay intact.</p>
                        <label class="field"><span>Reason / review note (optional)</span><textarea name="review_notes" rows="2" maxlength="2000"></textarea></label>
                        <button class="button" type="submit">Confirm revoke</button>
                    </form>
                </details>
            </article>
        @empty
            <div class="empty-state"><strong>No verified photographers match.</strong></div>
        @endforelse
    </div>
    @include('website-pages.partials.listing-pagination', ['records' => $verifiedPhotographers])
@else
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Photographer</th><th>Action</th><th>Admin</th><th>Review note</th><th>Date / time</th></tr></thead>
                <tbody>
                    @forelse ($verificationLogs as $log)
                        <tr>
                            <td><strong>{{ $log->photographer_name }}</strong></td>
                            <td>@include('website-pages.partials.payment-badge', ['status' => $log->action === 'approved' ? 'released' : 'disputed', 'label' => ucfirst($log->action)])</td>
                            <td>{{ $log->admin_name ?: 'Unknown admin' }}</td>
                            <td>{{ $log->note ?: '—' }}</td>
                            <td>{{ $log->created_at->format('M j, Y · g:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No verification decisions match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('website-pages.partials.listing-pagination', ['records' => $verificationLogs])
    </section>
@endif
