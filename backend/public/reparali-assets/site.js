'use strict';
(() => {
  const menu=document.getElementById('menu-toggle');
  const links=document.getElementById('nav-links');
  if(menu && links){
    menu.addEventListener('click',()=>{
      const open=links.classList.toggle('open');
      menu.setAttribute('aria-expanded', String(open));
      menu.textContent=open?'×':'☰';
    });
    links.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{
      links.classList.remove('open');menu.setAttribute('aria-expanded','false');menu.textContent='☰';
    }));
  }
  const els=[...document.querySelectorAll('.reveal')];
  if('IntersectionObserver' in window){
    const observer=new IntersectionObserver(entries=>entries.forEach(e=>{
      if(e.isIntersecting){e.target.classList.add('is-visible');observer.unobserve(e.target)}
    }),{threshold:.09});els.forEach(e=>observer.observe(e));
  }else els.forEach(e=>e.classList.add('is-visible'));
  // Les prestations sont filtrées uniquement en fonction du garage sélectionné.
  let installPrompt=null;
  const installButton=document.getElementById('install-pwa');
  window.addEventListener('beforeinstallprompt',event=>{
    event.preventDefault();installPrompt=event;
    if(installButton)installButton.textContent='⇩ Installer Réparali';
  });
  if(installButton)installButton.addEventListener('click',async()=>{
    if(installPrompt){await installPrompt.prompt();installPrompt=null;return}
    alert('Depuis votre navigateur : ouvrez le menu ⋮ et choisissez « Ajouter à l’écran d’accueil ». L’installation complète comme application Web nécessite HTTPS.');
  });
  if('serviceWorker' in navigator && window.isSecureContext){
    navigator.serviceWorker.register('/reparali-sw.js').catch(()=>{});
  }
  const select=document.getElementById('garage-select');
  const services=document.getElementById('service-select');
  function filterServices(){
    if(!select||!services)return;
    const garage=select.value;
    services.value='';
    [...services.options].forEach(option=>{
      if(!option.value){option.hidden=false;return}
      option.hidden=option.dataset.garage!==garage;
      option.disabled=option.hidden;
    });
  }
  if(select&&services){select.addEventListener('change',filterServices);filterServices()}
})();
