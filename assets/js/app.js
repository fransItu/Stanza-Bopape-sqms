if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register((document.querySelector('link[rel=manifest]')?.href || '').replace('manifest.json','service-worker.js')).catch(()=>{}));
}
