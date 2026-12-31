@extends('layouts.agency-app')
@section('title', 'Help & Tutorials')
@section('page-title', 'Help & Tutorials')

@section('content')
@include('partials.video-player')
<style>
    .hp-card{border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:20px;margin-bottom:20px}
    .hp-card h2{margin:0 0 12px;font-size:18px;font-weight:700;color:#0f172a}
    .hp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:16px}
    .hp-v{border:1px solid #e2e8f0;border-radius:12px;padding:16px}
    .hp-v h3{margin:0 0 4px;font-size:15.5px;font-weight:700;color:#0f172a}
    .hp-v p{margin:0 0 12px;color:#64748b;font-size:14px}
</style>
<x-ui.page-header title="Help & Tutorials" subtitle="Learn how to use VisaDeskPro" icon="bi-question-circle" />

<section class="hp-card">
    <h2>Video tutorials</h2>
    @if($tutorials->isEmpty())
        <p style="margin:0;color:#64748b">Videos will be added here soon.</p>
    @else
        <div class="hp-grid">
            @foreach($tutorials as $video)
                <div class="hp-v">
                    <h3>{{ $video->title }}</h3>
                    @if($video->description)<p>{{ $video->description }}</p>@endif
                    @include('partials.video-link', ['text' => 'Watch video'])
                </div>
            @endforeach
        </div>
    @endif
</section>

@if($usesExtension)
<section class="hp-card" id="extension">
    <h2>Browser extension install</h2>
    @include('partials.extension-steps')
</section>
@endif
@endsection
