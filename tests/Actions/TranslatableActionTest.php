<?php

declare(strict_types=1);

namespace Igniter\Translate\Tests\Actions;

use Igniter\Flame\Database\Model;
use Igniter\Flame\Support\Facades\Igniter;
use Igniter\Flame\Translation\Localization;
use Igniter\Translate\Actions\TranslatableAction;
use Mockery;
use ReflectionClass;

beforeEach(function(): void {
    // These tests cover the admin, where the active locale is the session language.
    Igniter::partialMock()->shouldReceive('runningInAdmin')->andReturnTrue()->byDefault();
    $this->model = Mockery::mock(Model::class)->makePartial();
    $this->localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $this->localization);
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $this->model->shouldReceive('bindEvent')->with('model.beforeGetAttribute', Mockery::any())->once();
    $this->model->shouldReceive('bindEvent')->with('model.beforeSetAttribute', Mockery::any())->once();
    $this->model->shouldReceive('bindEvent')->with('model.saveInternal', Mockery::any())->once();
    $this->localization->shouldReceive('getLocale')->andReturn('fr');
    $this->localization->shouldReceive('getDefaultLocale')->andReturn('en');

    $this->translatableAction = new class($this->model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = [
                'en' => ['name' => 'original_name'],
                'fr' => ['name' => 'translated_name'],
            ];
        }
    };
});

it('initializes translatable locale correctly', function(): void {
    $model = Mockery::mock(Model::class)->makePartial();
    $localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $localization);

    $localization->shouldReceive('getLocale')->andReturn('fr');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    $model->shouldReceive('getOriginal')->andReturn(['name' => 'original_name'])->once();
    $model->shouldReceive('getAttributes')->andReturn(['name' => 'current_name'])->atMost()->times(6);
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $model->shouldReceive('setRawAttributes')->atMost()->times(3);
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $model->shouldReceive('bindEvent')->with('model.beforeGetAttribute', Mockery::on(function($callback): true {
        $callback('name');

        return true;
    }))->twice();
    $model->shouldReceive('bindEvent')->with('model.beforeSetAttribute', Mockery::on(function($callback): true {
        $callback('name', ['en' => 'translated_name']);

        return true;
    }))->twice();
    $model->shouldReceive('bindEvent')->with('model.saveInternal', Mockery::on(function($callback): true {
        $callback();

        return true;
    }))->twice();

    $translatableAction = new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = [
                'en' => ['name' => 'original_name'],
                'fr' => ['name' => 'translated_name'],
            ];
        }
    };

    $reflection = new ReflectionClass($translatableAction);
    $translatableActiveLocale = $reflection->getProperty('translatableActiveLocale');

    $translatableDefaultLocale = $reflection->getProperty('translatableDefaultLocale');

    expect($translatableActiveLocale->getValue($translatableAction))->toBe('fr')
        ->and($translatableDefaultLocale->getValue($translatableAction))->toBe('en');

    $localization = Mockery::mock(Localization::class);
    $localization->shouldReceive('getLocale')->andReturn('en');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    app()->instance('translator.localization', $localization);
    new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = [
                'en' => ['name' => 'original_name'],
                'fr' => ['name' => 'translated_name'],
            ];
        }
    };
});

it('gets translated attribute value with mutator', function(): void {
    $this->model->shouldReceive('getAttributes')->andReturn(['name' => 'default_name']);
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $this->model->shouldReceive('hasGetMutator')->with('name')->andReturn(true);
    $this->model->shouldReceive('getNameAttribute')->andReturn('mutated_name');

    $value = $this->translatableAction->performGetTranslatableAttribute('name');

    expect($value)->toBe('mutated_name');
});

