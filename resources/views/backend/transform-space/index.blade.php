{{-- resources/views/backend/transform-space/index.blade.php --}}
@extends('backend.layouts.app')

@section('content')
<div class="aiz-main-wrapper">
    <div class="">
        <div class="aiz-main-content">
            <div class="px-15px px-lg-25px">
                
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-4">
                    <h1 class="h2 fw-700 mb-0">{{ translate('Transform Space Section') }}</h1>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0 h6">{{ translate('Transform Space Settings') }}</h5>
                            </div>
                            <div class="card-body">
                                <!-- Language Tabs -->
                                <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                                    @foreach (\App\Models\Language::all() as $key => $language)
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link {{ $key === 0 ? 'active' : '' }}" 
                                                    id="lang-{{ $language->code }}-tab" 
                                                    data-bs-toggle="tab" 
                                                    data-bs-target="#lang-{{ $language->code }}" 
                                                    type="button" 
                                                    role="tab">
                                                {{ $language->name }}
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>

                                <!-- Tab Content -->
                                <div class="tab-content" id="myTabContent">
                                    @foreach (\App\Models\Language::all() as $key => $language)
                                        @php
                                            $lang = $language->code;
                                            $images = json_decode(\App\Models\TransformSpaceSetting::getSetting('transform_space_images', $lang), true) ?? [];
                                        @endphp
                                        <div class="tab-pane fade {{ $key === 0 ? 'show active' : '' }}" 
                                             id="lang-{{ $lang }}" 
                                             role="tabpanel">
                                            
                                            <form action="{{ route('transform-space.update') }}" 
                                                  method="POST" 
                                                  enctype="multipart/form-data">
                                                @csrf
                                                <input type="hidden" name="lang" value="{{ $lang }}">

                                                <div class="bg-white p-3 p-sm-2rem">
                                                    <!-- Information -->
                                                    <div class="fs-11 d-flex mb-2rem">
                                                        <div>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16">
                                                                <path d="M8,16a8,8,0,1,1,8-8A8.024,8.024,0,0,1,8,16ZM8,1.333A6.667,6.667,0,1,0,14.667,8,6.686,6.686,0,0,0,8,1.333Z" fill="#9da3ae"/>
                                                                <circle cx="1" cy="1" r="1" transform="translate(8 3.333)" fill="#9da3ae"/>
                                                                <path d="M12.833,7.167a1.333,1.333,0,1,1,1.333-1.333A1.337,1.337,0,0,1,12.833,7.167Zm0-2a.63.63,0,0,0-.667.667.667.667,0,1,0,1.333,0A.63.63,0,0,0,12.833,5.167Z" transform="translate(-3.833 -1.5)" fill="#9da3ae"/>
                                                            </svg>
                                                        </div>
                                                        <div class="ml-2 text-gray">
                                                            <div class="mb-2">{{ translate('Recommended image size: 220px X 220px or higher') }}</div>
                                                            <div>{{ translate('Add minimum 6 images for smooth scrolling animation. Images will be displayed in a continuous sliding row.') }}</div>
                                                        </div>
                                                    </div>

                                                    <!-- Subheading -->
                                                    <div class="form-group">
                                                        <label class="form-label">{{ translate('Subheading') }}</label>
                                                        <input type="text" 
                                                               class="form-control" 
                                                               name="transform_space_subheading" 
                                                               value="{{ \App\Models\TransformSpaceSetting::getSetting('transform_space_subheading', $lang, 'Live more comfortably') }}"
                                                               placeholder="{{ translate('Live more comfortably') }}">
                                                    </div>

                                                    <!-- Heading -->
                                                    <div class="form-group">
                                                        <label class="form-label">{{ translate('Main Heading') }}</label>
                                                        <textarea class="form-control" 
                                                                  name="transform_space_heading" 
                                                                  rows="3"
                                                                  placeholder="{{ translate('Transform<br/>your space<br/>today') }}">{{ \App\Models\TransformSpaceSetting::getSetting('transform_space_heading', $lang, "Transform<br/>\nyour space<br/>\ntoday") }}</textarea>
                                                        <small class="text-muted">{{ translate('Use <br/> for line breaks') }}</small>
                                                    </div>

                                                    <!-- Box Color -->
                                                    <div class="form-group">
                                                        <label class="form-label">{{ translate('Center Box Color') }}</label>
                                                        <input type="color" 
                                                               class="form-control form-control-color" 
                                                               name="transform_space_box_color" 
                                                               value="{{ \App\Models\TransformSpaceSetting::getSetting('transform_space_box_color', $lang, '#8b3f24') }}">
                                                    </div>

                                                    <!-- Background Color -->
                                                    <div class="form-group">
                                                        <label class="form-label">{{ translate('Background Color') }}</label>
                                                        <input type="color" 
                                                               class="form-control form-control-color" 
                                                               name="transform_space_bg_color" 
                                                               value="{{ \App\Models\TransformSpaceSetting::getSetting('transform_space_bg_color', $lang, '#f7f2e8') }}">
                                                    </div>

                                                    <!-- Button Text -->
                                                    <div class="form-group">
                                                        <label class="form-label">{{ translate('Button Text') }}</label>
                                                        <input type="text" 
                                                               class="form-control" 
                                                               name="transform_space_button_text" 
                                                               value="{{ \App\Models\TransformSpaceSetting::getSetting('transform_space_button_text', $lang, 'Shop Deals') }}"
                                                               placeholder="{{ translate('Shop Deals') }}">
                                                    </div>

                                                    <!-- Button Link -->
                                                    <div class="form-group">
                                                        <label class="form-label">{{ translate('Button Link') }}</label>
                                                        <input type="text" 
                                                               class="form-control" 
                                                               name="transform_space_button_link" 
                                                               value="{{ \App\Models\TransformSpaceSetting::getSetting('transform_space_button_link', $lang, '#') }}"
                                                               placeholder="https://">
                                                    </div>

                                                    <!-- Images Section -->
                                                    <div class="mt-4">
                                                        <label class="form-label fw-600">{{ translate('Slider Images') }}</label>
                                                        <div class="transform-space-images-target">
                                                            @if (!empty($images))
                                                                @foreach ($images as $key => $image)
                                                                    <div class="p-3 p-md-4 mb-3 mb-md-2rem remove-parent" 
                                                                         style="border: 1px dashed #e4e5eb;">
                                                                        <div class="row gutters-5 align-items-end">
                                                                            <!-- Image -->
                                                                            <div class="col-md-8">
                                                                                <div class="form-group mb-md-0">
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
                                                                                               name="transform_space_images[]" 
                                                                                               class="selected-files" 
                                                                                               value="{{ $image }}">
                                                                                    </div>
                                                                                    <div class="file-preview box sm">
                                                                                        @if($image)
                                                                                            <div class="mt-2">
                                                                                                <img src="{{ asset('storage/' . $image) }}" 
                                                                                                     alt="Preview" 
                                                                                                     style="height: 80px; width: auto;">
                                                                                            </div>
                                                                                        @endif
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <!-- Remove Button -->
                                                                            <div class="col-md-auto">
                                                                                <div class="form-group mb-md-0">
                                                                                    <button type="button"
                                                                                            class="btn btn-icon btn-circle btn-sm btn-soft-danger"
                                                                                            data-toggle="remove-parent"
                                                                                            data-parent=".remove-parent">
                                                                                        <i class="las la-times"></i>
                                                                                    </button>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            @endif
                                                        </div>

                                                        <!-- Add More Button -->
                                                        <button type="button"
                                                                class="btn btn-block border hov-bg-soft-secondary fs-14 rounded-0 d-flex align-items-center justify-content-center mt-3"
                                                                style="background: #fcfcfc;" 
                                                                data-toggle="add-more"
                                                                data-content='
                                                                <div class="p-3 p-md-4 mb-3 mb-md-2rem remove-parent" style="border: 1px dashed #e4e5eb;">
                                                                    <div class="row gutters-5 align-items-end">
                                                                        <div class="col-md-8">
                                                                            <div class="form-group mb-md-0">
                                                                                <div class="input-group" data-toggle="aizuploader" data-type="image">
                                                                                    <div class="input-group-prepend">
                                                                                        <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                                                                                    </div>
                                                                                    <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                                                                                    <input type="hidden" name="transform_space_images[]" class="selected-files" value="">
                                                                                </div>
                                                                                <div class="file-preview box sm"></div>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-auto">
                                                                            <div class="form-group mb-md-0">
                                                                                <button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".remove-parent">
                                                                                    <i class="las la-times"></i>
                                                                                </button>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>'
                                                                data-target=".transform-space-images-target">
                                                            <i class="las la-2x text-success la-plus-circle"></i>
                                                            <span class="ml-2">{{ translate('Add New Image') }}</span>
                                                        </button>
                                                    </div>

                                                    <!-- Save Button -->
                                                    <div class="mt-4 text-right">
                                                        <button type="submit" 
                                                                class="btn btn-success w-230px btn-md rounded-2 fs-14 fw-700 shadow-success">
                                                            {{ translate('Save') }}
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Preview Section -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0 h6">{{ translate('Preview') }}</h5>
                            </div>
                            <div class="card-body">
                                <div class="p-3 text-center" style="background: #f7f2e8; border-radius: 8px;">
                                    <p class="text-sm text-gray-700 mb-2">Live more comfortably</p>
                                    <div class="position-relative bg-light p-3" style="border-radius: 8px;">
                                        <p class="text-muted small mb-0">{{ translate('Moving images will appear here') }}</p>
                                    </div>
                                    <div class="mt-3 p-4 text-white" style="background: #8b3f24; border-radius: 8px;">
                                        <h4 class="mb-2">Transform<br/>your space<br/>today</h4>
                                        <button class="btn btn-sm btn-light text-dark mt-2">Shop Deals</button>
                                    </div>
                                </div>
                                <small class="text-muted mt-2 d-block text-center">
                                    {{ translate('This is a basic preview. Actual design may vary.') }}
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

@section('styles')
<style>
    .form-control-color {
        width: 80px;
        height: 40px;
        padding: 5px;
    }
    .remove-parent {
        transition: all 0.3s ease;
    }
    .file-preview img {
        border-radius: 4px;
        object-fit: cover;
    }
</style>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Add any custom JavaScript for the transform space section
        console.log('Transform Space Settings loaded');
    });
</script>
@endsection