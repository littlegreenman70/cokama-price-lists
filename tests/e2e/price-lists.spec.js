/**
 * Cokama Price Lists end-to-end on the local WordPress site.
 */
const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const WP = '/opt/homebrew/var/www/www.cokama.new';

function wp(args) {
	return execFileSync('wp', args.concat(['--allow-root']), { cwd: WP, encoding: 'utf8' }).trim();
}

async function clickAndWait(page, locator) {
	await Promise.all([page.waitForNavigation(), locator.click()]);
}

function demoIds() {
	wp(['cokama-pl', 'demo']);
	const cafe = wp(['eval', 'echo (int) ( new Cokama\\PriceLists\\Storage\\Lists() )->find_by_title("Harbour Café menu");']);
	const hall = wp(['eval', 'echo (int) ( new Cokama\\PriceLists\\Storage\\Lists() )->find_by_title("Room hire");']);
	return { cafe, hall };
}

test('empty state, editor, keyboard reorder and save', async ({ page }) => {
	wp(['eval', '$posts = get_posts(array("post_type"=>"cokama_price_list","post_status"=>"any","posts_per_page"=>-1,"fields"=>"ids")); foreach ($posts as $id) { wp_delete_post((int)$id, true); }']);

	await page.goto('/wp-admin/admin.php?page=cokama-price-lists');
	await expect(page.getByRole('heading', { name: 'No price lists yet' })).toBeVisible();

	await clickAndWait(page, page.getByRole('link', { name: 'Add price list' }).first());
	await page.locator('input[name="title"]').fill('Harbour lunch list');
	await page.locator('#cokama-pl-add-section').click();
	await page.locator('#cokama-pl-add-section').click();

	const sections = page.locator('.cokama-pl-section');
	await sections.nth(0).locator('input[name*="[title]"]').fill('Lunch');
	await sections.nth(1).locator('input[name*="[title]"]').fill('Drinks');

	await sections.nth(0).locator('.cokama-pl-add-item').click();
	await sections.nth(0).locator('.cokama-pl-add-item').click();
	await sections.nth(1).locator('.cokama-pl-add-item').click();
	await sections.nth(1).locator('.cokama-pl-add-item').click();

	const lunchItems = sections.nth(0).locator('.cokama-pl-item');
	await lunchItems.nth(0).locator('.cokama-pl-quick-name').fill('Tomato soup');
	await lunchItems.nth(0).locator('.cokama-pl-quick-price').fill('6.50');
	await lunchItems.nth(0).locator('input[value="vegan"]').check();
	await lunchItems.nth(0).locator('input[name*="[allergens][]"][value="2"]').check();

	await lunchItems.nth(1).locator('.cokama-pl-quick-name').fill('Catch of the day');
	await lunchItems.nth(1).locator('.cokama-pl-quick-price').fill('POA');
	await lunchItems.nth(1).locator('input[name*="[allergens][]"][value="5"]').check();

	const drinkItems = sections.nth(1).locator('.cokama-pl-item');
	await drinkItems.nth(0).locator('.cokama-pl-quick-name').fill('Flat white');
	await drinkItems.nth(0).locator('.cokama-pl-quick-price').fill('3.20');
	await drinkItems.nth(0).locator('input[name*="[price2_label]"]').fill('Large');
	await drinkItems.nth(0).locator('input[name*="[price2]"]').fill('3.80');
	await drinkItems.nth(0).locator('input[value="popular"]').check();
	await drinkItems.nth(0).locator('input[name*="[allergens][]"][value="7"]').check();

	await drinkItems.nth(1).locator('.cokama-pl-quick-name').fill('Ginger and lemon');
	await drinkItems.nth(1).locator('.cokama-pl-quick-price').fill('3.50');

	await lunchItems.nth(1).locator('.cokama-pl-item-up').click();
	await expect(lunchItems.nth(0).locator('.cokama-pl-quick-name')).toHaveValue('Catch of the day');

	await clickAndWait(page, page.getByRole('button', { name: 'Save price list' }));
	await expect(page.locator('input[name="title"]')).toHaveValue('Harbour lunch list');
	await expect(page.locator('.cokama-pl-item .cokama-pl-quick-name').first()).toHaveValue('Catch of the day');
});

