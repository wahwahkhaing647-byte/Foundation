<section class="surface-card overflow-hidden" aria-label="Category list">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
        <h2 class="text-sm font-semibold text-slate-900">All categories</h2>
        <p class="text-xs text-slate-500">{{ number_format($categories->total()) }} {{
            \Illuminate\Support\Str::plural('category', $categories->total()) }}</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[900px] divide-y divide-slate-100 text-sm">
            <thead class="table-heading">
                <tr>
                    <th scope="col" class="px-5 py-3">ID</th>
                    <th scope="col" class="px-5 py-3">Image</th>
                    <th scope="col" class="px-5 py-3">Name</th>
                    <th scope="col" class="px-5 py-3">Description</th>
                    <th scope="col" class="px-5 py-3">Status</th>
                    <th scope="col" class="px-5 py-3">Created date</th>
                    <th scope="col" class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($categories as $category)
                    <tr class="hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $category->id }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @php
                                $categoryImage = $category->media->first(
                                    fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
                                );
                            @endphp
                            @if ($categoryImage)
                                <img src="{{ route('categories.image', ['id' => $category->id, 'v' => $categoryImage->cacheVersion()]) }}"
                                    alt="{{ $category->name }}" width="48" height="48"
                                    style="width: 48px; height: 48px; object-fit: cover;"
                                    class="rounded-lg">
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 font-medium text-slate-900">
                            <span class="block max-w-[14rem] truncate" title="{{ $category->name }}">
                                {{ $category->name }}
                            </span>
                        </td>
                        <td class="max-w-sm px-5 py-4 text-slate-600">
                            <span class="line-clamp-2" title="{{ $category->description ?? '' }}">
                                {{ $category->description ?: '—' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <x-crud.status-badge :active="$category->status?->key === 'active'"
                                :active-label="$category->status?->label ?? $category->status?->value ?? '—'"
                                :inactive-label="$category->status?->label ?? $category->status?->value ?? '—'" />
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                            {{ $category->created_at?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="flex justify-end gap-1">
                                @can('view', $category)
                                    <a href="{{ route('role.categories.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}"
                                        class="icon-button" aria-label="View {{ $category->name }}" title="View">
                                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                                    </a>
                                @endcan
                                @can('update', $category)
                                    <a href="{{ route('role.categories.edit', ['roleSlug' => request()->route('roleSlug'), 'id' => $category->id]) }}"
                                        class="icon-button" aria-label="Edit {{ $category->name }}" title="Edit">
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
                        <td colspan="7">
                            <x-crud.empty-state icon="layers" title="No categories found"
                                description="Try changing your search or create a category to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($categories->hasPages())
        <div class="border-t border-slate-100 px-5 py-4">{{ $categories->links() }}</div>
    @endif
</section>
