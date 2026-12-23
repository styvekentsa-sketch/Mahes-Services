/**
 * City pages (areas/<city>.html) and the "Areas we serve" page (areas/index.html).
 *   node _tools/site/areas.js            (from public_html)
 * Each page is written in English; every sentence is recorded with its French version in
 * assets/js/i18n-areas.js, which the EN / FR switch (assets/js/i18n.js) uses on these pages.
 * Also refreshes the city entries of sitemap.xml.
 */
const fs = require('fs');
const path = require('path');
const { build, ROOT_DIR } = require('./build.js');

const SITE = 'https://www.mahesservices.com';
const PHONE = '+1 (506) 269-8433';
const TEL = 'tel:+15062698433';
const TODAY = new Date().toISOString().slice(0, 10);

const CITIES = [
  { slug: 'vancouver', name: 'Vancouver', img: 'cleaning/cleaning-commercial-office.jpg',
    intro: ['From Downtown offices to family homes in Kitsilano and Kerrisdale, we clean, deliver and drive across the city.',
      'Des bureaux du centre-ville aux maisons familiales de Kitsilano et Kerrisdale, nous nettoyons, livrons et conduisons partout en ville.'],
    hoods: ['Downtown', 'West End', 'Kitsilano', 'Mount Pleasant', 'Fairview', 'Kerrisdale', 'Marpole', 'Hastings-Sunrise', 'Killarney'],
    hospitals: ['Vancouver General Hospital', "St. Paul's Hospital", "BC Children's Hospital"] },
  { slug: 'surrey', name: 'Surrey', img: 'cleaning/cleaning-residential-window.jpg',
    intro: ['From the towers of City Centre to family homes in Fleetwood, Cloverdale and South Surrey.',
      'Des tours du centre-ville aux maisons familiales de Fleetwood, Cloverdale et South Surrey.'],
    hoods: ['City Centre', 'Whalley', 'Guildford', 'Fleetwood', 'Newton', 'Cloverdale', 'South Surrey'],
    hospitals: ['Surrey Memorial Hospital', 'Jim Pattison Outpatient Care and Surgery Centre'] },
  { slug: 'delta', name: 'Delta', img: 'cleaning/cleaning-residential-hallway.jpg',
    intro: ['Homes, offices and shops in Ladner, Tsawwassen and North Delta.',
      'Maisons, bureaux et commerces à Ladner, Tsawwassen et North Delta.'],
    hoods: ['Ladner', 'Tsawwassen', 'North Delta', 'Sunshine Hills'],
    hospitals: ['Delta Hospital'] },
  { slug: 'burnaby', name: 'Burnaby', img: 'cleaning/cleaning-hospital-facility.jpg',
    intro: ['From the Metrotown and Brentwood towers to offices and family homes across Burnaby.',
      'Des tours de Metrotown et Brentwood aux bureaux et maisons familiales de tout Burnaby.'],
    hoods: ['Metrotown', 'Brentwood', 'Edmonds', 'Burnaby Heights', 'Lougheed', 'Capitol Hill', 'Deer Lake'],
    hospitals: ['Burnaby Hospital'] },
  { slug: 'coquitlam', name: 'Coquitlam', img: 'cleaning/cleaning-post-construction-deep-clean.jpg',
    intro: ['Homes, condos, offices and shops from Burquitlam to Westwood Plateau.',
      'Maisons, condos, bureaux et commerces, de Burquitlam à Westwood Plateau.'],
    hoods: ['Burquitlam', 'Maillardville', 'Austin Heights', 'City Centre', 'Westwood Plateau', 'Burke Mountain'],
    hospitals: ['Eagle Ridge Hospital', 'Royal Columbian Hospital'] },
  { slug: 'port-coquitlam', name: 'Port Coquitlam', img: 'cleaning/cleaning-hero.jpg',
    intro: ['Homes and businesses across Port Coquitlam, from downtown to Citadel Heights.',
      'Maisons et entreprises de tout Port Coquitlam, du centre-ville à Citadel Heights.'],
    hoods: ['Downtown', 'Citadel Heights', 'Oxford Heights', 'Mary Hill', 'Riverwood', 'Lincoln Park'],
    hospitals: ['Eagle Ridge Hospital', 'Royal Columbian Hospital'] },
  { slug: 'port-moody', name: 'Port Moody', img: 'logistics/logistics-van-loading.jpg',
    intro: ['Homes, condos and offices from Moody Centre to Heritage Mountain.',
      'Maisons, condos et bureaux, de Moody Centre à Heritage Mountain.'],
    hoods: ['Moody Centre', 'Inlet Centre', 'Suter Brook', 'Heritage Mountain', 'College Park', 'Ioco'],
    hospitals: ['Eagle Ridge Hospital'] },
  { slug: 'maple-ridge', name: 'Maple Ridge', img: 'logistics/logistics-courier-delivery.jpg',
    intro: ['Homes and businesses across Maple Ridge, from the town centre to Silver Valley.',
      'Maisons et entreprises de tout Maple Ridge, du centre-ville à Silver Valley.'],
    hoods: ['Town Centre', 'Haney', 'Hammond', 'Albion', 'Cottonwood', 'Silver Valley', 'Thornhill'],
    hospitals: ['Ridge Meadows Hospital'] },
  { slug: 'langley', name: 'Langley', img: 'logistics/logistics-hero.jpg',
    intro: ['Homes and businesses in Langley City and the Township, from Willoughby to Walnut Grove.',
      'Maisons et entreprises de Langley City et du Township, de Willoughby à Walnut Grove.'],
    hoods: ['Langley City', 'Willoughby', 'Walnut Grove', 'Murrayville', 'Brookswood', 'Fort Langley', 'Aldergrove'],
    hospitals: ['Langley Memorial Hospital'] },
];

