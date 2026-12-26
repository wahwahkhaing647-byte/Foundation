@extends('layouts.app')

@section('title', 'Create Operating Expense')
@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-5">
        <a href="{{ route('role.operating-expenses.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="text-sm font-semibold text-emerald-800 hover:underline">← Operating Expenses</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-950">Create operating expense</h1>
    </div>
    <x-crud.error-summary />
    <form method="POST" enctype="multipart/form-data"
        action="{{ route('role.operating-expenses.store', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="surface-card space-y-5 p-5 sm:p-6">
        @csrf
        @include('admin.operating-expenses._form', ['categories' => $categories, 'expense' => null])
        <div class="flex justify-end gap-3">
            <a href="{{ route('role.operating-expenses.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Create draft</button>
        </div>
    </form>
</section>
@endsection
