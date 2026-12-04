@extends('layouts.app')
@section('title', 'Upload document')
@section('content')
    @php
        $isExternalLetter = old('document_category') === 'external'
            || (! old('document_category') && old('Types') === 'External Letter');
        $selectedType = old('Types', 'Internal Memo (Informational)');
    @endphp

    <div class="page-heading">
        <div>
            <div class="eyebrow mb-2">Documents</div>
            <h1>Upload document</h1>
            <p class="mb-0">Staff documents begin as drafts; Admin documents are approved immediately according to their type.</p>
        </div>
        <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">Back to documents</a>
    </div>

    <section class="card shadow-sm border-0">
        <div class="card-body p-4 p-lg-5">
            <form class="memo-upload-form" method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                @csrf
                <fieldset class="mb-4">
                    <legend class="form-label mb-2">Document category</legend>
                    <div class="category-toggle" role="radiogroup" aria-label="Document category">
                        <input class="btn-check" type="radio" name="document_category" id="category-internal" value="internal" autocomplete="off" @checked(! $isExternalLetter)>
                        <label class="btn category-option" for="category-internal"><i class="bi bi-journal-text me-2"></i>Internal Memo</label>
                        <input class="btn-check" type="radio" name="document_category" id="category-external" value="external" autocomplete="off" @checked($isExternalLetter)>
                        <label class="btn category-option" for="category-external"><i class="bi bi-envelope-paper me-2"></i>External Letter</label>
                    </div>
                </fieldset>

                <div class="row g-3">
                    <div class="col-12 memo-preset-column @if($isExternalLetter) is-collapsed @endif" id="memoPresetColumn" aria-hidden="{{ $isExternalLetter ? 'true' : 'false' }}">
                        <div class="memo-preset-inner">
                            <label class="form-label" for="MemoPreset">Memo Preset</label>
                            <select id="MemoPreset" class="form-select">
                                <option value="">Choose a preset or write a custom memo</option>
                                @foreach($memoPresets as $group => $presets)
                                    <optgroup label="{{ $group }}">
                                        @foreach($presets as $preset)
                                            <option value="{{ $preset['title'] }}" data-type="{{ $preset['type'] }}">{{ $preset['title'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                                <optgroup label="Custom">
                                    <option value="custom">Custom Internal Memo</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="Title">Title *</label>
                        <input id="Title" name="Title" class="form-control" value="{{ old('Title') }}" maxlength="255" placeholder="Enter a document title" required>
                    </div>
                    <div class="col-12 col-md-7">
                        <label class="form-label" for="Types">Document type *</label>
                        <select id="Types" name="Types" class="form-select" @disabled($isExternalLetter) required>
                            @foreach(['Internal Memo (Informational)', 'Internal Memo (Actionable)', 'External Letter'] as $type)
                                <option value="{{ $type }}" @disabled($type === 'External Letter' && ! $isExternalLetter) @selected($selectedType === $type || ($isExternalLetter && $type === 'External Letter'))>{{ $type }}</option>
                            @endforeach
                        </select>
                        <input id="ExternalLetterType" type="hidden" name="Types" value="External Letter" @disabled(! $isExternalLetter)>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="Description">Description</label>
                        <textarea id="Description" name="Description" class="form-control" rows="4" placeholder="Add any useful context for reviewers">{{ old('Description') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="file">Attachment</label>
                        <input id="file" name="file" type="file" class="form-control">
                        <div class="form-text">Maximum file size: 10 MB.</div>
                    </div>
                    <div class="col-12 d-flex flex-column flex-sm-row gap-2 pt-2">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-cloud-arrow-up me-1"></i>Upload and submit</button>
                        <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        .memo-upload-form .form-control,
        .memo-upload-form .form-select {
            border-color: var(--form-line);
            border-radius: 999px;
            background-color: var(--soft);
            padding-right: 18px;
            padding-left: 18px;
        }

        .memo-upload-form textarea.form-control {
            min-height: 120px;
            border-radius: 18px;
            padding: 14px 18px;
        }

        .memo-upload-form input[type="file"].form-control {
            padding: 7px 12px;
        }

        .category-toggle {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 5px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
        }

        .category-toggle .category-option {
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: var(--muted);
            padding: 10px 17px;
            font-size: .8rem;
        }

        .category-toggle .category-option:hover {
            background: var(--soft-hover);
            color: var(--ink);
        }

        .category-toggle .btn-check:checked + .category-option {
            background: var(--accent);
            color: var(--accent-ink);
        }

        .category-toggle .btn-check:focus-visible + .category-option {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .memo-preset-column {
            max-height: 120px;
            overflow: hidden;
            opacity: 1;
            transition: max-height .24s ease, opacity .2s ease, padding .24s ease, margin .24s ease;
        }

        .memo-preset-column.is-collapsed {
            max-height: 0;
            margin-top: -.5rem;
            margin-bottom: -.5rem;
            padding-top: 0;
            padding-bottom: 0;
            opacity: 0;
        }

        .memo-preset-inner {
            min-height: 0;
        }

        @media (prefers-reduced-motion: reduce) {
            .memo-preset-column {
                transition: none;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const categoryInputs = document.querySelectorAll('input[name="document_category"]');
            const presetColumn = document.getElementById('memoPresetColumn');
            const presetSelect = document.getElementById('MemoPreset');
            const titleInput = document.getElementById('Title');
            const typeSelect = document.getElementById('Types');
            const externalTypeOption = typeSelect.querySelector('option[value="External Letter"]');
            const externalTypeInput = document.getElementById('ExternalLetterType');

            const setCategory = (category, clearFields) => {
                const isExternal = category === 'external';

                presetColumn.classList.toggle('is-collapsed', isExternal);
                presetColumn.setAttribute('aria-hidden', String(isExternal));
                presetColumn.toggleAttribute('inert', isExternal);
                typeSelect.disabled = isExternal;
                externalTypeOption.disabled = !isExternal;
                externalTypeInput.disabled = !isExternal;

                if (clearFields) {
                    titleInput.value = '';
                    presetSelect.value = '';
                }

                if (isExternal) {
                    typeSelect.value = 'External Letter';
                } else if (clearFields) {
                    typeSelect.value = 'Internal Memo (Informational)';
                }
            };

            categoryInputs.forEach((input) => {
                input.addEventListener('change', () => {
                    if (input.checked) {
                        setCategory(input.value, true);
                    }
                });
            });

            presetSelect.addEventListener('change', () => {
                const selectedOption = presetSelect.selectedOptions[0];
                if (presetSelect.value === 'custom' || !presetSelect.value) {
                    titleInput.value = '';
                    typeSelect.value = 'Internal Memo (Informational)';
                    return;
                }

                titleInput.value = selectedOption.value;
                typeSelect.value = selectedOption.dataset.type;
            });

            const selectedCategory = document.querySelector('input[name="document_category"]:checked');
            setCategory(selectedCategory.value, false);
        });
    </script>
@endpush
