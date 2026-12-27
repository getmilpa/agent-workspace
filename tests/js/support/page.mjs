/*!
 * A stub page for the Desktop's declared client modules (greenhouse decisions/0211).
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency · Apache-2.0
 *
 * No build, no bundler, no jsdom: the shipped files are loaded VERBATIM into a `node:vm` context whose
 * `document` implements only what they actually ask of it — the selector forms, the properties and the
 * events the modules use. That is the point of the harness: what these tests exercise is the file the
 * browser gets, not a transpiled copy of it.
 *
 * Alpine is a stub that records every `Alpine.data(name, factory)` the runtime hands it, so a test can
 * take a component's factory, give it the `$store` and `$root` Alpine would, and RUN it.
 */
import { readFileSync } from 'node:fs';
import { after } from 'node:test';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import vm from 'node:vm';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../..');

/** The framework runtime, verbatim from the installed package — the same file the page serves. */
export const LOCAL_RUNTIME = path.join(root, 'vendor/milpa/live-web/resources/milpa-live.js');

/** One declared component's client module, verbatim from the package. */
export const moduleFile = (component) => path.join(root, 'resources/components', component, `${component}.js`);

/** The signals the server seeds into the page, as `#milpa-live-signals` — the store the modules read. */
export const SIGNALS = {
  'desktop.nav': 'sessions',
  'desktop.tab': 'chat',
  'desktop.gate.open': false,
  'desktop.auth.open': false,
  'session.working': false,
  'composer.draft': false,
  'composer.panel': '',
  'ui.dismiss': 0,
  'ui.theme': 'system',
  'desktop.notice': null,
  'settings.saved': null,
};

/**
 * The Desktop's copy, as the page hands it to the guard — the ENGLISH values of `src/I18n/Catalog.php`,
 * verbatim.
 *
 * It is a copy because this harness runs without PHP, and a copy is a place two truths can drift: this
 * one had already drifted («The call failed (%s)» for the shipped «The request failed (HTTP %s)»), which
 * would let a test assert a sentence no user ever sees. `Milpa\AgentWorkspace\Tests\I18n\ClientCopyTest`
 * closes it from the PHP side — it fails if any entry here disagrees with the catalog, and if any
 * `tr('…')` key the shipped modules use is missing from it.
 */
