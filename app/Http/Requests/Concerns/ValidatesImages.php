<?php

namespace App\Http\Requests\Concerns;

/**
 * Validation for optional image uploads ("{input}") and their "remove_{input}" flags.
 */
trait ValidatesImages
{
    /** Maximum upload size in kilobytes (5 MB covers phone photos). */
    public const MAX_IMAGE_KB = 5120;

    /**
     * @param  list<string>  $inputs
     * @return array<string, list<string>>
     */
    protected function imageRules(array $inputs): array
    {
        $rules = [];

        foreach ($inputs as $input) {
            $rules[$input] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE_KB];
            $rules["remove_{$input}"] = ['sometimes', 'boolean'];
        }

        return $rules;
    }
}
