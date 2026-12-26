@extends('layouts.app')

@inject('currency', 'App\Services\CurrencyService')
@inject('fundTotals', 'App\Services\ProjectFundTotals')
@php
$project = $project ?? $data ?? null;
$donationsOpen = $project->isDonationOpen() && ! $fundTotals->targetReached($project);
$applicationsOpen = $project->isApplicationOpen()
    && $fundTotals->availableBalanceCents($project) > 0;
@endphp

@section('title', 'Project details')
@section('description', 'Review project details and participation settings.')

@section('content')
@php
$projectImages = $project->media->filter(
    fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
);
$cover = $projectImages->first();
$additionalImages = $projectImages->skip(1);
$coverDataUri = $cover?->inlineDataUri();
@endphp

<div class="mb-4 flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
    <div class="min-w-0">
        <div
            class="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800">
            <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="transition hover:text-emerald-950">Projects</a>
            <x-icon name="arrow-right" class="h-3.5 w-3.5 rotate-0 text-slate-400" />
            <span class="text-slate-500">Project details</span>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $project->name }}</h1>
        <p class="mt-1 text-sm text-slate-600">
            <span class="font-mono">{{ $project->project_code }}</span>
            <span class="mx-1.5 text-slate-300">·</span>
            ID {{ $project->id }}
        </p>
    </div>

    <div class="flex shrink-0 flex-wrap items-center gap-2">
        <a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="btn-secondary min-h-10 px-4 py-2 text-sm">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to projects
        </a>
        @can('update', $project)
        <a href="{{ route('role.projects.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]) }}"
            class="btn-primary min-h-10 px-4 py-2 text-sm">
            <x-icon name="pencil" class="h-4 w-4" />
            Edit project
        </a>
        @endcan
        @can('complete', $project)
        <a href="{{ route('role.projects.completion-review', ['roleSlug' => request()->route('roleSlug'), 'project' => $project->id]) }}"
            class="btn-secondary min-h-10 px-4 py-2 text-sm">
            <x-icon name="check-circle" class="h-4 w-4" />
            Completion review
        </a>
        @endcan
    </div>
</div>

