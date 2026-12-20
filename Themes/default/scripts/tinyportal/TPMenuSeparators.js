/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 */
(() => {
	for (const link of document.querySelectorAll('li > a[href="#tp-smf-submenu-separator"]')) {
		const item = link.parentElement;
		item.classList.add('tp-smf-submenu-separator');
		link.replaceWith(document.createElement('hr'));
	}
})();
