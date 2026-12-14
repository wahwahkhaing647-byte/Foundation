<section class="surface-card overflow-hidden" aria-label="Project list">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
        <h2 class="text-sm font-semibold text-slate-900">All projects</h2>
        <p class="text-xs text-slate-500">{{ number_format($projects->total()) }} {{
            \Illuminate\Support\Str::plural('project', $projects->total()) }}</p>
    </div>
    <div class="w-full">
        <table class="w-full table-fixed divide-y divide-slate-100 text-sm">
            <thead class="table-heading">
                <tr>
                    <th scope="col" class="w-[42%] px-4 py-2.5 text-left">Project</th>
                    <th scope="col" class="w-[25%] px-4 py-2.5 text-left">Category</th>
                    <th scope="col" class="w-[18%] px-4 py-2.5 text-left">Status</th>
                    <th scope="col" class="w-[15%] px-4 py-2.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($projects as $project)
                    @php($cover = $project->media->first(fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)))
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-medium text-slate-900">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($cover && ($coverDataUri = $cover->inlineDataUri()))
                                    <img src="{{ $coverDataUri }}" alt="" loading="lazy"
                                        class="h-11 w-11 shrink-0 rounded-lg bg-emerald-50 object-cover ring-1 ring-slate-200">
                                @else
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100" aria-hidden="true">
                                        <x-icon name="layers" class="h-5 w-5" />
                                    </span>
                                @endif
                                <span class="min-w-0">
                                    <span class="block break-words line-clamp-2">{{ $project->name }}</span>
                                    <span class="mt-1 block truncate font-mono text-xs font-normal text-slate-500">{{ $project->project_code }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <span class="block truncate" title="{{ $project->category?->name }}">
                            {{ $project->category?->name ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-emerald-50 text-emerald-700' => $project->status?->key === 'active',
                                'bg-slate-100 text-slate-600' => $project->status?->key !== 'active',
                            ])>{{ $project->status?->label ?? $project->status?->value ?? '—' }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center justify-end gap-0.5">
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
                                @else
                                    @if (auth()->user()?->can('manage projects'))
                                        <button type="button" disabled
                                            class="icon-button cursor-not-allowed text-slate-300"
                                            aria-label="Cannot delete {{ $project->name }}"
                                            title="Cannot delete: this project has submitted assistance applications">
                                            <x-icon name="trash-2" class="h-4 w-4" />
                                        </button>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-crud.empty-state icon="layers" title="No projects found"
                                description="Try changing your filters or create a project to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($projects->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">{{ $projects->links('vendor.pagination.default') }}</div>
    @endif
</section>
