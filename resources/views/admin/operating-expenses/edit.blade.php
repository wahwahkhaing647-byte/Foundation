@extends('layouts.app')

@section('title', 'Edit Operating Expense')
@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-5">
        <a href="{{ route('role.operating-expenses.show', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}" class="text-sm font-semibold text-emerald-800 hover:underline">← Expense details</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-950">Edit operating expense</h1>
    </div>
    <x-crud.error-summary />
    <form method="POST" enctype="multipart/form-data"
        action="{{ route('role.operating-expenses.update', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}"
        class="surface-card space-y-5 p-5 sm:p-6">
        @csrf
        @method('PUT')
        @include('admin.operating-expenses._form', ['categories' => $categories, 'expense' => $expense])
        <div class="flex justify-end gap-3">
            <a href="{{ route('role.operating-expenses.show', ['roleSlug' => request()->route('roleSlug'), 'operatingExpense' => $expense->id]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save changes</button>
        </div>
    </form>
</section>
@endsection
