/**
 * MAZOOQ Tea — Shared PWA Download Progress & Native Install Helper
 */
(function () {
  window.__mzDeferredPwaPrompt = null;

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

  window.mzStartPwaInstall = async function (opts) {
    const modal = document.getElementById(opts.modalId);
    const progWrap = document.getElementById(opts.progressWrapId);
    const progBar = document.getElementById(opts.progressBarId);
    const progPct = document.getElementById(opts.progressPctId);
    const progStatus = document.getElementById(opts.progressStatusId);
    const fallbackWrap = document.getElementById(opts.fallbackWrapId);
    const iosSteps = document.getElementById(opts.iosStepsId);
    const androidSteps = document.getElementById(opts.androidStepsId);
    const installBtn = document.getElementById(opts.installBtnId);

    if (!modal || !progWrap || !progBar || !progPct || !progStatus) return;

    // Reset UI to downloading state
    fallbackWrap.style.display = 'none';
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
      await new Promise((r) => setTimeout(r, 220));

      if ('caches' in window && assets.length > 0) {
        const cache = await caches.open(opts.cacheName || 'mazooq-pwa-v1');
        let done = 0;
        for (const url of assets) {
          try {
            await cache.add(url);
          } catch (e) {}
          done++;
          const pct = Math.min(90, 15 + Math.round((done / assets.length) * 75));
          setProgress(pct, 'Downloading app resources (' + pct + '%)...');
          await new Promise((r) => setTimeout(r, 160));
        }
      } else {
        for (const pct of [38, 65, 88]) {
          setProgress(pct, 'Downloading app resources (' + pct + '%)...');
          await new Promise((r) => setTimeout(r, 180));
        }
      }

      setProgress(100, 'Download complete (100%) — Launching installer...');
      await new Promise((r) => setTimeout(r, 320));
    } catch (err) {
      setProgress(100, 'Ready to install');
    }

    if (window.__mzDeferredPwaPrompt) {
      try {
        window.__mzDeferredPwaPrompt.prompt();
        const choice = await window.__mzDeferredPwaPrompt.userChoice;
        window.__mzDeferredPwaPrompt = null;
        modal.classList.remove('open');
        if (choice && choice.outcome === 'accepted') {
          if (typeof opts.onInstalled === 'function') opts.onInstalled();
          if (installBtn) installBtn.style.display = 'none';
        }
        return;
      } catch (e) {}
    }

    // Fallback instructions if browser didn't provide native prompt
    progWrap.style.display = 'none';
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
    if (iosSteps) iosSteps.style.display = isIos ? 'block' : 'none';
    if (androidSteps) androidSteps.style.display = isIos ? 'none' : 'block';
    fallbackWrap.style.display = 'block';
  };
})();
