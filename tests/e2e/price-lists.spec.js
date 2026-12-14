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
});
