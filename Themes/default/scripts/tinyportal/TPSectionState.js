/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

(() => {
	const prefix = 'tinyportal:section:' + location.pathname + ':';
	for (const section of document.querySelectorAll('details[data-tp-section]')) {
		const key = prefix + section.dataset.tpSection;
		const defaultOpen = section.open;
		let lastOpen = defaultOpen;

		const restore = (forceOpen = false) => {
			try {
				const stored = sessionStorage.getItem(key);
				section.open = forceOpen || (stored === null ? defaultOpen : stored === 'open');
			} catch (error) {
				// Keep the section usable when browser storage is unavailable.
			}
			lastOpen = section.open;
		};
		const save = () => {
			if (section.open === lastOpen) {
				return;
			}
			lastOpen = section.open;
			try {
				sessionStorage.setItem(key, section.open ? 'open' : 'closed');
			} catch (error) {
				// Toggling remains available without remembering the state.
			}
		};

		restore(section.hasAttribute('data-tp-section-force-open'));
		section.addEventListener('toggle', save);
		window.addEventListener('pagehide', save);
		window.addEventListener('pageshow', event => {
			if (event.persisted) {
				restore();
			}
		});
	}
})();
