/**
 * Capture clean screenshots for the wordpress.org listing and the report.
 *
 * Usage: node tests/e2e/capture-screenshots.js
 */
const { chromium } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.COKAMA_PL_BASE_URL || 'https://www.cokama.new';
const WP = '/opt/homebrew/var/www/www.cokama.new';
const OUT = path.join(__dirname, '..', '..', '.wordpress-org');
const AUTH = path.join(__dirname, '.auth', 'state.json');

const FORBIDDEN = [
	'[class*="cmplz"]',
	'.e-notice',
	'#e-admin-top-bar .e-admin-top-bar__notice',
	'.notice:not(.cokama-notice)',
	'.elementor-license-banner',
	'#elementor-notice-bar',
	'.e-notice-bar',
	'[class*="elementor-license"]',
	'[id*="elementor-notice"]',
	'.jupiterx-corner-buttons'
];

const CAPTURE_CSS = [
	'[class*="cmplz"]{display:none!important}',
	'.e-notice,.e-notice-bar{display:none!important}',
	'#e-admin-top-bar .e-admin-top-bar__notice{display:none!important}',
	'.notice:not(.cokama-notice){display:none!important}',
	'.elementor-license-banner,#elementor-notice-bar,.e-notice-bar,[class*="elementor-license"],[id*="elementor-notice"]{display:none!important}',
	'.jupiterx-corner-buttons{display:none!important}',
	'.yoast-issue-counter,[class*="yoast-issue-counter"],#wpadminbar .wpseo-score-icon{display:none!important}'
].join('\n');

fs.mkdirSync(OUT, { recursive: true });

function wp(args) {
	return execFileSync('wp', args.concat(['--allow-root']), { cwd: WP, encoding: 'utf8' }).trim();
}

async function assertClean(page, allowed = []) {
	const counts = await page.evaluate((selectors) => {
		return selectors.map((selector) => {
			const visible = Array.from(document.querySelectorAll(selector)).filter((node) => {
				const style = window.getComputedStyle(node);
				const rect = node.getBoundingClientRect();
				return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
			}).length;
			return { selector, visible };
		});
	}, FORBIDDEN);

	counts.forEach((row) => {
		console.log('DOM ' + row.selector + ' visible=' + row.visible);
	});

	const dirty = counts.filter((row) => row.visible > 0);
	if (dirty.length) {
		throw new Error('Notice visible: ' + dirty.map((row) => row.selector).join(' | '));
	}

	const overlays = await page.evaluate((allow) => {
		const found = [];
		document.querySelectorAll('body *').forEach((node) => {
			const style = window.getComputedStyle(node);
			if (style.position !== 'fixed' && style.position !== 'sticky') {
				return;
			}
			if (node.closest('#wpadminbar, #adminmenuwrap, #adminmenuback, #wpfooter, header, nav, .site-header, #elementor-panel, #elementor-panel-elements-search-area, #elementor-editor-wrapper, .elementor-element, [class*="cokama"]')) {
				return;
			}
			if (allow.some((selector) => node.matches(selector))) {
				return;
			}
			const rect = node.getBoundingClientRect();
			if (rect.width * rect.height > 2500 && style.display !== 'none' && style.visibility !== 'hidden') {
				found.push(node.className || node.tagName);
			}
		});
		return found;
	}, allowed);

	if (overlays.length) {
		throw new Error('Floating element overlay: ' + overlays.join(' | '));
	}
}


