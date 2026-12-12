@extends('layouts.app')

@inject('currency', 'App\Services\CurrencyService')
@php($project = $project ?? $data ?? null)

@section('title', 'Edit project')
@section('description', 'Update project details, dates, and availability.')

@section('content')
<a href="{{ route('role.projects.index', ['roleSlug' => request()->route('roleSlug')]) }}"
    class="btn-primary mb-4 inline-flex min-h-10 items-center justify-center gap-2 px-4 py-2 text-sm">
    <x-icon name="arrow-left" class="h-4 w-4" />
    All projects
</a>

@include('admin.projects._form', [
'action' => route('role.projects.update', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]),
'method' => 'PUT',
'submitLabel' => 'Save project',
])
@endsection