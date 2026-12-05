/*
 * Translatable repeater field control
 *
 * Data attributes:
 * - data-control="trlrepeater" - enables the control on the wrapper of a repeater
 * - data-locale-active - the initially active locale
 *
 * Repeater item fields use data-control="translatable-repeater", with the visible
 * input in data-placeholder-field and one hidden [data-locale-value] input per locale.
 */
;(function () {
    "use strict";

    // TRLText and TRLRepeater both add this script: only register once
    if (ti.widget.definition('trlRepeater')) return

    const {data: getData} = ti.utils

    class TRLRepeater {
        constructor(element, options) {
            this.options = options
            this.el = element
            this.activeLocale = options.localeActive
            this.loadedFields = new WeakSet()
            this.inputBindings = []

            this.init()
        }

        init() {
            this.translatable = ti.widget.getOrCreate(this.el, 'translatable')

            this.bindLocaleInput()

            this.onSetLocale = (event) => this.setActiveLocale(event.detail.locale)
            this.onItemAdded = () => this.bindLocaleInput()

            this.el.addEventListener('ti:translatable.setLocale', this.onSetLocale)
            window.addEventListener('ti:repeater.itemAdded', this.onItemAdded)

            this.onDispose = () => this.dispose()
            this.el.addEventListener('ti:control.dispose', this.onDispose, {once: true})
        }

        dispose() {
            this.el.removeEventListener('ti:translatable.setLocale', this.onSetLocale)
            window.removeEventListener('ti:repeater.itemAdded', this.onItemAdded)

            this.inputBindings.forEach(({field, placeholder, handler}) => {
                field.classList.remove('trl-loaded')
                if (placeholder) placeholder.removeEventListener('input', handler)
            })
            this.inputBindings = []

            ti.widget.forget(this.el, 'trlRepeater')

            this.translatable = null
            this.activeLocale = null
            this.el = null
            this.options = null
        }

        getFields() {
            return Array.from(this.el.querySelectorAll(this.options.translatableSelector))
        }

        getPlaceholder(field) {
            const selector = getData(field, 'placeholder-field')
            return selector ? document.querySelector(selector) : null
        }

        setActiveLocale(locale) {
            this.activeLocale = locale

            this.getFields().forEach((field) => {
                const placeholder = this.getPlaceholder(field),
                    activeField = field.querySelector('[data-locale-value="'+locale+'"]')

                if (placeholder) placeholder.value = activeField ? activeField.value : ''
            })
        }

        bindLocaleInput() {
            this.getFields().forEach((field) => {
                if (this.loadedFields.has(field)) return
                this.loadedFields.add(field)
                field.classList.add('trl-loaded')

                const placeholder = this.getPlaceholder(field)
                if (!placeholder) {
                    this.inputBindings.push({field, placeholder: null, handler: null})
                    return
                }

                const handler = () => {
                    field.querySelectorAll('[data-locale-value="'+this.activeLocale+'"]').forEach((el) => {
                        el.value = placeholder.value
                    })
                }

                placeholder.addEventListener('input', handler)
                this.inputBindings.push({field, placeholder, handler})
            })
        }
    }

    TRLRepeater.DEFAULTS = {
        localeActive: 'en',
        translatableSelector: '[data-control=translatable-repeater]',
    }

    ti.widget('trlRepeater', TRLRepeater, {selector: '[data-control="trlrepeater"]'})

    // Rename each repeater item's locale inputs to TRLTranslate[<field>][<item index>][...]
    const renamedInputs = new WeakSet()

    ti.render(() => {
        document.querySelectorAll('[data-control="translatable-repeater"]').forEach((field) => {
            const placeholderSelector = getData(field, 'placeholder-field'),
                placeholder = placeholderSelector ? document.querySelector(placeholderSelector) : null,
                fieldName = placeholder ? getData(placeholder, 'translatable-repeater') : undefined

            field.querySelectorAll('[data-locale-value]').forEach((input) => {
                if (renamedInputs.has(input)) return
                renamedInputs.add(input)

                const parent = input.closest('[data-item-index]'),
                    inputName = input.getAttribute('name') || '',
                    postName = inputName.substr(0, inputName.indexOf('[')),
                    postNameLength = postName.length,
                    itemIndex = parent ? getData(parent, 'item-index') : undefined

                input.setAttribute('name', inputName.slice(0, postNameLength)+'['+fieldName+']['+itemIndex+']'+inputName.slice(postNameLength))
            })
        })
    })
})();
