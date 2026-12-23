@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'تعديل الصفحة' : 'Edit Page')

@section('content')
<div class="container-fluid p-0">

    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1" style="font-size: 0.8rem; color: var(--text-muted);">
                <a href="{{ route('admin.dashboard') }}" style="color: inherit; text-decoration: none;">{{ __('Dashboard') }}</a>
                <i class="fas fa-chevron-right text-xs" style="font-size: 0.65rem;"></i>
                <a href="{{ route('admin.pages.index') }}" style="color: inherit; text-decoration: none;">{{ __('Pages') }}</a>
                <i class="fas fa-chevron-right text-xs" style="font-size: 0.65rem;"></i>
                <span style="color: var(--text-main); font-weight: 600;">{{ __('Edit') }}</span>
            </div>
            <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin: 0;">
                <i class="fa-solid fa-pen-to-square text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'تعديل تفاصيل الصفحة' : 'Edit Page Details' }}
            </h1>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('pages.show', $page->slug) }}" target="_blank" class="btn btn-outline-info" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> {{ __('View live page') }}
            </a>
            <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-arrow-left me-1"></i> {{ __('Back to Pages') }}
            </a>
        </div>
    </div>

    <!-- Form -->
    <form action="{{ route('admin.pages.update', $page->id) }}" method="POST" id="pageForm">
        @csrf
        @method('PUT')

        <div class="admin-card p-4 mb-4">
            <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                <i class="fa-solid fa-file-lines text-primary me-2"></i> {{ __('Page Content & Settings') }}
            </h6>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label font-bold text-sm">{{ __('Title (Arabic)') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title_ar" id="title_ar" class="form-control" required value="{{ old('title_ar', $page->title_ar) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label font-bold text-sm">{{ __('Title (English)') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title_en" id="title_en" class="form-control" required value="{{ old('title_en', $page->title_en) }}">
                </div>
                <div class="col-12">
                    <label class="form-label font-bold text-sm">{{ __('Slug / Custom Link') }}</label>
                    <div class="input-group">
                        <span class="input-group-text" style="background: var(--bg-body); color: var(--text-muted); border-color: var(--border-light);">{{ url('/p/') }}/</span>
                        <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $page->slug) }}">
                    </div>
                    <small class="text-muted"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> {{ __('Be careful! Changing the slug will break old links.') }}</small>
                </div>
            </div>

            <!-- Content Tabs -->
            <ul class="nav nav-tabs mb-3 border-bottom" role="tablist" style="border-color: var(--border-light) !important;">
                <li class="nav-item">
                    <button class="nav-link active font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#contentAr" type="button" role="tab" style="border-bottom: 2px solid var(--primary) !important; color: var(--text-main);">
                        <i class="fa-solid fa-language me-1"></i> {{ __('Content (Arabic)') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#contentEn" type="button" role="tab" style="color: var(--text-muted);">
                        <i class="fa-solid fa-language me-1"></i> {{ __('Content (English)') }}
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="contentAr" role="tabpanel">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="pages-v2-translate-btn" data-editor-source="editor_ar" data-editor-target="editor_en" data-dir="en" title="ترجمة تلقائية للإنجليزية">
                            <i class="fa-solid fa-language"></i>
                            <span>ترجمة EN</span>
                            <span>🇬🇧</span>
                        </button>
                    </div>
                    <textarea name="content_ar" id="editor_ar" class="form-control" rows="10">{{ old('content_ar', $page->content_ar) }}</textarea>
                </div>
                <div class="tab-pane fade" id="contentEn" role="tabpanel">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="pages-v2-translate-btn" data-editor-source="editor_en" data-editor-target="editor_ar" data-dir="ar" title="ترجمة تلقائية للعربية">
                            <i class="fa-solid fa-language"></i>
                            <span>ترجمة AR</span>
                            <span>🇸🇦</span>
                        </button>
                    </div>
                    <textarea name="content_en" id="editor_en" class="form-control" rows="10">{{ old('content_en', $page->content_en) }}</textarea>
                </div>
            </div>
        </div>

        <!-- SEO Card -->
        <div class="admin-card p-4 mb-4">
            <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                <i class="fa-solid fa-magnifying-glass text-primary me-2"></i> {{ __('SEO Optimization') }}
            </h6>

            <div class="row g-4">
                <div class="col-md-6">
                    <h6 class="font-bold text-primary mb-3"><i class="fa-solid fa-globe me-1"></i> {{ __('Arabic Metadata') }}</h6>
                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ __('Meta Title') }}</label>
                        <input type="text" name="meta_title_ar" class="form-control" value="{{ old('meta_title_ar', $page->meta_title_ar) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ __('Meta Keywords') }}</label>
                        <input type="text" name="meta_keywords_ar" class="form-control" placeholder="كلمة1, كلمة2" value="{{ old('meta_keywords_ar', $page->meta_keywords_ar) }}">
                    </div>
                    <div>
                        <label class="form-label font-bold text-sm">{{ __('Meta Description') }}</label>
                        <textarea name="meta_description_ar" class="form-control" rows="3">{{ old('meta_description_ar', $page->meta_description_ar) }}</textarea>
                    </div>
                </div>

                <div class="col-md-6 border-start" style="border-color: var(--border-light) !important;">
                    <h6 class="font-bold text-primary mb-3"><i class="fa-solid fa-globe me-1"></i> {{ __('English Metadata') }}</h6>
                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ __('Meta Title') }}</label>
                        <input type="text" name="meta_title_en" class="form-control" value="{{ old('meta_title_en', $page->meta_title_en) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ __('Meta Keywords') }}</label>
                        <input type="text" name="meta_keywords_en" class="form-control" placeholder="word1, word2" value="{{ old('meta_keywords_en', $page->meta_keywords_en) }}">
                    </div>
                    <div>
                        <label class="form-label font-bold text-sm">{{ __('Meta Description') }}</label>
                        <textarea name="meta_description_en" class="form-control" rows="3">{{ old('meta_description_en', $page->meta_description_en) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary px-4">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary px-5 font-bold" style="background: var(--primary); border: none;">{{ __('Update Changes') }}</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/ckeditor/ckeditor.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const editors = {};
        if (typeof ClassicEditor !== 'undefined') {
            const elAr = document.querySelector('#editor_ar');
            if (elAr) {
                ClassicEditor.create(elAr, { language: 'ar', contentsLangDirection: 'rtl' })
                    .then(ed => { editors.editor_ar = ed; elAr.ckeditorInstance = ed; })
                    .catch(err => console.error(err));
            }
            const elEn = document.querySelector('#editor_en');
            if (elEn) {
                ClassicEditor.create(elEn, { language: 'en', contentsLangDirection: 'ltr' })
                    .then(ed => { editors.editor_en = ed; elEn.ckeditorInstance = ed; })
                    .catch(err => console.error(err));
            }
        }

        function performPagesTranslate($btn, text, targetLang, onDone) {
            const isToEn = targetLang === 'en';
            const cleaned = (text || '').trim();
            if (!cleaned || cleaned === '<p><br></p>') {
                if (window.Notify && Notify.warning) {
                    Notify.warning(isToEn ? 'يرجى كتابة نص للترجمة أولاً' : 'Please type text to translate first');
                }
                return;
            }
            const originalHtml = $btn.html();
            $btn.prop('disabled', true)
                .html('<i class="fa-solid fa-spinner fa-spin"></i><span>{{ __("جاري الترجمة") }}</span>');

            $.ajax({
                url: '{{ route("admin.translate") }}',
                type: 'POST',
                data: { text: cleaned, target: targetLang, _token: '{{ csrf_token() }}' },
                success: function (response) {
                    if (response.success) {
                        onDone(response.translated);
                        $btn.addClass('is-success')
                            .html('<i class="fa-solid fa-check"></i><span>{{ __("تمت الترجمة") }}</span>');
                        setTimeout(function () { $btn.removeClass('is-success').html(originalHtml); }, 2000);
                        if (window.Notify && Notify.success) {
                            Notify.success(isToEn ? 'تمت الترجمة بنجاح' : 'Translated successfully');
                        }
                    } else if (window.Notify && Notify.error) {
                        Notify.error(response.message || 'Translation failed');
                    }
                },
                error: function () {
                    if (window.Notify && Notify.error) {
                        Notify.error('Translation service error');
                    }
                },
                complete: function () {
                    $btn.prop('disabled', false);
                    if (!$btn.hasClass('is-success')) $btn.html(originalHtml);
                }
            });
        }

        $(document).on('click', '.pages-v2-translate-btn[data-editor-source]', function () {
            const $btn = $(this);
            const srcId = $btn.data('editor-source');
            const tgtId = $btn.data('editor-target');
            const targetLang = $btn.data('dir');
            const srcEl = document.getElementById(srcId);
            const tgtEl = document.getElementById(tgtId);
            const srcEd = editors[srcId] || (srcEl && srcEl.ckeditorInstance);
            const tgtEd = editors[tgtId] || (tgtEl && tgtEl.ckeditorInstance);
            const text = srcEd ? srcEd.getData() : (srcEl ? srcEl.value : '');
            performPagesTranslate($btn, text, targetLang, function (translated) {
                if (tgtEd) tgtEd.setData(translated);
                if (tgtEl) { tgtEl.value = translated; tgtEl.dispatchEvent(new Event('change')); }
            });
        });

        function attachPageFieldTranslateBtn($source, $target, targetLang) {
            if ($source.data('has-pages-translate')) return;
            const $label = $source.closest('.mb-3, [class*="col-"], div').find('> label.form-label').first();
            if (!$label.length) return;
            $source.data('has-pages-translate', true);
            $label.addClass('d-flex justify-content-between align-items-center flex-wrap gap-1');
            const isToEn = targetLang === 'en';
            const $btn = $('<button>', {
                type: 'button',
                class: 'pages-v2-translate-btn',
                title: isToEn ? 'ترجمة تلقائية للإنجليزية' : 'ترجمة تلقائية للعربية'
            }).html(
                '<i class="fa-solid fa-language"></i>' +
                '<span>' + (isToEn ? 'ترجمة EN' : 'ترجمة AR') + '</span>' +
                '<span>' + (isToEn ? '🇬🇧' : '🇸🇦') + '</span>'
            );
            $btn.on('click', function () {
                performPagesTranslate($btn, $source.val(), targetLang, function (translated) {
                    $target.val(translated).trigger('change');
                });
            });
            $label.append($btn);
        }

        $('input[name$="_ar"], textarea[name$="_ar"]').not('#editor_ar').each(function () {
            const $ar = $(this);
            const nameEn = $ar.attr('name').replace(/_ar$/, '_en');
            const $en = $('[name="' + nameEn + '"]').first();
            if ($en.length) {
                attachPageFieldTranslateBtn($ar, $en, 'en');
                attachPageFieldTranslateBtn($en, $ar, 'ar');
            }
        });
    });
</script>
<style>
    .pages-v2-translate-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border: none;
        border-radius: 20px;
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.2s ease;
        box-shadow: 0 1px 4px rgba(99, 102, 241, 0.25);
    }
    .pages-v2-translate-btn:hover {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        transform: translateY(-1px);
    }
    .pages-v2-translate-btn.is-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }
    .pages-v2-translate-btn:disabled {
        opacity: 0.75;
        cursor: wait;
    }
</style>
@endpush
