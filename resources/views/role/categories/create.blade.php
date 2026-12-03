@extends('layouts.app')

@section('title', 'Create category')
@section('description', 'Add a category for organizing projects.')

@section('content')
    <x-crud.page-heading
        title="Create category"
        description="Add a clear name, description, and status."
        :back-url="route('role.categories.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="All categories"
    />

    @include('role.categories._form', [
        'action' => route('role.categories.store', ['roleSlug' => request()->route('roleSlug')]),
        'method' => 'POST',
        'submitLabel' => 'Create category',
    ])
@endsection
