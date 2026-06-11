(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var trigger = event.target.closest('.wccp-remove-item');
		var emptyCartTrigger = event.target.closest('.wccp-empty-cart-link');

		if (emptyCartTrigger) {
			if (!window.confirm('Are you sure you want to empty your cart?')) {
				event.preventDefault();
			}

			return;
		}

		if (!trigger) {
			return;
		}

		trigger.classList.add('is-loading');
		trigger.setAttribute('aria-disabled', 'true');
	});
}());
