import '../js/bootstrap';

const categorySelector = document.querySelector('#category_id');
const sizeStockGroups = document.querySelector('[data-size-stock-groups]');

if (categorySelector instanceof HTMLSelectElement && sizeStockGroups) {
	const updateSizeStockGroups = () => {
		const selectedOption = categorySelector.selectedOptions[0];
		let visibleTypes = [];

		try {
			visibleTypes = JSON.parse(selectedOption?.dataset.sizeTypes ?? '[]');
		} catch (error) {
			console.error('Unable to read size types for the selected category.', error);
		}

		sizeStockGroups.querySelectorAll('[data-size-group]').forEach((group) => {
			const isVisible = visibleTypes.includes(group.dataset.sizeGroup);
			group.hidden = !isVisible;
			group.querySelectorAll('input').forEach((input) => {
				input.disabled = !isVisible;
			});
		});
	};

	categorySelector.addEventListener('change', updateSizeStockGroups);
	updateSizeStockGroups();
}