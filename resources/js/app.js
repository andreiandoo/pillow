// Navigation toggle (defensiv + DOMContentLoaded)
document.addEventListener('DOMContentLoaded', function () {
  var nav = document.getElementById('primary-menu');
  var toggle = document.getElementById('primary-menu-toggle');

  if (!toggle || !nav) return; // pagina nu are meniul => ieșim liniștiți

  toggle.addEventListener('click', function (e) {
    e.preventDefault();
    nav.classList.toggle('hidden');
  });
});

document.querySelectorAll('.mobilemenu').forEach(btn => {
  btn.addEventListener('click', e => {
      btn.classList.toggle('active');
  });
});


// Reveal (fade-up) on intersect
const revealObserver = new IntersectionObserver((entries)=>{
  for (const entry of entries) {
    if (entry.isIntersecting) {
      entry.target.classList.remove('translate-y-6','opacity-0');
      entry.target.classList.add('translate-y-0','opacity-100');
      revealObserver.unobserve(entry.target);
    }
  }
}, {threshold: 0.14});
window.addEventListener('DOMContentLoaded', ()=>{
  const revealItem = document.querySelector('.reveal');
  const revealClasses = [
    'opacity-0',
    'translate-y-6',
    'transition',
    'duration-500',
    'ease-out',
    'will-change-transform',
  ];
  if (revealItem) revealItem.classList.add(...revealClasses);
  document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));
});