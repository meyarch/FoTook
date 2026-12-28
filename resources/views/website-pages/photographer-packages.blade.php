<dialog class="package-dialog" id="package-create-dialog" aria-labelledby="package-create-title">
    <header class="package-dialog-header">
        <div><span class="eyebrow">Your offers</span><h2 id="package-create-title">Add a package</h2></div>
        <form method="dialog"><button class="button button-outline" type="submit">Close</button></form>
    </header>
    <form class="package-editor-form" method="POST" action="{{ route('photographer.packages.store') }}">
        @csrf
        <label class="field"><span>Name</span><input name="name" required maxlength="255"></label>
        <label class="field"><span>Price (MYR)</span><input type="number" name="price" min="1" max="1000000" step="0.01" required></label>
        <label class="field"><span>Duration (hours)</span><select name="duration_hours" required><option value="">Choose hours</option>@for($hours = 1; $hours <= 24; $hours++)<option value="{{ $hours }}">{{ $hours }} {{ $hours === 1 ? 'hour' : 'hours' }}</option>@endfor</select></label>
        <label class="field"><span>Edited photos</span><input type="number" name="photo_count" min="0" max="10000"></label>
        <label class="field package-field-wide"><span>Description</span><textarea name="description" maxlength="2000"></textarea></label>
        <button class="button button-dark" type="submit">Add package</button>
    </form>
</dialog>

<section class="panel packages-panel">
    <div class="panel-heading"><div><span class="eyebrow">Your offers</span><h2>Packages <span class="count-pill">{{ $packages->count() }}</span></h2></div></div>
    <div class="package-list">
        @forelse($packages as $package)
            <article class="package-card">
                <div class="package-card-copy">
                    <div class="package-card-title"><h3>{{ $package->name }}</h3><span class="package-visibility {{ $package->is_active ? 'is-active' : 'is-inactive' }}">{{ $package->is_active ? 'Active' : 'Hidden' }}</span></div>
                    @if($package->description)<p>{{ $package->description }}</p>@endif
                    <dl class="package-facts">
                        <div><dt>Price</dt><dd>MYR {{ number_format((float) $package->price, 2) }}</dd></div>
                        <div><dt>Duration</dt><dd>{{ $package->duration_hours_label }}</dd></div>
                        <div><dt>Edited photos</dt><dd>{{ $package->photo_count ?? '—' }}</dd></div>
                    </dl>
                </div>
                <div class="package-card-actions">
                    <button class="button button-outline" type="button" data-package-dialog-open="package-edit-dialog-{{ $package->id }}">Edit</button>
                    <form method="POST" action="{{ route('photographer.packages.delete', $package) }}" onsubmit="return confirm('Delete this package? Existing booking records will keep their saved package details.')">
                        @csrf @method('DELETE')
                        <button class="button button-danger button-outline" type="submit">Delete</button>
                    </form>
                </div>
            </article>

            <dialog class="package-dialog" id="package-edit-dialog-{{ $package->id }}" aria-labelledby="package-edit-title-{{ $package->id }}">
                <header class="package-dialog-header">
                    <div><span class="eyebrow">Update your offer</span><h2 id="package-edit-title-{{ $package->id }}">Edit package</h2></div>
                    <form method="dialog"><button class="button button-outline" type="submit">Close</button></form>
                </header>
                <form class="package-editor-form" method="POST" action="{{ route('photographer.packages.update', $package) }}">
                    @csrf @method('PUT')
                    <label class="field"><span>Name</span><input name="name" value="{{ $package->name }}" required maxlength="255"></label>
                    <label class="field"><span>Price (MYR)</span><input type="number" name="price" min="1" max="1000000" step="0.01" value="{{ $package->price }}" required></label>
                    <label class="field"><span>Duration (hours)</span><select name="duration_hours" required>@for($hours = 1; $hours <= 24; $hours++)<option value="{{ $hours }}" @selected($package->duration_minutes === $hours * 60)>{{ $hours }} {{ $hours === 1 ? 'hour' : 'hours' }}</option>@endfor @if($package->duration_minutes % 60 !== 0)<option value="{{ $package->duration_hours }}" selected>{{ $package->duration_hours_label }} (current)</option>@endif</select></label>
                    <label class="field"><span>Edited photos</span><input type="number" name="photo_count" min="0" max="10000" value="{{ $package->photo_count }}"></label>
                    <label class="field package-field-wide"><span>Description</span><textarea name="description" maxlength="2000">{{ $package->description }}</textarea></label>
                    <label class="package-active-toggle package-field-wide"><input type="checkbox" name="is_active" value="1" @checked($package->is_active)> <span>Available for booking</span></label>
                    <button class="button button-dark" type="submit">Save changes</button>
                </form>
            </dialog>
        @empty
            <div class="package-empty-state"><strong>No packages yet</strong><p>Add your first package to start offering sessions to customers.</p></div>
        @endforelse
    </div>
</section>
