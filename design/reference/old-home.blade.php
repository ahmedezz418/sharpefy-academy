@php
    $locale = app()->getLocale();
    $rtl = in_array($locale, ['ar', 'fa', 'ur']);

    // Fetch dynamic categories and courses if available
    $categories = \App\Models\Category::whereNull('parent_id')
        ->withCount(['webinars' => function ($q) {
            $q->where('status', 'active')->where('private', false);
        }])
        ->orderBy('order', 'asc')
        ->take(6)
        ->get();

    $featuredWebinars = \App\Models\Webinar::where('status', 'active')
        ->where('private', false)
        ->with(['teacher', 'category', 'reviews'])
        ->latest()
        ->take(4)
        ->get();

    $siteName = [
        'ar' => 'أكاديمية أفئدة',
        'en' => 'Afiidah Academy',
        'fr' => 'Académie Afiidah',
    ][$locale] ?? 'أكاديمية أفئدة';

    $metaDesc = [
        'ar' => 'أكاديمية أفئدة.. صرحٌ قرآني وتعليمي يُعنى ببناء الروح، ورعاية الفطرة، ومدارسة كتاب الله وسنة نبيه ﷺ بالسند المتصل.',
        'en' => 'Afiidah Academy: Nurturing the soul and sound nature through authentic Quranic and Islamic education with verified transmission.',
        'fr' => 'Académie Afiidah: Éducation coranique et islamique authentique pour l\'élévation de l\'âme et la préservation de la saine nature.',
    ][$locale] ?? 'أكاديمية أفئدة.. صرحٌ قرآني وتعليمي يُعنى ببناء الروح ورعاية الفطرة.';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteName }} | {{ $rtl ? 'رعايةٌ تحفظ الفطرة.. وعلمٌ يبني الروح' : 'Nurturing the Soul & Preserving Fitrah' }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    <link rel="shortcut icon" href="/store/1/default_images/default_profile.jpg" type="image/x-icon">

    <!-- Fonts: Tajawal, Cairo, and Amiri for sacred verses; Plus Jakarta Sans for Latin -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700;800;900&family=Amiri:ital,wght@0,400;0,700;1,400&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/default/css/global-typography.css?v=2.3.0">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-night: #040e14;
            --bg-surface: #071822;
            --amber-glow: #e5a444;
            --amber-soft: rgba(229, 164, 68, 0.15);
            --glass-bg: rgba(7, 24, 34, 0.62);
            --glass-border: rgba(255, 255, 255, 0.08);
            --glass-highlight: rgba(255, 255, 255, 0.14);
        }

        body {
            font-family: {{ $rtl ? "'IBM Plex Sans Arabic', 'Tajawal', sans-serif" : "'Plus Jakarta Sans', sans-serif" }};
            background-color: var(--bg-night);
            color: #edf2f5;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }

        h1, h2, h3, h4, .font-display {
            font-family: {{ $rtl ? "'Alexandria', 'Tajawal', sans-serif" : "'Plus Jakarta Sans', sans-serif" }};
        }

        /* iOS Liquid Frosted Glass System */
        .ios-liquid-card {
            background: rgba(8, 26, 36, 0.58);
            backdrop-filter: blur(24px) saturate(160%);
            -webkit-backdrop-filter: blur(24px) saturate(160%);
            border: 1px solid rgba(255, 255, 255, 0.09);
            box-shadow: 0 20px 45px -15px rgba(0, 0, 0, 0.75),
                        inset 0 1px 1px 0 rgba(255, 255, 255, 0.14);
            border-radius: 24px;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .ios-liquid-card:hover {
            background: rgba(12, 34, 47, 0.72);
            border-color: rgba(229, 164, 68, 0.32);
            transform: translateY(-4px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.85),
                        0 0 30px -5px rgba(229, 164, 68, 0.18),
                        inset 0 1px 2px 0 rgba(255, 255, 255, 0.22);
        }

        .ios-glass-nav {
            background: rgba(4, 15, 21, 0.78);
            backdrop-filter: blur(26px) saturate(170%);
            -webkit-backdrop-filter: blur(26px) saturate(170%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            box-shadow: 0 10px 35px -10px rgba(0, 0, 0, 0.7);
        }

        /* Afiidah Logo Badge matching Instagram */
        .afiidah-logo-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 14px;
            border-radius: 8px;
            background: #ffffff;
            color: #040e14;
            font-family: "Cairo", sans-serif;
            font-weight: 900;
            letter-spacing: 1px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35);
            transition: transform 0.25s ease;
        }
        .afiidah-logo-badge:hover {
            transform: scale(1.03);
        }

        /* Ambient Lantern Light Glows */
        .lantern-glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(140px);
            pointer-events: none;
            z-index: 0;
            opacity: 0.28;
        }

        /* Micro-Animations: Soft Scroll Reveal */
        .reveal-init {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1), transform 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .reveal-active {
            opacity: 1;
            transform: translateY(0);
        }

        /* Amber Gradient Text */
        .amber-text {
            background: linear-gradient(135deg, #FFF0D4 0%, #F2BD68 50%, #C88628 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Buttons */
        .btn-amber {
            background: linear-gradient(135deg, #F5CA7B 0%, #E5A444 55%, #B8781B 100%);
            color: #030a0e;
            font-weight: 700;
            box-shadow: 0 10px 28px -5px rgba(229, 164, 68, 0.38);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .btn-amber:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 14px 34px -3px rgba(229, 164, 68, 0.55);
            color: #000000;
        }

        .btn-glass-quiet {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(14px);
            color: #EDF2F5;
            transition: all 0.3s ease;
        }
        .btn-glass-quiet:hover {
            background: rgba(229, 164, 68, 0.12);
            border-color: rgba(229, 164, 68, 0.4);
            color: #FFFFFF;
            transform: translateY(-2px);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #03090d; }
        ::-webkit-scrollbar-thumb { background: #143545; border-radius: 999px; }
        ::-webkit-scrollbar-thumb:hover { background: #e5a444; }
    </style>
    <link rel="stylesheet" href="/assets/default/css/mobile-tokens.css">
    <link rel="stylesheet" href="/assets/default/css/home-mobile.css">
    <link rel="stylesheet" href="/assets/default/css/mobile-layout.css">
    <script defer src="/assets/default/js/mobile-layout.js"></script>
</head>
<body class="mobile-home relative selection:bg-amber-500 selection:text-petrol-950">

    <!-- Ambient Glows (Midnight Petrol & Warm Lantern Amber) -->
    <div class="lantern-glow bg-amber-500/25 w-[520px] h-[520px] top-[-100px] {{ $rtl ? 'right-[-120px]' : 'left-[-120px]' }}"></div>
    <div class="lantern-glow bg-petrol-600/40 w-[600px] h-[600px] top-[350px] {{ $rtl ? 'left-[-150px]' : 'right-[-150px]' }}"></div>
    <div class="lantern-glow bg-amber-600/20 w-[650px] h-[650px] top-[1800px] {{ $rtl ? 'right-[5%]' : 'left-[5%]' }}"></div>
    <div class="lantern-glow bg-petrol-500/30 w-[550px] h-[550px] top-[3100px] {{ $rtl ? 'left-[8%]' : 'right-[8%]' }}"></div>

    <!-- ================= FIXED HEADER ================= -->
    <header class="ios-glass-nav fixed top-0 left-0 w-full z-50 transition-all duration-300 px-5 md:px-10 py-3.5">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            
            <!-- Brand / Logo matching Instagram -->
            <a href="/" class="flex items-center gap-3.5 group">
                <span class="afiidah-logo-badge text-sm sm:text-base tracking-widest">
                    أفــئـدة
                </span>
                <div class="home-brand-caption hidden sm:block">
                    <span class="text-base font-extrabold text-white block leading-tight tracking-normal" style="font-family: var(--font-ar-display), 'Alexandria', sans-serif;">
                        {{ $siteName }}
                    </span>
                    <span class="text-xs text-amber-400 font-bold tracking-wide block mt-0.5" style="font-family: var(--font-ar-body), 'IBM Plex Sans Arabic', sans-serif;">
                        {{ $rtl ? 'صرح القرآن والعلوم الشرعية' : 'Sacred Quranic Academy' }}
                    </span>
                </div>
            </a>

            <!-- Nav Links (Desktop) -->
            <nav class="home-desktop-nav hidden lg:flex items-center gap-1 text-[15px] font-bold text-gray-100" style="font-family: var(--font-ar-display), 'Alexandria', sans-serif;">
                <a href="#impact" class="px-4 py-2 rounded-full hover:text-amber-300 hover:bg-white/10 transition-all duration-200">
                    {{ $rtl ? 'أثر القرآن' : 'Vision' }}
                </a>
                <a href="#tracks" class="px-4 py-2 rounded-full hover:text-amber-300 hover:bg-white/10 transition-all duration-200">
                    {{ $rtl ? 'المسارات العلمية' : ($locale == 'fr' ? 'Filières' : 'Tracks') }}
                </a>
                <a href="#courses" class="px-4 py-2 rounded-full hover:text-amber-300 hover:bg-white/10 transition-all duration-200">
                    {{ $rtl ? 'حلقات الإقراء' : ($locale == 'fr' ? 'Cercles' : 'Courses') }}
                </a>
                <a href="#why-us" class="px-4 py-2 rounded-full hover:text-amber-300 hover:bg-white/10 transition-all duration-200">
                    {{ $rtl ? 'منهجيتنا' : 'Methodology' }}
                </a>
                <a href="#journey" class="px-4 py-2 rounded-full hover:text-amber-300 hover:bg-white/10 transition-all duration-200">
                    {{ $rtl ? 'رحلة الطالب' : 'Journey' }}
                </a>
                <a href="#testimonials" class="px-4 py-2 rounded-full hover:text-amber-300 hover:bg-white/10 transition-all duration-200">
                    {{ $rtl ? 'تزكيات الدارسين' : 'Testimonials' }}
                </a>
            </nav>

            <!-- Language Switcher + Actions -->
            <div class="home-header-actions flex items-center gap-2.5 sm:gap-3">
                
                <!-- Language Switcher Pill -->
                <div class="home-languages flex items-center p-1 rounded-full bg-white/10 border border-white/15 text-xs font-bold" style="font-family: var(--font-ar-display), 'Alexandria', sans-serif;">
                    <a href="?lang=ar" class="px-2.5 py-1 rounded-full transition-all {{ $locale == 'ar' ? 'bg-amber-500 text-petrol-950 font-bold shadow-sm' : 'text-gray-300 hover:text-white' }}">عربي</a>
                    <a href="?lang=en" class="px-2.5 py-1 rounded-full transition-all {{ $locale == 'en' ? 'bg-amber-500 text-petrol-950 font-bold shadow-sm' : 'text-gray-300 hover:text-white' }}">EN</a>
                    <a href="?lang=fr" class="px-2.5 py-1 rounded-full transition-all {{ $locale == 'fr' ? 'bg-amber-500 text-petrol-950 font-bold shadow-sm' : 'text-gray-300 hover:text-white' }}">FR</a>
                </div>

                @auth
                    @php
                        $authUser = auth()->user();
                        if ($authUser->isAdmin()) {
                            $dashUrl = getAdminPanelUrl();
                            $dashTitle = $rtl ? 'لوحة الإدارة' : ($locale == 'fr' ? 'Administration' : 'Admin Panel');
                            $dashIcon = 'fas fa-shield-alt';
                        } elseif ($authUser->isTeacher()) {
                            $dashUrl = url('/panel');
                            $dashTitle = $rtl ? 'لوحة المعلم' : ($locale == 'fr' ? 'Espace Enseignant' : 'Instructor Panel');
                            $dashIcon = 'fas fa-chalkboard-teacher';
                        } elseif ($authUser->isOrganization()) {
                            $dashUrl = url('/panel');
                            $dashTitle = $rtl ? 'لوحة المؤسسة' : ($locale == 'fr' ? 'Espace Organisation' : 'Organization Panel');
                            $dashIcon = 'fas fa-university';
                        } else {
                            $dashUrl = url('/panel');
                            $dashTitle = $rtl ? 'لوحة الطالب' : ($locale == 'fr' ? 'Espace Étudiant' : 'Student Dashboard');
                            $dashIcon = 'fas fa-user-graduate';
                        }
                    @endphp
                    <a href="{{ $dashUrl }}" class="home-header-account btn-amber px-5 py-2.5 rounded-full text-sm font-bold flex items-center gap-2 shadow-lg" style="font-family: var(--font-ar-display), 'Alexandria', sans-serif;">
                        <i class="{{ $dashIcon }} text-xs"></i>
                        <span>{{ $dashTitle }}</span>
                    </a>
                @else
                    <a href="{{ url('/login') }}" class="home-header-account hidden sm:inline-flex btn-glass-quiet px-4 py-2 rounded-full text-xs sm:text-sm font-medium">
                        {{ $rtl ? 'تسجيل الدخول' : ($locale == 'fr' ? 'Connexion' : 'Sign In') }}
                    </a>
                    <a href="{{ url('/register') }}" class="home-header-account btn-amber px-5 py-2.5 rounded-full text-sm font-bold shadow-lg" style="font-family: var(--font-ar-display), 'Alexandria', sans-serif;">
                        {{ $rtl ? 'ابدأ الآن' : 'Get Started' }}
                    </a>
                @endauth

                <!-- Mobile Menu Button -->
                <button type="button" id="mobileMenuBtn" class="lg:hidden p-2 rounded-xl bg-white/5 border border-white/10 text-gray-300 hover:text-white focus:outline-none" aria-label="{{ ['ar' => 'فتح القائمة', 'en' => 'Open menu', 'fr' => 'Ouvrir le menu'][$locale] ?? 'Open menu' }}" aria-expanded="false" aria-controls="mobileDrawer">
                    <i class="fas fa-bars text-lg"></i>
                </button>
            </div>

        </div>
    </header>

    <!-- Mobile Drawer -->
    <div id="mobileDrawer" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex flex-col justify-between p-6">
        <div class="flex items-center justify-between pb-6 border-b border-white/10">
            <span class="afiidah-logo-badge text-sm">أفــئـدة</span>
            <button type="button" id="closeMobileDrawer" aria-label="{{ ['ar' => 'إغلاق القائمة', 'en' => 'Close menu', 'fr' => 'Fermer le menu'][$locale] ?? 'Close menu' }}" class="p-2 rounded-full bg-white/10 text-gray-300 hover:text-white">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <nav class="flex flex-col gap-4 text-lg font-bold text-white" style="font-family: var(--font-ar-display), 'Alexandria', sans-serif;">
            <a href="#impact" class="py-2 border-b border-white/5">{{ $rtl ? 'أثر القرآن' : 'Vision' }}</a>
            <a href="#tracks" class="py-2 border-b border-white/5">{{ $rtl ? 'المسارات العلمية' : 'Tracks' }}</a>
            <a href="#courses" class="py-2 border-b border-white/5">{{ $rtl ? 'حلقات الإقراء' : 'Courses' }}</a>
            <a href="#why-us" class="py-2 border-b border-white/5">{{ $rtl ? 'منهجيتنا' : 'Methodology' }}</a>
            <a href="#journey" class="py-2 border-b border-white/5">{{ $rtl ? 'رحلة الطالب' : 'Journey' }}</a>
            <a href="#testimonials" class="py-2">{{ $rtl ? 'تزكيات الدارسين' : 'Testimonials' }}</a>
        </nav>
        <div class="flex flex-col gap-3 pt-6 border-t border-white/10">
            @guest
                <a href="{{ url('/login') }}" class="btn-glass-quiet py-3 text-center rounded-xl text-sm font-bold">{{ $rtl ? 'تسجيل الدخول' : 'Sign In' }}</a>
                <a href="{{ url('/register') }}" class="btn-amber py-3 text-center rounded-xl text-sm font-bold">{{ $rtl ? 'إنشاء حساب جديد' : 'Register' }}</a>
            @else
                <a href="{{ $dashUrl ?? url('/panel') }}" class="btn-amber py-3 text-center rounded-xl text-sm font-bold flex items-center justify-center gap-2">
                    <i class="{{ $dashIcon ?? 'fas fa-user-graduate' }} text-sm"></i>
                    <span>{{ $dashTitle ?? ($rtl ? 'لوحة التحكم' : 'Dashboard') }}</span>
                </a>
            @endguest
        </div>
    </div>

    <!-- ================= 1. CINEMATIC HERO SECTION ================= -->
    <section class="home-hero relative min-h-[92vh] flex items-center pt-28 pb-16 px-5 md:px-10 overflow-hidden">
        
        <!-- Photographic Background with Vignette & Wet Marble Ambiance -->
        <div class="absolute inset-0 z-0">
            <img src="/assets/afiidah/hero_mosque.jpg" alt="Afiidah Sacred Mosque Sanctuary" class="w-full h-full object-cover object-center filter brightness-[0.45] contrast-[1.1] scale-105">
            <!-- Radial and Gradient Overlays for Readability and Depth -->
            <div class="absolute inset-0 bg-gradient-to-t from-[#040e14] via-[#040e14]/75 to-[#040e14]/40"></div>
            <div class="absolute inset-0 bg-gradient-to-r {{ $rtl ? 'from-[#040e14]/90 via-[#040e14]/65 to-transparent' : 'from-transparent via-[#040e14]/65 to-[#040e14]/90' }}"></div>
        </div>

        <div class="max-w-7xl mx-auto w-full relative z-10">
            <div class="max-w-3xl">
                
                <!-- Sacred Quranic Badge -->
                <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-white/5 border border-amber-500/30 backdrop-blur-xl mb-6 reveal-init">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    <span class="text-xs md:text-sm font-quran text-amber-300 font-medium tracking-wide">
                        {{ $rtl ? '﴿ إِنَّ هَٰذَا الْقُرْآنَ يَهْدِي لِلَّتِي هِيَ أَقْوَمُ ﴾' : '“Indeed, this Qur’an guides to that which is most suitable.”' }}
                    </span>
                </div>

                <!-- Main Contemplative Headline (Direct from Instagram Identity) -->
                <h1 class="text-3xl sm:text-5xl md:text-6xl font-black text-white leading-[1.2] md:leading-[1.18] mb-6 reveal-init" style="transition-delay: 0.1s;">
                    @if($rtl)
                        لا تحتاج أن تكون مستعدّاً تماماً.. <br class="hidden sm:inline">
                        <span class="amber-text">كي تبدأ مع القرآن</span>
                    @elseif($locale == 'fr')
                        Vous n’avez pas besoin d’être parfait.. <br class="hidden sm:inline">
                        <span class="amber-text">Pour commencer avec le Coran</span>
                    @else
                        You do not need to be fully ready.. <br class="hidden sm:inline">
                        <span class="amber-text">To begin with the Qur’an</span>
                    @endif
                </h1>

                <!-- Eloquent Subtitle -->
                <p class="text-base sm:text-lg md:text-xl text-gray-200 leading-relaxed font-light mb-8 max-w-2xl reveal-init" style="transition-delay: 0.2s;">
                    @if($rtl)
                        فبعض الأشياء، لا نتهيّأ لها قبل أن نبدأ؛ بل نتهيّأ لها ونحن نسير. <br class="hidden sm:inline">
                        صرحٌ قرآني وتعليمي يُعنى برعاية الفطرة، وبناء الروح، ومدارسة كتاب الله بالسند المتصل على أيدي معلمين ربانيين.
                    @elseif($locale == 'fr')
                        Certaines choses ne se préparent pas avant de commencer, mais se découvrent chemin faisant. Une académie dédiée à la préservation de la saine nature et à l'élévation de l'âme à travers les sciences coraniques authentiques.
                    @else
                        Some journeys are not prepared for before we start; we are shaped by them as we walk. An authentic academy devoted to nurturing the soul, preserving Fitrah, and learning the Holy Qur’an with verified transmission.
                    @endif
                </p>

                <!-- Call to Action Buttons -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 mb-12 reveal-init" style="transition-delay: 0.3s;">
                    <a href="{{ url('/register') }}" class="btn-amber px-8 py-4 rounded-full text-base font-bold text-center flex items-center justify-center gap-2">
                        <span>{{ $rtl ? 'ابدأ رحلتك الآن' : ($locale == 'fr' ? 'Commencez votre parcours dès maintenant' : 'Start Your Journey Now') }}</span>
                        <i class="fas {{ $rtl ? 'fa-arrow-left' : 'fa-arrow-right' }} text-xs"></i>
                    </a>
                    <a href="#impact" class="btn-glass-quiet px-7 py-4 rounded-full text-base font-semibold text-center flex items-center justify-center gap-2">
                        <i class="fas fa-compass text-amber-400"></i>
                        <span>{{ $rtl ? 'استكشف رؤيتنا' : 'Explore Our Vision' }}</span>
                    </a>
                </div>

                <!-- Glassmorphic Highlights Stats Bar -->
                <div class="grid grid-cols-3 gap-3 sm:gap-6 pt-6 border-t border-white/10 reveal-init" style="transition-delay: 0.4s;">
                    <div class="ios-liquid-card p-3 sm:p-4 text-center">
                        <span class="text-lg sm:text-2xl font-black text-amber-400 block">سَنَدٌ</span>
                        <span class="text-[11px] sm:text-xs text-gray-300 font-medium">{{ $rtl ? 'متصل بروايات متواترة' : 'Verified Transmission' }}</span>
                    </div>
                    <div class="ios-liquid-card p-3 sm:p-4 text-center">
                        <span class="text-lg sm:text-2xl font-black text-white block">صُحبَةٌ</span>
                        <span class="text-[11px] sm:text-xs text-gray-300 font-medium">{{ $rtl ? 'معلمون مجازون ربانيون' : 'Certified Scholars' }}</span>
                    </div>
                    <div class="ios-liquid-card p-3 sm:p-4 text-center">
                        <span class="text-lg sm:text-2xl font-black text-amber-400 block">فِطرَةٌ</span>
                        <span class="text-[11px] sm:text-xs text-gray-300 font-medium">{{ $rtl ? 'رعاية تناسب جميع الأعمار' : 'Fitrah Preserved' }}</span>
                    </div>
                </div>

            </div>
        </div>

    </section>

    <!-- ================= 2. THE SPIRITUAL IMPACT (Direct from Instagram Identity) ================= -->
    <section id="impact" class="py-24 px-5 md:px-10 relative z-10 border-t border-white/5 bg-[#030c11]">
        <div class="max-w-7xl mx-auto">
            
            <!-- Section Header -->
            <div class="text-center max-w-2xl mx-auto mb-16 reveal-init">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2.5 inline-block">
                    {{ $rtl ? 'حقيقة الأثر القرآني' : 'The Essence of Quranic Impact' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight mb-4">
                    {{ $rtl ? 'القرآن لا يُضيف إلى الإنسان كلمات.. بل يُعيد بناء روحه' : 'The Qur’an was never meant to be something you only finish. It was meant to stay with you.' }}
                </h2>
                <p class="text-sm sm:text-base text-gray-300 leading-relaxed font-light">
                    {{ $rtl ? 'رسالتنا في أفئدة لا تقتصر على تلقين الحروف، بل تتجاوزها إلى غرس السكينة، وتزكية النفس، وتنشئة أجيال ترتبط بالوحي فهماً وتطبيقاً.' : 'Our mission goes beyond rote recitation. It is a transformative journey to restore inner serenity, instill core values, and anchor hearts upon divine guidance.' }}
                </p>
            </div>

            <!-- 3 Cinematic Cards matching the Instagram Slides -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
                
                <!-- Card 1: Quran Stand -->
                <div class="ios-liquid-card overflow-hidden group flex flex-col justify-between reveal-init">
                    <div class="relative aspect-[4/3] overflow-hidden">
                        <img src="/assets/afiidah/quran_stand.jpg" alt="The Holy Quran on Stand" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#081a24] via-transparent to-transparent"></div>
                        <span class="absolute top-3.5 {{ $rtl ? 'right-3.5' : 'left-3.5' }} px-3 py-1 rounded-full bg-black/60 backdrop-blur-md text-amber-300 border border-amber-500/30 text-xs font-bold">
                            {{ $rtl ? 'صحبة الآيات' : 'Living with the Qur’an' }}
                        </span>
                    </div>
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-white mb-2 leading-snug">
                            {{ $rtl ? 'ليس أعظم ما يفعله القرآن أن يُحفَظ.. بل أن يُغيّر من يحفظه' : '“The Qur’an was never meant to be something you only finish. It was meant to stay with you.”' }}
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light">
                            {{ $rtl ? 'الحفظ غاية مباركة، لكن الغاية الأسمى هي أن تسري معاني الآيات في الوجدان، فتُصلح السريرة وتستقيم بها الجوارح.' : 'Memorization is a noble milestone, but the ultimate fruit is allowing the sacred verses to illuminate the heart and guide one’s life.' }}
                        </p>
                    </div>
                </div>

                <!-- Card 2: Child Learning -->
                <div class="ios-liquid-card overflow-hidden group flex flex-col justify-between reveal-init" style="transition-delay: 0.15s;">
                    <div class="relative aspect-[4/3] overflow-hidden">
                        <img src="/assets/afiidah/child_quran.jpg" alt="Young Child Learning Quran" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#081a24] via-transparent to-transparent"></div>
                        <span class="absolute top-3.5 {{ $rtl ? 'right-3.5' : 'left-3.5' }} px-3 py-1 rounded-full bg-black/60 backdrop-blur-md text-amber-300 border border-amber-500/30 text-xs font-bold">
                            {{ $rtl ? 'رعاية الفطرة' : 'Preserving Fitrah' }}
                        </span>
                    </div>
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-white mb-2 leading-snug">
                            {{ $rtl ? 'طفلك يتعلّم كل يوم من شيء ما.. فما الذي يشكّل وجدانه؟' : '“Your child is learning from something every day. The question is: what is shaping them?”' }}
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light">
                            {{ $rtl ? 'في عالم متسارع تزدحم فيه المؤثرات، نمنح طفلك حصناً آمناً وبيئة نقية يتعلّم فيها القرآن بمحبة ورفق وألفة تلازمه طوال عمره.' : 'In a distracted world, we offer your child a sanctuary where they learn Allah’s book with warmth, patience, and reverence that stays for life.' }}
                        </p>
                    </div>
                </div>

                <!-- Card 3: Seeker Reciting -->
                <div class="ios-liquid-card overflow-hidden group flex flex-col justify-between reveal-init" style="transition-delay: 0.3s;">
                    <div class="relative aspect-[4/3] overflow-hidden">
                        <img src="/assets/afiidah/seeker_reciting.jpg" alt="Seeker of Knowledge Reciting" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#081a24] via-transparent to-transparent"></div>
                        <span class="absolute top-3.5 {{ $rtl ? 'right-3.5' : 'left-3.5' }} px-3 py-1 rounded-full bg-black/60 backdrop-blur-md text-amber-300 border border-amber-500/30 text-xs font-bold">
                            {{ $rtl ? 'تيسير البدايات' : 'Open Doors' }}
                        </span>
                    </div>
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-white mb-2 leading-snug">
                            {{ $rtl ? 'لا تحتاج إلى لسانٍ معصوم لتبدأ.. بل تحتاج إلى مكانٍ تبدأ منه' : '“You do not need perfect Arabic to begin with the Qur’an. You only need a place to begin.”' }}
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light">
                            {{ $rtl ? 'مهما كان مستواك أو عمرك، أبواب التعلّم مفتوحة بالصبر والتدرج، مع مشايخ يأخذون بيدك خطوة بخطوة حتى يستقيم لسانك ويفيض قلبك بالنور.' : 'No matter your age or Arabic level, our teachers meet you with grace, patience, and step-by-step guidance until your recitation flows with beauty.' }}
                        </p>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- ================= 3. CORE EDUCATIONAL TRACKS ================= -->
    <section id="tracks" class="py-24 px-5 md:px-10 relative z-10">
        <div class="max-w-7xl mx-auto">
            
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-16 gap-6 reveal-init">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2 block">
                        {{ $rtl ? 'المسارات التعليمية في أفئدة' : 'Academic Pathways' }}
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-white">
                        {{ $rtl ? 'منظومة شرعية متكاملة مؤصّلة' : 'Comprehensive Islamic Curriculum' }}
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-gray-300 max-w-md font-light leading-relaxed">
                    {{ $rtl ? 'برامج ومقارئ تم إعدادها بعناية لتلائم المتدرجين والراغبين في نيل الإجازات بالسند المتصل أو تأسيس العلوم الشرعية.' : 'Systematic programs crafted for beginners and advanced seekers seeking traditional Sanad certification and grounded comprehension.' }}
                </p>
            </div>

            <!-- 6 Liquid Glass Track Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <!-- Track 1: Quran & Tajweed -->
                <div class="ios-liquid-card p-7 group reveal-init">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 text-xl mb-5 group-hover:scale-110 transition-transform">
                        <i class="fas fa-quran"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2 group-hover:text-amber-300 transition-colors">
                        {{ $rtl ? 'مقارئ القرآن الكريم والإجازات' : 'Quran Recitation & Sanad' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mb-4">
                        {{ $rtl ? 'حلقات إقراء مباشرة لتصحيح التلاوة وضبط أحكام التجويد، مع مسارات متقدمة لنيل الإجازة بالسند المتصل إلى النبي ﷺ بروايتي حفص وشعبة وغيرها.' : 'Direct reading circles for precise Tajweed, comprehensive memorization, and continuous Sanad authorization.' }}
                    </p>
                    <a href="{{ url('/classes') }}" class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        <span>{{ $rtl ? 'استكشف المقارئ المتاحة' : 'View Circles' }}</span>
                        <i class="fas {{ $rtl ? 'fa-angle-left' : 'fa-angle-right' }}"></i>
                    </a>
                </div>

                <!-- Track 2: Arabic Language -->
                <div class="ios-liquid-card p-7 group reveal-init" style="transition-delay: 0.1s;">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 text-xl mb-5 group-hover:scale-110 transition-transform">
                        <i class="fas fa-feather-pointed"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2 group-hover:text-amber-300 transition-colors">
                        {{ $rtl ? 'اللغة العربية والبيان القرآني' : 'Arabic & Quranic Linguistics' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mb-4">
                        {{ $rtl ? 'منهج حي لتعليم النحو والصرف والبلاغة وتذوق معاني المفردات القرآنية، للناطقين بالعربية ولغير الناطقين بها بأساليب تعليمية معاصرة.' : 'A living approach to Arabic grammar, syntax, and rhetoric to deeply understand the vocabulary of revelation.' }}
                    </p>
                    <a href="{{ url('/classes') }}" class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        <span>{{ $rtl ? 'تفاصيل مسار اللغة' : 'Explore Arabic' }}</span>
                        <i class="fas {{ $rtl ? 'fa-angle-left' : 'fa-angle-right' }}"></i>
                    </a>
                </div>

                <!-- Track 3: Hadith Sciences -->
                <div class="ios-liquid-card p-7 group reveal-init" style="transition-delay: 0.2s;">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 text-xl mb-5 group-hover:scale-110 transition-transform">
                        <i class="fas fa-scroll"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2 group-hover:text-amber-300 transition-colors">
                        {{ $rtl ? 'الحديث الشريف والسنة النبوية' : 'Hadith & Prophetic Sunnah' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mb-4">
                        {{ $rtl ? 'قراءة وشرح الأصول والكتب الستة والمصنفات الحديثية، مع العناية بفقه المتون ودراسة أصول الرواية ومصطلح الحديث.' : 'Study of authentic Hadith compendiums with careful exposition of their meanings, rulings, and transmission chains.' }}
                    </p>
                    <a href="{{ url('/classes') }}" class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        <span>{{ $rtl ? 'مجالس الحديث' : 'Hadith Circles' }}</span>
                        <i class="fas {{ $rtl ? 'fa-angle-left' : 'fa-angle-right' }}"></i>
                    </a>
                </div>

                <!-- Track 4: Fiqh & Jurisprudence -->
                <div class="ios-liquid-card p-7 group reveal-init" style="transition-delay: 0.3s;">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 text-xl mb-5 group-hover:scale-110 transition-transform">
                        <i class="fas fa-scale-balanced"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2 group-hover:text-amber-300 transition-colors">
                        {{ $rtl ? 'الفقه الإسلامي وأصوله' : 'Islamic Jurisprudence (Fiqh)' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mb-4">
                        {{ $rtl ? 'مدارسة الأحكام الفقهية العملية من العبادات والمعاملات وفق منهجية وسطية منضبطة بالدليل ومراعية لمقاصد الشريعة وفقه الواقع.' : 'Grounded study of devotional worship and transactions following principled methodologies rooted in revelation.' }}
                    </p>
                    <a href="{{ url('/classes') }}" class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        <span>{{ $rtl ? 'دورات الفقه وأصوله' : 'Fiqh Programs' }}</span>
                        <i class="fas {{ $rtl ? 'fa-angle-left' : 'fa-angle-right' }}"></i>
                    </a>
                </div>

                <!-- Track 5: Aqeedah & Theology -->
                <div class="ios-liquid-card p-7 group reveal-init" style="transition-delay: 0.4s;">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 text-xl mb-5 group-hover:scale-110 transition-transform">
                        <i class="fas fa-kaaba"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2 group-hover:text-amber-300 transition-colors">
                        {{ $rtl ? 'العقيدة الإسلامية والتوحيد' : 'Islamic Creed & Theology' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mb-4">
                        {{ $rtl ? 'ترسيخ أركان الإيمان وبناء اليقين العقدي الصافي المستمد من الوحي، مع تفنيد الشبهات المعاصرة بلغة علمية برهانية رصينة.' : 'Strengthening core tenets of faith with pure rational and textual proofs, dispelling contemporary doubts with clarity.' }}
                    </p>
                    <a href="{{ url('/classes') }}" class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        <span>{{ $rtl ? 'مساق العقيدة واليقين' : 'Creed Studies' }}</span>
                        <i class="fas {{ $rtl ? 'fa-angle-left' : 'fa-angle-right' }}"></i>
                    </a>
                </div>

                <!-- Track 6: Tazkiyah & Moral Conduct -->
                <div class="ios-liquid-card p-7 group reveal-init" style="transition-delay: 0.5s;">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-300 text-xl mb-5 group-hover:scale-110 transition-transform">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2 group-hover:text-amber-300 transition-colors">
                        {{ $rtl ? 'تزكية النفس وأعمال القلوب' : 'Spiritual Purification (Tazkiyah)' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mb-4">
                        {{ $rtl ? 'العناية بالجانب الإيماني والسلوكي: الخشوع، والإخلاص، والتوكل، وآداب طالب العلم، لتحويل المعرفة إلى خلقٍ حي وسكينة دائمة.' : 'Cultivating sincerity, humility, and high character to transform sacred knowledge into living moral grace.' }}
                    </p>
                    <a href="{{ url('/classes') }}" class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        <span>{{ $rtl ? 'مجالس التزكية والرقائق' : 'Spiritual Ethics' }}</span>
                        <i class="fas {{ $rtl ? 'fa-angle-left' : 'fa-angle-right' }}"></i>
                    </a>
                </div>

            </div>

        </div>
    </section>

    <!-- ================= 4. FEATURED COURSES & CIRCLES ================= -->
    <section id="courses" class="py-24 px-5 md:px-10 relative z-10 bg-[#030b10] border-t border-b border-white/5">
        <div class="max-w-7xl mx-auto">
            
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-14 gap-4 reveal-init">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2 block">
                        {{ $rtl ? 'حلقات الإقراء والدورات الحالية' : 'Active Study Circles' }}
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-white">
                        {{ $rtl ? 'مقاعد مدارسة القرآن والعلوم' : 'Join an Active Circle' }}
                    </h2>
                </div>
                <a href="{{ url('/classes') }}" class="btn-glass-quiet px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold inline-flex items-center gap-2 self-start sm:self-auto">
                    <span>{{ $rtl ? 'عرض جميع الدورات' : 'All Courses' }}</span>
                    <i class="fas {{ $rtl ? 'fa-arrow-left' : 'fa-arrow-right' }} text-xs"></i>
                </a>
            </div>

            <!-- Dynamic or Fallback Course Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @if(isset($featuredWebinars) && $featuredWebinars->count() > 0)
                    @foreach($featuredWebinars as $webinar)
                        <div class="ios-liquid-card overflow-hidden flex flex-col justify-between group reveal-init">
                            <div>
                                <div class="relative aspect-video overflow-hidden">
                                    <img src="{{ $webinar->getImage() }}" alt="{{ $webinar->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                                    <span class="absolute top-3 {{ $rtl ? 'right-3' : 'left-3' }} px-3 py-1 rounded-full bg-petrol-800/90 text-amber-300 font-bold text-xs border border-amber-500/30">
                                        {{ (!empty($webinar->price) && $webinar->price > 0) ? handlePrice($webinar->price) : ($rtl ? 'مجاني' : 'Free') }}
                                    </span>
                                </div>
                                <div class="p-5">
                                    <span class="text-[11px] font-semibold text-amber-400 uppercase tracking-wider block mb-1">
                                        {{ $webinar->category->title ?? ($rtl ? 'علوم شرعية' : 'Islamic Studies') }}
                                    </span>
                                    <a href="{{ url($webinar->getUrl()) }}">
                                        <h3 class="text-sm sm:text-base font-bold text-white line-clamp-2 group-hover:text-amber-300 transition-colors">
                                            {{ $webinar->title }}
                                        </h3>
                                    </a>
                                    <div class="flex items-center gap-2.5 mt-4 pt-3 border-t border-white/10 text-xs text-gray-300">
                                        <i class="fas fa-chalkboard-user text-amber-400"></i>
                                        <span class="truncate">{{ $webinar->teacher->full_name ?? ($rtl ? 'معلّم في أفئدة' : 'Afiidah teacher') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="p-5 pt-0">
                                <a href="{{ url($webinar->getUrl()) }}" class="block w-full py-2.5 rounded-xl bg-white/10 hover:bg-amber-500 hover:text-petrol-950 text-white text-center text-xs font-bold transition-all">
                                    {{ $rtl ? 'تفاصيل الحلقة والتسجيل' : 'Details & Enroll' }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                @else
                    <!-- High-End Authentic Islamic Fallback Circles -->
                    <div class="ios-liquid-card overflow-hidden flex flex-col justify-between group reveal-init">
                        <div>
                            <div class="relative aspect-video overflow-hidden">
                                <img src="/assets/afiidah/quran_stand.jpg" alt="Quran Recitation" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                                <span class="absolute top-3 {{ $rtl ? 'right-3' : 'left-3' }} px-3 py-1 rounded-full bg-petrol-800/90 text-amber-300 font-bold text-xs border border-amber-500/30">
                                    {{ $rtl ? 'سند متصل' : 'Sanad Circle' }}
                                </span>
                            </div>
                            <div class="p-5">
                                <span class="text-[11px] font-semibold text-amber-400 uppercase block mb-1">{{ $rtl ? 'القرآن الكريم' : 'Quran' }}</span>
                                <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-amber-300 transition-colors">
                                    {{ $rtl ? 'مقرأة الإتقان والإجازة برواية حفص' : 'Hafs Recitation & Sanad Circle' }}
                                </h3>
                                <p class="text-xs text-gray-300 mt-2 line-clamp-2 font-light">
                                    {{ $rtl ? 'جلسات إقراء مباشرة لتصحيح التلاوة وضبط المخارج ونيل الإجازة بالسند المتصل.' : 'Direct reading sessions with certified Quran scholars.' }}
                                </p>
                            </div>
                        </div>
                        <div class="p-5 pt-0">
                            <a href="{{ url('/classes') }}" class="block w-full py-2.5 rounded-xl bg-white/10 hover:bg-amber-500 hover:text-petrol-950 text-white text-center text-xs font-bold transition-all">
                                {{ $rtl ? 'الانضمام للمقرأة' : 'Join Circle' }}
                            </a>
                        </div>
                    </div>

                    <div class="ios-liquid-card overflow-hidden flex flex-col justify-between group reveal-init" style="transition-delay: 0.1s;">
                        <div>
                            <div class="relative aspect-video overflow-hidden">
                                <img src="/assets/afiidah/child_quran.jpg" alt="Children Fitrah Circle" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                                <span class="absolute top-3 {{ $rtl ? 'right-3' : 'left-3' }} px-3 py-1 rounded-full bg-petrol-800/90 text-amber-300 font-bold text-xs border border-amber-500/30">
                                    {{ $rtl ? 'جيل الفطرة' : 'Young Seekers' }}
                                </span>
                            </div>
                            <div class="p-5">
                                <span class="text-[11px] font-semibold text-amber-400 uppercase block mb-1">{{ $rtl ? 'الأطفال والناشئة' : 'Children' }}</span>
                                <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-amber-300 transition-colors">
                                    {{ $rtl ? 'برنامج غرس النور للناشئة' : 'Sacred Foundations for Children' }}
                                </h3>
                                <p class="text-xs text-gray-300 mt-2 line-clamp-2 font-light">
                                    {{ $rtl ? 'تحفيظ وتلقين بأحدث الوسائل التفاعلية مع غرس الآداب والأخلاق الإسلامية.' : 'Interactive recitation and foundational Islamic values for kids.' }}
                                </p>
                            </div>
                        </div>
                        <div class="p-5 pt-0">
                            <a href="{{ url('/classes') }}" class="block w-full py-2.5 rounded-xl bg-white/10 hover:bg-amber-500 hover:text-petrol-950 text-white text-center text-xs font-bold transition-all">
                                {{ $rtl ? 'تسجيل طفلك' : 'Enroll Child' }}
                            </a>
                        </div>
                    </div>

                    <div class="ios-liquid-card overflow-hidden flex flex-col justify-between group reveal-init" style="transition-delay: 0.2s;">
                        <div>
                            <div class="relative aspect-video overflow-hidden">
                                <img src="/assets/afiidah/seeker_reciting.jpg" alt="Arabic Language" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                                <span class="absolute top-3 {{ $rtl ? 'right-3' : 'left-3' }} px-3 py-1 rounded-full bg-petrol-800/90 text-amber-300 font-bold text-xs border border-amber-500/30">
                                    {{ $rtl ? 'تأسيسي' : 'Foundations' }}
                                </span>
                            </div>
                            <div class="p-5">
                                <span class="text-[11px] font-semibold text-amber-400 uppercase block mb-1">{{ $rtl ? 'اللغة العربية' : 'Arabic' }}</span>
                                <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-amber-300 transition-colors">
                                    {{ $rtl ? 'مفتاح البيان لفهم لسان القرآن' : 'Foundations of Quranic Arabic' }}
                                </h3>
                                <p class="text-xs text-gray-300 mt-2 line-clamp-2 font-light">
                                    {{ $rtl ? 'تأسيس لغوي متكامل يبدأ من الحرف وحتى تذوق البلاغة والبيان القرآني.' : 'Comprehensive Arabic syntax and vocabulary mastery.' }}
                                </p>
                            </div>
                        </div>
                        <div class="p-5 pt-0">
                            <a href="{{ url('/classes') }}" class="block w-full py-2.5 rounded-xl bg-white/10 hover:bg-amber-500 hover:text-petrol-950 text-white text-center text-xs font-bold transition-all">
                                {{ $rtl ? 'تفاصيل المساق' : 'View Course' }}
                            </a>
                        </div>
                    </div>

                    <div class="ios-liquid-card overflow-hidden flex flex-col justify-between group reveal-init" style="transition-delay: 0.3s;">
                        <div>
                            <div class="relative aspect-video overflow-hidden">
                                <img src="/assets/afiidah/hero_mosque.jpg" alt="Islamic Sciences" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                                <span class="absolute top-3 {{ $rtl ? 'right-3' : 'left-3' }} px-3 py-1 rounded-full bg-petrol-800/90 text-amber-300 font-bold text-xs border border-amber-500/30">
                                    {{ $rtl ? 'تأصيلي' : 'Comprehensive' }}
                                </span>
                            </div>
                            <div class="p-5">
                                <span class="text-[11px] font-semibold text-amber-400 uppercase block mb-1">{{ $rtl ? 'الفقه والحديث' : 'Fiqh & Hadith' }}</span>
                                <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-amber-300 transition-colors">
                                    {{ $rtl ? 'مدارسة عمدة الأحكام في الفقه والحديث' : 'Umdat Al-Ahkam Commentary' }}
                                </h3>
                                <p class="text-xs text-gray-300 mt-2 line-clamp-2 font-light">
                                    {{ $rtl ? 'شرح أحاديث الأحكام وتطبيقاتها الفقهية بروح ميسرة تخدم العبادة والمعاملة.' : 'In-depth study of legal Prophetic Hadith.' }}
                                </p>
                            </div>
                        </div>
                        <div class="p-5 pt-0">
                            <a href="{{ url('/classes') }}" class="block w-full py-2.5 rounded-xl bg-white/10 hover:bg-amber-500 hover:text-petrol-950 text-white text-center text-xs font-bold transition-all">
                                {{ $rtl ? 'الالتحاق بالمجلس' : 'Enroll Now' }}
                            </a>
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </section>

    <!-- ================= 5. THE AFIIDAH METHODOLOGY (WHY US) ================= -->
    <section id="why-us" class="py-24 px-5 md:px-10 relative z-10">
        <div class="max-w-7xl mx-auto">
            
            <div class="text-center max-w-2xl mx-auto mb-16 reveal-init">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2.5 inline-block">
                    {{ $rtl ? 'ركائز أكاديمية أفئدة' : 'Our Guiding Pillars' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight mb-4">
                    {{ $rtl ? 'علمٌ يؤخذ بالاتصال.. ورعاية تُحيي القلوب' : 'Knowledge Received Through Direct Lineage, Nurturing the Heart' }}
                </h2>
                <p class="text-sm sm:text-base text-gray-300 leading-relaxed font-light">
                    {{ $rtl ? 'نجمع بين أصالة التلقي عن أهل العلم والقرآن عبر القرون، وبين أرقى الوسائل التقنية المعاصرة التي تيسر التعلّم في كل زمان ومكان.' : 'Bridging verified traditional scholarship transmitted generation to generation with an elegant, modern digital experience.' }}
                </p>
            </div>

            <!-- 4 Pillars Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                <!-- Pillar 1 -->
                <div class="ios-liquid-card p-7 text-center reveal-init">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-400 text-2xl mx-auto mb-5">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2.5">{{ $rtl ? 'أصالة السند والإجازة' : 'Verified Sanad Lineage' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'سلاسل رواية موصولة إلى رسول الله ﷺ في القرآن الكريم وكتب السنة المشرفة، تمنح الدارس الثقة والطمأنينة.' : 'Unbroken chains of transmission to the Prophet ﷺ in Quran and Hadith compendiums.' }}
                    </p>
                </div>

                <!-- Pillar 2 -->
                <div class="ios-liquid-card p-7 text-center reveal-init" style="transition-delay: 0.15s;">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-400 text-2xl mx-auto mb-5">
                        <i class="fas fa-users-viewfinder"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2.5">{{ $rtl ? 'معلّمون ربانيون' : 'Devoted Mentors' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'اختيار دقيق لنخبة من حفظة كتاب الله وأهل التخصص ممن جمعوا بين العلم الوافر وحسن الخلق والصبر على المتعلم.' : 'Handpicked teachers combining scholarly mastery, patient pedagogical warmth, and moral integrity.' }}
                    </p>
                </div>

                <!-- Pillar 3 -->
                <div class="ios-liquid-card p-7 text-center reveal-init" style="transition-delay: 0.3s;">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-400 text-2xl mx-auto mb-5">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2.5">{{ $rtl ? 'رعاية المراحل والفطرة' : 'Tailored to All Ages' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'مناهج خاصة بالناشئة تُحببهم في الطاعة والقرآن، ومسارات مرنة للبالغين تراعي مشاغل الحياة اليومية.' : 'Specialized tracks preserving children’s natural Fitrah and flexible adult programs suited to busy lifestyles.' }}
                    </p>
                </div>

                <!-- Pillar 4 -->
                <div class="ios-liquid-card p-7 text-center reveal-init" style="transition-delay: 0.45s;">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-400 text-2xl mx-auto mb-5">
                        <i class="fas fa-laptop-code"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2.5">{{ $rtl ? 'بيئة تفاعلية هادئة' : 'Serene Digital Space' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'فصول افتراضية عالية النقاء مصممة لتوفير أعلى درجات التركيز والسكينة ومتابعة الحضور والإنجاز بدقة.' : 'Distraction-free virtual classrooms optimized for clarity, focused listening, and continuous progress tracking.' }}
                    </p>
                </div>

            </div>

        </div>
    </section>

    <!-- ================= 6. THE LEARNER'S JOURNEY ================= -->
    <section id="journey" class="py-24 px-5 md:px-10 relative z-10 bg-[#030c11] border-t border-white/5">
        <div class="max-w-7xl mx-auto">
            
            <div class="text-center max-w-2xl mx-auto mb-16 reveal-init">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2.5 inline-block">
                    {{ $rtl ? 'مسار الانضمام' : 'Your Journey' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight">
                    {{ $rtl ? 'أربع خطوات تضعك في ركب أهل القرآن' : 'Four Simple Steps to Begin' }}
                </h2>
            </div>

            <!-- 4 Steps Flow -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 relative">
                
                <!-- Step 1 -->
                <div class="ios-liquid-card p-7 relative reveal-init">
                    <span class="text-3xl font-black text-amber-400/40 block mb-3">01</span>
                    <h3 class="text-base font-bold text-white mb-2">{{ $rtl ? 'تحديد المسار والهدف' : 'Choose Your Path' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'استكشف المقارئ والمسارات المتوفرة واختر ما يناسب رغبتك ومستواك الحالي.' : 'Select the Quranic circle or science track matching your aspirations.' }}
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="ios-liquid-card p-7 relative reveal-init" style="transition-delay: 0.15s;">
                    <span class="text-3xl font-black text-amber-400/40 block mb-3">02</span>
                    <h3 class="text-base font-bold text-white mb-2">{{ $rtl ? 'جلسة التقييم والتوجيه' : 'Placement & Guidance' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'لقاء فردي مع المشرف الأكاديمي لتحديد نقطة انطلاقك وإعداد خطة زمنية واضحة.' : 'A gentle 1-on-1 session to evaluate level and establish an achievable study plan.' }}
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="ios-liquid-card p-7 relative reveal-init" style="transition-delay: 0.3s;">
                    <span class="text-3xl font-black text-amber-400/40 block mb-3">03</span>
                    <h3 class="text-base font-bold text-white mb-2">{{ $rtl ? 'الملازمة والمجالسة الحيّة' : 'Live Interactive Circles' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'حضور الحلقات المباشرة والتلقي والمراجعة الدورية بصحبة المعلم ورفاق الدرب.' : 'Engage in live sessions, direct recitation feedback, and structured revision.' }}
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="ios-liquid-card p-7 relative reveal-init" style="transition-delay: 0.45s;">
                    <span class="text-3xl font-black text-amber-400/40 block mb-3">04</span>
                    <h3 class="text-base font-bold text-white mb-2">{{ $rtl ? 'نيل الإجازة والشهادة' : 'Certification & Sanad' }}</h3>
                    <p class="text-xs sm:text-sm text-gray-300 font-light leading-relaxed">
                        {{ $rtl ? 'إتمام المتطلبات واختبار الإتقان، ونيل شهادة إتمام صادرة عن أفئدة، أو الترشّح لمسار الإجازة وفق تقييم.' : 'Complete the requirements and the mastery test, then receive a completion certificate issued by Afiidah, or be put forward for the ijazah track subject to assessment.' }}
                    </p>
                </div>

            </div>

        </div>
    </section>

    <!-- ================= 7. STUDENT VOICES & TESTIMONIALS ================= -->
    <section id="testimonials" class="py-24 px-5 md:px-10 relative z-10">
        <div class="max-w-7xl mx-auto">
            
            <div class="text-center max-w-2xl mx-auto mb-16 reveal-init">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2.5 inline-block">
                    {{ $rtl ? 'أصوات الدارسين' : 'Voices of Seekers' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight">
                    {{ $rtl ? 'ثمار صحبة القرآن في أفئدة' : 'Transformative Experiences' }}
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
                
                <!-- Testimonial 1 -->
                <div class="ios-liquid-card p-7 flex flex-col justify-between reveal-init">
                    <div>
                        <div class="flex text-amber-400 text-xs mb-4 gap-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="text-gray-200 text-sm leading-relaxed italic font-light">
                            @if($rtl)
                                "كنت أتردد كثيراً بسبب شعوري بعدم الجاهزية وضيق الوقت.. لكن أسلوب مشايخ أفئدة بالرفق والتدرج أعاد لقلبي السكينة، وأتممت بحمد الله مراجعة خمسة أجزاء بإتقان لم أعهده."
                            @else
                                "I hesitated for months feeling unprepared, but Afiidah’s gentle, patient scholars renewed my relationship with the Qur’an completely."
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-3.5 mt-6 pt-4 border-t border-white/10">
                        <div class="w-10 h-10 rounded-full bg-petrol-700/70 border border-amber-500/40 flex items-center justify-center text-amber-300 font-bold text-sm">
                            ع
                        </div>
                        <div>
                            <h4 class="font-bold text-white text-sm">{{ $rtl ? 'عبد الرحمن بن خالد' : 'Abdulrahman K.' }}</h4>
                            <span class="text-[11px] text-amber-400">{{ $rtl ? 'دارس في مسار الإجازة' : 'Sanad Candidate' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Testimonial 2 -->
                <div class="ios-liquid-card p-7 flex flex-col justify-between reveal-init" style="transition-delay: 0.15s;">
                    <div>
                        <div class="flex text-amber-400 text-xs mb-4 gap-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="text-gray-200 text-sm leading-relaxed italic font-light">
                            @if($rtl)
                                "أكثر ما لمس قلبي هو أثر الحلقات على ابني (8 سنوات)؛ لم يعد الحفظ مجرد واجب ثقيل، بل ينتظر موعد المعلمة بشوق وشغف حقيقي."
                            @else
                                "What touched me most was the profound impact on my 8-year-old son. Recitation became his favorite part of the day, taught with pure love."
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-3.5 mt-6 pt-4 border-t border-white/10">
                        <div class="w-10 h-10 rounded-full bg-petrol-700/70 border border-amber-500/40 flex items-center justify-center text-amber-300 font-bold text-sm">
                            م
                        </div>
                        <div>
                            <h4 class="font-bold text-white text-sm">{{ $rtl ? 'أم عمر الأنصاري' : 'Umm Omar A.' }}</h4>
                            <span class="text-[11px] text-amber-400">{{ $rtl ? 'ولية أمر في برنامج الناشئة' : 'Parent of Young Seeker' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Testimonial 3 -->
                <div class="ios-liquid-card p-7 flex flex-col justify-between reveal-init" style="transition-delay: 0.3s;">
                    <div>
                        <div class="flex text-amber-400 text-xs mb-4 gap-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="text-gray-200 text-sm leading-relaxed italic font-light">
                            @if($rtl)
                                "الجمع بين الإجازة بالسند الصافي والبيئة الرقمية الهادئة بدون أي تشتيت شيء نادر وقيّم جداً. جزاكم الله خيراً على هذا الصرح المبارك."
                            @else
                                "Combining authentic Sanad with a tranquil, elegant digital environment is a rare treasure. May Allah bless this institution."
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-3.5 mt-6 pt-4 border-t border-white/10">
                        <div class="w-10 h-10 rounded-full bg-petrol-700/70 border border-amber-500/40 flex items-center justify-center text-amber-300 font-bold text-sm">
                            ي
                        </div>
                        <div>
                            <h4 class="font-bold text-white text-sm">{{ $rtl ? 'يوسف بن إدريس' : 'Youssef I.' }}</h4>
                            <span class="text-[11px] text-amber-400">{{ $rtl ? 'باحث في الدراسات الإسلامية' : 'Islamic Studies Researcher' }}</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- ================= 8. CLOSING CALL TO ACTION ================= -->
    <section class="py-20 px-5 md:px-10 relative z-10">
        <div class="max-w-5xl mx-auto">
            <div class="ios-liquid-card p-8 md:p-14 text-center relative overflow-hidden border border-amber-500/30 reveal-init">
                
                <!-- Background Ambient Glow -->
                <div class="absolute -top-24 -left-24 w-60 h-60 bg-amber-500/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -right-24 w-60 h-60 bg-petrol-600/30 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10">
                    <span class="afiidah-logo-badge text-xs mb-6 inline-block">أفــئـدة</span>
                    <h2 class="text-3xl sm:text-4xl md:text-5xl font-black text-white mb-5 leading-tight">
                        @if($rtl)
                            ﴿ وَفِي ذَٰلِكَ فَلْيَتَنَافَسِ <span class="amber-text">الْمُتَنَافِسُونَ</span> ﴾
                        @elseif($locale == 'fr')
                            « Et que ceux qui la convoitent <span class="amber-text">entrent en émulation</span> »
                        @else
                            “And for this let the competitors <span class="amber-text">compete</span>”
                        @endif
                    </h2>
                    <p class="text-gray-200 text-sm sm:text-base max-w-2xl mx-auto mb-8 leading-relaxed font-light">
                        {{ $rtl ? 'ابدأ اليوم خطوتك الأولى في مدارسة كتاب الله وسنة رسوله ﷺ، واجعل لروحك نصيباً من السكينة والبيان ونور العلم المؤصل.' : 'Enroll today in Afiidah Academy and begin a transformative lifelong journey in sacred sciences.' }}
                    </p>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <a href="{{ url('/register') }}" class="btn-amber px-9 py-4 rounded-full text-base font-bold w-full sm:w-auto">
                            {{ $rtl ? 'إنشاء حساب وبدء الدراسة' : 'Register Free Account' }}
                        </a>
                        <a href="{{ url('/pages/Contact-us') }}" class="btn-glass-quiet px-8 py-4 rounded-full text-base font-semibold w-full sm:w-auto">
                            {{ $rtl ? 'تواصل مع الإدارة العلمية' : 'Contact Administration' }}
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ================= COMPREHENSIVE FOOTER ================= -->
    <footer class="border-t border-white/10 bg-[#02080c] relative z-10 pt-16 pb-10 px-5 md:px-10">
        <div class="max-w-7xl mx-auto">
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 mb-14">
                
                <!-- Col 1: About & Logo -->
                <div class="lg:col-span-2">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="afiidah-logo-badge text-sm">أفــئـدة</span>
                        <span class="text-xl font-bold text-white">{{ $siteName }}</span>
                    </div>
                    <p class="text-gray-300 text-xs sm:text-sm leading-relaxed max-w-sm mb-6 font-light">
                        {{ $rtl ? 'صرحٌ قرآني وتعليمي يُعنى ببناء الروح، ورعاية الفطرة، ومدارسة كتاب الله وسنة نبيه ﷺ بالسند المتصل على أيدي معلمين ربانيين وبأحدث الوسائل الرقمية.' : 'Afiidah Academy is dedicated to preserving Fitrah and nurturing the soul through authentic Quranic and Islamic sciences with verified Sanad transmission.' }}
                    </p>
                    <div class="flex items-center gap-3 text-amber-400">
                        <a href="https://www.instagram.com/afiidah_academy/" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center hover:bg-amber-500 hover:text-petrol-950 transition-all"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center hover:bg-amber-500 hover:text-petrol-950 transition-all"><i class="fab fa-telegram"></i></a>
                        <a href="#" class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center hover:bg-amber-500 hover:text-petrol-950 transition-all"><i class="fab fa-youtube"></i></a>
                        <a href="#" class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center hover:bg-amber-500 hover:text-petrol-950 transition-all"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <!-- Col 2: Learning Tracks -->
                <div>
                    <h4 class="text-sm font-bold text-white mb-4 uppercase tracking-wider text-amber-300">
                        {{ $rtl ? 'المسارات العلمية' : 'Tracks' }}
                    </h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-gray-300 font-light">
                        <li><a href="#tracks" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'مقارئ القرآن والإجازات' : 'Quran & Sanad' }}</a></li>
                        <li><a href="#tracks" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'اللغة العربية والبيان' : 'Arabic Linguistics' }}</a></li>
                        <li><a href="#tracks" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'الحديث الشريف والسنة' : 'Hadith Sciences' }}</a></li>
                        <li><a href="#tracks" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'الفقه الإسلامي وأصوله' : 'Jurisprudence' }}</a></li>
                        <li><a href="#tracks" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'العقيدة والتوحيد' : 'Islamic Theology' }}</a></li>
                    </ul>
                </div>

                <!-- Col 3: Quick Navigation -->
                <div>
                    <h4 class="text-sm font-bold text-white mb-4 uppercase tracking-wider text-amber-300">
                        {{ $rtl ? 'روابط سريعة' : 'Navigation' }}
                    </h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-gray-300 font-light">
                        <li><a href="{{ url('/about') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'عن الأكاديمية' : 'About Academy' }}</a></li>
                        <li><a href="{{ url('/classes') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'دليل الحلقات والدورات' : 'Course Catalog' }}</a></li>
                        <li><a href="{{ url('/instructors') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'المشايخ والمعلمون' : 'Faculty' }}</a></li>
                        <li><a href="{{ url('/blog') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'المقالات والبحوث' : 'Articles' }}</a></li>
                        <li><a href="{{ url('/pages/Contact-us') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'تواصل معنا' : 'Contact Us' }}</a></li>
                    </ul>
                </div>

                <!-- Col 4: Policies & Privacy -->
                <div>
                    <h4 class="text-sm font-bold text-white mb-4 uppercase tracking-wider text-amber-300">
                        {{ $rtl ? 'السياسات والشروط' : 'Policies & Terms' }}
                    </h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-gray-300 font-light">
                        <li><a href="{{ url('/pages/Terms') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'الشروط والأحكام' : 'Terms & Conditions' }}</a></li>
                        <li><a href="{{ url('/pages/Refund-Cancellation-Policy') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'سياسة الاسترجاع والإلغاء' : 'Refund Policy' }}</a></li>
                        <li><a href="{{ url('/pages/Privacy-Policy') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'سياسة الخصوصية وسرية المعلومات' : 'Privacy Policy' }}</a></li>
                        <li><a href="{{ url('/certificate_validation') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'التحقق من الشهادات والإجازات' : 'Verify Certificate' }}</a></li>
                    </ul>
                </div>

            </div>

            <!-- Bottom Copyright & Bar -->
            <div class="pt-8 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-400 gap-4 text-center sm:text-start">
                <p>© {{ date('Y') }} {{ $siteName }}. {{ $rtl ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p>
                <div class="flex items-center gap-4 text-gray-400">
                    <a href="{{ url('/pages/Terms') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'الشروط' : 'Terms' }}</a>
                    <span>•</span>
                    <a href="{{ url('/pages/Privacy-Policy') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'الخصوصية' : 'Privacy' }}</a>
                    <span>•</span>
                    <a href="{{ url('/pages/Contact-us') }}" class="hover:text-amber-300 transition-colors">{{ $rtl ? 'المساعدة' : 'Support' }}</a>
                </div>
            </div>

        </div>
    </footer>

    <!-- Micro-Animation Scripts (Ultra-Lightweight Observer) -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const reveals = document.querySelectorAll('.reveal-init');
            if (!('IntersectionObserver' in window)) return;
            document.documentElement.classList.add('home-reveal-ready');
            setTimeout(() => reveals.forEach(el => el.classList.add('reveal-active')), 2500);
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('reveal-active');
                    }
                });
            }, { threshold: 0.1 });

            reveals.forEach(el => observer.observe(el));

        });
            }
        });
    </script>
</body>
</html>
