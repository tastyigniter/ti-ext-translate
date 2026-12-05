/*
 * Translatable field control
 *
 * Data attributes:
 * - data-control="translatable" - enables the control on an element
 * - data-locale-active - the initially active locale
 * - data-placeholder-field - selector of the visible input that edits the active locale
 *
 * Events (on the control element, not bubbling):
 * - ti:translatable.setLocale - detail: {locale, value}
 *
 * JavaScript API:
 * const translatable = ti.widget.getOrCreate(el, 'translatable')
 * translatable.setLocale('fr')
 * translatable.getLocaleValue('fr') / translatable.setLocaleValue(value[, locale])
 */
;(function () {
    "use strict";

    const {data: getData} = ti.utils

    class Translatable {
        constructor(element, options) {
            this.options = options
            this.el = element
            this.dropdowns = Array.from(this.el.querySelectorAll('[data-locale-dropdown]'))
            this.activeButtons = Array.from(this.el.querySelectorAll('[data-locale-toggle]'))
            this.placeholder = this.options.placeholderField ? document.querySelector(this.options.placeholderField) : null

            this.activeLocale = this.options.localeActive

            this.init()
        }

        init() {
            this.setButtonText(this.activeLocale)
            this.toggleActiveLocale(this.activeLocale)

            this.dropdowns.forEach((dropdown) => {
                ti.on(dropdown, 'click', '[data-locale-switch]', (event, target) => this.onSwitchLocale(event, target))
            })

            this.bindLocaleInput()

            // Text typed (or filled in) before this script ran never fired the
            // input event below, so copy it across now.
            if (this.placeholder && this.getLocaleElement(this.activeLocale)
                && this.placeholder.value !== this.getLocaleValue(this.activeLocale))
                this.setLocaleValue(this.placeholder.value)

            this.onDispose = () => this.dispose()
            this.el.addEventListener('ti:control.dispose', this.onDispose, {once: true})
        }

        dispose() {
            this.dropdowns.forEach((dropdown) => ti.off(dropdown, 'click'))
            if (this.placeholder && this.onPlaceholderInput) {
                this.placeholder.removeEventListener('input', this.onPlaceholderInput)
                this.placeholder.removeEventListener('change', this.onPlaceholderInput)
            }

            ti.widget.forget(this.el, 'translatable')

            this.el = null
            this.dropdowns = null
            this.activeButtons = null
            this.placeholder = null
            this.options = null
        }

        onSwitchLocale(event, target) {
            const currentLocale = this.activeLocale,
                selectedLocale = getData(target, 'locale-switch')

            this.toggleActiveLocale(selectedLocale)

            if (selectedLocale !== currentLocale) {
                this.setLocale(selectedLocale)
            }

            // Ctrl/Cmd + click switches every translatable field in the form
            if (event.ctrlKey || event.metaKey) {
                event.preventDefault()
                const form = this.el.closest('form')
                if (form) {
                    form.querySelectorAll('[data-locale-switch="'+selectedLocale+'"]').forEach((el) => {
                        if (el !== target) el.click()
                    })
                }
            }
        }

        bindLocaleInput() {
            if (!this.placeholder) return

            this.onPlaceholderInput = () => this.setLocaleValue(this.placeholder.value)
            this.placeholder.addEventListener('input', this.onPlaceholderInput)
            this.placeholder.addEventListener('change', this.onPlaceholderInput)
        }

        setButtonText(locale) {
            this.activeButtons.forEach((button) => {
                button.textContent = locale
            })
        }

        toggleActiveLocale(locale) {
            this.dropdowns.forEach((dropdown) => {
                dropdown.querySelectorAll('[data-locale-switch]').forEach((el) => {
                    el.classList.toggle('active', getData(el, 'locale-switch') === locale)
                })
            })
        }

        getLocaleElements(locale) {
            return Array.from(this.el.querySelectorAll('[data-locale-value="'+locale+'"]'))
        }

        getLocaleElement(locale) {
            return this.getLocaleElements(locale)[0] || null
        }

        getLocaleValue(locale) {
            const el = this.getLocaleElement(locale)
            return el ? el.value : null
        }

        setLocaleValue(value, locale) {
            this.getLocaleElements(locale || this.activeLocale).forEach((el) => {
                el.value = value
            })
        }

        setLocale(locale) {
            this.activeLocale = locale

            const value = this.getLocaleValue(locale)

            this.setButtonText(locale)
            if (this.placeholder) this.placeholder.value = value === null ? '' : value

            ti.trigger(this.el, 'ti:translatable.setLocale', {locale, value}, {bubbles: false, cancelable: false})

            // Former jQuery event, for code still listening with $(el).on('setLocale.ti.translatable')
            if (ti.compat && ti.compat.jQuery) {
                ti.compat.jQuery(this.el).triggerHandler('setLocale.ti.translatable', [locale, value])
            }
        }
    }

    Translatable.DEFAULTS = {
        localeActive: 'en',
        placeholderField: null,
    }

    ti.widget('translatable', Translatable)
})();
