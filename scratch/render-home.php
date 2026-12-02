<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Read the user blade template
$template = file_get_contents(__DIR__ . '/../design/old-home-v2.blade.php');

// Remove the opening @php block which tries to call \App\Models\Webinar
if (preg_match('/@php[\s\S]*?@endphp/', $template, $m)) {
    $template = str_replace($m[0], '', $template);
}

// Fix font-family CSS interpolations
$template = preg_replace(
    '/font-family:\s*\{\{\s*\$rtl\s*\?[^;]+;\s*color:\s*#edf2f5\s*overflow-x:\s*hidden;/s',
    "font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;\n      background-color: var(--bg-night);\n      color: #edf2f5;\n      overflow-x: hidden;",
    $template
);
$template = preg_replace(
    '/h4,\s*\.font-display\s*\{\s*font-family:\s*\{\{\s*\$rtl\s*\?[^;]+;/s',
    "h4,\n    .font-display {\n      font-family: 'Alexandria', 'Tajawal', sans-serif;",
    $template
);

// Inject Tailwind CDN and configuration if not present
if (!str_contains($template, 'cdn.tailwindcss.com')) {
    $tailwindBlock = <<<'HTML'
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            petrol: {
              50: '#edf7fa',
              100: '#d5edf3',
              200: '#afdce7',
              300: '#7ac3d5',
              400: '#40a3be',
              500: '#275d76',
              600: '#1e4b60',
              700: '#143b50',
              800: '#09202c',
              900: '#05161f',
              950: '#02090d',
            },
            amber: {
              50: '#fdf9ee',
              100: '#faf0d4',
              200: '#f5dfa8',
              300: '#f0ca74',
              400: '#e5a444',
              500: '#d98926',
              600: '#bd6a1d',
              700: '#954c1b',
              800: '#7a3e1c',
              900: '#66341b',
            }
          },
          fontFamily: {
            sans: ['"IBM Plex Sans Arabic"', 'Tajawal', 'sans-serif'],
            display: ['Alexandria', 'Tajawal', 'sans-serif'],
          }
        }
      }
    };
  </script>
HTML;
    $template = str_replace('</head>', $tailwindBlock . "\n</head>", $template);
}

// Prepare view data
$data = [
    'locale' => 'ar',
    'rtl' => true,
    'siteName' => 'أكاديمية أفئدة',
    'metaDesc' => 'أكاديمية أفئدة.. صرحٌ قرآني وتعليمي يُعنى ببناء الروح، ورعاية الفطرة، ومدارسة كتاب الله وسنة نبيه ﷺ بالسند المتصل.',
    'categories' => \App\Models\Category::all(),
    'featuredWebinars' => collect([]), // Falls back to authentic built-in cards with real photography
    'dashUrl' => '/student',
    'dashTitle' => 'لوحة التحكم',
    'dashIcon' => 'fas fa-user-graduate',
];

$html = \Illuminate\Support\Facades\Blade::render($template, $data);
file_put_contents(__DIR__ . '/../public/old-home.html', $html);
echo "HTML rendered successfully. Size: " . strlen($html) . "\n";
