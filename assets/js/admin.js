(function () {
	'use strict';

	var __ = window.wp.i18n.__;
	var sprintf = window.wp.i18n.sprintf;
	var dragged = null;
	var deletedSection = null;
	var deletedNext = null;

	function sections() {
		return document.getElementById('cokama-pl-sections');
	}

	function renumber() {
		var root = sections();
		if (!root) {
			return;
		}
		Array.prototype.forEach.call(root.querySelectorAll('.cokama-pl-section'), function (section, s) {
			section.setAttribute('data-section', String(s));
			Array.prototype.forEach.call(section.querySelectorAll('[name]'), function (field) {
				field.name = field.name.replace(/sections\[\d+]/, 'sections[' + s + ']');
			});
			Array.prototype.forEach.call(section.querySelectorAll('.cokama-pl-item'), function (item, i) {
				Array.prototype.forEach.call(item.querySelectorAll('[name]'), function (field) {
					field.name = field.name.replace(/\[items]\[\d+]/, '[items][' + i + ']');
				});
			});
		});
	}

	function move(node, direction) {
		if (!node || !node.parentNode) {
			return;
		}
		if (direction < 0 && node.previousElementSibling) {
			node.parentNode.insertBefore(node, node.previousElementSibling);
		}
		if (direction > 0 && node.nextElementSibling) {
			node.parentNode.insertBefore(node.nextElementSibling, node);
		}
		renumber();
		preview();
	}

	function tagChecks(base) {
		var tags = [
			['vegan', __('Vegan', 'cokama-price-lists')],
			['vegetarian', __('Vegetarian', 'cokama-price-lists')],
			['gluten_free', __('Gluten free', 'cokama-price-lists')],
			['dairy_free', __('Dairy free', 'cokama-price-lists')],
			['spicy', __('Spicy', 'cokama-price-lists')],
			['new', __('New', 'cokama-price-lists')],
			['popular', __('Popular', 'cokama-price-lists')]
		];
		return tags.map(function (tag) {
			return '<label><input type="checkbox" name="' + base + '[tags][]" value="' + tag[0] + '" /> ' + tag[1] + '</label> ';
		}).join('');
	}

	function allergenChecks(base) {
		var names = [
			__('Celery', 'cokama-price-lists'),
			__('Cereals containing gluten', 'cokama-price-lists'),
			__('Crustaceans', 'cokama-price-lists'),
			__('Eggs', 'cokama-price-lists'),
			__('Fish', 'cokama-price-lists'),
			__('Lupin', 'cokama-price-lists'),
			__('Milk', 'cokama-price-lists'),
			__('Molluscs', 'cokama-price-lists'),
			__('Mustard', 'cokama-price-lists'),
			__('Nuts', 'cokama-price-lists'),
			__('Peanuts', 'cokama-price-lists'),
			__('Sesame', 'cokama-price-lists'),
			__('Soya', 'cokama-price-lists'),
			__('Sulphites', 'cokama-price-lists')
		];
		return names.map(function (name, index) {
			var number = index + 1;
			return '<label><input type="checkbox" name="' + base + '[allergens][]" value="' + number + '" /> ' + number + ' ' + name + '</label> ';
		}).join('');
	}

	function itemTemplate(sectionIndex, itemIndex) {
		var base = 'sections[' + sectionIndex + '][items][' + itemIndex + ']';
		var wrap = document.createElement('div');
		wrap.className = 'cokama-pl-item';
		wrap.setAttribute('draggable', 'true');
		wrap.innerHTML =
			'<input type="hidden" name="' + base + '[id]" value="" />' +
			'<p><label>' + __('Item', 'cokama-price-lists') + ' <input type="text" class="cokama-pl-quick-name" name="' + base + '[name]" value="" /></label> ' +
			'<label>' + __('Price', 'cokama-price-lists') + ' <input type="text" class="cokama-pl-quick-price" name="' + base + '[price]" value="" /></label></p>' +
			'<p><label>' + __('Description', 'cokama-price-lists') + '<br /><textarea name="' + base + '[description]" rows="2" class="large-text"></textarea></label></p>' +
			'<p><label>' + __('First price label', 'cokama-price-lists') + ' <input type="text" name="' + base + '[price_label]" value="" /></label> ' +
			'<label>' + __('Second price label', 'cokama-price-lists') + ' <input type="text" name="' + base + '[price2_label]" value="" /></label> ' +
			'<label>' + __('Second price', 'cokama-price-lists') + ' <input type="text" name="' + base + '[price2]" value="" /></label></p>' +
			'<p>' + __('Tags', 'cokama-price-lists') + ' ' + tagChecks(base) +
			'<label>' + __('Custom tags', 'cokama-price-lists') + ' <input type="text" name="' + base + '[custom_tags]" value="" /></label></p>' +
			'<p>' + __('Allergens', 'cokama-price-lists') + ' ' + allergenChecks(base) + '</p>' +
			'<p><label><input type="checkbox" name="' + base + '[hidden]" value="1" /> ' + __('Hidden', 'cokama-price-lists') + '</label> ' +
			'<button type="button" class="button cokama-pl-item-up">' + __('Move item up', 'cokama-price-lists') + '</button> ' +
			'<button type="button" class="button cokama-pl-item-down">' + __('Move item down', 'cokama-price-lists') + '</button></p>';
		return wrap;
	}

	function sectionTemplate(index) {
		var fieldset = document.createElement('fieldset');
		fieldset.className = 'cokama-pl-section';
		fieldset.setAttribute('draggable', 'true');
		fieldset.setAttribute('data-section', String(index));
		fieldset.innerHTML =
			'<legend>' + __('Section', 'cokama-price-lists') + '</legend>' +
			'<input type="hidden" name="sections[' + index + '][id]" value="" />' +
			'<p><label>' + __('Section title', 'cokama-price-lists') + ' <input type="text" name="sections[' + index + '][title]" value="" /></label> ' +
			'<button type="button" class="button cokama-pl-up">' + __('Move up', 'cokama-price-lists') + '</button> ' +
			'<button type="button" class="button cokama-pl-down">' + __('Move down', 'cokama-price-lists') + '</button> ' +
			'<button type="button" class="button cokama-pl-delete-section">' + __('Delete section', 'cokama-price-lists') + '</button></p>' +
			'<div class="cokama-pl-items"></div>' +
			'<p><button type="button" class="button cokama-pl-add-item">' + __('Add item', 'cokama-price-lists') + '</button></p>';
		return fieldset;
	}

	function preview() {
		var form = document.getElementById('cokama-pl-editor');
		var box = document.getElementById('cokama-pl-preview');
		if (!form || !box || !window.cokamaPlAdmin) {
			return;
		}
		var data = new FormData(form);
		data.append('action', 'cokama_pl_preview');
		data.append('nonce', window.cokamaPlAdmin.nonce);
		fetch(window.cokamaPlAdmin.ajax, { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) {
				return response.json();
			})
			.then(function (payload) {
				if (payload && payload.success && payload.data && payload.data.html) {
					box.innerHTML = payload.data.html;
				}
			})
			.catch(function () {});
	}

	function showUndo(show) {
		var notice = document.getElementById('cokama-pl-section-undo');
		if (notice) {
			notice.hidden = !show;
		}
	}

	document.addEventListener('click', function (event) {
		var target = event.target;
		if (!(target instanceof HTMLElement)) {
			return;
		}
		if (target.id === 'cokama-pl-add-section' && sections()) {
			sections().appendChild(sectionTemplate(sections().querySelectorAll('.cokama-pl-section').length));
			preview();
		}
		if (target.classList.contains('cokama-pl-add-item')) {
			var section = target.closest('.cokama-pl-section');
			var items = section ? section.querySelector('.cokama-pl-items') : null;
			if (section && items) {
				items.appendChild(itemTemplate(section.getAttribute('data-section') || '0', items.querySelectorAll('.cokama-pl-item').length));
			}
		}
		if (target.classList.contains('cokama-pl-up')) {
			move(target.closest('.cokama-pl-section'), -1);
		}
		if (target.classList.contains('cokama-pl-down')) {
			move(target.closest('.cokama-pl-section'), 1);
		}
		if (target.classList.contains('cokama-pl-item-up')) {
			move(target.closest('.cokama-pl-item'), -1);
		}
		if (target.classList.contains('cokama-pl-item-down')) {
			move(target.closest('.cokama-pl-item'), 1);
		}
		if (target.classList.contains('cokama-pl-delete-section')) {
			var doomed = target.closest('.cokama-pl-section');
			if (doomed && doomed.parentNode) {
				deletedSection = doomed;
				deletedNext = doomed.nextElementSibling;
				doomed.parentNode.removeChild(doomed);
				renumber();
				preview();
				showUndo(true);
			}
		}
		if (target.id === 'cokama-pl-undo-section' && deletedSection && sections()) {
			if (deletedNext && deletedNext.parentNode === sections()) {
				sections().insertBefore(deletedSection, deletedNext);
			} else {
				sections().appendChild(deletedSection);
			}
			deletedSection = null;
			deletedNext = null;
			renumber();
			preview();
			showUndo(false);
		}
		if (target.classList.contains('cokama-pl-copy')) {
			var code = target.getAttribute('data-code') || '';
			if (navigator.clipboard && code) {
				navigator.clipboard.writeText(code);
			}
		}
		if (target.getAttribute('data-preview')) {
			var previewBox = document.getElementById('cokama-pl-preview');
			if (previewBox) {
				previewBox.className = 'cokama-pl-preview is-' + target.getAttribute('data-preview');
			}
		}
		if (target.id === 'cokama-pl-dismiss-pro' && window.cokamaPlAdmin) {
			var body = new FormData();
			body.append('action', 'cokama_pl_dismiss_pro');
			body.append('nonce', target.getAttribute('data-nonce') || '');
			fetch(window.cokamaPlAdmin.ajax, { method: 'POST', body: body, credentials: 'same-origin' });
			if (target.parentNode) {
				target.parentNode.style.display = 'none';
			}
		}
	});

	document.addEventListener('dragstart', function (event) {
		var target = event.target;
		if (!(target instanceof HTMLElement)) {
			return;
		}
		dragged = target.closest('.cokama-pl-item, .cokama-pl-section');
	});

	document.addEventListener('dragover', function (event) {
		if (dragged) {
			event.preventDefault();
		}
	});

	document.addEventListener('drop', function (event) {
		var target = event.target;
		if (!dragged || !(target instanceof HTMLElement)) {
			return;
		}
		var drop = target.closest(dragged.classList.contains('cokama-pl-item') ? '.cokama-pl-item' : '.cokama-pl-section');
		if (drop && drop !== dragged && drop.parentNode === dragged.parentNode) {
			event.preventDefault();
			drop.parentNode.insertBefore(dragged, drop);
			renumber();
			preview();
		}
		dragged = null;
	});

	document.addEventListener('input', function () {
		preview();
	});

	if (document.getElementById('cokama-pl-editor')) {
		preview();
	}
})();
