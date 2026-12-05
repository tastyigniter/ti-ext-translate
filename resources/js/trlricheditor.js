/*
 * Translatable rich editor field control
 *
 * Data attributes:
 * - data-control="trlricheditor" - enables the control on the wrapper of a rich editor
 * - data-locale-active - the initially active locale
 * - data-placeholder-field - selector of the editor's textarea
 */
;(function () {
    "use strict";

    class TRLRichEditor {
        constructor(element, options) {
            this.options = options
            this.el = element
            this.richEditorEl = this.el.querySelector('[data-control=rich-editor]')
            this.richEditor = this.richEditorEl ? ti.widget.getOrCreate(this.richEditorEl, 'richEditor') : null
            this.activeLocale = options.localeActive

            this.init()
        }

        init() {
            this.translatable = ti.widget.getOrCreate(this.el, 'translatable')

            this.onSetLocale = (event) => this.setActiveLocale(event.detail.locale, event.detail.value)
            this.onChangeContent = () => this.translatable.setLocaleValue(this.richEditor.getContent(), this.activeLocale)

            this.el.addEventListener('ti:translatable.setLocale', this.onSetLocale)

            if (this.getJodit()) this.getJodit().events.on('change', this.onChangeContent)

            this.onDispose = () => this.dispose()
            this.el.addEventListener('ti:control.dispose', this.onDispose, {once: true})
        }

        dispose() {
            this.el.removeEventListener('ti:translatable.setLocale', this.onSetLocale)
            if (this.getJodit()) this.getJodit().events.off('change', this.onChangeContent)

            ti.widget.forget(this.el, 'trlRichEditor')

            this.translatable = null
            this.richEditor = null
            this.richEditorEl = null
            this.el = null
            this.options = null
        }

        getJodit() {
            return this.richEditor && this.richEditor.editor ? this.richEditor.editor : null
        }

        setActiveLocale(locale, localeValue) {
            if (!this.getJodit()) return

            // Save the outgoing locale's content before the editor is overwritten
            if (this.activeLocale && this.activeLocale !== locale) {
                this.translatable.setLocaleValue(this.richEditor.getContent(), this.activeLocale)
            }

            this.activeLocale = locale

            if (typeof localeValue === 'string') {
                this.richEditor.setContent(localeValue)
            }
        }
    }

    TRLRichEditor.DEFAULTS = {
        localeActive: 'en',
        placeholderField: null,
    }

    ti.widget('trlRichEditor', TRLRichEditor, {selector: '[data-control="trlricheditor"]'})
})();