export const CATALOG = {
  'evidence.refreshing': 'Reading the recorded delivery…',
  'evidence.refresh_failed': 'Delivery evidence could not be refreshed. Reload the page before sending another message.',
  'evidence.invalid_criteria': 'Enter a test path, screen name and screen type.',
  'evidence.invalid_definition': 'Screen definition must be a JSON object.',
  'model.unreachable': '%s · not answering',
  'model.not_served': '%s · this provider does not serve it',
  'composer.send': 'continue session',
  'composer.stop': 'stop the turn',
  'composer.model.asking': 'asking the endpoint…',
  'composer.model.unreachable': 'the endpoint did not answer',
  'composer.model.none': 'the endpoint served no model',
  'composer.model.switched': 'model switched to %s',
  'composer.model.refused': 'the model was not switched: %s',
  'command.goal.unchanged': 'goal unchanged: %s',
  'command.mode.set.auto': 'mode %s — applies from the next turn (a signature or third-party egress still asks)',
  'settings.model.model.saved': 'Model saved',
  'settings.model.model.refused': 'The model was not saved: %s',
  'settings.model.model.find_refused': 'Could not ask which models it serves: %s',
  'settings.model.model.unreachable': 'The endpoint did not answer',
  'settings.model.model.found': '%s model(s) served',
  // 🚨 THE SECOND DIRECTION OF THE DRIFT, closed by `ClientCopyTest::testEveryKeyAModuleAsksForIsInThe
  // HarnessCopyToo`. Everything below is a key a shipped module ASKS FOR by name and this copy did not
  // carry — so a node test asserting its message was comparing against the raw key, silently. Fourteen
  // of them had shipped that way, the key field's two among them (greenhouse decisions/0280).
  'op.hint.confirm': '%s asks for confirmation — the house\'s gate stands; a command does not confirm it',
  'op.hint.unreachable': 'the operation could not be reached',
  'op.hint.failed': 'the operation failed',
  'command.goal.cleared': 'goal cleared',
  'decisions.paused_on': 'paused on %s — answer below',
  'decisions.lands.open': 'Read the code in its session, then answer there: it is not shown here.',
  'decisions.paused_on_promotion': 'paused on %s',
  'decisions.lands.terminal': "Its code is not shown here, and a sequence's session does not open in the panel: read it with agent:show and answer it with agent:answer in the terminal, then run it again. A yes lands the code; any other answer discards the trial.",
  'decisions.applied': 'applied · %s of %s steps ran',
  'decisions.denied': 'denied · %s',
  'decisions.failed': 'did not finish · %s',
  'decisions.running': 'running…',
  'decisions.answering': 'answering…',
  'decisions.stays_paused': 'refused · the run stays paused',
  'decisions.answered': 'answered · the run continued',
  'decisions.answered_parked': 'answered · the session reads it on its next turn — nothing resumed yet',
  'decisions.resuming': 'answered · resuming…',
  'decisions.refused': 'that answer was refused: %s',
  'frontier.granting': 'touch your key to approve this grant…',
  'frontier.granted': 'granted · %s — the seat can continue',
  'frontier.refused_grant': 'the grant was refused: %s',
  'frontier.no_passkey': 'this browser cannot run the passkey ceremony',
  'frontier.ack_first': 'tick the box first: this grant opens write over existing work',
  'frontier.admit_ack_first': 'tick the box first: an admission is approved knowingly, with its contract read',
  'frontier.admitting': 'touch your key to approve this admission…',
  'frontier.admitted': 'admitted · %s of %s — the seat can call it now',
  'frontier.refused_admit': 'nothing was admitted: %s',
  'frontier.admitted_closed': 'admitted · %s of %s — the seat can call it now, and its building permit is closed for %s',
  'frontier.granted_works': 'granted · %s — the seat can continue. %s is in works now: what was admitted is suspended until a person admits it again',
  'seats.withdrawing': 'touch your key to approve this withdrawal…',
  'seats.withdrawn_done': "withdrawn · %s of %s — the seat's next call to it is refused",
  'seats.refused_withdraw': 'nothing was withdrawn: %s',
  'seats.giving': 'touch your key to approve this seat…',
  'seats.given': 'Run this where the resident lives, with its own key, before %s:',
  'seats.refused': 'no seat was given: %s',
  'seats.taken': '«%s» already has a seat — give the new one another name.',
  'seats.name_first': 'name the new seat first',
  'settings.model.key.saved': 'Key saved',
  'settings.model.key.refused': 'The key was not saved: %s',
  'settings.model.endpoint.saved': 'Endpoint saved',
  'settings.model.endpoint.refused': 'The endpoint was not saved: %s',
  'guard.forbidden': 'Not allowed here',
  'guard.forbidden.reason': 'Not allowed here (%s)',
  'guard.scope_denied.agent_run': 'You are signed in, but this identity cannot drive the agent — it was enrolled without agent:run. Enable the workspace (`capabilities:enable milpa/agent-workspace --sign`), then sign in again with the one-time link it prints: that link carries agent:run. No grant you already hold is widened.',
  'guard.failed': 'The request failed (HTTP %s)',
  'guard.unreachable': 'The app could not be reached',
  'settings.saved': 'Saved',
  'settings.save_failed': 'Not saved (HTTP %s)',
  'enroll.none': 'No passkey door in this app',
  'verdict.verified': 'verified',
  'verdict.disputed': 'disputed',
  'verdict.backed': 'The ledger backs this turn: every completed step carries evidence, nothing was left open, and no artifact\'s latest check is red.',
  'verdict.disputed.why': 'The ledger disputes this turn — %s.',
  'verdict.disputed.default': 'the completion is not backed by evidence',
  'verdict.aria.verified': 'Verified. %s',
  'verdict.aria.disputed': 'Disputed. %s',
  'verdict.rehearsed': 'rehearsed, not applied',
  'verdict.rehearsed.why': 'Calls of operations this session built that the house answered in a rehearsal: %s (%s of an operation that changes state). Nothing of them was applied to the house.',
  'thinking.elapsed': 'thought for %ss',
  'turn.paused': 'The agent is waiting on your decision.',
  'turn.stop_requested': 'stop requested',
  'session.state.working': 'Working',
  'session.state.idle': 'Idle',
  'session.state.waiting': 'Waiting on you',
  'session.state.paused': 'Paused',
  'session.state.ended': 'Ended',
  'preview.failed': 'The wire does not serve «%s» (HTTP %s)',
  'preview.unreachable': 'The wire could not be reached for «%s»',
  'composer.tokens': '~%s tokens',
  'command.unknown': 'unknown command %s — commands: %s',
  'command.mode.usage': 'usage: /mode ask|acknowledge|auto',
  'command.mode.set': 'mode %s — applies from the next turn',
  'command.goal.set': 'goal set: %s',
  'command.goal.none': 'no standing goal — /goal <text> sets one',
  'op.refused': '%s refused — %s',
  'op.no_reason': 'no reason given',
  'op.failed': '%s → HTTP %s — %s',
  'op.detail': '%s (%s)',
  'op.hint.not_exposed': 'the app does not expose %s over HTTP — expose the operation in config/http.php',
  'conn.live': '◉ live',
  'conn.offline': '○ offline',
  'conn.connecting': '○ connecting…',
  'hub.waiting': 'Waiting on you: %s',
  'cap.no_token': 'the house issued no confirm token',
  'decisions.just_now': 'just now · open the conversation to answer',
  'decisions.unnamed': 'A question is waiting for you.',
  'conversation.answered': 'Answered «%s» by %s',
  'conversation.compacted': 'context compacted',
  'conversation.compacted.through': 'context compacted through turn %s',
  'conversation.no_frontier.title': 'This conversation cannot build',
  'conversation.no_frontier.why': "It runs with a person's passkey, and in this house a seat builds, not a person's session. The call %s was refused: it lacks %s.",
  'conversation.no_frontier.option': 'Grant %s',
  'conversation.no_frontier.blocked': "Nobody can grant this to a person's session — not even the key that founded the house.",
  'conversation.no_frontier.works': 'What works today: give a resident a seat, and grant it %s from Decisions when it asks.',
  'grant.kind.permission': 'Permission needed',
  'grant.kind.signature': 'Signature needed',
  'grant.kind.target': 'Target not named',
  'grant.kind.default': 'Waiting on you',
  'grant.unnamed': 'The agent is waiting on a decision.',
  'grant.sending': 'Sending your answer…',
  'grant.answered': 'You answered «%s».',
  'grant.answered.by': 'Answered «%s» by %s.',
  'grant.failed': 'That answer did not go through: %s',
  'grant.refused': 'the door refused it',
  'grant.no_session': 'This page is not driving an agent session, so there is nothing to answer.',
  'grant.no_token': 'The confirmation gate did not hand back a token.',
  'grant.no_options': 'The agent proposed no options — answer with «coa agent:answer».',
  'claim.over': 'over',
  'claim.axis.authority': 'authority',
  'claim.axis.reversibility': 'undo',
  'claim.axis.mutation': 'changes',
  'claim.axis.externality': 'reaches',
  'claim.axis.subject': 'subject',
  'claim.value.privileged': "other people's resources",
  'claim.value.ordinary': 'its own',
  'claim.value.persistent': 'persistent',
  'claim.value.none': 'nothing',
  'claim.value.third_party': 'a third party',
  'claim.value.local': 'this machine',
  'claim.value.manual_recovery': 'by hand',
  'claim.value.compensatable': 'compensatable',
  'claim.value.guaranteed': 'guaranteed',
  'claim.value.executable': 'what runs',
  'claim.value.configuration': 'configuration',
  'claim.value.data': 'data',
  'claim.lands': 'What this promotion lands in the house',
  'claim.lands.digest': 'Your yes covers exactly these changes: %s. If the trial changes, you are asked again.',
  'claim.lands.status.added': 'new file',
  'claim.lands.status.modified': 'changed',
  'claim.lands.status.deleted': 'deleted',
  'claim.judged': 'What the house recorded of the trial',
  'claim.judged.nothing': 'nothing recorded',
  'claim.judged.yes': 'yes',
  'claim.judged.no': 'no',
  'claim.judged.trial_run.operation': 'the trial ran',
  'claim.judged.trial_run.exit': 'it exited with',
  'claim.judged.trial_run.output_digest': 'what it printed',
  'claim.judged.producer.tool': 'made by',
  'claim.judged.producer.ok': 'it said it worked',
  'claim.judged.producer.verified': 'it said it verified',
  'claim.judged.producer.house_boots': 'the house boots with it',
  'claim.judged.producer.boot_room': 'where it booted',
  'conversation.sequence_paused': 'Sequence «%s» paused — answer it in Decisions',
  'conversation.sequence_resumed': 'Sequence «%s» resumed',
  'conversation.run_failed': 'The run failed before it finished.',
  'conversation.run_failed.refused': 'The run failed: the model endpoint answered HTTP %s at %s. Check the endpoint and its key in Settings.',
  'conversation.run_failed.unreachable': 'The run failed: the model endpoint could not be reached at %s. Check the endpoint in Settings.',
};

