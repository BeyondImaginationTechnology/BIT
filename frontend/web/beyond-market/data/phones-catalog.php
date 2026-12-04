<?php
declare(strict_types=1);

/**
 * Beyond Mobile: Certified Pre-Owned Phones & Hardware Catalog
 * Beyond Dropshipping Renewed & Prime Multi-Channel Fulfillment
 * Bundled with Telnyx Virtual Numbers & Beyond eSIM Data Passes
 */

if (!function_exists('get_beyond_phones_catalog')) {
    function get_beyond_phones_catalog(): array {
        return [
            'iphone-16-pro' => [
                'id' => 'iphone-16-pro',
                'brand' => 'Apple',
                'name' => 'iPhone 16 Pro',
                'tagline' => 'Titanium design with A18 Pro chip & Camera Control',
                'category' => 'phones',
                'badge' => 'Latest Flagship',
                'screen' => '6.3" Super Retina XDR OLED, 120Hz ProMotion',
                'chip' => 'Apple A18 Pro (3nm)',
                'camera' => '48MP Fusion + 48MP Ultra Wide + 12MP 5x Telephoto',
                'battery_grade' => '95%–100% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Natural Titanium', 'hex' => '#9a948d'],
                    ['name' => 'Black Titanium', 'hex' => '#2e3033'],
                    ['name' => 'White Titanium', 'hex' => '#ecebe8'],
                    ['name' => 'Desert Titanium', 'hex' => '#bf9b7b'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 1249.00, 'bits' => 12490, 'amazon_asin' => 'B0DFD16PRO128'],
                    '256GB' => ['cash' => 1379.00, 'bits' => 13790, 'amazon_asin' => 'B0DFD16PRO256'],
                    '512GB' => ['cash' => 1629.00, 'bits' => 16290, 'amazon_asin' => 'B0DFD16PRO512'],
                    '1TB'   => ['cash' => 1879.00, 'bits' => 18790, 'amazon_asin' => 'B0DFD16PRO1TB'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless glass, 95%+ battery)'],
                    'good'     => ['multiplier' => 0.92, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.85, 'label' => '🏷️ Value Deal (Light frame scuffs, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'pristine',
                'image_slug' => 'iphone-16-pro',
            ],

            'iphone-15-pro' => [
                'id' => 'iphone-15-pro',
                'brand' => 'Apple',
                'name' => 'iPhone 15 Pro',
                'tagline' => 'Aerospace titanium with USB-C and Action Button',
                'category' => 'phones',
                'badge' => 'Best Seller',
                'screen' => '6.1" Super Retina XDR OLED, 120Hz ProMotion',
                'chip' => 'Apple A17 Pro (3nm)',
                'camera' => '48MP Main + 12MP Ultra Wide + 12MP 3x Telephoto',
                'battery_grade' => '90%–98% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Natural Titanium', 'hex' => '#9a948d'],
                    ['name' => 'Blue Titanium', 'hex' => '#2d3844'],
                    ['name' => 'Black Titanium', 'hex' => '#2e3033'],
                    ['name' => 'White Titanium', 'hex' => '#ecebe8'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 929.00, 'bits' => 9290, 'amazon_asin' => 'B0CHX15PRO128'],
                    '256GB' => ['cash' => 1049.00, 'bits' => 10490, 'amazon_asin' => 'B0CHX15PRO256'],
                    '512GB' => ['cash' => 1249.00, 'bits' => 12490, 'amazon_asin' => 'B0CHX15PRO512'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless glass, 90%+ battery)'],
                    'good'     => ['multiplier' => 0.90, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.82, 'label' => '🏷️ Value Deal (Light frame scuffs, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'good',
                'image_slug' => 'iphone-15-pro',
            ],

            'iphone-14' => [
                'id' => 'iphone-14',
                'brand' => 'Apple',
                'name' => 'iPhone 14',
                'tagline' => 'High performance, all-day battery, and Ceramic Shield',
                'category' => 'phones',
                'badge' => 'High Value',
                'screen' => '6.1" Super Retina XDR OLED',
                'chip' => 'Apple A15 Bionic (5-core GPU)',
                'camera' => 'Dual 12MP System with Photonic Engine & Action Mode',
                'battery_grade' => '88%–95% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Midnight', 'hex' => '#1d232a'],
                    ['name' => 'Starlight', 'hex' => '#faf7f2'],
                    ['name' => 'Blue', 'hex' => '#a0b4c8'],
                    ['name' => 'Purple', 'hex' => '#e3dbe7'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 649.00, 'bits' => 6490, 'amazon_asin' => 'B0BN814IPHONE128'],
                    '256GB' => ['cash' => 749.00, 'bits' => 7490, 'amazon_asin' => 'B0BN814IPHONE256'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless glass, 90%+ battery)'],
                    'good'     => ['multiplier' => 0.90, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.80, 'label' => '🏷️ Value Deal (Cosmetic blemishes, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'good',
                'image_slug' => 'iphone-14',
            ],

            'iphone-13' => [
                'id' => 'iphone-13',
                'brand' => 'Apple',
                'name' => 'iPhone 13',
                'tagline' => 'The ultimate budget powerhouse with stellar battery life',
                'category' => 'phones',
                'badge' => 'Under $500',
                'screen' => '6.1" Super Retina XDR OLED',
                'chip' => 'Apple A15 Bionic',
                'camera' => 'Dual 12MP with Sensor-shift OIS & Cinematic Mode',
                'battery_grade' => '86%–93% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Midnight', 'hex' => '#1d232a'],
                    ['name' => 'Starlight', 'hex' => '#faf7f2'],
                    ['name' => 'Blue', 'hex' => '#215e7d'],
                    ['name' => 'Pink', 'hex' => '#fae0dc'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 489.00, 'bits' => 4890, 'amazon_asin' => 'B09LNZ13IPHONE128'],
                    '256GB' => ['cash' => 569.00, 'bits' => 5690, 'amazon_asin' => 'B09LNZ13IPHONE256'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless glass, 90%+ battery)'],
                    'good'     => ['multiplier' => 0.88, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.78, 'label' => '🏷️ Value Deal (Budget price, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'value',
                'image_slug' => 'iphone-13',
            ],

            'samsung-galaxy-s24-ultra' => [
                'id' => 'samsung-galaxy-s24-ultra',
                'brand' => 'Samsung',
                'name' => 'Galaxy S24 Ultra',
                'tagline' => 'Titanium frame, Galaxy AI, and integrated S-Pen stylus',
                'category' => 'phones',
                'badge' => 'Android Flagship',
                'screen' => '6.8" Dynamic AMOLED 2X, 120Hz, 2600 nits, Gorilla Armor',
                'chip' => 'Snapdragon 8 Gen 3 for Galaxy (4nm)',
                'camera' => '200MP Quad Telephoto (50MP 5x + 10MP 3x + 12MP UW)',
                'battery_grade' => '94%–100% Battery Capacity (5,000 mAh)',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Premium',
                'colors' => [
                    ['name' => 'Titanium Gray', 'hex' => '#6b6c70'],
                    ['name' => 'Titanium Black', 'hex' => '#26282b'],
                    ['name' => 'Titanium Violet', 'hex' => '#423f54'],
                    ['name' => 'Titanium Yellow', 'hex' => '#d7c99f'],
                ],
                'storage_options' => [
                    '256GB' => ['cash' => 1199.00, 'bits' => 11990, 'amazon_asin' => 'B0CSBS24ULTRA256'],
                    '512GB' => ['cash' => 1349.00, 'bits' => 13490, 'amazon_asin' => 'B0CSBS24ULTRA512'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless anti-reflective display)'],
                    'good'     => ['multiplier' => 0.92, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.84, 'label' => '🏷️ Value Deal (Light casing scuffs, 100% functional)'],
                ],
                'default_storage' => '256GB',
                'default_condition' => 'pristine',
                'image_slug' => 'samsung-galaxy-s24-ultra',
            ],

            'samsung-galaxy-s23' => [
                'id' => 'samsung-galaxy-s23',
                'brand' => 'Samsung',
                'name' => 'Galaxy S23 5G',
                'tagline' => 'Compact powerhouse with Nightography and Snapdragon 8 Gen 2',
                'category' => 'phones',
                'badge' => 'Compact Beast',
                'screen' => '6.1" Dynamic AMOLED 2X, 120Hz',
                'chip' => 'Snapdragon 8 Gen 2 for Galaxy',
                'camera' => '50MP Main + 10MP 3x Telephoto + 12MP Ultra Wide',
                'battery_grade' => '89%–96% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Phantom Black', 'hex' => '#1d1d1f'],
                    ['name' => 'Cream', 'hex' => '#f2ede4'],
                    ['name' => 'Green', 'hex' => '#3a443d'],
                    ['name' => 'Lavender', 'hex' => '#c5b8c9'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 549.00, 'bits' => 5490, 'amazon_asin' => 'B0BRS23GALAXY128'],
                    '256GB' => ['cash' => 619.00, 'bits' => 6190, 'amazon_asin' => 'B0BRS23GALAXY256'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless AMOLED, 90%+ battery)'],
                    'good'     => ['multiplier' => 0.89, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.79, 'label' => '🏷️ Value Deal (Light corner wear, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'good',
                'image_slug' => 'samsung-galaxy-s23',
            ],

            'samsung-galaxy-z-flip5' => [
                'id' => 'samsung-galaxy-z-flip5',
                'brand' => 'Samsung',
                'name' => 'Galaxy Z Flip5',
                'tagline' => 'Iconic foldable with 3.4" Flex Window cover screen',
                'category' => 'phones',
                'badge' => 'Foldable Tech',
                'screen' => '6.7" Dynamic AMOLED 2X Foldable + 3.4" Super AMOLED Cover',
                'chip' => 'Snapdragon 8 Gen 2 for Galaxy',
                'camera' => 'Dual 12MP Wide & Ultra Wide with FlexCam hands-free',
                'battery_grade' => '88%–95% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Mint', 'hex' => '#cbe1d9'],
                    ['name' => 'Graphite', 'hex' => '#343638'],
                    ['name' => 'Lavender', 'hex' => '#d7cfdd'],
                    ['name' => 'Cream', 'hex' => '#f3eee3'],
                ],
                'storage_options' => [
                    '256GB' => ['cash' => 679.00, 'bits' => 6790, 'amazon_asin' => 'B0C7ZFLIP5256'],
                    '512GB' => ['cash' => 779.00, 'bits' => 7790, 'amazon_asin' => 'B0C7ZFLIP5512'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Zero hinge crease wear, 90%+ battery)'],
                    'good'     => ['multiplier' => 0.90, 'label' => '⭐ Great / Minor Wear (Frame micro-wear, hinge tight)'],
                    'value'    => ['multiplier' => 0.80, 'label' => '🏷️ Value Deal (Cosmetic outer wear, 100% functional)'],
                ],
                'default_storage' => '256GB',
                'default_condition' => 'good',
                'image_slug' => 'samsung-galaxy-z-flip5',
            ],

            'google-pixel-9-pro' => [
                'id' => 'google-pixel-9-pro',
                'brand' => 'Google',
                'name' => 'Pixel 9 Pro',
                'tagline' => 'Google Tensor G4, Gemini AI on-device, and studio cameras',
                'category' => 'phones',
                'badge' => 'AI Powerhouse',
                'screen' => '6.3" Super Actua LTPO OLED, 1-120Hz, 3000 nits peak',
                'chip' => 'Google Tensor G4 with Titan M2 security coprocessor',
                'camera' => '50MP Octa PD + 48MP Quad PD Ultrawide + 48MP 5x Telephoto',
                'battery_grade' => '95%–100% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Obsidian', 'hex' => '#212224'],
                    ['name' => 'Porcelain', 'hex' => '#eceae5'],
                    ['name' => 'Hazel', 'hex' => '#878c85'],
                    ['name' => 'Rose Quartz', 'hex' => '#e8d2d6'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 1099.00, 'bits' => 10990, 'amazon_asin' => 'B0DBPIXEL9PRO128'],
                    '256GB' => ['cash' => 1199.00, 'bits' => 11990, 'amazon_asin' => 'B0DBPIXEL9PRO256'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless Super Actua glass)'],
                    'good'     => ['multiplier' => 0.91, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.83, 'label' => '🏷️ Value Deal (Light camera bar scuffs, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'pristine',
                'image_slug' => 'google-pixel-9-pro',
            ],

            'google-pixel-8' => [
                'id' => 'google-pixel-8',
                'brand' => 'Google',
                'name' => 'Pixel 8',
                'tagline' => 'Best Take, Audio Magic Eraser, and 7 years of OS updates',
                'category' => 'phones',
                'badge' => 'Pure Android',
                'screen' => '6.2" Actua OLED, 60–120Hz, 2000 nits',
                'chip' => 'Google Tensor G3',
                'camera' => '50MP Octa PD + 12MP Ultrawide with Macro Focus',
                'battery_grade' => '89%–96% Battery Capacity',
                'warranty' => '90-Day Comprehensive Beyond Warranty',
                'fulfillment' => 'Beyond Dropshipping Dropship · 2-Day Delivery',
                'supplier_name' => 'Amazon Renewed Certified Tier 1',
                'colors' => [
                    ['name' => 'Obsidian', 'hex' => '#212224'],
                    ['name' => 'Hazel', 'hex' => '#8b8f87'],
                    ['name' => 'Rose', 'hex' => '#dfc5c0'],
                    ['name' => 'Mint', 'hex' => '#d6e9df'],
                ],
                'storage_options' => [
                    '128GB' => ['cash' => 499.00, 'bits' => 4990, 'amazon_asin' => 'B0CGPIXEL8128'],
                    '256GB' => ['cash' => 569.00, 'bits' => 5690, 'amazon_asin' => 'B0CGPIXEL8256'],
                ],
                'condition_discounts' => [
                    'pristine' => ['multiplier' => 1.0, 'label' => '💎 Mint / Pristine (Flawless Actua display)'],
                    'good'     => ['multiplier' => 0.88, 'label' => '⭐ Great / Minor Wear (Screen flawless, 85%+ battery)'],
                    'value'    => ['multiplier' => 0.78, 'label' => '🏷️ Value Deal (Light finish wear, 100% functional)'],
                ],
                'default_storage' => '128GB',
                'default_condition' => 'good',
                'image_slug' => 'google-pixel-8',
            ],
        ];
    }
}

