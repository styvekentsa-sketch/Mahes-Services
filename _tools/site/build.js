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

const PAGES = [
  { file: 'index.html', body: 'index', active: 'home' },
];

const header = T('header.html');
const footer = T('footer.html');
const v = Date.now().toString(36);

for (const p of PAGES) {
  const file = path.join(ROOT_DIR, p.file);
  const root = p.file.includes('/') ? '../' : '';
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
  let body = T(`pages/${p.body}.body.html`);
  const scriptFile = path.join(__dirname, 'pages', `${p.body}.script.html`);
  const extra = fs.existsSync(scriptFile) ? fs.readFileSync(scriptFile, 'utf8') : '';
  const html = `${head}</head>\n<body>\n${h}\n${body}\n${f}\n`
    + `<script src="${root}assets/js/i18n.js?v=${v}"></script>\n<script src="${root}assets/js/site.js?v=${v}"></script>\n`
    + `<script>document.querySelectorAll('[data-year]').forEach(function(e){e.textContent=new Date().getFullYear();});</script>\n`
    + extra + '</body>\n</html>\n';
  fs.writeFileSync(file, html);
  console.log('built', p.file);
}
