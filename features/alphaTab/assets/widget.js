(function () {
  function pauseOthers(current) {
    if (window.__atwActive && window.__atwActive !== current && window.__atwActive._atwApi) {
      try { window.__atwActive._atwApi.pause(); } catch (e) {}
    }
    window.__atwActive = current;
  }

  function sonivox() {
    return "https://cdn.jsdelivr.net/npm/@coderline/alphatab@1.10.0/dist/soundfont/default.sf3";
  }

  function initImageWidget(wrap) {
    const link = wrap.querySelector('.atw-link');
    const notation = wrap.querySelector('.atw-notation');
    const preview = wrap.querySelector('.atw-preview');
    const playBtn = wrap.querySelector('.atw-play');
    if (!link || !notation || !playBtn) return;

    function activate() {
      if (wrap.dataset.state === 'ready' || wrap.dataset.state === 'loading') {
        if (wrap._atwApi) {
          const playing = wrap._atwApi.playerState === alphaTab.synth.PlayerState.Playing;
          if (!playing) pauseOthers(wrap);
          wrap._atwApi.playPause();
        }
        return;
      }
      wrap.dataset.state = 'loading';
      playBtn.classList.add('is-loading');
      pauseOthers(wrap);
      // render offscreen while loading, then swap preview -> notation (no gap, no duplication)
      notation.style.display = 'block';
      notation.style.visibility = 'hidden';
      notation.style.position = 'absolute';
      notation.style.left = '-9999px';
      notation.style.width = (wrap.offsetWidth || 600) + 'px';
      const api = new alphaTab.AlphaTabApi(notation, {
        tex: true,
        engine: 'svg',
        core: { enableLazyLoading: false },
        scale: 0.9,
        padding: [0, 0, 0, 0],
        display: { justifyLastSystem: true },
        player: {
          enablePlayer: true,
          soundFont: sonivox(),
          scrollMode: 'off'
        }
      });
      wrap._atwApi = api;
      api.scoreLoaded.on((score) => {
        if (score.tracks.length > 1) {
          const nonDrums = score.tracks.filter(t => !/drum/i.test(t.name || '') && !(t.playbackInfo && t.playbackInfo.isPercussion));
          api.renderTracks(nonDrums.length > 0 ? nonDrums : [score.tracks[0]]);
        }
      });
      api.playerReady.on(() => {
        wrap.dataset.state = 'ready';
        playBtn.classList.remove('is-loading');
        playBtn.classList.add('is-ready');
        if (window.__atwActive === wrap) api.play();
      });
      api.renderFinished.on(() => {
        if (preview) preview.style.display = 'none';
        link.style.display = 'none';
        notation.style.position = '';
        notation.style.left = '';
        notation.style.width = '';
        notation.style.visibility = 'visible';
      });
      api.playerStateChanged.on(() => {
        const playing = api.playerState === alphaTab.synth.PlayerState.Playing;
        wrap.classList.toggle('is-playing', playing);
      });
    }

    link.addEventListener('click', function (e) { e.preventDefault(); activate(); });
    playBtn.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); activate(); });
    wrap.addEventListener('click', function (e) {
      if (e.target.closest('.atw-link') || e.target.closest('.atw-play')) return;
      if (wrap.dataset.state === 'ready') { e.preventDefault(); activate(); }
    });
  }

  function initLiveWidget(wrap) {
    const link = wrap.querySelector('.atw-link');
    const element = wrap.querySelector('.atw-notation');
    const playBtn = wrap.querySelector('.atw-play');
    const attr = wrap.nextElementSibling;
    if (!element || !playBtn) return;

    const originalTex = element.textContent;
    let settings = {};
    try { settings = JSON.parse(wrap.dataset.settings || '{}'); } catch (e) {}
    settings = normalizeSettings(settings);
    const api = new alphaTab.AlphaTabApi(element, settings);
    api.postRenderFinished.on(() => {
      element.style.visibility = 'visible';
      if (attr && attr.classList.contains('atw-attr')) attr.style.display = 'block';
    });

    let playerApi = null;
    function activate() {
      if (playerApi) {
        const playing = playerApi.playerState === alphaTab.synth.PlayerState.Playing;
        if (!playing) pauseOthers(wrap);
        playerApi.playPause();
        return;
      }
      if (wrap.dataset.state === 'loading') return;
      wrap.dataset.state = 'loading';
      playBtn.classList.add('is-loading');
      pauseOthers(wrap);

      // render player offscreen, then swap (avoid collapse/flash)
      const fresh = document.createElement('div');
      fresh.className = 'atw-notation';
      fresh.id = element.id;
      fresh.style.display = 'block';
      fresh.style.visibility = 'hidden';
      fresh.style.position = 'absolute';
      fresh.style.left = '-9999px';
      fresh.style.width = (wrap.offsetWidth || 600) + 'px';
      element.insertAdjacentElement('afterend', fresh);

      const pSettings = Object.assign({}, settings);
      pSettings.player = Object.assign({}, pSettings.player || {}, {
        enablePlayer: true,
        soundFont: sonivox(),
        scrollMode: 'off'
      });
      const pApi = new alphaTab.AlphaTabApi(fresh, pSettings);
      playerApi = pApi;
      wrap._atwApi = pApi;
      pApi.scoreLoaded.on((score) => {
        if (score.tracks.length > 1) {
          const nonDrums = score.tracks.filter(t => !/drum/i.test(t.name || '') && !(t.playbackInfo && t.playbackInfo.isPercussion));
          pApi.renderTracks(nonDrums.length > 0 ? nonDrums : [score.tracks[0]]);
        }
      });
      pApi.tex(originalTex);
      pApi.playerReady.on(() => {
        wrap.dataset.state = 'ready';
        playBtn.classList.remove('is-loading');
        playBtn.classList.add('is-ready');
        if (window.__atwActive === wrap) pApi.play();
      });
      pApi.playerStateChanged.on(() => {
        const playing = pApi.playerState === alphaTab.synth.PlayerState.Playing;
        wrap.classList.toggle('is-playing', playing);
      });
      pApi.renderFinished.on(() => {
        element.remove();
        fresh.style.position = '';
        fresh.style.left = '';
        fresh.style.width = '';
        fresh.style.visibility = 'visible';
      });
    }

    if (link) link.addEventListener('click', function (e) { e.preventDefault(); activate(); });
    playBtn.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); activate(); });
  }

  function normalizeSettings(settings) {
    const elements = settings && settings.notation && settings.notation.elements;
    if (elements && !(elements instanceof Map) && typeof elements === 'object' && !Array.isArray(elements)) {
      const map = new Map();
      Object.keys(elements).forEach(function (k) { map.set(Number(k), elements[k]); });
      settings.notation.elements = map;
    }
    return settings;
  }

  function initPlainWidget(wrap) {
    const element = wrap.querySelector('.atw-notation');
    const attr = wrap.nextElementSibling;
    if (!element) return;
    let settings = {};
    try { settings = JSON.parse(wrap.dataset.settings || '{}'); } catch (e) {}
    settings = normalizeSettings(settings);
    const api = new alphaTab.AlphaTabApi(element, settings);
    api.postRenderFinished.on(() => {
      element.style.visibility = 'visible';
      if (attr && attr.classList.contains('atw-attr')) attr.style.display = 'block';
    });
  }

  function init() {
    document.querySelectorAll('.atw[data-atw="image"]').forEach(initImageWidget);
    document.querySelectorAll('.atw[data-atw="live"]').forEach(initLiveWidget);
    document.querySelectorAll('.atw[data-atw="plain"]').forEach(initPlainWidget);
  }

  function pauseWrap(wrap) {
    if (wrap && wrap._atwApi) {
      try { wrap._atwApi.pause(); } catch (e) {}
    }
  }

  function pauseAll() {
    document.querySelectorAll('.atw[data-atw]').forEach(pauseWrap);
  }

  window.addEventListener('pagehide', pauseAll);
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) pauseAll();
  });
  document.addEventListener('up:fragment:destroyed', function (e) {
    var fragment = e.target;
    if (!fragment || !fragment.querySelectorAll) return;
    if (fragment.classList && fragment.classList.contains('atw')) pauseWrap(fragment);
    fragment.querySelectorAll('.atw[data-atw]').forEach(pauseWrap);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
