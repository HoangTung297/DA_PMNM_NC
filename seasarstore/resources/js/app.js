import './bootstrap';

const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');

document.querySelectorAll('a[href*="#"]').forEach((link) => {
	link.addEventListener('click', (event) => {
		const targetUrl = new URL(link.href);
		const currentUrl = new URL(window.location.href);

		if (
			targetUrl.origin !== currentUrl.origin
			|| targetUrl.pathname !== currentUrl.pathname
			|| targetUrl.search !== currentUrl.search
			|| !targetUrl.hash
		) {
			return;
		}

		const target = document.querySelector(targetUrl.hash);

		if (!target) {
			return;
		}

		event.preventDefault();
		target.scrollIntoView({ behavior: 'smooth' });
		window.history.pushState(null, '', targetUrl.hash);
	});
});

menuToggle?.addEventListener('click', () => {
	const isOpen = mobileMenu?.classList.toggle('is-open') ?? false;
	menuToggle.setAttribute('aria-expanded', String(isOpen));
});

const searchToggle = document.querySelector('[data-search-toggle]');
const searchPanel = document.querySelector('#header-search-panel');
const searchInput = document.querySelector('#header-product-search');

searchToggle?.addEventListener('click', () => {
	const isOpen = searchPanel?.classList.toggle('is-open') ?? false;

	if (searchPanel) {
		searchPanel.hidden = !isOpen;
	}

	searchToggle.setAttribute('aria-expanded', String(isOpen));

	if (isOpen) {
		searchInput?.focus();
	}
});

document.addEventListener('keydown', (event) => {
	if (event.key === 'Escape' && searchPanel?.classList.contains('is-open')) {
		searchPanel.classList.remove('is-open');
		searchPanel.hidden = true;
		searchToggle?.setAttribute('aria-expanded', 'false');
		searchToggle?.focus();
	}
});

const galleryMainImage = document.querySelector('[data-gallery-main]');

document.querySelectorAll('[data-gallery-thumbnail]').forEach((thumbnail) => {
	thumbnail.addEventListener('click', () => {
		if (!galleryMainImage) {
			return;
		}

		galleryMainImage.src = thumbnail.dataset.imageUrl ?? '';
		galleryMainImage.alt = thumbnail.dataset.imageAlt ?? '';

		document.querySelectorAll('[data-gallery-thumbnail]').forEach((item) => {
			const isActive = item === thumbnail;
			item.classList.toggle('is-active', isActive);
			item.setAttribute('aria-pressed', String(isActive));
		});

		const accountEditForm = document.querySelector('#account-edit-form');
		const accountEditToggle = document.querySelector('[data-account-edit-toggle]');
		const accountEditClose = document.querySelector('[data-account-edit-close]');

		const setAccountEditFormOpen = (isOpen) => {
			if (!accountEditForm || !accountEditToggle) {
				return;
			}

			accountEditForm.hidden = !isOpen;
			accountEditToggle.setAttribute('aria-expanded', String(isOpen));
			accountEditToggle.textContent = isOpen ? 'Đóng chỉnh sửa' : 'Thay đổi thông tin';

			if (isOpen) {
				accountEditForm.querySelector('input:not([type="hidden"])')?.focus();
			} else {
				accountEditToggle.focus();
			}
		};

		accountEditToggle?.addEventListener('click', () => {
			setAccountEditFormOpen(accountEditForm?.hidden ?? false);
		});

		accountEditClose?.addEventListener('click', () => setAccountEditFormOpen(false));
	});
});

document.querySelectorAll('[data-stock-selector]').forEach((sizeSelector) => {
	const quantityInput = sizeSelector.closest('form')?.querySelector('[data-stock-quantity]');

	sizeSelector.addEventListener('change', () => {
		const selectedOption = sizeSelector.selectedOptions[0];
		const availableStock = Number(selectedOption?.dataset.stock ?? 1);

		if (quantityInput) {
			quantityInput.max = String(availableStock);
			quantityInput.value = String(Math.min(Number(quantityInput.value) || 1, availableStock));
		}
	});
});
