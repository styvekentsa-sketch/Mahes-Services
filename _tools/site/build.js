/**
 * Builds the public pages from the shared header / footer and each page body.
 *   node _tools/site/build.js            (from public_html)
 * The <head> of each page (title, description, canonical, JSON-LD, icons) is
 * kept from the current file; only the styles are switched to site.css.
 */
const fs = require('fs');
const path = require('path');
const ROOT_DIR = path.resolve(__dirname, '..', '..');
const T = (f) => fs.readFileSync(path.join(__dirname, f), 'utf8');

const FORM = ['assets/vendor/php-email-form/validate.js'];
const PAGES = [
  { file: 'index.html', body: 'index', active: 'home' },
  { file: 'about.html', body: 'about', active: 'about' },
  { file: 'services/index.html', body: 'services-index', active: 'services' },
  { file: 'services/professional-cleaning.html', body: 'cleaning', active: 'services' },
  { file: 'services/logistics.html', body: 'logistics', active: 'services' },
  { file: 'reviews.html', body: 'reviews', active: 'reviews', js: FORM },
  { file: 'careers.html', body: 'careers', active: 'careers', js: FORM },
  { file: 'contact.html', body: 'contact', active: 'contact', js: FORM },
  { file: 'booking.html', body: 'booking', js: FORM },
  { file: 'booking-success.html', body: 'success' },
  { file: 'privacy.html', body: 'privacy' },
  { file: 'cookies.html', body: 'cookies' },
  { file: 'terms.html', body: 'terms' },
  { file: '404.html', body: '404', root: '/' },
  { file: 'tracking-courier.php', body: 'tracking' },
];
const header = T('header.html');
const footer = T('footer.html');
const v = Date.now().toString(36);

/** Builds the pages given (default: all of PAGES). A page may give its body as html instead of a file. */
function build(pages, only = []) {
for (const p of pages) {
  if (only.length && !only.includes(p.file)) continue;
  const file = path.join(ROOT_DIR, p.file);
  const root = p.root || (p.file.includes('/') ? '../' : '');
  const old = fs.readFileSync(file, 'utf8');
  let head = old.slice(0, old.indexOf('</head>'));
  // Old styles out, new ones in
  head = head
    .replace(/\s*<link[^>]+fonts\.googleapis[^>]*>/g, '')
    .replace(/\s*<link[^>]+fonts\.gstatic[^>]*>/g, '')
    .replace(/\s*<link[^>]+(bootstrap|aos|main\.css|bootstrap-icons|site\.css|inter-latin)[^>]*>/g, '')
    .replace(/\s*<style>[\s\S]*?<\/style>/g, '');
  head += `  <link rel="preload" href="${root}assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>\n`
        + `  <link href="${root}assets/css/site.css?v=${v}" rel="stylesheet">\n`;
  const act = (k) => (p.active === k ? ' class="is-active" aria-current="page"' : '');
  const h = header
    .replace(/\{\{ROOT\}\}/g, root || './')
    .replace('{{ACTIVE_SERVICES}}', p.active === 'services' ? ' is-active' : '')
    .replace('{{ACTIVE_ABOUT}}', act('about')).replace('{{ACTIVE_REVIEWS}}', act('reviews'))
    .replace('{{ACTIVE_CAREERS}}', act('careers')).replace('{{ACTIVE_CONTACT}}', act('contact'));
  const f = footer.replace(/\{\{ROOT\}\}/g, root || './');
  let body = (p.html !== undefined ? p.html : T(`pages/${p.body}.body.html`)).replace('{{CTA}}', T('cta.html')).replace(/\{\{ROOT\}\}/g, root || './');
  const scriptFile = path.join(__dirname, 'pages', `${p.body || '-'}.script.html`);
  const extra = fs.existsSync(scriptFile) ? fs.readFileSync(scriptFile, 'utf8') : '';
  const html = `${head}</head>\n<body>\n${h}\n${body}\n${f}\n`
    + (p.js || []).map((j) => `<script src="${root}${j}"></script>\n`).join('')
    + `<script src="${root}assets/js/i18n.js?v=${v}"></script>\n<script src="${root}assets/js/site.js?v=${v}"></script>\n`
    + `<script>document.querySelectorAll('[data-year]').forEach(function(e){e.textContent=new Date().getFullYear();});</script>\n`
    + extra + '</body>\n</html>\n';
  fs.writeFileSync(file, html);
  console.log('built', p.file);
}
}

module.exports = { build, PAGES, ROOT_DIR };
if (require.main === module) build(PAGES, process.argv.slice(2));
