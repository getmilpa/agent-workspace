/**
 * What the markup says by NAME (greenhouse decisions/0675). Alpine's CSP build evaluates nothing: a binding is a member
 * of the factory, and the key it is about is in the element's own `data-*`. These run each member with the `$el` Alpine
 * would give it; `Tests\DomContractTest` proves the server prints those names and those attributes.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency · Apache-2.0
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { El, page, settle, stubFetch, response } from './support/page.mjs';

/** The member `name` as the binding on an element with `attributes` runs it. */
const on = (instance, attributes, name) => {
  instance.$el = new El('span', attributes);
  const member = instance[name];

  return typeof member === 'function' ? member.call(instance, { stopPropagation() {} }) : member;
};

test('a pressed tab moves the signal, its mark and the pane that follows it', () => {
  const p = page({ modules: ['desktop-tabs'] });
  const tabs = p.mount('desktopTabs', { signal: 'desktop.tab', active: 'chat' });
  const panes = p.mount('desktopPanes');
  const state = () => ({
    marks: ['chat', 'work'].map((key) => on(tabs, { 'data-tab': key }, 'chosen')),
    hidden: ['chat', 'work'].map((key) => on(panes, { 'data-pane': key }, 'paneHidden')),
    dock: on(panes, { 'data-follows-pane': 'chat' }, 'paneHidden'),
  });

  assert.deepEqual(state(), { marks: ['true', 'false'], hidden: [false, true], dock: false });
  on(tabs, { 'data-tab': 'work' }, 'choose');
  assert.equal(p.signal('desktop.tab'), 'work');
  assert.deepEqual(state(), { marks: ['false', 'true'], hidden: [true, false], dock: true });
});

test('the gate is closed until it is open', () => {
  const p = page({ modules: ['desktop-gate'] });
  const gate = p.mount('desktopGate');
  assert.equal(gate.closed, true);
  p.signal('desktop.gate.open', true);
  assert.equal(gate.closed, false);
});

test('the save badge is there while there is something to say, in the colour of what the door said', () => {
  const p = page({ modules: ['desktop-settings'] });
  const settings = p.mount('desktopSettings');
  assert.equal(settings.savedHidden, true);
  settings.report(true, 'Saved');
  assert.equal(settings.savedHidden, false);
  assert.deepEqual({ ...settings.savedClass }, { 'mui-badge--success': true, 'mui-badge--warning': false });
  settings.report(false, 'No');
  assert.deepEqual({ ...settings.savedClass }, { 'mui-badge--success': false, 'mui-badge--warning': true });
});

test('the bar opens one panel at a time and one menu at a time', () => {
  const p = page({ modules: ['desktop-composer'] });
  const bar = p.mount('desktopComposer');
  const hidden = () => ['session', 'context'].map((panel) => on(bar, { 'data-panel-for': panel }, 'panelHidden'));

  assert.deepEqual(hidden(), [true, true]);
  on(bar, { 'data-open-panel': 'session' }, 'togglePanel');
  assert.deepEqual(hidden(), [false, true]);
  on(bar, { 'data-open-panel': 'context' }, 'togglePanel');
  assert.deepEqual(hidden(), [true, false]);
  on(bar, { 'data-open-panel': 'context' }, 'togglePanel');
  assert.deepEqual(hidden(), [true, true], 'its own chip closes it');

  const menus = () => [bar.menuClosed, bar.menuExpanded, bar.modelMenuClosed, bar.modelMenuExpanded];
  assert.deepEqual(menus(), [true, 'false', true, 'false']);
  bar.toggleMenu();
  assert.deepEqual(menus(), [false, 'true', true, 'false']);
  bar.toggleMenu();
  bar.modelsLoaded = true;
  bar.toggleModelMenu();
  assert.deepEqual(menus(), [true, 'false', false, 'true']);
});

test('a mode is picked by its own option, and only that one is marked', async () => {
  const p = page({ modules: ['desktop-composer'], signals: { 'composer.mode': 'ask', 'composer.mode.label': 'Ask' } });
  const bar = p.mount('desktopComposer');
  const marks = () => ['ask', 'auto'].map((mode) => on(bar, { 'data-mode': mode }, 'modeCurrent'));
  stubFetch(p, [response(200, { ok: true })]);
  bar.menuOpen = true;

  assert.deepEqual(marks(), ['true', false], 'false takes the attribute off');
  on(bar, { 'data-mode': 'auto' }, 'pickMode');
  await settle();
  assert.deepEqual(marks(), [false, 'true']);
  assert.equal(bar.menuOpen, false);
  assert.equal(p.signal('composer.mode'), 'auto');
});

test('the one button sends, or stops the turn that is running', () => {
  const p = page({ modules: ['desktop-composer'] });
  const bar = p.mount('desktopComposer');
  const did = [];
  bar.send = () => did.push('send');
  bar.stop = () => did.push('stop');
  const says = () => [bar.sendGlyph, bar.sendLabel, bar.sendDisabled];

  assert.deepEqual(says(), ['↑', 'continue session', true], 'nothing to send');
  p.signal('composer.draft', true);
  assert.deepEqual(says(), ['↑', 'continue session', false]);
  bar.sendOrStop();
  p.signal('composer.draft', false);
  p.signal('session.working', true);
  assert.deepEqual(says(), ['■', 'stop the turn', false], 'a running turn can always be stopped');
  bar.sendOrStop();
  assert.deepEqual(did, ['send', 'stop']);
});

test('the bar shows the shared figures, and says when they arrive on a poll', () => {
  const p = page({ modules: ['desktop-composer'], signals: { 'session.counters': '3 turns', 'context.usage': '1K/8K', 'composer.mode.label': 'Ask', 'agent.model.label': 'local', 'conn.state': 'live' } });
  const bar = p.mount('desktopComposer');
  assert.deepEqual([bar.countersText, bar.usageText, bar.modeText, bar.modelText, bar.degraded], ['3 turns', '1K/8K', 'Ask', 'local', false]);
  p.signal('conn.state', 'offline');
  assert.equal(bar.degraded, true);
});
