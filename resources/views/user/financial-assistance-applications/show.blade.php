@extends('layouts.public')

@section('title', 'My Financial Assistance Application')
@section('description', 'View your request, its status, and reviewer updates.')

@section('content')
@inject('currency', 'App\Services\CurrencyService')
<section class="bg-[#f5f8f6] py-8 sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <a href="{{ route('financial-assistance-applications.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            My applications
        </a>

        <header class="mt-5 flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Application #{{
                    $data->getKey() }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                    {{ $data->project?->name ?? 'Financial assistance request' }}
                </h1>
                <p class="mt-2 text-sm text-slate-600">
                    Submitted {{ $data->created_at?->format('M j, Y \a\t g:i A') }}
                </p>
            </div>
            <span @class([ 'inline-flex rounded-full px-3.5 py-1.5 text-sm font-semibold'
                , 'bg-amber-100 text-amber-900'=> $data->status?->key === 'pending',
                'bg-emerald-100 text-emerald-900' => $data->status?->key === 'approved',
                'bg-rose-100 text-rose-900' => $data->status?->key === 'rejected',
                'bg-slate-100 text-slate-700' => ! in_array($data->status?->key, ['pending', 'approved', 'rejected'],
                true),
                ])>{{ $data->status?->label ?? 'Unknown status' }}</span>
        </header>

        <div class="mt-7 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_21rem]">
            <div class="space-y-5">
                <article
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:p-7">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Your request</h2>
                            <p class="mt-1 text-sm text-slate-500">The details you provided for this project.</p>
                        </div>
                        @can('update', $data)
                        <a href="{{ route('financial-assistance-applications.edit', $data) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900">
                            Edit request
                        </a>
                        @endcan
                    </div>

                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Reason for assistance</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $data->reason }}</p>
                    </div>
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Current situation</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $data->current_situation }}</p>
                    </div>
                </article>

                @if ($data->media->isNotEmpty())
                <article
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:p-7">
                    <h2 class="text-lg font-bold text-slate-900">Supporting documents</h2>
                    <p class="mt-1 text-sm text-slate-500">Files submitted with your request.</p>
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($data->media as $media)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <a href="{{ route('financial-assistance-applications.documents.download', ['application' => $data, 'document' => $media]) }}"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F4730] hover:text-emerald-800">
                                <x-icon name="file-text" class="h-4 w-4" />
                                <span class="underline decoration-emerald-300 underline-offset-4">{{
                                    $media->original_filename }}</span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </article>
                @endif

                @if ($data->review_note)
                <article class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 sm:p-7">
                    <h2 class="text-lg font-bold text-slate-900">Update from the review team</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $data->review_note }}</p>
                    @if ($data->reviewer)
                    <p class="mt-3 text-xs text-slate-500">
                        {{ $data->reviewer->name }} · {{ $data->reviewed_at?->format('M j, Y') }}
                    </p>
                    @endif
                </article>
                @endif
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <section class="rounded-2xl bg-[#163f32] p-5 text-white shadow-sm sm:p-6">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-100/75">Requested amount</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight">{{ $currency->format($data->requested_amount) }}
                    </p>
                    <div class="mt-5 border-t border-white/15 pt-4 text-sm text-emerald-50/85">
                        <p>Household size <span class="float-right font-semibold text-white">{{
                                $data->family_member_count }} {{ (int) $data->family_member_count === 1 ? 'person' :
                                'people' }}</span></p>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03]">
                    <h2 class="text-sm font-bold text-slate-900">Contact information</h2>
                    <dl class="mt-4 space-y-3">
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Phone</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-700">{{ $data->contact_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Home address</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $data->home_address
                                }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">Need to update something?</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-600">
                        Pending requests can be edited before a reviewer makes a decision.
                    </p>
                </section>
            </aside>
        </div>
    </div>
</section>
@endsection