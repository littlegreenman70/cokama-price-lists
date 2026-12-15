const { test, expect } = require('@playwright/test');
const { wp, evalPhp, enableGerman, assertNoEnglish, assertLayout } = require('./helpers/german');

let restore = null;
let pageUrl = '';

test.describe.configure({ mode: 'serial' });

test.describe('German translation proof', () => {
	test.beforeAll(() => {
		restore = enableGerman('cokama-price-lists');
		wp(['cokama-pl', 'demo']);
		const listId = Number(evalPhp('echo (int) ( new \\Cokama\\PriceLists\\Storage\\Lists() )->find_by_title("Harbour Café menu");'));
		if (!(listId > 0)) {
			throw new Error('Could not find the price list demo fixture.');
		}
		const content = '[cokama_price_list id="' + listId + '" layout="menu"]';
		const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-german-price-list', '--field=ID', '--format=ids']);
		let pageId;
		if (existing) {
			pageId = Number(existing.split(/\s+/)[0]);
			wp(['post', 'update', String(pageId), '--post_content=' + content, '--post_status=publish']);
		} else {
			pageId = Number(wp([
				'post', 'create',
				'--post_type=page',
				'--post_status=publish',
				'--post_title=German price list proof',
				'--post_name=cokama-german-price-list',
				'--post_content=' + content,
				'--porcelain',
			]));
		}
		pageUrl = wp(['eval', 'echo get_permalink(' + pageId + ');']);
	});

	test.afterAll(() => {
		if (restore) {
			restore();
		}
	});

	test('admin screen is German and buttons do not clip', async ({ page }) => {
		await page.goto('/wp-admin/admin.php?page=cokama-price-lists');
		const wrap = page.locator('.cokama-pl-admin');
		await expect(wrap).toBeVisible();
		await expect(wrap.getByRole('link', { name: 'Preisliste hinzufügen' }).first()).toBeVisible();
		await assertNoEnglish(page, '.cokama-pl-admin', [
			'Add price list',
			'No price lists yet',
			'Edit price list',
			'Import CSV',
		]);
		const proof = await assertLayout(page, '.cokama-pl-admin');
		console.log('DE price lists admin layout proof ' + JSON.stringify(proof));
	});

	test('front end menu is German and item labels do not clip', async ({ page }) => {
		await page.goto(pageUrl);
		const menu = page.locator('.cokama-pl').first();
		await expect(menu).toBeVisible();
		await expect(menu.locator('.cokama-pl__item-allergens').first()).toContainText('Allergene:');
		await assertNoEnglish(page, '.cokama-pl', ['Allergens:', 'Allergens', 'Tags']);
		const proof = await assertLayout(page, '.cokama-pl', '.cokama-pl__name, .cokama-pl__prices, .cokama-pl__item-allergens');
		console.log('DE price lists front end layout proof ' + JSON.stringify(proof));
	});
});
