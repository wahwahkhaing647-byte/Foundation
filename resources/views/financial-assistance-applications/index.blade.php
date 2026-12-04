@extends('layouts.public')

@section('title', 'My Assistance Applications')

@section('content')
<section class="bg-[#f5f8f6] py-10 sm:py-14">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">Financial assistance</span>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">My applications</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">View your submitted applications and review status.</p>
            </div>
            <a href="{{ route('public.projects.index') }}"
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#163923]">
                Browse projects
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="mt-7 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($applications->isEmpty())
            <div class="px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-slate-900">No applications yet</h2>
                <p class="mt-2 text-sm text-slate-600">When you apply for project assistance, it will appear here.</p>
            </div>
            @else
            <div class="divide-y divide-slate-200">
                @foreach ($applications as $application)
                <a href="{{ route('financial-assistance-applications.show', $application) }}"
                    class="flex flex-col gap-3 p-5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="font-semibold text-slate-900">{{ $application->project?->name ?? 'Project' }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Requested {{ $currency->format($application->requested_amount) }}
                            <span class="mx-1 text-slate-300">·</span>
                            Submitted {{ $application->created_at?->format('M j, Y') }}
                        </p>
                    </div>
                    <span @class([
                        'inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-100 text-amber-900' => $application->status?->key === 'pending',
                        'bg-emerald-100 text-emerald-900' => $application->status?->key === 'approved',
                        'bg-rose-100 text-rose-900' => $application->status?->key === 'rejected',
                        'bg-slate-100 text-slate-700' => ! in_array($application->status?->key, ['pending', 'approved', 'rejected'], true),
                    ])>{{ $application->status?->label ?? 'Unknown' }}</span>
                </a>
                @endforeach
            </div>
            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">{{ $applications->links() }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
