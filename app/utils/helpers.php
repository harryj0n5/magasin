<?php
// Petites fonctions utilisables directement dans les vues.

/** Échappe une valeur avant de l'afficher en HTML (protection XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Affiche un prix en Ariary : 150000 -> "150 000 Ar". */
function money(int $amount): string
{
    return number_format($amount, 0, ',', "\u{202F}") . ' Ar';
}

/** Construit une adresse avec sa query string : query_url('/produits', ['page' => 2]) -> "/produits?page=2". */
function query_url(string $path, array $query): string
{
    return $query ? $path . '?' . http_build_query($query) : $path;
}

/** Date lisible : "2026-12-08 14:03:00" -> "08/12/2026 14:03" (les dates sont stockées en UTC). */
function date_fr(?string $date): string
{
    $time = $date ? strtotime($date . ' UTC') : false;
    return $time ? gmdate('d/m/Y H:i', $time) : '—';
}

/** Petites icônes SVG du menu (contenu fixe et sûr : à afficher sans échappement). */
function icon(string $name): string
{
    $paths = [
        'dashboard'  => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'box'        => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        'trash'      => '<path d="M4 7h16M10 11v6M14 11v6"/><path d="M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'tag'        => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="8.5" r="1.2"/>',
        'cart'       => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M3 4h2.5l2.2 11h10.6L20.5 8H6.2"/>',
        'truck'      => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>',
        'bell'       => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4l2-2Z"/><path d="M10 21h4"/>',
        'logout'     => '<path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . ($paths[$name] ?? '') . '</svg>';
}
