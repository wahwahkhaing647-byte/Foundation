@extends('layouts.public')

@section('title', 'Review Assistance Applications')

@section('content')
<section class="bg-[#f5f8f6] py-10 sm:py-14">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">Reviewer workspace</span>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Pending assistance applications</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Review applicant information and supporting documents before deciding.</p>
        </div>

        <div class="mt-7 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($applications->isEmpty())
            <div class="px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-slate-900">No pending applications</h2>
                <p class="mt-2 text-sm text-slate-600">New financial-assistance submissions will appear here.</p>
            </div>
            @else
            <div class="divide-y divide-slate-200">
                @foreach ($applications as $application)
                <a href="{{ route('financial-assistance-applications.show', $application) }}"
                    class="flex flex-col gap-3 p-5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="font-semibold text-slate-900">{{ $application->project?->name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $application->user?->name }}
                            <span class="mx-1 text-slate-300">·</span>
                            {{ $application->user?->email }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Submitted {{ $application->created_at?->format('M j, Y') }}</p>
                    </div>
                    <span class="inline-flex w-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                        {{ $currency->format($application->requested_amount) }} requested
                    </span>
                </a>
                @endforeach
            </div>
            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">{{ $applications->links() }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
