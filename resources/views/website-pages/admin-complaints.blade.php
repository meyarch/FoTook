<div class="complaint-admin-layout" data-complaint-workspace>
    <section class="panel complaint-queue">
        <div class="panel-heading"><div><span class="eyebrow">Needs review</span><h2>Open complaints ({{ $complaints->count() }})</h2></div></div>
        <div class="complaint-queue-list">
            @forelse($complaints as $index => $complaint)
                <button class="queue-item {{ $index === 0 ? 'selected' : '' }}" type="button" data-complaint-select="{{ $complaint->id }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
                    <span><strong>{{ $complaint->reference }} · {{ $complaint->reason }}</strong><small>{{ $complaint->customer->name }} vs {{ $complaint->photographer->name }} · {{ $complaint->booking->reference }}</small></span>
                    <span class="priority priority-high">Open</span>
                    <b>MYR {{ number_format((float)$complaint->booking->subtotal + (float)$complaint->booking->platform_fee, 2) }}</b>
                </button>
            @empty
                <p class="complaint-queue-empty">No open complaints.</p>
            @endforelse
        </div>
    </section>

    <section class="panel case-review-panel">
        @forelse($complaints as $index => $complaint)
            <article class="case-review" data-complaint-details="{{ $complaint->id }}" @if($index !== 0) hidden @endif>
                <div class="case-review-head"><span class="status status-warm">Open · Escrow disputed</span><span class="muted-line">{{ $complaint->reference }}</span></div>
                <h2>{{ $complaint->reason }}</h2>
                <p>Booking {{ $complaint->booking->reference }} · {{ $complaint->booking->package_name }} · {{ $complaint->booking->session_starts_at->format('M j, Y · g:i A') }}</p>
                <div class="complaint-parties"><div><small>Customer</small><strong>{{ $complaint->customer->name }}</strong></div><span aria-hidden="true">↔</span><div><small>Photographer</small><strong>{{ $complaint->photographer->name }}</strong></div></div>
                <div class="complaint-description"><span class="eyebrow">Complaint details</span><p>{{ $complaint->description }}</p></div>
                <div class="evidence-box"><strong>Evidence</strong>
                    @forelse($complaint->evidence ?? [] as $evidenceIndex => $path)
                        <a class="evidence-file" href="{{ route('admin.complaints.evidence', [$complaint, $evidenceIndex]) }}" target="_blank" rel="noopener"><span aria-hidden="true">↗</span><span><strong>Evidence {{ $evidenceIndex + 1 }}</strong><small>Open uploaded file</small></span><span aria-hidden="true">View</span></a>
                    @empty
                        <p class="muted-line">No evidence files attached.</p>
                    @endforelse
                </div>
                <div class="complaint-escrow-summary"><span>Escrow held</span><strong>{{ $complaint->booking->currency }} {{ number_format((float)$complaint->booking->subtotal + (float)$complaint->booking->platform_fee, 2) }}</strong></div>
                <form class="form-stack complaint-resolution-form" method="POST" action="{{ route('admin.complaints.resolve', $complaint) }}">
                    @csrf
                    <label class="field"><span>Resolution note</span><textarea name="resolution" required maxlength="2000"></textarea></label>
                    <div class="card-actions"><button class="button button-outline" name="decision" value="reject" type="submit">Reject · release escrow</button><button class="button button-dark" name="decision" value="approve" type="submit">Approve · refund customer</button></div>
                </form>
            </article>
        @empty
            <div class="case-review-empty"><span class="eyebrow">Queue clear</span><h2>No complaints need review</h2><p>New customer complaints will appear in the queue.</p></div>
        @endforelse
    </section>
</div>