async function assertNoUnwantedContent(page) {
	const problems = await page.evaluate(() => {
		const visible = (node) => {
			const style = window.getComputedStyle(node);
			const box = node.getBoundingClientRect();
			return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0' && box.width > 0 && box.height > 0;
		};
		const badText = [];
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
		let node;
		while ((node = walker.nextNode())) {
			const text = (node.nodeValue || '').trim();
			if (!text || !node.parentElement || !visible(node.parentElement)) {
				continue;
			}
			if (/Activate Your License|Activate your license/i.test(text) || /E2E|\d{10}/.test(text)) {
				badText.push(text.slice(0, 160));
			}
		}
		const pink = [];
		document.querySelectorAll('body *').forEach((element) => {
			if (!visible(element)) {
				return;
			}
			const bg = window.getComputedStyle(element).backgroundColor || '';
			const match = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([0-9.]+))?\)/);
			if (!match) {
				return;
			}
			const r = Number(match[1]);
			const g = Number(match[2]);
			const alpha = match[4] === undefined ? 1 : Number(match[4]);
			if (alpha > 0.05 && r > 180 && g < 80) {
				pink.push(element.tagName + '.' + element.className + ' ' + bg);
			}
		});
		return { badText, pink };
	});
	if (problems.badText.length) {
		throw new Error('Unwanted visible text: ' + problems.badText.join(' | '));
	}
	if (problems.pink.length) {
		throw new Error('Pink/magenta background visible: ' + problems.pink.slice(0, 8).join(' | '));
	}
	console.log('  CHECK no E2E/timestamps and no pink licence bar');
}

async function shot(page, filename, options = {}) {
	const { allow = [], selector = null, fullPage = false, prepare = null } = options;
	await page.addStyleTag({ content: CAPTURE_CSS });
	if (prepare) {
		await prepare();
	}
	await page.waitForTimeout(300);
	console.log('SHOT ' + filename);
	await assertClean(page, allow);
	await assertNoUnwantedContent(page);
	if (selector) {
		await page.locator(selector).first().screenshot({ path: path.join(OUT, filename) });
	} else {
		await page.screenshot({ path: path.join(OUT, filename), fullPage });
	}
	console.log('Saved ' + filename);
}

async function shotBottom(page, filename) {
	await page.addStyleTag({ content: CAPTURE_CSS });
	await page.waitForTimeout(300);
	await assertClean(page);
	await assertNoUnwantedContent(page);
	const clip = await page.evaluate(() => {
		const root = document.querySelector('.cokama-pl');
		const legend = document.querySelector('.cokama-pl__legend');
		const allergens = document.querySelector('.cokama-pl__allergens');
		const first = legend || allergens;
		const rr = root.getBoundingClientRect();
		const fr = first.getBoundingClientRect();
		const top = Math.max(0, fr.top + window.scrollY - 50);
		const bottom = rr.bottom + window.scrollY + 24;
		const left = Math.max(0, rr.left - 24);
		return { x: left, y: top, width: Math.min(window.innerWidth, rr.width + 48), height: bottom - top };
	});
	const hasLegend = await page.locator('.cokama-pl__legend').count();
	const hasKey = await page.locator('.cokama-pl__allergen-key li').count();
	if (!hasLegend || !hasKey) {
		throw new Error('Legend or allergen key missing for shot 6');
	}
	console.log('ASSERT shot 6 legend=' + hasLegend + ' allergen keys=' + hasKey + ' clip=' + Math.round(clip.width) + 'x' + Math.round(clip.height));
	await page.screenshot({ path: path.join(OUT, filename), fullPage: true, clip });
	console.log('Saved ' + filename);
}

async function signIn(browser, viewport) {
	const context = await browser.newContext({
		baseURL: BASE,
		ignoreHTTPSErrors: true,
		viewport: viewport || { width: 1440, height: 1000 },
		deviceScaleFactor: 2,
		storageState: AUTH
	});
	const page = await context.newPage();
	return { context, page };
}

