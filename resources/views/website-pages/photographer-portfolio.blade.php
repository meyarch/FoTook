<dialog class="portfolio-upload-dialog" id="portfolio-upload-dialog" data-portfolio-upload-dialog data-open-on-error="{{ $errors->any() ? 'true' : 'false' }}" aria-labelledby="portfolio-upload-title">
    <div class="portfolio-upload-modal">
        <header class="portfolio-upload-modal-head">
            <div><span class="eyebrow">Selected work</span><h2 id="portfolio-upload-title">Upload photos</h2></div>
            <form method="dialog"><button class="portfolio-modal-close" type="submit" aria-label="Close upload dialog">×</button></form>
        </header>
        @if ($errors->any())
            <div class="notice validation-error bg-red-50 border border-red-200 text-red-800" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    <form id="portfolio-upload" class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('photographer.portfolio.store') }}">
        @csrf
        <label class="field"><span>Optional title</span><input name="title" value="{{ old('title') }}"></label>
        <label class="field"><span>Optional category</span><select name="category"><option value="">Use detected subject</option>@foreach(\App\Services\SubjectClassifierService::SUBJECTS as $subject)<option value="{{ $subject }}" @selected(old('category') === $subject)>{{ $subject }}</option>@endforeach</select></label>
        <label class="field field-wide"><span>Description</span><textarea name="description">{{ old('description') }}</textarea></label>
        <label data-photo-drop class="field field-wide portfolio-drop-zone">
            <span data-photo-drop-label>Choose one photo (up to 20 MB)</span>
            <input data-photo-files type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            <img data-photo-preview alt="Selected portfolio photo preview" hidden loading="lazy" decoding="async">
        </label>
        <button class="button button-dark" type="submit">Add photo</button>
    </form>
</div>
</dialog>
<section class="panel">
    <div class="portfolio-manage-grid">
        @foreach($portfolioItems as $item)
            <article class="portfolio-manage-card">
                <img src="{{ $item->image_url }}" alt="{{ $item->title }}" loading="lazy" decoding="async">
                <div>
                    <strong>{{ $item->title }}</strong>
                    <span class="ai-tag">{{ $item->subject_label ?: 'Subject unavailable' }}</span>
                    @if($item->mood_label)
                        <span class="ai-tag">{{ $item->mood_label }}</span>
                    @endif
                    @if($item->color_profile)
                        <div class="ai-swatches">
                            @foreach($item->color_profile['swatches'] ?? [] as $swatch)
                                <i title="{{ $swatch['hex'] }}" style="background:{{ $swatch['hex'] }}"></i>
                            @endforeach
                        </div>
                    @endif
                    <form method="POST" action="{{ route('photographer.portfolio.subject', $item) }}">
                        @csrf
                        @method('PUT')
                        <label class="field">
                            <span>Edit subject</span>
                            <select name="category">
                                <option value="">Use detected subject</option>
                                @foreach(\App\Services\SubjectClassifierService::SUBJECTS as $subject)
                                    <option value="{{ $subject }}" @selected($item->category === $subject)>{{ $subject }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="button button-outline" type="submit">Save tag</button>
                    </form>
                    <form method="POST" action="{{ route('photographer.portfolio.delete', $item) }}">
                        @csrf
                        @method('DELETE')
                        <button class="button button-outline" type="submit">Remove</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
    @if($portfolioItems->isEmpty())
        <p>No portfolio photos yet.</p>
    @endif
</section>
