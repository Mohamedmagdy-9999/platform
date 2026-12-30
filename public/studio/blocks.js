/* Ready blocks for the editor. Labels follow the interface language, content follows the project's language. */
window.studioBlocks = function (editor, uiLocale, locale) {
    var ar = locale === 'ar';
    var uiAr = uiLocale === 'ar';
    var t = function (en, arabic) { return ar ? arabic : en; };
    var label = function (en, arabic) { return uiAr ? arabic : en; };
    var layout = label('Layout', 'التخطيط');
    var basic = label('Basic', 'أساسي');
    var sections = label('Sections', 'أقسام');

    var card = '<div class="s-card"><h3>' + t('Title', 'العنوان') + '</h3><p>' + t('Write a short description here.', 'اكتب وصفًا قصيرًا هنا.') + '</p></div>';
    var field = function (name, type, text) {
        return '<label>' + text + '<input type="' + type + '" name="' + name + '" required></label>';
    };
    var form = function (title, fields, button) {
        return '<section class="s-section"><div class="s-container s-narrow"><h2>' + title + '</h2><form class="s-form" data-studio-form="1">' +
            fields + '<button type="submit" class="s-btn">' + button + '</button></form></div></section>';
    };

    var blocks = [
        ['section', layout, label('Section', 'قسم'), '<section class="s-section"><div class="s-container"></div></section>'],
        ['two', layout, label('2 columns', 'عمودان'), '<div class="s-grid s-grid--2"><div></div><div></div></div>'],
        ['three', layout, label('3 columns', '3 أعمدة'), '<div class="s-grid s-grid--3"><div></div><div></div><div></div></div>'],

        ['heading', basic, label('Heading', 'عنوان'), '<h2>' + t('Your heading', 'عنوانك هنا') + '</h2>'],
        ['text', basic, label('Text', 'نص'), '<p>' + t('Double click to edit this text.', 'اضغط مرتين لتعديل هذا النص.') + '</p>'],
        ['image', basic, label('Image', 'صورة'), { type: 'image' }],
        ['button', basic, label('Button', 'زر'), '<a class="s-btn" href="#">' + t('Button', 'زر') + '</a>'],
        ['link', basic, label('Link', 'رابط'), '<a href="#">' + t('Link', 'رابط') + '</a>'],
        ['divider', basic, label('Divider', 'فاصل'), '<hr>'],
        ['spacer', basic, label('Space', 'مسافة'), '<div class="s-spacer"></div>'],

        ['nav', sections, label('Top menu', 'القائمة العلوية'), '<header class="s-nav"><b>' + t('My brand', 'علامتي') + '</b><nav><a href="home">' + t('Home', 'الرئيسية') + '</a><a href="#contact">' + t('Contact', 'تواصل معنا') + '</a></nav></header>'],
        ['hero', sections, label('Hero', 'الواجهة'), '<section class="s-hero"><div class="s-container"><h1>' + t('A clear headline', 'عنوان رئيسي واضح') + '</h1><p>' + t('Say what you offer in one sentence.', 'اشرح ما تقدمه في جملة واحدة.') + '</p><a class="s-btn" href="#contact">' + t('Get started', 'ابدأ الآن') + '</a></div></section>'],
        ['features', sections, label('Cards', 'بطاقات'), '<section class="s-section"><div class="s-container"><h2>' + t('What we offer', 'ماذا نقدم') + '</h2><div class="s-grid s-grid--3">' + card + card + card + '</div></div></section>'],
        ['gallery', sections, label('Gallery', 'معرض صور'), '<section class="s-section"><div class="s-container"><div class="s-grid s-grid--3"><img alt=""><img alt=""><img alt=""></div></div></section>'],
        ['faq', sections, label('Questions', 'أسئلة'), '<section class="s-section"><div class="s-container s-narrow"><h2>' + t('Common questions', 'أسئلة شائعة') + '</h2><details class="s-card"><summary>' + t('A question', 'سؤال') + '</summary><p>' + t('The answer.', 'الإجابة.') + '</p></details></div></section>'],
        ['contact', sections, label('Contact form', 'نموذج تواصل'), form(t('Contact us', 'تواصل معنا'),
            field('name', 'text', t('Name', 'الاسم')) + field('email', 'email', t('Email', 'البريد الإلكتروني')) +
            '<label>' + t('Message', 'الرسالة') + '<textarea name="message" rows="4" required></textarea></label>', t('Send', 'إرسال'))],
        ['booking', sections, label('Booking form', 'نموذج حجز'), form(t('Book now', 'احجز الآن'),
            field('name', 'text', t('Name', 'الاسم')) + field('phone', 'tel', t('Phone', 'رقم الهاتف')) +
            field('date', 'date', t('Date', 'التاريخ')) + field('time', 'time', t('Time', 'الوقت')), t('Book', 'احجز'))],
        ['tabbar', sections, label('App bottom bar', 'شريط التطبيق السفلي'), '<nav class="s-tabbar"><a href="home">' + t('Home', 'الرئيسية') + '</a><a href="#contact">' + t('Contact', 'تواصل') + '</a></nav>'],
        ['footer', sections, label('Footer', 'التذييل'), '<footer class="s-footer"><p>© ' + t('My brand', 'علامتي') + '</p></footer>']
    ];

    blocks.forEach(function (block) {
        editor.BlockManager.add('s-' + block[0], { category: block[1], label: block[2], content: block[3], activate: block[0] === 'image' });
    });
};
