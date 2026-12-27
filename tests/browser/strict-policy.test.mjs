/**
 * Run with Playwright and Chromium available: node --test tests/browser/strict-policy.test.mjs
 * The workspace inside the real panel, in a real browser, behind the policy of greenhouse decisions/0675: a violation, a
 * console line or a page error fails the test it is in.
 *
 * ALPINE names another build of Alpine to serve. The CSP build evaluates nothing, so the policy carries no exception;
 * the standard one needs 'unsafe-eval', and gets it only here.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency · Apache-2.0
 */
import { after, before, test } from 'node:test';
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { createRequire } from 'node:module';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const { chromium } = createRequire(import.meta.url)('playwright');
const here = (path) => fileURLToPath(new URL(path, import.meta.url));
const ALPINE = process.env.ALPINE || here('../../vendor/milpa/live-web/resources/vendor/alpine.min.js');
const evaluates = !readFileSync(ALPINE, 'utf8').includes('CSP-friendly build');
const POLICY = `default-src 'self'; script-src 'self'${evaluates ? " 'unsafe-eval'" : ''}; style-src 'self'; object-src 'none'; base-uri 'self'`;
const AGENT = '/milpa/admin/s/agent';

let browser; let server; let origin;
const root = mkdtempSync(join(tmpdir(), 'milpa-workspace-browser-'));

before(async () => {
  const port = await new Promise((done) => { const s = createServer().listen(0, 'localhost', () => { const { port } = s.address(); s.close(() => done(port)); }); });
  origin = `http://localhost:${port}`;
  server = spawn('php', ['-S', `localhost:${port}`, here('house.php')], {
    env: { ...process.env, HOUSE_ROOT: root, HOUSE_CSP: POLICY, HOUSE_ALPINE: process.env.ALPINE || '' }, stdio: 'ignore',
  });
  for (let i = 0; ; i++) {
    try { await fetch(origin + AGENT); break; } catch (e) { if (i > 100 || server.exitCode !== null) { throw e; } await new Promise((r) => setTimeout(r, 50)); }
  }
  browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN });
});
after(async () => { await browser?.close(); server?.kill(); rmSync(root, { recursive: true, force: true }); });

/** What Chromium itself logs about a call the house refused; the page says it in its own words. */
const refused = (status) => (fault) => fault.startsWith(`error: Failed to load resource: the server responded with a status of ${status}`);

async function open(t, path, { headers = {}, expected = () => false, status = 200 } = {}) {
  const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, extraHTTPHeaders: headers });
  context.setDefaultTimeout(5000);
  const page = await context.newPage();
  const faults = [];
  await page.exposeFunction('violated', (what) => { faults.push('violation: ' + what); });
  await page.addInitScript(() => document.addEventListener('securitypolicyviolation', (e) => window.violated(`${e.effectiveDirective} ${e.blockedURI}`)));
  page.on('console', (m) => faults.push(`${m.type()}: ${m.text()}`));
  page.on('pageerror', (e) => faults.push('error: ' + e.message));
  t.after(async () => { await context.close(); assert.deepEqual(faults.filter((f) => !expected(f)), []); });
  const response = await page.goto(origin + path, { waitUntil: 'networkidle' });
  assert.equal(response.status(), status);
  assert.equal(response.headers()['content-security-policy'], POLICY);
  const style = (selector, name) => page.locator(selector).first().evaluate((el, name) => getComputedStyle(el)[name], name);
  return { page, faults, style };
}

test(`the browser enforces ${POLICY}`, async (t) => {
  const { page, faults } = await open(t, AGENT);
  await page.evaluate(() => { const s = document.createElement('script'); s.textContent = 'window.ran = true'; document.head.append(s); document.body.setAttribute('style', 'color:red'); });
  await page.waitForTimeout(50);
  assert.equal(await page.evaluate(() => window.ran), undefined);
  assert.equal(faults.filter((f) => f.startsWith('violation')).length, 2, faults.join('\n'));
  faults.length = 0;
});

