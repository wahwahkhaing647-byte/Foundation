@extends('layouts.app')

@section('title', 'Create Project')
@section('description', 'Add a project to the public programs catalog.')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-crud.page-heading
        title="Create project"
        description="Add a project and choose whether it is visible to the public."
        :back-url="route('role.projects.index')"
        back-label="Back to projects"
    />
    <x-crud.panel>
        <form action="{{ route('role.projects.store') }}" method="POST" class="space-y-5">
            @csrf
            @include('projects._form', ['project' => null])
            <x-crud.form-actions
                :cancel-url="route('role.projects.index')"
                submit-label="Create project"
                loading-label="Creating project"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
