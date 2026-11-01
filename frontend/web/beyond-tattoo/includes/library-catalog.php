<?php
declare(strict_types=1);

function bt_library_collections(): array
{
    return [
        'divine-realism' => [
            'name' => 'Divine Realism',
            'count' => 10,
            'dates' => 'Jul 14–26, 2026',
            'image' => 'assets/img/storefront/collection-divine.webp',
            'description' => 'Biblical portraiture, angels and sacred iconography composed for black-and-grey realism.',
            'stencils' => [
                ['Celestial Rose', '2026-07-14'],
                ['Christ Portrait', '2026-07-16'],
                ['Sacred Heart', '2026-07-18'],
                ['Archangel Michael', '2026-07-19'],
                ['Praying Hands & Rosary', '2026-07-20'],
                ['Dove & Radiant Cross', '2026-07-22'],
                ['Cherub & Clouds', '2026-07-23'],
                ['Gates of Heaven', '2026-07-24'],
                ['Crown & Cross', '2026-07-25'],
                ['Angel of Light', '2026-07-26'],
            ],
        ],
        'beyond-ancient' => [
            'name' => 'Beyond Ancient', 'count' => 12, 'dates' => 'Jul 27–Aug 7, 2026',
            'image' => 'assets/img/storefront/collection-ancient.webp',
            'description' => 'Egyptian gods, royal portraits and sacred symbols framed with ornamental hieroglyphic detail.',
            'stencils' => [
                ['Ancient Sentinel', '2026-07-27'], ['Solar Eye Motif', '2026-07-28'], ['Pharaoh Portrait', '2026-07-29'], ['Sacred Scarab', '2026-07-30'],
                ['Sekhmet', '2026-07-31'], ['Isis', '2026-08-01'], ['Pyramid Gateway', '2026-08-02'], ['Osiris', '2026-08-03'],
                ['Bastet', '2026-08-04'], ['Egyptian Sacred Symbols', '2026-08-05'], ['Hieroglyphic Guardian', '2026-08-06'], ['Ornamental Egyptian Frame', '2026-08-07'],
            ],
        ],
        'japanese-legends' => [
            'name' => 'Japanese Legends', 'count' => 15, 'dates' => 'Aug 8–22, 2026',
            'image' => 'assets/img/storefront/collection-japanese.webp',
            'description' => 'Masks, warriors, animals and mythological figures shaped for flowing Japanese compositions.',
            'stencils' => [
                ['Hannya Mask', '2026-08-08'], ['Oni Warrior', '2026-08-09'], ['Japanese Dragon', '2026-08-10'], ['Koi & Lotus', '2026-08-11'],
                ['Samurai Portrait', '2026-08-12'], ['Geisha & Fan', '2026-08-13'], ['Japanese Tiger', '2026-08-14'], ['Snake & Chrysanthemum', '2026-08-15'],
                ['Peony Arrangement', '2026-08-16'], ['Great Wave', '2026-08-17'], ['Temple Guardian', '2026-08-18'], ['Kitsune Mask', '2026-08-19'],
                ['Phoenix', '2026-08-20'], ['Raijin', '2026-08-21'], ['Nio Guardians', '2026-08-22'],
            ],
        ],
        'dark-realism' => [
            'name' => 'Dark Realism', 'count' => 18, 'dates' => 'Aug 23–Sep 9, 2026',
            'image' => 'assets/img/storefront/collection-dark.webp',
            'description' => 'Gothic portraiture, skulls, ravens and dramatic high-contrast compositions.',
            'stencils' => [
                ['Gothic Skull', '2026-08-23'], ['Raven & Moon', '2026-08-24'], ['Hooded Reaper', '2026-08-25'], ['Broken Angel Statue', '2026-08-26'],
                ['Demon Portrait', '2026-08-27'], ['Gothic Cathedral', '2026-08-28'], ['Skull in Smoke', '2026-08-29'], ['Chained Soul', '2026-08-30'],
                ['Broken Clock', '2026-08-31'], ['Plague Doctor', '2026-09-01'], ['Weeping Stone Face', '2026-09-02'], ['Grim Knight', '2026-09-03'],
                ['Raven Skull', '2026-09-04'], ['Haunted Gate', '2026-09-05'], ['Death & Hourglass', '2026-09-06'], ['Dark Seraph', '2026-09-07'],
                ['Possessed Statue', '2026-09-08'], ['Final Judgment', '2026-09-09'],
            ],
        ],
        'beyond-studio-originals' => [
            'name' => 'Beyond Originals', 'count' => 10, 'dates' => 'Aug 30–Sep 8, 2026',
            'image' => 'assets/img/storefront/collection-dark.webp',
            'description' => 'Original Beyond Tattoo artist set: gothic architecture, chains, roses, ravens and mythic guardians.',
            'stencils' => [
                ['Chain Lantern Cathedral', '2026-08-30'], ['Skull Cathedral Smoke', '2026-08-31'], ['Crow Ruins', '2026-09-01'],
                ['Demon Cathedral', '2026-09-02'], ['Fallen Angel', '2026-09-03'], ['Reaper and Ravens', '2026-09-04'],
                ['Hooded Reaper', '2026-09-05'], ['Crow Moon', '2026-09-06'], ['Cathedral Skull', '2026-09-07'], ['Nio Guardians', '2026-09-08'],
            ],
        ],
        'beyond-studio-japanese' => [
            'name' => 'Beyond Originals · Japanese', 'count' => 10, 'dates' => 'Sep 9–18, 2026',
            'image' => 'assets/img/storefront/collection-japanese.webp',
            'description' => 'Original Beyond Tattoo Japanese-inspired set: guardians, dragons, flowers and flowing ornamental compositions.',
            'stencils' => [
                ['Raijin Drummer', '2026-09-09'], ['Raijin Thunder', '2026-09-10'], ['Phoenix Chrysanthemum', '2026-09-11'],
                ['Kitsune Koi', '2026-09-12'], ['Shishi Lion', '2026-09-13'], ['Yin Yang Waves', '2026-09-14'],
                ['Peony Scroll', '2026-09-15'], ['Dragon Chrysanthemum', '2026-09-16'], ['Tiger Peony', '2026-09-17'],
                ['Geisha Fan', '2026-09-18'],
            ],
        ],
        'public-domain-flash-archive' => [
            'name' => 'Public Domain Flash Archive', 'count' => 5, 'dates' => 'Sep 20–24, 2026',
            'image' => 'assets/stencils/public-domain-flash-archive/01-smithsonian-tattoo-flash-sheet-a/preview-watermarked.png',
            'description' => 'Historic American tattoo flash from Smithsonian American Art Museum records released under CC0, prepared as clean black-outline flash sheets with the source record retained in each asset metadata file.',
            'stencils' => [
                ['Smithsonian Tattoo Flash Sheet A', '2026-09-20'], ['Smithsonian Tattoo Flash Sheet B', '2026-09-21'],
                ['Smithsonian Tattoo Flash Sheet D', '2026-09-22'], ['Smithsonian Tattoo Flash Sheet E', '2026-09-23'],
                ['Smithsonian Tattoo Flash Sheet F', '2026-09-24'],
            ],
        ],
        'ritual-mechanics' => [
            'name' => 'Ritual Mechanics', 'count' => 11, 'dates' => 'Oct 18–28, 2026',
            'image' => 'assets/stencils/ritual-mechanics/01-brass-reliquary-lantern/preview-watermarked.png',
            'description' => 'Industrial ornamental blackwork: reliquaries, gear halos, clockwork wings and alchemical mechanisms.',
            'stencils' => [
                ['Brass Reliquary Lantern', '2026-10-18'],
                ['Mechanical Moth', '2026-10-19'],
                ['Iron Key and Thorned Heart', '2026-10-20'],
                ['Gear Halo and Suspended Crystal', '2026-10-21'],
                ['Alchemist Flask and Smoke', '2026-10-22'],
                ['Ornamental Bell Mechanism', '2026-10-23'],
                ['Caged Compass', '2026-10-24'],
                ['Thorn-Wrapped Piston Rose', '2026-10-25'],
                ['Mask of Silence', '2026-10-26'],
                ['Twin Locks and Chain', '2026-10-27'],
                ['Unwound Crown', '2026-10-28'],
            ],
        ],
        'wildwood-relics' => [
            'name' => 'Wildwood Relics', 'count' => 11, 'dates' => 'Oct 18–28, 2026',
            'image' => 'assets/stencils/wildwood-relics/01-stag-fern-and-crescent-branch/preview-watermarked.png',
            'description' => 'Botanical blackwork realism: woodland flora, animal skulls, crescent branches and sacred natural relics.',
            'stencils' => [
                ['Stag, Fern and Crescent Branch', '2026-10-18'],
                ['Owl Carrying a Moon Seed', '2026-10-19'],
                ['Foxglove and Luna Moth', '2026-10-20'],
                ['Bear Skull and Pine', '2026-10-21'],
                ['Heron and Reeds', '2026-10-22'],
                ['Snake and Acorn', '2026-10-23'],
                ['Mushroom Shrine', '2026-10-24'],
                ['Hare and Bramble', '2026-10-25'],
                ['Raven on Birch', '2026-10-26'],
                ['Beetle and Sunflower', '2026-10-27'],
                ['Wolf, Mountain and Wild Herbs', '2026-10-28'],
            ],
        ],
        'astral-cartography' => [
            'name' => 'Astral Cartography', 'count' => 11, 'dates' => 'Oct 18–28, 2026',
            'image' => 'assets/stencils/astral-cartography/01-eclipse-compass/preview-watermarked.png',
            'description' => 'Celestial engraving and fine line: star maps, astrolabes, orbit geometry and cosmic navigation symbols.',
            'stencils' => [
                ['Eclipse Compass', '2026-10-18'],
                ['Lunar Map and Phases', '2026-10-19'],
                ['Hand Holding a Star Atlas', '2026-10-20'],
                ['Comet Ceremonial Dagger', '2026-10-21'],
                ['Orbiting Eye', '2026-10-22'],
                ['Original Zodiac Wheel', '2026-10-23'],
                ['Meteor Shrine', '2026-10-24'],
                ['Ringed Planet Chart', '2026-10-25'],
                ['Solar Flare Mask', '2026-10-26'],
                ['Constellation Anchor', '2026-10-27'],
                ['Astral Doorway', '2026-10-28'],
            ],
        ],
        'tidebound-legends' => [
            'name' => 'Tidebound Legends', 'count' => 12, 'dates' => 'Oct 18–29, 2026',
            'image' => 'assets/stencils/tidebound-legends/01-lighthouse-in-a-storm/preview-watermarked.png',
            'description' => 'Maritime illustrative blackwork: nautical relics, mythical sea leviathans, compass roses and stormy tides.',
            'stencils' => [
                ['Lighthouse in a Storm', '2026-10-18'],
                ['Ship Wheel and Kelp', '2026-10-19'],
                ['Jellyfish Lantern', '2026-10-20'],
                ['Whale Tail and Waves', '2026-10-21'],
                ['Octopus Compass', '2026-10-22'],
                ['Original Siren Silhouette', '2026-10-23'],
                ['Armored Seahorse', '2026-10-24'],
                ['Anchor and Thorned Rope', '2026-10-25'],
                ['Barnacled Diving Helmet', '2026-10-26'],
                ['Moon Tide Shell', '2026-10-27'],
                ['Original Deep-Sea Guardian', '2026-10-28'],
                ['Abyssal Leviathan & Astrolabe', '2026-10-29'],
            ],
        ],
    ];
}

