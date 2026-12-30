'use strict';
const filters = new URLSearchParams(location.search);
const form = document.querySelector('form');
const field = form.elements.naslov;
const city = form.elements.grad;
const clean = value => value.trim().replace(/\s+/gu,' ');
const term = clean(filters.get('naslov') || '');
const place = filters.get('grad') || '';
field.value = term;
city.value = place;
const number = filters.get('strana') ?? '1';
const index = Number(number);
const list = document.querySelector('.cards');
const all = [...list.querySelectorAll('article')];
const nav = document.querySelector('.pages');
const count = document.querySelector('h2 b');
const show = all.filter(card =>
  (!place || card.dataset.city === place) &&
  clean(card.querySelector('h3').textContent).toLowerCase().includes(term.toLowerCase()));
const pages = Math.ceil(show.length / 10);
list.replaceChildren();
count.textContent = String(show.length);
function message(text) {
  const p = document.createElement('p');
  p.textContent = text;
  list.append(p);
}
if ([...term].length > 100 || city.value !== place || !/^[1-9]\d{0,3}$/.test(number)
    || index > 1000 || [...filters.keys()].some(key => !['naslov','grad','strana'].includes(key)
      || filters.getAll(key).length !== 1)) {
  count.textContent = '—';
  message('Proverite filtere i broj strane.');
} else if (index > Math.max(1,pages)) {
  message('Ova strana ne postoji.');
} else if (!show.length) {
  message('Nema oglasa za ovaj izbor.');
} else {
  list.append(...show.slice((index-1)*10,index*10));
  if (pages > 1) {
    for (const delta of [-1,0,1]) {
      const n = index + delta;
      if (n < 1 || n > pages) continue;
      const el = document.createElement(delta ? 'a' : 'span');
      if (delta) {
        const query = new URLSearchParams({naslov:term,grad:place,strana:String(n)});
        el.href = 'poslovi.html?' + query;
      } else el.setAttribute('aria-current','page');
      el.textContent = delta ? (delta < 0 ? 'Prethodna' : 'Sledeća') : index+' / '+pages;
      nav.append(el);
    }
  }
}
