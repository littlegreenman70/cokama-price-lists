'use strict';

const path = require('path');
const { wp, evalPhp, captureGerman } = require('./helpers/german');

(async () => {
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
			'post', 'create', '--post_type=page', '--post_status=publish',
			'--post_title=German price list demo', '--post_name=cokama-german-price-list',
			'--post_content=' + content, '--porcelain',
		]));
	}
	const pageUrl = wp(['eval', 'echo get_permalink(' + pageId + ');']);
	await captureGerman({
		domain: 'cokama-price-lists',
		auth: path.join(__dirname, '.auth', 'state.json'),
		outDir: path.join(__dirname, '..', '..', '.wordpress-org'),
		adminPath: '/wp-admin/admin.php?page=cokama-price-lists',
		adminWait: '.cokama-pl-admin',
		adminFile: 'screenshot-9-german-admin.png',
		frontPath: pageUrl,
		frontWait: '.cokama-pl',
		frontFile: 'screenshot-10-german-frontend.png',
	});
})().catch((error) => {
	console.error(error.message);
	process.exit(1);
});
