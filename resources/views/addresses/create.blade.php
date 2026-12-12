@extends('layouts.app')

@section('title', 'Add Address')
@section('description', 'Save your contact and residential address.')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <header>
        <a href="{{ route('addresses.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 18l-6-6 6-6" />
            </svg>
            Back to My Addresses
        </a>

        <div class="mt-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Add New Address</h1>
            <p class="mt-1 text-sm text-slate-500">
                Enter your address details below.
            </p>
        </div>
    </header>

    <form method="POST" action="{{ route('addresses.store') }}" class="space-y-6">
        @include('addresses._form')

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
            <a href="{{ route('addresses.index') }}"
                class="inline-flex justify-center rounded-xl border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                class="inline-flex justify-center rounded-xl bg-emerald-700 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                Save Address
            </button>
        </div>
    </form>
</div>
@endsection