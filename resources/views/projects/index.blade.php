@extends('layouts.app')

@section('title', 'Projects')
@section('description', 'Create and manage public project listings.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Project catalog</h2>
            <p class="mt-1 text-sm text-slate-500">Manage ongoing programs and completed project reports.</p>
        </div>
        <a class="btn-primary" href="{{ route('role.projects.create') }}"><x-icon name="plus" class="h-4 w-4" /> Add project</a>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="surface-card p-4"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">All projects</p><p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $totalCount }}</p></div>
        <div class="surface-card p-4"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">Ongoing</p><p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600">{{ $ongoingCount }}</p></div>
        <div class="surface-card p-4"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">Completed</p><p class="mt-2 text-2xl font-semibold tabular-nums text-slate-600">{{ $completedCount }}</p></div>
    </div>

    <form method="GET" action="{{ route('role.projects.index') }}" class="surface-card grid gap-3 p-4 sm:grid-cols-[1fr_12rem_auto]">
        <input type="search" name="search" value="{{ request('search') }}" class="input-control" placeholder="Search title, category or slug" aria-label="Search projects">
        <select name="status" class="input-control" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="ongoing" @selected(request('status') === 'ongoing')>Ongoing</option>
            <option value="completed" @selected(request('status') === 'completed')>Completed</option>
        </select>
        <button type="submit" class="btn-secondary">Filter</button>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($projects->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left">
                    <thead><tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3.5 font-medium sm:px-6">Project</th>
                        <th class="px-5 py-3.5 font-medium">Category</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 font-medium">Visibility</th>
                        <th class="px-5 py-3.5 text-right font-medium sm:px-6">Actions</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($projects as $project)
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="px-5 py-4 sm:px-6"><a href="{{ route('role.projects.show', $project) }}" class="text-sm font-semibold text-slate-800 hover:text-indigo-700">{{ $project->title }}</a><p class="mt-0.5 text-xs text-slate-500">{{ $project->slug }}</p></td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $project->category }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $project->status === 'ongoing' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($project->status) }}</span></td>
                            <td class="px-5 py-4">@if ($project->is_published)<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Published</span>@else<span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Draft</span>@endif</td>
                            <td class="px-5 py-4 sm:px-6"><div class="flex items-center justify-end gap-1.5">
                                @if ($project->is_published)
                                    <a class="icon-button" href="{{ $project->url }}" aria-label="View public project"><x-icon name="eye" class="h-4 w-4" /></a>
                                @endif
                                <a class="icon-button" href="{{ route('role.projects.edit', $project) }}" aria-label="Edit {{ $project->title }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                                <x-crud.delete-button
                                    :action="route('role.projects.destroy', $project)"
                                    title="Delete project?"
                                    :message="'Are you sure you want to delete ' . $project->title . '?'"
                                    :aria-label="'Delete ' . $project->title"
                                />
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $projects->links() }}</div>
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="folder-plus" class="h-6 w-6" /></span>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">No projects found</h3>
                <p class="mt-1 text-sm text-slate-500">Create a project to start building your public program catalog.</p>
                <a class="btn-primary mt-5" href="{{ route('role.projects.create') }}"><x-icon name="plus" class="h-4 w-4" /> Add project</a>
            </div>
        @endif
    </div>
</section>
@endsection
