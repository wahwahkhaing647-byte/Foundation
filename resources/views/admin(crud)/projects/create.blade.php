@extends('layouts.app')

@section('title', 'Create project')
@section('description', 'Create a project in three clear steps.')

@section('content')
    <x-crud.page-heading
        title="Create project"
        description="Complete project details, timeline, and availability."
        :back-url="route('role.projects.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="All projects"
    />

    @include('role.projects._form', [
        'action' => route('role.projects.store', ['roleSlug' => request()->route('roleSlug')]),
        'method' => 'POST',
        'submitLabel' => 'Create project',
    ])
@endsection
