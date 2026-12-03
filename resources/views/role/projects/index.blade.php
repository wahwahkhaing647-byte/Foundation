@extends('layouts.app')

@section('title', 'Projects')
@section('description', 'Manage project funding, availability, and timelines.')

@section('content')
    <x-crud.page-heading
        title="Projects"
        description="Create and maintain the projects published to your community."
    >
        @can('create', \App\Models\Project::class)
            <a href="{{ route('role.projects.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                New project
            </a>
        @endcan
    </x-crud.page-heading>

    <x-crud.error-summary />

    <form method="GET" action="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="surface-card mb-5 grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="relative min-w-0">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                class="input-control pl-9" placeholder="Search code, name or category" aria-label="Search projects">
        </div>
        <select name="category_id" class="input-control" aria-label="Filter by category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <select name="status_id" class="input-control" aria-label="Filter by project status">
            <option value="">All project statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>
                    {{ $status->label ?? $status->value }}
                </option>
            @endforeach
        </select>
        <select name="donation_availability_id" class="input-control" aria-label="Filter by donation availability">
            <option value="">Any donation availability</option>
            @foreach ($availabilityOptions as $availability)
                <option value="{{ $availability->id }}" @selected((string) ($filters['donation_availability_id'] ?? '') === (string) $availability->id)>
                    {{ $availability->label ?? $availability->value }}
                </option>
            @endforeach
        </select>
        <select name="application_availability_id" class="input-control" aria-label="Filter by application availability">
            <option value="">Any application availability</option>
            @foreach ($availabilityOptions as $availability)
                <option value="{{ $availability->id }}" @selected((string) ($filters['application_availability_id'] ?? '') === (string) $availability->id)>
                    {{ $availability->label ?? $availability->value }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary">Apply filters</button>
        <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Clear</a>
    </form>

    <section class="surface-card overflow-hidden" aria-label="Project list">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">All projects</h2>
            <p class="text-xs text-slate-500">{{ number_format($projects->total()) }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[1150px] divide-y divide-slate-100 text-sm">
                <thead class="table-heading">
                    <tr>
                        <th scope="col" class="px-4 py-3">ID</th>
                        <th scope="col" class="px-4 py-3">Project code</th>
                        <th scope="col" class="px-4 py-3">Name</th>
                        <th scope="col" class="px-4 py-3">Category</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Donation</th>
                        <th scope="col" class="px-4 py-3">Applications</th>
                        <th scope="col" class="px-4 py-3">Start date</th>
                        <th scope="col" class="px-4 py-3">End date</th>
                        <th scope="col" class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($projects as $project)
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $project->id }}</td>
                            <td class="whitespace-nowrap px-4 py-4 font-mono text-xs font-medium text-slate-700">{{ $project->project_code }}</td>
                            <td class="max-w-56 px-4 py-4 font-medium text-slate-900">
                                <span class="line-clamp-2">{{ $project->name }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $project->category?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $project->status?->key === 'active',
                                    'bg-slate-100 text-slate-600' => $project->status?->key !== 'active',
                                ])>{{ $project->status?->label ?? $project->status?->value ?? '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($project->donationAvailability)
                                    <x-crud.status-badge
                                        :active="$project->donationAvailability->key === 'active'"
                                        :active-label="$project->donationAvailability->label ?? $project->donationAvailability->value"
                                        :inactive-label="$project->donationAvailability->label ?? $project->donationAvailability->value"
                                    />
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($project->applicationAvailability)
                                    <x-crud.status-badge
                                        :active="$project->applicationAvailability->key === 'active'"
                                        :active-label="$project->applicationAvailability->label ?? $project->applicationAvailability->value"
                                        :inactive-label="$project->applicationAvailability->label ?? $project->applicationAvailability->value"
                                    />
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $project->start_date?->format('M j, Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $project->end_date?->format('M j, Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    @can('view', $project)
                                        <a href="{{ route('role.projects.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]) }}"
                                            class="icon-button" aria-label="View {{ $project->name }}" title="View">
                                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('update', $project)
                                        <a href="{{ route('role.projects.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]) }}"
                                            class="icon-button" aria-label="Edit {{ $project->name }}" title="Edit">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $project)
                                        <x-crud.delete-button
                                            :action="route('role.projects.destroy', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id])"
                                            :aria-label="'Delete ' . $project->name"
                                            title="Delete project?"
                                            message="This will permanently remove the project."
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <x-crud.empty-state
                                    icon="layers"
                                    title="No projects found"
                                    description="Try changing your filters or create a project to get started."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($projects->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $projects->links() }}</div>
        @endif
    </section>
@endsection