/**
 * 30-Point Beyond Mobile Device Inspection Checklist
 */
if (!function_exists('get_beyond_inspection_checklist')) {
    function get_beyond_inspection_checklist(): array {
        return [
            'Display & Glass' => [
                'Zero cracks, deep scratches, or glass chips',
                'True Tone and Night Shift functionality verified',
                '120Hz ProMotion / High refresh rate smooth test',
                'Touch digitizer responsive across 100% of grid zones',
                'Zero screen burn-in, pixel dead-spots, or discoloration',
            ],
            'Battery & Power' => [
                'Battery capacity verified >85% (Mint certified >90%)',
                'Fast wired charging (USB-C / Lightning) verified',
                'Qi / Qi2 / MagSafe wireless charging coil verified',
                'Battery thermal sensors calibrated with zero overheating',
            ],
            'Camera & Optics' => [
                'Main, Ultra Wide, and Telephoto lenses sharp & clean',
                'Optical Image Stabilization (OIS) verified smooth',
                '4K 60fps / 8K video capture & microphone audio test',
                'TrueDepth / Face ID / In-Display fingerprint sensor pass',
                'Front selfie camera, portrait mode, and flash verified',
            ],
            'Audio & Voice' => [
                'Stereo bottom & earpiece speakers loud & distortion-free',
                'Tri-microphone noise cancellation calibrated',
                'Haptic feedback vibration motor crisp & strong',
            ],
            'Connectivity & Radios' => [
                'Carrier Unlocked: Works on Rogers, Bell, Telus, Freedom, AT&T, T-Mobile',
                '5G Sub-6GHz and mmWave cellular antennas certified',
                'Dual SIM / eSIM provisioning module active & ready',
                'Wi-Fi 6E/7 and Bluetooth 5.3 range tests passed',
                'NFC tap-to-pay (Apple Pay / Google Wallet) verified',
            ],
            'Security & Identity' => [
                'Clean IMEI: Zero blacklist, carrier blacklist, or lost/stolen flags',
                'iCloud Activation Lock & Google FRP 100% removed',
                'Factory wiped and sanitized according to NIST 800-88 standard',
            ],
        ];
    }
}

