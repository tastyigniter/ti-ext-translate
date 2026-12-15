<?php

declare(strict_types=1);

namespace Igniter\Translate\Classes;

use Igniter\System\Models\Language;
use stdClass;

/**
 * Translatable repeater rows post a field as one value per locale, e.g. values.0.name.en and
 * values.0.name.fr. The field's own rules then apply to the active locale's value, and the
 * other locales may be left empty.
 */
class TranslatedValueRules
{
    public function extendValidator(stdClass $dataHolder): void
    {
        if (!Language::supportsLocale() || !is_array($dataHolder->rules ?? null)) {
            return;
        }

        $locales = array_keys(Language::listSupported());
        $localization = app('translator.localization');
        $activeLocale = (string)($localization->getLocale() ?: $localization->getDefaultLocale() ?: app()->getLocale());

        $rules = $dataHolder->rules;
        foreach ($dataHolder->rules as $key => $keyRules) {
            if (!$this->hasLocaleValues($dataHolder->data ?? [], (string)$key, $locales, $activeLocale)) {
                continue;
            }

            $keyRules = is_string($keyRules) ? explode('|', $keyRules) : (array)$keyRules;

            $rules[$key] = ['array'];
            $rules[$key.'.'.$activeLocale] = $keyRules;
            $rules[$key.'.*'] = array_merge(['nullable'], array_values(array_filter($keyRules, fn($rule): bool => !is_string($rule)
                || !preg_match('/^(required|sometimes|filled|present|nullable)/', $rule))));

            if ($attribute = array_get($dataHolder->attributes ?? [], $key)) {
                $dataHolder->attributes[$key.'.'.$activeLocale] = $attribute;
                $dataHolder->attributes[$key.'.*'] = $attribute;
            }
        }

        $dataHolder->rules = $rules;
    }

    protected function hasLocaleValues(array $data, string $key, array $locales, string $activeLocale): bool
    {
        $values = data_get($data, $key);
        $values = str_contains($key, '*') ? (array)$values : [$values];

        foreach ($values as $value) {
            if (is_array($value) && $value && array_key_exists($activeLocale, $value)
                && !array_diff(array_keys($value), $locales)
            ) {
                return true;
            }
        }

        return false;
    }
}
