@extends('layouts.app')

@inject('currency', 'App\Services\CurrencyService')
@php($project = $project ?? $data ?? null)

@section('title', 'Edit project')
@section('description', 'Update project details, dates, and availability.')

@section('content')
<x-crud.page-heading title="Edit project"
    description="Existing projects remain linked if their category becomes inactive."
    :back-url="route('role.projects.index', ['roleSlug' => request()->route('roleSlug')])" back-label="All projects" class="!mb-3" />

@include('backend.role.projects._form', [
'action' => route('role.projects.update', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]),
'method' => 'PUT',
'submitLabel' => 'Save project',
])
@endsection