/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

(() => {
	const settings = document.getElementById('dlsettings');
	const form = settings && settings.closest('form');
	if (!form) {
		return;
	}

	const sections = settings.querySelectorAll('[data-tp-dl-section]');
	const openSections = form.elements.tp_dl_open_sections;
	const bbcField = settings.querySelector('[data-tp-dl-editor="bbc"] textarea[name]');
	const panels = new Map(Array.from(settings.querySelectorAll('[data-tp-dl-editor]'), (panel) => [
		panel.dataset.tpDlEditor, panel
	]));
	const drafts = new Map();
	let activeMode = settings.querySelector('[data-tp-dl-editor]:not([hidden])').dataset.tpDlEditor;
	let displayedValue;

	function getEditor(mode, field) {
		const engine = mode === 'html' ? window.tpHtmlEditor : window.sceditor;
		return mode !== '' && engine && engine.instance(field);
	}

	function switchEditor(mode) {
		const active = panels.get(activeMode);
		const activeField = active.querySelector('textarea[name]');
		const activeEditor = getEditor(activeMode, activeField);
		const value = activeEditor ? activeEditor.val() : activeField.value;

		// Keep the previous representation when switching back without editing.
		if (value !== displayedValue) {
			drafts.clear();
		}
		drafts.set(activeMode, value);

		const bbcEditor = getEditor('bbc', bbcField);
		let nextValue = drafts.get(mode);
		if (nextValue === undefined) {
			nextValue = value;
			if (activeMode === 'bbc' && bbcEditor && typeof bbcEditor.fromBBCode === 'function') {
				nextValue = bbcEditor.fromBBCode(value, true);
			}
			else if (mode === 'bbc' && bbcEditor && typeof bbcEditor.toBBCode === 'function') {
				nextValue = bbcEditor.toBBCode(value);
			}
		}

		active.hidden = true;
		active.disabled = true;

		const next = panels.get(mode);
		next.hidden = false;
		next.disabled = false;
		const nextField = next.querySelector('textarea[name]');
		const nextEditor = getEditor(mode, nextField);
		if (nextEditor) {
			nextEditor.val(nextValue);
			nextEditor.width('100%');
			displayedValue = nextEditor.val();
		}
		else {
			nextField.value = nextValue;
			displayedValue = nextField.value;
		}
		activeMode = mode;
	}

	form.addEventListener('change', (event) => {
		const field = event.target;
		if (field.name === 'tp_dl_wysiwyg' && field.checked && field.value !== activeMode) {
			switchEditor(field.value);
		}
	});

	form.addEventListener('invalid', (event) => {
		const section = event.target.closest('[data-tp-dl-section]');
		if (section) {
			section.open = true;
		}
	}, true);

	form.addEventListener('submit', () => {
		openSections.value = Array.from(sections)
			.filter((section) => section.open)
			.map((section) => section.dataset.tpDlSection)
			.join(',');
	});
})();
