const frontpageSettings = document.getElementById('frontpage-settings');

frontpageSettings?.addEventListener('invalid', (event) => {
	const section = event.target.closest('details');
	if (section) {
		section.open = true;
	}
}, true);
