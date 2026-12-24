/*
 * Translatable markdown editor field control
 *
 * Data attributes:
 * - data-control="trlmarkdowneditor" - enables the control on the wrapper of a markdown editor
 * - data-locale-active - the initially active locale
 * - data-placeholder-field - selector of the editor's textarea
 */
;(function () {
    "use strict";

    class TRLMarkdownEditor {
        constructor(element, options) {
            this.options = options
            this.el = element
            this.markdownEditorEl = this.el.querySelector('[data-control=markdowneditor]')
            this.markdownEditor = this.markdownEditorEl ? ti.widget.getOrCreate(this.markdownEditorEl, 'markdownEditor') : null
            this.activeLocale = options.localeActive

            this.init()
        }

        init() {
            this.translatable = ti.widget.getOrCreate(this.el, 'translatable')

            this.onSetLocale = (event) => this.setActiveLocale(event.detail.locale, event.detail.value)
            this.onChangeContent = (codeMirror) => this.translatable.setLocaleValue(codeMirror.getValue(), this.activeLocale)

            this.el.addEventListener('ti:translatable.setLocale', this.onSetLocale)

            if (this.getCodeMirror()) this.getCodeMirror().on('change', this.onChangeContent)

            this.onDispose = () => this.dispose()
            this.el.addEventListener('ti:control.dispose', this.onDispose, {once: true})
        }

        dispose() {
            this.el.removeEventListener('ti:translatable.setLocale', this.onSetLocale)
            if (this.getCodeMirror()) this.getCodeMirror().off('change', this.onChangeContent)

            ti.widget.forget(this.el, 'trlMarkdownEditor')

            this.translatable = null
            this.markdownEditor = null
            this.markdownEditorEl = null
            this.el = null
            this.options = null
        }

        getCodeMirror() {
            return this.markdownEditor && this.markdownEditor.editor ? this.markdownEditor.editor.codemirror : null
        }

        setActiveLocale(locale, localeValue) {
            const codeMirror = this.getCodeMirror()
            if (!codeMirror) return

            // Save the outgoing locale's content before the editor is overwritten
            if (this.activeLocale && this.activeLocale !== locale) {
                this.translatable.setLocaleValue(codeMirror.getValue(), this.activeLocale)
            }

            this.activeLocale = locale

            if (typeof localeValue === 'string') {
                codeMirror.setValue(localeValue)
            }
        }
    }

    TRLMarkdownEditor.DEFAULTS = {
        localeActive: 'en',
        placeholderField: null,
    }

    ti.widget('trlMarkdownEditor', TRLMarkdownEditor, {selector: '[data-control="trlmarkdowneditor"]'})
})();