test('CSV import of the sample shows a preview', async ({ page }) => {
	demoIds();
	await page.goto('/wp-admin/admin.php?page=cokama-price-lists');
	await clickAndWait(page, page.getByRole('link', { name: 'Import CSV' }).first());
	await expect(page.getByRole('heading', { name: 'Import CSV' })).toBeVisible();

	const sample = path.join(os.tmpdir(), 'cokama-price-list-sample.csv');
	fs.writeFileSync(sample, 'section,item,description,price,price 2 label,price 2,tags,allergens\nBreakfast,Porridge with berries,Oats,4.50,,,Vegetarian,7\n');
	await page.locator('input[type="file"]').setInputFiles(sample);
	await clickAndWait(page, page.getByRole('button', { name: 'Preview import' }));
	await expect(page.locator('#cokama-pl-import-preview')).toBeVisible();
	await expect(page.locator('#cokama-pl-import-preview')).toContainText('Porridge with berries');
});

test('shortcode renders both layouts and the phone view wraps', async ({ page }) => {
	const ids = demoIds();
	const content = '<!-- wp:html --><div class="pl-menu">[cokama_price_list id="' + ids.cafe + '" layout="menu"]</div><div class="pl-cards">[cokama_price_list id="' + ids.hall + '" layout="cards"]</div><!-- /wp:html -->';
	const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-price-list-demo', '--field=ID', '--format=ids']);
	const pageId = existing || wp(['post', 'create', '--post_type=page', '--post_title=Price list demo', '--post_name=cokama-price-list-demo', '--post_status=publish', '--post_content=' + content, '--porcelain']);
	if (existing) {
		wp(['post', 'update', pageId, '--post_content=' + content]);
	}

	await page.goto('/?page_id=' + pageId);
	await expect(page.locator('.pl-menu .cokama-pl--layout-menu')).toBeVisible();
	await expect(page.locator('.pl-menu')).toContainText('Porridge with berries');
	await expect(page.locator('.pl-cards .cokama-pl--layout-cards')).toBeVisible();
	await expect(page.locator('.pl-cards')).toContainText('Main hall');
	await expect(page.locator('.pl-cards .cokama-pl')).toHaveClass(/cokama-pl--cols-2/);

	const cards = await page.evaluate(() => {
		const root = document.querySelector('.pl-cards .cokama-pl');
		const section = root.querySelector('.cokama-pl__section');
		const list = section.querySelector('.cokama-pl__items');
		const item = list.querySelector('.cokama-pl__item');
		const prices = Array.from(root.querySelectorAll('.cokama-pl__price'));
		return {
			sectionWidth: section.getBoundingClientRect().width,
			listWidth: list.getBoundingClientRect().width,
			itemWidth: item.getBoundingClientRect().width,
			priceWhiteSpace: prices.map((price) => window.getComputedStyle(price).whiteSpace),
			priceTexts: prices.map((price) => price.textContent.trim())
		};
	});
	expect(cards.priceTexts).toContain('Half day €80.00');
	expect(cards.priceTexts).toContain('Full day €140.00');
	expect(cards.priceWhiteSpace.every((value) => value === 'nowrap')).toBe(true);
	expect(cards.itemWidth).toBeGreaterThanOrEqual(cards.listWidth - 2);
	expect(cards.listWidth).toBeGreaterThanOrEqual(cards.sectionWidth - 2);

	const allergenKey = await page.evaluate(() => {
		const root = document.querySelector('.pl-menu .cokama-pl');
		const rr = root.getBoundingClientRect();
		const items = Array.from(root.querySelectorAll('.cokama-pl__allergen-key li'));
		return items.map((li) => {
			const r = li.getBoundingClientRect();
			return {
				value: li.getAttribute('value'),
				text: li.textContent.trim(),
				top: r.top,
				inside: r.top >= rr.top - 1 && r.bottom <= rr.bottom + 1 && r.left >= rr.left - 1 && r.right <= rr.right + 1
			};
		});
	});
	expect(allergenKey.map((row) => row.value)).toEqual(['2', '5', '7']);
	expect(allergenKey.map((row) => row.text)).toEqual(['Cereals containing gluten', 'Fish', 'Milk']);
	expect(allergenKey.every((row) => row.inside)).toBe(true);
	expect(allergenKey[1].top).toBeGreaterThan(allergenKey[0].top);
	expect(allergenKey[2].top).toBeGreaterThan(allergenKey[1].top);

	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto('/?page_id=' + pageId);
	const leader = page.locator('.pl-menu .cokama-pl__leader').first();
	await expect(leader).toBeHidden();
	const price = page.locator('.pl-menu .cokama-pl__prices').first();
	const name = page.locator('.pl-menu .cokama-pl__name').first();
	const priceBox = await price.boundingBox();
	const nameBox = await name.boundingBox();
	expect(priceBox && nameBox && priceBox.y >= nameBox.y).toBeTruthy();
});

