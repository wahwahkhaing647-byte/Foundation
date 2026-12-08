<section class="surface-card overflow-hidden" aria-label="Project list">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
        <h2 class="text-sm font-semibold text-slate-900">All projects</h2>
        <p class="text-xs text-slate-500">{{ number_format($projects->total()) }} {{
            \Illuminate\Support\Str::plural('project', $projects->total()) }}</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[1150px] divide-y divide-slate-100 text-sm">
            <thead class="table-heading">
                <tr>
                    <th scope="col" class="px-4 py-3">ID</th>
                    <th scope="col" class="px-4 py-3">Project code</th>
                    <th scope="col" class="px-4 py-3">Name</th>
                    <th scope="col" class="px-4 py-3">Category</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Start date</th>
                    <th scope="col" class="px-4 py-3">End date</th>
                    <th scope="col" class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($projects as $project)
                    <tr class="hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $project->id }}</td>
                        <td class="whitespace-nowrap px-4 py-4 font-mono text-xs font-medium text-slate-700">
                            {{ $project->project_code }}
                        </td>
                        <td class="max-w-56 px-4 py-4 font-medium text-slate-900">
                            <span class="line-clamp-2">{{ $project->name }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                            {{ $project->category?->name ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <span @class([
                                'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-emerald-50 text-emerald-700' => $project->status?->key === 'active',
                                'bg-slate-100 text-slate-600' => $project->status?->key !== 'active',
                            ])>{{ $project->status?->label ?? $project->status?->value ?? '—' }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                            {{ $project->start_date?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                            {{ $project->end_date?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <div class="flex items-center justify-end gap-1">
                                @can('view', $project)
                                    <a href="{{ route('role.projects.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]) }}"
                                        class="icon-button" aria-label="View {{ $project->name }}" title="View">
                                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                                    </a>
                                @endcan
                                @can('update', $project)
                                    <a href="{{ route('role.projects.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id]) }}"
                                        class="icon-button" aria-label="Edit {{ $project->name }}" title="Edit">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                @endcan
                                @can('delete', $project)
                                    <x-crud.delete-button
                                        :action="route('role.projects.destroy', ['roleSlug' => request()->route('roleSlug'), 'id' => $project->id])"
                                        :aria-label="'Delete ' . $project->name" title="Delete project?"
                                        message="Projects with submitted assistance applications cannot be deleted." />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-crud.empty-state icon="layers" title="No projects found"
                                description="Try changing your filters or create a project to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($projects->hasPages())
        <div class="border-t border-slate-100 px-5 py-4">{{ $projects->links() }}</div>
    @endif
</section>
