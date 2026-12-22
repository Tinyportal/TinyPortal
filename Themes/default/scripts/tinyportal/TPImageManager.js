/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 */
(() => {
	const manager = document.getElementById('tp-image-manager');
	const dialog = document.getElementById('tp-image-manager-preview-dialog');
	if (!manager || !dialog || typeof dialog.showModal !== 'function') {
		return;
	}

	const title = document.getElementById('tp-image-manager-preview-title');
	const image = dialog.querySelector('img');
	let opener;

	manager.addEventListener('click', event => {
		const link = event.target.closest('a[data-tp-image-preview]');
		if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
			return;
		}

		event.preventDefault();
		opener = link;
		title.textContent = link.dataset.tpImagePreview;
		image.alt = title.textContent;
		image.src = link.href;
		dialog.showModal();
	});

	dialog.addEventListener('close', () => {
		image.removeAttribute('src');
		opener.focus();
	});
})();
