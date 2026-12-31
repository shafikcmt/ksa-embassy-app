@extends('layouts.super-admin-app')
@include('super-admin._forms')
@php $title = $tutorial->exists ? 'Edit tutorial' : 'Add tutorial'; $chosen = (array) old('placements', old('title') === null ? ($tutorial->placements ?? []) : []); @endphp
@section('page-title', $title)
@section('title', $title)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold">{{ $title }}</h5>
    <a href="{{ route('super-admin.tutorials.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<form method="POST" action="{{ $tutorial->exists ? route('super-admin.tutorials.update', $tutorial) : route('super-admin.tutorials.store') }}" class="card" style="max-width:820px">
    @csrf
    @if($tutorial->exists) @method('PUT') @endif
    <div class="card-body row">
        <div class="col-12">
            <label class="form-label" for="t-title">Title</label>
            <input id="t-title" name="title" class="form-control @error('title') is-invalid @enderror" maxlength="150" value="{{ old('title', $tutorial->title) }}" required>
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="t-url">Video link</label>
            <input id="t-url" type="url" name="video_url" class="form-control @error('video_url') is-invalid @enderror" maxlength="500" value="{{ old('video_url', $tutorial->video_url) }}" placeholder="https://www.youtube.com/watch?v=…" required>
            <div class="form-text">A YouTube link plays inside VisaDeskPro (Public or Unlisted, not Private). Facebook, Google Drive and other links open in a new tab.</div>
            @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="t-desc">Short description (optional)</label>
            <textarea id="t-desc" name="description" class="form-control" rows="2" maxlength="500">{{ old('description', $tutorial->description) }}</textarea>
        </div>
        <fieldset class="col-12">
            <legend class="form-label">Where to show it</legend>
            <div class="form-text" style="margin-bottom:.6rem">Every shown tutorial is on the agencies’ Help &amp; Tutorials page. Tick other places to show it there too.</div>
            <div class="row" style="gap:.6rem">
                @foreach(\App\Models\Tutorial::PLACEMENTS as $key => [$label])
                    <label class="col-6 col-md-4 form-check" style="cursor:pointer"><input class="form-check-input" type="checkbox" name="placements[]" value="{{ $key }}" @checked(in_array($key, $chosen, true))> {{ $label }}</label>
                @endforeach
            </div>
        </fieldset>
        <div class="col-6">
            <label class="form-label" for="t-order">Order</label>
            <input id="t-order" type="number" name="sort_order" class="form-control" min="0" max="9999" value="{{ old('sort_order', $tutorial->sort_order ?? 0) }}">
            <div class="form-text">Smaller numbers come first.</div>
        </div>
        <div class="col-6">
            <span class="form-label">Show to agencies</span>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" aria-label="Show to agencies" @checked(old('title') === null ? $tutorial->is_active : old('is_active'))>
            </div>
        </div>
        <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Save</button></div>
    </div>
</form>
@endsection
