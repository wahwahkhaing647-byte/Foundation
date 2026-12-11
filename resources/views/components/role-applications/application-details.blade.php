@props(['application', 'downloadRoute', 'roleSlug' => null])

<div>
    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Reason for applying</h3>
    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->request_reason }}</p>
</div>

@if ($application->detail)
    <div>
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Background</h3>
        <dl class="mt-2 space-y-2 text-sm text-slate-700">
            @if ($application->detail->organization_name)
                <div>
                    <dt class="inline font-medium">Organization:</dt>
                    <dd class="inline">{{ $application->detail->organization_name }}</dd>
                </div>
            @endif
            @if ($application->detail->job_title)
                <div>
                    <dt class="inline font-medium">Job title:</dt>
                    <dd class="inline">{{ $application->detail->job_title }}</dd>
                </div>
            @endif
            @if ($application->detail->years_of_experience !== null)
                <div>
                    <dt class="inline font-medium">Experience:</dt>
                    <dd class="inline">{{ $application->detail->years_of_experience }} years</dd>
                </div>
            @endif
            @if ($application->detail->education)
                <div>
                    <dt class="inline font-medium">Education:</dt>
                    <dd class="inline">{{ $application->detail->education }}</dd>
                </div>
            @endif
        </dl>
        @if ($application->detail->experience_summary)
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                {{ $application->detail->experience_summary }}
            </p>
        @endif
    </div>
@endif

@if ($application->media->isNotEmpty())
    <div>
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Supporting documents</h3>
        <ul class="mt-2 space-y-1">
            @foreach ($application->media as $media)
                @php
                    $downloadParameters = [
                        'roleRequestApplication' => $application,
                        'document' => $media,
                    ];

                    if ($roleSlug !== null) {
                        $downloadParameters['roleSlug'] = $roleSlug;
                    }
                @endphp
                <li>
                    <a href="{{ route($downloadRoute, $downloadParameters) }}"
                        class="text-sm font-semibold text-emerald-800 underline-offset-2 hover:underline">
                        {{ $media->original_filename }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
