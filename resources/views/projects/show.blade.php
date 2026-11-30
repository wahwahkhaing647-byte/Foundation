@extends('layouts.app')

@section('title', $project->title)
@section('description', 'Project details and publication information.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('role.projects.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">← Back to projects</a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">{{ $project->title }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $project->category }} · {{ ucfirst($project->status) }}</p>
        </div>
        <div class="flex gap-2">
            @if ($project->is_published)
                <a href="{{ $project->url }}" class="btn-secondary"><x-icon name="external-link" class="h-4 w-4" /> Public page</a>
            @endif
            <a href="{{ route('role.projects.edit', $project) }}" class="btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
        </div>
    </div>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Public URL slug</dt><dd class="mt-1 font-mono text-sm text-slate-800">{{ $project->slug }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Visibility</dt><dd class="mt-1 text-sm font-semibold {{ $project->is_published ? 'text-emerald-700' : 'text-amber-700' }}">{{ $project->is_published ? 'Published' : 'Draft' }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Funding progress</dt><dd class="mt-1 text-sm text-slate-800">{{ $project->raised_percent }}%</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Application window</dt><dd class="mt-1 text-sm text-slate-800">{{ $project->window ?: '—' }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Project period</dt><dd class="mt-1 text-sm text-slate-800">{{ $project->period ?: '—' }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Created</dt><dd class="mt-1 text-sm text-slate-800">{{ $project->created_at?->format('M j, Y H:i') ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Summary</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->summary }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Outcome</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->outcome ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Additional note</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->note ?: '—' }}</dd></div>
        </dl>
    </div>

    <form method="POST" action="{{ route('role.projects.destroy', $project) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-secondary text-rose-600 hover:bg-rose-50" onclick="return confirm('Delete this project?')">Delete project</button>
    </form>
</section>
@endsection
