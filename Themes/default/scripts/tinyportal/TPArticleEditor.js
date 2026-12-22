/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

(() => {
	const content = document.getElementById('tp_article_content');
	if (!content || !content.form) {
		return;
	}

	const form = content.form;
	const external = document.getElementById('tp_article_external');
	const path = document.getElementById('tp_article_fileimport');
	const intro = document.getElementById('tp_article_show_intro');
	const savedType = document.getElementById('tp_article_saved_type');
	const editors = content.querySelectorAll('[data-tp-article-editor]');

	function resizeVisibleEditors() {
		for (const panel of editors) {
			if (!panel.getClientRects().length) {
				continue;
			}

			const textarea = panel.querySelector('textarea[name]');
			const engine = panel.dataset.tpArticleEditor === 'html'
				? (window.tpHtmlEditor || window.sceditor)
				: window.sceditor;
			const editor = textarea && engine && engine.instance(textarea);
			if (!editor) {
				continue;
			}

			editor.width('100%');
		}
	}

	function updateArticleType() {
		const selectedType = form.querySelector('input[name="tp_article_type"]:checked');
		if (!selectedType) {
			return;
		}

		if (savedType) {
			savedType.hidden = selectedType.value === savedType.dataset.savedType;
		}

		const isExternal = selectedType.value === 'import';
		if (external && path) {
			external.hidden = !isExternal;
			path.disabled = !isExternal;
			path.required = isExternal;
		}
		content.hidden = isExternal;
		content.disabled = isExternal;

		for (const editor of editors) {
			const inactive = editor.dataset.tpArticleEditor !== selectedType.value;
			editor.hidden = inactive;
			editor.disabled = inactive;
		}
	}

	function updateIntro() {
		const useIntro = document.getElementById('tp_article_useintro');
		if (intro && useIntro) {
			intro.hidden = !useIntro.checked;
		}
	}

	form.addEventListener('invalid', (event) => {
		const section = event.target.closest('details.tp_article_section');
		if (section) {
			section.open = true;
		}
	}, true);

	form.addEventListener('change', (event) => {
		if (event.target.name === 'tp_article_type') {
			updateArticleType();
			resizeVisibleEditors();
		}
		else if (event.target.name === 'tp_article_useintro') {
			updateIntro();
			resizeVisibleEditors();
		}
	});

	const openSections = form.elements.tp_article_open_sections;
	if (openSections) {
		form.addEventListener('submit', () => {
			openSections.value = Array.from(form.querySelectorAll('[data-tp-article-section][open]'), (section) => (
				section.dataset.tpArticleSection
			)).join(',');
		});
	}

	updateArticleType();
	updateIntro();
})();

(() => {
	const search = document.getElementById('tp_article_author_search');
	const author = document.getElementById('tp_article_authorid');
	if (!search || !author || typeof smc_AutoSuggest !== 'function') {
		return;
	}

	const initialName = search.value;
	const initialId = author.value;
	let selectedName = initialName;

	window.tpArticleAuthorSuggest = new smc_AutoSuggest({
		sSelf: 'tpArticleAuthorSuggest',
		sSessionId: smf_session_id,
		sSessionVar: smf_session_var,
		sSuggestId: search.id,
		sControlId: search.id,
		sSearchType: 'member',
		bItemList: false
	});

	const suggest = window.tpArticleAuthorSuggest;
	const selectMember = suggest.itemClicked;
	suggest.itemClicked = function (item) {
		selectMember.call(this, item);
		selectedName = search.value;
		author.value = item.sItemId;
		search.setCustomValidity('');
	};

	search.addEventListener('input', () => {
		if (search.value === initialName) {
			author.value = initialId;
			selectedName = initialName;
		}
		search.setCustomValidity(search.value === selectedName ? '' : search.dataset.selectionMessage);
	});
})();
