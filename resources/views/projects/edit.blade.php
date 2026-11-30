@extends('layouts.app')

@section('title', 'Edit Project')
@section('description', 'Update project details and publication status.')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-crud.page-heading
        title="Edit project"
        description="Update project information shown to applicants and supporters."
        :back-url="route('role.projects.show', $project)"
        back-label="Back to project"
    />
    <x-crud.panel>
        <form action="{{ route('role.projects.update', $project) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')
            @include('projects._form')
            <x-crud.form-actions
                :cancel-url="route('role.projects.show', $project)"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
