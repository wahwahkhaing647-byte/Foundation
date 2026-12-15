@extends('layouts.app')

@section('title', 'Activity History')
@section('description', 'Review important system activities.')
@section('content')
<section class="space-y-5" aria-labelledby="activity-logs-heading">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 id="activity-logs-heading" class="text-xl font-semibold text-slate-900">Activity History</h1>
            <p class="mt-1 text-sm text-slate-600">Append-only records of important business activities.</p>
        </div>
        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Back to dashboard</a>
    </div>

    <form method="GET"
        action="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        <label class="text-sm font-medium text-slate-700">
            Search
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                class="input-control mt-1 w-full" placeholder="Actor, action, or description">
        </label>
        <label class="text-sm font-medium text-slate-700">
            User
            <select name="user_id" class="input-control mt-1 w-full">
                <option value="">All users</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">
            Module
            <select name="module" class="input-control mt-1 w-full">
                <option value="">All modules</option>
                @foreach ($modules as $module)
                    <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ $module }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">
            Action
            <select name="action" class="input-control mt-1 w-full">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">
            From
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input-control mt-1 w-full">
        </label>
        <label class="text-sm font-medium text-slate-700">
            To
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input-control mt-1 w-full">
        </label>
        <div class="flex items-end gap-2 sm:col-span-2 lg:justify-end">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @if ($logs->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <caption class="sr-only">Recorded activity history</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Timestamp</th>
                            <th scope="col" class="px-4 py-3">Actor</th>
                            <th scope="col" class="px-4 py-3">Action</th>
                            <th scope="col" class="px-4 py-3">Module</th>
                            <th scope="col" class="px-5 py-3">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-4 font-medium text-slate-800">{{ $log->actor?->name ?? 'Deleted user' }}</td>
                                <td class="px-4 py-4 text-slate-700">{{ $log->action }}</td>
                                <td class="px-4 py-4 text-slate-700">{{ $log->module }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $log->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $logs->links('vendor.pagination.default') }}
                </div>
            @endif
        @else
            <p class="px-5 py-10 text-center text-sm text-slate-500">No activity records match these filters.</p>
        @endif
    </div>
</section>
@endsection