test('the Elementor widget renders a price list', async ({ page }) => {
	const ids = demoIds();
	const elementorId = wp(['eval', [
		'$existing = get_page_by_path("cokama-price-list-elementor");',
		'$id = $existing ? (int) $existing->ID : wp_insert_post(array("post_title"=>"Price list widget","post_name"=>"cokama-price-list-elementor","post_status"=>"publish","post_type"=>"page","post_content"=>""));',
		'update_post_meta($id, "_elementor_edit_mode", "builder");',
		'update_post_meta($id, "_elementor_template_type", "wp-page");',
		'update_post_meta($id, "_elementor_version", "3.30.0");',
		'update_post_meta($id, "_wp_page_template", "elementor_canvas");',
		'$data = array(array("id"=>"a1","elType"=>"section","settings"=>array(),"elements"=>array(array("id"=>"b1","elType"=>"column","settings"=>array("_column_size"=>100,"_inline_size"=>null),"elements"=>array(array("id"=>"c1","elType"=>"widget","widgetType"=>"cokama-price-list","settings"=>array("list_id"=>"' + ids.cafe + '","layout"=>"menu"),"elements"=>array()))))));',
		'update_post_meta($id, "_elementor_data", wp_slash(wp_json_encode($data)));',
		'delete_post_meta($id, "_elementor_element_cache");',
		'delete_post_meta($id, "_elementor_css");',
		'echo $id;'
	].join(' ')]);

	await page.goto('/?page_id=' + elementorId);
	await expect(page.locator('.cokama-pl').first()).toBeVisible();
	await expect(page.locator('.cokama-pl').first()).toContainText('Porridge with berries');

	await page.goto('/wp-admin/post.php?post=' + elementorId + '&action=elementor');
	await page.locator('#elementor-panel').waitFor({ timeout: 60000 });
	const frame = page.frameLocator('#elementor-preview-iframe');
	const widget = frame.locator('.elementor-widget-cokama-price-list .cokama-pl, .cokama-pl').first();
	await widget.waitFor({ timeout: 30000 });
	const editorStyles = await widget.evaluate((root) => {
		const heading = root.querySelector('.cokama-pl__heading');
		const list = root.querySelector('.cokama-pl__items');
		const row = root.querySelector('.cokama-pl__row');
		const name = root.querySelector('.cokama-pl__name');
		return {
			rootPadding: parseFloat(window.getComputedStyle(root).paddingTop),
			rootBackground: window.getComputedStyle(root).backgroundColor,
			headingBorderWidth: heading ? parseFloat(window.getComputedStyle(heading).borderBottomWidth) : 0,
			headingBorderStyle: heading ? window.getComputedStyle(heading).borderBottomStyle : '',
			listStyle: list ? window.getComputedStyle(list).listStyleType : '',
			rowDisplay: row ? window.getComputedStyle(row).display : '',
			nameWeight: name ? Number(window.getComputedStyle(name).fontWeight) : 0
		};
	});
	expect(editorStyles.rootPadding).toBeGreaterThanOrEqual(8);
	expect(editorStyles.rootBackground).not.toBe('rgba(0, 0, 0, 0)');
	expect(editorStyles.headingBorderWidth).toBeGreaterThanOrEqual(1);
	expect(editorStyles.headingBorderStyle).not.toBe('none');
	expect(editorStyles.listStyle).toBe('none');
	expect(editorStyles.rowDisplay).toBe('flex');
	expect(editorStyles.nameWeight).toBeGreaterThanOrEqual(600);
});

