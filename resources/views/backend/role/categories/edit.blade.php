@extends('layouts.app')

@section('title', 'Edit category')
@section('description', 'Update category information and status.')

@section('content')
<x-crud.page-heading title="Edit category" description="Changes to category status do not alter existing projects."
    :back-url="route('role.categories.index', ['roleSlug' => request()->route('roleSlug')])"
    back-label="All categories" />

@include('backend.role.categories._form', [
'category' => $data,
'action' => route('role.categories.update', ['roleSlug' => request()->route('roleSlug'), 'id' => $data->id]),
'method' => 'PUT',
'submitLabel' => 'Save category',
])
@endsection