test('a pressed tab shows its pane, and the composer stays with the conversation', async (t) => {
  const { page } = await open(t, AGENT);
  for (const key of ['decisions', 'work', 'activity', 'context', 'chat']) {
    await page.locator(`[data-tab=${key}]`).click();
    assert.deepEqual(await page.locator('[data-pane]').evaluateAll((all) => all.filter((el) => el.offsetParent !== null).map((el) => el.dataset.pane)), [key]);
    assert.deepEqual(await page.locator('[data-tab][aria-selected=true]').evaluateAll((all) => all.map((el) => el.dataset.tab)), [key]);
    assert.equal(await page.locator('#milpa-composer-dock').isVisible(), key === 'chat');
  }
});

test('the meters are as wide as what they say', async (t) => {
  const { page, style } = await open(t, AGENT);
  const share = (selector) => page.locator(selector).evaluate((el) => Math.round(100 * el.getBoundingClientRect().width / el.parentElement.getBoundingClientRect().width));
  await page.locator('[data-open-panel=context]').click();
  assert.equal(await share('.composer-meter .mui-progress__bar'), 25);
  assert.notEqual(await style('.composer-meter .mui-progress__bar', 'backgroundColor'), 'rgba(0, 0, 0, 0)');
  await page.locator('[data-tab=context]').click();
  assert.equal(await share('.ctx-meter__fill'), 25);
  assert.notEqual(await style('.ctx-meter__fill', 'height'), '0px');
});

test('the bar opens its panels and menus, and a picked mode is kept by the house', async (t) => {
  const { page } = await open(t, AGENT, { expected: refused(501) });
  const panel = (name) => page.locator(`[data-panel-for=${name}]`);
  const session = page.locator('[data-open-panel=session]'); const context = page.locator('[data-open-panel=context]');
  await session.click();
  assert.deepEqual([await panel('session').isVisible(), await panel('context').isVisible()], [true, false]);
  await context.click();
  assert.deepEqual([await panel('session').isVisible(), await panel('context').isVisible()], [false, true]);
  await context.click();
  assert.equal(await panel('context').isVisible(), false);
  await session.click();
  await page.locator('#milpa-composer-dock textarea').pressSequentially('hi');
  assert.equal(await panel('session').isVisible(), false, 'typing closes it');

  const chip = page.locator('#milpa-mode-chip'); const menu = page.locator('#milpa-mode-menu');
  await chip.click();
  assert.deepEqual([await menu.isVisible(), await chip.getAttribute('aria-expanded')], [true, 'true']);
  await page.locator('.desktop-agent').click({ position: { x: 2, y: 2 } });
  assert.deepEqual([await menu.isVisible(), await chip.getAttribute('aria-expanded')], [false, 'false'], 'a click away closes it');
  await chip.click();
  await Promise.all([page.waitForResponse((r) => r.url().endsWith('/workspace/settings') && r.ok()), page.locator('[data-mode=auto]').click()]);
  assert.equal(await page.locator('#milpa-mode-label').textContent(), await page.locator('[data-mode=auto]').getAttribute('data-label'));
  assert.deepEqual(await page.locator('.milpa-mode-opt[aria-current]').evaluateAll((all) => all.map((el) => el.dataset.mode)), ['auto']);
  await page.reload({ waitUntil: 'networkidle' });
  assert.equal(await page.locator('#milpa-mode-label').textContent(), await page.locator('[data-mode=auto]').getAttribute('data-label'));

  const model = page.locator('#milpa-model-chip');
  assert.equal(await model.getAttribute('title'), 'maize-1');
  await model.click();
  assert.equal(await page.locator('#milpa-model-menu').isVisible(), true);
  await page.waitForFunction(() => !/asking/.test(document.getElementById('milpa-model-menu').textContent));
});