/**
 * A `<template>` as the server rendered one: its `content` is a fragment holding the prototype's root.
 *
 * The message components are CLONED from these, so a test that wants a kind to land in the thread hands
 * the page the same tag the shell prints.
 */
export function template(id, root) {
  const tag = new El('template', { id });
  tag.content = new El('#fragment');
  tag.content.appendChild(root);

  return tag;
}

/** The `MilpaShell` bus, as the page's inline runtime provides it — installed BEFORE the modules load. */
export function busStub() {
  const byType = {};
  const any = [];
  const statuses = [];

  return {
    on: (type, cb) => { (byType[type] ||= []).push(cb); },
    onAny: (cb) => { any.push(cb); },
    onStatus: (cb) => { statuses.push(cb); },
    emit(type, data) { (byType[type] || []).forEach((cb) => cb(data)); any.forEach((cb) => cb(type, data)); },
    status(state) { statuses.forEach((cb) => cb(state)); },
  };
}

/** One simple selector step: `#id`, `.class`, `tag`, `[attr]`, `[attr="value"]`, `:checked`. */
function matchesSimple(el, selector) {
  let rest = selector;
  let ok = true;
  const tag = /^[a-z][a-z0-9-]*/i.exec(rest);
  if (tag) {
    ok = ok && el.tag === tag[0];
    rest = rest.slice(tag[0].length);
  }
  for (const part of rest.match(/#[^.#[:]+|\.[^.#[:]+|\[[^\]]+\]|:checked/g) || []) {
    if (part.startsWith('#')) { ok = ok && el.id === part.slice(1); continue; }
    if (part.startsWith('.')) { ok = ok && el.classList.contains(part.slice(1)); continue; }
    if (part === ':checked') { ok = ok && el.checked === true; continue; }
    const attr = /^\[([^=\]]+)(?:="([^"]*)")?\]$/.exec(part);
    if (attr) {
      const value = el.getAttribute(attr[1]);
      ok = ok && (attr[2] === undefined ? value !== null : value === attr[2]);
    }
  }

  return ok;
}

