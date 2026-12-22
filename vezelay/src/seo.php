<?php
declare(strict_types=1);

/** Verhalen die als pagina op de site staan: nummer van de nieuwsbrief => foto bovenaan en adres per taal. */
const STORY_PAGES = [
    5 => ['nb-magdalena', ['nl' => 'maria-magdalena-vezelay', 'en' => 'mary-magdalene-vezelay', 'de' => 'maria-magdalena-vezelay', 'fr' => 'marie-madeleine-vezelay']],
    2 => ['nb-dorp', ['nl' => 'marc-meneau-l-esperance', 'en' => 'marc-meneau-l-esperance', 'de' => 'marc-meneau-l-esperance', 'fr' => 'marc-meneau-l-esperance']],
    4 => ['nb-hout', ['nl' => 'houtvlotten-cure-morvan', 'en' => 'timber-rafting-cure-morvan', 'de' => 'floesserei-cure-morvan', 'fr' => 'flottage-du-bois-cure-morvan']],
    1 => ['nb-grot', ['nl' => 'geschiedenis-saint-pere', 'en' => 'history-of-saint-pere', 'de' => 'geschichte-saint-pere', 'fr' => 'histoire-de-saint-pere']],
    3 => ['nb-arthur', ['nl' => 'koning-arthur-avallon', 'en' => 'king-arthur-avallon', 'de' => 'koenig-artus-avallon', 'fr' => 'roi-arthur-avallon']],
];
/** Tips over de streek: onderwerp => foto op de pagina, foto voor het delen, adres per taal. */
const TIP_PAGES = [
    'do' => ['zomer', 'zomer', ['nl' => 'wat-te-doen', 'en' => 'things-to-do', 'de' => 'unternehmungen', 'fr' => 'que-faire']],
    'village' => ['r-steeg', 'nb-dorp', ['nl' => 'saint-pere', 'en' => 'saint-pere', 'de' => 'saint-pere', 'fr' => 'saint-pere']],
    'eat' => ['r-terras', 'r-terras', ['nl' => 'restaurants-vezelay', 'en' => 'restaurants-vezelay', 'de' => 'restaurants-vezelay', 'fr' => 'restaurants-vezelay']],
    'canoe' => ['kano', 'k-kano', ['nl' => 'kanoen-op-de-cure', 'en' => 'canoeing-on-the-cure', 'de' => 'kanufahren-auf-der-cure', 'fr' => 'canoe-sur-la-cure']],
    'kids' => ['kinderen-kano', 'k-dammen', ['nl' => 'vezelay-met-kinderen', 'en' => 'vezelay-with-children', 'de' => 'vezelay-mit-kindern', 'fr' => 'vezelay-avec-des-enfants']],
    'walk' => ['pad', 'pad', ['nl' => 'wandelen-vezelay', 'en' => 'walks-around-vezelay', 'de' => 'wandern-vezelay', 'fr' => 'randonnees-vezelay']],
    'pilgrim' => ['schelp', 'luchtfoto', ['nl' => 'pelgrimsroute-vezelay', 'en' => 'way-of-st-james-vezelay', 'de' => 'jakobsweg-vezelay', 'fr' => 'chemin-de-saint-jacques-vezelay']],
    'market' => ['wijngaard', 'k-wijngaard', ['nl' => 'markten-vezelay', 'en' => 'markets-vezelay', 'de' => 'maerkte-vezelay', 'fr' => 'marches-vezelay']],
    'dog' => ['bospad', 'k-bospad', ['nl' => 'met-de-hond', 'en' => 'with-your-dog', 'de' => 'mit-hund', 'fr' => 'avec-un-chien']],
];
/** De vermelding van de huizen op Google Maps, dezelfde als bij de reviews. */
const GOOGLE_PLACE = 'https://www.google.com/maps?cid=14114149344794203521';
const OG_PHOTO = ['26' => 'r-terras', '28' => 'v-achtertuin', 'vezelay' => 'luchtfoto', 'area' => 'pad', 'practical' => 'ochtend'];

