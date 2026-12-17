(function(){
  const key='sbchc-theme';
  function apply(theme){
    document.documentElement.dataset.theme=theme;
    const btn=document.querySelector('[data-theme-toggle]');
    if(btn){
      const dark=theme==='dark';
      btn.setAttribute('aria-pressed',dark?'true':'false');
      btn.innerHTML=dark?'☀️ <span>Light mode</span>':'🌙 <span>Dark mode</span>';
      btn.title=dark?'Switch to light mode':'Switch to dark mode';
    }
  }
  let saved=localStorage.getItem(key);
  if(!saved) saved=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';
  apply(saved);
  document.addEventListener('click',function(e){
    const btn=e.target.closest('[data-theme-toggle]');
    if(!btn)return;
    const next=document.documentElement.dataset.theme==='dark'?'light':'dark';
    localStorage.setItem(key,next); apply(next);
  });
  window.addEventListener('storage',e=>{if(e.key===key&&e.newValue)apply(e.newValue)});
})();