<div class="grid gap-4 xl:grid-cols-2">
    <section class="surface-card overflow-hidden p-3 sm:p-4" aria-label="Project media">
        @if ($coverDataUri)
        <img src="{{ $coverDataUri }}" alt="Cover image for {{ $project->name }}"
            class="max-h-[28rem] min-h-64 w-full rounded-xl bg-emerald-50 object-cover">
        @else
        <div
            class="flex min-h-64 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 via-emerald-50 to-teal-100 text-emerald-800">
            <x-icon name="layers" class="h-16 w-16 opacity-50" />
        </div>
        @endif

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-emerald-50/80 px-4 py-3">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-emerald-950">{{ $project->name }}</p>
                <p class="mt-0.5 text-xs text-emerald-800">Project cover image</p>
            </div>
            <span @class([ 'inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold'
                , 'bg-emerald-100 text-emerald-800'=> $project->status?->key === 'active',
                'bg-slate-100 text-slate-700' => $project->status?->key !== 'active',
                ])>
                <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-emerald-500'=> $project->status?->key === 'active',
                    'bg-slate-400' => $project->status?->key !== 'active',
                    ])></span>
                {{ $project->isCompleted() ? 'Completed' : ($project->status?->label ?? $project->status?->value ?? 'Unknown') }}
            </span>
        </div>

        @if ($additionalImages->isNotEmpty())
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($additionalImages as $image)
            @php($imageDataUri = $image->inlineDataUri())
            @if ($imageDataUri)
            <figure class="min-w-0">
                <img src="{{ $imageDataUri }}"
                    alt="Project photo {{ $loop->iteration + 1 }} for {{ $project->name }}"
                    class="h-28 w-full rounded-lg object-cover">
                <figcaption class="mt-1 truncate text-xs text-slate-500">
                    {{ $image->original_filename ?? 'Project photo' }}
                </figcaption>
            </figure>
            @endif
            @endforeach
        </div>
        @endif
    </section>

    <section class="surface-card p-4 sm:p-5" aria-label="Project information">
        <div class="mb-3 flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-semibold text-slate-950">Project information</h2>
                <p class="mt-1 text-xs text-slate-500">Funding, ownership, and participation dates</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800">
                <x-icon name="file-text" class="h-5 w-5" />
            </span>
        </div>

        <dl class="grid gap-x-5 sm:grid-cols-2">
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Project ID</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $project->id }}</dd>
            </div>
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Project code</dt>
                <dd class="mt-1 truncate font-mono text-sm font-semibold text-slate-900">{{ $project->project_code }}
                </dd>
            </div>
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Category</dt>
                <dd class="mt-1 truncate text-sm font-semibold text-slate-900" title="{{ $project->category?->name }}">
                    {{ $project->category?->name ?? '—' }}</dd>
                <dd class="text-xs text-slate-500">ID {{ $project->category_id }}</dd>
            </div>
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Created by</dt>
                <dd class="mt-1 truncate text-sm font-semibold text-slate-900" title="{{ $project->creator?->email }}">
                    {{ $project->creator?->email ?? '—' }}</dd>
                <dd class="text-xs text-slate-500">ID {{ $project->created_by }}</dd>
            </div>
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Project status</dt>
                <dd class="mt-1 flex flex-wrap items-center gap-2">
                    <span @class([ 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold'
                        , 'bg-emerald-50 text-emerald-700'=> $project->status?->key === 'active',
                        'bg-slate-100 text-slate-600' => $project->status?->key !== 'active',
                        ])>{{ $project->isCompleted() ? 'Completed' : ($project->status?->label ?? $project->status?->value ?? '—') }}</span>
                    <span class="text-xs text-slate-500">ID {{ $project->status_id }}</span>
                </dd>
            </div>
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Project dates</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $project->start_date?->format('M j, Y') ?? '—' }} <span
                        class="font-normal text-slate-400">to</span> {{ $project->end_date?->format('M j, Y') ?? '—' }}
                </dd>
                <dd class="mt-1">
                    <x-crud.status-badge :active="$donationsOpen" active-label="Donations open"
                        inactive-label="Donations closed" />
                </dd>
            </div>
            <div class="border-b border-slate-100 py-2.5">
                <dt class="text-xs font-medium text-slate-500">Application window</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $project->application_start_date?->format('M j, Y') ?? '—' }} <span
                        class="font-normal text-slate-400">to</span> {{ $project->application_deadline?->format('M j,
                    Y') ?? '—' }}
                </dd>
                <dd class="mt-1">
                    <x-crud.status-badge :active="$applicationsOpen" active-label="Applications open"
                        inactive-label="Applications closed" />
                </dd>
            </div>
        </dl>
    </section>
</div>

<div class="mt-4">
    <x-project-fund-summary :project="$project" :admin="true" />
</div>

@if ($project->isCompleted())
<section class="surface-card mt-4 border border-emerald-200 bg-emerald-50/60 p-4 sm:p-5"
    aria-label="Recorded project completion">
    <h2 class="text-base font-semibold text-emerald-950">Completion record</h2>
    <dl class="mt-3 grid gap-3 sm:grid-cols-3">
        <div>
            <dt class="text-xs font-medium text-emerald-800">Completed on</dt>
            <dd class="mt-1 text-sm font-semibold text-emerald-950">{{ $project->completed_at?->format('M j, Y g:i A') ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-emerald-800">Confirmed by</dt>
            <dd class="mt-1 text-sm font-semibold text-emerald-950">{{ $project->completer?->full_name ?? $project->completer?->email ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-emerald-800">Balance recorded at completion</dt>
            <dd class="mt-1 text-sm font-semibold text-emerald-950">{{ $currency->format($project->completion_balance ?? 0) }}</dd>
        </div>
    </dl>
</section>
@endif

<section class="surface-card mt-4 p-4 sm:p-5" aria-label="Project description">
    <div class="flex items-center gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
            <x-icon name="file-text" class="h-4 w-4" />
        </span>
        <h2 class="text-base font-semibold text-slate-950">Description</h2>
    </div>
    <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->description ?: 'No description
        provided.' }}</p>
</section>

<div class="mt-4 grid gap-3 sm:grid-cols-2">
    <section class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-4"
        aria-label="Created date">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
            <x-icon name="clock-3" class="h-5 w-5" />
        </span>
        <div class="min-w-0">
            <p class="text-xs font-medium text-slate-500">Created</p>
            <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $project->created_at?->format('M j, Y g:i
                A') ?? '—' }}</p>
        </div>
    </section>
    <section class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-4"
        aria-label="Last updated">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
            <x-icon name="activity" class="h-5 w-5" />
        </span>
        <div class="min-w-0">
            <p class="text-xs font-medium text-slate-500">Last updated</p>
            <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $project->updated_at?->format('M j, Y g:i
                A') ?? '—' }}</p>
        </div>
    </section>
</div>
@endsection