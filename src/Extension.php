<?php

declare(strict_types=1);

namespace Igniter\Translate;

use Igniter\Admin\Widgets\Form;
use Igniter\System\Classes\BaseExtension;
use Igniter\Translate\Classes\EventRegistry;
use Igniter\Translate\Classes\TranslatedValueRules;
use Igniter\Translate\FormWidgets\TRLMarkdownEditor;
use Igniter\Translate\FormWidgets\TRLRepeater;
use Igniter\Translate\FormWidgets\TRLRichEditor;
use Igniter\Translate\FormWidgets\TRLText;
use Igniter\Translate\FormWidgets\TRLTextarea;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Translate Extension Information File
 */
class Extension extends BaseExtension
{
    public $singletons = [
        EventRegistry::class,
    ];

    #[Override]
    public function register(): void
    {
        parent::register();

        Event::listen('admin.form.extendFieldsBefore', function(Form $widget): void {
            resolve(EventRegistry::class)->registerFormFieldReplacements($widget);
        });
    }

    #[Override]
    public function boot(): void
    {
        resolve(EventRegistry::class)->bootTranslatableModels();

        Event::listen('system.formRequest.extendValidator', function($request, $dataHolder): void {
            resolve(TranslatedValueRules::class)->extendValidator($dataHolder);
        });
    }

    #[Override]
    public function registerFormWidgets(): array
    {
        return [
            TRLText::class => ['code' => 'trltext'],
            TRLTextarea::class => ['code' => 'trltextarea'],
            TRLRichEditor::class => ['code' => 'trlricheditor'],
            TRLMarkdownEditor::class => ['code' => 'trlmarkdowneditor'],
            TRLRepeater::class => ['code' => 'trlrepeater'],
        ];
    }
}