it('sets multi-locale array values via beforeSetAttribute when attribute has a relation', function(): void {
    $model = Mockery::mock(Model::class)->makePartial();
    $localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $localization);

    $localization->shouldReceive('getLocale')->andReturn('fr');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['title']);
    $model->shouldReceive('hasRelation')->with('title')->andReturn(true);
    $model->shouldReceive('getAttributes')->andReturn([]);
    $model->shouldReceive('setRawAttributes')->once();

    $setAttributeCallback = null;
    $model->shouldReceive('bindEvent')->with('model.beforeGetAttribute', Mockery::any())->once();
    $model->shouldReceive('bindEvent')->with('model.beforeSetAttribute', Mockery::on(function($callback) use (&$setAttributeCallback): true {
        $setAttributeCallback = $callback;

        return true;
    }))->once();
    $model->shouldReceive('bindEvent')->with('model.saveInternal', Mockery::any())->once();

    $translatableAction = new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes[$locale] = [];
        }
    };

    $result = $setAttributeCallback('title', ['en' => 'English title', 'fr' => 'French title']);

    $reflection = new ReflectionClass($translatableAction);
    $translatableAttributes = $reflection->getProperty('translatableAttributes');
    $attributes = $translatableAttributes->getValue($translatableAction);

    expect($result)->toBe('French title')
        ->and($attributes['en']['title'])->toBe('English title')
        ->and($attributes['fr']['title'])->toBe('French title');
});

it('sets translated attribute value with mutator', function(): void {
    $this->model->shouldReceive('getAttributes')->andReturn(['name' => 'default_name']);
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $this->model->shouldReceive('hasSetMutator')->with('name')->andReturn(true);
    $this->model->shouldReceive('setNameAttribute')->andReturn('mutated_name');

    $this->translatableAction->setAttributeTranslatedValue('name', 'new_translated_name');
    $value = $this->translatableAction->performSetTranslatableAttribute('name', 'translated_name');

    expect($value)->toBe('mutated_name');
});

it('returns value unchanged when setting attribute on default locale', function(): void {
    $model = Mockery::mock(Model::class)->makePartial();
    $localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $localization);

    $localization->shouldReceive('getLocale')->andReturn('en');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $model->shouldReceive('bindEvent')->times(3);

    $translatableAction = new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = [
                'en' => ['name' => 'original_name'],
            ];
        }
    };

    $result = $translatableAction->performSetTranslatableAttribute('name', 'default_value');

    expect($result)->toBe('default_value');
});

it('sets multi-locale array values via performSetTranslatableAttribute', function(): void {
    $model = Mockery::mock(Model::class);
    $localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $localization);

    $localization->shouldReceive('getLocale')->andReturn('fr');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $model->shouldReceive('getAttributes')->zeroOrMoreTimes()->andReturn(['name' => 'French name']);
    $model->shouldReceive('setRawAttributes')->once()->with(['name' => 'French name']);
    $model->shouldReceive('bindEvent')->times(3);

    $translatableAction = new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = [
                'en' => ['name' => 'original_name'],
                'fr' => ['name' => 'translated_name'],
            ];
        }
    };

    $result = $translatableAction->performSetTranslatableAttribute('name', ['en' => 'English name', 'fr' => 'French name']);

    $reflection = new ReflectionClass($translatableAction);
    $storedTranslations = $reflection->getProperty('translatableAttributes')->getValue($translatableAction);

    expect($result)->toBe('French name')
        ->and($storedTranslations['en']['name'])->toBe('English name')
        ->and($storedTranslations['fr']['name'])->toBe('French name');
});

it('syncs translatable attributes correctly', function(): void {
    $this->model->shouldReceive('getOriginal')->andReturn(['name' => 'original_name'])->once();
    $this->model->shouldReceive('getAttributes')->andReturn(['name' => 'current_name'])->once();
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $this->model->shouldReceive('setRawAttributes')->once();

    $reflection = new ReflectionClass($this->translatableAction);
    $reflection2 = new ReflectionClass($this->translatableAction);
    $translatableAttributes = $reflection->getProperty('translatableAttributes');
    $translatableAttributes->setValue($this->translatableAction, ['fr' => ['name' => 'translated_name']]);

    $translatableOriginals = $reflection2->getProperty('translatableOriginals');
    $translatableOriginals->setValue($this->translatableAction, ['fr' => ['name' => 'original_name']]);

    $this->translatableAction->syncTranslatableAttributes();
});

it('skips restoring attributes when active locale is default', function(): void {
    $model = Mockery::mock(Model::class)->makePartial();
    $localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $localization);

    $localization->shouldReceive('getLocale')->andReturn('en');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $model->shouldReceive('bindEvent')->times(3);

    $translatableAction = new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = [
                'en' => ['name' => 'original_name'],
            ];
        }
    };

    $reflection = new ReflectionClass($translatableAction);
    $translatableAttributes = $reflection->getProperty('translatableAttributes');
    $translatableAttributes->setValue($translatableAction, ['en' => ['name' => 'updated_name']]);

    $translatableOriginals = $reflection->getProperty('translatableOriginals');
    $translatableOriginals->setValue($translatableAction, ['en' => ['name' => 'original_name']]);

    $translatableAction->syncTranslatableAttributes();
});

