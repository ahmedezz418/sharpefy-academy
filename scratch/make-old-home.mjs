import fs from 'node:fs';

let content = fs.readFileSync('design/old-home.blade', 'utf8');

// Replace @guest and @auth blocks
content = content.replace(/@guest([\s\S]*?)@endguest/g, (match, p1) => {
    return p1.replace(/\{\{\s*url\('([^']+)'\)\s*\}\}/g, '$1');
});
content = content.replace(/@auth[\s\S]*?@endauth/g, '');

// Replace categories loop
const catHtml = `
          <a href="/ar/programs" class="bg-gradient-to-br from-[#BAC6B8] to-[#8BA794] rounded-xl p-6 text-center hover:shadow-lg transition duration-300">
            <div class="text-4xl mb-2 text-[#5D6E75]"><i class="fas fa-quran"></i></div>
            <h4 class="font-bold text-lg text-[#2F3456] mb-1">القرآن الكريم وعلومه</h4>
            <p class="text-sm text-[#5D6E75]">تلاوة وتجويد وتفسير وتدبر مع نخبة من القراء والمقرئين</p>
          </a>
          <a href="/ar/programs" class="bg-gradient-to-br from-[#BAC6B8] to-[#8BA794] rounded-xl p-6 text-center hover:shadow-lg transition duration-300">
            <div class="text-4xl mb-2 text-[#5D6E75]"><i class="fas fa-book-open"></i></div>
            <h4 class="font-bold text-lg text-[#2F3456] mb-1">اللغة العربية</h4>
            <p class="text-sm text-[#5D6E75]">النحو والصرف والبلاغة والأدب لسان القرآن الكريم</p>
          </a>
          <a href="/ar/programs" class="bg-gradient-to-br from-[#BAC6B8] to-[#8BA794] rounded-xl p-6 text-center hover:shadow-lg transition duration-300">
            <div class="text-4xl mb-2 text-[#5D6E75]"><i class="fas fa-mosque"></i></div>
            <h4 class="font-bold text-lg text-[#2F3456] mb-1">العلوم الشرعية</h4>
            <p class="text-sm text-[#5D6E75]">الفقه وأصوله والعقيدة الإسلامية والحديث النبوي الشريف</p>
          </a>
          <a href="/ar/programs" class="bg-gradient-to-br from-[#BAC6B8] to-[#8BA794] rounded-xl p-6 text-center hover:shadow-lg transition duration-300">
            <div class="text-4xl mb-2 text-[#5D6E75]"><i class="fas fa-child"></i></div>
            <h4 class="font-bold text-lg text-[#2F3456] mb-1">برامج الناشئة والأطفال</h4>
            <p class="text-sm text-[#5D6E75]">تأسيس متين وقيم إسلامية راسخة بأساليب تربوية مشوقة</p>
          </a>
`;
content = content.replace(/@foreach\s*\(\$categories\s+as\s+\$category\)[\s\S]*?@endforeach/g, catHtml);

// Replace latestWebinars block
const coursesHtml = `
<section class="py-16 bg-gray-50">
  <div class="container mx-auto px-4">
    <h2 class="text-2xl font-bold text-[#4A4A4A] mb-6 islamic-border">أحدث الدورات التعليمية</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
      <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition duration-300 block">
        <div class="h-44 bg-gradient-to-r from-emerald-700 to-teal-900 flex items-center justify-center text-white text-3xl"><i class="fas fa-quran"></i></div>
        <div class="p-4">
          <h3 class="text-lg font-bold text-[#4A4A4A] mb-2">تلاوة وتجويد جزء عمّ</h3>
          <p class="text-sm text-gray-600">إتقان مخارج الحروف وأحكام التجويد الأساسية للأطفال والمبتدئين</p>
        </div>
      </div>
      <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition duration-300 block">
        <div class="h-44 bg-gradient-to-r from-amber-700 to-yellow-800 flex items-center justify-center text-white text-3xl"><i class="fas fa-book"></i></div>
        <div class="p-4">
          <h3 class="text-lg font-bold text-[#4A4A4A] mb-2">مدخل إلى علم الفقه</h3>
          <p class="text-sm text-gray-600">دراسة ميسرة لأحكام الطهارة والصلاة من أمهات كتب الفقه المعتمدة</p>
        </div>
      </div>
      <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition duration-300 block">
        <div class="h-44 bg-gradient-to-r from-sky-800 to-indigo-900 flex items-center justify-center text-white text-3xl"><i class="fas fa-pen-nib"></i></div>
        <div class="p-4">
          <h3 class="text-lg font-bold text-[#4A4A4A] mb-2">قواعد النحو العربي للمبتدئين</h3>
          <p class="text-sm text-gray-600">شرح مبسط لقواعد الإعراب وبناء الجملة العربية بأسلوب تطبيقي</p>
        </div>
      </div>
    </div>
  </div>
</section>
`;
content = content.replace(/@if\s*\(!empty\(\$latestWebinars\)[\s\S]*?@endif/g, coursesHtml);

// Fix trailing truncated script
if (content.includes('track.style.transform = `')) {
    const cutIndex = content.lastIndexOf('track.style.transform = `');
    content = content.slice(0, cutIndex) + `
    if (!cards.length) return;
    const cardWidth = cards[0].getBoundingClientRect().width;
    track.style.transform = 'translateX(' + (current * (cardWidth + 24)) + 'px)';
  }
  if (prev) prev.addEventListener('click', () => { current = Math.max(0, current - 1); updateSlider(); });
  if (next) next.addEventListener('click', () => { current = Math.min(cards.length - 1, current + 1); updateSlider(); });
})();
</script>
</body>
</html>
`;
}

fs.writeFileSync('public/old-home.html', content, 'utf8');
console.log('public/old-home.html generated successfully. Size:', fs.statSync('public/old-home.html').size);