/** The numbered Season One schedule excludes the two opening bonuses and Studio extras. */
function bt_season_one_drops(): array
{
    $drops = [];
    foreach (bt_library_collections() as $collectionSlug => $collection) {
        if (in_array($collectionSlug, ['beyond-studio-originals', 'beyond-studio-japanese', 'public-domain-flash-archive', 'ritual-mechanics', 'wildwood-relics', 'astral-cartography', 'tidebound-legends'], true)) break;
        foreach ($collection['stencils'] as $collectionIndex => [$title, $releaseDate]) {
            $drops[] = [
                'sequence' => count($drops) + 1,
                'title' => $title,
                'release_date' => $releaseDate,
                'collection' => $collection['name'],
                'collection_slug' => $collectionSlug,
                'collection_index' => $collectionIndex,
            ];
        }
    }
    if (count($drops) !== 55) throw new RuntimeException('Season One schedule must contain exactly 55 numbered drops.');
    return $drops;
}

/** Season Two schedule covers numbered drops 56 through 100 across 4 collections. */
function bt_season_two_drops(): array
{
    $drops = [];
    $seasonTwoSlugs = ['ritual-mechanics', 'wildwood-relics', 'astral-cartography', 'tidebound-legends'];
    $allCollections = bt_library_collections();
    foreach ($seasonTwoSlugs as $collectionSlug) {
        if (!isset($allCollections[$collectionSlug])) continue;
        $collection = $allCollections[$collectionSlug];
        foreach ($collection['stencils'] as $collectionIndex => [$title, $releaseDate]) {
            $drops[] = [
                'sequence' => 56 + count($drops),
                'title' => $title,
                'release_date' => $releaseDate,
                'collection' => $collection['name'],
                'collection_slug' => $collectionSlug,
                'collection_index' => $collectionIndex,
            ];
        }
    }
    if (count($drops) !== 45) throw new RuntimeException('Season Two schedule must contain exactly 45 numbered drops (56–100).');
    return $drops;
}

function bt_pretty_date(string $iso): string
{
    try { return (new DateTimeImmutable($iso))->format('M j, Y'); }
    catch (Throwable $e) { return $iso; }
}
