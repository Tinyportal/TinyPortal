/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

(() => {
	const panels = document.querySelectorAll('details[data-tp-block-publication-panel]');
	const prefix = 'tinyportal:block-publications:' + location.pathname + ':';

	panels.forEach((panel) => {
		const key = prefix + panel.dataset.tpBlockPublicationPanel;
		const restore = () => {
			try {
				panel.open = sessionStorage.getItem(key) !== 'closed';
			} catch (error) {
				// Leave the section usable when browser storage is unavailable.
			}
		};

		restore();
		window.addEventListener('pageshow', restore);

		panel.addEventListener('toggle', () => {
			try {
				sessionStorage.setItem(key, panel.open ? 'open' : 'closed');
			} catch (error) {
				// The section can still be toggled without remembering its state.
			}
		});
	});
})();