test('every theme differs from Clean in at least two computed style aspects', async ({ page }) => {
	const ids = demoIds();
	const themes = ['clean', 'minimal', 'striped', 'bold', 'dark', 'soft'];
	const blocks = themes.map((theme) => {
		return '<!-- wp:html --><div class="theme-check" data-theme="' + theme + '"><!-- /wp:html -->' +
			'[cokama_price_list id="' + ids.cafe + '" layout="menu" theme="' + theme + '"]' +
			'<!-- wp:html --></div><!-- /wp:html -->';
	}).join('');
	const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-price-list-theme-check', '--field=ID', '--format=ids']);
	const pageId = existing || wp(['post', 'create', '--post_type=page', '--post_title=Price list themes', '--post_name=cokama-price-list-theme-check', '--post_status=publish', '--post_content=' + blocks, '--porcelain']);
	if (existing) {
		wp(['post', 'update', pageId, '--post_content=' + blocks]);
	}

	await page.goto('/?page_id=' + pageId);
	await page.locator('.theme-check .cokama-pl').first().waitFor();
	const styles = await page.evaluate(() => {
		const out = {};
		document.querySelectorAll('.theme-check').forEach((wrap) => {
			const root = wrap.querySelector('.cokama-pl');
			const second = root.querySelector('.cokama-pl__item:nth-child(2)');
			const heading = root.querySelector('.cokama-pl__heading');
			const section = root.querySelector('.cokama-pl__section');
			const badge = root.querySelector('.cokama-pl__tag');
			const cs = (el) => window.getComputedStyle(el);
			out[wrap.dataset.theme] = {
				altBg: second ? cs(second).backgroundColor : '',
				headingBg: heading ? cs(heading).backgroundColor : '',
				sectionRadius: section ? cs(section).borderRadius : '',
				sectionShadow: section ? cs(section).boxShadow : '',
				badgeBg: badge ? cs(badge).backgroundColor : ''
			};
		});
		return out;
	});
	console.log('THEME STYLES ' + JSON.stringify(styles));
	const clean = styles.clean;
	for (const theme of themes.filter((id) => id !== 'clean')) {
		const current = styles[theme];
		const diffs = [];
		if (current.altBg !== clean.altBg) diffs.push('altBg');
		if (current.headingBg !== clean.headingBg) diffs.push('headingBg');
		if (current.sectionRadius !== clean.sectionRadius || current.sectionShadow !== clean.sectionShadow) diffs.push('sectionRadius/boxShadow');
		if (current.badgeBg !== clean.badgeBg) diffs.push('badgeBg');
		console.log('THEME DIFF ' + theme + ' vs clean: ' + diffs.join(', '));
		expect(diffs.length, theme + ' differs from clean in ' + diffs.join(', ')).toBeGreaterThanOrEqual(2);
	}
});

