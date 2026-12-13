<?php

declare(strict_types=1);

namespace Igniter\Translate\Tests\Classes;

use Igniter\System\Models\Language;
use Igniter\Translate\Classes\TranslatedValueRules;
use Illuminate\Support\Facades\Validator;
use stdClass;

use function Igniter\Translate\Tests\createSupportedLanguages;

function translatedDataHolder(array $data): stdClass
{
    $dataHolder = new stdClass;
    $dataHolder->data = $data;
    $dataHolder->rules = [
        'values' => ['required', 'array'],
        'values.*.name' => ['required', 'string', 'max:10'],
        'values.*.sku' => ['nullable', 'string'],
    ];
    $dataHolder->messages = [];
    $dataHolder->attributes = ['values.*.name' => 'Name'];

    resolve(TranslatedValueRules::class)->extendValidator($dataHolder);

    return $dataHolder;
}

function validateTranslated(stdClass $dataHolder)
{
    return Validator::make($dataHolder->data, $dataHolder->rules, $dataHolder->messages, $dataHolder->attributes);
}

it('validates a value posted per locale against the active locale', function(): void {
    createSupportedLanguages();

    $dataHolder = translatedDataHolder(['values' => [['name' => ['en' => 'Mild', 'fr' => ''], 'sku' => 'S1']]]);
    $validator = validateTranslated($dataHolder);

    expect($validator->passes())->toBeTrue()
        ->and($validator->validated()['values'][0]['name'])->toBe(['en' => 'Mild', 'fr' => ''])
        ->and($dataHolder->rules['values.*.sku'])->toBe(['nullable', 'string']);
});

it('applies the field rules to each locale value', function(array $name, string $errorKey): void {
    createSupportedLanguages();

    $validator = validateTranslated(translatedDataHolder(['values' => [['name' => $name]]]));

    expect($validator->errors()->keys())->toContain($errorKey);
})->with([
    'active locale empty' => [['en' => '', 'fr' => 'Doux'], 'values.0.name.en'],
    'other locale too long' => [['en' => 'Mild', 'fr' => 'Beaucoup trop long'], 'values.0.name.fr'],
]);

it('leaves the rules alone when only one language is enabled', function(): void {
    Language::clearInternalCache();

    $dataHolder = translatedDataHolder(['values' => [['name' => ['en' => 'Mild']]]]);

    expect($dataHolder->rules)->not->toHaveKey('values.*.name.en')
        ->and(validateTranslated($dataHolder)->passes())->toBeFalse();
});
