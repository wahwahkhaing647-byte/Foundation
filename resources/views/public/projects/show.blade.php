@php($project = $data)
@include('projects.show', [
    'project' => $project,
    'currency' => app(\App\Services\CurrencyService::class),
])
