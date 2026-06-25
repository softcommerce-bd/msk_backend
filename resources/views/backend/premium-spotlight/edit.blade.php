{{-- resources/views/backend/premium-spotlight/edit.blade.php --}}
@extends('backend.layouts.app')

@push('styles')
<style>
    .product-search-wrapper {
        position: relative;
    }
    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 0.375rem;
        max-height: 350px;
        overflow-y: auto;
        z-index: 1050;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    .search-result-item {
        display: flex;
        align-items: center;
        padding: 0.875rem 1rem;
        cursor: pointer;
        transition: background-color 0.15s;
        border-bottom: 1px solid #f3f4f6;
    }
    .search-result-item:last-child {
        border-bottom: none;
    }
    .search-result-item:hover {
        background-color: #f9fafb;
    }
    .selected-product {
        background: #f0fdf4;
        border: 2px solid #22c55e;
        border-radius: 0.5rem;
        padding: 1rem;
        margin-top: 0.75rem;
        position: relative;
    }
    .preview-container {
        background: linear-gradient(135deg, #f7f3ed 0%, #e8e0d5 100%);
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-top: 1rem;
    }
    .preview-spotlight-box {
        background: linear-gradient(135deg, #39352f 0%, #2d2924 100%);
        border-radius: 0.75rem;
        min-height: 400px;
        position: relative;
        overflow: hidden;
    }
    .product-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ef4444;
        color: white;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
    }
</style>
@endpush

@section('content')
<div class="aiz-main-content">
    <div class="px-15px px-lg-25px">
        
        <!-- Page Header -->
        <div class="row align-items-center mb-4">
            <div class="col">
                <h1 class="h3 mb-1">{{ translate('Premium Product Spotlight') }}</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ translate('Dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ translate('Premium Spotlight') }}</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Alert Messages -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="row">
            <!-- Form Column -->
            <div class="col-lg-8">
                <form action="{{ route('premium-spotlight.update', $spotlight) }}" 
                      method="POST" 
                      id="spotlightForm">
                    @csrf
                    @method('PUT')

                    <!-- Spotlight Settings Card -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 h6 fw-600">
                                <i class="las la-cog mr-2"></i>{{ translate('Spotlight Settings') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="form-row">
                                <!-- Offer Badge Text -->
                                <div class="form-group col-md-6">
                                    <label class="form-label">
                                        {{ translate('Offer Badge Text') }}
                                        <small class="text-muted">({{ translate('e.g., "Limited Time Offer"') }})</small>
                                    </label>
                                    <input type="text" 
                                           name="offer_title" 
                                           class="form-control" 
                                           value="{{ old('offer_title', $spotlight->offer_title) }}"
                                           placeholder="{{ translate('Limited Time Offer') }}">
                                </div>

                                <!-- Discount Text -->
                                <div class="form-group col-md-6">
                                    <label class="form-label">
                                        {{ translate('Discount Text') }}
                                        <small class="text-muted">({{ translate('e.g., "50% Off"') }})</small>
                                    </label>
                                    <input type="text" 
                                           name="discount_text" 
                                           class="form-control" 
                                           value="{{ old('discount_text', $spotlight->discount_text) }}"
                                           placeholder="{{ translate('50% Off') }}">
                                </div>
                            </div>

                            <div class="form-row">
                                <!-- Subtitle -->
                                <div class="form-group col-md-6">
                                    <label class="form-label">{{ translate('Subtitle') }}</label>
                                    <input type="text" 
                                           name="subtitle" 
                                           class="form-control" 
                                           value="{{ old('subtitle', $spotlight->subtitle) }}"
                                           placeholder="{{ translate('Selected Best Furniture') }}">
                                </div>

                                <!-- Button Text -->
                                <div class="form-group col-md-3">
                                    <label class="form-label">{{ translate('Button Text') }}</label>
                                    <input type="text" 
                                           name="button_text" 
                                           class="form-control" 
                                           value="{{ old('button_text', $spotlight->button_text) }}"
                                           placeholder="{{ translate('Shop Now') }}">
                                </div>

                                <!-- Button Link -->
                                <div class="form-group col-md-3">
                                    <label class="form-label">{{ translate('Button Link') }}</label>
                                    <input type="text" 
                                           name="button_link" 
                                           class="form-control" 
                                           value="{{ old('button_link', $spotlight->button_link) }}"
                                           placeholder="{{ translate('/collections/sale') }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Products Selection Card -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 h6 fw-600">
                                <i class="las la-box mr-2"></i>{{ translate('Select Products') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="form-row">
                                <!-- Left Product (Main) -->
                                <div class="form-group col-md-6">
                                    <label class="form-label fw-600">
                                        {{ translate('Left Product') }} 
                                        <small class="text-danger">*</small>
                                        <span class="badge badge-primary ml-2 w-auto">{{ translate('Left Section Show') }}</span>
                                    </label>
                                    <div class="product-search-wrapper">
                                        <div class="input-group">
                                            <input type="text" 
                                                   class="form-control product-search" 
                                                   placeholder="{{ translate('Search product by name or id') }}"
                                                   data-position="left"
                                                   autocomplete="off">
                                            <div class="input-group-append">
                                                <span class="input-group-text bg-soft-primary">
                                                    <i class="las la-search"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="search-results d-none" data-position="left"></div>
                                    </div>
                                    <input type="hidden" name="left_product_id" id="left_product_id" 
                                           value="{{ $spotlight->left_product_id }}">
                                    <div id="left_product_preview" class="mt-2">
                                        @if($spotlight->leftProduct)
                                            @include('backend.premium-spotlight.partials.product-card', [
                                                'product' => $spotlight->leftProduct,
                                                'position' => 'left'
                                            ])
                                        @endif
                                    </div>
                                </div>

                                <!-- Right Product -->
                                <div class="form-group col-md-6">
                                    <label class="form-label fw-600">
                                        {{ translate('Right Product') }}
                                        <span class="badge badge-secondary ml-2 w-auto">{{ translate('Right Section Show') }}</span>
                                    </label>
                                    <div class="product-search-wrapper">
                                        <div class="input-group">
                                            <input type="text" 
                                                   class="form-control product-search" 
                                                   placeholder="{{ translate('Search product by name or SKU...') }}"
                                                   data-position="right"
                                                   autocomplete="off">
                                            <div class="input-group-append">
                                                <span class="input-group-text bg-soft-primary">
                                                    <i class="las la-search"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="search-results d-none" data-position="right"></div>
                                    </div>
                                    <input type="hidden" name="right_product_id" id="right_product_id" 
                                           value="{{ $spotlight->right_product_id }}">
                                    <div id="right_product_preview" class="mt-2">
                                        @if($spotlight->rightProduct)
                                            @include('backend.premium-spotlight.partials.product-card', [
                                                'product' => $spotlight->rightProduct,
                                                'position' => 'right'
                                            ])
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Background Image Card (Using AizUploader) -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 h6 fw-600">
                                <i class="las la-image mr-2"></i>{{ translate('Background Image') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">
                                    {{ translate('Background Image') }}
                                    <small class="text-muted">(1920x800)</small>
                                </label>
                                <div class="col-md-9">
                                    <div class="input-group" data-toggle="aizuploader" data-type="image">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text bg-soft-secondary font-weight-medium">
                                                {{ translate('Browse') }}
                                            </div>
                                        </div>
                                        <div class="form-control file-amount">
                                            {{ translate('Choose File') }}
                                        </div>
                                        <input type="hidden" 
                                               name="background_image_id" 
                                               class="selected-files"
                                               value="{{ $spotlight->background_image_id }}">
                                    </div>
                                    <div class="file-preview box sm">
                                        @if($spotlight->backgroundImage)
                                            <div class="mt-2 position-relative d-inline-block">
                                                <img src="{{ uploaded_asset($spotlight->backgroundImage->id) }}" 
                                                     class="img-fluid rounded shadow-sm"
                                                     style="max-height: 150px;">
                                            </div>
                                        @endif
                                    </div>
                                    <small class="text-muted">
                                        {{ translate('This image will be used as background overlay in the dark section. Recommended size: 1920x800px.') }}
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Toggle Card -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="mb-1 fw-600">{{ translate('Spotlight Status') }}</h6>
                                    <p class="text-muted mb-0 small">
                                        {{ translate('Enable or disable this spotlight section on your website') }}
                                    </p>
                                </div>
                                <div class="col-auto">
                                    <label class="aiz-switch aiz-switch-success mb-0">
                                        <input type="checkbox" 
                                               name="is_active" 
                                               {{ $spotlight->is_active ? 'checked' : '' }}>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="text-right mb-5">
                        <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                            <i class="las la-save mr-2"></i>{{ translate('Update Spotlight') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Preview Column -->
            <div class="col-lg-4">
                <div class="card shadow-sm sticky-top" style="top: 20px; z-index: 100;">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0 h6 fw-600">
                            <i class="las la-eye mr-2"></i>{{ translate('Live Preview') }}
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="preview-container">
                            <div class="preview-spotlight-box p-4 text-center d-flex flex-column justify-content-center">
                                <!-- Background Image -->
                                <img id="preview-bg-image" src="{{ $spotlight->backgroundImage ? uploaded_asset($spotlight->backgroundImage->id) : '' }}" 
                                     class="position-absolute top-0 left-0 w-100 h-100 {{ $spotlight->backgroundImage ? '' : 'd-none' }}"
                                     style="object-fit: cover; opacity: 0.2;">
                                
                                <div class="position-relative" style="z-index: 1;">
                                    <!-- Offer Badge -->
                                    <span id="preview-offer-badge" class="badge badge-light badge-inline badge-lg px-3 py-2 mb-3 {{ $spotlight->offer_title ? '' : 'd-none' }}">
                                        {{ $spotlight->offer_title ?? '' }}
                                    </span>
                                    
                                    <!-- Discount Text -->
                                    <h2 id="preview-discount-text" class="text-white display-4 font-weight-light my-3 {{ $spotlight->discount_text ? '' : 'd-none' }}">
                                        {{ $spotlight->discount_text ?? '' }}
                                    </h2>
                                    
                                    <!-- Subtitle -->
                                    <p id="preview-subtitle" class="text-white-50 mb-4 {{ $spotlight->subtitle ? '' : 'd-none' }}">{{ $spotlight->subtitle ?? '' }}</p>
                                    
                                    <!-- CTA Button -->
                                    <button id="preview-btn-text" class="btn btn-light btn-lg px-5 shadow-sm">
                                        {{ $spotlight->button_text ?? translate('Shop Now') }}
                                    </button>
                                    
                                    <!-- Selected Products Mini Preview -->
                                    <div class="mt-4 pt-3 border-top border-white-20">
                                        <div class="row">
                                            <div id="preview-left-product" class="col-6 {{ $spotlight->leftProduct ? '' : 'd-none' }}">
                                                <small class="text-white-50 d-block mb-1">
                                                    {{ translate('Left Product') }}
                                                </small>
                                                <small id="preview-left-product-name" class="text-white d-block">
                                                    {{ $spotlight->leftProduct ? Str::limit($spotlight->leftProduct->name, 15) : '' }}
                                                </small>
                                            </div>
                                            
                                            <div id="preview-right-product" class="col-6 {{ $spotlight->rightProduct ? '' : 'd-none' }}">
                                                <small class="text-white-50 d-block mb-1">
                                                    {{ translate('Right Product') }}
                                                </small>
                                                <small id="preview-right-product-name" class="text-white d-block">
                                                    {{ $spotlight->rightProduct ? Str::limit($spotlight->rightProduct->name, 15) : '' }}
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Stats -->
                        <div class="p-3 bg-soft-primary">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted">{{ translate('Status') }}</small>
                                <span class="badge badge-{{ $spotlight->is_active ? 'success' : 'secondary' }} w-auto">
                                    {{ $spotlight->is_active ? translate('Active') : translate('Inactive') }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted">{{ translate('Last Updated') }}</small>
                                <small>{{ $spotlight->updated_at->diffForHumans() }}</small>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">{{ translate('Products Selected') }}</small>
                                <small>
                                    {{ ($spotlight->leftProduct ? 1 : 0) + ($spotlight->rightProduct ? 1 : 0) }} / 2
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
(function($) {
    var searchUrl = '{{ route("premium-search-products") }}';
    var placeholderImg = '{{ asset("assets/img/placeholder.jpg") }}';

    $('.product-search').on('input', function() {
        var input = $(this);
        var position = input.attr('data-position');
        var query = input.val().replace(/^\s+|\s+$/g, '');
        var container = $('.search-results[data-position="' + position + '"]');

        if (input.data('timeout')) {
            clearTimeout(input.data('timeout'));
        }

        if (query.length < 3) {
            container.addClass('d-none');
            return;
        }

        container.removeClass('d-none').html(
            '<div class="text-center p-3">' +
                '<div class="spinner-border spinner-border-sm text-primary" role="status">' +
                    '<span class="sr-only">Loading...</span>' +
                '</div>' +
                '<small class="d-block mt-1">{{ translate("Searching...") }}</small>' +
            '</div>'
        );

        var timeout = setTimeout(function() {
            $.ajax({
                url: searchUrl,
                method: 'GET',
                data: { q: query },
                success: function(response) {
                    container.empty();

                    if (!response || response.length === 0) {
                        container.html(
                            '<div class="text-center p-3 text-muted">' +
                                '<i class="las la-search la-2x mb-2 d-block"></i>' +
                                '{{ translate("No products found") }}' +
                            '</div>'
                        );
                        return;
                    }

                    $.each(response, function(i, product) {
                        var thumb = product.thumbnail_url || placeholderImg;

                        var item = $('<div>', { class: 'search-result-item' });
                        item.attr('data-position', position);
                        item.attr('data-product-id', product.id);
                        item.attr('data-product-name', product.name);
                        item.attr('data-thumbnail-url', thumb);

                        item.html(
                            '<img src="' + thumb + '" class="rounded mr-3" width="48" height="48" style="object-fit: cover;" onerror="this.src=\'' + placeholderImg + '\'">' +
                            '<div class="flex-grow-1 min-w-0">' +
                                '<h6 class="mb-0 text-truncate">' + escapeHtml(product.name) + '</h6>' +
                            '</div>' +
                            '<i class="las la-plus-circle text-primary ml-2" style="font-size:1.25rem"></i>'
                        );

                        container.append(item);
                    });
                },
                error: function() {
                    container.html(
                        '<div class="text-center p-3 text-danger">' +
                            '<i class="las la-exclamation-triangle mb-2 d-block"></i>' +
                            '{{ translate("Error searching products") }}' +
                        '</div>'
                    );
                }
            });
        }, 300);

        input.data('timeout', timeout);
    });

    $(document).on('click', '.search-result-item', function() {
        var item = $(this);
        var position = item.attr('data-position');
        var productId = item.attr('data-product-id');
        var productName = item.attr('data-product-name');
        var thumbnailUrl = item.attr('data-thumbnail-url');

        $('#' + position + '_product_id').val(productId);

        var html =
            '<div class="selected-product">' +
                '<div class="product-badge"><i class="las la-check"></i></div>' +
                '<div class="d-flex justify-content-between align-items-start mb-2">' +
                    '<h6 class="mb-0 pr-3">' + escapeHtml(productName) + '</h6>' +
                    '<button type="button" class="btn btn-sm btn-icon btn-soft-danger rounded-circle btn-remove-product" data-position="' + position + '" title="{{ translate("Remove") }}">' +
                        '<i class="las la-times"></i>' +
                    '</button>' +
                '</div>' +
                '<div class="d-flex align-items-center">' +
                    '<img src="' + thumbnailUrl + '" class="rounded mr-3" width="64" height="64" style="object-fit:cover;" onerror="this.src=\'' + placeholderImg + '\'">' +
                    '<div>' +
                        '<div class="mt-1">' +
                            '<small class="text-muted">{{ translate("Position") }}: ' + (position === 'left' ? '{{ translate("Main Featured") }}' : '{{ translate("Side Featured") }}') + '</small>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';

        $('#' + position + '_product_preview').html(html);
        $('.search-results[data-position="' + position + '"]').addClass('d-none').empty();
        $('.product-search[data-position="' + position + '"]').val('');
        updatePreviewProduct(position, productId, productName);
    });

    $(document).on('click', '.btn-remove-product', function() {
        var position = $(this).attr('data-position');
        $('#' + position + '_product_id').val('');
        $('#' + position + '_product_preview').empty();
        updatePreviewProduct(position, null, null);
        if (typeof AIZ !== 'undefined' && AIZ.plugins && AIZ.plugins.notify) {
            AIZ.plugins.notify('success', '{{ translate("Product removed successfully") }}');
        }
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.product-search-wrapper').length) {
            $('.search-results').addClass('d-none');
        }
    });

    // --- Live Preview ---
    function updatePreviewProduct(position, id, name) {
        if (id && name) {
            $('#preview-' + position + '-product').removeClass('d-none');
            $('#preview-' + position + '-product-name').text(name.length > 15 ? name.substring(0, 15) + '...' : name);
        } else {
            $('#preview-' + position + '-product').addClass('d-none');
            $('#preview-' + position + '-product-name').text('');
        }
    }

    $('[name="offer_title"]').on('input', function() {
        var val = $(this).val().trim();
        var $el = $('#preview-offer-badge');
        if (val) {
            $el.text(val).removeClass('d-none');
        } else {
            $el.addClass('d-none');
        }
    });

    $('[name="discount_text"]').on('input', function() {
        var val = $(this).val().trim();
        var $el = $('#preview-discount-text');
        if (val) {
            $el.text(val).removeClass('d-none');
        } else {
            $el.addClass('d-none');
        }
    });

    $('[name="subtitle"]').on('input', function() {
        var val = $(this).val().trim();
        var $el = $('#preview-subtitle');
        if (val) {
            $el.text(val).removeClass('d-none');
        } else {
            $el.addClass('d-none');
        }
    });

    $('[name="button_text"]').on('input', function() {
        var val = $(this).val().trim();
        $('#preview-btn-text').text(val || '{{ translate("Shop Now") }}');
    });

    (function() {
        var bgPreviewEl = document.querySelector('[data-toggle="aizuploader"] + .file-preview');
        if (bgPreviewEl) {
            new MutationObserver(function() {
                var $previewImg = $('.file-preview.box img');
                if ($previewImg.length > 0) {
                    $('#preview-bg-image').attr('src', $previewImg.attr('src')).removeClass('d-none');
                } else if (!$('input[name="background_image_id"]').val()) {
                    $('#preview-bg-image').addClass('d-none');
                }
            }).observe(bgPreviewEl, { childList: true, subtree: true });
        }
    })();

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
})(jQuery);
</script>
@endsection