/** Descendant selectors only (`a b c`): every step but the last is an ancestor filter. */
function matches(el, selector) {
  const steps = selector.trim().split(/\s+/);
  if (!matchesSimple(el, steps[steps.length - 1])) { return false; }
  let node = el.parent;
  for (let i = steps.length - 2; i >= 0; i--) {
    while (node && !matchesSimple(node, steps[i])) { node = node.parent; }
    if (!node) { return false; }
    node = node.parent;
  }

  return true;
}

/** The slice of the DOM the modules touch: attributes, classes, children, text, value, events. */
export class El {
  constructor(tag = 'div', attrs = {}) {
    this.tag = tag;
    this.attrs = { ...attrs };
    this.children = [];
    this.parent = null;
    this.listeners = {};
    this.textContent = attrs.text || '';
    this.hidden = attrs.hidden !== undefined && attrs.hidden !== false;
    this.id = attrs.id || '';
    this.checked = attrs.checked === true;
    // A real property, like `checked` and `hidden`: a module reads `button.disabled` to decide whether a
    // click counts, and an `undefined` would let a test assert nothing while looking like it asserted.
    this.disabled = attrs.disabled !== undefined && attrs.disabled !== false;
    this.value = attrs.value === undefined ? '' : attrs.value;
    // The SCROLL surface, so «it scrolls itself, not the page» is a thing a test can measure rather than
    // a claim it has to take on faith (greenhouse decisions/0254). `scrollHeight` is what a test sets to
    // stand for overflowing content; `scrolledIntoView` counts the times the page was dragged.
    this.scrollTop = 0;
    this.scrollHeight = 0;
    this.scrolledIntoView = 0;
    const self = this;
    this.classList = {
      contains: (c) => (self.attrs.class || '').split(/\s+/).includes(c),
      add(c) { if (!self.classList.contains(c)) { self.attrs.class = ((self.attrs.class || '') + ' ' + c).trim(); } },
      remove(c) { self.attrs.class = (self.attrs.class || '').split(/\s+/).filter((x) => x !== c).join(' '); },
      toggle(c, on) { if (on === undefined ? !self.classList.contains(c) : on) { self.classList.add(c); } else { self.classList.remove(c); } },
    };
  }

