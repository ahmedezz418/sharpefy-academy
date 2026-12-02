<?php

// Department identities remain stable; only their public category hierarchy changes.
return ['categories' => [
    'arabic' => ['parent' => null, 'names' => ['اللغة العربية وعلومها', 'Arabic and its sciences', 'Langue arabe et ses sciences'], 'icon' => 'alphabet', 'colour' => '#C3A35F'],
    'quran' => ['parent' => null, 'names' => ['القرآن وعلومه', 'Qur’an and its sciences', 'Coran et ses sciences'], 'icon' => 'quran', 'colour' => '#4D9E8A'],
    'recitation' => ['parent' => 'quran', 'names' => ['التلاوة والتجويد', 'Recitation and Tajweed', 'Récitation et tajwid'], 'icon' => 'microphone', 'colour' => '#4D9E8A'],
    'memorization' => ['parent' => 'quran', 'names' => ['الحفظ والمراجعة', 'Memorization and review', 'Mémorisation et révision'], 'icon' => 'bookmark', 'colour' => '#4D9E8A'],
    'qiraat' => ['parent' => 'quran', 'names' => ['القراءات', 'Qira’at', 'Lectures coraniques'], 'icon' => 'book-open', 'colour' => '#4D9E8A'],
    'quran-sciences' => ['parent' => 'quran', 'names' => ['علوم القرآن والتدبر', 'Qur’an sciences and reflection', 'Sciences du Coran et méditation'], 'icon' => 'book-open', 'colour' => '#4D9E8A'],
    'quran-stories' => ['parent' => null, 'names' => ['القصص القرآني', 'Qur’anic stories', 'Récits coraniques'], 'icon' => 'book-open', 'colour' => '#BD8B65'],
    'hadith' => ['parent' => null, 'names' => ['الحديث وعلومه', 'Hadith and its sciences', 'Hadith et ses sciences'], 'icon' => 'book', 'colour' => '#8B90BC'],
    'fiqh' => ['parent' => null, 'names' => ['الفقه وأصوله', 'Fiqh and its principles', 'Fiqh et ses fondements'], 'icon' => 'scales', 'colour' => '#80A2B8'],
    'sunna' => ['parent' => null, 'names' => ['السنة النبوية', 'Prophetic Sunnah', 'Sunna prophétique'], 'icon' => 'book', 'colour' => '#8B90BC'],
    'biographies' => ['parent' => null, 'names' => ['التراجم والسير', 'Biographies', 'Biographies'], 'icon' => 'history', 'colour' => '#BD8B65'],
    'islamic-knowledge' => ['parent' => null, 'names' => ['المعارف الإسلامية والعقيدة والمقاصد', 'Islamic knowledge, creed and objectives', 'Savoirs islamiques, croyance et finalités'], 'icon' => 'compass', 'colour' => '#80A2B8'],
]];
