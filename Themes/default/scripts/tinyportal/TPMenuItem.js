/**
 * @package TinyPortal
 * @version 3.1.1
 * @author @rjen - https://www.tinyportal.net
 */
(() => {
	const form = document.getElementById('tp-menu-item');
	if (!form) {
		return;
	}

	const menu = form.elements.tp_menu_menuid;
	const parent = form.elements.tp_menu_parent;
	const type = form.elements.tp_menu_type;
	const name = form.elements.tp_menu_name;
	const destinations = form.querySelectorAll('[data-menu-destination]');
	const placements = form.querySelectorAll('[data-menu-scope]');
	const separatorOption = type.querySelector('[data-menu-separator]');
	const labels = form.querySelectorAll('[data-menu-label]');
	const translations = form.querySelector('[data-menu-translations]');
	const toggleGroups = form.querySelector('[data-menu-toggle-groups]');
	const groups = [...form.querySelectorAll('input[name="tp_menu_groups[]"]')];
	const blockTypes = type.querySelectorAll('[data-menu-block]');
	const linkRows = form.querySelectorAll('[data-menu-link]');
	const sectionDivider = form.querySelector('[data-menu-section-divider]');
	const sections = [...form.querySelectorAll('details[data-tp-section]')];
	const iconUpload = document.getElementById('tp-menu-icon-upload');
	const uploadStatus = document.getElementById('tp-menu-icon-upload-status');
	let suggestedName = '';
	let uploading = false;

	function updateName() {
		const destination = {
			arti: form.elements.tp_menu_article,
			cats: form.elements.tp_menu_category,
			dlitem: form.elements.tp_menu_dlitem,
			dlcat: form.elements.tp_menu_dlcat,
		}[type.value];
		const selected = type.selectedOptions[0];
		const suggestion = destination && destination.value
			? destination.selectedOptions[0].textContent.trim()
			: selected.hasAttribute('data-menu-action') ? selected.textContent.trim() : '';

		if (!name.value.trim() || name.value === suggestedName) {
			name.value = suggestion;
		}

		suggestedName = suggestion;
	}

	function updateForm() {
		const scope = menu.value === '0' ? 'main' : 'block';
		const topLevel = scope === 'main' && parent.value === '';

		for (const option of blockTypes) {
			option.hidden = option.disabled = scope === 'main';
		}
		separatorOption.hidden = separatorOption.disabled = scope !== 'main' || topLevel;
		if (type.selectedOptions[0].disabled) {
			type.value = 'link';
		}

		for (const row of destinations) {
			row.hidden = row.dataset.menuDestination !== type.value;
			const field = row.querySelector('input, select');
			if (field) {
				field.disabled = row.hidden;
				field.required = !row.hidden;
			}
		}

		const isSeparator = type.value === 'separator';
		for (const row of placements) {
			const rowScope = row.dataset.menuScope;
			row.hidden = rowScope === 'top' ? !topLevel : rowScope !== scope;
			if (row.tagName === 'DETAILS') {
				row.hidden = row.hidden || isSeparator;
				row.querySelector('fieldset').disabled = row.hidden;
				continue;
			}
			const field = row.querySelector('input, select');
			if (field) {
				field.disabled = row.hidden || (field === iconUpload && uploading);
			}
		}

		const isSpacer = type.value === 'spac';
		const hasLink = !isSpacer && !isSeparator && type.value !== 'head';
		if (translations) {
			translations.hidden = isSpacer || isSeparator;
			for (const field of translations.querySelectorAll('input')) {
				field.disabled = translations.hidden;
			}
		}
		for (const row of labels) {
			row.hidden = isSeparator;
		}
		name.disabled = isSeparator;
		name.required = !isSpacer && !isSeparator;
		for (const row of linkRows) {
			row.hidden = !hasLink;
		}
		sectionDivider.hidden = sections.every(section => section.hidden);
		form.elements.tp_menu_newlink.disabled = !hasLink;
		for (const group of groups) {
			group.disabled = group.dataset.menuDeniedActions.split(' ').includes(type.value);
			if (group.disabled) {
				group.checked = false;
			}
		}
		updateGroupToggle();
		updateName();
	}

	const icon = form.elements.tp_menu_icon;
	const iconPreview = document.getElementById('tp-menu-icon-preview');
	icon.addEventListener('change', () => {
		const url = icon.selectedOptions[0].dataset.preview;
		iconPreview.hidden = !url;
		if (url) {
			iconPreview.src = url;
		} else {
			iconPreview.removeAttribute('src');
		}
	});

	iconUpload.addEventListener('change', async () => {
		const file = iconUpload.files[0];
		if (!file) {
			return;
		}
		if (file.size > Number(iconUpload.dataset.maxBytes)) {
			uploadStatus.textContent = iconUpload.dataset.tooLarge;
			iconUpload.value = '';
			return;
		}

		const data = new FormData();
		data.append('image', file);
		data.append(iconUpload.dataset.sessionVar, iconUpload.dataset.sessionId);
		uploading = iconUpload.disabled = true;
		uploadStatus.textContent = iconUpload.dataset.uploading;

		try {
			const response = await fetch(iconUpload.dataset.uploadUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: data,
			});
			if (response.status === 413) {
				uploadStatus.textContent = iconUpload.dataset.tooLarge;
				return;
			}
			if (!response.ok) {
				throw new Error('Menu icon upload failed');
			}
			const {filename, url} = await response.json();
			if (typeof filename !== 'string' || !filename || typeof url !== 'string' || !url) {
				throw new Error('Invalid menu icon upload response');
			}
			const option = new Option(filename, filename, false, true);
			option.dataset.preview = url;
			icon.add(option);
			icon.dispatchEvent(new Event('change'));
			uploadStatus.textContent = '';
		} catch {
			uploadStatus.textContent = iconUpload.dataset.uploadFailed;
		} finally {
			uploading = false;
			iconUpload.value = '';
			updateForm();
		}
	});

	form.addEventListener('submit', event => {
		if (uploading) {
			event.preventDefault();
		}
	});

	function updateGroupToggle() {
		const available = groups.filter(group => !group.disabled);
		const selected = available.filter(group => group.checked).length;
		toggleGroups.disabled = available.length === 0;
		toggleGroups.checked = available.length > 0 && selected === available.length;
		toggleGroups.indeterminate = selected > 0 && selected < available.length;
	}

	toggleGroups.closest('label').hidden = groups.length === 0;
	toggleGroups.addEventListener('change', () => {
		for (const group of groups) {
			if (!group.disabled) {
				group.checked = toggleGroups.checked;
			}
		}
		updateGroupToggle();
	});
	for (const group of groups) {
		group.addEventListener('change', updateGroupToggle);
	}
	updateGroupToggle();

	form.addEventListener('change', updateForm);
	updateForm();
})();