test('allergens are visible, sorted and the key is numeric', async ({ page }) => {
	const ids = demoIds();
	const allergenContent = '<!-- wp:html -->[cokama_price_list id="' + ids.cafe + '" layout="menu"]<!-- /wp:html -->';
	const existingAllergenPage = wp(['post', 'list', '--post_type=page', '--name=cokama-price-list-allergens', '--field=ID', '--format=ids']);
	const allergenPageId = existingAllergenPage || wp(['post', 'create', '--post_type=page', '--post_title=Allergen check', '--post_name=cokama-price-list-allergens', '--post_status=publish', '--post_content=' + allergenContent, '--porcelain']);
	if (existingAllergenPage) {
		wp(['post', 'update', allergenPageId, '--post_content=' + allergenContent]);
	}
	await page.goto('/?page_id=' + allergenPageId);
	await page.locator('.cokama-pl').first().waitFor();
	await expect(page.locator('.cokama-pl__item-allergens').filter({ hasText: 'Allergens: 2, 7' }).first()).toBeVisible();
	const details = await page.evaluate(() => {
		const items = Array.from(document.querySelectorAll('.cokama-pl__item-allergens')).map((el) => {
			const style = window.getComputedStyle(el);
			const box = el.getBoundingClientRect();
			return { text: el.textContent.trim(), visible: box.width > 0 && box.height > 0 && style.display !== 'none', fontSize: style.fontSize, color: style.color };
		});
		const key = Array.from(document.querySelectorAll('.cokama-pl__allergen-key li')).map((li) => ({ value: Number(li.value), text: li.textContent.trim(), fontSize: window.getComputedStyle(li).fontSize }));
		return { items, key };
	});
	console.log('ALLERGENS ' + JSON.stringify(details));
	expect(details.items.length).toBeGreaterThan(0);
	for (const item of details.items) {
		expect(item.visible).toBeTruthy();
		expect(item.text).toMatch(/^Allergens: \d+(, \d+)*$/);
	}
	const values = details.key.map((row) => row.value);
	expect(values).toEqual(values.slice().sort((a, b) => a - b));
	expect(values).toEqual([2, 5, 7]);
});

test('cards layout puts the name on its own line, prices below and equal height cards', async ({ page }) => {
	const ids = demoIds();
	const existingCards = wp(['post', 'list', '--post_type=page', '--name=room-hire', '--field=ID', '--format=ids']);
	const cardsContent = '<!-- wp:html -->[cokama_price_list id="' + ids.hall + '" layout="cards"]<!-- /wp:html -->';
	const cardsId = existingCards || wp(['post', 'create', '--post_type=page', '--post_title=Room hire', '--post_name=room-hire', '--post_status=publish', '--post_content=' + cardsContent, '--porcelain']);
	if (existingCards) {
		wp(['post', 'update', cardsId, '--post_content=' + cardsContent]);
	}
	await page.goto('/?page_id=' + cardsId);
	await page.locator('.cokama-pl--layout-cards').first().waitFor();

	const layout = await page.evaluate(() => {
		return Array.from(document.querySelectorAll('.cokama-pl--layout-cards .cokama-pl__item')).map((item) => {
			const name = item.querySelector('.cokama-pl__name');
			const prices = item.querySelector('.cokama-pl__prices');
			const ns = window.getComputedStyle(name);
			const ps = window.getComputedStyle(prices);
			const cs = window.getComputedStyle(item);
			return {
				text: prices.textContent.replace(/\s+/g, ' ').trim(),
				nameY: name.getBoundingClientRect().y,
				nameBottom: name.getBoundingClientRect().bottom,
				pricesY: prices.getBoundingClientRect().y,
				nameDisplay: ns.display,
				pricesDisplay: ps.display,
				height: Math.round(item.getBoundingClientRect().height),
				background: cs.backgroundColor,
				borderWidth: cs.borderTopWidth,
				radius: cs.borderTopLeftRadius
			};
		});
	});
	console.log('CARDS ' + JSON.stringify(layout));
	expect(layout.length).toBe(3);
	for (const card of layout) {
		expect(card.pricesY).toBeGreaterThanOrEqual(card.nameBottom - 1);
		expect(card.text).toMatch(/^Half day €[\d.]+ · Full day €[\d.]+$/);
		expect(card.background).not.toBe('rgba(0, 0, 0, 0)');
		expect(parseFloat(card.borderWidth)).toBeGreaterThan(0);
		expect(parseFloat(card.radius)).toBeGreaterThan(0);
	}
	expect(layout.map((card) => card.text)).toEqual(['Half day €80.00 · Full day €140.00', 'Half day €35.00 · Full day €60.00', 'Half day €40.00 · Full day €70.00']);
	const heights = layout.map((card) => card.height);
	expect(Math.max.apply(null, heights) - Math.min.apply(null, heights)).toBeLessThanOrEqual(2);
});
