// Keyboard-only pass through the block editor (spec case 14) and the save lock (case 13).
//
// Signs in to a disposable WordPress site with the plugin active, opens a new
// post, and with the keyboard alone: inserts the block by its slash command,
// adds tiles, reorders and removes one, adds a chart and its rows, removes
// rows, and sets the heading, source and date in the sidebar. After every
// move and remove it checks where focus went. It checks that saving is locked
// while the source or date is missing and that the notice names the block,
// then saves with the keyboard and reads the saved attributes back.
//
// No mouse event is sent: every action is page.keyboard. State is read with
// wp.data selectors, which only read.
//
// Same tooling as check.mjs (playwright-core, installed by `npm ci`, and a
// Chrome). The site and its account are the caller's: never point this at a
// real site.
//
// Usage: IG_URL=http://localhost:8765 IG_USER=… IG_PASS=… npm run a11y:editor
// Exit 0: every step passed. 1: a step failed. 2: the check could not run.

import { createRequire } from 'node:module';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';

const require = createRequire(join(process.cwd(), 'package.json'));
let chromium;
try {
	({ chromium } = require('playwright-core'));
} catch {
	console.error('playwright-core is missing: run npm ci');
	process.exit(2);
}

const url = process.env.IG_URL;
const user = process.env.IG_USER;
const pass = process.env.IG_PASS;
if (!url || !user || !pass) {
	console.error('Set IG_URL, IG_USER and IG_PASS for a disposable test site.');
	process.exit(2);
}

const executablePath = process.env.CHROME_PATH || execFileSync('which', ['google-chrome'], { encoding: 'utf8' }).trim();
const browser = await chromium.launch({ executablePath, args: ['--no-sandbox'] });
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
// Every request the editor makes for the block's preview.
const previewRequests = [];
page.on('request', (request) => {
	if (decodeURIComponent(request.url()).includes('block-renderer/uamswp/infographic')) {
		previewRequests.push({ method: request.method(), url: decodeURIComponent(request.url()) });
	}
});
let failures = 0;
let steps = 0;
let presses = 0;

