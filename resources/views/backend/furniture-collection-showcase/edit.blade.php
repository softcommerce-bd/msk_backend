@extends('backend.layouts.app')

@section('content')
    <div class="aiz-main-content">
        <div class="px-15px px-lg-25px">

            <div class="row align-items-center mb-4">
                <div class="col">
                    <h1 class="h3 mb-1">{{ translate('Furniture Collection Showcase') }}</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ translate('Dashboard') }}</a>
                            </li>
                            <li class="breadcrumb-item active">{{ translate('Furniture Collection Showcase') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="row">
                <div class="col-lg-8">
                    <form action="{{ route('furniture-collection-showcase.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0 h6 fw-600">
                                    <i class="las la-cog mr-2"></i>{{ translate('Showcase Settings') }}
                                </h5>
                            </div>
                            <div class="card-body">


                                <div class="form-group">
                                    <label class="form-label fw-600">
                                        {{ translate('Select Categories') }}
                                        <small class="text-danger">*</small>
                                    </label>
                                    <select class="form-control aiz-selectpicker" name="category_ids[]" multiple
                                        data-live-search="true" data-selected-text-format="count" data-actions-box="true"
                                        data-size="8" required>
                                        @foreach (\App\Models\Category::all() as $category)
                                            <option value="{{ $category->id }}"
                                                {{ in_array($category->id, $showcase->category_ids ?? []) ? 'selected' : '' }}>
                                                {{ $category->getTranslation('name') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small
                                        class="text-muted">{{ translate('Select multiple categories to display in this showcase section') }}</small>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="form-label">
                                            {{ translate('Short Description') }}
                                            <small class="text-muted">
                                                ({{ translate('e.g., "This is show when Selected Category have no short description"') }})
                                            </small>
                                        </label>

                                        <textarea name="short_description" class="form-control" rows="5" placeholder="{{ translate('Short description') }}">{{ old('short_description', $showcase->short_description) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 h6 fw-600">
                                <i class="las la-image mr-2"></i>{{ translate('Background Image') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">
                                    {{ translate('Background Image') }}
                                    <small class="text-muted">(1920x600)</small>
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
                                        <input type="hidden" name="background_image_id" class="selected-files"
                                               value="{{ $showcase->background_image_id }}">
                                    </div>
                                    <div class="file-preview box sm">
                                        @if ($showcase->backgroundImage)
                                            <div class="mt-2 position-relative d-inline-block">
                                                <img src="{{ uploaded_asset($showcase->backgroundImage->id) }}"
                                                     class="img-fluid rounded shadow-sm"
                                                     style="max-height: 150px;">
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> --}}

                        <div class="card shadow-sm mb-4">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <h6 class="mb-1 fw-600">{{ translate('Showcase Status') }}</h6>
                                        <p class="text-muted mb-0 small">
                                            {{ translate('Enable or disable this showcase section on your website') }}
                                        </p>
                                    </div>
                                    <div class="col-auto">
                                        <label class="aiz-switch aiz-switch-success mb-0">
                                            <input type="checkbox" name="is_active"
                                                {{ $showcase->is_active ? 'checked' : '' }}>
                                            <span class="slider round"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-right mb-5">
                            <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                                <i class="las la-save mr-2"></i>{{ translate('Update Showcase') }}
                            </button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm sticky-top" style="top: 20px; z-index: 100;">
                        <div class="card-header bg-primary text-white py-3">
                            <h5 class="mb-0 h6 fw-600">
                                <i class="las la-eye mr-2"></i>{{ translate('Preview Info') }}
                            </h5>
                        </div>
                        <div class="card-body p-3">
                            <div class="mb-3">
                                <small class="text-muted d-block mb-1">{{ translate('Short Description') }}</small>
                                <p class="mb-0 fw-600">{{ $showcase->short_description ?? translate('Not set') }}</p>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block mb-1">{{ translate('Selected Categories') }}</small>
                                <p class="mb-0 fw-600">
                                    {{ count($showcase->category_ids ?? []) }} {{ translate('categories selected') }}
                                </p>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted d-block mb-1">{{ translate('Status') }}</small>
                                <span class="badge badge-{{ $showcase->is_active ? 'success' : 'secondary' }} w-auto">
                                    {{ $showcase->is_active ? translate('Active') : translate('Inactive') }}
                                </span>
                            </div>
                            <div>
                                <small class="text-muted d-block mb-1">{{ translate('Last Updated') }}</small>
                                <p class="mb-0 fw-600">{{ $showcase->updated_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
