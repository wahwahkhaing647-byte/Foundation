@php
$donationsOpen = $project->donationAvailability?->key === 'active';
$applicationsOpen = $project->applicationAvailability?->key === 'active';
$projectDescription = $project->description ?: 'More information about this project will be available soon.';
@endphp

<article x-data="{ descriptionOpen: false }"
    class="flex h-[380px] w-full flex-col overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
    @if ($project->media->isNotEmpty())
    <img src="{{ route('public.projects.cover', ['id' => $project->id]) }}" alt="Cover image for {{ $project->name }}"
        loading="lazy" class="h-40 w-full shrink-0 bg-emerald-50 object-cover">
    @else
    <div class="flex h-40 w-full shrink-0 items-center justify-center bg-emerald-50 text-emerald-800"
        aria-hidden="true">
        <x-icon name="layers" class="h-12 w-12 opacity-60" />
    </div>
    @endif

    <div class="flex min-h-0 flex-1 flex-col p-4">
        <h3 class="line-clamp-2 min-h-12 text-lg font-bold leading-snug text-slate-900">
            {{ $project->name }}
        </h3>

        <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-slate-600">
            {{ $projectDescription }}
        </p>

        @if (\Illuminate\Support\Str::length($projectDescription) > 100)
        <button type="button" @click="descriptionOpen = true"
            class="mt-1 inline-flex items-center gap-1 self-start text-xs font-bold text-emerald-800 transition hover:gap-2 hover:text-emerald-700">
            See more

        </button>
        @endif

        <div class="mt-auto">
            <div class="grid grid-cols-2 gap-2">
                <span
                    @class([ 'inline-flex min-h-7 items-center justify-center whitespace-nowrap rounded-full px-2 py-1 text-[11px] font-semibold'
                    , 'bg-emerald-100 text-emerald-800'=> $donationsOpen,
                    'bg-slate-100 text-slate-600' => ! $donationsOpen,
                    ])>
                    Donations: {{ $donationsOpen ? 'Open' : 'Closed' }}
                </span>
                <span
                    @class([ 'inline-flex min-h-7 items-center justify-center whitespace-nowrap rounded-full px-2 py-1 text-[11px] font-semibold'
                    , 'bg-emerald-100 text-emerald-800'=> $applicationsOpen,
                    'bg-slate-100 text-slate-600' => ! $applicationsOpen,
                    ])>
                    Applications: {{ $applicationsOpen ? 'Open' : 'Closed' }}
                </span>
            </div>

            <div class="mt-3 flex justify-end border-t border-emerald-100 pt-3">
                <a href="{{ route('public.projects.show', ['id' => $project->id]) }}"
                    class="inline-flex items-center gap-2 text-sm font-bold text-emerald-900 transition hover:gap-3 hover:text-emerald-700">
                    View Details
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </div>
    </div>

    @if (\Illuminate\Support\Str::length($projectDescription) > 100)
    <template x-teleport="body">
        <div x-show="descriptionOpen" x-transition.opacity @click.self="descriptionOpen = false"
            @keydown.escape.window="descriptionOpen = false"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-4" role="dialog"
            aria-modal="true" aria-labelledby="project-description-{{ $project->id }}">
            <section class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <h2 id="project-description-{{ $project->id }}" class="text-xl font-bold text-slate-900">
                        {{ $project->name }}
                    </h2>
                    <button type="button" @click="descriptionOpen = false"
                        class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                        aria-label="Close description">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-4 max-h-[60vh] overflow-y-auto whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $projectDescription }}
                </p>
            </section>
        </div>
    </template>
    @endif
</article>