  /** The page being dragged to this element — counted, never performed. */
  scrollIntoView() { this.scrolledIntoView += 1; }

  /** Whether this element matches one simple selector — what a module's `region()` asks of a clone. */
  matches(selector) { return matches(this, selector); }
  /** This element or the nearest ancestor that matches — how every delegated handler reads a click. */
  closest(selector) {
    let node = this;
    while (node) {
      if (matches(node, selector)) { return node; }
      node = node.parent;
    }

    return null;
  }
  /** The focus a composer gives back to its field; the harness only needs to record that it was asked. */
  focus() { this.focused = true; }
  /** A deep copy, as `template.content.cloneNode(true)` hands one over. */
  cloneNode(deep = false) {
    const copy = new El(this.tag, { ...this.attrs, id: this.id });
    copy.textContent = this.textContent;
    copy.hidden = this.hidden;
    copy.value = this.value;
    copy.checked = this.checked;
    if (deep) { this.children.forEach((child) => copy.appendChild(child.cloneNode(true))); }

    return copy;
  }
  /** The class list as one string — how a module dresses an element it just created. */
  get className() { return this.attrs.class || ''; }
  set className(value) { this.attrs.class = String(value); }
  getAttribute(name) { return name === 'id' ? (this.id || null) : (this.attrs[name] === undefined ? null : String(this.attrs[name])); }
  hasAttribute(name) { return this.getAttribute(name) !== null; }
  setAttribute(name, value) { if (name === 'id') { this.id = String(value); } else { this.attrs[name] = String(value); } }
  removeAttribute(name) { delete this.attrs[name]; }
  replaceWith(other) {
    const parent = this.parent;
    if (parent) { parent.insertBefore(other, this); parent.removeChild(this); }
  }
  addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); }
  /**
   * Fire a listener the way a click does — the harness's stand-in for a user acting on the page.
   *
   * `preventDefault` and `stopPropagation` are on EVERY real event, and their absence here threw a
   * TypeError inside a handler that was doing the ordinary thing (greenhouse decisions/0273). A
   * harness easier than the browser hides the code the browser runs; `defaultPrevented` is recorded so
   * a test can assert a handler did stop the default rather than only that it did not crash.
   */
  fire(type, event = {}) {
    const fired = {
      target: this,
      currentTarget: this,
      defaultPrevented: false,
      preventDefault() { fired.defaultPrevented = true; },
      stopPropagation() { fired.propagationStopped = true; },
      propagationStopped: false,
      ...event,
    };
    (this.listeners[type] || []).forEach((fn) => fn(fired));

    return fired;
  }
  appendChild(child) {
    // A fragment appends its CHILDREN and is emptied, the way the DOM does it — so a thread that was
    // handed `template.content.cloneNode(true)` ends up holding the message, not a wrapper around it.
    if (child.tag === '#fragment') {
      child.children.slice().forEach((each) => this.appendChild(each));
      child.children = [];

      return child;
    }
    // Appending a node that already has a parent MOVES it — which is exactly what dropping a work-board
    // card on another column does. A harness that copied instead of moving would show the card twice.
    if (child.parent) { child.parent.removeChild(child); }
    child.parent = this;
    this.children.push(child);

    return child;
  }
  insertBefore(child, before) {
    if (child.parent) { child.parent.removeChild(child); }
    child.parent = this;
    const at = before ? this.children.indexOf(before) : -1;
    if (at < 0) { this.children.push(child); } else { this.children.splice(at, 0, child); }

    return child;
  }
  removeChild(child) { this.children = this.children.filter((c) => c !== child); child.parent = null; return child; }
  /** Take this node out of the document — what a confirm box does when it is cancelled or answered. */
  remove() { if (this.parent) { this.parent.removeChild(this); } return this; }
  get firstChild() { return this.children[0] || null; }
  get parentNode() { return this.parent; }
  /** Only the shape the modules write: a flat run of `<span class="…"></span>`. */
  set innerHTML(html) {
    this._html = String(html);
    this.children = [];
    for (const m of html.matchAll(/<(\w+)\s+class="([^"]*)"\s*>/g)) { this.appendChild(new El(m[1], { class: m[2] })); }
  }
  /** What was written, verbatim — the markdown a message rendered is asserted against this. */
  get innerHTML() { return this._html || ''; }
  get descendants() { return this.children.flatMap((c) => [c, ...c.descendants]); }
  querySelector(selector) { return this.descendants.find((el) => matches(el, selector)) || null; }
  querySelectorAll(selector) { return this.descendants.filter((el) => matches(el, selector)); }
}

