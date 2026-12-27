/*!
 * desktop-composer — the Desktop's composer bar, as a client module (greenhouse decisions/0211, phase C2).
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 * @license Apache-2.0
 *
 * Declared by the composer's renderer through DeclaresClientAssets and emitted, once, by
 * `LiveBoot::html()`. It registers ONE Alpine factory, `desktopComposer`, which the bar binds with
 * `x-data="desktopComposer"`, and it owns everything inside that bar:
 *
 *   - the FIELD. It is a milpa/live component (`milpaField`), so setting its text is an INTERACTION with
 *     the component's own data — `reset('')` to clear, `change(text)` to fill a command in — never the
 *     synthetic `input` event that announced a keystroke nobody typed (greenhouse decisions/0211, A3).
 *     The element's value is mirrored in the same tick so a reader that runs before Alpine's next flush
 *     sees the new text.
 *   - `composer.draft` — is there anything to send. The send button BINDS its `disabled` to it together
 *     with `session.working`; nothing pokes the property.
 *   - the draft's token count, live and quiet in the footer (a client estimate at ~4 chars/token: there is
 *     no tokenizer in a browser; the REAL usage is the context figure).
 *   - `send()`, which is the only place that decides what a line IS: a house command (the commands module
 *     runs it), a mistyped command (told), or a prompt (the turn runs it).
 *   - the MODE, whole: the chip's menu, the `composer.mode` / `composer.mode.label` signal pair every turn
 *     reads, and the partial settings post that persists it server-side. `/mode` goes through the same
 *     `applyMode()`, and a save the door REFUSES rolls both signals back — so the chip and the setting can
 *     never disagree, whichever door the bar is being used through.
 *
 * What it does NOT own: the floating panels are the `composer.panel` signal, set by the chips' own
 * bindings and cleared here when the writer types (phase B4); the completion popup is the commands
 * module's, which is handed this field once, at init, instead of reaching for it.
 */
