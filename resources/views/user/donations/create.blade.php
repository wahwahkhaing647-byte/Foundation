@extends('layouts.public')

@section('title', 'Donate to ' . $project->name)
@section('content')
<section class="relative min-h-[50vh] bg-[#f5f8f6] px-4 py-8 sm:px-6 lg:px-8">
    <a href="{{ route('public.projects.show', $project->id) }}" class="mx-auto mb-4 inline-flex max-w-7xl text-sm font-medium text-emerald-800 hover:underline">
        Back to project
    </a>
    <x-donations.form :project="$project" :show-trigger="false" :auto-open="true" :target-reached="$targetReached" />
</section>
@endsection
