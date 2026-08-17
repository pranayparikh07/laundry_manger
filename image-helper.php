<?php
// Script to generate high-quality SVG placeholder icons for our garments catalog

$dir = __DIR__ . '/assets/garments';
if (!file_exists($dir)) {
    mkdir($dir, 0777, true);
}

// Map of garment files to their paths and gradients
$svgs = [
    'pant' => [
        'grad' => ['#3b82f6', '#1d4ed8'],
        'path' => '<path d="M35,20 L65,20 L75,80 L52,80 L50,45 L48,80 L25,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'tshirt' => [
        'grad' => ['#60a5fa', '#2563eb'],
        'path' => '<path d="M30,25 L40,20 L45,25 L55,25 L60,20 L70,25 L75,45 L65,45 L65,80 L35,80 L35,45 L25,45 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'jeans' => [
        'grad' => ['#1e40af', '#1e3a8a'],
        'path' => '<path d="M32,20 L68,20 L74,80 L53,80 L50,40 L47,80 L26,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'shirt' => [
        'grad' => ['#3b82f6', '#1d4ed8'],
        'path' => '<path d="M30,25 L42,20 L50,28 L58,20 L70,25 L75,45 L65,45 L65,80 L35,80 L35,45 L25,45 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>
                   <line x1="50" y1="28" x2="50" y2="80" stroke="#ffffff" stroke-width="3"/>
                   <circle cx="50" cy="40" r="2" fill="#ffffff"/>
                   <circle cx="50" cy="55" r="2" fill="#ffffff"/>
                   <circle cx="50" cy="70" r="2" fill="#ffffff"/>'
    ],
    'sweatpants' => [
        'grad' => ['#4b5563', '#1f2937'],
        'path' => '<path d="M33,20 L67,20 L72,80 L53,80 L50,42 L47,80 L28,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'pyjama' => [
        'grad' => ['#06b6d4', '#0891b2'],
        'path' => '<path d="M34,20 L66,20 L70,80 L52,80 L50,40 L48,80 L30,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'suit' => [
        'grad' => ['#111827', '#030712'],
        'path' => '<path d="M30,20 L70,20 L75,80 L62,80 L62,45 L38,45 L38,80 L25,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>
                   <path d="M30,20 L50,45 L70,20" fill="none" stroke="#ffffff" stroke-width="4"/>'
    ],
    'sweater' => [
        'grad' => ['#f59e0b', '#d97706'],
        'path' => '<path d="M28,25 L38,20 L40,25 L60,25 L62,20 L72,25 L76,50 L64,50 L64,80 L36,80 L36,50 L24,50 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'dhoti' => [
        'grad' => ['#f59e0b', '#d97706'],
        'path' => '<path d="M30,20 C40,20 45,30 50,20 C55,30 60,20 70,20 L75,80 C60,82 40,82 25,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'underwear' => [
        'grad' => ['#b91c1c', '#7f1d1d'],
        'path' => '<path d="M30,30 L70,30 L65,65 C55,75 45,75 35,65 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'saree' => [
        'grad' => ['#db2777', '#9d174d'],
        'path' => '<path d="M30,20 L70,20 Q65,40 75,55 Q65,70 70,80 L30,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'lehenga' => [
        'grad' => ['#ec4899', '#be185d'],
        'path' => '<path d="M40,20 L60,20 L75,80 L25,80 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'kurti' => [
        'grad' => ['#db2777', '#9d174d'],
        'path' => '<path d="M32,22 L42,18 L50,24 L58,18 L68,22 L72,40 L62,40 L66,80 L34,80 L38,40 L28,40 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'dupatta' => [
        'grad' => ['#ec4899', '#be185d'],
        'path' => '<path d="M25,20 C45,25 55,15 75,20 C75,40 75,60 75,80 C55,75 45,85 25,80 Z" fill="none" stroke="#ffffff" stroke-width="3" stroke-linejoin="round"/>'
    ],
    'frock' => [
        'grad' => ['#10b981', '#047857'],
        'path' => '<path d="M35,25 L42,20 L58,20 L65,25 L60,45 L75,80 L25,80 L40,45 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'shorts' => [
        'grad' => ['#059669', '#047857'],
        'path' => '<path d="M30,25 L70,25 L73,60 L52,60 L50,42 L48,60 L27,60 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'pillow' => [
        'grad' => ['#eab308', '#ca8a04'],
        'path' => '<rect x="25" y="30" width="50" height="40" rx="5" fill="none" stroke="#ffffff" stroke-width="4"/>
                   <line x1="30" y1="30" x2="30" y2="70" stroke="#ffffff" stroke-width="2"/>
                   <line x1="70" y1="30" x2="70" y2="70" stroke="#ffffff" stroke-width="2"/>'
    ],
    'bedsheet' => [
        'grad' => ['#d97706', '#b45309'],
        'path' => '<rect x="20" y="25" width="60" height="50" rx="3" fill="none" stroke="#ffffff" stroke-width="4"/>
                   <line x1="20" y1="45" x2="80" y2="45" stroke="#ffffff" stroke-width="3"/>'
    ],
    'curtain' => [
        'grad' => ['#f59e0b', '#b45309'],
        'path' => '<rect x="20" y="20" width="60" height="60" fill="none" stroke="#ffffff" stroke-width="4"/>
                   <path d="M35,20 C35,40 25,60 20,80 M65,20 C65,40 75,60 80,80" fill="none" stroke="#ffffff" stroke-width="3"/>'
    ],
    'shoes' => [
        'grad' => ['#8b5cf6', '#6d28d9'],
        'path' => '<path d="M20,60 L30,40 L60,40 C75,40 85,55 80,65 L20,65 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>'
    ],
    'sneakers' => [
        'grad' => ['#a78bfa', '#7c3aed'],
        'path' => '<path d="M18,60 L28,38 L58,38 C72,38 82,52 78,62 L18,62 Z" fill="none" stroke="#ffffff" stroke-width="4" stroke-linejoin="round"/>
                   <line x1="40" y1="45" x2="48" y2="55" stroke="#ffffff" stroke-width="3"/>
                   <line x1="45" y1="42" x2="53" y2="52" stroke="#ffffff" stroke-width="3"/>'
    ]
];

foreach ($svgs as $name => $data) {
    $c1 = $data['grad'][0];
    $c2 = $data['grad'][1];
    $p  = $data['path'];
    
    $svg = '<?xml version="1.0" encoding="utf-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">
  <defs>
    <linearGradient id="grad_' . $name . '" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" style="stop-color:' . $c1 . ';stop-opacity:1" />
      <stop offset="100%" style="stop-color:' . $c2 . ';stop-opacity:1" />
    </linearGradient>
  </defs>
  <rect width="100" height="100" rx="18" fill="url(#grad_' . $name . ')" />
  ' . $p . '
</svg>';
    
    file_put_contents("$dir/$name.svg", trim($svg));
}

echo "Successfully generated " . count($svgs) . " vector SVG icons in assets/garments/!" . PHP_EOL;
?>
