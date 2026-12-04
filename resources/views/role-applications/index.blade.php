@extends('layouts.public')

@section('title', 'My Role Applications')
@section('description', 'Review the status and details of your role applications.')

@section('content')
{{-- <x-crud.page-heading title="My Role Applications"
    description="Track the decisions and information for your role requests.">
    <a href="{{ route('role.role-applications.create', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="btn-primary">
        <x-icon name="plus" class="h-4 w-4" />
        Apply for another role
    </a>
</x-crud.page-heading> --}}

@if (session('success'))
<div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
    {{ session('success') }}
</div>
@endif

<div class="space-y-5">
    @forelse ($applications as $application)
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    {{ \Illuminate\Support\Str::headline($application->requestedRole->name) }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">Application #{{ $application->id }}</p>
            </div>
            <x-crud.status-badge :active="$application->status?->key === 'approved'"
                :active-label="$application->status?->label ?? $application->status?->value ?? 'Pending'"
                :inactive-label="$application->status?->label ?? $application->status?->value ?? 'Pending'" />
        </div>

        <div class="mt-5 grid gap-5 border-t border-slate-100 pt-5 md:grid-cols-2">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Reason for applying</h3>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->request_reason }}
                </p>
            </div>
            @if ($application->detail)
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Background</h3>
                <dl class="mt-2 space-y-2 text-sm text-slate-700">
                    @if ($application->detail->organization_name)
                    <div>
                        <dt class="inline font-medium">Organization:</dt>
                        <dd class="inline">{{ $application->detail->organization_name }}</dd>
                    </div>
                    @endif
                    @if ($application->detail->job_title)
                    <div>
                        <dt class="inline font-medium">Job title:</dt>
                        <dd class="inline">{{ $application->detail->job_title }}</dd>
                    </div>
                    @endif
                    @if ($application->detail->years_of_experience !== null)
                    <div>
                        <dt class="inline font-medium">Experience:</dt>
                        <dd class="inline">{{ $application->detail->years_of_experience }} years</dd>
                    </div>
                    @endif
                    @if ($application->detail->education)
                    <div>
                        <dt class="inline font-medium">Education:</dt>
                        <dd class="inline">{{ $application->detail->education }}</dd>
                    </div>
                    @endif
                    @if ($application->detail->experience_summary)
                    <p class="whitespace-pre-line leading-6">{{ $application->detail->experience_summary }}</p>
                    @endif
                </dl>
            </div>
            @endif
        </div>

        @if ($application->documents->isNotEmpty())
        <div class="mt-5 border-t border-slate-100 pt-5">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Supporting documents</h3>
            <ul class="mt-2 flex flex-wrap gap-3">
                @foreach ($application->documents as $document)
                <li>
                    <a href="{{ route('role.role-applications.documents.download', [
                        'roleSlug' => request()->route('roleSlug'),
                        'roleRequestApplication' => $application,
                        'document' => $document,
                    ]) }}" class="text-sm font-semibold text-emerald-800 underline-offset-2 hover:underline">
                        {{ $document->documentType?->label ?? $document->original_filename }}
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        @if ($application->review_note)
        <div class="mt-5 rounded-xl bg-slate-50 p-4">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Review note</h3>
            <p class="mt-1 text-sm leading-6 text-slate-700">{{ $application->review_note }}</p>
        </div>
        @endif
    </article>
    @empty
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
        <h2 class="text-base font-semibold text-slate-900">No applications yet</h2>
        <p class="mt-2 text-sm text-slate-600">Your role applications and their review status will appear here.</p>
        <a href="{{ route('role.role-applications.create', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="btn-primary mt-5">
            Apply for a role
        </a>
    </div>
    @endforelse
</div>

@if ($applications->hasPages())
<div class="mt-6">{{ $applications->links() }}</div>
@endif
@endsection