import './bootstrap';

const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');
const mainNavLinks = [...(mobileMenu?.querySelectorAll('[data-nav-section]') ?? [])];

const updateMainNavActiveLink = () => {
	const currentUrl = new URL(window.location.href);
	const activeLink = mainNavLinks.find((link) => {
		const linkUrl = new URL(link.href);
		return linkUrl.pathname === currentUrl.pathname && linkUrl.hash === currentUrl.hash && Boolean(linkUrl.hash);
	}) ?? mainNavLinks.find((link) => {
		const linkUrl = new URL(link.href);
		return linkUrl.pathname === currentUrl.pathname && !linkUrl.hash;
	});

	if (activeLink) {
		mainNavLinks.forEach((link) => link.classList.toggle('active', link === activeLink));
	}
};

updateMainNavActiveLink();
window.addEventListener('hashchange', updateMainNavActiveLink);
window.addEventListener('popstate', updateMainNavActiveLink);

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
		updateMainNavActiveLink();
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

document.querySelectorAll('[data-cart-auto-update]').forEach((form) => {
	form.addEventListener('change', (event) => {
		if (event.target instanceof HTMLInputElement || event.target instanceof HTMLSelectElement) {
			form.requestSubmit();
		}
	});
});

const cartToast = document.querySelector('[data-cart-toast]');
const cartCount = document.querySelector('.cart-count');
let cartToastTimeout;

const showCartToast = (message, isError = false) => {
	if (!cartToast) {
		return;
	}

	window.clearTimeout(cartToastTimeout);
	cartToast.textContent = message;
	cartToast.hidden = false;
	cartToast.classList.toggle('cart-toast-error', isError);
	cartToast.setAttribute('role', isError ? 'alert' : 'status');
	cartToast.setAttribute('aria-live', isError ? 'assertive' : 'polite');
	cartToastTimeout = window.setTimeout(() => {
		cartToast.hidden = true;
	}, 3500);
};

document.querySelectorAll('[data-cart-form]').forEach((form) => {
	form.addEventListener('submit', async (event) => {
		event.preventDefault();

		const loginUrl = document.body.dataset.loginUrl || '/login';
		if (document.body.dataset.authenticated === 'false') {
			window.location.assign(loginUrl);
			return;
		}

		const submitButton = form.querySelector('button[type="submit"]');
		if (submitButton?.disabled) {
			return;
		}

		if (submitButton) {
			submitButton.disabled = true;
			submitButton.setAttribute('aria-busy', 'true');
		}

		try {
			const response = await fetch(form.action, {
				method: form.method,
				body: new FormData(form),
				headers: {
					Accept: 'application/json',
					'X-Requested-With': 'XMLHttpRequest',
				},
				credentials: 'same-origin',
			});

			if (response.status === 401) {
				window.location.assign(loginUrl);
				return;
			}

			const result = await response.json();

			if (!response.ok) {
				showCartToast(result.message ?? Object.values(result.errors ?? {}).flat()[0] ?? 'Không thể thêm sản phẩm vào giỏ hàng.', true);
				return;
			}

			if (cartCount && Number.isFinite(Number(result.cart_count))) {
				cartCount.textContent = String(result.cart_count);
				cartCount.classList.remove('is-updated');
				void cartCount.offsetWidth;
				cartCount.classList.add('is-updated');
				document.querySelector('.cart-button')?.setAttribute('aria-label', `Giỏ hàng (${result.cart_count} mặt hàng)`);
			}

			showCartToast(result.message ?? 'Đã thêm sản phẩm vào giỏ hàng.');
		} catch (error) {
			console.error('Không thể cập nhật giỏ hàng.', error);
			showCartToast('Không thể thêm sản phẩm vào giỏ hàng. Vui lòng thử lại.', true);
		} finally {
			if (submitButton) {
				submitButton.disabled = false;
				submitButton.removeAttribute('aria-busy');
			}
		}
	});
});