test('the one button sends what is written, and stops a turn that runs', async (t) => {
  const { page } = await open(t, AGENT);
  const button = page.locator('#milpa-send');
  assert.equal(await button.isDisabled(), true);
  await page.locator('#milpa-composer-dock textarea').fill('/help');
  await page.keyboard.press('Escape');
  assert.deepEqual([await button.isDisabled(), await button.getAttribute('aria-label'), await button.textContent()], [false, 'continue session', '↑']);
  await button.click();
  assert.equal(await page.locator('#milpa-chat .msg--user [data-user-body]').last().textContent(), '/help');
  assert.equal(await page.locator('#milpa-chat .msg--user [data-user-body]').last().evaluate((el) => getComputedStyle(el).whiteSpace), 'pre-wrap');
  assert.equal(await page.locator('#milpa-composer-dock textarea').inputValue(), '');
  await page.evaluate(() => MilpaLive.signal('session.working', true));
  await page.waitForFunction(() => document.getElementById('milpa-send').textContent === '■');
  assert.deepEqual([await button.isDisabled(), await button.getAttribute('aria-label')], [false, 'stop the turn']);
});

test('a parked question opens the gate, and dismissing closes it', async (t) => {
  const { page } = await open(t, AGENT);
  const gate = page.locator('#milpa-gate');
  assert.equal(await gate.isVisible(), false);
  await page.locator('[data-tab=work]').click();
  await page.evaluate(() => MilpaShell.emit('gate.opened', { operation: 'make', arguments: { plugin: 'Blog' }, session: 's1' }));
  await gate.waitFor();
  assert.equal(await page.locator('[data-gate-op]').textContent(), 'make');
  assert.equal(await page.locator('[data-gate-approve]').getAttribute('href'), '/webauthn/intent?operation=make&arguments=%7B%22plugin%22%3A%22Blog%22%7D&session=s1');
  await page.locator('[data-gate-dismiss]').click();
  await gate.waitFor({ state: 'hidden' });
});

test('a card is dragged to another column and stays there', async (t) => {
  const { page } = await open(t, AGENT);
  await page.locator('[data-tab=work]').click();
  const card = page.locator('.work-card');
  const column = () => card.evaluate((el) => el.closest('.work-col').dataset.status);
  const from = await column();
  const to = await page.locator('.work-col').evaluateAll((all, from) => all.map((el) => el.dataset.status).find((s) => s !== from), from);
  await Promise.all([page.waitForResponse((r) => r.url().endsWith('/workspace/work') && r.ok()), card.dragTo(page.locator(`.work-col[data-status="${to}"]`))]);
  assert.equal(await column(), to);
  await page.reload({ waitUntil: 'networkidle' });
  assert.equal(await column(), to);
});

test('the settings say Saved when the door did, and the screens frame what they preview', async (t) => {
  const { page } = await open(t, AGENT + '-settings');
  const badge = page.locator('#milpa-settings-saved');
  assert.equal(await badge.isVisible(), false);
  await page.locator('input[name=set-mode][value=acknowledge]').check();
  await page.locator('#milpa-save-settings').click();
  await badge.waitFor();
  assert.equal(await badge.textContent(), 'Saved');
  assert.match(await badge.getAttribute('class'), /mui-badge--success/);
  await badge.waitFor({ state: 'hidden' });
  await page.locator('input[name=set-mode][value=ask]').check();
  await Promise.all([page.waitForEvent('load'), page.locator('#milpa-discard').click()]);
  assert.equal(await page.locator('input[name=set-mode]:checked').getAttribute('value'), 'acknowledge');

  await page.goto(origin + AGENT + '-preview', { waitUntil: 'networkidle' });
  await page.locator('#milpa-preview-name').fill('progress');
  await page.locator('#milpa-preview-go').click();
  await page.frameLocator('#milpa-preview-frame').getByText('Harvest').waitFor();
  await page.locator('#milpa-preview-frame').evaluate((frame) => { frame.src = 'about:blank'; });
  await page.locator('#milpa-preview-name').press('Enter');
  await page.frameLocator('#milpa-preview-frame').getByText('Harvest').waitFor();
});

for (const screen of ['skills', 'subagents']) {
  test(`the ${screen} screen is clean`, async (t) => { await open(t, `${AGENT}-${screen}`); });
}

test('the refusal is styled', async (t) => {
  const { page, style } = await open(t, '/workspace/hub', { headers: { 'X-From': '203.0.113.9' }, status: 403, expected: refused(403) });
  assert.match(await page.locator('h1').textContent(), /\S/);
  assert.equal(await style('body', 'display'), 'grid');
});
