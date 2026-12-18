/**
 * MAZOOQ Tea — Shared PWA Download Progress & Native Install Helper
 */
(function () {
  window.__mzDeferredPwaPrompt = null;
  window.__mzActiveInstallOpts = null;

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    window.__mzDeferredPwaPrompt = e;
  });

  window.mzIsStandalonePwa = function () {
    return (
      window.matchMedia('(display-mode: standalone)').matches ||
      window.navigator.standalone === true
    );
  };

  window.mzConfirmNativeInstall = async function () {
    const opts = window.__mzActiveInstallOpts;
    if (!opts) return;
    const modal = document.getElementById(opts.modalId);
    const installBtn = document.getElementById(opts.installBtnId);
    const nativeBtnWrap = document.getElementById(opts.nativeBtnWrapId);
    const fallbackWrap = document.getElementById(opts.fallbackWrapId);

    if (window.__mzDeferredPwaPrompt) {
      try {
        // Called synchronously inside click handler so Chrome user-gesture is valid
        window.__mzDeferredPwaPrompt.prompt();
        const choice = await window.__mzDeferredPwaPrompt.userChoice;
        window.__mzDeferredPwaPrompt = null;
        if (modal) modal.classList.remove('open');
        if (choice && choice.outcome === 'accepted') {
          if (typeof opts.onInstalled === 'function') opts.onInstalled();
          if (installBtn) installBtn.style.display = 'none';
        }
        return;
      } catch (e) {}
    }

    if (nativeBtnWrap) nativeBtnWrap.style.display = 'none';
    if (fallbackWrap) fallbackWrap.style.display = 'block';
  };

  window.mzStartPwaInstall = async function (opts) {
    window.__mzActiveInstallOpts = opts;
    const modal = document.getElementById(opts.modalId);
    const progWrap = document.getElementById(opts.progressWrapId);
    const progBar = document.getElementById(opts.progressBarId);
    const progPct = document.getElementById(opts.progressPctId);
    const progStatus = document.getElementById(opts.progressStatusId);
    const nativeBtnWrap = document.getElementById(opts.nativeBtnWrapId);
    const fallbackWrap = document.getElementById(opts.fallbackWrapId);
    const iosSteps = document.getElementById(opts.iosStepsId);
    const androidSteps = document.getElementById(opts.androidStepsId);

    if (!modal || !progWrap || !progBar || !progPct || !progStatus) return;

    if (fallbackWrap) fallbackWrap.style.display = 'none';
    if (nativeBtnWrap) nativeBtnWrap.style.display = 'none';
    progWrap.style.display = 'block';
    progBar.style.width = '0%';
    progPct.textContent = '0%';
    progStatus.textContent = 'Connecting to ' + opts.appName + '...';
    modal.classList.add('open');

    const setProgress = (pct, label) => {
      progBar.style.width = pct + '%';
      progPct.textContent = pct + '%';
      if (label) progStatus.textContent = label;
    };

    const assets = opts.assets || [];
    try {
      setProgress(15, 'Preparing app package...');
      await new Promise((r) => setTimeout(r, 200));

      if ('caches' in window && assets.length > 0) {
        const cache = await caches.open(opts.cacheName || 'mazooq-pwa-v1');
        let done = 0;
        for (const url of assets) {
          try { await cache.add(url); } catch (e) {}
          done++;
          const pct = Math.min(92, 15 + Math.round((done / assets.length) * 77));
          setProgress(pct, 'Downloading app resources (' + pct + '%)...');
          await new Promise((r) => setTimeout(r, 150));
        }
      } else {
        for (const pct of [40, 68, 90]) {
          setProgress(pct, 'Downloading app resources (' + pct + '%)...');
          await new Promise((r) => setTimeout(r, 170));
        }
      }

      setProgress(100, 'Download complete (100%)!');
      await new Promise((r) => setTimeout(r, 240));
    } catch (err) {
      setProgress(100, 'Ready to install');
    }

    progWrap.style.display = 'none';

    if (window.__mzDeferredPwaPrompt && nativeBtnWrap) {
      nativeBtnWrap.style.display = 'block';
      return;
    }

    // Fallback instructions if browser didn't provide native prompt
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
    if (iosSteps) iosSteps.style.display = isIos ? 'block' : 'none';
    if (androidSteps) androidSteps.style.display = isIos ? 'none' : 'block';
    if (fallbackWrap) fallbackWrap.style.display = 'block';
  };
})();
