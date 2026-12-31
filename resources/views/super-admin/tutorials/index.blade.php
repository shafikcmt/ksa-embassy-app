@extends('layouts.super-admin-app')
@include('super-admin._forms')
@section('title', 'Tutorials')
@section('page-title', 'Tutorials')

@section('content')
<x-ui.page-header title="Tutorials" subtitle="Videos that teach agencies how to use the system, and where they appear" icon="bi-play-btn">
    <x-slot:actions>
        <x-ui.button :href="route('super-admin.tutorials.create')" class="cursor-pointer"><i class="bi bi-plus-lg"></i> Add Tutorial</x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

@unless($extensionReady)
    <div class="alert d-flex flex-wrap align-items-center justify-content-between gap-2" style="margin-bottom:1rem;background:#fffbeb;border-color:#fde68a;color:#92400e">
        <span><strong>No extension install video yet.</strong> Agencies see the written steps only. Add the video link and it appears in the install guide.</span>
        <a class="btn btn-sm btn-primary" href="{{ route('super-admin.tutorials.create', ['placement' => \App\Models\Tutorial::EXTENSION]) }}">Add extension video</a>
    </div>
@endunless

<div class="card">
    <div class="card-body table-responsive">
        <table class="table">
            <thead><tr><th>Order</th><th>Title</th><th>Shown on</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($tutorials as $t)
                <tr>
                    <td>{{ $t->sort_order }}</td>
                    <td><strong>{{ $t->title }}</strong><br><a class="btn-link" style="font-size:.8rem;word-break:break-all" href="{{ $t->video_url }}" target="_blank" rel="noopener noreferrer">{{ $t->video_url }}</a></td>
                    <td><span class="badge">Help &amp; Tutorials</span> @foreach($t->placementLabels() as $label)<span class="badge">{{ $label }}</span> @endforeach</td>
                    <td><span class="badge {{ $t->is_active ? 'text-success' : '' }}">{{ $t->is_active ? 'Shown' : 'Hidden' }}</span></td>
                    <td style="white-space:nowrap" class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('super-admin.tutorials.edit', $t) }}">Edit</a>
                        <form method="POST" action="{{ route('super-admin.tutorials.destroy', $t) }}" style="display:inline" onsubmit="return confirm('Delete this tutorial?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-secondary text-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:2rem;color:#64748b">No tutorials yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
