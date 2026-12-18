@inject('currency', 'App\Services\CurrencyService')

<section class="surface-card overflow-hidden" aria-label="Project list">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
        <h2 class="text-sm font-semibold text-slate-900">All projects</h2>
        <p class="text-xs text-slate-500">Showing {{ number_format($projects->count()) }} {{
            \Illuminate\Support\Str::plural('project', $projects->count()) }}</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[1050px] table-fixed divide-y divide-slate-100 text-sm">
            <thead class="table-heading">
                <tr>
                    <th scope="col" class="w-[22%] px-4 py-2.5 text-left">Project</th>
                    <th scope="col" class="w-[12%] px-4 py-2.5 text-left">Code</th>
                    <th scope="col" class="w-[16%] px-4 py-2.5 text-left">Category</th>
                    <th scope="col" class="w-[10%] px-4 py-2.5 text-left">Status</th>
                    <th scope="col" class="w-[14%] px-4 py-2.5 text-left">Budget / Funding</th>
                    <th scope="col" class="w-[16%] px-4 py-2.5 text-left">Timeline</th>
                    <th scope="col" class="w-[10%] px-4 py-2.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($projects as $project)
                    @php($cover = $project->media->first(fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)))
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-2.5 font-medium text-slate-900">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($cover && ($coverDataUri = $cover->inlineDataUri()))
                                    <img src="{{ $coverDataUri }}" alt="" loading="lazy"
                                        class="h-9 w-9 shrink-0 rounded-lg bg-emerald-50 object-cover ring-1 ring-slate-200">
                                @else
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100" aria-hidden="true">
                                        <x-icon name="layers" class="h-4 w-4" />
                                    </span>
                                @endif
                                <span class="min-w-0">
                                    <span class="block truncate">{{ $project->name }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs text-slate-600">
                            {{ $project->project_code ?? '—' }}
                        </td>
                        <td class="px-4 py-2.5">
                            <span class="inline-flex max-w-full truncate rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-medium text-sky-800 ring-1 ring-inset ring-sky-100"
                                title="{{ $project->category?->name }}">
                                {{ $project->category?->name ?? '—' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5">
                            <span @class([
                                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium',
                                'bg-emerald-50 text-emerald-800' => $project->status?->key === 'active',
                                'bg-amber-50 text-amber-800' => $project->status?->key === 'pending',
                                'bg-slate-100 text-slate-600' => ! in_array($project->status?->key, ['active', 'pending'], true),
                            ])>
                                <span @class([
                                    'h-1.5 w-1.5 rounded-full',
                                    'bg-emerald-500' => $project->status?->key === 'active',
                                    'bg-amber-500' => $project->status?->key === 'pending',
                                    'bg-slate-400' => ! in_array($project->status?->key, ['active', 'pending'], true),
                                ])></span>
                                {{ $project->status?->label ?? $project->status?->value ?? '—' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-slate-700">
                            {{ $currency->format($project->target_fund_amount ?? 0) }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-600">
                            {{ $project->start_date?->format('M Y') ?? '—' }}
                            <span class="px-0.5 text-slate-400">–</span>
                            {{ $project->end_date?->format('M Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5">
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
                        <td colspan="7">
                            <x-crud.empty-state icon="layers" title="No projects found"
                                description="Try changing your filters or create a project to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($projects->hasPages())
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3">
            <p class="text-xs text-slate-500">
                Showing {{ number_format($projects->firstItem()) }} to {{ number_format($projects->lastItem()) }}
                of {{ number_format($projects->total()) }} projects
            </p>
            {{ $projects->links('vendor.pagination.default') }}
        </div>
    @endif
</section>
