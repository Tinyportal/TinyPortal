/**
 * @package TinyPortal
 * @version 3.1.1
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

(() => {
	const path = document.getElementById('tp_image_upload_path');
	const warning = document.getElementById('tp_image_path_warning');
	if (!path || !path.form || !warning || path.disabled) {
		return;
	}

	// An empty field restores the default directory.
	const normalize = value => (value || path.dataset.defaultPath).replace(/\\/g, '/').replace(/\/+$/, '');
	path.form.addEventListener('submit', event => {
		if (event.defaultPrevented || path.disabled || normalize(path.value) === normalize(path.defaultValue)) {
			return;
		}

		if (!window.confirm(warning.textContent + '\n\n' + path.dataset.confirm)) {
			event.preventDefault();
			path.focus();
		}
	});
})();
