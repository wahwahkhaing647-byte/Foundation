@extends('layouts.public')

@section('title', $project->title)

@section('content')
<main class="bg-emerald-50">
    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}#ongoing-projects" class="text-sm font-semibold text-emerald-900 hover:text-emerald-700">← Back to projects</a>
        <article class="mt-5 rounded-3xl border border-emerald-900/10 bg-white p-6 shadow-sm sm:p-10">
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-lg bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $project->category }}</span>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $project->status === 'ongoing' ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-white' }}">{{ ucfirst($project->status) }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-bold tracking-tight text-emerald-950 sm:text-4xl">{{ $project->title }}</h1>
            <p class="mt-4 whitespace-pre-line text-base leading-7 text-slate-600">{{ $project->summary }}</p>

            @if ($project->status === 'ongoing')
                <div class="mt-7 rounded-2xl bg-emerald-50 p-5">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="font-medium text-emerald-900">{{ $project->window ?: 'Applications open' }}</span>
                        <span class="font-bold text-emerald-950">{{ $project->raised_percent }}% funded</span>
                    </div>
                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-emerald-200">
                        <div class="h-full rounded-full bg-emerald-800" style="width: {{ $project->raised_percent }}%"></div>
                    </div>
                </div>
            @endif

            @if ($project->period || $project->outcome || $project->note)
                <dl class="mt-8 grid gap-5 border-t border-slate-100 pt-6 sm:grid-cols-2">
                    @if ($project->period)
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Project period</dt><dd class="mt-1 text-sm text-slate-800">{{ $project->period }}</dd></div>
                    @endif
                    @if ($project->outcome)
                        <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Outcome</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->outcome }}</dd></div>
                    @endif
                    @if ($project->note)
                        <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Note</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $project->note }}</dd></div>
                    @endif
                </dl>
            @endif

            @if ($project->status === 'ongoing')
                <div class="mt-8 border-t border-slate-100 pt-6">
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">Apply or register <x-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
            @endif
        </article>
    </section>
</main>
@endsection
