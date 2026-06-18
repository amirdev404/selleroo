// Selleroo shared JS
const observer = new IntersectionObserver(entries => {
  entries.forEach(e => { if(e.isIntersecting){ e.target.classList.add('visible'); observer.unobserve(e.target); } });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

const scrollBtn = document.getElementById('scrollTop');
if(scrollBtn){ window.addEventListener('scroll', ()=>{ scrollBtn.classList.toggle('show', window.scrollY>400); }); scrollBtn.addEventListener('click', ()=>window.scrollTo({top:0,behavior:'smooth'})); }

const navbar = document.getElementById('navbar');
if(navbar){ window.addEventListener('scroll', ()=>{ navbar.style.background = window.scrollY>50?'rgba(246,247,251,0.98)':'rgba(246,247,251,0.92)'; }); }

const hamburger = document.querySelector('.hamburger');
const mobileMenu = document.querySelector('.mobile-menu');
if(hamburger&&mobileMenu){ hamburger.addEventListener('click', ()=>{ mobileMenu.classList.toggle('open'); }); }

document.querySelectorAll('.faq-q').forEach(q => {
  const toggle = () => {
    const isOpen = q.classList.contains('open');
    document.querySelectorAll('.faq-q').forEach(x=>{ x.classList.remove('open'); x.setAttribute('aria-expanded','false'); x.nextElementSibling.classList.remove('open'); });
    if(!isOpen){ q.classList.add('open'); q.setAttribute('aria-expanded','true'); q.nextElementSibling.classList.add('open'); }
  };
  q.addEventListener('click', toggle);
  q.addEventListener('keydown', e=>{ if(e.key==='Enter'||e.key===' '){ e.preventDefault(); toggle(); } });
});
