@inject('currency', 'App\Services\CurrencyService')

@php
    $initialExpenseAmount = (int) old('amount', $expense?->amount ?? 1000);
    $removedDocumentIds = array_map('intval', old('remove_supporting_documents', []));
@endphp

<div class="space-y-5" x-data="{ amount: @js($initialExpenseAmount), available: @js($fundSummary['available_to_approve_cents'] / 100) }">
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="General Support Fund availability">
        <article class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-xs font-semibold text-emerald-800">General Support Balance</p>
            <p class="mt-1 font-bold tabular-nums text-emerald-950">{{ $currency->format($fundSummary['general_support_balance'], 0) }}</p>
        </article>
        <article class="rounded-xl border border-sky-200 bg-sky-50 p-4">
            <p class="text-xs font-semibold text-sky-800">Available to Approve</p>
            <p class="mt-1 font-bold tabular-nums text-sky-950">{{ $currency->format($fundSummary['available_to_approve'], 0) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-semibold text-slate-500">Requested Expense</p>
            <p class="mt-1 font-bold tabular-nums text-slate-950" x-text="'MMK ' + Number(amount || 0).toLocaleString()">{{ $currency->format($initialExpenseAmount, 0) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-semibold text-slate-500">Remaining After This Expense</p>
            <p class="mt-1 font-bold tabular-nums text-slate-950" x-text="'MMK ' + (available - Number(amount || 0)).toLocaleString(undefined, { maximumFractionDigits: 2 })">{{ $currency->format($fundSummary['available_to_approve_cents'] / 100 - $initialExpenseAmount, 0) }}</p>
        </article>
    </section>

    <div x-cloak x-show="Number(amount || 0) > available" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
        <x-icon name="circle-help" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
        <p><span class="font-bold">Insufficient General Support Funds.</span> This expense exceeds the available balance by MMK <span class="font-bold" x-text="(Number(amount || 0) - available).toLocaleString(undefined, { maximumFractionDigits: 2 })"></span>. You can still save this expense as a draft.</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="field-label" for="expense-title">Title</label>
        <input id="expense-title" name="title" type="text" required maxlength="255"
            value="{{ old('title', $expense?->title) }}" class="input-control">
        @error('title')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="field-label" for="expense-category">Category</label>
        <select id="expense-category" name="category_id" required class="input-control">
            <option value="">Select category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $expense?->category_id) === (string) $category->id)>
                    {{ $category->label ?: $category->value }}
                </option>
            @endforeach
        </select>
        @error('category_id')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="field-label" for="expense-date">Expense date</label>
        <input id="expense-date" name="expense_date" type="date" required
            value="{{ old('expense_date', $expense?->expense_date?->toDateString()) }}" class="input-control">
        @error('expense_date')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="field-label" for="expense-amount">Amount (MMK)</label>
        <input id="expense-amount" name="amount" type="number" required min="1000" step="1000"
            value="{{ $initialExpenseAmount ?: '' }}" x-model.number="amount" class="input-control">
        @error('amount')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="field-label" for="expense-payee">Payee name</label>
        <input id="expense-payee" name="payee_name" type="text" required maxlength="255"
            value="{{ old('payee_name', $expense?->payee_name) }}" class="input-control"
            placeholder="Employee, volunteer, vendor or organization">
        @error('payee_name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label class="field-label" for="expense-payee-reference">Payee reference (optional)</label>
        <input id="expense-payee-reference" name="payee_reference" type="text" maxlength="255"
            value="{{ old('payee_reference', $expense?->payee_reference) }}" class="input-control">
    </div>
    <div class="sm:col-span-2">
        <label class="field-label" for="expense-description">Description</label>
        <textarea id="expense-description" name="description" required maxlength="5000" rows="5"
            class="input-control">{{ old('description', $expense?->description) }}</textarea>
        @error('description')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2 space-y-4">
        @if ($expense)
            <section class="rounded-xl border border-slate-200 bg-white p-4" aria-labelledby="existing-documents-heading">
                <h2 id="existing-documents-heading" class="font-bold text-slate-950">Existing supporting documents</h2>
                @if ($expense->media->isNotEmpty())
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($expense->media as $document)
                            @php
                                $documentSize = (int) ($document->size ?? 0);
                                $documentSizeLabel = $documentSize >= 1048576
                                    ? number_format($documentSize / 1048576, 1).' MB'
                                    : number_format($documentSize / 1024, 0).' KB';
                            @endphp
                            <li class="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800">
                                    <x-icon :name="str_starts_with((string) $document->mime_type, 'image/') ? 'image' : 'file-text'" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('role.operating-expenses.supporting-document', [
                                        'roleSlug' => request()->route('roleSlug'),
                                        'operatingExpense' => $expense->id,
                                        'media' => $document->id,
                                    ]) }}" class="block break-all text-sm font-semibold text-emerald-800 hover:underline">
                                        {{ $document->original_filename }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $documentSizeLabel }}</p>
                                </div>
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-rose-700">
                                    <input type="checkbox" name="remove_supporting_documents[]" value="{{ $document->id }}"
                                        @checked(in_array((int) $document->id, $removedDocumentIds, true))
                                        class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    Remove
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-xs text-slate-500">Unselected documents will be kept when you save.</p>
                @else
                    <p class="mt-2 text-sm text-slate-500">No supporting documents have been uploaded.</p>
                @endif
                @error('remove_supporting_documents')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                @error('remove_supporting_documents.*')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </section>
        @endif

        <section class="rounded-xl border-2 border-dashed border-emerald-200 bg-emerald-50/40 p-4 sm:p-5" data-supporting-document-picker>
            <label class="field-label" for="expense-documents">
                {{ $expense ? 'Add more supporting documents' : 'Supporting documents (optional)' }}
            </label>
            <input id="expense-documents" name="supporting_documents[]" type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp" multiple class="input-control mt-2"
                data-supporting-document-input>
            <p class="mt-2 text-xs text-slate-600">PDF or image, maximum 5 MB per file. Select multiple files at once.</p>
            @error('supporting_documents')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            @error('supporting_documents.*')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            <div class="mt-4" data-selected-supporting-documents hidden>
                <h3 class="text-sm font-bold text-slate-800">New files selected</h3>
                <ul class="mt-2 space-y-2" data-selected-supporting-document-list aria-live="polite"></ul>
            </div>
        </section>
    </div>
