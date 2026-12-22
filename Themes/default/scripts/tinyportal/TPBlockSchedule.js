(() => {
	const schedule = document.querySelector('[data-tp-publication-form]');
	if (!schedule) {
		return;
	}

	const section = schedule.closest('details');
	if (section) {
		schedule.addEventListener('invalid', () => {
			section.open = true;
		}, true);
	}

	const modes = schedule.querySelectorAll('[data-tp-publication-mode]');
	const fields = schedule.querySelectorAll('[data-tp-publication]');
	const repeat = schedule.querySelector('[data-tp-publication="recurring"]');
	const updateRepeat = () => {
		if (!repeat || repeat.hidden) {
			return;
		}
		const frequency = repeat.querySelector('[data-tp-repeat-frequency]:checked').value;
		const selectedPattern = repeat.querySelector(`[data-tp-repeat-pattern="${frequency}"]:checked`);
		const pattern = selectedPattern ? selectedPattern.value : '';
		const range = repeat.querySelector('[data-tp-repeat-range]').value;
		for (const group of repeat.querySelectorAll('[data-tp-repeat-for], [data-tp-repeat-when-range]')) {
			const {tpRepeatFor, tpRepeatWhenRange} = group.dataset;
			group.hidden = (tpRepeatFor && tpRepeatFor !== frequency)
				|| (tpRepeatWhenRange && tpRepeatWhenRange !== range);
		}
		for (const input of repeat.querySelectorAll('input, select')) {
			const patternFields = input.closest('[data-tp-repeat-when-pattern]');
			input.disabled = Boolean(input.closest('[hidden]'))
				|| (patternFields !== null && patternFields.dataset.tpRepeatWhenPattern !== pattern);
			input.required = !input.disabled && input.hasAttribute('data-tp-repeat-required');
		}
	};
	if (repeat) {
		repeat.addEventListener('change', updateRepeat);
	}


	const once = schedule.querySelector('[data-tp-publication="once"]');
	const timezone = once.querySelector('[data-tp-once-timezone]').value;
	let clock;
	try {
		clock = new Intl.DateTimeFormat('en-GB', {
			timeZone: timezone, calendar: 'gregory', numberingSystem: 'latn', hourCycle: 'h23',
			year: 'numeric', month: '2-digit', day: '2-digit',
			hour: '2-digit', minute: '2-digit', second: '2-digit'
		});
	} catch (error) {
		// Leave the choice available if local timezone data cannot be read.
	}

	const localStamp = instant => {
		const parts = {};
		for (const {type, value} of clock.formatToParts(instant)) {
			parts[type] = value;
		}
		return Date.parse(parts.year.padStart(4, '0') + '-' + parts.month + '-' + parts.day
			+ 'T' + parts.hour + ':' + parts.minute + ':' + parts.second + 'Z');
	};
	const occursTwice = value => {
		if (!value) {
			return false;
		}
		if (!clock || typeof clock.formatToParts !== 'function') {
			return true;
		}
		const wall = Date.parse(value + 'Z');
		if (!Number.isFinite(wall)) {
			return false;
		}
		// Probe both sides of any nearby timezone transition and round-trip each offset.
		const day = 86400000;
		const offsets = new Set([wall - day, wall, wall + day].map(time => localStamp(time) - time));
		return [...offsets].filter(offset => Number.isFinite(offset) && localStamp(wall - offset) === wall).length > 1;
	};

	const onceDates = once.querySelectorAll('[data-tp-once-time]');
	const updateOccurrences = () => {
		for (const date of onceDates) {
			const choice = date.nextElementSibling;
			const active = !once.hidden && occursTwice(date.value);
			choice.hidden = !active;
			choice.disabled = !active;
			if (!once.hidden && !active) {
				choice.value = '';
			}
		}
	};
	for (const date of onceDates) {
		date.addEventListener('input', updateOccurrences);
		date.addEventListener('change', updateOccurrences);
	}

	const updateVisibility = () => {
		const selected = schedule.querySelector('[data-tp-publication-mode]:checked');
		const mode = selected ? selected.value : '';
		for (const field of fields) {
			const active = field.dataset.tpPublication === mode;
			field.hidden = !active;
			for (const input of field.querySelectorAll('input, select')) {
				input.disabled = !active;
			}
		}
		updateRepeat();
		updateOccurrences();
	};

	for (const mode of modes) {
		mode.addEventListener('change', updateVisibility);
	}
	updateVisibility();
})();
