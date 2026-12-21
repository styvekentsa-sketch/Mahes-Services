<?php
/**
 * MAHE'S SERVICES — service division registry.
 * Source of truth: MAHE'S SERVICES Corporate Profile, Volume 1 (2026 Edition),
 * plus client-supplied scope revision (2026-09-03): Light Property
 * Maintenance is discontinued; Logistics is limited to Medical Courier and
 * Non-Emergency Transport (NEMT) — general commercial/TDG transport is no
 * longer offered.
 * No pricing is included — the corporate profile does not specify rates,
 * and service scope is quote-based, not fixed-price. Do not add invented
 * base prices here; if the business later publishes rate cards, add a
 * clearly-sourced 'price_note' field instead of a numeric base_price.
 */

// The municipalities MAHE'S SERVICES currently operates in. Single source
// of truth for PHP-side code (e.g. a future booking form's area dropdown);
// the front-end HTML keeps its own copy in _tools/_build.py::SERVICE_AREAS
// until the site migrates to server-rendered PHP includes.
const MAHE_SERVICE_AREAS = [
    'Vancouver', 'Surrey', 'Delta', 'Burnaby', 'Coquitlam',
    'Port Coquitlam', 'Port Moody', 'Maple Ridge', 'Langley',
];

// The individual cleaning "spaces" offered under Professional Cleaning.
// Each renders as its own clickable card on the Cleaning page, linking
// straight into the booking form with this type pre-filled.
const MAHE_CLEANING_TYPES = [
    'homes' => [
        'label' => 'Homes &amp; Residential Buildings',
        'icon' => 'bi-house-heart-fill',
        'desc' => 'Houses, apartments, condominiums and rental properties — one-time or recurring.',
    ],
    'malls' => [
        'label' => 'Shopping Malls',
        'icon' => 'bi-bag-check-fill',
        'desc' => 'Common areas, entryways, washrooms and high-traffic retail spaces.',
    ],
    'schools' => [
        'label' => 'Schools',
        'icon' => 'bi-mortarboard-fill',
        'desc' => 'Classrooms, hallways, gymnasiums and shared spaces at schools, colleges and universities.',
    ],
    'hospitals' => [
        'label' => 'Hospitals',
        'icon' => 'bi-hospital-fill',
        'desc' => 'Healthcare-grade cleaning for hospitals, medical clinics and rehabilitation facilities.',
    ],
    'post_construction' => [
        'label' => 'Post-Construction Sites',
        'icon' => 'bi-building-add',
        'desc' => 'End-of-construction cleaning — dust and debris removal, surface, window and floor prep before occupancy.',
    ],
    'other' => [
        'label' => 'Other Similar Spaces',
        'icon' => 'bi-grid-fill',
        'desc' => "Offices, restaurants, government and municipal facilities, and other spaces not listed above.",
    ],
];

return [
    'cleaning' => [
        'slug' => 'cleaning',
        'name' => 'Professional Cleaning',
        'division_name' => "MAHE'S CLEANING",
        'icon' => 'bi-house-heart-fill',
        'page' => 'services/professional-cleaning.html',
        'summary' => 'Cleaning for homes and residential buildings, shopping malls, schools, hospitals, post-construction sites and other similar spaces.',
        'types' => MAHE_CLEANING_TYPES,
    ],
    'medical_courier' => [
        'slug' => 'medical_courier',
        'name' => 'Medical Courier',
        'division_name' => "MAHE'S MEDICAL COURIER",
        'icon' => 'bi-heart-pulse-fill',
        'page' => 'services/logistics.html#medical-courier',
        'summary' => 'Secure transport of prescriptions, medical records, healthcare documentation, medical supplies and clinical equipment.',
        'target_clients' => ['Hospitals', 'Health Authorities', 'Medical Clinics', 'Laboratories', 'Pharmacies', 'Long-Term Care Facilities'],
    ],
    'nemt' => [
        'slug' => 'nemt',
        'name' => 'Non-Emergency Transport (NEMT)',
        'division_name' => "MAHE'S NEMT",
        'icon' => 'bi-truck',
        'page' => 'services/logistics.html#nemt',
        'summary' => 'Non-emergency medical transportation to appointments, dialysis, imaging and rehabilitation, with dignity and safety.',
        'target_clients' => ['Hospitals', 'Health Authorities', 'Medical Clinics', 'Rehabilitation Facilities', 'Long-Term Care Facilities', 'Assisted Living Facilities'],
    ],
];
