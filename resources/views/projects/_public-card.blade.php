@php
$donationsOpen = $project->isDonationOpen();
$applicationsOpen = $project->isApplicationOpen();
$projectDescription = $project->description ?: 'More information about this project will be available soon.';
$cover = $project->media->first(fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true));
$coverDataUri = $cover?->inlineDataUri();
$showAvailability = $showAvailability ?? true;
$showProjectActions = $showProjectActions ?? false;
$applicationActionOpen = $project->isApplicationOpen();
$canSubmitAssistanceApplication = auth()->user()?->can('submit assistance applications') ?? false;
$applyUrl = $showProjectActions
    && $applicationActionOpen
    && (auth()->guest() || $canSubmitAssistanceApplication)
        ? route('financial-assistance-applications.create', ['project' => $project])
        : null;
@endphp

<article x-data="{ descriptionOpen: false }"
    @class([
        'group flex h-full w-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md',
    ])>
    @if ($coverDataUri)
    <div @class(['relative w-full shrink-0 overflow-hidden bg-emerald-50', 'h-28' => $showProjectActions, 'h-40' => ! $showProjectActions])>
        <img src="{{ $coverDataUri }}" alt="Cover image for {{ $project->name }}" loading="lazy"
            class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @if ($showProjectActions)
            <span @class([
                'absolute left-2 top-2 inline-flex items-center gap-1 rounded-full px-2 py-1 text-[10px] font-semibold shadow-sm ring-1 ring-black/5',
                'bg-emerald-50/95 text-emerald-900' => $applicationsOpen,
                'bg-white/95 text-slate-600' => ! $applicationsOpen,
            ])>
                <span @class(['h-1.5 w-1.5 rounded-full', 'bg-emerald-500' => $applicationsOpen, 'bg-slate-400' => ! $applicationsOpen])></span>
                {{ $applicationsOpen ? 'Open' : 'Closed' }}
            </span>
        @endif
    </div>
    @else
    <div @class(['relative flex w-full shrink-0 items-center justify-center bg-emerald-50 text-emerald-800', 'h-28' => $showProjectActions, 'h-40' => ! $showProjectActions]) aria-hidden="true">
        <x-icon name="layers" class="h-10 w-10 opacity-50" />
        @if ($showProjectActions)
            <span @class([
                'absolute left-2 top-2 inline-flex items-center gap-1 rounded-full px-2 py-1 text-[10px] font-semibold shadow-sm ring-1 ring-black/5',
                'bg-emerald-50/95 text-emerald-900' => $applicationsOpen,
                'bg-white/95 text-slate-600' => ! $applicationsOpen,
            ])>
                <span @class(['h-1.5 w-1.5 rounded-full', 'bg-emerald-500' => $applicationsOpen, 'bg-slate-400' => ! $applicationsOpen])></span>
                {{ $applicationsOpen ? 'Open' : 'Closed' }}
            </span>
        @endif
    </div>
    @endif

    <div @class([
        'flex min-h-0 min-w-0 flex-1 flex-col',
        'p-2.5' => $showProjectActions,
        'p-4' => ! $showProjectActions,
    ])>
        <div class="flex items-start justify-between gap-2">
        <h3 @class([
            'line-clamp-2 text-xs font-bold leading-4 text-slate-900 transition-colors group-hover:text-emerald-900',
            'min-h-12' => ! $showProjectActions,
        ])>
            {{ $project->name }}
        </h3>
        @if ($showProjectActions)
            <a href="{{ route('public.projects.show', ['id' => $project->id]) }}"
                class="inline-flex min-h-6 shrink-0 items-center gap-1 rounded-md border border-slate-200 bg-white px-2 text-[10px] font-semibold text-slate-700 transition hover:border-emerald-700 hover:text-emerald-800">
                Details <x-icon name="arrow-right" class="h-3 w-3" />
            </a>
        @endif
        </div>

        @if ($showProjectActions && $project->category?->name)
            <p class="mt-0.5 truncate text-[10px] font-medium text-slate-500">{{ $project->category->name }}</p>
        @endif

        <p @class([
            'mt-1 line-clamp-3 text-[10px] leading-[1.35] text-slate-600',
            'min-h-10' => ! $showProjectActions,
        ])>
            {{ $projectDescription }}
        </p>

        {{-- @isset($currencyCode)
        <p class="mt-2 text-sm font-semibold text-emerald-900">
            {{ number_format((float) $project->target_fund_amount) }} {{ $currencyCode }}
        </p>
        @endisset --}}

        @if (\Illuminate\Support\Str::length($projectDescription) > 100)
        <button type="button" @click="descriptionOpen = true"
            class="mt-1 inline-flex items-center gap-1 self-start text-xs font-bold text-emerald-800 transition hover:gap-2 hover:text-emerald-700">
            See more

        </button>
        @endif

        @if ($showAvailability)
        <div class="mt-3 grid grid-cols-2 gap-2">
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
        @endif

        <div @class([
            'mt-auto flex flex-col border-t border-emerald-100',
            'pt-1.5' => $showProjectActions,
            'pt-3' => ! $showProjectActions,
        ])>
            @if ($showProjectActions)
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        disabled
                        title="{{ $donationsOpen ? 'Donation checkout is not configured' : 'Donations are closed' }}"
                        class="inline-flex min-h-8 items-center justify-center rounded-lg bg-emerald-900 px-2 py-1 text-[11px] font-semibold text-white opacity-70 transition hover:bg-emerald-800 sm:text-xs"
                    >
                        Donate
                    </button>
                    @if ($applyUrl)
                        <a
                            href="{{ $applyUrl }}"
                            class="inline-flex min-h-8 items-center justify-center rounded-lg bg-emerald-100 px-2 py-1 text-[11px] font-semibold text-emerald-900 transition hover:bg-emerald-200 sm:text-xs"
                        >
                            Apply
                        </a>
                    @else
                        <button
                            type="button"
                            disabled
                            title="{{ $applicationActionOpen ? 'Your account cannot submit assistance applications' : 'Applications are closed' }}"
                            class="inline-flex min-h-8 items-center justify-center rounded-lg bg-emerald-100 px-2 py-1 text-[11px] font-semibold text-emerald-900 opacity-60 sm:text-xs"
                        >
                            Apply
                        </button>
                    @endif
                </div>
            @endif

            <div class="{{ $showProjectActions ? 'hidden' : 'flex justify-end' }}">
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