/** Kop waarin Saint-Père niet halverwege afbreekt. */
function kop(string $s): string { return str_replace('Saint-Père', '<span class="nw">Saint-Père</span>', e($s)); }
function story_url(int $n, ?string $l = null): string { $l ??= lang(); return url("$l/" . SLUGS[$l]['stories'] . '/' . STORY_PAGES[$n][1][$l]); }
function tip_url(string $k, ?string $l = null): string { $l ??= lang(); return url("$l/" . SLUGS[$l]['area'] . '/' . TIP_PAGES[$k][2][$l]); }
/** Bedragen, marktdagen en openingstijden voor in de tips. De dagen en tijden staan bij Praktisch. */
function tip_vars(?string $l = null): array { return price_vars() + ['market' => t('prac.market.t', [], $l), 'shop' => t('prac.shop.t', [], $l)]; }
function full(string $u): string { return rtrim(setting('site_url'), '/') . substr($u, strlen(base())); }
/** Het verhaal zonder aanhef. Stukjes die alleen in de mail horen, staan als {mail|tekst|} in de tekst. */
function story_text(int $n): string {
    $s = trim(preg_split('/\R\s*\R/', t("story.$n.body", ['name' => '', 'mail' => 0]), 2)[1] ?? '');
    if (($x = t("story.$n.web")) !== "story.$n.web") $s .= "\n\n$x"; // extra stuk dat niet in de mail staat
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}
function story_photo(string $f, string $alt, bool $first = false): string {
    $p = ROOT . "/public/assets/mail/$f.jpg"; if (!is_file($p)) return ''; [$w, $h] = getimagesize($p);
    return '<img src="' . e(url("assets/mail/$f.jpg")) . "\" width=\"$w\" height=\"$h\" alt=\"" . e($alt) . '"' . ($first ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
}
function story_html(int $n): string {
    $o = '';
    foreach (preg_split('/\R\s*\R/', story_text($n)) as $b) {
        $b = trim($b); if ($b === '') continue;
        if (preg_match(MAIL_FIG, $b, $m)) { $u = ($m[3] ?? '') ?: url("assets/mail/$m[1].jpg"); $o .= '<figure><a href="' . e($u) . '">' . story_photo($m[1], $m[2] ?? '') . '</a><figcaption>' . e($m[2] ?? '') . '</figcaption></figure>'; }
        elseif (str_starts_with($b, '## ')) $o .= '<h2>' . e(substr($b, 3)) . '</h2>';
        elseif (preg_match('#^(.{1,60}?) *:\R(https?://\S+)$#u', $b, $m)) $o .= '<p><a class="more" href="' . e($m[2]) . '" rel="noopener">' . e($m[1]) . '</a></p>';
        else $o .= rich($b);
    }
    return $o;
}
/** Titel en omschrijving zoals Google ze toont. */
function seo_text(?string $page, int|string|null $story, string $what): string {
    $k = $story ? 'seo.' . (is_int($story) ? "story$story" : "tip-$story") . ".$what" : "seo.$page.$what"; $s = t($k); return $s === $k ? '' : $s;
}
/** Gegevens voor zoekmachines (schema.org). */
function seo_data(?string $page, int|string|null $story, string $url, string $img, string $name = ''): string {
    $l = lang(); $home = full(url("$l/")); $adr = fn(string $nr) => ['@type' => 'PostalAddress', 'streetAddress' => "$nr Rue du Colombier", 'postalCode' => '89450', 'addressLocality' => 'Saint-Père', 'addressRegion' => 'Bourgogne-Franche-Comté', 'addressCountry' => 'FR'];
    $owner = ['@type' => 'Person', 'name' => 'Koert van der Velde']; $g = []; $trail = [];
    if ($page === 'home') {
        $g[] = ['@type' => 'WebSite', '@id' => full(url('')) . '#site', 'url' => full(url('')), 'name' => t('seo.name'), 'alternateName' => 'vezelay.eu', 'inLanguage' => array_keys(LANGS)];
        $low = price_range();
        $g[] = ['@type' => 'LodgingBusiness', '@id' => full(url('')) . '#huizen', 'name' => t('seo.name'), 'description' => seo_text('home', null, 'desc'), 'url' => $home, 'image' => $img, 'telephone' => setting('phone'), 'email' => setting('email'), 'address' => $adr('26-28'), 'geo' => ['@type' => 'GeoCoordinates', 'latitude' => 47.461915, 'longitude' => 3.764058], 'hasMap' => GOOGLE_PLACE, 'sameAs' => [GOOGLE_PLACE], 'founder' => $owner, 'checkinTime' => '15:00', 'checkoutTime' => '10:00', 'currenciesAccepted' => 'EUR', 'availableLanguage' => array_keys(LANGS)]
            + ($low ? ['priceRange' => money($low[0]) . ' - ' . money($low[1])] : []);
    } elseif (isset(HOUSES[$page ?? ''])) {
        $g[] = ['@type' => 'VacationRental', '@id' => $url . '#huis', 'identifier' => "vezelay-$page", 'name' => house_name($page) . ', ' . t('seo.name'), 'description' => seo_text($page, null, 'desc'), 'url' => $url, 'telephone' => setting('phone'), 'address' => $adr($page), 'checkinTime' => '15:00', 'checkoutTime' => '10:00', 'knowsLanguage' => array_keys(LANGS),
            'image' => array_map(fn($p) => full(url($p['file'] . '-1800.webp')), array_slice(photos($page), 0, 12)),
            'containsPlace' => ['@type' => 'Accommodation', 'additionalType' => 'EntirePlace', 'occupancy' => ['@type' => 'QuantitativeValue', 'maxValue' => (int)setting('max_people')], 'amenityFeature' => array_map(fn($x) => ['@type' => 'LocationFeatureSpecification', 'name' => $x, 'value' => true], ['kitchen', 'wifi', 'fireplace', $page === '26' ? 'patio' : 'outdoorGrill'])]];
        if (count($p = explode(',', setting("geo_$page"))) === 2) { $g[0]['latitude'] = (float)$p[0]; $g[0]['longitude'] = (float)$p[1]; }
    } elseif ($page === 'faq') {
        $q = []; foreach (faq_items() as $list) foreach ($list as $x) $q[] = ['@type' => 'Question', 'name' => $x['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => rich($x['a'])]];
        $g[] = ['@type' => 'FAQPage', 'mainEntity' => $q];
    } elseif (is_int($story)) $g[] = ['@type' => 'Article', 'headline' => t("story.$story.head"), 'description' => seo_text($page, $story, 'desc'), 'image' => $img, 'inLanguage' => $l, 'mainEntityOfPage' => $url, 'author' => $owner];
    if ($page !== 'home') { $trail[] = [t('seo.name'), $home]; if ($story) $trail[] = is_int($story) ? [t('stories.title'), full(page_url('stories'))] : [t('area.title'), full(page_url('area'))]; $trail[] = [$story ? t((is_int($story) ? 'story' : 'tip') . ".$story.head") : (isset(HOUSES[$page ?? '']) ? house_name($page) : explode(' | ', seo_text($page, null, 'title') ?: $name)[0]), $url];
        $g[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $x[0], 'item' => $x[1]], $trail, array_keys($trail))]; }
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $g], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}
/** Alle pagina's met hun adres per taal, voor de sitemap. */
function sitemap(): string {
    $sets = []; foreach (array_keys(SLUGS['nl']) as $p) $sets[] = array_combine(array_keys(LANGS), array_map(fn($l) => full(page_url((string)$p, $l)), array_keys(LANGS)));
    foreach (array_keys(STORY_PAGES) as $n) $sets[] = array_combine(array_keys(LANGS), array_map(fn($l) => full(story_url($n, $l)), array_keys(LANGS)));
    foreach (array_keys(TIP_PAGES) as $n) $sets[] = array_combine(array_keys(LANGS), array_map(fn($l) => full(tip_url($n, $l)), array_keys(LANGS)));
    $o = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
    foreach ($sets as $set) { $alt = ''; foreach ($set as $l => $u) $alt .= '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . e($u) . '"/>'; foreach ($set as $u) $o .= '<url><loc>' . e($u) . '</loc>' . $alt . '</url>'; }
    return $o . '</urlset>';
}

/** Pagina's van de oude WordPress-site => pagina of tip waar dat nu staat. */
const OLD_PAGES = [
    'nl' => ['doen' => 'do', 'eten' => 'eat', 'wandelen' => 'walk', 'kanoen' => 'canoe', 'markten' => 'market', 'ov' => 'practical#train', 'auto' => 'practical#car', 'bereikbaarheid' => 'practical#car', 'inhoud/De reis.pdf' => 'practical#car', 'inhoud/89_guide de pêche dans l\'Yonne_2011.pdf' => 'do', 'wp-content/uploads/2018/11/Vertrek-28.pdf' => 'practical#house', 'wp-content/plugins/helpie-faq' => 'faq',
        'faq/boodschappen' => 'market', 'faq/boodschappen-2' => 'market', 'faq/yours-first-faq-question' => 'practical#car', 'faq/parkeren' => 'practical#car', 'faq/dammen-bouwen-in-de-rivier' => 'kids', 'faq/ziekte-en-ongeval' => 'practical#health', 'faq/zwemmen' => 'area#swim'],
    'en' => ['vezelay' => 'vezelay', 'sabbatical' => 'vezelay', 'whattodo' => 'do', 'walking' => 'walk', 'canoeing' => 'canoe', 'biking' => 'area#bike', 'swimming' => 'area#swim', 'eat' => 'eat', 'schatten' => 'area#nature', 'rest' => 'area#nature', '26info' => '26', '28info' => '28', 'departure' => 'practical', 'search-availability' => 'book', 'search-results' => 'book'],
    'de' => ['vezelay' => 'vezelay', 'sabbatical' => 'vezelay', 'wastun' => 'do', 'wandern' => 'walk', 'kanufahren' => 'canoe', 'radfahren' => 'area#bike', 'schwimmen' => 'area#swim', 'essen' => 'eat', 'schatten' => 'area#nature', 'ausserdem' => 'area#nature', '26info' => '26', '28info' => '28', 'abreise' => 'practical', 'suchergebnisse' => 'book', 'verfuegbarkeitsuche' => 'book', 'unterkuenfte' => 'home'],
    'fr' => ['vezelay' => 'vezelay', 'sabbatical' => 'vezelay', 'quoifaire' => 'do', 'promener' => 'walk', 'canoe' => 'canoe', 'velo' => 'area#bike', 'nager' => 'area#swim', 'manger' => 'eat', 'schatten' => 'area#nature', 'ailleurs' => 'area#nature', '26info' => '26', '28info' => '28', 'depart' => 'practical', 'manuel28' => 'practical', 'zoekresultaten' => 'book', 'accommodaties' => 'home'],
];
function old_page(string $path): ?string {
    $l = ['e/' => 'en', 'd/' => 'de', 'f/' => 'fr'][substr($path, 0, 2)] ?? 'nl'; $p = $l === 'nl' ? $path : substr($path, 2);
    $to = OLD_PAGES[$l][$p] ?? (preg_match('#^(faq/|wp-content/plugins/helpie-faq)#', $p) ? 'faq' : null); if ($to === null) return null;
    [$k, $a] = explode('#', $to) + [1 => '']; return (isset(TIP_PAGES[$k]) ? tip_url($k, $l) : page_url($k, $l)) . ($a !== '' ? "#$a" : '');
}
