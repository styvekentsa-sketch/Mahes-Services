/**
 * MAHE'S SERVICES — EN / FR language switcher.
 *
 * How it works: any element carrying data-i18n="some.key" gets its text
 * swapped for TRANSLATIONS[lang]['some.key'] when the language changes.
 * data-i18n-placeholder="some.key" does the same for an input's
 * placeholder text. The chosen language is remembered in localStorage
 * so it persists across pages (this is a real production website, not
 * a sandboxed artifact, so localStorage is the right tool here).
 *
 * Coverage note: navigation, footer, hero sections, buttons, form labels,
 * and the long-form content on the About, Reviews, and Service pages are
 * translated. Untagged text is covered by the extended AUTO_FR dictionary
 * below, while user-submitted review text is intentionally left unchanged.
 */
(function () {
  "use strict";

  var TRANSLATIONS = {
    fr: {
      // ---- Navigation ----
      "nav.home": "Accueil",
      "nav.about": "À propos",
      "nav.services": "Nos services",
      "nav.cleaning": "Nettoyage professionnel",
      "nav.logistics": "Logistique (Coursier médical et TNU)",
      "nav.reviews": "Avis",
      "nav.careers": "Carrières",
      "nav.join_team": "Rejoignez l'équipe",
      "nav.contact": "Contact",
      "nav.book": "Réserver un service",
      "nav.call": "Appeler",

      // ---- Footer ----
      "footer.about": "Une entreprise multiservices de la Colombie-Britannique offrant du nettoyage professionnel, un service de coursier médical et du transport médical non urgent aux entreprises, aux organisations de santé et aux institutions publiques.",
      "footer.region_label": "Région :",
      "footer.region_value": "Grand Vancouver et vallée du Fraser, C.-B.",
      "footer.phone_label": "Téléphone :",
      "footer.email_label": "Courriel :",
      "footer.reg_label": "Enregistrement d'entreprise :",
      "footer.certs": "Certifié TMD et SIMDUT",
      "footer.company": "Entreprise",
      "footer.divisions": "Nos services",
      "footer.medical_courier": "Coursier médical",
      "footer.nemt": "Transport médical non urgent (TNU)",
      "footer.need_service": "Besoin d'un service?",
      "footer.need_service_desc": "Dites-nous ce dont vous avez besoin et nous acheminerons votre demande à la bonne équipe.",
      "footer.areas": "Régions desservies",
      "footer.rights": "Tous droits réservés",
      "footer.credits": "Nettoyage professionnel · Coursier médical · Transport médical non urgent (TNU)",
      "footer.staff_login": "Espace équipe",

      // ---- Home ----
      "home.hero_eyebrow": "Des solutions fiables. Un service professionnel.",
      "home.hero_title": "Un partenaire canadien pour le nettoyage et le transport médical",
      "home.hero_desc": "MAHE'S SERVICES offre du nettoyage professionnel, un service de coursier médical et du transport médical non urgent aux particuliers, aux entreprises, aux organisations de santé et aux institutions publiques du Grand Vancouver et de la vallée du Fraser.",
      "home.cta_book": "Réserver un service",
      "home.cta_explore": "Découvrir nos services",
      "home.divisions_eyebrow": "Nos secteurs d'activité",
      "home.divisions_title": "Deux domaines de service, une même norme de qualité",
      "home.card_cleaning_title": "Nettoyage professionnel",
      "home.card_cleaning_desc": "Maisons, immeubles résidentiels, centres commerciaux, écoles, hôpitaux et chantiers en fin de construction.",
      "home.card_logistics_title": "Logistique (Coursier médical et TNU)",
      "home.card_logistics_desc": "Service de coursier médical et transport médical non urgent pour les patients et le matériel de santé.",
      "generic.learn_more": "En savoir plus",
      "generic.book_service": "Réserver ce service",

      // ---- Services hub ----
      "services.hub_eyebrow": "Nos services",
      "services.hub_title": "Deux domaines de service. Une même exigence de qualité.",

      // ---- Cleaning page ----
      "cleaning.hero_title": "Nettoyage professionnel",
      "cleaning.types_eyebrow": "Types d'espaces nettoyés",
      "cleaning.types_title": "Choisissez le type d'espace à nettoyer",

      // ---- Logistics page ----
      "logistics.hero_title": "Logistique : Coursier médical et Transport médical non urgent",
      "logistics.medical_courier_title": "Coursier médical",
      "logistics.nemt_title": "Transport médical non urgent (TNU)",

      // ---- Careers page ----
      "careers.hero_eyebrow": "Carrières",
      "careers.hero_title": "Faites carrière chez MAHE'S SERVICES",
      "careers.apply_button": "Postuler maintenant",

      // ---- Booking form ----
      "booking.hero_title": "Réservez un service",
      "booking.service_label": "Service",
      "booking.name_label": "Nom complet",
      "booking.email_label": "Courriel",
      "booking.phone_label": "Téléphone",
      "booking.submit": "Confirmer et envoyer",

      // ---- Contact page ----
      "contact.hero_title": "Communiquez avec la bonne équipe, dès le premier essai",
    },
  };


  // ---- Extended page content (About, Reviews, and Service pages) ----
  // These translations cover text that was previously missing data-i18n markers.
  var AUTO_FR = {
  "Skip to main content": "Passer au contenu principal",
  "Building Trust Through Quality, Safety and Professionalism": "Bâtir la confiance grâce à la qualité, à la sécurité et au professionnalisme",
  "A Canadian multi-service company operating across Metro Vancouver and the Fraser Valley, specializing in professional services for individuals, businesses, healthcare organizations and public institutions.": "Une entreprise canadienne multiservices présente dans le Grand Vancouver et la vallée du Fraser, spécialisée dans les services professionnels destinés aux particuliers, aux entreprises, aux organisations de santé et aux institutions publiques.",
  "President's Message": "Message du président",
  "A Message From Our President & CEO": "Message de notre président-directeur général",
  "Our commitment is clear:": "Notre engagement est clair :",
  "Protect the health and safety of our employees, customers and the public": "Protéger la santé et la sécurité de nos employés, de nos clients et du public",
  "Deliver reliable and dependable services": "Fournir des services fiables et constants",
  "Comply with all applicable Canadian regulations and standards": "Respecter toutes les réglementations et normes canadiennes applicables",
  "Build lasting relationships based on trust and professionalism": "Établir des relations durables fondées sur la confiance et le professionnalisme",
  "President & Chief Executive Officer, MAHE'S SERVICES": "Président-directeur général, MAHE'S SERVICES",
  "Our Mission": "Notre mission",
  "To deliver professional services that improve our clients' daily operations while creating an environment built on trust, safety and quality — through Quality, Safety, Reliability, Innovation and Customer Satisfaction.": "Fournir des services professionnels qui améliorent les activités quotidiennes de nos clients tout en créant un environnement fondé sur la confiance, la sécurité et la qualité — grâce à la qualité, la sécurité, la fiabilité, l'innovation et la satisfaction de la clientèle.",
  "Our Vision": "Notre vision",
  "To become one of British Columbia's leading integrated service providers — recognized for professionalism, operational excellence and regulatory compliance, guided by quality rather than size.": "Devenir l'un des principaux fournisseurs de services intégrés de la Colombie-Britannique — reconnu pour son professionnalisme, son excellence opérationnelle et sa conformité réglementaire, en privilégiant la qualité plutôt que la taille.",
  "Our Commitment": "Notre engagement",
  "To become a trusted service provider recognized for service quality, operational safety, reliability, regulatory compliance and long-term customer satisfaction.": "Devenir un fournisseur de services de confiance reconnu pour la qualité de ses services, sa sécurité opérationnelle, sa fiabilité, sa conformité réglementaire et la satisfaction durable de ses clients.",
  "Our Core Values": "Nos valeurs fondamentales",
  "What Guides Us Every Day": "Ce qui nous guide chaque jour",
  "Professionalism": "Professionnalisme",
  "Integrity": "Intégrité",
  "Respect": "Respect",
  "Safety": "Sécurité",
  "Excellence": "Excellence",
  "Accountability": "Responsabilité",
  "Organizational Structure": "Structure organisationnelle",
  "An Organization Designed for Growth": "Une organisation conçue pour grandir",
  "As the company expands, additional management positions will be created to support continued growth.": "À mesure que l'entreprise se développe, de nouveaux postes de direction seront créés pour soutenir sa croissance continue.",
  "President & Chief Executive Officer": "Président-directeur général",
  "Operations Management": "Direction des opérations",
  "Cleaning Division": "Division nettoyage",
  "Logistics Division (Medical Courier & NEMT)": "Division logistique (coursier médical et TNU)",
  "Administration": "Administration",
  "Business Development": "Développement des affaires",
  "Quality, Health, Safety & Environment (QHSE)": "Qualité, santé, sécurité et environnement (QHSE)",
  "Grow With Us": "Grandissez avec nous",
  "View Careers & Apply": "Voir les carrières et postuler",
  "Standards We Operate By": "Nos normes de fonctionnement",
  "Confidentiality, Safety & Documented Procedures": "Confidentialité, sécurité et procédures documentées",
  "Every MAHE'S SERVICES assignment — from a hospital clean to a medical courier run to a non-emergency patient transport — follows documented Standard Operating Procedures and confidentiality practices. These are operational capabilities we maintain and train our teams on — not formal third-party certifications we hold, and we don't claim any beyond what's confirmed here.": "Chaque mission de MAHE'S SERVICES — du nettoyage d'un hôpital au transport par coursier médical et au transport non urgent de patients — suit des procédures opérationnelles standard documentées et des pratiques de confidentialité. Il s'agit de capacités opérationnelles que nous maintenons et pour lesquelles nous formons nos équipes, et non de certifications officielles délivrées par des tiers que nous détenons.",
  "Client Feedback": "Avis des clients",
  "Every review is checked by our team before it appears here, to keep this page accurate and genuine.": "Chaque avis est vérifié par notre équipe avant sa publication afin de garantir l'exactitude et l'authenticité de cette page.",
  "Share Your Experience": "Partagez votre expérience",
  "Submitted reviews are held for admin approval before they appear publicly.": "Les avis soumis sont conservés pour approbation par l'administrateur avant leur publication.",
  "Name": "Nom",
  "Service Used": "Service utilisé",
  "Rating": "Évaluation",
  "Your Review": "Votre avis",
  "Submit Review": "Soumettre l'avis",
  "Book This Service": "Réserver ce service",
  "Ask a Question": "Poser une question",
  "Services": "Services",
  "Tap a card below to jump straight into a pre-filled booking request for that type of cleaning.": "Cliquez sur une carte ci-dessous pour accéder directement à une demande de réservation préremplie pour ce type de nettoyage.",
  "Homes & Residential Buildings": "Maisons et bâtiments résidentiels",
  "Houses, apartments, condominiums and rental properties — one-time or recurring.": "Maisons, appartements, copropriétés et logements locatifs — service ponctuel ou récurrent.",
  "Book This": "Réserver",
  "Shopping Malls": "Centres commerciaux",
  "Common areas, entryways, washrooms and high-traffic retail spaces.": "Espaces communs, entrées, sanitaires et espaces commerciaux très fréquentés.",
  "Schools": "Écoles",
  "Classrooms, hallways, gymnasiums and shared spaces at schools, colleges and universities.": "Salles de classe, couloirs, gymnases et espaces communs des écoles, collèges et universités.",
  "Hospitals": "Hôpitaux",
  "Healthcare-grade cleaning for hospitals, medical clinics and rehabilitation facilities.": "Nettoyage de niveau sanitaire pour les hôpitaux, cliniques médicales et établissements de réadaptation.",
  "Post-Construction Sites": "Chantiers après construction",
  "End-of-construction cleaning — dust and debris removal, surface, window and floor prep before occupancy.": "Nettoyage de fin de chantier — élimination de la poussière et des débris, préparation des surfaces, fenêtres et sols avant occupation.",
  "Other Similar Spaces": "Autres espaces similaires",
  "Offices, restaurants, government and municipal facilities, and other spaces not listed above.": "Bureaux, restaurants, installations gouvernementales et municipales, ainsi que tout autre espace non mentionné ci-dessus.",
  "Division Overview": "Présentation de la division",
  "Excellence Through Professional Cleaning": "L'excellence grâce au nettoyage professionnel",
  "Cleaning schedules are flexible — daily, weekly, bi-weekly or monthly, with daytime, evening, overnight or weekend service — developed jointly with the client to minimize operational interruptions.": "Les horaires de nettoyage sont flexibles — quotidiens, hebdomadaires, bimensuels ou mensuels, de jour, en soirée, de nuit ou le week-end — et sont établis avec le client afin de réduire au minimum les interruptions de ses activités.",
  "What's Included": "Ce qui est inclus",
  "Our Cleaning Categories": "Nos catégories de nettoyage",
  "Houses, apartments, condominiums, rental properties and private residences — one-time or recurring.": "Maisons, appartements, copropriétés, logements locatifs et résidences privées — service ponctuel ou récurrent.",
  "Common areas, entryways, washrooms and high-traffic retail spaces kept presentable throughout the day.": "Espaces communs, entrées, sanitaires et espaces commerciaux très fréquentés maintenus propres et présentables toute la journée.",
  "Classrooms, hallways, gymnasiums, cafeterias and shared spaces at schools, colleges and universities.": "Salles de classe, couloirs, gymnases, cafétérias et espaces communs des écoles, collèges et universités.",
  "Medical clinics, dental clinics, laboratories, rehabilitation centres and hospital facilities, adapted for infection prevention.": "Cliniques médicales et dentaires, laboratoires, centres de réadaptation et établissements hospitaliers, avec des méthodes adaptées à la prévention des infections.",
  "Dust removal, surface and window cleaning, floor prep, debris removal, final occupancy cleaning.": "Élimination de la poussière, nettoyage des surfaces et fenêtres, préparation des sols, enlèvement des débris et nettoyage final avant occupation.",
  "Offices, retail stores, restaurants, government and municipal buildings, community centres and more.": "Bureaux, commerces, restaurants, bâtiments gouvernementaux et municipaux, centres communautaires et autres.",
  "Our Process": "Notre processus",
  "How It Works": "Comment ça fonctionne",
  "Service Request": "Demande de service",
  "We gather client information, site location, type and frequency of cleaning, access procedures and any special or safety requirements.": "Nous recueillons les informations du client, l'emplacement du site, le type et la fréquence du nettoyage, les procédures d'accès ainsi que les exigences particulières ou de sécurité.",
  "Site Assessment": "Évaluation du site",
  "We evaluate building layout, surface types, areas needing special attention, safety hazards and equipment requirements.": "Nous évaluons la configuration du bâtiment, les types de surfaces, les zones nécessitant une attention particulière, les risques de sécurité et les besoins en équipement.",
  "Planning": "Planification",
  "We determine staffing, equipment, products, estimated duration and quality control procedures.": "Nous déterminons le personnel, l'équipement, les produits, la durée estimée et les procédures de contrôle qualité.",
  "Service Delivery": "Prestation du service",
  "Cleaning personnel perform all tasks according to MAHE'S SERVICES Standard Operating Procedures.": "Le personnel de nettoyage effectue toutes les tâches conformément aux procédures opérationnelles standard de MAHE'S SERVICES.",
  "Quality Inspection": "Contrôle qualité",
  "We verify overall cleanliness, task completion, compliance with requirements and work-area safety.": "Nous vérifions la propreté générale, l'exécution des tâches, le respect des exigences et la sécurité de la zone de travail.",
  "Customer Follow-Up": "Suivi client",
  "Feedback is encouraged and documented to support continuous improvement.": "Les commentaires sont encouragés et documentés afin de favoriser l'amélioration continue.",
  "Why Choose This Division": "Pourquoi choisir cette division",
  "Built for Reliability": "Conçue pour la fiabilité",
  "Standardized operating procedures": "Procédures opérationnelles standardisées",
  "Health & Safety integrated into every task": "Santé et sécurité intégrées à chaque tâche",
  "Continuous employee training": "Formation continue des employés",
  "Transparent communication": "Communication transparente",
  "Common Questions": "Questions fréquentes",
  "FAQ — Professional Cleaning": "FAQ — Nettoyage professionnel",
  "Who We Serve": "Nos clients",
  "Client Categories": "Catégories de clients",
  "Homeowners and residents who want a spotless, healthy living space.": "Propriétaires et résidents qui souhaitent un espace de vie impeccable et sain.",
  "Houses & townhomes": "Maisons et maisons de ville",
  "Apartments & condominiums": "Appartements et copropriétés",
  "Rental & move-in/move-out cleans": "Nettoyage locatif et d'emménagement/déménagement",
  "One-time or recurring schedules": "Horaires ponctuels ou récurrents",
  "Malls, Schools & Hospitals": "Centres commerciaux, écoles et hôpitaux",
  "Organizations and institutions that need reliable, scheduled cleaning.": "Organisations et institutions qui ont besoin d'un nettoyage fiable et planifié.",
  "Shopping malls & retail centres": "Centres commerciaux et commerces",
  "Schools, colleges & universities": "Écoles, collèges et universités",
  "Hospitals & medical clinics": "Hôpitaux et cliniques médicales",
  "Offices & government facilities": "Bureaux et installations gouvernementales",
  "Post-construction cleanup before a new build is ready for occupancy.": "Nettoyage après construction avant qu'un nouveau bâtiment soit prêt à être occupé.",
  "Dust & debris removal": "Élimination de la poussière et des débris",
  "Surface, window & floor prep": "Préparation des surfaces, fenêtres et sols",
  "Final detail clean before handover": "Nettoyage final détaillé avant remise des locaux",
  "Residential & commercial developments": "Projets résidentiels et commerciaux",
  "Book Professional Cleaning": "Réserver un nettoyage professionnel",
  "Keep Exploring": "Continuez votre découverte",
  "Our Other Services": "Nos autres services",
  "Explore this service": "Découvrir ce service",
  "Where We Operate": "Où nous opérons",
  "Proudly Serving Metro Vancouver & the Fraser Valley": "Au service du Grand Vancouver et de la vallée du Fraser",
  "MAHE'S SERVICES currently operates across the following 9 municipalities in British Columbia:": "MAHE'S SERVICES exerce actuellement ses activités dans les 9 municipalités suivantes de la Colombie-Britannique :",
  "Contact us": "Nous contacter",
  "Two coordinated services under one roof — secure medical courier work and dignified non-emergency medical transportation — sharing the same operational discipline.": "Deux services coordonnés sous un même toit — un service sécurisé de coursier médical et un transport médical non urgent effectué dans la dignité — partageant la même discipline opérationnelle.",
  "NEMT": "TNU",
  "Logistics": "Logistique",
  "Secure transport of prescriptions, medical records, healthcare documentation, medical supplies and clinical equipment.": "Transport sécurisé de prescriptions, dossiers médicaux, documents de santé, fournitures médicales et équipements cliniques.",
  "Non-emergency medical transportation to appointments, dialysis, imaging, rehabilitation and specialist visits.": "Transport médical non urgent vers les rendez-vous, séances de dialyse, examens d'imagerie, services de réadaptation et consultations spécialisées.",
  "A Trusted Courier Partner for Healthcare Organizations": "Un partenaire de confiance pour le service de coursier des organisations de santé",
  "Confidential documents and information remain under controlled custody, with chain-of-custody procedures followed whenever contractually required.": "Les documents et informations confidentiels restent sous contrôle, avec des procédures de traçabilité appliquées lorsque le contrat l'exige.",
  "Our Core Medical Courier Services": "Nos principaux services de coursier médical",
  "Prescription & Records Courier": "Coursier pour prescriptions et dossiers",
  "Secure transport of prescriptions, medical records and healthcare documentation between facilities.": "Transport sécurisé de prescriptions, dossiers médicaux et documents de santé entre les établissements.",
  "Medical Supply Delivery": "Livraison de fournitures médicales",
  "Scheduled transport of medical consumables, clinical supplies, PPE and small medical equipment.": "Transport planifié de consommables médicaux, fournitures cliniques, EPI et petits équipements médicaux.",
  "Laboratory Logistics": "Logistique de laboratoire",
  "Transport of diagnostic materials where contractually authorized, following documented confidentiality procedures.": "Transport de matériel diagnostique lorsque le contrat l'autorise, selon des procédures de confidentialité documentées.",
  "Scheduled Distribution Routes": "Itinéraires de distribution planifiés",
  "Dedicated regular routes for hospitals, pharmacies, laboratories, clinics and long-term care facilities.": "Itinéraires réguliers dédiés aux hôpitaux, pharmacies, laboratoires, cliniques et établissements de soins de longue durée.",
  "Time-Critical Deliveries": "Livraisons urgentes",
  "Routes carefully planned to minimize delays, with communication maintained through any unforeseen circumstances.": "Les itinéraires sont soigneusement planifiés pour réduire les retards, avec une communication maintenue en cas d'imprévu.",
  "Chain-of-Custody Handling": "Gestion de la chaîne de traçabilité",
  "Documented pickup, transit and delivery confirmation for sensitive items and information.": "Confirmation documentée de la collecte, du transport et de la livraison des articles et informations sensibles.",
  "Request & Coordination": "Demande et coordination",
  "Referring facilities or organizations submit a courier request with pickup, destination and scheduling details.": "Les établissements ou organisations demandeurs soumettent une demande de coursier avec les détails de collecte, de destination et de planification.",
  "Confidentiality Setup": "Mise en place de la confidentialité",
  "Any required chain-of-custody or confidentiality procedures are confirmed before the assignment begins.": "Les procédures requises de traçabilité ou de confidentialité sont confirmées avant le début de la mission.",
  "Scheduled or Dispatched Service": "Service planifié ou dépêché",
  "Deliveries are carried out according to company procedures, client specifications and regulatory requirements.": "Les livraisons sont effectuées conformément aux procédures de l'entreprise, aux spécifications du client et aux exigences réglementaires.",
  "Operational Traceability": "Traçabilité opérationnelle",
  "Assignment number, times, pickup/delivery locations and confirmations are documented to support accountability.": "Le numéro de mission, les horaires, les lieux de collecte/livraison et les confirmations sont documentés afin d'assurer la traçabilité.",
  "Delivery & Confirmation": "Livraison et confirmation",
  "Shipment condition is verified and customer confirmation obtained where applicable.": "L'état de l'envoi est vérifié et la confirmation du client est obtenue lorsque cela s'applique.",
  "Confidentiality management": "Gestion de la confidentialité",
  "99%+ on-time performance objective": "Objectif de ponctualité de plus de 99 %",
  "Documented chain-of-custody": "Chaîne de traçabilité documentée",
  "Trained, vetted couriers": "Coursiers formés et vérifiés",
  "FAQ — Medical Courier": "FAQ — Coursier médical",
  "Typical Clients": "Clients types",
  "Health Authorities": "Autorités sanitaires",
  "Medical Clinics": "Cliniques médicales",
  "Dental Clinics": "Cliniques dentaires",
  "Diagnostic Imaging Centres": "Centres d'imagerie diagnostique",
  "Medical Laboratories": "Laboratoires médicaux",
  "Pharmacies": "Pharmacies",
  "Long-Term Care Facilities": "Établissements de soins de longue durée",
  "Book Medical Courier": "Réserver un coursier médical",
  "Patient-Centred Non-Emergency Medical Transportation": "Transport médical non urgent centré sur le patient",
  "Getting to a medical appointment shouldn't be a source of stress. Every trip is treated as a critical assignment, guided by five principles: Safety, Reliability, Confidentiality, Professionalism and Continuous Improvement.": "Se rendre à un rendez-vous médical ne devrait pas être une source de stress. Chaque trajet est traité comme une mission essentielle, guidée par cinq principes : sécurité, fiabilité, confidentialité, professionnalisme et amélioration continue.",
  "Passengers are transported respectfully, comfortably and safely, with dignity and privacy preserved throughout every trip.": "Les passagers sont transportés avec respect, confort et sécurité, dans le respect de leur dignité et de leur vie privée tout au long du trajet.",
  "Our Core NEMT Services": "Nos principaux services de TNU",
  "Appointment Transportation": "Transport vers les rendez-vous",
  "Trips to hospitals, medical clinics, dialysis centres, rehabilitation and imaging facilities, and specialist appointments.": "Trajets vers les hôpitaux, cliniques médicales, centres de dialyse, établissements de réadaptation et d'imagerie, ainsi que les rendez-vous spécialisés.",
  "Dialysis & Recurring Trips": "Dialyse et trajets récurrents",
  "Scheduled, recurring transportation for ongoing treatment plans such as dialysis and physiotherapy.": "Transport planifié et récurrent pour les traitements continus tels que la dialyse et la physiothérapie.",
  "Discharge & Transfer Trips": "Trajets de sortie et de transfert",
  "Coordinated transport for hospital discharges and transfers between care facilities.": "Transport coordonné pour les sorties d'hôpital et les transferts entre établissements de soins.",
  "Accessible Vehicles": "Véhicules accessibles",
  "Transportation options suited to mobility needs, arranged around the passenger's requirements.": "Options de transport adaptées aux besoins de mobilité et organisées selon les exigences du passager.",
  "Escort-Friendly Trips": "Trajets avec accompagnateur",
  "Room for a family member or caregiver to accompany the passenger where needed.": "Possibilité pour un membre de la famille ou un aidant d'accompagner le passager lorsque nécessaire.",
  "Punctual, Planned Routing": "Itinéraires planifiés et ponctuels",
  "The patient, family, or referring facility submits a trip request with pickup, destination and appointment time.": "Le patient, sa famille ou l'établissement demandeur soumet une demande de trajet avec le lieu de prise en charge, la destination et l'heure du rendez-vous.",
  "Trip Planning": "Planification du trajet",
  "Vehicle, driver and route are assigned around the appointment time and any mobility or escort needs.": "Le véhicule, le conducteur et l'itinéraire sont définis en fonction de l'heure du rendez-vous et des besoins de mobilité ou d'accompagnement.",
  "Pickup": "Prise en charge",
  "Drivers arrive on time and assist passengers into the vehicle with care and respect.": "Les conducteurs arrivent à l'heure et aident les passagers à monter dans le véhicule avec soin et respect.",
  "Transport": "Transport",
  "Passengers are transported directly and safely, with dignity and privacy preserved throughout.": "Les passagers sont transportés directement et en toute sécurité, dans le respect de leur dignité et de leur vie privée.",
  "Drop-Off & Confirmation": "Dépose et confirmation",
  "Arrival is confirmed, and return trips are coordinated where requested.": "L'arrivée est confirmée et les trajets de retour sont coordonnés sur demande.",
  "Patient-centred, dignity-first service": "Service centré sur le patient et sa dignité",
  "Privacy respected on every trip": "Vie privée respectée à chaque trajet",
  "Escort-friendly, accessible options": "Options accessibles et adaptées aux accompagnateurs",
  "FAQ — Non-Emergency Transport (NEMT)": "FAQ — Transport médical non urgent (TNU)",
  "Rehabilitation Facilities": "Établissements de réadaptation",
  "Assisted Living Facilities": "Résidences-services",
  "Home Healthcare Providers": "Prestataires de soins à domicile",
  "Patients & Families": "Patients et familles",
  "Book Non-Emergency Transport (NEMT)": "Réserver un transport médical non urgent (TNU)",
  "Every division follows the same documented procedures for safety, reliability and customer satisfaction.": "Chaque division suit les mêmes procédures documentées en matière de sécurité, de fiabilité et de satisfaction de la clientèle.",
  "Homes and residential buildings, shopping malls, schools, hospitals, post-construction sites and other similar spaces.": "Maisons et bâtiments résidentiels, centres commerciaux, écoles, hôpitaux, chantiers après construction et autres espaces similaires.",
  "(Medical Courier & NEMT)": "(Coursier médical et TNU)",
  "Medical courier services and non-emergency medical transportation (NEMT) — one coordinated division.": "Services de coursier médical et de transport médical non urgent (TNU) — une division coordonnée.",
  "Two Service Areas. One Standard of Quality.": "Deux domaines de service. Une seule exigence de qualité.",
  "MAHE'S SERVICES Division": "Division MAHE'S SERVICES",
  "MAHE'S SERVICES Divisions": "Divisions de MAHE'S SERVICES",
  "MAHE'S CLEANING is the specialized cleaning division of MAHE'S SERVICES, creating clean, healthy and safe environments through efficient, professional service delivery.": "MAHE'S CLEANING est la division spécialisée en nettoyage de MAHE'S SERVICES, qui crée des environnements propres, sains et sûrs grâce à une prestation professionnelle et efficace.",
  "No approved reviews yet — be the first to share your experience below.": "Aucun avis approuvé pour le moment — soyez le premier à partager votre expérience ci-dessous.",
  "Sending...": "Envoi en cours...",
  "Thank you — your review has been submitted for approval.": "Merci — votre avis a été envoyé pour approbation.",
  "Learn More": "En savoir plus",
  "Book Service": "Réserver un service",
  "Book a Service": "Réserver un service",
  "Logistics (Medical Courier & NEMT)": "Logistique (coursier médical et TNU)",
  "Professional Cleaning": "Nettoyage professionnel",
  "Reviews": "Avis",
  "Careers": "Carrières",
  "Contact": "Contact",
  "About Us": "À propos",
  "Home": "Accueil",
  "Our Services": "Nos services",
  "Call": "Appeler",
  "Do you bring your own cleaning supplies and equipment?": "Fournissez-vous vos propres produits et équipements de nettoyage ?",
  "Can I get a one-time clean, or only recurring service?": "Puis-je demander un nettoyage ponctuel ou uniquement un service récurrent ?",
  "Do you clean occupied construction sites or only finished builds?": "Nettoyez-vous les chantiers occupés ou uniquement les bâtiments terminés ?",
  "Do you clean hospitals and other healthcare facilities?": "Nettoyez-vous les hôpitaux et autres établissements de santé ?",
  "Is my facility's cleaning schedule customizable around business hours?": "L'horaire de nettoyage de mon établissement peut-il être adapté à ses heures d'activité ?",
  "What can you courier for our facility?": "Quels articles pouvez-vous transporter par coursier pour notre établissement ?",
  "How is confidentiality handled?": "Comment la confidentialité est-elle assurée ?",
  "Can healthcare facilities set up a recurring courier route?": "Les établissements de santé peuvent-ils mettre en place un itinéraire de coursier récurrent ?",
  "What kinds of trips do you cover?": "Quels types de trajets couvrez-vous ?",
  "Can a family member or caregiver ride along?": "Un membre de la famille ou un aidant peut-il accompagner le passager ?",
  "Can I set up recurring trips, like for dialysis?": "Puis-je organiser des trajets récurrents, par exemple pour la dialyse ?",
  "Don't see your area listed? Contact us — we may still be able to help.": "Votre région n'est pas indiquée ? Contactez-nous — nous pourrons peut-être quand même vous aider.",
  "Need a Service?": "Besoin d'un service ?",
  "We provide professional cleaning for homes and residential buildings, shopping malls, schools, hospitals, post-construction sites, and other similar spaces — tailored to the specific requirements of each client. Every cleaning program is customized to meet each client's operational requirements, guided by five core principles: Safety, Quality, Professionalism, Reliability and Customer Satisfaction.": "Nous proposons un nettoyage professionnel pour les maisons et bâtiments résidentiels, centres commerciaux, écoles, hôpitaux, chantiers après construction et autres espaces similaires — adapté aux besoins de chaque client. Chaque programme de nettoyage est personnalisé selon les exigences opérationnelles du client et guidé par cinq principes : sécurité, qualité, professionnalisme, fiabilité et satisfaction de la clientèle.",
  "Yes — our teams arrive fully equipped with the products and equipment needed for your scheduled clean.": "Oui — nos équipes arrivent avec les produits et équipements nécessaires pour le nettoyage prévu.",
  "Both. We offer one-time cleans (including post-construction and move-in/move-out) as well as recurring schedules — daily, weekly, bi-weekly, or monthly.": "Les deux. Nous proposons des nettoyages ponctuels (y compris après construction et lors d'un emménagement ou déménagement) ainsi que des horaires récurrents — quotidiens, hebdomadaires, bimensuels ou mensuels.",
  "Our post-construction cleaning is for the final detail clean before occupancy — dust and debris removal, surface and window cleaning, and floor prep once major construction work is complete.": "Notre nettoyage après construction consiste en un nettoyage final détaillé avant occupation — élimination de la poussière et des débris, nettoyage des surfaces et fenêtres et préparation des sols une fois les principaux travaux terminés.",
  "Yes — our Hospitals category covers medical clinics, dental clinics, laboratories, rehabilitation centres and hospital facilities, with cleaning adapted for infection prevention.": "Oui — notre catégorie Hôpitaux couvre les cliniques médicales et dentaires, les laboratoires, les centres de réadaptation et les établissements hospitaliers, avec un nettoyage adapté à la prévention des infections.",
  "Yes — daytime, evening, overnight, or weekend service is developed jointly with you to minimize disruption to your operations.": "Oui — les services de jour, du soir, de nuit ou du week-end sont planifiés avec vous afin de réduire les perturbations de vos activités.",
  "Yes — we offer dedicated scheduled distribution routes for hospitals, pharmacies, laboratories, clinics, and long-term care facilities.": "Oui — nous proposons des itinéraires de distribution réguliers dédiés aux hôpitaux, pharmacies, laboratoires, cliniques et établissements de soins de longue durée.",
  "Yes — our trips are escort-friendly, so a family member or caregiver can accompany the passenger where needed.": "Oui — nos trajets permettent l'accompagnement d'un membre de la famille ou d'un aidant lorsque nécessaire.",
  "Yes — recurring, scheduled transportation for ongoing treatment plans is one of our core NEMT services.": "Oui — le transport récurrent et planifié pour les traitements continus fait partie de nos principaux services de TNU.",

  // ---- Additional translations for all static/dynamic UI text ----
  "Page Not Found — MAHE'S SERVICES": "Page introuvable — MAHE'S SERVICES",
  "Page Not Found": "Page introuvable",
  "We Couldn't Find That Page": "Nous n'avons pas trouvé cette page",
  "The page you're looking for may have moved or no longer exists. Here are a few places to go instead:": "La page que vous recherchez a peut-être été déplacée ou n'existe plus. Voici quelques options pour continuer :",
  "Contact Us": "Nous contacter",
  "Back to Home": "Retour à l'accueil",
  "A British Columbia multi-service company providing professional cleaning, medical courier, and non-emergency medical transportation to businesses, healthcare organizations, and public institutions.": "Une entreprise multiservices de la Colombie-Britannique offrant du nettoyage professionnel, un service de coursier médical et du transport médical non urgent aux entreprises, aux organisations de santé et aux institutions publiques.",
  "Region:": "Région :",
  "Metro Vancouver & Fraser Valley, BC": "Grand Vancouver et vallée du Fraser, C.-B.",
  "Phone:": "Téléphone :",
  "Email:": "Courriel :",
  "Company": "Entreprise",
  "Medical Courier": "Coursier médical",
  "Non-Emergency Transport (NEMT)": "Transport médical non urgent (TNU)",
  "Tell us what you need and we'll route your request to the right team.": "Dites-nous ce dont vous avez besoin et nous acheminerons votre demande à la bonne équipe.",
  "Areas We Serve": "Régions desservies",
  "All Rights Reserved": "Tous droits réservés",
  "Professional Cleaning · Medical Courier · Non-Emergency Transport (NEMT)": "Nettoyage professionnel · Coursier médical · Transport médical non urgent (TNU)",
  "About MAHE'S SERVICES — Our Mission, Vision & Values": "À propos de MAHE'S SERVICES — Notre mission, notre vision et nos valeurs",
  "Patrice Zorel Kentsa Zangue": "Patrice Zorel Kentsa Zangue",
  "Don't see your area listed?": "Votre région n'est pas indiquée ?",
  "— we may still be able to help.": "— nous pourrons peut-être quand même vous aider.",
  "Request Received — MAHE'S SERVICES": "Demande reçue — MAHE'S SERVICES",
  "Request Received": "Demande reçue",
  "Thank you for your request. Here's what happens from here.": "Merci pour votre demande. Voici ce qui se passe ensuite.",
  "Request Confirmed": "Demande confirmée",
  "We've received your details and logged your request.": "Nous avons reçu vos informations et enregistré votre demande.",
  "Team Review": "Examen par l'équipe",
  "A team member reviews scope, service area, and scheduling.": "Un membre de l'équipe examine les besoins, la zone desservie et la planification.",
  "We Follow Up": "Nous vous recontactons",
  "You'll hear from us by phone or email to confirm details.": "Nous vous contacterons par téléphone ou par courriel pour confirmer les détails.",
  "Service Scheduled": "Service planifié",
  "Once confirmed, your service is booked in.": "Une fois confirmé, votre service est réservé.",
  "Time-sensitive? Call us directly at": "Besoin d'une réponse urgente ? Appelez-nous directement au",
  "Track Your Delivery": "Suivre votre livraison",
  "Explore Our Services": "Découvrir nos services",
  "Book a Service — MAHE'S SERVICES": "Réserver un service — MAHE'S SERVICES",
  "Request Your Service": "Demandez votre service",
  "Select a division, tell us the details, and our team will confirm scheduling with you directly. This is a service request — not an instant online booking with live payment.": "Sélectionnez une division, indiquez les détails et notre équipe confirmera directement la planification avec vous. Il s'agit d'une demande de service — et non d'une réservation instantanée avec paiement en ligne.",
  "Details": "Détails",
  "Review": "Vérification",
  "Confirmed": "Confirmé",
  "Service Division": "Division de service",
  "Choose a service…": "Choisissez un service…",
  "Type of Space": "Type d'espace",
  "Select a type…": "Sélectionnez un type…",
  "Preferred Date": "Date souhaitée",
  "Service Area": "Zone desservie",
  "Select your city…": "Sélectionnez votre ville…",
  "Other / Not Listed": "Autre / Non répertorié",
  "Location / Facility Address": "Adresse du lieu / de l'établissement",
  "Service Details": "Détails du service",
  "Attach Documents or Photos": "Joindre des documents ou des photos",
  "(optional)": "(facultatif)",
  "Site photos, floor plans, RFPs, or reference documents": "Photos du site, plans, demandes de propositions ou documents de référence",
  "Review Request": "Vérifier la demande",
  "Review Your Request": "Vérifiez votre demande",
  "Please confirm the details below before submitting. You can go back to make changes.": "Veuillez confirmer les détails ci-dessous avant l'envoi. Vous pouvez revenir en arrière pour effectuer des modifications.",
  "Service": "Service",
  "Address": "Adresse",
  "Your request has been received.": "Votre demande a été reçue.",
  "Edit": "Modifier",
  "Confirm & Submit": "Confirmer et envoyer",
  "What Happens Next": "Que se passe-t-il ensuite ?",
  "We review your request and confirm scope & scheduling.": "Nous examinons votre demande et confirmons les besoins et la planification.",
  "A team member follows up by phone or email.": "Un membre de l'équipe vous recontacte par téléphone ou par courriel.",
  "Service is scheduled and confirmed with you directly.": "Le service est planifié et confirmé directement avec vous.",
  "Need it urgently?": "Besoin d'un service urgent ?",
  "Privacy Policy": "Politique de confidentialité",
  "Cookie Notice": "Avis sur les témoins (cookies)",
  "Terms & Conditions": "Conditions générales",
  "By submitting this request you agree to our": "En envoyant cette demande, vous acceptez notre",
  "By submitting this form you agree to our": "En envoyant ce formulaire, vous acceptez notre",
  "By applying you agree to our": "En postulant, vous acceptez notre",
  "By submitting a review you agree to our": "En envoyant un avis, vous acceptez notre",
  "and": "et",
  "No payment is taken on this website.": "Aucun paiement n'est pris sur ce site.",
  "We keep applications for up to 12 months.": "Nous conservons les candidatures jusqu'à 12 mois.",
  "Reviews are published after approval.": "Les avis sont publiés après approbation.",
  "Call +1 (506) 269-8433": "Appelez le +1 (506) 269-8433",
  "Careers — Join MAHE'S SERVICES | Metro Vancouver & Fraser Valley": "Carrières — Rejoignez MAHE'S SERVICES | Grand Vancouver et vallée du Fraser",
  "Build Your Career With MAHE'S SERVICES": "Construisez votre carrière chez MAHE'S SERVICES",
  "We're growing across Metro Vancouver and the Fraser Valley. Tell us where you'd fit and we'll be in touch as roles open up.": "Nous nous développons dans le Grand Vancouver et la vallée du Fraser. Dites-nous où vous pourriez contribuer et nous vous contacterons lorsque des postes s'ouvriront.",
  "Why MAHE'S SERVICES": "Pourquoi MAHE'S SERVICES",
  "Grow With a Company Built on Standards": "Grandissez avec une entreprise fondée sur des normes élevées",
  "Documented SOPs": "Procédures opérationnelles standard documentées",
  "Clear expectations for every task": "Des attentes claires pour chaque tâche",
  "Ongoing Training": "Formation continue",
  "Continuous employee development": "Développement continu des employés",
  "Team-First Culture": "Une culture axée sur l'équipe",
  "Long-term partnerships, internally and with clients": "Des partenariats durables, au sein de l'équipe comme avec les clients",
  "Room to Grow": "Des possibilités d'évolution",
  "A company actively expanding its coverage area": "Une entreprise qui étend activement sa zone de couverture",
  "Where We Hire": "Où nous recrutons",
  "Our Divisions": "Nos divisions",
  "We don't publish fixed job postings here — tell us your background and the area you're interested in, and we'll reach out as matching roles open up.": "Nous ne publions pas ici d'offres d'emploi fixes — indiquez-nous votre parcours et le domaine qui vous intéresse, et nous vous contacterons lorsqu'un poste correspondant sera disponible.",
  "Cleaning Teams": "Équipes de nettoyage",
  "Residential, commercial and post-construction cleaning staff.": "Personnel de nettoyage résidentiel, commercial et après construction.",
  "Drivers and coordinators for healthcare courier routes.": "Conducteurs et coordonnateurs pour les itinéraires de coursier médical.",
  "NEMT Drivers": "Conducteurs TNU",
  "Patient-centred, non-emergency medical transportation drivers.": "Conducteurs de transport médical non urgent axé sur le patient.",
  "Apply to Join Our Team": "Postulez pour rejoindre notre équipe",
  "Tell us about yourself and we'll follow up if there's a fit.": "Parlez-nous de vous et nous vous recontacterons si votre profil correspond.",
  "Division of Interest": "Division qui vous intéresse",
  "Administration / Other": "Administration / Autre",
  "Position / Role You're Interested In": "Poste / fonction qui vous intéresse",
  "Tell Us About Yourself": "Parlez-nous de vous",
  "Résumé / CV": "CV / curriculum vitae",
  "Upload your résumé or CV": "Téléversez votre CV",
  "Thank you — your application has been received.": "Merci — votre candidature a été reçue.",
  "Submit Application": "Envoyer la candidature",
  "Contact MAHE'S SERVICES — Vancouver, Surrey, Burnaby & Fraser Valley": "Contacter MAHE'S SERVICES — Vancouver, Surrey, Burnaby et vallée du Fraser",
  "Talk to the Right Team, the First Time": "Parlez à la bonne équipe dès le premier contact",
  "Choose what you need below and your request goes straight to the people who handle it.": "Choisissez ce dont vous avez besoin ci-dessous et votre demande sera directement transmise à l'équipe compétente.",
  "Cleaning Services": "Services de nettoyage",
  "Residential, commercial, institutional & post-construction": "Résidentiel, commercial, institutionnel et après construction",
  "Prescriptions, records, healthcare supply": "Ordonnances, dossiers, fournitures médicales",
  "Non-emergency patient transport": "Transport médical non urgent des patients",
  "General Inquiry": "Demande générale",
  "Partnerships, careers, anything else": "Partenariats, carrières et autres demandes",
  "Cleaning Services — Request Form": "Services de nettoyage — Formulaire de demande",
  "Tell us about the space and we'll follow up with a tailored plan.": "Parlez-nous de l'espace et nous vous recontacterons avec un plan adapté.",
  "Fields below adjust automatically based on the service you selected above.": "Les champs ci-dessous s'adaptent automatiquement au service sélectionné ci-dessus.",
  "Property Type": "Type de propriété",
  "Residential": "Résidentiel",
  "Commercial Office": "Bureau commercial",
  "Healthcare Facility": "Établissement de santé",
  "Institutional / Government": "Institutionnel / Gouvernemental",
  "Message": "Message",
  "Attach a Document or Photo": "Joindre un document ou une photo",
  "Floor plan, RFP, reference photo, or supporting document": "Plan, demande de propositions, photo de référence ou document justificatif",
  "Your request has been received. Thank you!": "Votre demande a été reçue. Merci !",
  "Send Request": "Envoyer la demande",
  "Direct Lines": "Lignes directes",
  "General Office": "Bureau général",
  "Coverage": "Zone de couverture",
  "Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge & Langley": "Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge et Langley",
  "Confidential handling": "Traitement confidentiel",
  "Standardized SOPs": "Procédures standardisées",
  "9 areas served": "9 zones desservies",
  "Flexible scheduling": "Planification flexible",
  "Serving Vancouver, Burnaby, Coquitlam, Surrey and across British Columbia. Business Registration: FM1071979.": "Au service de Vancouver, Burnaby, Coquitlam, Surrey et de toute la Colombie-Britannique. Enregistrement d'entreprise : FM1071979.",
  "Expected Response Times": "Délais de réponse prévus",
  "Request Type": "Type de demande",
  "Typical Response": "Réponse habituelle",
  "Best Way to Reach Us": "Meilleur moyen de nous joindre",
  "Within 1 business day": "Dans un délai d'un jour ouvrable",
  "Contact form or booking form": "Formulaire de contact ou de réservation",
  "Prioritized, often same-day": "Prioritaire, souvent le jour même",
  "Contact form, or call for active dispatch needs": "Formulaire de contact ou appel pour les besoins de répartition actifs",
  "Within 1–2 business days": "Dans un délai de 1 à 2 jours ouvrables",
  "Contact form": "Formulaire de contact",
  "For anything time-sensitive, call the relevant direct line above rather than waiting on a form response.": "Pour toute demande urgente, appelez la ligne directe correspondante ci-dessus plutôt que d'attendre une réponse au formulaire.",
  "Before You Reach Out": "Avant de nous contacter",
  "How fast will I hear back?": "Dans quel délai vais-je recevoir une réponse ?",
  "General inquiries are answered within one business day. Medical courier and NEMT requests are prioritized.": "Les demandes générales reçoivent une réponse dans un délai d'un jour ouvrable. Les demandes de coursier médical et de TNU sont prioritaires.",
  "Can I request an urgent, time-sensitive service?": "Puis-je demander un service urgent ?",
  "Yes — call the relevant direct line above rather than submitting the form for anything time-sensitive.": "Oui — pour toute demande urgente, appelez la ligne directe correspondante ci-dessus plutôt que d'envoyer le formulaire.",
  "Do institutions get a formal quote instead of online booking?": "Les institutions reçoivent-elles un devis officiel plutôt qu'une réservation en ligne ?",
  "Yes — select the relevant service above and mention you need a contract quote; our business development team will follow up directly.": "Oui — sélectionnez le service concerné ci-dessus et indiquez que vous avez besoin d'un devis contractuel ; notre équipe de développement des affaires vous recontactera directement.",
  "Reliable Solutions. Professional Service.": "Des solutions fiables. Un service professionnel.",
  "A Canadian Multi-Service Partner for Cleaning & Medical Logistics": "Un partenaire canadien multiservices pour le nettoyage et la logistique médicale",
  "Explore Our Divisions": "Découvrez nos divisions",
  "Serving Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge & Langley": "Desservant Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge et Langley",
  "FAQ": "FAQ",
  "Safety First": "La sécurité avant tout",
  "Standardized Procedures": "Procédures standardisées",
  "Confidentiality": "Confidentialité",
  "Long-Term Partnership": "Partenariat à long terme",
  "Our Business Sectors": "Nos secteurs d'activité",
  "Two Service Areas, One Standard of Quality": "Deux domaines de service, une seule exigence de qualité",
  "Homes and residential buildings, shopping malls, schools, hospitals, and post-construction sites.": "Maisons et bâtiments résidentiels, centres commerciaux, écoles, hôpitaux et chantiers après construction.",
  "Medical courier services and non-emergency medical transportation (NEMT) for patients and healthcare organizations.": "Services de coursier médical et de transport médical non urgent (TNU) pour les patients et les organisations de santé.",
  "Who We Are": "Qui sommes-nous ?",
  "A Multi-Service Partner Built on Trust": "Un partenaire multiservices fondé sur la confiance",
  "Read Our Full Story": "Lire notre histoire complète",
  "Why Choose Us": "Pourquoi nous choisir",
  "Built on Trust, Not Promises": "Fondé sur la confiance, pas sur les promesses",
  "Confidentiality & regulatory compliance": "Confidentialité et conformité réglementaire",
  "Private, Institutional & Healthcare Sectors": "Secteurs privé, institutionnel et de la santé",
  "Commercial Offices": "Bureaux commerciaux",
  "Property Managers": "Gestionnaires immobiliers",
  "Laboratories": "Laboratoires",
  "Municipal Governments": "Administrations municipales",
  "Educational Institutions": "Établissements d'enseignement",
  "Industrial & Warehouse Facilities": "Installations industrielles et entrepôts",
  "Retail Businesses": "Commerces de détail",
  "Newly Constructed Buildings": "Bâtiments nouvellement construits",
  "Getting Started": "Pour commencer",
  "Tell Us What You Need": "Dites-nous ce dont vous avez besoin",
  "Submit a request through our booking form or contact us directly — choose your service and area.": "Soumettez une demande via notre formulaire de réservation ou contactez-nous directement — choisissez votre service et votre zone.",
  "We Confirm & Schedule": "Nous confirmons et planifions",
  "A team member reviews your request and follows up by phone or email to confirm scope and timing.": "Un membre de l'équipe examine votre demande et vous recontacte par téléphone ou par courriel pour confirmer les besoins et les délais.",
  "Service Delivered": "Service effectué",
  "Our team completes the work following documented procedures, with a quality check before we consider it done.": "Notre équipe effectue le travail selon les procédures documentées, avec un contrôle qualité avant de le considérer comme terminé.",
  "Start a Request": "Commencer une demande",
  "What Our Clients Say": "Ce que disent nos clients",
  "We're just getting started collecting reviews —": "Nous commençons tout juste à recueillir des avis —",
  "read or share your experience here": "lisez ou partagez votre expérience ici",
  "Frequently Asked Questions": "Questions fréquemment posées",
  "What areas do you service?": "Quelles régions desservez-vous ?",
  "We currently operate across Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge, and Langley. Don't see your area?": "Nous opérons actuellement à Vancouver, Surrey, Delta, Burnaby, Coquitlam, Port Coquitlam, Port Moody, Maple Ridge et Langley. Votre région n'est pas indiquée ?",
  "Do you serve both residential and commercial clients?": "Servez-vous les clients résidentiels et commerciaux ?",
  "How do I request a service?": "Comment demander un service ?",
  "Use our": "Utilisez notre",
  "booking form": "formulaire de réservation",
  "to submit a request for any division, or": "pour soumettre une demande pour n'importe quelle division, ou",
  "contact us": "contactez-nous",
  "with questions first. A team member will follow up to confirm scope and scheduling.": "pour poser vos questions. Un membre de l'équipe vous recontactera pour confirmer les besoins et la planification.",
  "Can a family member ride along on a medical transport trip?": "Un membre de la famille peut-il accompagner le passager lors d'un transport médical ?",
  "Yes — our Non-Emergency Transport (NEMT) trips are escort-friendly, so a family member or caregiver can accompany the passenger where needed.": "Oui — nos trajets de transport médical non urgent (TNU) permettent l'accompagnement, afin qu'un membre de la famille ou un aidant puisse accompagner le passager lorsque nécessaire.",
  "Learn more": "En savoir plus",
  "Ready to Work With Us?": "Prêt à travailler avec nous ?",
  "Tell us what you need — our team will follow up with a tailored plan for your operational scale.": "Dites-nous ce dont vous avez besoin — notre équipe vous recontactera avec un plan adapté à vos besoins opérationnels.",
  "Client Reviews — MAHE'S SERVICES": "Avis des clients — MAHE'S SERVICES",
  "5 — Excellent": "5 — Excellent",
  "4 — Very Good": "4 — Très bien",
  "3 — Good": "3 — Bien",
  "2 — Fair": "2 — Passable",
  "1 — Poor": "1 — Médiocre",
  "Our Services — Cleaning & Medical Logistics | MAHE'S SERVICES": "Nos services — Nettoyage et logistique médicale | MAHE'S SERVICES",
  "Logistics Services — Medical Courier & Non-Emergency Transport (NEMT) | Metro Vancouver | MAHE'S SERVICES": "Services logistiques — Coursier médical et transport médical non urgent (TNU) | Grand Vancouver | MAHE'S SERVICES",
  "Logistics: Medical Courier & Non-Emergency Transport": "Logistique : Coursier médical et transport médical non urgent",
  "Prescriptions, medical records, healthcare documentation, medical supplies, clinical equipment and, where contractually authorized, laboratory diagnostic materials.": "Ordonnances, dossiers médicaux, documents de santé, fournitures médicales, équipements cliniques et, lorsque le contrat l'autorise, matériel de diagnostic de laboratoire.",
  "Trips carefully planned to minimize delays, with communication maintained through any unforeseen circumstances.": "Les trajets sont soigneusement planifiés pour réduire les retards, avec une communication maintenue en cas d'imprévu.",
  "Non-emergency trips such as medical appointments, dialysis, imaging, rehabilitation, specialist visits, and hospital discharges or transfers.": "Trajets non urgents tels que rendez-vous médicaux, dialyse, imagerie, réadaptation, visites chez des spécialistes et sorties ou transferts hospitaliers.",
  "Professional Cleaning Services — Vancouver, Surrey, Burnaby & Fraser Valley | MAHE'S SERVICES": "Services de nettoyage professionnel — Vancouver, Surrey, Burnaby et vallée du Fraser | MAHE'S SERVICES",
  "Types of Spaces We Clean": "Types d'espaces que nous nettoyons",
  "Choose the Type of Space to Book": "Choisissez le type d'espace à réserver",

  // ---- Final form, accessibility, and dynamic-content translations ----
  "Medical Courier — Coordination Request": "Coursier médical — Demande de coordination",
  "For healthcare facilities and referring organizations. Please avoid including patient health details in this form.": "Pour les établissements de santé et les organisations demandeuses. Veuillez éviter d'inclure des informations de santé sur les patients dans ce formulaire.",
  "Referring Facility / Organization": "Établissement / organisation demandeuse",
  "Name of hospital, clinic, or facility": "Nom de l'hôpital, de la clinique ou de l'établissement",
  "This form routes to our medical courier coordinator. For active dispatch needs, call the number at right.": "Ce formulaire est transmis à notre coordonnateur de coursiers médicaux. Pour les besoins de répartition actifs, appelez le numéro indiqué à droite.",
  "Non-Emergency Transport (NEMT) — Trip Request": "Transport médical non urgent (TNU) — Demande de trajet",
  "For patients, families and referring facilities. Please avoid including patient health details in this form.": "Pour les patients, les familles et les établissements demandeurs. Veuillez éviter d'inclure des informations de santé sur les patients dans ce formulaire.",
  "Trip Type": "Type de trajet",
  "Medical Appointment": "Rendez-vous médical",
  "Dialysis / Recurring Treatment": "Dialyse / traitement récurrent",
  "Hospital Discharge / Transfer": "Sortie / transfert hospitalier",
  "NEMT requests route directly to our transport coordinator. For active dispatch needs, call the number at right.": "Les demandes de TNU sont transmises directement à notre coordonnateur du transport. Pour les besoins de répartition actifs, appelez le numéro indiqué à droite.",
  "General inquiries are reviewed by our administration team.": "Les demandes générales sont examinées par notre équipe administrative.",
  "Topic": "Sujet",
  "Partnership": "Partenariat",
  "Media / Press": "Médias / Presse",
  "Street address, city": "Adresse, ville",
  "Describe the space, shipment, or trip need, plus any scheduling constraints.": "Décrivez l'espace, l'envoi ou le besoin de transport, ainsi que toute contrainte de planification.",
  "e.g. Residential Cleaner, Medical Courier Driver, Dispatcher": "ex. Agent de nettoyage résidentiel, conducteur de coursier médical, répartiteur",
  "Relevant experience, availability, and why you'd like to join MAHE'S SERVICES.": "Expérience pertinente, disponibilité et raisons pour lesquelles vous souhaitez rejoindre MAHE'S SERVICES.",
  "Tell us about your needs, timing, and any specific requirements.": "Parlez-nous de vos besoins, de vos délais et de toute exigence particulière.",
  "Main navigation": "Navigation principale",
  "Toggle navigation menu": "Ouvrir/fermer le menu de navigation",
  "Language / Langue": "Langue / Language",
  "Quick actions": "Actions rapides",
  "Scroll back to top": "Retour en haut",
  "MAHE'S SERVICES on Facebook": "MAHE'S SERVICES sur Facebook",
  "MAHE'S SERVICES on Instagram": "MAHE'S SERVICES sur Instagram",
  "MAHE'S SERVICES on LinkedIn": "MAHE'S SERVICES sur LinkedIn",
  "MAHE'S SERVICES logo": "Logo de MAHE'S SERVICES",
  "MAHE'S SERVICES coverage area": "Zone de couverture de MAHE'S SERVICES",
  "Professional Cleaning": "Nettoyage professionnel",
  "Logistics: Medical Courier & NEMT": "Logistique : Coursier médical et TNU",
  "Page sections": "Sections de la page",
  "Placeholder — pending confirmation": "Espace réservé — en attente de confirmation",
  "Request Type": "Type de demande",
  "Typical Response": "Réponse habituelle",
  "Best Way to Reach Us": "Meilleur moyen de nous joindre",
  "Choose a service…": "Choisissez un service…",
  "Select a type…": "Sélectionnez un type…",
  "Select your city…": "Sélectionnez votre ville…",
  "General Inquiry": "Demande générale",
  "Partnerships, careers, anything else": "Partenariats, carrières et autres demandes",

  // ---- Final common labels ----
  "Full Name": "Nom complet",
  "Email": "Courriel",
  "Phone": "Téléphone",
  "MAHE'S SERVICES — Cleaning, Medical Courier & Non-Emergency Transport in Metro Vancouver": "MAHE'S SERVICES — Nettoyage, coursier médical et transport médical non urgent à Vancouver",
  "© Copyright": "© Droits d'auteur",
};

  var AUTO_PAGE_TITLES = {
    "/about.html": "À propos — MAHE'S SERVICES",
    "/reviews.html": "Avis des clients — MAHE'S SERVICES",
    "/services/index.html": "Nos services — MAHE'S SERVICES",
    "/services/professional-cleaning.html": "Nettoyage professionnel — MAHE'S SERVICES",
    "/services/logistics.html": "Logistique — MAHE'S SERVICES",
    "/": "MAHE'S SERVICES — Nettoyage, coursier médical et transport médical non urgent à Vancouver",
    "/index.html": "MAHE'S SERVICES — Nettoyage, coursier médical et transport médical non urgent à Vancouver",
    "/contact.html": "Contacter MAHE'S SERVICES — Vancouver, Surrey, Burnaby et vallée du Fraser",
    "/booking.html": "Réserver un service — MAHE'S SERVICES",
    "/careers.html": "Carrières — MAHE'S SERVICES",
    "/booking-success.html": "Demande reçue — MAHE'S SERVICES",
    "/404.html": "Page introuvable — MAHE'S SERVICES",
    "/privacy.html": "Politique de confidentialité — MAHE'S SERVICES",
    "/cookies.html": "Avis sur les témoins (cookies) — MAHE'S SERVICES",
    "/terms.html": "Conditions générales — MAHE'S SERVICES"
  };

  var STORAGE_KEY = "mahe_lang";

  function currentLang() {
    return localStorage.getItem(STORAGE_KEY) || "en";
  }

  var autoOriginals = new WeakMap();

  function normalizeText(s) {
    return (s || "").replace(/\s+/g, " ").trim();
  }

  function applyAutoFrench(lang) {
    var walker = document.createTreeWalker(
      document.body,
      NodeFilter.SHOW_TEXT,
      {
        acceptNode: function (node) {
          if (!node.nodeValue || !normalizeText(node.nodeValue)) return NodeFilter.FILTER_REJECT;
          var parent = node.parentElement;
          if (!parent || /^(SCRIPT|STYLE|NOSCRIPT|CODE|PRE)$/i.test(parent.tagName)) {
            return NodeFilter.FILTER_REJECT;
          }
          return NodeFilter.FILTER_ACCEPT;
        }
      }
    );

    var node;
    while ((node = walker.nextNode())) {
      if (lang === "en") {
        if (autoOriginals.has(node)) node.nodeValue = autoOriginals.get(node);
        continue;
      }

      var english = normalizeText(node.nodeValue);
      var french = AUTO_FR[english];
      if (!french) continue;

      if (!autoOriginals.has(node)) autoOriginals.set(node, node.nodeValue);
      var original = autoOriginals.get(node);
      var leading = (original.match(/^\s*/) || [""])[0];
      var trailing = (original.match(/\s*$/) || [""])[0];
      node.nodeValue = leading + french + trailing;
    }
  }

  var attrOriginals = new WeakMap();

  function applyTranslatedAttributes(lang) {
    var attrs = ["placeholder", "title", "aria-label", "alt"];
    document.querySelectorAll("*").forEach(function (el) {
      attrs.forEach(function (attr) {
        var value = el.getAttribute(attr);
        if (!value) return;
        if (lang === "en") {
          var originals = attrOriginals.get(el);
          if (originals && Object.prototype.hasOwnProperty.call(originals, attr)) el.setAttribute(attr, originals[attr]);
          return;
        }
        var french = AUTO_FR[normalizeText(value)];
        if (!french) return;
        var originals = attrOriginals.get(el) || {};
        if (!Object.prototype.hasOwnProperty.call(originals, attr)) originals[attr] = value;
        attrOriginals.set(el, originals);
        el.setAttribute(attr, french);
      });
    });
  }

  function applyPageTitle(lang) {
    if (lang !== "fr") return;
    var path = window.location.pathname.replace(/\\/g, "/");
    var title = Object.keys(AUTO_PAGE_TITLES).reduce(function (found, key) {
      return found || (path.endsWith(key) ? AUTO_PAGE_TITLES[key] : null);
    }, null);
    if (title) {
      if (!document.documentElement.hasAttribute("data-i18n-title-original")) {
        document.documentElement.setAttribute("data-i18n-title-original", document.title);
      }
      document.title = title;
    }
  }

  function restorePageTitle(lang) {
    if (lang === "en" && document.documentElement.hasAttribute("data-i18n-title-original")) {
      document.title = document.documentElement.getAttribute("data-i18n-title-original");
    }
  }

  function applyLang(lang) {
    document.documentElement.setAttribute("lang", lang);
    var dict = TRANSLATIONS[lang] || {};
    document.querySelectorAll("[data-i18n]").forEach(function (el) {
      var key = el.getAttribute("data-i18n");
      if (lang === "en") {
        if (el.hasAttribute("data-i18n-original")) {
          el.textContent = el.getAttribute("data-i18n-original");
        }
        return;
      }
      if (!el.hasAttribute("data-i18n-original")) {
        el.setAttribute("data-i18n-original", el.textContent);
      }
      if (dict[key]) el.textContent = dict[key];
    });
    document.querySelectorAll("[data-i18n-placeholder]").forEach(function (el) {
      var key = el.getAttribute("data-i18n-placeholder");
      if (lang === "en") {
        if (el.hasAttribute("data-i18n-ph-original")) {
          el.setAttribute("placeholder", el.getAttribute("data-i18n-ph-original"));
        }
        return;
      }
      if (!el.hasAttribute("data-i18n-ph-original")) {
        el.setAttribute("data-i18n-ph-original", el.getAttribute("placeholder") || "");
      }
      if (dict[key]) el.setAttribute("placeholder", dict[key]);
    });
    // Translate untagged page content too (About, Reviews and Service pages).
    // This preserves icons/markup because only text nodes are changed.
    applyAutoFrench(lang);
    applyTranslatedAttributes(lang);
    applyPageTitle(lang);
    restorePageTitle(lang);

    document.querySelectorAll(".lang-btn").forEach(function (btn) {
      var active = btn.getAttribute("data-lang") === lang;
      btn.classList.toggle("active", active);
      btn.setAttribute("aria-pressed", active ? "true" : "false");
    });
  }

  function setLang(lang) {
    localStorage.setItem(STORAGE_KEY, lang);
    applyLang(lang);
  }

  document.addEventListener("DOMContentLoaded", function () {
    applyLang(currentLang());
    document.querySelectorAll(".lang-btn").forEach(function (btn) {
      btn.addEventListener("click", function () {
        setLang(btn.getAttribute("data-lang"));
      });
    });

    // Contact/booking forms create some labels and placeholders dynamically.
    // Translate newly inserted nodes automatically when French is active.
    if (window.MutationObserver) {
      var observer = new MutationObserver(function () {
        if (currentLang() === "fr") {
          applyAutoFrench("fr");
          applyTranslatedAttributes("fr");
        }
      });
      observer.observe(document.body, { childList: true, subtree: true });
    }
  });
})();
