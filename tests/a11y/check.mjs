// Accessibility and reflow check for the rendered fixtures (spec cases 9 and 10).
//
// Opens every page tests/a11y/render.php wrote, at 1280 and 320 CSS pixels,
// and runs axe-core with the WCAG 2.0, 2.1 and 2.2 A and AA rules. Every page
// must report no violations and no horizontal scroll, except the planted
// low-contrast fixture, which must report a color-contrast violation: that
// shows the check can fail.
//
// playwright-core and axe-core are development dependencies: `npm ci` installs
// them. playwright-core brings no browser: Chrome comes from CHROME_PATH, or
// the first of google-chrome, chromium on PATH.
//
// Usage: node tests/a11y/check.mjs <pages-dir>
//        npm run a11y:check (reads build/a11y, where npm run a11y:render writes)
// Exit 0: all passed. 1: a check failed. 2: the check could not run.

import { readdirSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { execFileSync } from 'node:child_process';

const require = createRequire(join(process.cwd(), 'package.json'));
const dir = process.argv[2];

if (!dir) {
	console.error('Usage: node tests/a11y/check.mjs <pages-dir>');
	process.exit(2);
}

let chromium, axeSource;
try {
	({ chromium } = require('playwright-core'));
	axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
} catch {
	console.error('playwright-core or axe-core is missing: run npm ci');
	process.exit(2);
}

function findChrome() {
	if (process.env.CHROME_PATH) return process.env.CHROME_PATH;
	for (const name of ['google-chrome', 'chromium', 'chromium-browser']) {
		try {
			return execFileSync('which', [name], { encoding: 'utf8' }).trim();
		} catch {}
	}
	return null;
}

const executablePath = findChrome();
if (!executablePath) {
	console.error('No Chrome found: set CHROME_PATH.');
	process.exit(2);
}

const pages = readdirSync(dir).filter((f) => f.endsWith('.html')).sort();
const widths = [1280, 320];
console.log(`pages=${pages.length} widths=${widths.join(',')} checks=${pages.length * widths.length}`);

if (pages.length === 0) {
	console.error('No pages to check: run tests/a11y/render.php first.');
	process.exit(2);
}

const browser = await chromium.launch({ executablePath, args: ['--no-sandbox', '--allow-file-access-from-files'] });
let failures = 0;
let planted = 0;

for (const file of pages) {
	const expectFailure = file.startsWith('low-contrast--');
	for (const width of widths) {
		const page = await browser.newPage({ viewport: { width, height: 900 } });
		await page.goto(pathToFileURL(resolve(dir, file)).href);
		await page.addScriptTag({ content: axeSource });
		const result = await page.evaluate(() =>
			window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] } })
		);
		const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
		const ids = result.violations.map((v) => `${v.id}(${v.nodes.length})`);
		const label = `${file} @${width}`;

		if (expectFailure) {
			if (result.violations.some((v) => v.id === 'color-contrast')) {
				planted++;
				console.log(`PLANTED ${label}: reported ${ids.join(' ')}`);
			} else {
				failures++;
				console.log(`FAIL ${label}: the planted low-contrast label was not reported`);
			}
		} else if (ids.length > 0) {
			failures++;
			console.log(`FAIL ${label}: ${ids.join(' ')}`);
			for (const v of result.violations) {
				for (const node of v.nodes.slice(0, 3)) console.log(`     ${v.id}: ${node.target.join(' ')} ${node.failureSummary?.split('\n')[1] ?? ''}`);
			}
		}

		// Case 15: an Auto block between two theme Section blocks alternates with both.
		if (file.startsWith('auto-between--')) {
			const backgrounds = await page.evaluate(() =>
				[...document.querySelectorAll('main.auto-between > section')].map((el) => getComputedStyle(el).backgroundColor)
			);
			const alternates = backgrounds.length === 3 && backgrounds[0] !== backgrounds[1] && backgrounds[1] !== backgrounds[2];
			if (alternates) {
				console.log(`AUTO ${label}: ${backgrounds.join(' | ')}`);
			} else {
				failures++;
				console.log(`FAIL ${label}: Auto does not alternate: ${backgrounds.join(' | ')}`);
			}
		}

		// Each tile count has its own rows: one row up to four, then two, the longer first, and the last one centered.
		if (file.startsWith('tiles-')) {
			const expected = { 1280: { 2: '2', 3: '3', 4: '4', 5: '3+2', 6: '3+3', 7: '4+3', 8: '4+4' }[file.match(/\d+/)[0]], 320: Array(Number(file.match(/\d+/)[0])).fill(1).join('+') }[width];
			const { rows, offCenter } = await page.evaluate(() => {
				const list = document.querySelector('.uamswp-ig__tiles');
				const byTop = new Map();
				for (const tile of list.children) {
					const box = tile.getBoundingClientRect();
					byTop.set(Math.round(box.top), [...(byTop.get(Math.round(box.top)) || []), box]);
				}
				const last = [...byTop.values()].pop();
				const outer = list.getBoundingClientRect();
				return {
					rows: [...byTop.values()].map((row) => row.length).join('+'),
					offCenter: Math.abs(last[0].left - outer.left - (outer.right - last[last.length - 1].right)),
				};
			});
			if (rows === expected && offCenter < 2) {
				console.log(`ROWS ${label}: ${rows}`);
			} else {
				failures++;
				console.log(`FAIL ${label}: rows ${rows}, expected ${expected}; last row ${offCenter.toFixed(1)}px off center`);
			}
		}

		if (overflow > 0) {
			failures++;
			console.log(`FAIL ${label}: scrolls horizontally by ${overflow}px`);
		}

		await page.close();
	}
}

await browser.close();
const lowContrastChecks = pages.filter((f) => f.startsWith('low-contrast--')).length * widths.length;
console.log(`checked=${pages.length * widths.length} failures=${failures} planted-reported=${planted}/${lowContrastChecks}`);
process.exit(failures === 0 && planted === lowContrastChecks && lowContrastChecks > 0 ? 0 : 1);
