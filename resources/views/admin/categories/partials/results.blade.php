<section class="surface-card overflow-hidden rounded-2xl border border-slate-200/80 shadow-sm" aria-label="Category list">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 sm:px-6">
        <div>
            <h2 class="text-base font-semibold tracking-tight text-slate-900">All categories</h2>
        </div>
        <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-700/10">
            {{ number_format($categories->total()) }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[620px] table-fixed divide-y divide-slate-100 text-sm">
            <colgroup>
                <col class="w-[30%]">
                <col class="w-[34%]">
                <col class="w-[14%]">
                <col class="w-[12%]">
                <col class="w-[10%]">
            </colgroup>
            <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th scope="col" class="px-5 py-2.5 sm:px-6">Category</th>
                    <th scope="col" class="px-4 py-2.5">Description</th>
                    <th scope="col" class="px-4 py-2.5">Status</th>
                    <th scope="col" class="hidden px-4 py-2.5 xl:table-cell">Created</th>
                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($categories as $category)
                    @php
                        $categoryImage = $category->media->first(
                            fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
                        );
                    @endphp
                    <tr class="group transition-colors hover:bg-emerald-50/30">
                        <td class="px-5 py-2.5 sm:px-6">
                            <div class="flex min-w-0 items-center gap-2.5">
                                @if ($categoryImage)
                                    <img src="{{ route('categories.image', ['id' => $category->id, 'v' => $categoryImage->cacheVersion()]) }}"
                                        alt="{{ $category->name }}" width="48" height="48" loading="lazy"
                                        class="h-9 w-9 shrink-0 rounded-lg object-cover ring-1 ring-slate-900/5">
                                @else
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-900/5">
                                        <x-icon name="layers" class="h-4 w-4" />
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900" title="{{ $category->name }}">{{ $category->name }}</p>
                                    <p class="text-[11px] text-slate-400">#{{ $category->id }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-slate-600">
                            <span class="line-clamp-2 leading-5" title="{{ $category->description ?? '' }}">
                                {{ $category->description ?: 'No description provided.' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5">
                            <x-crud.status-badge :active="$category->status?->key === 'active'"
                                :active-label="$category->status?->label ?? $category->status?->value ?? '—'"
                                :inactive-label="$category->status?->label ?? $category->status?->value ?? '—'" />
                        </td>
                        <td class="hidden whitespace-nowrap px-4 py-2.5 text-slate-500 xl:table-cell">
                            {{ $category->created_at?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-2.5 sm:px-6">
                            <div class="flex justify-end gap-1">
                                @can('view', $category)
                                    <a href="{{ route('role.categories.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}"
                                        class="icon-button" aria-label="View {{ $category->name }}" title="View details">
                                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                                    </a>
                                @endcan
                                @can('update', $category)
                                    <a href="{{ route('role.categories.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}"
                                        class="icon-button" aria-label="Edit {{ $category->name }}" title="Edit category">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                @endcan
                                @can('delete', $category)
                                    <x-crud.delete-button
                                        :action="route('role.categories.destroy', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id])"
                                        :aria-label="'Delete ' . $category->name" title="Delete category?"
                                        message="Categories with associated projects cannot be deleted." />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center">
                            <x-crud.empty-state icon="layers" title="No categories found"
                                description="Try changing your search or create a category to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($categories->hasPages())
        <div class="border-t border-slate-100 px-5 py-3 sm:px-6">{{ $categories->links('vendor.pagination.default') }}</div>
    @endif
</section>
