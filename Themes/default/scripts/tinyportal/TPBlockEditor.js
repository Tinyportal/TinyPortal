/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

(() => {
	const editor = document.getElementById('editblock');
	const form = editor && editor.closest('form');
	const openSections = form && form.elements.tp_block_open_sections;
	if (!openSections) {
		return;
	}

	form.addEventListener('submit', () => {
		openSections.value = Array.from(form.querySelectorAll('[data-tp-block-section][open]'), (section) => (
			section.dataset.tpBlockSection
		)).join(',');
	});
})();
