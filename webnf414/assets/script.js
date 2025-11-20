
(function(){
  const burger = document.getElementById('burger');
  const panel = document.getElementById('mobileMenu');
  if(burger && panel){
    function close(){ panel.classList.remove('open'); burger.setAttribute('aria-expanded','false'); }
    function open(){ panel.classList.add('open'); burger.setAttribute('aria-expanded','true'); }
    burger.addEventListener('click', ()=> { panel.classList.contains('open') ? close() : open(); });
    document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') close(); });
    panel.querySelectorAll('a').forEach(a=>a.addEventListener('click', close));
  }
  // activate link for current file
  const links = Array.from(document.querySelectorAll('.navlinks a'));
  const current = location.pathname.split('/').pop() || 'index.html';
  links.forEach(l => {
    const href = l.getAttribute('href');
    if(href === current) l.classList.add('active');
  });
  // reveal on scroll
  const reveals = document.querySelectorAll('.reveal');
  const io = new IntersectionObserver(entries => {
    entries.forEach(e => { if(e.isIntersecting){ e.target.classList.add('in'); io.unobserve(e.target); } });
  }, {threshold: 0.08});
  reveals.forEach(el => io.observe(el));

  // scrollspy for on‑page anchors (index only)
  const isIndex = current === '' || current === 'index.html';
  if(isIndex){
    const anchorLinks = Array.from(document.querySelectorAll('.navlinks a')).filter(a => a.getAttribute('href').startsWith('#'));
    const targets = anchorLinks.map(a => document.querySelector(a.getAttribute('href'))).filter(Boolean);
    if(anchorLinks.length && targets.length){
      const spy = new IntersectionObserver(entries => {
        entries.forEach(ent => {
          const id = '#' + ent.target.id;
          anchorLinks.forEach(l => l.classList.toggle('active', l.getAttribute('href') === id));
        });
      }, {rootMargin: "-45% 0px -50% 0px"});
      targets.forEach(t => spy.observe(t));
    }
  }
})();