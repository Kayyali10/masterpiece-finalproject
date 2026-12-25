/* WildGuard Phase 08.14 offline development plugin. No website/API/database access. */
(function (scope) {
  'use strict';
  const NS = 'wildguard0814';
  const FILE = 'd2b3CCAb0lmxm3AUcF4yBL';
  const VERSION = '1.0.0';
  const walk = (node, visit) => { visit(node); if (node.type !== 'INSTANCE') for (const c of node.children || []) walk(c, visit); };
  const sourceWalk = (node, visit) => { visit(node); for (const c of node.children || []) sourceWalk(c, visit); };
  const finite = (v, fallback = 0) => Number.isFinite(v) ? v : fallback;
  const clamp = (v, a, b) => Math.min(b, Math.max(a, finite(v)));
  const tag = (n, k) => n.getSharedPluginData(NS, k);
  const put = (n, k, v) => n.setSharedPluginData(NS, k, String(v));
  const stateOf = n => n.control?.disabled ? 'Disabled' : n.control?.invalid ? 'Error' :
    n.control?.checked || n.attrs?.['aria-selected'] === 'true' || n.attrs?.['aria-pressed'] === 'true' ? 'Selected' : 'Default';
  const familyOf = n => /Outfit/i.test(n.font?.family || '') ? 'Outfit' : 'Cairo';
  const weightOf = n => finite(n.font?.weight, 400);
  function pattern(n, s) {
    return [n.component, s.width < 600 ? 'Mobile' : s.width < 1000 ? 'Tablet' : 'Desktop', s.locale, s.theme, stateOf(n)].join('/');
  }
  // Strict structural/visual match. Content may differ, but geometry, styling and controls may not.
  function shape(n, origin = n) {
    return JSON.stringify({
      tag: n.tag, x: Math.round((n.x - origin.x) * 2) / 2,
      y: Math.round((n.y - origin.y) * 2) / 2, w: Math.round(n.w * 2) / 2, h: Math.round(n.h * 2) / 2,
      style: n.style, font: n.font, svg: n.svg, state: stateOf(n),
      children: (n.children || []).map(c => shape(c, origin))
    });
  }
  function samples(data) {
    const out = new Map();
    for (const s of data.screens) sourceWalk(s.tree, n => {
      if (n.component && n.component !== 'Icon') {
        const k = pattern(n, s);
        if (!out.has(k)) out.set(k, { key: k, source: n, screen: s, shape: shape(n) });
      }
    });
    return [...out.values()];
  }
  class Engine {
    constructor(figma, data, hooks = {}) {
      this.f = figma; this.data = data; this.hooks = hooks; this.index = new Map();
      this.cancelled = false; this.tick = 0; this.runCount = 0; this.assets = new Map();
      this.fonts = new Map(); this.definitions = new Map(); this.plan = null;
      this.patternSamples = samples(data);
      this.report = {
        version: VERSION, fileKey: FILE, sourceCommit: data.sourceCommit,
        preparedOnly: false, created: [], reused: [], adopted: [], issues: [], phases: {},
        limitations: [...data.limitations], verification: 'Runtime structural checks only; visual review required.'
      };
    }
    issue(kind, key, message) {
      if (!this.report.issues.some(i => i.kind === kind && i.key === key && i.message === message)) this.report.issues.push({ kind, key, message });
    }
    async boundary(message) {
      if (this.cancelled) throw Error('PAUSED: progress retained; run the same batch again to resume.');
      if (++this.tick % 35 === 0) { this.hooks.progress?.(message, this.report); await new Promise(r => setTimeout(r, 0)); }
    }
    async inspect(url) {
      if (this.data.version !== 1 || this.data.fileKey !== FILE || !Array.isArray(this.data.screens)) throw Error('Invalid source bundle');
      // fileKey is unavailable to ordinary development plugins. Do not enable private APIs.
      if (this.f.fileKey && this.f.fileKey !== FILE) throw Error('Wrong Figma file. No changes made.');
      const provided = /^https:\/\/www\.figma\.com\/(?:design|file)\/([^/?#]+)/.exec((url || '').trim());
      if (!this.f.fileKey && provided?.[1] !== FILE) throw Error('Paste the exact target file URL from the address bar before inspection.');
      const pages = Object.values(this.data.pages).map(id => this.f.root.children.find(p => p.id === id));
      if (pages.some(p => !p || p.type !== 'PAGE')) throw Error('Original pages are missing; refusing to create replacements.');
      const collections = await this.f.variables.getLocalVariableCollectionsAsync();
      for (const expected of this.data.collections) if (!collections.some(c => c.id === expected.id && c.name === expected.name))
        throw Error('File fingerprint mismatch: missing original collection ' + expected.name);
      const styles = await this.f.getLocalTextStylesAsync();
      for (const name of ['Cairo/Body', 'Outfit/Body']) {
        const expected = this.data.styles.find(s => s.name === name);
        if (!expected || !styles.some(s => s.id === expected.id && s.name === name && !s.remote))
          throw Error('File fingerprint mismatch: original local text style ' + name + ' is missing.');
      }
      this.styles = styles;
      this.variables = await this.f.variables.getLocalVariablesAsync();
      this.index.clear();
      for (const page of pages) {
        if (page.loadAsync) await page.loadAsync();
        walk(page, n => {
          const key = tag(n, 'key');
          if (!key) return;
          if (this.index.has(key)) throw Error('Duplicate managed key: ' + key + '. Resolve manually; nothing is deleted.');
          this.index.set(key, n);
        });
      }
      const available = await this.f.listAvailableFontsAsync();
      const required = new Map();
      for (const screen of this.data.screens) sourceWalk(screen.tree, n => {
        if (n.text || n.control) required.set(familyOf(n) + '/' + weightOf(n), [familyOf(n), weightOf(n)]);
      });
      required.set('Cairo/400', ['Cairo', 400]); required.set('Outfit/400', ['Outfit', 400]);
      const weightNames = {
        100: ['Thin'], 200: ['ExtraLight', 'Extra Light'], 300: ['Light'],
        400: ['Regular'], 500: ['Medium'], 600: ['SemiBold', 'Semi Bold'], 700: ['Bold'],
        800: ['ExtraBold', 'Extra Bold'], 900: ['Black', 'Heavy']
      };
      for (const [key, [family, weight]] of required) {
        const names = weightNames[Math.round(weight / 100) * 100] || ['Regular'];
        const match = available.find(f => f.fontName.family === family && names.includes(f.fontName.style));
        if (!match) throw Error('Required font unavailable: ' + key + '. Install/enable the original font, then inspect again.');
        this.fonts.set(key, match.fontName);
      }
      for (const font of this.fonts.values()) await this.f.loadFontAsync(font);
      this.adopted = new Map();
      for (const ref of this.data.knownReferences) {
        if (!ref.id) { this.issue('blocked-reference', ref.key, 'An earlier capture was queued without a verified node ID. Import is blocked to avoid duplication.'); continue; }
        const n = await this.f.getNodeByIdAsync(ref.id);
        if (!n) { this.issue('blocked-reference', ref.key, 'Recorded reference is missing; resolve its identity before importing this screen.'); continue; }
        let page = n; while (page.parent && page.type !== 'PAGE') page = page.parent;
        if (n.type !== 'FRAME' || page.id !== this.data.pages.screens || Math.abs(n.width - ref.width) > 2) {
          this.issue('blocked-reference', ref.key, 'Recorded reference type/page/width differs. Preserved for manual review.'); continue;
        }
        this.adopted.set(ref.key, n);
      }
      const ambiguousProfiles = ['Edit Profile', 'Account Settings', 'Change Password'];
      for (const s of this.data.screens) if (ambiguousProfiles.includes(s.name) && this.adopted.has(s.key))
        this.issue('visual-review', s.key, 'Existing profile reference may show a different tab; retained without replacement.');
      const defs = this.patternSamples;
      const unmanagedComponents = [];
      for (const page of pages) walk(page, n => {
        if ((n.type === 'COMPONENT' || n.type === 'COMPONENT_SET') && !tag(n, 'key')) unmanagedComponents.push({ id: n.id, name: n.name });
      });
      this.unmanagedComponents = unmanagedComponents;
      if (unmanagedComponents.length) this.issue('component-review', 'library', 'Unmanaged components exist. Library creation is blocked until their ownership/mapping is reviewed.');
      this.plan = {
        fileKey: FILE, identity: this.f.fileKey ? 'Native fileKey + original asset fingerprint' :
          'User-pasted URL + original local style IDs and collection IDs (fileKey unavailable)',
        screens: this.data.screens.length, existingReferences: this.adopted.size,
        componentPatterns: defs.length, wireframes: this.data.screens.filter(s => s.kind !== 'responsive').length,
        managedNodes: this.index.size, collections: collections.length, textStyles: styles.length,
        unmanagedComponents,
        blockedReferences: this.report.issues.filter(i => i.kind === 'blocked-reference').length,
        note: 'Inspect creates no nodes and never edits variables, styles, or existing reference frames.'
      };
      this.report.identity = this.plan.identity;
      return this.plan;
    }
    page(which) { const p = this.f.root.children.find(p => p.id === this.data.pages[which]); if (!p) throw Error('Missing page'); return p; }
    owned(key, type) {
      const n = this.index.get(key);
      if (!n) return null;
      if (n.type !== type) throw Error('Managed type conflict: ' + key);
      return n;
    }
    register(n, key, kind) {
      put(n, 'key', key); put(n, 'kind', kind); put(n, 'version', VERSION); put(n, 'status', 'building');
      this.index.set(key, n); this.report.created.push({ key, id: n.id, type: n.type });
      return n;
    }
    ensure(parent, key, type, name, factory) {
      let n = this.owned(key, type);
      if (n) { if (n.parent !== parent) throw Error('Managed parent conflict: ' + key); return n; }
      if ((parent.children || []).some(c => c.name === name && !tag(c, 'key'))) throw Error('Unmanaged name conflict: ' + name + '. Preserved.');
      n = factory(); this.register(n, key, type); parent.appendChild(n); n.name = name;
      return n;
    }
    complete(n) { put(n, 'status', 'complete'); }
    place(n, parent, gap = 160) {
      const others = (parent.children || []).filter(c => c !== n);
      if (parent.type === 'SECTION') {
        const last = others[others.length - 1];
        n.x = last ? last.x + last.width + gap : 80; n.y = last ? last.y : 80;
        if (n.x + n.width > 12000) { n.x = 80; n.y = Math.max(80, ...others.map(c => c.y + c.height)) + gap; }
        return;
      }
      n.x = others.length ? Math.max(...others.map(c => finite(c.x) + finite(c.width))) + gap : 200;
      n.y = others.length ? Math.min(...others.map(c => finite(c.y))) : 200;
    }
    section(which, key, name) {
      const parent = this.page(which), existed = this.index.has(key);
      const n = this.ensure(parent, key, 'SECTION', name, () => this.f.createSection());
      if (!existed) { n.resizeWithoutConstraints(2400, 1000); this.place(n, parent, 240); this.complete(n); }
      return n;
    }
    grow(section) {
      const nodes = section.children || [];
      if (nodes.length) section.resizeWithoutConstraints(Math.max(500, ...nodes.map(n => n.x + n.width + 100)),
        Math.max(500, ...nodes.map(n => n.y + n.height + 100)));
    }
    solid(rgba, screen, purpose, wire = false) {
      if (!rgba) return null;
      let rgb = rgba.slice(0, 3), opacity = rgba[3] === undefined ? 1 : rgba[3];
      if (wire) { const y = rgb[0] * .2126 + rgb[1] * .7152 + rgb[2] * .0722; rgb = [y, y, y]; }
      let paint = { type: 'SOLID', color: { r: clamp(rgb[0], 0, 1), g: clamp(rgb[1], 0, 1), b: clamp(rgb[2], 0, 1) }, opacity };
      if (!wire) {
        const hex = '#' + rgb.map(v => Math.round(v * 255).toString(16).padStart(2, '0')).join('').toUpperCase();
        const theme = screen.theme === 'dark' ? 'Dark' : 'Light';
        const choices = this.data.semanticMapping.filter(m => m.hex === hex && m.theme === theme);
        const m = choices.find(m => purpose === 'text' ? m.name.startsWith('text/') : purpose === 'stroke' ? m.name.startsWith('border/') : m.name.startsWith('bg/')) || choices[0];
        const variable = m && this.variables.find(v => v.id === m.id);
        if (variable && this.f.variables.setBoundVariableForPaint) paint = this.f.variables.setBoundVariableForPaint(paint, 'color', variable);
      }
      return paint;
    }
    gradient(css, screen, wire) {
      if (!/^linear-gradient\(/.test(css || '')) return null;
      const match = [...css.matchAll(/rgba?\(([^)]+)\)\s*([\d.]+%)?/g)];
      if (match.length < 2) return null;
      const stops = match.map((m, i) => {
        const c = m[1].split(',').map(Number); const p = this.solid([c[0] / 255, c[1] / 255, c[2] / 255, c[3] ?? 1], screen, 'bg', wire);
        return { position: m[2] ? parseFloat(m[2]) / 100 : i / (match.length - 1), color: { ...p.color, a: p.opacity } };
      });
      const deg = /linear-gradient\(([-\d.]+)deg/.exec(css), a = (deg ? Number(deg[1]) : 180) * Math.PI / 180;
      return { type: 'GRADIENT_LINEAR', gradientStops: stops, gradientTransform: [[Math.cos(a), Math.sin(a), .5 - .5 * (Math.cos(a) + Math.sin(a))], [-Math.sin(a), Math.cos(a), .5 + .5 * (Math.sin(a) - Math.cos(a))]] };
    }
    async image(url) {
      const hash = this.data.assets[url];
      if (!hash) throw Error('No bundled image for ' + url);
      if (!this.assets.has(hash)) this.assets.set(hash, Promise.resolve(this.hooks.image(hash)).then(bytes => this.f.createImage(bytes).hash).catch(e => { this.assets.delete(hash); throw e; }));
      return this.assets.get(hash);
    }
    async visual(n, src, screen, wire) {
      const st = src.style || {}, fills = [];
      const bg = this.solid(st.bg, screen, 'bg', wire); if (bg) fills.push(bg);
      const image = src.image || src.backgroundURL;
      if (image && !wire && this.data.assets[image]) fills.push({ type: 'IMAGE', imageHash: await this.image(image), scaleMode: src.fit === 'contain' ? 'FIT' : 'FILL' });
      else if (image && !wire) { fills.push(this.solid([.84, .84, .84, 1], screen, 'bg', true)); this.issue('missing-image', screen.key, 'Original source image is unavailable; neutral placeholder retained: ' + image); }
      else if (image && wire) fills.push(this.solid([.84, .84, .84, 1], screen, 'bg', true));
      const gradient = this.gradient(st.bgImage, screen, wire); if (gradient) fills.push(gradient);
      if ('fills' in n) n.fills = fills;
      if ('strokes' in n) { const stroke = st.border > 0 && this.solid(st.stroke, screen, 'stroke', wire); n.strokes = stroke ? [stroke] : []; if (stroke) n.strokeWeight = st.border; }
      if ('cornerRadius' in n && typeof n.cornerRadius !== 'symbol') n.cornerRadius = clamp(st.radius || 0, 0, Math.min(src.w, src.h) / 2);
      if ('opacity' in n) n.opacity = clamp(st.opacity ?? 1, 0, 1);
      if ('clipsContent' in n) n.clipsContent = ['hidden', 'clip'].includes(st.overflow);
    }
    async text(n, src, screen, wire) {
      const family = familyOf(src), weight = weightOf(src), font = this.fonts.get(family + '/' + weight);
      if (!font) throw Error('Font was not preflighted: ' + family + '/' + weight);
      const style = this.styles.find(s => s.name === family + '/Body');
      if (style && n.setTextStyleIdAsync) await n.setTextStyleIdAsync(style.id);
      n.fontName = font; n.fontSize = finite(src.font?.size, 16);
      n.lineHeight = { unit: 'PIXELS', value: finite(src.font?.line, n.fontSize * 1.5) };
      n.characters = String(src.text ?? src.control?.value ?? src.control?.placeholder ?? '');
      const align = src.font?.align || 'start', rtl = src.style?.direction === 'rtl';
      n.textAlignHorizontal = align === 'center' ? 'CENTER' : align === 'right' || align === 'end' && !rtl || align === 'start' && rtl ? 'RIGHT' : 'LEFT';
      n.textAutoResize = 'HEIGHT'; n.resize(Math.max(1, finite(src.w, 100)), Math.max(1, finite(src.h, 20)));
      n.fills = [this.solid(src.style?.fg || [.15, .2, .18, 1], screen, 'text', wire)];
    }
    auto(n, src) {
      if (!['flex', 'inline-flex'].includes(src.style?.display) || !n.children?.length) return;
      const vertical = src.style.flex === 'column';
      const children = (src.children || []).filter(c => !['absolute', 'fixed'].includes(c.style?.position));
      if (!children.length || children.some(c => c.x < src.x - 1 || c.y < src.y - 1 || c.x + c.w > src.x + src.w + 1 || c.y + c.h > src.y + src.h + 1)) return;
      const ordered = [...children].sort((a, b) => vertical ? a.y - b.y : a.x - b.x);
      const gaps = ordered.slice(1).map((c, i) => vertical ? c.y - ordered[i].y - ordered[i].h : c.x - ordered[i].x - ordered[i].w);
      if (gaps.some(v => v < -1 || Math.abs(v - (gaps[0] || 0)) > 1)) return;
      const center = ordered.map(c => vertical ? c.x + c.w / 2 : c.y + c.h / 2);
      if (center.some(v => Math.abs(v - center[0]) > 1)) return;
      const bySource = new Map(n.children.map(c => [tag(c, 'source'), c]));
      if (ordered.some(c => !bySource.has(c.key))) return;
      n.layoutMode = vertical ? 'VERTICAL' : 'HORIZONTAL'; n.primaryAxisSizingMode = 'FIXED'; n.counterAxisSizingMode = 'FIXED';
      n.primaryAxisAlignItems = 'MIN'; n.counterAxisAlignItems = 'CENTER'; n.itemSpacing = Math.max(0, gaps[0] || 0);
      n.paddingLeft = Math.max(0, Math.min(...ordered.map(c => c.x)) - src.x);
      n.paddingRight = Math.max(0, src.x + src.w - Math.max(...ordered.map(c => c.x + c.w)));
      n.paddingTop = Math.max(0, Math.min(...ordered.map(c => c.y)) - src.y);
      n.paddingBottom = Math.max(0, src.y + src.h - Math.max(...ordered.map(c => c.y + c.h)));
      ordered.forEach((s, i) => n.insertChild(i, bySource.get(s.key)));
      for (const c of n.children) if (!ordered.some(s => s.key === tag(c, 'source'))) c.layoutPositioning = 'ABSOLUTE';
    }
    async render(src, parent, screen, prefix, wire = false, allowInstances = true, origin = null) {
      await this.boundary(screen.key);
      const key = prefix + '/' + src.key;
      const candidate = !wire && allowInstances && src.component && this.definitions.get(pattern(src, screen));
      if (candidate && candidate.shape === shape(src)) return this.instance(src, parent, screen, key, candidate, origin);
      const type = src.text !== undefined ? 'TEXT' : src.svg ? 'FRAME' : 'FRAME';
      let n = this.index.get(key);
      if (n) {
        if (n.parent !== parent || n.type !== type) throw Error('Source parent/type conflict: ' + key);
        if (tag(n, 'status') === 'complete') return n;
      } else {
        const factory = src.text !== undefined ? () => this.f.createText() : src.svg ? () => this.f.createNodeFromSvg(src.svg) : () => this.f.createFrame();
        n = this.ensure(parent, key, type, src.component || src.name || src.tag, factory);
        put(n, 'source', src.key);
      }
      if (n.resize) n.resize(Math.max(1, finite(src.w, 1)), Math.max(1, finite(src.h, 1)));
      n.x = finite(src.x) - (origin?.x ?? 0); n.y = finite(src.y) - (origin?.y ?? 0);
      // Coordinates are passed explicitly; no custom properties are written on Figma nodes.
      if (src.text !== undefined) await this.text(n, src, screen, wire);
      else if (src.svg) {
        if (wire) walk(n, c => {
          if ('fills' in c) c.fills = (c.fills || []).map(p => p.type === 'SOLID' ? { ...p, color: { r: .3, g: .3, b: .3 } } : p);
          if ('strokes' in c) c.strokes = (c.strokes || []).map(p => p.type === 'SOLID' ? { ...p, color: { r: .3, g: .3, b: .3 } } : p);
        });
      } else {
        await this.visual(n, src, screen, wire);
        for (const child of src.children || []) await this.render(child, n, screen, prefix, wire, allowInstances, { x: src.x, y: src.y });
        if (src.control && !src.children?.length && (src.control.value || src.control.placeholder)) {
          const value = {
            ...src, key: src.key + '-value', text: src.control.value || src.control.placeholder,
            x: src.x + 12, y: src.y + Math.max(0, (src.h - 24) / 2), w: Math.max(1, src.w - 24), h: 24,
            font: { family: screen.locale === 'en' ? 'Outfit' : 'Cairo', size: 14, weight: 400, line: 24, align: 'start' }, children: []
          };
          await this.render(value, n, screen, prefix, wire, false, { x: src.x, y: src.y });
        }
        this.auto(n, src);
      }
      if ('constraints' in n) n.constraints = { horizontal: 'MIN', vertical: 'MIN' };
      this.complete(n); return n;
    }
    async instance(src, parent, screen, key, definition, origin) {
      let n = this.owned(key, 'INSTANCE');
      if (n) { if (n.parent !== parent) throw Error('Instance parent conflict'); if (tag(n, 'status') === 'complete') return n; }
      else { n = this.ensure(parent, key, 'INSTANCE', src.component, () => definition.node.createInstance()); put(n, 'source', src.key); }
      // Map current nodes to the sample by structural path, not DOM IDs shared across screens.
      const sync = async (target, current, original) => {
        if (current.text !== undefined) await this.text(target, current, screen, false);
        else if (!current.svg) {
          await this.visual(target, current, screen, false);
          for (let i = 0; i < (current.children || []).length; i++) {
            const child = target.children?.find(c => tag(c, 'source') === original.children?.[i]?.key);
            if (!child) throw Error('Component content conflict: ' + key);
            await sync(child, current.children[i], original.children[i]);
          }
          if (current.control && !current.children?.length) {
            const value = target.children?.find(c => tag(c, 'source') === original.key + '-value');
            if (value) await this.text(value, { ...current, text: current.control.value || current.control.placeholder || '', w: Math.max(1, current.w - 24), h: 24,
              font: { family: screen.locale === 'en' ? 'Outfit' : 'Cairo', size: 14, weight: 400, line: 24, align: 'start' } }, screen, false);
          }
        }
      };
      await sync(n, src, definition.source);
      n.x = src.x - (origin?.x || 0); n.y = src.y - (origin?.y || 0); n.resize(Math.max(1, src.w), Math.max(1, src.h));
      this.complete(n); return n;
    }
    async components(limit) {
      if (this.unmanagedComponents?.length) throw Error('Existing unmanaged components need review; no duplicate library will be created.');
      const section = this.section('foundations', 'section/library', 'WG — Component Library / Resume');
      let done = 0;
      for (const sample of this.patternSamples) {
        const key = 'component/' + sample.key;
        let n = this.owned(key, 'COMPONENT');
        if (n && tag(n, 'status') === 'complete') { this.definitions.set(sample.key, { ...sample, node: n }); continue; }
        if (done >= limit) break;
        if (!n) { n = this.ensure(section, key, 'COMPONENT', sample.key, () => this.f.createComponent()); n.resize(Math.max(1, sample.source.w), Math.max(1, sample.source.h)); this.place(n, section, 80); }
        await this.visual(n, sample.source, sample.screen, false);
        for (const child of sample.source.children || []) await this.render(child, n, sample.screen, key, false, false, { x: sample.source.x, y: sample.source.y });
        this.auto(n, sample.source);
        n.description = 'Source: ' + sample.screen.key + ' / ' + sample.source.key + '. Actual captured state; no invented hover/loading variants.';
        const textNodes = []; walk(n, c => { if (c.type === 'TEXT') textNodes.push(c); });
        if (textNodes.length === 1 && !Object.keys(n.componentPropertyDefinitions || {}).length) {
          const p = n.addComponentProperty('Label', 'TEXT', textNodes[0].characters);
          textNodes[0].componentPropertyReferences = { ...textNodes[0].componentPropertyReferences, characters: p };
        }
        put(n, 'pattern', sample.key); this.complete(n); this.definitions.set(sample.key, { ...sample, node: n }); done++; this.grow(section);
      }
      const all = this.patternSamples; this.report.phases.components = { complete: all.every(s => tag(this.index.get('component/' + s.key) || { getSharedPluginData: () => '' }, 'status') === 'complete'), completed: this.definitions.size, total: all.length };
      if (this.report.phases.components.complete) this.variants(section, all);
      return done;
    }
    variants(section, all) {
      for (const role of new Set(all.map(s => s.source.component))) {
        const group = all.filter(s => s.source.component === role), key = 'component-set/' + role;
        if (group.length < 2 || this.index.has(key)) continue;
        if (section.children.some(n => n.name === 'WG / ' + role && !tag(n, 'key'))) throw Error('Unmanaged component-set conflict: ' + role);
        const nodes = group.map(s => this.index.get('component/' + s.key));
        if (nodes.some(n => !n || n.parent !== section)) throw Error('Component-set parent conflict: ' + role);
        group.forEach((s, i) => {
          const [, viewport, language, theme, state] = s.key.split('/');
          nodes[i].name = `Viewport=${viewport}, Language=${language.toUpperCase()}, Theme=${theme}, State=${state}`;
        });
        const set = this.f.combineAsVariants(nodes, section);
        this.register(set, key, 'COMPONENT_SET'); set.name = 'WG / ' + role; this.place(set, section, 100); this.complete(set);
      }
      this.grow(section);
    }
    async label(parent, key, text, x, y, width = 1000, size = 20) {
      const n = this.ensure(parent, key, 'TEXT', text.slice(0, 60), () => this.f.createText());
      if (tag(n, 'status') === 'complete') return n;
      await this.text(n, { text, w: width, h: size * 2, font: { family: 'Outfit', size, weight: 400, line: size * 1.5 }, style: { fg: [.1, .2, .16, 1] } }, { theme: 'light' }, false);
      n.x = x; n.y = y; this.complete(n); return n;
    }
    async foundations() {
      const sec = this.section('foundations', 'section/foundations', 'WG — Existing Foundations / Documentation');
      const root = this.ensure(sec, 'board/foundations', 'FRAME', 'Existing tokens — read-only documentation', () => this.f.createFrame());
      if (tag(root, 'status') === 'complete') return;
      root.resize(1600, 600); root.fills = [{ type: 'SOLID', color: { r: .97, g: .97, b: .95 } }]; this.place(root, sec);
      await this.label(root, 'foundation/title', 'WildGuard — existing variables and text styles', 40, 30, 1400, 32);
      let y = 100;
      for (const mapping of this.data.semanticMapping.filter(m => m.hex)) {
        const key = 'foundation/token/' + mapping.id;
        const sw = this.ensure(root, key, 'FRAME', mapping.theme + ' / ' + mapping.name, () => this.f.createFrame());
        sw.resize(56, 36); sw.x = 40; sw.y = y;
        const h = mapping.hex.slice(1), c = [0, 2, 4].map(i => parseInt(h.slice(i, i + 2), 16) / 255);
        sw.fills = [this.solid([...c, 1], { theme: mapping.theme.toLowerCase() }, 'bg')];
        await this.label(root, key + '/label', mapping.theme + ' / ' + mapping.name + '  ' + mapping.hex, 115, y, 1380, 16); this.complete(sw); y += 48;
      }
      for (const style of this.styles) { await this.label(root, 'foundation/style/' + style.id, style.name + ' — existing style ' + style.id, 40, y, 1500, 16); y += 42; }
      await this.label(root, 'foundation/policy', 'Separate Light/Dark collections retained. No variables/styles created, renamed or reset.', 40, y, 1480, 20);
      root.resize(1600, y + 100); this.complete(root); this.grow(sec);
    }
    sourceKey(s) { return s.key; }
    async screens(kind, limit) {
      const wire = kind === 'wireframes';
      const section = this.section(wire ? 'documentation' : 'screens', 'section/' + kind, wire ? 'WG — Editable Wireframes' : 'WG — Native Screens / Resume');
      let done = 0;
      for (const screen of this.data.screens) {
        if (wire && screen.kind === 'responsive') continue;
        const key = (wire ? 'wireframe/' : 'screen/') + screen.key;
        if (!wire && this.data.knownReferences.some(r => r.key === screen.key)) {
          const old = this.adopted.get(screen.key);
          if (old && !this.report.adopted.some(x => x.key === screen.key)) this.report.adopted.push({ key: screen.key, id: old.id, status: 'existing native reference; unchanged; visual/component QA pending' });
          continue;
        }
        let frame = this.owned(key, 'FRAME');
        if (frame && tag(frame, 'status') === 'complete') continue;
        if (done >= limit) break;
        if (!frame) { frame = this.ensure(section, key, 'FRAME', (wire ? 'WF / ' : '') + screen.key, () => this.f.createFrame()); frame.resize(screen.width, screen.height); this.place(frame, section, 120); }
        const src = screen.tree, origin = { x: src.x, y: src.y };
        await this.visual(frame, src, screen, wire); frame.clipsContent = true; frame.overflowDirection = 'VERTICAL';
        for (const child of src.children || []) {
          const n = await this.render(child, frame, screen, key, wire, !wire, origin);
          if (['fixed', 'sticky'].includes(child.style?.position) && 'scrollBehavior' in n) n.scrollBehavior = 'FIXED';
        }
        frame.resize(screen.width, screen.height);
        put(frame, 'source', screen.key); put(frame, 'viewport', screen.width + 'x' + screen.height);
        this.complete(frame); done++; this.grow(section);
      }
      return done;
    }
    screenNode(name, width = 1440, locale = 'ar', theme = 'light') {
      const s = this.data.screens.find(s => s.name === name && s.width === width && s.locale === locale && s.theme === theme);
      return s && (this.index.get('screen/' + s.key) || this.adopted.get(s.key));
    }
    flowDefinitions() {
      return [
        ['Authentication', ['Home', 'Login', 'Registration', 'Profile Overview']],
        ['Wildlife discovery', ['Home', 'Encyclopedia', 'Scientific Article']],
        ['AI identification', ['Home', 'AI Identification', 'AI preview', 'AI processing', 'AI result']],
        ['Bite & Sting reporting', ['Reports Landing', 'Bite & Sting Report', 'Bite & Sting Step 2', 'Bite & Sting Step 3', 'Bite & Sting Step 4', 'My Reports', 'Bite Details']],
        ['Wildlife Sighting reporting', ['Reports Landing', 'Sighting Report', 'Sighting Step 2', 'Sighting Step 3', 'Sighting Step 4', 'My Reports', 'Sighting Details']],
        ['Product purchasing', ['Store Landing', 'Product Catalog', 'Product Details', 'Shopping Cart', 'Checkout', 'Payment Review', 'Payment Confirmed', 'My Orders']],
        ['Order tracking', ['My Orders', 'Order Details']],
        ['Personal account', ['Profile Overview', 'Edit Profile', 'Account Settings', 'Change Password']],
        ['Notifications', ['Profile Overview', 'Notifications', 'Notifications Empty']]
      ];
    }
    async flows() {
      const sec = this.section('documentation', 'section/flows', 'WG — User Flows / Editable Documentation');
      for (const [name, names] of this.flowDefinitions()) {
        const key = 'flow/' + name, frame = this.ensure(sec, key, 'FRAME', name, () => this.f.createFrame());
        if (tag(frame, 'status') === 'complete') continue;
        frame.resize(Math.max(900, names.length * 310), 220); this.place(frame, sec, 120); frame.fills = [{ type: 'SOLID', color: { r: .96, g: .98, b: .96 } }];
        await this.label(frame, key + '/title', name + ' — illustrative supported journey', 24, 20, frame.width - 40, 24);
        let x = 24;
        for (let i = 0; i < names.length; i++) {
          const dest = this.screenNode(names[i]);
          await this.label(frame, key + '/' + i, names[i] + (dest ? '' : ' [pending]'), x, 90, 250, 18);
          if (i < names.length - 1) await this.label(frame, key + '/arrow/' + i, '→', x + 254, 90, 40, 20);
          x += 310;
        }
        this.complete(frame); this.grow(sec);
      }
    }
    destination(s, source) {
      const a = source.attrs || {}, id = a.id || '', text = source.text || '';
      const same = (name) => this.screenNode(name, s.width, s.locale, s.theme) || this.screenNode(name, s.width);
      const byRoute = href => {
        if (!href || !href.startsWith('/') || href.startsWith('//')) return null;
        const path = href.split('?')[0].replace(/\/$/, '') || '/';
        const choices = this.data.screens.filter(x => x.kind === 'screen' && (x.route.split('?')[0].replace(/\/$/, '') || '/') === path);
        const t = choices.find(x => x.width === s.width && x.locale === s.locale && x.theme === s.theme) || choices.find(x => x.width === s.width);
        return t && (this.index.get('screen/' + t.key) || this.adopted.get(t.key));
      };
      if (a.href?.startsWith('/')) return byRoute(a.href);
      if (a['data-profile-tab']) return same({ personal: 'Edit Profile', settings: 'Account Settings', security: 'Change Password' }[a['data-profile-tab']]);
      if (/next/i.test(id) && /Sighting|Bite & Sting/.test(s.name)) {
        const group = /Sighting/.test(s.name) ? 'Sighting' : 'Bite & Sting', step = Number(/Step (\d)/.exec(s.name)?.[1] || 1);
        if (step < 4) return same(group + ' Step ' + (step + 1));
      }
      if (/prev|previous/i.test(id) && /Step [234]/.test(s.name)) {
        const group = /Sighting/.test(s.name) ? 'Sighting' : 'Bite & Sting', step = Number(/Step (\d)/.exec(s.name)[1]);
        return same(step === 2 ? group === 'Sighting' ? 'Sighting Report' : 'Bite & Sting Report' : group + ' Step ' + (step - 1));
      }
      return null;
    }
    async prototype() {
      let links = 0, pending = 0;
      for (const s of this.data.screens) {
        const root = this.index.get('screen/' + s.key);
        // Existing imports and their interactions are never edited.
        if (!root || tag(root, 'status') !== 'complete') continue;
        const nodes = new Map(); sourceWalk(s.tree, n => nodes.set(n.key, n));
        for (const a of s.actions || []) {
          const src = nodes.get(a.key), dest = src && this.destination(s, src);
          if (!dest || dest.id === root.id) { pending++; continue; }
          const key = 'hotspot/' + s.key + '/' + a.key;
          const hotspot = this.ensure(root, key, 'FRAME', 'Prototype / ' + (a.text || a['aria-label'] || a.key).slice(0, 70), () => this.f.createFrame());
          if (tag(hotspot, 'status') === 'complete') { links++; continue; }
          hotspot.resize(Math.max(1, src.w), Math.max(1, src.h)); hotspot.x = src.x - s.tree.x; hotspot.y = src.y - s.tree.y; hotspot.fills = [];
          await hotspot.setReactionsAsync([{ trigger: { type: 'ON_CLICK' }, actions: [{ type: 'NODE', destinationId: dest.id, navigation: 'NAVIGATE', transition: null, preserveScrollPosition: false }] }]);
          this.complete(hotspot); links++;
        }
      }
      const page = this.page('screens'), points = [...page.flowStartingPoints];
      for (const name of ['Home', 'Reports Landing', 'Store Landing', 'Profile Overview', 'AI Identification']) {
        const node = this.screenNode(name);
        if (node && !points.some(p => p.nodeId === node.id)) points.push({ nodeId: node.id, name: 'WildGuard / ' + name });
      }
      if (points.length !== page.flowStartingPoints.length) page.flowStartingPoints = points;
      this.report.phases.prototype = { links, unresolvedActions: pending, note: 'Only captured route/tab/step actions wired on plugin-owned screens. Other actions and preserved references need manual links.' };
    }
    async documentation() {
      const sec = this.section('documentation', 'section/qa', 'WG — Coverage, Motion & QA');
      const key = 'board/qa', f = this.ensure(sec, key, 'FRAME', 'Coverage and limitations — runtime report', () => this.f.createFrame());
      if (tag(f, 'status') === 'complete') return;
      f.resize(1800, 1100); this.place(f, sec); f.fills = [{ type: 'SOLID', color: { r: .97, g: .97, b: .95 } }];
      const lines = ['WildGuard — source coverage / review checklist',
        'Source commit: ' + this.data.sourceCommit + ' | Saved sources: ' + this.data.screens.length,
        'RTL: Cairo. LTR: Outfit. Existing semantic variables and text styles reused.',
        'Desktop 1440 / Mobile 390 / representative Tablet 768. Review 320 and 1920 manually.',
        'Components: actual captured states only. Uncaptured focus/hover/loading states are not invented.',
        'Auto Layout: simple measured stacks only. Complex/overlapping CSS remains editable positioned frames.',
        'Motion: video becomes original poster. Scroll reveal/fly-to-cart/browser effects need manual specifications.',
        'Prototype: static synthetic demonstration; no credentials, AI requests, payment or database calls.',
        'Existing native references retained as references; not certified final component-based screens.',
        'QA REQUIRED: compare images, font metrics, gradients, clipping, state tabs, overlays and real navigation.',
        ...this.data.limitations];
      for (let i = 0; i < lines.length; i++)await this.label(f, key + '/' + i, lines[i], 40, 35 + i * 65, 1700, i ? 20 : 32);
      this.complete(f); this.grow(sec);
    }
    inventory() {
      const list = [];
      const roots = new Set(this.data.screens.flatMap(s => ['screen/' + s.key, 'wireframe/' + s.key]));
      for (const s of this.patternSamples) roots.add('component/' + s.key);
      for (const [name] of this.flowDefinitions()) roots.add('flow/' + name);
      for (const [key, n] of this.index) if (roots.has(key) || key.startsWith('hotspot/')) list.push({ key, id: n.id, type: n.type, status: tag(n, 'status') });
      this.report.inventory = list;
      this.report.counts = {
        components: list.filter(n => n.type === 'COMPONENT' && n.status === 'complete').length,
        screens: list.filter(n => n.key.startsWith('screen/') && n.status === 'complete').length,
        wireframes: list.filter(n => n.key.startsWith('wireframe/') && n.status === 'complete').length,
        flows: list.filter(n => n.key.startsWith('flow/') && n.status === 'complete').length,
        interactions: list.filter(n => n.key.startsWith('hotspot/') && n.status === 'complete').length,
        componentSets: [...this.index.values()].filter(n => n.type === 'COMPONENT_SET').length,
        adoptedReferences: this.adopted?.size || 0
      };
      return this.report;
    }
    async run(options = {}) {
      if (!this.plan) throw Error('Inspect this document before running.');
      this.cancelled = false; this.runCount++;
      const limit = Math.max(1, Math.min(20, Math.floor(Number(options.batch) || 5)));
      try {
        if (options.foundations) await this.foundations();
        if (options.components) { await this.components(limit); if (!this.report.phases.components.complete) { this.report.next = 'components'; return this.inventory(); } }
        else for (const s of this.patternSamples) { const n = this.index.get('component/' + s.key); if (n && tag(n, 'status') === 'complete') this.definitions.set(s.key, { ...s, node: n }); }
        if (options.wireframes) {
          await this.screens('wireframes', limit);
          if (this.data.screens.some(s => s.kind !== 'responsive' && tag(this.index.get('wireframe/' + s.key) || { getSharedPluginData: () => '' }, 'status') !== 'complete')) { this.report.next = 'wireframes'; return this.inventory(); }
        }
        if (options.screens) {
          await this.screens('screens', limit);
          if (this.data.screens.some(s => !this.data.knownReferences.some(r => r.key === s.key) && tag(this.index.get('screen/' + s.key) || { getSharedPluginData: () => '' }, 'status') !== 'complete')) { this.report.next = 'screens'; return this.inventory(); }
        }
        if (options.flows) await this.flows();
        if (options.prototype) await this.prototype();
        if (options.documentation) await this.documentation();
        this.report.lastRun = 'Batch completed; inspect remaining inventory and run again to continue.';
        this.report.next = null;
      } catch (e) { this.report.next = null; this.report.lastRun = String(e.message || e); this.issue('execution', 'run-' + this.runCount, this.report.lastRun); }
      return this.inventory();
    }
  }
  if (typeof module !== 'undefined' && module.exports) module.exports = { Engine, samples, shape, FILE, NS };
  if (typeof figma !== 'undefined' && typeof __html__ !== 'undefined') {
    figma.showUI(__html__, { width: 570, height: 740, themeColors: true });
    let engine = null, busy = false, request = 0;
    const pending = new Map();
    const send = (type, data) => figma.ui.postMessage({ type, data });
    const image = hash => new Promise((resolve, reject) => {
      const id = ++request, timer = setTimeout(() => { pending.delete(id); reject(Error('Image decoding timed out: ' + hash)); }, 45000);
      pending.set(id, { resolve, reject, timer }); send('asset-request', { id, hash });
    });
    figma.ui.onmessage = async message => {
      if (message.type === 'asset-response') {
        const p = pending.get(message.id); if (!p) return; clearTimeout(p.timer); pending.delete(message.id);
        message.error ? p.reject(Error(message.error)) : p.resolve(new Uint8Array(message.bytes)); return;
      }
      if (message.type === 'pause') { if (engine) engine.cancelled = true; return; }
      if (busy) { send('error', 'An operation is running. Pause it before changing data.'); return; }
      busy = true;
      try {
        if (message.type === 'inspect') {
          engine = new Engine(figma, message.data, { image, progress: (text, report) => send('progress', { text, created: report.created.length }) });
          send('plan', await engine.inspect(message.url));
        } else if (message.type === 'run') {
          if (!engine) throw Error('Load data and inspect first.');
          const report = await engine.run(message.options); send('report', report);
          await figma.clientStorage.setAsync('wildguard0814-last-report', {
            fileKey: report.fileKey, sourceCommit: report.sourceCommit, counts: report.counts,
            inventory: report.inventory, lastRun: report.lastRun
          });
        } else if (message.type === 'export') send('report', engine ? engine.inventory() : { message: 'No document inspected.' });
      } catch (e) { send('error', String(e.message || e)); } finally { busy = false; send('idle', true); }
    };
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
