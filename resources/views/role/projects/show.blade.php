@extends('layouts.app')

@section('title', 'Project details')
@section('description', 'Review project details and participation settings.')

@section('content')
    <x-crud.page-heading
        title="{{ $project->name }}"
        description="Project code {{ $project->project_code }} · ID {{ $project->id }}"
        :back-url="route('role.projects.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="All projects"
    >
        @can('update', $project)
            <a href="{{ route('role.projects.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]) }}" class="btn-primary">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit project
            </a>
        @endcan
    </x-crud.page-heading>

    <x-crud.panel>
        <dl class="grid gap-x-8 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Project code</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $project->project_code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $project->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Category</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $project->category?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Target fund</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ number_format((float) $project->target_fund_amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Project status</dt>
                <dd class="mt-2">
                    <span @class([
                        'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium',
                        'bg-emerald-50 text-emerald-700' => $project->status?->key === 'active',
                        'bg-slate-100 text-slate-600' => $project->status?->key !== 'active',
                    ])>{{ $project->status?->label ?? $project->status?->value ?? '—' }}</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Donation availability</dt>
                <dd class="mt-2">
                    @if ($project->donationAvailability)
                        <x-crud.status-badge
                            :active="$project->donationAvailability->key === 'active'"
                            :active-label="$project->donationAvailability->label ?? $project->donationAvailability->value"
                            :inactive-label="$project->donationAvailability->label ?? $project->donationAvailability->value"
                        />
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Application availability</dt>
                <dd class="mt-2">
                    @if ($project->applicationAvailability)
                        <x-crud.status-badge
                            :active="$project->applicationAvailability->key === 'active'"
                            :active-label="$project->applicationAvailability->label ?? $project->applicationAvailability->value"
                            :inactive-label="$project->applicationAvailability->label ?? $project->applicationAvailability->value"
                        />
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Start date</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $project->start_date?->format('M j, Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">End date</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $project->end_date?->format('M j, Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Application window</dt>
                <dd class="mt-1 text-sm text-slate-700">
                    {{ $project->application_start_date?->format('M j, Y') ?? '—' }}
                    <span class="text-slate-400">to</span>
                    {{ $project->application_deadline?->format('M j, Y') ?? '—' }}
                </dd>
            </div>
            <div class="sm:col-span-2 xl:col-span-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->description ?: 'No description provided.' }}</dd>
            </div>
        </dl>
    </x-crud.panel>
@endsection
