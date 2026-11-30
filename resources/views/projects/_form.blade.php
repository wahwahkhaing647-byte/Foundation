<div class="grid gap-5 sm:grid-cols-2">
    <x-crud.field name="title" label="Project title" :value="$project?->title"
        placeholder="Student Education Assistance 2026" maxlength="180" is-required />
    <x-crud.field name="slug" label="Public URL slug" :value="$project?->slug"
        placeholder="student-education-assistance-2026" maxlength="200" />
    <x-crud.field name="category" label="Category" :value="$project?->category"
        placeholder="Education" maxlength="100" is-required />
    <div class="space-y-1.5">
        <label for="status" class="field-label">Status <span class="text-rose-600" aria-hidden="true">*</span></label>
        <select id="status" name="status" class="input-control" required>
            <option value="ongoing" @selected(old('status', $project?->status ?? 'ongoing') === 'ongoing')>Ongoing</option>
            <option value="completed" @selected(old('status', $project?->status) === 'completed')>Completed</option>
        </select>
        <x-input-error :messages="$errors->get('status')" />
    </div>
    <x-crud.field name="raised_percent" label="Funding progress (%)" type="number"
        :value="$project?->raised_percent ?? 0" min="0" max="100" is-required />
    <x-crud.field name="window" label="Application window" :value="$project?->window"
        placeholder="Applications open" maxlength="120" />
    <x-crud.field name="period" label="Project period" :value="$project?->period"
        placeholder="Completed • 2025–2026 Cycle" maxlength="120" />
    <x-crud.field name="summary" label="Summary" type="textarea"
        :value="$project?->summary" rows="4" maxlength="10000" is-required class="sm:col-span-2" />
    <x-crud.field name="outcome" label="Outcome" type="textarea"
        :value="$project?->outcome" rows="3" maxlength="10000" class="sm:col-span-2" />
    <x-crud.field name="note" label="Additional note" :value="$project?->note"
        maxlength="500" class="sm:col-span-2" />
    <div class="sm:col-span-2">
        <input type="hidden" name="is_published" value="0">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" name="is_published" value="1"
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                @checked((bool) old('is_published', $project?->is_published ?? false))>
            Publish this project on the public homepage
        </label>
        <x-input-error :messages="$errors->get('is_published')" />
    </div>
</div>