</div>
</div>

<script>
    (() => {
        const picker = document.querySelector('[data-supporting-document-picker]');
        if (!picker || picker.dataset.initialized) return;
        picker.dataset.initialized = 'true';

        const input = picker.querySelector('[data-supporting-document-input]');
        const selectedSection = picker.querySelector('[data-selected-supporting-documents]');
        const list = picker.querySelector('[data-selected-supporting-document-list]');
        let files = [];

        const renderFiles = () => {
            list.replaceChildren();
            selectedSection.hidden = files.length === 0;
            files.forEach((file, index) => {
                const row = document.createElement('li');
                row.className = 'flex items-center justify-between gap-3 rounded-lg border border-emerald-100 bg-white px-3 py-2 text-sm';
                const name = document.createElement('span');
                name.className = 'min-w-0 break-all text-slate-700';
                name.textContent = file.name;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'shrink-0 font-semibold text-rose-700 hover:underline';
                remove.textContent = 'Remove';
                remove.setAttribute('aria-label', `Remove ${file.name}`);
                remove.addEventListener('click', () => {
                    files.splice(index, 1);
                    syncInput();
                });
                row.append(name, remove);
                list.append(row);
            });
        };

        const syncInput = () => {
            const transfer = new DataTransfer();
            files.forEach(file => transfer.items.add(file));
            input.files = transfer.files;
            renderFiles();
        };

        input.addEventListener('change', () => {
            const knownFiles = new Set(files.map(file => `${file.name}:${file.size}:${file.lastModified}`));
            Array.from(input.files).forEach(file => {
                const key = `${file.name}:${file.size}:${file.lastModified}`;
                if (!knownFiles.has(key)) {
                    files.push(file);
                    knownFiles.add(key);
                }
            });
            syncInput();
        });
    })();
</script>