(async () => {
	let complianz = false;
	try {
		wp(['plugin', 'deactivate', 'complianz-gdpr']);
		complianz = true;
	} catch (error) {
		console.log('Complianz already inactive.');
	}

	const browser = await chromium.launch();
	try {
		wp(['eval', '$posts = get_posts(array("post_type"=>"cokama_price_list","post_status"=>"any","posts_per_page"=>-1,"fields"=>"ids")); foreach ($posts as $id) { wp_delete_post((int)$id, true); }']);
		wp(['eval', '$n=0; foreach (get_posts(array("post_type"=>"any","post_status"=>"any","posts_per_page"=>-1)) as $p) { if (preg_match("/E2E|[0-9]{10}/i", $p->post_title)) { wp_delete_post($p->ID, true); $n++; } } echo "Deleted $n test post(s).";']);
		const { context, page } = await signIn(browser);
		await page.goto('/wp-admin/admin.php?page=cokama-price-lists');
		await shot(page, 'screenshot-1.png', { selector: '.cokama-pl-admin' });

		wp(['cokama-pl', 'demo']);
		const cafe = wp(['eval', 'echo (int) ( new Cokama\\PriceLists\\Storage\\Lists() )->find_by_title("Harbour Café menu");']);
		const hall = wp(['eval', 'echo (int) ( new Cokama\\PriceLists\\Storage\\Lists() )->find_by_title("Room hire");']);

		await page.goto('/wp-admin/admin.php?page=cokama-price-lists');
		await Promise.all([
			page.waitForNavigation(),
			page.getByRole('link', { name: 'Edit', exact: true }).first().click()
		]);
		await page.locator('.cokama-pl-section').first().waitFor();
		await page.setViewportSize({ width: 1280, height: 900 });
		await page.locator('.cokama-pl-section').first().scrollIntoViewIfNeeded();
		await page.evaluate(() => window.scrollBy(0, -80));
		await shot(page, 'screenshot-2.png', { fullPage: false });
		await page.setViewportSize({ width: 1440, height: 1000 });

		const sample = path.join(OUT, 'sample.csv');
		fs.writeFileSync(sample, 'section,item,description,price,price 2 label,price 2,tags,allergens\nBreakfast,Porridge with berries,Oats cooked in milk,4.50,,,Vegetarian,7\nDrinks,Flat white,Small or large,3.20,Large,3.80,Popular,7\n');
		await page.goto('/wp-admin/admin.php?page=cokama-price-lists');
		await Promise.all([
			page.waitForNavigation(),
			page.getByRole('link', { name: 'Import CSV' }).first().click()
		]);
		await page.locator('input[type="file"]').setInputFiles(sample);
		await Promise.all([
			page.waitForNavigation(),
			page.getByRole('button', { name: 'Preview import' }).click()
		]);
		await page.locator('#cokama-pl-import-preview').waitFor();
		await shot(page, 'screenshot-3.png', { selector: '.cokama-pl-admin' });
		fs.unlinkSync(sample);

		const menuContent = '<!-- wp:html -->[cokama_price_list id="' + cafe + '" layout="menu"]<!-- /wp:html -->';
		const existingMenu = wp(['post', 'list', '--post_type=page', '--name=harbour-cafe-menu', '--field=ID', '--format=ids']);
		const menuId = existingMenu || wp(['post', 'create', '--post_type=page', '--post_title=Harbour Café menu', '--post_name=harbour-cafe-menu', '--post_status=publish', '--post_content=' + menuContent, '--porcelain']);
		if (existingMenu) {
			wp(['post', 'update', menuId, '--post_content=' + menuContent]);
		}
		await page.goto('/?page_id=' + menuId);
		await page.locator('.cokama-pl').first().waitFor();
		await shot(page, 'screenshot-4.png', { selector: '.cokama-pl' });
		await shotBottom(page, 'screenshot-6.png');

		const cardsContent = '<!-- wp:html -->[cokama_price_list id="' + hall + '" layout="cards"]<!-- /wp:html -->';
		const existingCards = wp(['post', 'list', '--post_type=page', '--name=room-hire', '--field=ID', '--format=ids']);
		const cardsId = existingCards || wp(['post', 'create', '--post_type=page', '--post_title=Room hire', '--post_name=room-hire', '--post_status=publish', '--post_content=' + cardsContent, '--porcelain']);
		if (existingCards) {
			wp(['post', 'update', cardsId, '--post_content=' + cardsContent]);
		}
		await page.goto('/?page_id=' + cardsId);
		await page.locator('.cokama-pl').first().waitFor();
		await shot(page, 'screenshot-5.png', { selector: '.cokama-pl' });

		const elementorId = wp(['eval', [
			'$existing = get_page_by_path("cokama-price-list-elementor");',
			'$id = $existing ? (int) $existing->ID : wp_insert_post(array("post_title"=>"Price list widget","post_name"=>"cokama-price-list-elementor","post_status"=>"publish","post_type"=>"page","post_content"=>""));',
			'update_post_meta($id, "_elementor_edit_mode", "builder");',
			'update_post_meta($id, "_elementor_template_type", "wp-page");',
			'update_post_meta($id, "_elementor_version", "3.30.0");',
			'update_post_meta($id, "_wp_page_template", "elementor_canvas");',
			'$data = array(array("id"=>"a1","elType"=>"section","settings"=>array(),"elements"=>array(array("id"=>"b1","elType"=>"column","settings"=>array("_column_size"=>100,"_inline_size"=>null),"elements"=>array(array("id"=>"c1","elType"=>"widget","widgetType"=>"cokama-price-list","settings"=>array("list_id"=>"' + cafe + '","layout"=>"menu"),"elements"=>array()))))));',
			'update_post_meta($id, "_elementor_data", wp_slash(wp_json_encode($data)));',
			'delete_post_meta($id, "_elementor_element_cache");',
			'delete_post_meta($id, "_elementor_css");',
			'echo $id;'
		].join(' ')]);
		await page.goto('/wp-admin/post.php?post=' + elementorId + '&action=elementor');
		await page.locator('#elementor-panel').waitFor({ timeout: 60000 });
		const frame = page.frameLocator('#elementor-preview-iframe');
		const widget = frame.locator('.elementor-widget-cokama-price-list .cokama-pl, .cokama-pl').first();
		await widget.waitFor({ timeout: 30000 });
		await widget.click({ force: true });
		await page.waitForTimeout(2000);
		const styleTab = page.locator('.elementor-panel-navigation-tab[data-tab="style"], [data-tab="style"]').first();
		if (await styleTab.count()) {
			await styleTab.click().catch(() => {});
		}
		await page.waitForTimeout(2500);
		const panelText = await page.locator('#elementor-panel').innerText();
		if (!/Cokama Price List/i.test(panelText)) {
			throw new Error('Price List widget is not selected in Elementor panel');
		}
		console.log('ASSERT shot 7 Elementor panel shows selected Cokama Price List widget');
		await shot(page, 'screenshot-7.png', { fullPage: false, allow: ['.MuiAppBar-root', '#elementor-navigator', '.pcr-app', '[class*="elementor"]'] });

		const phone = await signIn(browser, { width: 390, height: 844 });
		await phone.page.goto('/?page_id=' + menuId);
		await phone.page.locator('.cokama-pl').first().waitFor();
		await shot(phone.page, 'screenshot-8.png', { selector: '.cokama-pl' });
		await phone.context.close();

		const themes = ['clean', 'minimal', 'striped', 'bold', 'dark', 'soft'];
		for (const theme of themes) {
			const content = '<!-- wp:html -->[cokama_price_list id="' + cafe + '" layout="menu" theme="' + theme + '"]<!-- /wp:html -->';
			const slug = 'harbour-cafe-' + theme;
			const existing = wp(['post', 'list', '--post_type=page', '--name=' + slug, '--field=ID', '--format=ids']);
			const id = existing || wp(['post', 'create', '--post_type=page', '--post_title=Harbour Café ' + theme, '--post_name=' + slug, '--post_status=publish', '--post_content=' + content, '--porcelain']);
			if (existing) {
				wp(['post', 'update', id, '--post_content=' + content]);
			}
			await page.goto('/?page_id=' + id);
			await page.locator('.cokama-pl').first().waitFor();
			await shot(page, 'theme-' + theme + '.png', { selector: '.cokama-pl' });
		}

		await context.close();
	} finally {
		await browser.close();
		if (complianz) {
			wp(['plugin', 'activate', 'complianz-gdpr']);
		}
	}
})().catch((error) => {
	console.error(error.message);
	process.exit(1);
});