/**
 * Beyond Mobile Upsell Bundles
 */
if (!function_exists('get_beyond_mobile_bundles')) {
    function get_beyond_mobile_bundles(): array {
        return [
            'phone_line' => [
                'id' => 'bundle-phone-line',
                'name' => 'Beyond Phone Canadian/US Number',
                'description' => 'Dedicated VoIP business/personal DID with instant WebRTC & iOS Beyond Phone app sync. Free 1st month!',
                'price_cash' => 1.00,
                'price_bits' => 10,
                'badge' => 'Essential ($1/mo)',
                'icon' => '📞',
            ],
            'esim_data' => [
                'id' => 'bundle-esim-5gb',
                'name' => '5GB High-Speed Beyond eSIM Data Pass',
                'description' => 'Fast 5G roaming data in Canada, USA, and 140+ countries. Instant QR activation delivered to email.',
                'price_cash' => 15.00,
                'price_bits' => 150,
                'badge' => 'Travel Ready ($15)',
                'icon' => '🌐',
            ],
            'express_shipping' => [
                'id' => 'bundle-express-prime',
                'name' => 'Amazon Prime Priority 2-Day Air Shipping',
                'description' => 'Automated dropship tracking number direct from nearest Amazon regional fulfillment center.',
                'price_cash' => 0.00,
                'price_bits' => 0,
                'badge' => 'FREE With Device',
                'icon' => '⚡',
            ],
        ];
    }
}