(function () {
  'use strict';

  var live = window.MilpaLive;
  if (!live || typeof live.register !== 'function') {
    if (window.console && console.warn) { console.warn('[desktop-composer] the milpa/live runtime must load first'); }

    return;
  }
  if (live.registered('desktopComposer')) {
    if (window.console && console.warn) { console.warn('[desktop-composer] loaded twice; ignoring the second copy'); }

    return;
  }

  /** The permission modes the chip offers — the values a turn carries (greenhouse decisions/0202). */
  var MODES = ['ask', 'acknowledge', 'auto'];
  /** The mode a page falls back to: the one that ASKS. */
  var DEFAULT_MODE = 'ask';
  /** Roughly how many characters a token is worth — an estimate, and named as one. */
  var CHARS_PER_TOKEN = 4;

  function desk() { return live.desktop || null; }
  function tr(key) { var d = desk(); return d ? d.tr.apply(null, arguments) : key; }
  function conversation() { var d = desk(); return d ? (d.conversation || null) : null; }
  function commands() { var d = desk(); return d ? (d.commands || null) : null; }
  function turn() { var d = desk(); return d ? (d.turn || null) : null; }

  function signal(key, value) {
    if (typeof live.signal !== 'function') { return null; }

    return arguments.length > 1 ? live.signal(key, value) : live.signal(key);
  }

  /** The bar, as one component. `$root` is the bar itself, so every lookup below is of its own markup. */
  live.register('desktopComposer', function () {
    return {
      /** Whether the mode menu is open — local state, bound by the menu's `:hidden`. */
      menuOpen: false,
      modelMenuOpen: false,
      modelNotice: '',
      modelsLoaded: false,

      init: function () {
        var self = this;
        var field = this.field();
        if (field) {
          field.addEventListener('input', function () { self.typed(); });
          // Enter sends; Shift+Enter keeps the newline. An open command popup takes its keys first.
          field.addEventListener('keydown', function (event) { self.keydown(event); });
        }
        var c = commands();
        if (c && typeof c.bindField === 'function') { c.bindField(field); }
        // Click-away is ONE signal (greenhouse decisions/0211): the guard owns the document listener and
        // this bar consumes it, instead of hanging a second one for the menu.
        var d = desk();
        if (d && typeof d.onDismiss === 'function') { d.onDismiss(function () { self.menuOpen = false; self.modelMenuOpen = false; }); }
        this.refresh();
        if (live.desktop) { live.desktop.composer = self.api(); }
      },

      /** What the rest of the Desktop may ask of the composer — no other module reaches into this bar. */
      api: function () {
        var self = this;

        return {
          field: function () { return self.field(); },
          text: function () { return self.text(); },
          setText: function (text) { return self.setText(text); },
          focus: function () { var el = self.field(); if (el && typeof el.focus === 'function') { el.focus(); } },
          send: function () { return self.send(); },
          mode: function () { return self.mode(); },
          modes: function () { return MODES.slice(); },
          applyMode: function (key) { return self.applyMode(key); },
        };
      },

      /** The composer's text field — this bar's own, never the document's. */
      field: function () {
        var root = this.$root || document;

        return root.querySelector('textarea');
      },

      /** What the writer has typed. */
      text: function () {
        var field = this.field();

        return field ? String(field.value || '') : '';
      },

      /** Whether the turn is running — the send button's glyph and label bind to the same signal. */
      get working() {
        return this.$store.milpa['session.working'] === true;
      },

      /*
       * What the bar's markup says by NAME (greenhouse decisions/0675): Alpine's CSP build reads a name and evaluates
       * nothing. Each one still reads its signal inside the effect; what differs per element is in that element's `data-*`.
       */
      /** Send, or stop: the one button is whichever the turn needs. */
      sendOrStop: function () { return this.working ? this.stop() : this.send(); },
      get sendGlyph() { return this.working ? '■' : '↑'; },
      get sendLabel() { return this.working ? tr('composer.stop') : tr('composer.send'); },
      get sendDisabled() { return !this.working && !this.$store.milpa['composer.draft']; },
      get countersText() { return this.$store.milpa['session.counters']; },
      get usageText() { return this.$store.milpa['context.usage']; },
      get modeText() { return this.$store.milpa['composer.mode.label']; },
      get modelText() { return this.$store.milpa['agent.model.label']; },
      get menuClosed() { return !this.menuOpen; },
      get menuExpanded() { return this.menuOpen ? 'true' : 'false'; },
      get modelMenuClosed() { return !this.modelMenuOpen; },
      get modelMenuExpanded() { return this.modelMenuOpen ? 'true' : 'false'; },
      /** The transport is anything but live: updates arrive on a poll. */
      get degraded() { return this.$store.milpa['conn.state'] !== 'live'; },
      /** Whether some other panel, or none, is the open one. */
      panelHidden: function () { return this.$store.milpa['composer.panel'] !== this.$el.getAttribute('data-panel-for'); },
      /** The chip of a panel opens it, and closes it when it is the open one. */
      togglePanel: function () {
        var panel = this.$el.getAttribute('data-open-panel');
        this.$store.milpa['composer.panel'] = this.$store.milpa['composer.panel'] === panel ? '' : panel;
      },
      /** The mark on the menu's option in effect; `false` takes the attribute off the others. */
      modeCurrent: function () { return this.isMode(this.$el.getAttribute('data-mode')) ? 'true' : false; },
      pickMode: function () { this.pick(this.$el.getAttribute('data-mode')); },

      /**
       * Set the field's text THROUGH its component: `reset('')` clears value, dirty, touched and error;
       * `change(text)` fills. Measured as the least invasive of the three candidates (decisions/0211, A3).
       */
      setText: function (text) {
        var field = this.field();
        if (!field) { return; }
        var data = this.fieldData(field);
        if (data) {
          if (text === '') { data.reset(''); } else { data.change(text); }
        }
        field.value = text;
        this.refresh();
      },

      /** The field component's own Alpine data, when the framework's runtime is what rendered it. */
      fieldData: function (field) {
        if (!field || !window.Alpine || typeof window.Alpine.$data !== 'function' || typeof field.closest !== 'function') { return null; }
        var root = field.closest('[x-data]');
        if (!root) { return null; }
        try {
          var data = window.Alpine.$data(root);

          return (data && typeof data.reset === 'function' && typeof data.change === 'function') ? data : null;
        } catch (e) { return null; }
      },

      /** The writer typed: the floating panels close, the draft and the completion follow the text. */
      typed: function () {
        this.$store.milpa['composer.panel'] = '';
        this.refresh();
      },

      /** The draft signal, the token count and the completion popup, from whatever the field holds now. */
      refresh: function () {
        var text = this.text();
        signal('composer.draft', text.trim() !== '');
        var count = (this.$root || document).querySelector('#milpa-charcount');
        if (count) {
          var tokens = Math.ceil(text.length / CHARS_PER_TOKEN);
          count.textContent = text.length > 0 ? tr('composer.tokens', tokens) : '';
        }
        var c = commands();
        if (c && typeof c.refresh === 'function') { c.refresh(); }
      },

      /** Enter sends, unless the open completion popup owns the key. */
      keydown: function (event) {
        var c = commands();
        if (c && typeof c.handlesKey === 'function' && c.handlesKey(event)) { return; }
        if (event.key === 'Enter' && !event.shiftKey && !this.working) {
          event.preventDefault();
          this.send();
        }
      },

      /**
       * Send what is written: the user's message lands, the field clears, and the line is either a
       * command the house runs, a mistyped command that is told, or a prompt the turn carries.
       */
      send: function () {
        var text = this.text().trim();
        if (text === '') { return null; }
        var conv = conversation();
        if (conv) { conv.append('user', { text: text }); }
        this.setText('');
        var c = commands();
        if (c) { c.hide(); }
        var field = this.field();
        if (field && typeof field.focus === 'function') { field.focus(); }
        var command = c ? c.parse(text) : null;
        if (command) { return c.run(command); }
        if (c && c.isBareUnknown(text)) { return c.unknown(text); }
        var t = turn();

        return t ? t.run(text) : null;
      },

      /** Stop: the interrupt is signalled; honouring it is the agent runtime's (decisions/0254). */
      stop: function () {
        var t = turn();
        if (t) { t.stop(); }
      },

      /** The mode every turn carries — unset or unknown is the mode that asks. */
      mode: function () {
        var value = signal('composer.mode');

        return MODES.indexOf(value) !== -1 ? value : DEFAULT_MODE;
      },

      /** Whether `key` is the mode in effect — read INSIDE the effect, so aria-current stays reactive. */
      isMode: function (key) {
        return this.$store.milpa['composer.mode'] === key;
      },

      /** The chip's menu. The click is stopped so the guard's click-away does not close what just opened. */
      toggleMenu: function (event) {
        if (event && typeof event.stopPropagation === 'function') { event.stopPropagation(); }
        this.menuOpen = !this.menuOpen;
      },

      /** A choice from the menu. */
      pick: function (key) {
        this.menuOpen = false;
        this.applyMode(key);
      },

      /**
       * THE MODEL CHIP'S MENU — and it asks the provider ON OPEN, never on render.
       *
       * 🚨 THE TIMING IS THE DESIGN, MEASURED. Against a dead endpoint (TEST-NET 192.0.2.1) the probe
       * costs 5.0 s and `ask=false` costs 0.06 s. This chip is on every page of the workspace, so a
       * version that filled its list while painting would put five seconds on every load of a house
       * whose provider is down — the exact cost greenhouse decisions/0266 took out of five surfaces,
       * put back one layer down (greenhouse decisions/0281).
       *
       * What the chip PAINTS is the declared name, which is a config read: no network, always known.
       *
       * Asked ONCE per page: `modelsLoaded` is the memo. A person reopening the menu is not asking the
       * provider again, and someone who changed the endpoint reloads — the field that changes it lives
       * on another screen.
       */
      toggleModelMenu: function (event) {
        if (event && typeof event.stopPropagation === 'function') { event.stopPropagation(); }
        this.modelMenuOpen = !this.modelMenuOpen;
        if (!this.modelMenuOpen || this.modelsLoaded) { return null; }
        var d = desk();
        if (!d) { return Promise.reject(new Error('desktop-guard not loaded')); }
        var self = this;
        this.modelNotice = d.tr('composer.model.asking');

        return d.models().then(function (report) {
          var models = (report && report.models) || [];
          self.modelsLoaded = true;
          self.sayWhatTheProviderAnswered(report);
          if (!report || report.reached !== true) { self.modelNotice = d.tr('composer.model.unreachable'); return; }
          if (models.length === 0) { self.modelNotice = d.tr('composer.model.none'); return; }
          self.modelNotice = '';
          self.fillModels(models);
        }).catch(function (err) {
          // The door answered (a refusal, or a 501 naming what the app lacks): say its sentence. Only a call that
          // never came back is «the endpoint did not answer» — the endpoint was not even asked.
          self.modelNotice = (err && err.status) ? d.reason(err) : d.tr('composer.model.unreachable');
        });
      },

      /**
       * THE CHIP'S LABEL LEARNS WHAT THE PROVIDER ANSWERED — the two facts nothing was asking.
       *
       * 🚨 `ComposerBar::modelLabel()` HAS THREE ANSWERS AND ONLY ONE WAS REACHABLE. It says the name
       * alone, or «%s · not answering», or «%s · this provider does not serve it» — and both callers
       * hand it a CONFIG read (`DesktopData::model()`), which never carries `reached` or
       * `serves_declared`, because painting must not probe (greenhouse decisions/0266, decisions/0281).
       * So two sentences existed in two locales and no caller could ever produce them.
       *
       * They were not dead, they were UNASKED. The probe that answers them is the one this chip makes
       * when a person opens the menu, and it returns all three fields — so the label says the truth it
       * just learned, and only then (greenhouse decisions/0286).
       *
       * The DECLARED name is what these sentences are about, so a workspace with no model declared
       * keeps its "no model declared" label: there is no name for the provider to fail to serve.
       */
      sayWhatTheProviderAnswered: function (report) {
        var d = desk();
        var name = String(signal('agent.model') || '');
        if (!d || name === '') { return; }

        if (!report || report.reached !== true) {
          signal('agent.model.label', d.tr('model.unreachable', name));

          return;
        }
        if (report.serves_declared === false) {
          signal('agent.model.label', d.tr('model.not_served', name));

          return;
        }
        signal('agent.model.label', name);
      },

      /**
       * Put one button per model in the menu, and mark the one in effect.
       *
       * 🚨 BUILT AS DOM WITH A DELEGATED CLICK, NOT AS `x-data` PER ITEM. Alpine double-initialises a
       * dynamic `x-data`, which is why this package's dynamic surfaces are CSS-and-delegation
       * throughout (greenhouse decisions/0191). The container carries the handler; the buttons carry
       * only their name.
       */
      fillModels: function (models) {
        var menu = document.getElementById('milpa-model-menu');
        if (!menu) { return; }
        var current = String(signal('agent.model') || '');
        menu.innerHTML = '';
        for (var i = 0; i < models.length; i += 1) {
          var option = document.createElement('button');
          option.type = 'button';
          option.setAttribute('role', 'menuitem');
          option.setAttribute('data-model', models[i]);
          option.className = 'milpa-mode-opt mui-btn mui-btn--ghost mui-btn--sm mui-btn--full';
          if (models[i] === current) { option.setAttribute('aria-current', 'true'); }
          option.textContent = models[i];
          menu.appendChild(option);
        }
      },

      /** A click anywhere in the model menu: the delegated half of {@see fillModels}. */
      modelMenuClick: function (event) {
        var target = event && event.target && typeof event.target.closest === 'function'
          ? event.target.closest('[data-model]')
          : null;
        if (!target) { return null; }

        return this.pickModel(String(target.getAttribute('data-model') || ''));
      },

      /**
       * SWITCH THE MODEL — a governed write, optimistic, rolled back on a refusal.
       *
       * The same discipline and the same reason as {@see applyMode}: the chip answers the click at once,
       * and a door that REFUSES puts the label back, because a chip reading one model over a server that
       * still says another is the UI lying about what the app talks to.
       *
       * The write is the GUARD's `config.set` — one implementation, shared with the Settings screen,
       * because two copies of the confirm gate's two-step is how one of them forgets to carry the token
       * back (greenhouse decisions/0281).
       */
      pickModel: function (name) {
        if (name === '') { return null; }
        var d = desk();
        if (!d) { return Promise.reject(new Error('desktop-guard not loaded')); }
        this.modelMenuOpen = false;
        var was = { name: signal('agent.model'), label: signal('agent.model.label') };
        signal('agent.model', name);
        signal('agent.model.label', name);

        return d.config.set('agent.model', name).then(function () {
          d.notice('system', d.tr('composer.model.switched', name));
        }).catch(function (err) {
          signal('agent.model', was.name);
          signal('agent.model.label', was.label);
          d.failed(err, d.tr('composer.model.refused', (err && err.status) || 0));
        });
      },

      /**
       * The mode changes HERE and only here: both signals, then the partial settings post that persists
       * it. The turn reads the signal; nothing else writes it.
       *
       * OPTIMISTIC, AND ROLLED BACK. The chip answers the click at once — a mode menu that waited on a
       * round trip would feel broken — but a door that REFUSES the save puts both signals back. The mode
       * is not decoration: `composer.mode` is the value every turn carries to the agent (greenhouse
       * decisions/0202), so a chip left reading «Continue automatically» over a server that still says
       * «ask» would be the UI lying about how much the agent may do. That is reachable the moment these
       * surfaces are used through a door that is not the Desktop's own — the admin panel composing this
       * bar while the Desktop stands behind a gate the reader did not pass (decisions/0211, slice 3) —
       * and the guard already says so out loud; this keeps the chip honest with it.
       */
      applyMode: function (key) {
        if (MODES.indexOf(key) === -1) { return null; }
        var d = desk();
        if (!d) { return Promise.reject(new Error('desktop-guard not loaded')); }
        var was = { mode: this.mode(), label: signal('composer.mode.label') };
        var rollback = function () { signal('composer.mode', was.mode); signal('composer.mode.label', was.label); };
        signal('composer.mode', key);
        signal('composer.mode.label', this.modeLabel(key));

        return fetch('/workspace/settings', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ mode: key }),
        }).then(d.guarded).catch(function (err) { rollback(); d.failed(err, tr('guard.unreachable')); });
      },

      /** What the chip says for a mode — the label the server rendered on the menu's option. */
      modeLabel: function (key) {
        var option = (this.$root || document).querySelector('.milpa-mode-opt[data-mode="' + key + '"]');

        return option ? (option.getAttribute('data-label') || key) : key;
      },
    };
  });
})();
