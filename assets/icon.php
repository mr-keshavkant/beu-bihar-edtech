<?php
// /assets/icon.php
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=604800, immutable');
$size = intval($_GET['size'] ?? 192);
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 192 192" width="<?php echo $size; ?>" height="<?php echo $size; ?>">
  <defs>
    <linearGradient id="skyGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0284c7" />
      <stop offset="100%" stop-color="#0369a1" />
    </linearGradient>
    <filter id="shadow" x="-10%" y="-10%" width="120%" height="120%">
      <feDropShadow dx="0" dy="4" stdDeviation="4" flood-opacity="0.15"/>
    </filter>
  </defs>
  
  <!-- Rounded corner background -->
  <rect width="192" height="192" rx="46" fill="url(#skyGrad)"/>
  
  <!-- Icon Group with Shadow -->
  <g filter="url(#shadow)" transform="translate(36, 36)">
    <!-- Graduation Cap -->
    <path d="M60 15 L108 39 L60 63 L12 39 Z" fill="#ffffff" />
    <path d="M34 50 L34 78 C34 86 86 86 86 78 L86 50 L60 62 Z" fill="#e2e8f0" />
    <!-- Tassel -->
    <path d="M96 44 L96 74" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
    <rect x="92" y="74" width="8" height="12" rx="2" fill="#fef08a" />
    
    <!-- Sparkle/Success star on top right -->
    <path d="M78 12 L81 20 L89 21 L83 27 L85 35 L78 31 L71 35 L73 27 L67 21 L75 20 Z" fill="#fef08a" />
  </g>
</svg>
