<x-app-layout>
    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-emerald-700">Financial settings</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">General Support allocation</h1>
            <p class="mt-2 text-sm text-slate-600">Set the share of verified project donations allocated to General Support.</p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <form method="POST" action="{{ route('role.settings.general-support.update', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="allocation_percentage" class="block text-sm font-semibold text-slate-800">General Support percentage</label>
                    <div class="mt-2 flex items-center gap-3">
                        <input id="allocation_percentage" name="allocation_percentage" type="number" min="10" max="100" step="1"
                            value="{{ old('allocation_percentage', $allocationPercentage) }}" required
                            class="w-36 rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                        <span class="text-sm font-medium text-slate-600">%</span>
                    </div>
                    @error('allocation_percentage')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg bg-slate-50 p-4 text-sm leading-6 text-slate-600">
                    <p>This percentage is the portion of a project donation assigned to General Support after the payment is successfully verified.</p>
                    <p class="mt-2 font-medium text-slate-700">The setting applies to future verified payments only. Changing it will not alter existing donation payments.</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                        Save setting
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