/**
 * A page: a document tree, the framework runtime, the shared guard, and whichever component modules the
 * test names — loaded in the order `LiveBoot::html()` emits them.
 */
export function page({ elements = {}, tree = null, catalog = CATALOG, signals = SIGNALS, modules = [], withGuard = true, bus = false } = {}) {
  const documentEl = tree || new El('html');
  const byId = { ...elements };
  const listeners = {};
  const warnings = [];
  const assigned = [];
  const storage = {};
  let reloads = 0;

  // 🚨 THE CATALOG RIDES IN THE SIGNALS SEED, under `desktop.i18n` — the one source both hosts write.
  // It used to have a tag of its own that only the page and the panel's Agent region emitted, so a
  // screen SECTION got no client copy and every `tr()` there rendered its key
  // (greenhouse decisions/0277). The harness seeds it the way the servers do, or these tests would
  // pass on a shape nothing serves.
  const seedEl = new El('script', { id: 'milpa-live-signals' });
  seedEl.textContent = JSON.stringify({ 'desktop.i18n': catalog, ...signals });
  byId['milpa-live-signals'] = seedEl;

  const sandbox = {
    console: { warn: (m) => warnings.push(m), log() {}, error() {} },
    location: {
      pathname: '/desktop',
      search: '',
      // ABSOLUTE, like every browser's. It was '/desktop', a relative string no `location.href` ever
      // holds, and a module doing `new URL(location.href)` — the honest way to keep a host's other
      // query params — throws on it. A harness that is easier than the browser hides exactly the code
      // the browser would run (greenhouse decisions/0273).
      href: 'http://localhost/desktop',
      assign: (url) => assigned.push(url),
      reload: () => { reloads += 1; },
    },
    localStorage: {
      getItem: (k) => (k in storage ? storage[k] : null),
      setItem: (k, v) => { storage[k] = String(v); },
      removeItem: (k) => { delete storage[k]; },
    },
    // Keep page timers live through assertions, then dismiss any pending copy and save indicators.
    setTimeout(fn, ms) {
      const timer = setTimeout(fn, ms);
      after(() => clearTimeout(timer));
      return timer;
    },
    // `URL` and `URLSearchParams` are globals in every browser, and a module that keeps a host's other
    // query params needs them. Their absence here made the harness easier than the browser, which
    // hides exactly the code the browser would run (greenhouse decisions/0273).
    URL,
    URLSearchParams,
    clearTimeout,
    JSON,
    Promise,
    Error,
    encodeURIComponent,
    document: {
      documentElement: documentEl,
      addEventListener(type, fn) { (listeners[type] ||= []).push(fn); },
      getElementById: (id) => byId[id] || documentEl.querySelector('#' + id) || null,
      querySelector: (selector) => documentEl.querySelector(selector),
      querySelectorAll: (selector) => documentEl.querySelectorAll(selector),
      createElement: (tag) => new El(tag),
    },
  };
  sandbox.window = sandbox;
  vm.createContext(sandbox);

  // The bus is the page's own inline runtime, which the browser runs BEFORE any deferred module — so a
  // module that subscribes at load (the conversation, the turn) finds it, exactly as it will in a browser.
  if (bus) { sandbox.MilpaShell = busStub(); }

  const load = (file) => vm.runInContext(readFileSync(file, 'utf8'), sandbox, { filename: file });
  load(LOCAL_RUNTIME);
  if (withGuard) { load(moduleFile('desktop-guard')); }
  modules.forEach((component) => load(moduleFile(component)));

  // Start Alpine the documented way: the stub appears, then `alpine:init` fires and the runtime hands it
  // the store, the computed signals and every registered factory in registration order.
  const registered = {};
  const stores = {};
  sandbox.Alpine = {
    data(name, factory) { registered[name] = factory; },
    store(name, value) { if (value !== undefined) { stores[name] = value; } return stores[name]; },
    effect() {},
  };
  (listeners['alpine:init'] || []).forEach((fn) => fn());

  /** A component instance as Alpine would build it: the factory's object, with `$store` and `$root`. */
  const mount = (name, config, rootEl = documentEl) => {
    const instance = registered[name](config);
    instance.$store = { milpa: sandbox.MilpaLive.signals() };
    instance.$root = rootEl;
    if (typeof instance.init === 'function') { instance.init(); }

    return instance;
  };

  return {
    sandbox,
    document: sandbox.document,
    documentEl,
    byId,
    listeners,
    warnings,
    assigned,
    storage,
    registered,
    mount,
    load,
    reloads: () => reloads,
    /** The shell bus this page was built with, when it was asked for one. */
    bus: () => sandbox.MilpaShell,
    /** Read a shared signal (one argument) or set it (two) — the runtime's own API, as a page would. */
    signal: (key, ...value) => (value.length === 0 ? sandbox.MilpaLive.signal(key) : sandbox.MilpaLive.signal(key, value[0])),
    desktop: () => sandbox.MilpaLive.desktop,
  };
}

/**
 * A fetch Response as the modules read one: `ok`, `status`, and the body both ways — `text()` for the
 * guard (which must survive a door answering HTML) and `json()` for a caller that knows it asked an op.
 */
export function response(status, body = {}) {
  return {
    ok: status >= 200 && status < 300,
    status,
    text: () => Promise.resolve(JSON.stringify(body)),
    json: () => Promise.resolve(body),
  };
}

/** Install a `fetch` that answers with `responses` in order and records every call. */
export function stubFetch(p, responses) {
  const calls = [];
  const queue = [...responses];
  p.sandbox.fetch = (url, init) => {
    calls.push({ url, init });
    const next = queue.shift();

    return next instanceof Error ? Promise.reject(next) : Promise.resolve(next);
  };

  return calls;
}

/** Let the promise chains the modules build settle before asserting. */
export const settle = () => new Promise((resolve) => setTimeout(resolve, 5));
