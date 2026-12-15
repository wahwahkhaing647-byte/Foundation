<?php

namespace App\Traits;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

trait HasMedia
{
    /**
     * Save new media files.
     */
    public function saveMedia(Model $model, mixed $mediaData, ?array &$storedPaths = null): void
    {
        $mediaData = is_array($mediaData) ? $mediaData : [$mediaData];

        foreach ($mediaData as $file) {
            if (! ($file instanceof UploadedFile)) {
                continue;
            }

            $this->createMediaRecord($model, $file, $storedPaths);
        }
    }

    /**
     * Replace one record owned by the model, or its oldest media record.
     */
    public function updateMedia(
        Model $model,
        UploadedFile $file,
        ?Media $mediaRecord = null,
        ?array &$storedPaths = null,
        bool $deletePrevious = true
    ): ?string {
        $mediaRecord ??= $model->media()->orderBy('id')->first();

        if ($mediaRecord !== null && (
            $mediaRecord->mediable_type !== $model->getMorphClass()
            || (int) $mediaRecord->mediable_id !== (int) $model->getKey()
        )) {
            throw new InvalidArgumentException('Media can only be updated through its owning model.');
        }

        $previousPath = $mediaRecord?->url;
        $path = $this->storeMediaFile($file, $storedPaths);

        try {
            if ($mediaRecord) {
                if (! $mediaRecord->update($this->mediaAttributes($file, $path))) {
                    throw new RuntimeException('The media record could not be updated.');
                }
            } else {
                $model->media()->create($this->mediaAttributes($file, $path));
            }
        } catch (Throwable $exception) {
            if ($storedPaths === null) {
                $this->deleteUnreferencedMediaFiles([$path]);
            }

            throw $exception;
        }

        if ($deletePrevious && $previousPath !== null) {
            $this->deleteUnreferencedMediaFiles([$previousPath]);
        }

        return $previousPath;
    }

    /**
     * Delete all media related to a model
     */
    public function deleteMedia(Model $model): void
    {
        $paths = $model->media()->pluck('url')->all();
        $model->media()->delete();

        $this->deleteUnreferencedMediaFiles($paths);
    }

    private function createMediaRecord(
        Model $model,
        UploadedFile $file,
        ?array &$storedPaths
    ): Media {
        $path = $this->storeMediaFile($file, $storedPaths);

        try {
            return $model->media()->create($this->mediaAttributes($file, $path));
        } catch (Throwable $exception) {
            if ($storedPaths === null) {
                $this->deleteUnreferencedMediaFiles([$path]);
            }

            throw $exception;
        }
    }

    private function storeMediaFile(UploadedFile $file, ?array &$storedPaths): string
    {
        $path = $file->store('uploads', 'private');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The uploaded media file could not be stored.');
        }

        if ($storedPaths !== null) {
            $storedPaths[] = $path;
        }

        return $path;
    }

    private function mediaAttributes(UploadedFile $file, string $path): array
    {
        return [
            'url' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?? 0,
            'uploaded_at' => now(),
        ];
    }

    protected function deleteUnreferencedMediaFiles(array $paths): void
    {
        $paths = array_values(array_unique(array_filter(
            $paths,
            static fn ($path): bool => is_string($path) && $path !== ''
        )));
        $paths = array_values(array_filter(
            $paths,
            static fn (string $path): bool => ! Media::query()->where('url', $path)->exists()
        ));

        if ($paths === []) {
            return;
        }

        try {
            if (! Storage::disk('private')->delete($paths)) {
                report(new RuntimeException('One or more media files could not be removed.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