it('sets active locale correctly', function(): void {
    $this->translatableAction->translatableSetActiveLocale('fr');

    $reflection = new ReflectionClass($this->translatableAction);
    $translatableActiveLocale = $reflection->getProperty('translatableActiveLocale');

    expect($translatableActiveLocale->getValue($this->translatableAction))->toBe('fr');
});

it('gets translated attribute value correctly', function(): void {
    $this->model->shouldReceive('getAttributes')->andReturn(['name' => 'default_name']);
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);

    expect($this->translatableAction->getAttributeTranslatedValue('name'))->toBe('translated_name')
        ->and($this->translatableAction->getAttributeTranslatedValue('name', 'en'))->toBe('original_name')
        ->and($this->translatableAction->getAttributeTranslatedValue('not_found'))->toBeNull();
});

it('sets translated attribute value correctly', function(): void {
    $this->model->shouldReceive('getAttributes')->andReturn(['name' => 'default_name']);

    $this->translatableAction->setAttributeTranslatedValue('name', 'new_translated_name');

    $reflection = new ReflectionClass($this->translatableAction);
    $translatableAttributes = $reflection->getProperty('translatableAttributes');

    $translatableAttributesValue = $translatableAttributes->getValue($this->translatableAction);

    expect($translatableAttributesValue['fr']['name'])->toBe('new_translated_name')
        ->and($this->translatableAction->setAttributeTranslatedValue('name', 'new_translated_name', 'en'))
        ->toBe('new_translated_name');

});

it('checks if attribute is translatable', function(): void {
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);
    $this->model->shouldReceive('hasRelation')->with('name')->andReturn(false);
    $this->model->shouldReceive('hasRelation')->with('other')->andReturn(false);
    $this->model->shouldReceive('hasRelation')->with('relation')->andReturn(true);

    expect($this->translatableAction->isTranslatableAttribute('name'))->toBeTrue()
        ->and($this->translatableAction->isTranslatableAttribute('translatable'))->toBeFalse()
        ->and($this->translatableAction->isTranslatableAttribute('other'))->toBeFalse()
        ->and($this->translatableAction->isTranslatableAttribute('relation'))->toBeFalse();
});

it('checks if translatable attribute is dirty', function(): void {
    $this->model->shouldReceive('getTranslatableAttributes')->andReturn(['name']);

    $reflection = new ReflectionClass($this->translatableAction);
    $reflection2 = new ReflectionClass($this->translatableAction);
    $translatableAttributes = $reflection->getProperty('translatableAttributes');
    $translatableAttributes->setValue($this->translatableAction, ['fr' => ['name' => 'translated_name']]);

    $translatableOriginals = $reflection2->getProperty('translatableOriginals');
    $translatableOriginals->setValue($this->translatableAction, ['fr' => ['name' => 'original_name']]);

    expect($this->translatableAction->isTranslatableDirty('name', 'fr'))->toBeTrue();

    $translatableAttributes->setValue($this->translatableAction, []);
    expect($this->translatableAction->isTranslatableDirty('name', 'fr'))->toBeFalse();

    $translatableAttributes->setValue($this->translatableAction, ['fr' => ['name' => 'translated_name']]);
    $translatableOriginals->setValue($this->translatableAction, []);
    expect($this->translatableAction->isTranslatableDirty('name', 'fr'))->toBeTrue();

    $translatableAttributes->setValue($this->translatableAction, ['fr' => ['name' => 'translated_name']]);
    $translatableOriginals->setValue($this->translatableAction, ['fr' => []]);
    expect($this->translatableAction->isTranslatableDirty('name', 'fr'))->toBeTrue();

    $translatableOriginals->setValue($this->translatableAction, ['fr' => ['name' => 'translated_name']]);
    expect($this->translatableAction->isTranslatableDirty('name', 'fr'))->toBeFalse()
        ->and($this->translatableAction->isTranslatableDirty(null, 'fr'))->toBeFalse();

    $translatableOriginals->setValue($this->translatableAction, ['fr' => ['name' => 'original_name']]);
    expect($this->translatableAction->isTranslatableDirty(null, 'fr'))->toBeTrue();
});

