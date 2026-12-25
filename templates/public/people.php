<?php
declare(strict_types=1);

/**
 * Ilustraciones originales (SVG en línea) de personas y mascotas usando el tag CERCA.
 * Se usan mientras el dueño no cargue fotos reales (site_content land_photo_N).
 * $kind: child | elder | teen | pet | adult
 */
function person_art(string $kind, string $label = ''): string
{
    $tag = '<g class="art-tag"><rect x="128" y="150" width="26" height="34" rx="8" fill="#def29a" stroke="#193e3c" stroke-width="2"/><path d="M135 163a8 8 0 0 1 12 0m-9 4a4 4 0 0 1 6 0" stroke="#193e3c" stroke-width="2" fill="none" stroke-linecap="round"/><circle cx="141" cy="174" r="2" fill="#193e3c"/></g>';
    $skin = ['child' => '#f2c7a5', 'elder' => '#e8bd9b', 'teen' => '#c98f68', 'adult' => '#a96f4c'][$kind] ?? '#f2c7a5';
    $body = '';
    switch ($kind) {
        case 'child':
            $body = '<path d="M40 240c0-42 26-62 60-62s60 20 60 62Z" fill="#f4a261"/>'
                . '<rect x="90" y="150" width="20" height="30" rx="8" fill="' . $skin . '"/>'
                . '<circle cx="100" cy="112" r="40" fill="' . $skin . '"/>'
                . '<path d="M58 106c0-34 20-48 44-48s42 14 40 48c-10-14-22-20-42-20s-32 6-42 20Z" fill="#5a3a24"/>'
                . '<circle cx="86" cy="114" r="4" fill="#193e3c"/><circle cx="114" cy="114" r="4" fill="#193e3c"/><path d="M90 130q10 8 20 0" stroke="#193e3c" stroke-width="3" fill="none" stroke-linecap="round"/>'
                . '<circle cx="78" cy="126" r="5" fill="#f08a7a" opacity=".5"/><circle cx="122" cy="126" r="5" fill="#f08a7a" opacity=".5"/>';
            break;
        case 'elder':
            $body = '<path d="M30 240c0-44 28-64 70-64s70 20 70 64Z" fill="#6c8f7f"/><path d="M100 178v62" stroke="#4d6f60" stroke-width="3"/>'
                . '<rect x="88" y="148" width="24" height="32" rx="9" fill="' . $skin . '"/>'
                . '<circle cx="100" cy="108" r="40" fill="' . $skin . '"/>'
                . '<path d="M60 104c-2-30 18-50 42-50 26 0 42 20 38 50-6-18-14-26-40-26s-34 8-40 26Z" fill="#e4e6e3"/>'
                . '<g fill="none" stroke="#193e3c" stroke-width="3"><circle cx="84" cy="112" r="11"/><circle cx="116" cy="112" r="11"/><path d="M95 112h10"/></g>'
                . '<circle cx="84" cy="112" r="3" fill="#193e3c"/><circle cx="116" cy="112" r="3" fill="#193e3c"/><path d="M89 134q11 8 22 0" stroke="#193e3c" stroke-width="3" fill="none" stroke-linecap="round"/>';
            break;
        case 'teen':
            $body = '<path d="M34 240c0-44 28-64 66-64s66 20 66 64Z" fill="#8e7cc3"/>'
                . '<rect x="88" y="148" width="24" height="32" rx="9" fill="' . $skin . '"/>'
                . '<circle cx="100" cy="108" r="40" fill="' . $skin . '"/>'
                . '<path d="M60 104c0-32 18-46 42-46s40 14 38 46c-6-12-12-22-40-22s-34 10-40 22Z" fill="#2b2118"/>'
                . '<path d="M56 108a44 44 0 0 1 88 0" fill="none" stroke="#193e3c" stroke-width="7" stroke-linecap="round"/><rect x="48" y="102" width="14" height="26" rx="7" fill="#193e3c"/><rect x="138" y="102" width="14" height="26" rx="7" fill="#193e3c"/>'
                . '<circle cx="86" cy="112" r="4" fill="#193e3c"/><circle cx="114" cy="112" r="4" fill="#193e3c"/><path d="M91 131q9 6 18 0" stroke="#193e3c" stroke-width="3" fill="none" stroke-linecap="round"/>';
            break;
        case 'pet':
            $body = '<path d="M46 240c0-34 22-54 54-54s54 20 54 54Z" fill="#d9a066"/>'
                . '<path d="M56 78c-22-4-30 22-24 44 4 14 16 14 22 4Z" fill="#8a5a2b"/><path d="M144 78c22-4 30 22 24 44-4 14-16 14-22 4Z" fill="#8a5a2b"/>'
                . '<ellipse cx="100" cy="118" rx="46" ry="48" fill="#e5b57d"/><ellipse cx="100" cy="138" rx="24" ry="19" fill="#f6dcb8"/>'
                . '<ellipse cx="100" cy="130" rx="9" ry="6.5" fill="#2b2118"/><path d="M100 136v8m-9 0q9 7 18 0" stroke="#2b2118" stroke-width="3" fill="none" stroke-linecap="round"/>'
                . '<circle cx="80" cy="106" r="5" fill="#2b2118"/><circle cx="120" cy="106" r="5" fill="#2b2118"/>'
                . '<path d="M64 166q36 22 72 0" stroke="#e5484d" stroke-width="9" fill="none" stroke-linecap="round"/>';
            break;
        default:   // adult
            $body = '<path d="M30 240c0-44 28-64 70-64s70 20 70 64Z" fill="#2a9d8f"/>'
                . '<rect x="88" y="148" width="24" height="32" rx="9" fill="' . $skin . '"/>'
                . '<path d="M54 118c-8-44 14-66 46-66s54 22 46 66c-4-26-16-38-46-38s-42 12-46 38Z" fill="#3b2a20"/>'
                . '<circle cx="100" cy="108" r="38" fill="' . $skin . '"/>'
                . '<path d="M62 100c10-22 26-30 40-30 18 0 32 10 38 30-14-12-26-16-40-16s-24 4-38 16Z" fill="#3b2a20"/>'
                . '<circle cx="86" cy="112" r="4" fill="#193e3c"/><circle cx="114" cy="112" r="4" fill="#193e3c"/><path d="M89 128q11 9 22 0" stroke="#193e3c" stroke-width="3" fill="none" stroke-linecap="round"/>';
    }
    $aria = $label !== '' ? 'role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '"' : 'aria-hidden="true"';
    return '<svg class="person-art" viewBox="0 0 200 240" ' . $aria . ' xmlns="http://www.w3.org/2000/svg"><circle cx="100" cy="120" r="92" fill="#fff" opacity=".35"/>' . $body . $tag . '</svg>';
}
