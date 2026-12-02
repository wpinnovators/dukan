<?php

namespace App\Models\Concerns;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Image attachments stored as paths on the model.
 *
 * Models declare imageFields(): input name => [column, disk]. A request may send the
 * file under the input name, or "remove_{input}" = 1 to delete the current image.
 * Files are removed from disk when replaced, removed, or when the model is deleted.
 */
trait HasImages
{
    /**
     * @return array<string, array{column: string, disk: string}>
     */
    abstract public function imageFields(): array;

    public static function bootHasImages(): void
    {
        static::deleted(function (self $model) {
            foreach ($model->imageFields() as $field) {
                $model->deleteImageFile($model->getAttribute($field['column']), $field['disk']);
            }
        });
    }

    /**
     * Apply uploaded files and remove_* flags from the request, then save.
     */
    public function syncImagesFrom(Request $request): static
    {
        $changed = false;

        foreach ($this->imageFields() as $input => $field) {
            $file = $request->file($input);

            if ($file instanceof UploadedFile) {
                $this->replaceImage($input, $file);
                $changed = true;
            } elseif ($request->boolean("remove_{$input}") && $this->getAttribute($field['column'])) {
                $this->deleteImageFile($this->getAttribute($field['column']), $field['disk']);
                $this->setAttribute($field['column'], null);
                $changed = true;
            }
        }

        if ($changed) {
            $this->save();
        }

        return $this;
    }

    /**
     * Store a new file for the given image input, deleting the previous one.
     */
    public function replaceImage(string $input, UploadedFile $file): void
    {
        $field = $this->imageFields()[$input];
        $old = $this->getAttribute($field['column']);

        $path = $file->store($this->getTable().'/'.$input, $field['disk']);
        $this->setAttribute($field['column'], $path);

        $this->deleteImageFile($old, $field['disk']);
    }

    /**
     * Public URL for an image on the public disk (null when unset or private).
     */
    public function publicImageUrl(string $input): ?string
    {
        $field = $this->imageFields()[$input];
        $path = $this->getAttribute($field['column']);

        return $path && $field['disk'] === 'public' ? Storage::disk('public')->url($path) : null;
    }

    private function deleteImageFile(?string $path, string $disk): void
    {
        if ($path) {
            Storage::disk($disk)->delete($path);
        }
    }
}
