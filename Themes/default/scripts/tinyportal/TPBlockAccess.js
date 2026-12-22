/**
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 */
(() => {
    const overview = document.getElementById('block-access');
    if (!overview) {
        return;
    }

    const form = overview.querySelector('form');
    const blocks = Array.from(overview.querySelectorAll('.tp-block-access-row'));
    form.addEventListener('submit', () => {
        form.elements.open_blocks.value = blocks.filter((block) => block.open)
            .map((block) => block.dataset.blockId).join(',');
    });

    for (const block of blocks) {
        const groups = Array.from(block.querySelectorAll('input[type="checkbox"]'));
        const summary = block.querySelector('[data-block-access-summary]');
        const tools = block.querySelector('[data-block-access-tools]');
        const updateSummary = () => {
            const selected = groups.filter((group) => group.checked).length;
            const counts = [selected, groups.length];
            summary.textContent = selected === 0 ? overview.dataset.noGroups
                : selected === groups.length ? overview.dataset.allGroups
                    : overview.dataset.groupCount.replace(/%([12])\$d/g, (placeholder, index) => counts[index - 1]);
        };

        block.addEventListener('change', updateSummary);
        tools.addEventListener('click', (event) => {
            const action = event.target.dataset.blockAccessSet;
            if (!action) {
                return;
            }

            for (const group of groups) {
                group.checked = action === 'all';
            }
            updateSummary();
        });
        tools.hidden = false;
        updateSummary();
    }
})();
