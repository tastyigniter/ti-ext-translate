<?php

declare(strict_types=1);

namespace Igniter\Translate\FormWidgets;

use Igniter\Admin\Classes\AdminController;
use Igniter\Admin\Classes\FormField;
use Igniter\Admin\FormWidgets\Repeater;
use Igniter\Flame\Database\Model;
use Igniter\System\Models\Language;
use Illuminate\Support\Str;
use Override;

class TRLRepeater extends Repeater
{
    use TRLBase;

    protected string $defaultAlias = 'trlrepeater';

    public function __construct(AdminController $controller, FormField $formField, array $configuration = [])
    {
        $this->parentPartialPath[] = '~/app/admin/formwidgets';
        $this->parentPartialPath[] = '~/app/admin/formwidgets/repeater';
        $this->parentAssetPath[] = '~/app/admin/formwidgets/repeater/assets';

        parent::__construct($controller, $formField, $configuration);
    }

    #[Override]
    public function initialize(): void
    {
        parent::initialize();

        $this->initLocale();
    }

    #[Override]
    public function render(): string
    {
        $parentContent = $this->maskAsParent(fn(): string => parent::render());

        if (!$this->isSupported) {
            return $parentContent;
        }

        $this->vars['repeater'] = $parentContent;

        return $this->makePartial('trlrepeater/trlrepeater');
    }

    #[Override]
    public function prepareVars(): void
    {
        parent::prepareVars();
        $this->prepareLocaleVars();
    }

    #[Override]
    public function loadAssets(): void
    {
        $this->maskAsParent(function(): void {
            parent::loadAssets();
        });

        if (Language::supportsLocale()) {
            $this->loadLocaleAssets();
            $this->addJs('igniter.translate::/js/trlrepeater.js');
        }
    }

    #[Override]
    protected function processItemDefinitions()
    {
        parent::processItemDefinitions();

        $translatableFields = [
            'text',
            'textarea',
        ];

        // Rows of a relation are saved on the related model: only its translatable attributes get a translation.
        $rowAttributes = $this->getRowTranslatableAttributes();

        foreach ($this->itemDefinitions['fields'] as $name => &$field) {
            if (is_array($rowAttributes) && !in_array($name, $rowAttributes, true)) {
                continue;
            }

            if (in_array($field['type'], $translatableFields)) {
                $field['type'] = 'trl'.$field['type'];
                $field['controlType'] = 'translatable-repeater';
                $field['attributes'] = array_merge($field['attributes'] ?? [], [
                    'data-translatable-repeater' => implode('.', name_to_array($this->fieldName)),
                ]);
            }
        }
    }

    /**
     * Returns the attributes the related row model translates, or null when the rows are not a relation.
     */
    protected function getRowTranslatableAttributes(): ?array
    {
        $relationName = $this->valueFrom ?: $this->fieldName;
        if (!$this->model instanceof Model || $relationName === '' || !$this->model->hasRelation($relationName)) {
            return null;
        }

        $related = $this->model->makeRelation($relationName);

        return $related->methodExists('getTranslatableAttributes')
            ? $related->getTranslatableAttributes()
            : [];
    }

    #[Override]
    protected function processSaveValue(mixed $value): mixed
    {
        $value = parent::processSaveValue($value);

        if (!$this->isSupported) {
            return $value;
        }

        $fieldName = implode('.', name_to_array($this->fieldName));
        $localeData = array_get(post('TRLTranslate'), $fieldName);

        $result = [];
        foreach ($value ?? [] as $index => $data) {
            $result[$index] = array_merge($data, array_get($localeData, $index, []));
        }

        return $result;
    }

    public function getLocaleSaveValue($value, $fieldName = null)
    {
        $localeData = $this->getLocaleSaveData($fieldName);

        $studKey = Str::studly(implode(' ', name_to_array($fieldName)));
        $mutateMethod = 'set'.$studKey.'AttributeTranslatedValue';

        foreach ($localeData as $locale => $_value) {
            if ($this->model->methodExists($mutateMethod)) {
                $this->model->$mutateMethod($_value, $locale);
            } elseif ($this->model->methodExists('setAttributeTranslatedValue')) {
                $this->model->setAttributeTranslatedValue($fieldName, $_value, $locale);
            }
        }

        return $value;
    }

    public function getLocaleSaveData($fieldName = null): array
    {
        $values = [];
        $data = post('TRLTranslate');

        if (!is_array($data)) {
            return $values;
        }

        $fieldName ??= implode('.', name_to_array($this->fieldName));

        foreach ($data as $locale => $_data) {
            $value = array_get($_data, $fieldName);
            $values[$locale] = $value;
        }

        return $values;
    }
}