// English -> French, filled while the pages are written
const FR = {};
const TITLES_FR = {};
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
/** Text with its French version: recorded for i18n, returned escaped for the page. */
const t = (en, fr) => { FR[en] = fr; return esc(en); };
const list = (items, and) => items.length < 2 ? items.join('') : items.slice(0, -1).join(', ') + ' ' + and + ' ' + items[items.length - 1];
const arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

function head({ title, titleFr, desc, url, file, jsonld }) {
  TITLES_FR['/' + file] = titleFr;
  if (file.endsWith('/index.html')) TITLES_FR['/' + file.replace('index.html', '')] = titleFr;
  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="google" content="notranslate">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>${esc(title)}</title>
  <meta name="description" content="${esc(desc)}">
  <link rel="canonical" href="${url}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="MAHE'S SERVICES">
  <meta property="og:title" content="${esc(title)}">
  <meta property="og:description" content="${esc(desc)}">
  <meta property="og:url" content="${url}">
  <meta property="og:image" content="${SITE}/assets/img/logo-mahe.jpeg">
  <meta name="twitter:card" content="summary">
  <script type="application/ld+json">
${JSON.stringify(jsonld, null, 2)}
  </script>
  <link rel="icon" href="/favicon.ico" sizes="48x48">
  <link rel="icon" type="image/png" sizes="96x96" href="/assets/img/icons/icon-96.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/assets/img/icons/icon-192.png">
  <link rel="apple-touch-icon" href="/assets/img/icons/apple-touch-icon.png">
  <link rel="manifest" href="/site.webmanifest">
  <meta name="theme-color" content="#14213A">
`;
}

const business = {
  '@type': ['LocalBusiness', 'ProfessionalService'],
  '@id': SITE + '/#business',
  name: "MAHE'S SERVICES",
  alternateName: ['Mahes Services', "Mahe's Services"],
  url: SITE + '/',
  telephone: '+1-506-269-8433',
  image: SITE + '/assets/img/logo-mahe.jpeg',
};

function cityPage(c) {
  const file = `areas/${c.slug}.html`;
  const url = `${SITE}/${file}`;
  const book = (q) => `../booking.html?${q}&amp;area=${c.slug}`;
  const hospitals = list(c.hospitals, 'and');
  const hospitalsFr = list(c.hospitals, 'et');
  const a = 'à';
  const title = `Cleaning Services in ${c.name}, BC — Medical Courier & Patient Transport | MAHE'S SERVICES`;
  const titleFr = `Services de nettoyage ${a} ${c.name} (C.-B.) — Coursier médical et transport de patients | MAHE'S SERVICES`;
  const desc = `Cleaning for homes, offices and healthcare facilities in ${c.name} (${c.hoods.slice(0, 3).join(', ')}…), plus medical courier and non-emergency patient transport. MAHE'S SERVICES (Mahes Services), Metro Vancouver.`;
  const nearby = CITIES.filter((x) => x.slug !== c.slug);
  const jsonld = {
    '@context': 'https://schema.org',
    '@graph': [
      { '@type': 'Service', '@id': url + '#service', name: `Cleaning, medical courier and patient transport in ${c.name}`, url,
        serviceType: ['Cleaning service', 'Medical courier', 'Non-emergency medical transportation'],
        provider: business,
        areaServed: { '@type': 'City', name: c.name, containedInPlace: { '@type': 'AdministrativeArea', name: 'British Columbia' } } },
      { '@type': 'BreadcrumbList', itemListElement: [
        { '@type': 'ListItem', position: 1, name: 'Home', item: SITE + '/' },
        { '@type': 'ListItem', position: 2, name: 'Areas we serve', item: SITE + '/areas/' },
        { '@type': 'ListItem', position: 3, name: c.name, item: url } ] },
      { '@type': 'FAQPage', mainEntity: [
        { '@type': 'Question', name: `Do you offer cleaning in ${c.name}?`, acceptedAnswer: { '@type': 'Answer', text: `Yes. We clean homes, offices, shops, schools, healthcare facilities and new buildings across ${c.name}, including ${list(c.hoods.slice(0, 3), 'and')}.` } },
        { '@type': 'Question', name: `Can you drive a patient from ${c.name} to an appointment?`, acceptedAnswer: { '@type': 'Answer', text: `Yes. Our non-emergency transport covers trips from ${c.name} to ${hospitals}, and to clinics and specialists across Metro Vancouver. A relative or caregiver can ride along.` } },
        { '@type': 'Question', name: `How do I book in ${c.name}?`, acceptedAnswer: { '@type': 'Answer', text: `Fill in the booking form with ${c.name} as your city, or call us. We confirm the details and the price with you before anything is scheduled.` } } ] },
    ],
  };

  const body = `<main id="main">
  <section class="page-hero">
    <div class="wrap reveal">
      <nav class="crumbs" aria-label="Breadcrumb"><a href="../">${t('Home', 'Accueil')}</a><span aria-hidden="true">/</span><a href="./">${t('Areas we serve', 'Secteurs desservis')}</a><span aria-hidden="true">/</span><span>${esc(c.name)}</span></nav>
      <span class="kicker">${t(`${c.name}, British Columbia`, `${c.name}, Colombie-Britannique`)}</span>
      <h1 class="h-xl">${t(`Cleaning, courier and patient transport in ${c.name}`, `Nettoyage, coursier et transport de patients ${a} ${c.name}`)}</h1>
      <p class="lead">${t(c.intro[0], c.intro[1])}</p>
      <div class="page-hero__actions">
        <a href="${book('service=cleaning')}" class="btn btn--dark">${t(`Book in ${c.name}`, `Réserver ${a} ${c.name}`)}</a>
        <a href="${TEL}" class="btn btn--line"><span>${t('Call', 'Appeler le')}</span>&nbsp;<span>${PHONE}</span></a>
      </div>
    </div>
  </section>

  <div class="wrap reveal"><img class="banner-img" src="../assets/img/${c.img}" alt="${t(`MAHE'S SERVICES at work in ${c.name}`, `MAHE'S SERVICES au travail ${a} ${c.name}`)}" width="1400" height="600"></div>

  <section class="section">
    <div class="wrap split reveal">
      <div>
        <span class="service__num">01</span>
        <h2 class="h-lg">${t(`Cleaning in ${c.name}`, `Nettoyage ${a} ${c.name}`)}</h2>
        <p class="lead" style="margin-top:20px">${t(`One-time or regular cleaning for homes, offices and public buildings in ${c.name}, on a schedule that suits you.`, `Nettoyage ponctuel ou régulier pour les maisons, bureaux et bâtiments publics ${a} ${c.name}, selon l'horaire qui vous convient.`)}</p>
        <p style="margin-top:28px"><a href="${book('service=cleaning')}" class="btn btn--dark">${t('Book a cleaning', 'Réserver un nettoyage')}</a></p>
      </div>
      <ul class="lines">
        <li><strong><a href="${book('service=cleaning&amp;type=homes')}">${t('Homes and condos', 'Maisons et condos')}</a></strong><span>${t('Regular, move-in / move-out', 'Régulier, emménagement / déménagement')}</span></li>
        <li><strong><a href="${book('service=cleaning&amp;type=other')}">${t('Offices', 'Bureaux')}</a></strong><span>${t('Day, evening or weekend', 'Jour, soir ou fin de semaine')}</span></li>
        <li><strong><a href="${book('service=cleaning&amp;type=malls')}">${t('Shops and malls', 'Commerces et centres commerciaux')}</a></strong><span>${t('Entrances, washrooms, common areas', 'Entrées, toilettes, aires communes')}</span></li>
        <li><strong><a href="${book('service=cleaning&amp;type=schools')}">${t('Schools', 'Écoles')}</a></strong><span>${t('Classrooms, gyms, hallways', 'Classes, gymnases, couloirs')}</span></li>
        <li><strong><a href="${book('service=cleaning&amp;type=hospitals')}">${t('Clinics and care facilities', 'Cliniques et établissements de soins')}</a></strong><span>${t('Infection-prevention methods', 'Méthodes de prévention des infections')}</span></li>
        <li><strong><a href="${book('service=cleaning&amp;type=post_construction')}">${t('Post-construction', 'Après-construction')}</a></strong><span>${t('Final clean before move-in', "Nettoyage final avant l'emménagement")}</span></li>
      </ul>
    </div>
  </section>

  <section class="section section--paper">
    <div class="wrap split reveal">
      <div>
        <span class="service__num">02</span>
        <h2 class="h-lg">${t(`Medical courier and patient transport in ${c.name}`, `Coursier médical et transport de patients ${a} ${c.name}`)}</h2>
        <p class="lead" style="margin-top:20px">${t(`Deliveries between clinics, pharmacies and labs, and safe rides to ${hospitals} and other appointments.`, `Livraisons entre cliniques, pharmacies et laboratoires, et trajets sûrs vers ${hospitalsFr} et d'autres rendez-vous.`)}</p>
        <div class="page-hero__actions">
          <a href="${book('service=medical_courier')}" class="btn btn--dark">${t('Book a courier', 'Réserver un coursier')}</a>
          <a href="${book('service=nemt')}" class="btn btn--line">${t('Book a ride', 'Réserver un trajet')}</a>
        </div>
      </div>
      <ul class="lines">
        <li><strong>${t('Medical courier', 'Coursier médical')}</strong><span>${t('Prescriptions, records, supplies', 'Ordonnances, dossiers, fournitures')}</span></li>
        <li><strong>${t('Patient transport', 'Transport de patients')}</strong><span>${t('Appointments, dialysis, discharges', 'Rendez-vous, dialyse, sorties d\'hôpital')}</span></li>
        <li><strong>${t('Escort-friendly', 'Accompagnateur bienvenu')}</strong><span>${t('A relative can ride along', 'Un proche peut vous accompagner')}</span></li>
        <li><strong>${t('Live tracking', 'Suivi en direct')}</strong><span>${t('Follow the delivery or the ride', 'Suivez la livraison ou le trajet')}</span></li>
      </ul>
    </div>
  </section>

  <section class="section">
    <div class="wrap sectors reveal">
      <h2 class="h-lg">${t(`Neighbourhoods we cover in ${c.name}`, `Quartiers desservis ${a} ${c.name}`)}</h2>
      <ul class="sectors__list">
        ${c.hoods.map((h) => `<li>${esc(h)}</li>`).join('')}
      </ul>
    </div>
    <p class="wrap reveal" style="margin-top:28px;color:var(--muted)">${t('Your street is not listed?', "Votre rue n'est pas dans la liste ?")} <a class="arrow-link" href="../contact.html">${t('Ask us', 'Demandez-nous')} ${arrow}</a></p>
  </section>

  <section class="section section--paper" id="faq">
    <div class="wrap faq">
      <h2 class="h-lg reveal">${t('Questions', 'Questions')}</h2>
      <div class="faq__list reveal">
        <details open><summary>${t(`Do you offer cleaning in ${c.name}?`, `Offrez-vous le nettoyage ${a} ${c.name} ?`)}</summary><p>${t(
          `Yes. We clean homes, offices, shops, schools, healthcare facilities and new buildings across ${c.name}, including ${list(c.hoods.slice(0, 3), 'and')}.`,
          `Oui. Nous nettoyons maisons, bureaux, commerces, écoles, établissements de santé et bâtiments neufs partout ${a} ${c.name}, notamment ${list(c.hoods.slice(0, 3), 'et')}.`)}</p></details>
        <details><summary>${t(`Can you drive a patient from ${c.name} to an appointment?`, `Pouvez-vous conduire un patient de ${c.name} à un rendez-vous ?`)}</summary><p>${t(
          `Yes. Our non-emergency transport covers trips from ${c.name} to ${hospitals}, and to clinics and specialists across Metro Vancouver. A relative or caregiver can ride along.`,
          `Oui. Notre transport non urgent couvre les trajets de ${c.name} vers ${hospitalsFr}, ainsi que vers les cliniques et spécialistes du Grand Vancouver. Un proche ou un aidant peut vous accompagner.`)}</p></details>
        <details><summary>${t(`How do I book in ${c.name}?`, `Comment réserver ${a} ${c.name} ?`)}</summary><p>${t(
          `Fill in the booking form with ${c.name} as your city, or call us. We confirm the details and the price with you before anything is scheduled.`,
          `Remplissez le formulaire de réservation en choisissant ${c.name} comme ville, ou appelez-nous. Nous confirmons les détails et le prix avec vous avant toute planification.`)}</p></details>
      </div>
    </div>
  </section>

  <section class="section section--tight">
    <div class="wrap reveal">
      <h2 class="h-md">${t('Nearby areas', 'Secteurs voisins')}</h2>
      <p class="area-links">${nearby.map((x) => `<a href="${x.slug}.html">${esc(x.name)}</a>`).join('')}</p>
    </div>
  </section>

  {{CTA}}
</main>`;

  return { file, head: head({ title, titleFr, desc, url, file, jsonld }), body };
}

function indexPage() {
  const file = 'areas/index.html';
  const url = `${SITE}/areas/`;
  const title = "Areas We Serve — Cleaning, Medical Courier & Patient Transport in Metro Vancouver | MAHE'S SERVICES";
  const titleFr = "Secteurs desservis — Nettoyage, coursier médical et transport de patients dans le Grand Vancouver | MAHE'S SERVICES";
  const desc = "MAHE'S SERVICES (Mahes Services) cleans, delivers and drives in Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge and Langley.";
  const jsonld = {
    '@context': 'https://schema.org',
    '@graph': [
      { '@type': 'CollectionPage', name: 'Areas we serve', url, about: business,
        hasPart: CITIES.map((c) => ({ '@type': 'WebPage', name: `Cleaning services in ${c.name}`, url: `${SITE}/areas/${c.slug}.html` })) },
      { '@type': 'BreadcrumbList', itemListElement: [
        { '@type': 'ListItem', position: 1, name: 'Home', item: SITE + '/' },
        { '@type': 'ListItem', position: 2, name: 'Areas we serve', item: url } ] },
    ],
  };
  const body = `<main id="main">
  <section class="page-hero">
    <div class="wrap reveal">
      <nav class="crumbs" aria-label="Breadcrumb"><a href="../">${t('Home', 'Accueil')}</a><span aria-hidden="true">/</span><span>${t('Areas we serve', 'Secteurs desservis')}</span></nav>
      <h1 class="h-xl">${t('Where we work', 'Où nous travaillons')}</h1>
      <p class="lead">${t('Nine cities across Metro Vancouver and the Fraser Valley. Choose yours to see what we do there.', 'Neuf villes du Grand Vancouver et de la vallée du Fraser. Choisissez la vôtre pour voir ce que nous y faisons.')}</p>
    </div>
  </section>

  <section class="section" style="padding-top:0">
    <div class="wrap tiles reveal">
      ${CITIES.map((c) => `<a class="tile tile--img" href="${c.slug}.html"><div class="tile__media"><img src="../assets/img/${c.img}" alt="" width="800" height="500" loading="lazy"></div><div class="tile__body"><strong>${esc(c.name)}</strong><span>${esc(c.hoods.slice(0, 4).join(' · '))}</span><em>${t(`See ${c.name}`, `Voir ${c.name}`)}</em></div></a>`).join('\n      ')}
    </div>
  </section>

  <section class="section section--paper section--tight">
    <div class="wrap reveal">
      <div class="map"><iframe src="https://www.google.com/maps?q=Metro+Vancouver,+BC&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="${t('Map of the areas we serve', 'Carte des secteurs desservis')}"></iframe></div>
      <p class="map-caption">${t('Somewhere else in British Columbia? Contact us, we may still be able to help.', "Ailleurs en Colombie-Britannique ? Contactez-nous, nous pourrons peut-être vous aider.")}</p>
    </div>
  </section>

  {{CTA}}
</main>`;
  return { file, head: head({ title, titleFr, desc, url, file, jsonld }), body };
}

// ---- Write the pages
const pages = [indexPage(), ...CITIES.map(cityPage)];
fs.mkdirSync(path.join(ROOT_DIR, 'areas'), { recursive: true });
for (const p of pages) {
  // build() keeps the <head> of the current file: write the fresh head first
  fs.writeFileSync(path.join(ROOT_DIR, p.file), p.head + '</head>\n<body></body>\n</html>\n');
}
build(pages.map((p) => ({ file: p.file, html: p.body, js: ['assets/js/i18n-areas.js'] })));

// ---- French for these pages
const js = '/* Generated by _tools/site/areas.js: French for the city pages. Do not edit by hand. */\n'
  + 'window.MAHE_FR_EXTRA = ' + JSON.stringify(FR, null, 1) + ';\n'
  + 'window.MAHE_FR_TITLES = ' + JSON.stringify(TITLES_FR, null, 1) + ';\n';
fs.writeFileSync(path.join(ROOT_DIR, 'assets/js/i18n-areas.js'), js);

// ---- Sitemap: replace the city block
const smFile = path.join(ROOT_DIR, 'sitemap.xml');
let sm = fs.readFileSync(smFile, 'utf8').replace(/\s*<!-- areas -->[\s\S]*?<!-- \/areas -->/, '');
const urls = [`  <url><loc>${SITE}/areas/</loc><lastmod>${TODAY}</lastmod><priority>0.8</priority></url>`]
  .concat(CITIES.map((c) => `  <url><loc>${SITE}/areas/${c.slug}.html</loc><lastmod>${TODAY}</lastmod><priority>0.8</priority></url>`));
sm = sm.replace('</urlset>', `  <!-- areas -->\n${urls.join('\n')}\n  <!-- /areas -->\n</urlset>`);
fs.writeFileSync(smFile, sm);
console.log('areas:', pages.length, 'pages,', Object.keys(FR).length, 'French strings');