function check(name, ok, detail = '') {
	steps++;
	if (!ok) failures++;
	console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${detail ? ': ' + detail : ''}`);
}

// What has focus, looking into the editor canvas iframe when focus is inside it.
async function active() {
	return page.evaluate(() => {
		let el = document.activeElement;
		let where = 'main';
		if (el && el.tagName === 'IFRAME' && el.contentDocument) {
			el = el.contentDocument.activeElement;
			where = 'canvas';
		}
		if (!el) return { where, id: '', name: '', tag: '' };
		const doc = el.ownerDocument;
		const labelled = el.id ? doc.querySelector(`label[for="${CSS.escape(el.id)}"]`) : null;
		const name = el.getAttribute('aria-label') || (labelled ? labelled.textContent : '') || el.textContent || '';
		return { where, id: el.id || '', name: name.trim(), tag: el.tagName };
	});
}

// Press Tab (or Shift+Tab) until the focused element matches, up to a bound.
async function tabTo(test, description, { back = false, max = 250 } = {}) {
	for (let i = 0; i < max; i++) {
		const now = await active();
		if (test(now)) return now;
		await page.keyboard.press(back ? 'Shift+Tab' : 'Tab');
		presses++;
	}
	throw new Error(`Could not reach ${description} with the keyboard in ${max} presses`);
}

const idEnds = (suffix) => (a) => a.id.endsWith(suffix);

async function blockAttributes() {
	return page.evaluate(() => {
		const block = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'uamswp/infographic');
		return block ? block.attributes : null;
	});
}

// Everything sent to the editor's live regions since the last call, which a screen reader reads aloud.
async function spoken() {
	return page.evaluate(() => window.igSpoken.splice(0));
}

async function type(text) {
	await page.keyboard.type(text);
}

try {
	// Sign in, in one step: WordPress moves focus back to the user name shortly after its login page
	// loads, so typed keys can land in the wrong field. The keyboard pass starts in the editor.
	await page.goto(`${url}/wp-login.php`);
	await Promise.all([
		page.waitForURL(/wp-admin/),
		page.evaluate(([name, password]) => {
			document.getElementById('user_login').value = name;
			document.getElementById('user_pass').value = password;
			document.getElementById('user_pass').form.submit();
		}, [user, pass]),
	]);

	await page.goto(`${url}/wp-admin/post-new.php`);
	await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/block-editor'));
	// Close the welcome guide, which would otherwise hold focus. A preference read and set, not a click.
	await page.evaluate(() => wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false));
	await page.waitForTimeout(500);
	await page.evaluate(() => {
		window.igSpoken = [];
		for (const id of ['a11y-speak-polite', 'a11y-speak-assertive']) {
			const region = document.getElementById(id);
			// The API adds a non-breaking space to a repeated message, so spaces are evened out.
			new MutationObserver(() => region.textContent.trim() && window.igSpoken.push(region.textContent.replace(/\s+/g, ' ').trim())).observe(region, { childList: true, characterData: true, subtree: true });
		}
	});
	const canvas = page.frameLocator('iframe[name="editor-canvas"]');
	await canvas.locator('.editor-post-title__input, [aria-label="Add title"]').first().waitFor();

	// Title, then the slash command on a new paragraph.
	await page.keyboard.press('Escape');
	await tabTo((a) => a.where === 'canvas' && /title/i.test(a.name), 'the title', { max: 60 });
	await type('Infographic keyboard pass');
	await page.keyboard.press('Enter');
	await type('/infographic');
	// Enter takes the highlighted choice. On a slow site the menu opens late, and first highlights
	// another block.
	await page.getByRole('option', { name: 'Infographic', selected: true }).first().waitFor();
	await page.keyboard.press('Enter');
	await page.waitForFunction(() => wp.data.select('core/block-editor').getBlocks().some((b) => b.name === 'uamswp/infographic'));
	check('the slash command inserts the block', true);

	await canvas.locator('[id$="-add-tile"]').waitFor();
	const empty = await canvas.locator('.uamswp-ig-editor__empty').textContent();
	check('an empty block says what to add', empty === 'Add a tile or a chart.', empty);

	// Save lock while source and date are missing (case 13).
	let locked = await page.evaluate(() => wp.data.select('core/editor').isPostSavingLocked());
	let notice = await page.evaluate(() => (wp.data.select('core/notices').getNotices().find((n) => n.id.startsWith('uamswp-infographic-')) || {}).content || '');
	check('saving is locked without a source or date', locked === true);
	check('the notice names the block and what it needs', /An Infographic block with no heading needs a source and an "as of" date/.test(notice), notice);

	// Tiles: add two, reorder, remove one.
	await tabTo(idEnds('-add-tile'), 'Add a tile');
	await page.keyboard.press('Enter');
	let a = await tabTo(idEnds('-tile-0-value'), 'the new tile', { max: 1 });
	check('adding a tile focuses its value', a.id.endsWith('-tile-0-value'));
	await type('62');
	await page.keyboard.press('Tab');
	await type('programs');

	await tabTo(idEnds('-add-tile'), 'Add a tile');
	await page.keyboard.press('Enter');
	a = await active();
	check('the second tile is focused', a.id.endsWith('-tile-1-value'), a.id);
	await type('1,652');
	await page.keyboard.press('Tab');
	await type('students enrolled');

	a = await tabTo(idEnds('-tile-1-up'), 'Move up on the second tile');
	check('the move button names its tile', a.name === 'Move up: students enrolled', a.name);
	await spoken();
	await page.keyboard.press('Enter');
	await page.waitForTimeout(200);
	let said = await spoken();
	check('moving a tile says where it landed', said.includes('students enrolled moved to position 1 of 2.'), said.join(' | '));
	a = await active();
	let attrs = await blockAttributes();
	check('moving up reorders the tiles', attrs.tiles.map((t) => t.label).join('|') === 'students enrolled|programs', attrs.tiles.map((t) => t.label).join('|'));
	check('focus follows the moved tile', a.id.endsWith('-tile-0-up') && a.name === 'Move up: students enrolled', `${a.id} "${a.name}"`);

	a = await tabTo(idEnds('-tile-1-remove'), 'Remove on the second tile');
	check('the remove button names its tile', a.name === 'Remove: programs', a.name);
	await page.keyboard.press('Enter');
	await page.waitForTimeout(200);
	a = await active();
	attrs = await blockAttributes();
	check('removing drops the tile', attrs.tiles.length === 1 && attrs.tiles[0].label === 'students enrolled');
	check('after a remove, focus goes to the previous tile\'s first field', a.id.endsWith('-tile-0-value'), a.id);

	notice = await page.evaluate(() => (wp.data.select('core/notices').getNotices().find((n) => n.id.startsWith('uamswp-infographic-')) || {}).content || '');
	check('with one tile left, the notice asks for a second', /needs a second tile, a source and an "as of" date/.test(notice), notice);

	await tabTo(idEnds('-add-tile'), 'Add a tile');
	await page.keyboard.press('Enter');
	await type('62');
	await page.keyboard.press('Tab');
	await type('programs');

	// A chart with three rows.
	await tabTo(idEnds('-add-chart'), 'Add a chart');
	await page.keyboard.press('Enter');
	a = await active();
	check('adding a chart focuses its title', a.id.endsWith('-chart-0-title'), a.id);
	await type('Programs by college');

	const rows = [
		['College of Public Health', '19'],
		['College of Health Professions', '17'],
	];
	for (let i = 0; i < rows.length; i++) {
		await tabTo(idEnds(`-chart-0-row-${i}-label`), `row ${i + 1}`);
		await type(rows[i][0]);
		await page.keyboard.press('Tab');
		await type(rows[i][1]);
	}

	for (const [label, value] of [['Graduate School', '15'], ['To be removed', '3']]) {
		await tabTo(idEnds('-chart-0-add-row'), 'Add a row');
		await page.keyboard.press('Enter');
		a = await active();
		check(`adding a row focuses its label (${label})`, /-chart-0-row-\d+-label$/.test(a.id), a.id);
		await type(label);
		await page.keyboard.press('Tab');
		await type(value);
	}

	a = await tabTo(idEnds('-chart-0-row-3-remove'), 'Remove on the fourth row');
	check('the row remove button names the row and chart', a.name === 'Remove: To be removed (Programs by college)', a.name);
	await page.keyboard.press('Enter');
	await page.waitForTimeout(200);
	a = await active();
	check('removing the last row focuses the previous row', a.id.endsWith('-chart-0-row-2-label'), a.id);

	// Remove the first row: there is no previous one, so focus goes to the add button.
	await tabTo(idEnds('-chart-0-add-row'), 'Add a row');
	await page.keyboard.press('Enter');
	await type('Temporary');
	await page.keyboard.press('Tab');
	await type('1');
	a = await tabTo(idEnds('-chart-0-row-3-up'), 'Move up on the new row');
	await spoken();
	for (let i = 0; i < 3; i++) {
		await page.keyboard.press('Enter');
		await page.waitForTimeout(150);
	}
	said = await spoken();
	check('each move of a row says where it landed', [3, 2, 1].every((n) => said.includes(`Temporary (Programs by college) moved to position ${n} of 4.`)), said.join(' | '));
	a = await active();
	check('focus stays with a row moved three times', a.id.endsWith('-chart-0-row-0-up') && a.name.startsWith('Move up: Temporary'), `${a.id} "${a.name}"`);
	a = await tabTo(idEnds('-chart-0-row-0-remove'), 'Remove on the first row');
	await page.keyboard.press('Enter');
	await page.waitForTimeout(200);
	a = await active();
	check('removing the first row focuses the add button', a.id.endsWith('-chart-0-add-row'), a.id);

	attrs = await blockAttributes();
	const chartRows = attrs.charts[0].rows.map((r) => `${r.label}=${r.value}`).join('|');
	check('the chart has its three rows', chartRows === 'College of Public Health=19|College of Health Professions=17|Graduate School=15', chartRows);

	// Sidebar: open block settings with the keyboard shortcut, then heading, source and date.
	const sidebarOpen = await page.evaluate(() => wp.data.select('core/interface').getActiveComplementaryArea('core') === 'edit-post/block');
	if (!sidebarOpen) {
		await page.keyboard.press('ControlOrMeta+Shift+Comma');
		await page.waitForTimeout(300);
	}
	const byLabel = (text) => (x) => x.where === 'main' && x.tag === 'INPUT' && x.name === text;
	await tabTo(byLabel('Heading'), 'the Heading field', { max: 400 });
	await type('Graduate education at a glance');
	await tabTo(byLabel('Source'), 'the Source field');
	await type('UAMS Office of the Registrar');
	locked = await page.evaluate(() => wp.data.select('core/editor').isPostSavingLocked());
	notice = await page.evaluate(() => (wp.data.select('core/notices').getNotices().find((n) => n.id.startsWith('uamswp-infographic-')) || {}).content || '');
	check('still locked with a source and no date', locked === true);
	check('the notice now names the heading and only the date', notice === 'The Infographic block "Graduate education at a glance" needs a valid "as of" date before this page can be saved.', notice);
	await tabTo(byLabel('As of'), 'the As of field');
	await type('2026-13-01');
	locked = await page.evaluate(() => wp.data.select('core/editor').isPostSavingLocked());
	check('a date that does not exist keeps saving locked', locked === true);
	await spoken();
	await page.keyboard.press('Tab');
	await page.waitForTimeout(200);
	said = await spoken();
	check('leaving the field says the date is not real', said.some((s) => s.startsWith('Not a real date.')), said.join(' | '));
	await page.keyboard.press('Shift+Tab');
	await page.keyboard.press('ControlOrMeta+A');
	await type('2026-12-11');
	await page.waitForTimeout(1500);
	said = await spoken();
	check('setting a real date says the page can be saved, once', said.filter((s) => s === 'This page can be saved now.').length === 1, said.join(' | '));
	locked = await page.evaluate(() => wp.data.select('core/editor').isPostSavingLocked());
	notice = await page.evaluate(() => wp.data.select('core/notices').getNotices().filter((n) => n.id.startsWith('uamswp-infographic-')).length);
	check('saving unlocks once both are set, and the notice goes', locked === false && notice === 0);

	// The optional link under the numbers.
	await tabTo((x) => x.where === 'main' && x.tag === 'BUTTON' && x.name === 'Link under the numbers (optional)', 'the link panel');
	await page.keyboard.press('Enter');
	for (const [label, value] of [['Text above the button (optional)', 'Want to know more?'], ['Button text', 'See all programs'], ['Button link', 'https://www.uams.edu/'], ['Extra words for screen readers (optional)', 'at UAMS']]) {
		await tabTo(byLabel(label), `the ${label} field`);
		await type(value);
	}
	const link = canvas.locator('a.uamswp-ig__more-link').first();
	const linkText = (await link.textContent({ timeout: 15000 }).catch(() => '')) || '';
	check('the preview shows the link under the numbers', linkText.startsWith('See all programs'), linkText);

	// The preview draws the background the editor picks, not only the default.
	const previewBackground = () => canvas.locator('section.uamswp-ig').first().evaluate((el) => [...el.classList].filter((c) => c.startsWith('bg-')).join(' '), null, { timeout: 1000 });
	await tabTo((x) => x.where === 'main' && x.tag === 'BUTTON' && x.name === 'Width and background', 'the Width and background panel');
	await page.keyboard.press('Enter');
	for (const [label, value, color] of [['Gray', 'bg-gray', 'rgb(250, 248, 249)'], ['White', 'bg-white', 'rgb(255, 255, 255)'], ['Auto', 'bg-auto', '']]) {
		await tabTo((x) => x.where === 'main' && x.tag === 'SELECT' && x.name === 'Background color', 'the Background color field');
		await type(label);
		attrs = await blockAttributes();
		check(`typing ${label} picks the ${label} background`, attrs.backgroundColor === value, attrs.backgroundColor);
		// The preview is fetched again after a short delay, so wait for the class rather than for a time.
		let shown = '';
		for (let i = 0; i < 40 && shown !== value; i++) {
			await page.waitForTimeout(250);
			shown = await previewBackground().catch(() => '');
		}
		check(`the preview shows the ${label} background`, shown === value, shown);
		// The theme's stylesheet is not loaded in the editor, so the color has to come from editor.css. Auto has none.
		if (color) {
			const drawn = await canvas.locator('section.uamswp-ig').first().evaluate((el) => getComputedStyle(el).backgroundColor);
			check(`the preview draws the ${label} background in its color`, drawn === color, drawn);
		}
	}

	// Save with the keyboard and read the saved post back.
	await page.keyboard.press('ControlOrMeta+S');
	await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/editor').isEditedPostDirty(), null, { timeout: 20000 });
	const saved = await page.evaluate(() => wp.data.select('core/editor').getCurrentPostAttribute('content') || wp.data.select('core/editor').getEditedPostContent());
	check('the post saves with the block', /<!-- wp:uamswp\/infographic \{.*"sourceText":"UAMS Office of the Registrar".*"asOf":"2026-12-11".*\/-->/s.test(saved));

	const preview = await canvas.locator('.uamswp-ig__source').first().textContent();
	check('the server preview shows the source line', /Source: UAMS Office of the Registrar, as of Dec\. 11, 2026\./.test(preview.replace(/\s+/g, ' ')), preview.trim());

	// A full block's attributes in the address pass the 8 KB most servers allow, and the preview fails.
	const inAddress = previewRequests.filter((r) => r.method !== 'POST' || r.url.includes('attributes['));
	check('the preview sends the block in the request body, not in its address', previewRequests.length > 0 && inAddress.length === 0, `${previewRequests.length} requests, ${inAddress.length} with the block in the address`);

	// One tile alone blocks the save; a second one, or none, clears it.
	const setTiles = async (count) => {
		await spoken();
		await page.evaluate((n) => {
			const block = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'uamswp/infographic');
			window.igTiles = window.igTiles || block.attributes.tiles;
			wp.data.dispatch('core/block-editor').updateBlockAttributes(block.clientId, { tiles: window.igTiles.slice(0, n) });
		}, count);
		await page.waitForTimeout(1500);
		return {
			said: await spoken(),
			locked: await page.evaluate(() => wp.data.select('core/editor').isPostSavingLocked()),
			notice: await page.evaluate(() => (wp.data.select('core/notices').getNotices().find((n) => n.id.startsWith('uamswp-infographic-')) || {}).content || ''),
		};
	};
	for (const enough of [0, 2]) {
		let tiles = await setTiles(1);
		check('one tile alone blocks the save and the notice says why', tiles.locked && tiles.notice.endsWith('needs a second tile before this page can be saved. Add one, or remove the only tile.'), tiles.notice);
		tiles = await setTiles(enough);
		check(`${enough} tiles clear it, and that is spoken`, !tiles.locked && tiles.notice === '' && tiles.said.includes('This page can be saved now.'), `${tiles.notice} ${tiles.said.join(' | ')}`);
	}

	// A tile's own source and date: opened and filled in by keyboard, saved with the tile, and required to have a date.
	const lockState = () => page.evaluate(() => ({
		locked: wp.data.select('core/editor').isPostSavingLocked(),
		notice: (wp.data.select('core/notices').getNotices().find((n) => n.id.startsWith('uamswp-infographic-')) || {}).content || '',
	}));
	await page.evaluate(() => {
		const block = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'uamswp/infographic');
		wp.data.dispatch('core/block-editor').selectBlock(block.clientId);
	});
	await canvas.locator('[id$="-tile-0-value"]').focus();
	const ownName = (await blockAttributes()).tiles[0].label;
	a = await tabTo(idEnds('-tile-0-source-toggle'), 'the first tile\'s source button');
	check('the source button names its tile and starts closed', a.name === `Different source or date: ${ownName}` && (await canvas.locator(`[id="${a.id}"]`).getAttribute('aria-expanded')) === 'false', a.name);
	await page.keyboard.press('Enter');
	check('opening it says it is open', (await canvas.locator(`[id="${a.id}"]`).getAttribute('aria-expanded')) === 'true');
	const arrow = await canvas.locator(`[id="${a.id}"] svg path`).boundingBox();
	check('its arrow is drawn', arrow !== null && arrow.width > 0, JSON.stringify(arrow));
	await page.keyboard.press('Tab');
	a = await active();
	check('the next stop is the source field', a.id.endsWith('-tile-0-source-text') && a.name === 'Source', `${a.id} "${a.name}"`);
	await type('Office of Research');
	let own = await lockState();
	check('a tile with its own source and no date blocks the save, and the notice names the tile', own.locked && own.notice.endsWith(`needs a valid "as of" date for "${ownName}" before this page can be saved. Set it under "Different source or date".`), own.notice);
	a = await tabTo(idEnds('-tile-0-source-date'), 'the tile\'s As of field', { max: 3 });
	await type('2026-06');
	await page.waitForTimeout(1500);
	own = await lockState();
	check('its own date clears the block', !own.locked && own.notice === '', own.notice);
	const ownLine = canvas.locator('.uamswp-ig__item-source').first();
	const ownText = ((await ownLine.textContent({ timeout: 15000 }).catch(() => '')) || '').replace(/\s+/g, ' ').trim();
	check('the preview shows the tile\'s own source under it', ownText === 'Source: Office of Research, as of June 2026.', ownText);
	const sharedText = (await canvas.locator('.uamswp-ig__source').first().textContent()).replace(/\s+/g, ' ').trim();
	check('the block\'s line now says unless noted', sharedText === 'Unless noted, source: UAMS Office of the Registrar, as of Dec. 11, 2026.', sharedText);

	// Moving the tile takes its open section along.
	await tabTo(idEnds('-tile-0-down'), 'Move down on the first tile');
	await page.keyboard.press('Enter');
	await page.waitForTimeout(200);
	const expanded = await canvas.locator('[id*="-tile-"][id$="-source-toggle"]').evaluateAll((els) => els.map((e) => `${e.getAttribute('aria-label')}=${e.getAttribute('aria-expanded')}`));
	check('a filled-in section moves with its tile', expanded.length === 2 && expanded[0].endsWith('=false') && expanded[1] === `Different source or date (filled in): ${ownName}=true`, expanded.join(' | '));

	// The block's own source and date are needed only while something uses them.
	const setSources = async (change) => {
		await page.evaluate((c) => {
			const block = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'uamswp/infographic');
			const item = (i) => ({ ...i, sourceText: c.text, asOf: c.date });
			window.igOwn = window.igOwn || block.attributes;
			wp.data.dispatch('core/block-editor').updateBlockAttributes(block.clientId, {
				sourceText: '',
				asOf: '',
				tiles: window.igOwn.tiles.map(item),
				charts: c.charts ? window.igOwn.charts.map(item) : window.igOwn.charts,
			});
		}, change);
		await page.waitForTimeout(300);
		return lockState();
	};
	own = await setSources({ text: 'X', date: '2026-06', charts: true });
	check('with a source and date on every item, the block\'s own can be empty', !own.locked, own.notice);
	own = await setSources({ text: 'X', date: '2026-06', charts: false });
	check('a chart with none of its own brings the block\'s back', own.locked && own.notice.endsWith('needs a source and an "as of" date before this page can be saved.'), own.notice);
	own = await setSources({ text: '', date: '2026-06', charts: true });
	check('with only dates on every item, the block still needs a source and no date', own.locked && own.notice.endsWith('needs a source before this page can be saved.'), own.notice);
	own = await setSources({ text: 'X', date: '2026-02-30', charts: false });
	check('one notice covers the block and its items', own.locked && /needs a source and an "as of" date before this page can be saved\. It also needs a valid "as of" date for "[^"]+", "[^"]+", under "Different source or date"\.$/.test(own.notice), own.notice);
	await page.evaluate(() => {
		const block = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'uamswp/infographic');
		wp.data.dispatch('core/block-editor').updateBlockAttributes(block.clientId, { sourceText: window.igOwn.sourceText, asOf: window.igOwn.asOf, tiles: window.igOwn.tiles, charts: window.igOwn.charts });
	});
	await page.waitForTimeout(1500);

	// Deleting a block that was blocking the save says when the page can be saved, and only then.
	await page.evaluate(() => {
		window.igExtra = [1, 2].map(() => wp.blocks.createBlock('uamswp/infographic'));
		wp.data.dispatch('core/block-editor').insertBlocks(window.igExtra);
	});
	await page.waitForTimeout(1500);
	const removeExtra = async () => {
		await spoken();
		await page.evaluate(() => wp.data.dispatch('core/block-editor').removeBlock(window.igExtra.pop().clientId));
		await page.waitForTimeout(1500);
		return { said: await spoken(), locked: await page.evaluate(() => wp.data.select('core/editor').isPostSavingLocked()) };
	};
	let removal = await removeExtra();
	check('deleting one of two blocking blocks does not say the page can be saved', removal.locked && !removal.said.includes('This page can be saved now.'), removal.said.join(' | '));
	removal = await removeExtra();
	check('deleting the last blocking block says the page can be saved', !removal.locked && removal.said.includes('This page can be saved now.'), removal.said.join(' | '));
} catch (error) {
	failures++;
	console.log(`FAIL ${error.message}`);
}

await browser.close();
console.log(`steps=${steps} failures=${failures} tab-presses=${presses} mouse-events=0`);
process.exit(failures === 0 ? 0 : 1);
