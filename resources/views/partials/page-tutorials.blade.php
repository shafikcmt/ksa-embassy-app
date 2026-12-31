{{-- Videos the Super Admin placed on this page. Nothing is printed when there are none. --}}
@php
    $placement = \App\Models\Tutorial::currentPlacement();
    $pageVideos = $placement ? \App\Models\Tutorial::at($placement) : collect();
@endphp
@if($pageVideos->isNotEmpty())
    @include('partials.video-player')
    <div class="vp-row" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px">
        @foreach($pageVideos as $video) @include('partials.video-link') @endforeach
    </div>
@endif