it('disables translation fallback locale', function(): void {
    $result = $this->translatableAction->translatableNoFallbackLocale();

    $reflection = new ReflectionClass($this->translatableAction);
    $translatableUseFallback = $reflection->getProperty('translatableUseFallback');

    expect($translatableUseFallback->getValue($this->translatableAction))->toBeFalse()
        ->and($result)->toBeInstanceOf(Model::class);
});

it('returns empty string when translation is missing and fallback is disabled', function(): void {
    $this->translatableAction->translatableNoFallbackLocale();

    $reflection = new ReflectionClass($this->translatableAction);
    $translatableAttributes = $reflection->getProperty('translatableAttributes');
    $translatableAttributes->setValue($this->translatableAction, ['de' => []]);

    expect($this->translatableAction->getAttributeTranslatedValue('missing', 'de'))->toBe('');
});

it('returns true when translation exists for non-active locale', function(): void {
    $result = $this->translatableAction->hasTranslation('name', 'en');

    expect($result)->toBeTrue();
});

it('checks translation using model attributes for active locale', function(): void {
    $this->model->shouldReceive('getAttributes')->andReturn(['name' => 'active_name']);

    expect($this->translatableAction->hasTranslation('name', 'fr'))->toBeTrue()
        ->and($this->translatableAction->hasTranslation('missing', 'fr'))->toBeFalse();
});

it('returns translatable attributes when model has translatable attributes', function(): void {
    $this->model->shouldReceive('translatable')->andReturn(['name', 'description']);

    expect($this->translatableAction->getTranslatableAttributes())->toBe(['name', 'description']);
});

it('returns empty array when model has no translatable attributes', function(): void {
    $this->model->shouldReceive('translatable')->andReturn(null);

    expect($this->translatableAction->getTranslatableAttributes())->toBeEmpty();
});

it('returns true when model has translatable attributes', function(): void {
    $this->model->shouldReceive('translatable')->andReturn(['name', 'description']);

    expect($this->translatableAction->hasTranslatableAttributes())->toBeTrue();
});

it('returns false when model has no translatable attributes', function(): void {
    $this->model->shouldReceive('translatable')->andReturn(null);

    expect($this->translatableAction->hasTranslatableAttributes())->toBeFalse();
});

it('extends functionality with callback', function(): void {
    $callback = fn(): string => 'extended';

    expect(TranslatableAction::extend($callback))->toBeNull();
});

it('returns the model attribute for the active locale when no translation is stored', function(): void {
    $model = Mockery::mock(Model::class)->makePartial();
    $localization = Mockery::mock(Localization::class);
    app()->instance('translator.localization', $localization);
    $localization->shouldReceive('getLocale')->andReturn('en');
    $localization->shouldReceive('getDefaultLocale')->andReturn('en');
    $model->shouldReceive('getTranslatableAttributes')->andReturn(['content']);
    $model->shouldReceive('bindEvent');
    $model->shouldReceive('getAttributes')->andReturn(['content' => 'Stored in the main table']);

    $action = new class($model) extends TranslatableAction
    {
        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): void
        {
            $this->translatableAttributes = ['en' => []];
        }
    };

    expect($action->getAttributeTranslatedValue('content'))->toBe('Stored in the main table')
        ->and($action->getAttributeTranslatedValue('content', 'en'))->toBe('Stored in the main table');
});

it('follows the application locale on the storefront and the session language in the admin', function(bool $inAdmin, string $expected): void {
    Igniter::partialMock()->shouldReceive('runningInAdmin')->andReturn($inAdmin);
    app()->setLocale('de');
    $model = Mockery::mock(Model::class)->makePartial();
    $model->shouldReceive('bindEvent');

    $action = new class($model) extends TranslatableAction
    {
        public function activeLocale(): string
        {
            return $this->translatableActiveLocale;
        }

        protected function storeTranslatableAttributes($locale = null): void {}

        protected function loadTranslatableAttributes($locale = null): array
        {
            return [];
        }
    };

    expect($action->activeLocale())->toBe($expected);
})->with([
    'storefront' => [false, 'de'],
    'admin' => [true, 'fr'],
]);
