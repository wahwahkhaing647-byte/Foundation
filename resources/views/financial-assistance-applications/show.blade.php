@extends('layouts.public')

@section('title', 'Financial Assistance Application')

@section('content')
<section class="bg-[#f5f8f6] py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <a href="{{ $canReview ? route('financial-assistance-applications.review') : route('financial-assistance-applications.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#1F4730]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ $canReview ? 'Back to review queue' : 'Back to my applications' }}
        </a>

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5 sm:p-7">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#1F4730]">Financial assistance application</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950">{{ $application->project?->name }}</h1>
                    <p class="mt-2 text-sm text-slate-500">
                        Submitted {{ $application->created_at?->format('M j, Y \a\t g:i A') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span @class([
                        'inline-flex rounded-full px-3 py-1.5 text-sm font-semibold',
                        'bg-amber-100 text-amber-900' => $application->status?->key === 'pending',
                        'bg-emerald-100 text-emerald-900' => $application->status?->key === 'approved',
                        'bg-rose-100 text-rose-900' => $application->status?->key === 'rejected',
                        'bg-slate-100 text-slate-700' => ! in_array($application->status?->key, ['pending', 'approved', 'rejected'], true),
                    ])>{{ $application->status?->label ?? 'Unknown' }}</span>
                    @if ($canEdit)
                    <a href="{{ route('financial-assistance-applications.edit', $application) }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-emerald-800 px-4 py-2 text-sm font-semibold text-emerald-900 transition hover:bg-emerald-50">
                        Edit application
                    </a>
                    @endif
                </div>
            </div>

            @if ($canReview || (int) $application->user_id === (int) auth()->id())
            <div class="border-b border-slate-200 bg-slate-50/70 p-5 sm:p-7">
                <h2 class="text-lg font-bold text-slate-900">Applicant</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Name</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->user?->name }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->user?->email }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Phone</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->contact_phone }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Household size</dt><dd class="mt-1 text-sm text-slate-800">{{ $application->family_member_count }} people</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Home address</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-800">{{ $application->home_address }}</dd></div>
                </dl>
            </div>
            @endif

            <div class="space-y-6 p-5 sm:p-7">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Requested amount</h2>
                    <p class="mt-1 text-2xl font-bold text-slate-950">{{ $currency->format($application->requested_amount) }}</p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Reason for assistance</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $application->reason }}</p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Current situation</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $application->current_situation }}</p>
                </div>

                @if ($application->documents->isNotEmpty())
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Supporting documents</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($application->documents as $document)
                        <li>
                            <a href="{{ route('financial-assistance-applications.documents.download', ['application' => $application, 'document' => $document]) }}"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F4730] underline decoration-emerald-300 underline-offset-4 hover:text-emerald-800">
                                <x-icon name="file-text" class="h-4 w-4" />
                                {{ $document->original_filename }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if ($application->review_note)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h2 class="text-sm font-semibold text-slate-800">Reviewer note</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->review_note }}</p>
                    @if ($application->reviewer)
                    <p class="mt-2 text-xs text-slate-500">Reviewed by {{ $application->reviewer->name }} on {{ $application->reviewed_at?->format('M j, Y') }}</p>
                    @endif
                </div>
                @endif
            </div>

            @if ($canReview && $application->status?->key === 'pending')
            <div class="grid gap-5 border-t border-slate-200 bg-slate-50/70 p-5 sm:grid-cols-2 sm:p-7">
                <form method="POST" action="{{ route('financial-assistance-applications.approve', $application) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <label for="approval_note" class="block text-sm font-semibold text-slate-700">Approval note <span class="font-normal text-slate-500">(optional)</span></label>
                    <textarea id="approval_note" name="review_note" rows="3" maxlength="2000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 outline-none focus:border-[#1F4730] focus:ring-4 focus:ring-emerald-900/10">{{ old('review_note') }}</textarea>
                    @error('review_note')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#163923]">Approve application</button>
                </form>
                <form method="POST" action="{{ route('financial-assistance-applications.reject', $application) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <label for="rejection_note" class="block text-sm font-semibold text-slate-700">Reason for rejection <span class="text-rose-600">*</span></label>
                    <textarea id="rejection_note" name="review_note" rows="3" minlength="5" maxlength="2000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 outline-none focus:border-rose-600 focus:ring-4 focus:ring-rose-900/10">{{ old('review_note') }}</textarea>
                    @error('review_note')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Reject application</button>
                </form>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
