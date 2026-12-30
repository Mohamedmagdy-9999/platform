<?php

namespace Database\Seeders;

use App\Helper\PageRenderer;
use App\Models\Plan;
use App\Models\SiteTemplate;
use Illuminate\Database\Seeder;

/** Starting plans and templates. Skips whatever already exists. Prices are examples: change them in the admin panel. */
class PlatformSeeder extends Seeder
{
    private $ar;

    public function run()
    {
        if (!Plan::exists()) {
            $plans = [
                ['مجانية', 'Free', 'للتجربة', 'To try it out', 0, 1, 3, false],
                ['احترافية', 'Pro', 'للأعمال الصغيرة', 'For small businesses', 300, 5, 15, false],
                ['أعمال', 'Business', 'مع تطبيقات أندرويد', 'With Android apps', 800, 20, 40, true],
            ];
            foreach ($plans as [$nameAr, $nameEn, $descAr, $descEn, $price, $projects, $pages, $apk]) {
                Plan::create([
                    'name_ar' => $nameAr, 'name_en' => $nameEn, 'desc_ar' => $descAr, 'desc_en' => $descEn,
                    'price' => $price, 'max_projects' => $projects, 'max_pages' => $pages, 'allow_apk' => $apk,
                ]);
            }
        }

        if (SiteTemplate::exists()) {
            return;
        }

        foreach (['en', 'ar'] as $locale) {
            $this->ar = $locale === 'ar';
            $this->template('شركة', 'Business', 'website', $locale, ['primary' => '#1d4ed8'], [
                $this->page('home', 'Home', 'الرئيسية', [
                    $this->nav(), $this->hero('Grow your business with us', 'طوّر أعمالك معنا'),
                    $this->cards('Our services', 'خدماتنا', ['Consulting', 'الاستشارات'], ['Design', 'التصميم'], ['Support', 'الدعم']),
                    $this->form('Contact us', 'تواصل معنا', ['name' => 'text', 'email' => 'email'], true), $this->footer(),
                ]),
            ]);
            $this->template('معرض أعمال', 'Portfolio', 'website', $locale, ['primary' => '#111827', 'bg' => '#fafaf9'], [
                $this->page('home', 'Home', 'الرئيسية', [
                    $this->nav(), $this->hero('I design things people enjoy using', 'أصمم أشياء يحب الناس استخدامها'),
                    $this->cards('Selected work', 'من أعمالي', ['Project one', 'المشروع الأول'], ['Project two', 'المشروع الثاني'], ['Project three', 'المشروع الثالث']),
                    $this->form('Say hello', 'راسلني', ['name' => 'text', 'email' => 'email'], true), $this->footer(),
                ]),
            ]);
            $this->template('مطعم', 'Restaurant', 'website', $locale, ['primary' => '#b91c1c', 'bg' => '#fffaf5'], [
                $this->page('home', 'Home', 'الرئيسية', [
                    $this->nav(), $this->hero('Fresh food, every day', 'أكل طازج كل يوم'),
                    $this->cards('On the menu', 'من القائمة', ['Starters', 'المقبلات'], ['Main dishes', 'الأطباق الرئيسية'], ['Desserts', 'الحلويات']),
                    $this->form('Book a table', 'احجز طاولة', ['name' => 'text', 'phone' => 'tel', 'date' => 'date', 'time' => 'time']), $this->footer(),
                ]),
            ]);
            $this->template('تطبيق متجر', 'Shop app', 'app', $locale, ['primary' => '#7c3aed'], [
                $this->page('home', 'Home', 'الرئيسية', [
                    $this->hero('New arrivals', 'وصل حديثًا'),
                    $this->cards('Products', 'المنتجات', ['Product one', 'المنتج الأول'], ['Product two', 'المنتج الثاني'], ['Product three', 'المنتج الثالث']),
                    $this->tabs(),
                ]),
                $this->page('order', 'Order', 'اطلب', [
                    $this->form('Send your order', 'أرسل طلبك', ['name' => 'text', 'phone' => 'tel'], true), $this->tabs(),
                ]),
            ]);
            $this->template('تطبيق حجوزات', 'Booking app', 'app', $locale, ['primary' => '#0f766e'], [
                $this->page('home', 'Home', 'الرئيسية', [
                    $this->hero('Book your visit', 'احجز زيارتك'),
                    $this->cards('Services', 'الخدمات', ['Service one', 'الخدمة الأولى'], ['Service two', 'الخدمة الثانية'], ['Service three', 'الخدمة الثالثة']),
                    $this->tabs(),
                ]),
                $this->page('order', 'Book', 'احجز', [
                    $this->form('New booking', 'حجز جديد', ['name' => 'text', 'phone' => 'tel', 'date' => 'date', 'time' => 'time']), $this->tabs(),
                ]),
            ]);
        }
    }

    private function template($nameAr, $nameEn, $type, $locale, array $theme, array $pages)
    {
        SiteTemplate::create([
            'name_ar' => $nameAr, 'name_en' => $nameEn, 'type' => $type, 'locale' => $locale,
            'theme' => PageRenderer::theme($theme), 'pages' => $pages,
        ]);
    }

    private function t($en, $ar)
    {
        return $this->ar ? $ar : $en;
    }

    private function page($slug, $en, $ar, array $parts)
    {
        return ['title' => $this->t($en, $ar), 'slug' => $slug, 'html' => implode('', $parts), 'css' => '', 'is_home' => $slug === 'home'];
    }

    private function nav()
    {
        return '<header class="s-nav"><b>' . $this->t('My brand', 'علامتي') . '</b><nav><a href="home">' . $this->t('Home', 'الرئيسية')
            . '</a><a href="#contact">' . $this->t('Contact', 'تواصل معنا') . '</a></nav></header>';
    }

    private function hero($en, $ar)
    {
        return '<section class="s-hero"><div class="s-container"><h1>' . $this->t($en, $ar) . '</h1><p>'
            . $this->t('Say what you offer in one sentence.', 'اشرح ما تقدمه في جملة واحدة.') . '</p><a class="s-btn" href="#contact">'
            . $this->t('Get started', 'ابدأ الآن') . '</a></div></section>';
    }

    private function cards($en, $ar, array ...$items)
    {
        $cards = '';
        foreach ($items as [$itemEn, $itemAr]) {
            $cards .= '<div class="s-card"><h3>' . $this->t($itemEn, $itemAr) . '</h3><p>'
                . $this->t('Write a short description here.', 'اكتب وصفًا قصيرًا هنا.') . '</p></div>';
        }

        return '<section class="s-section"><div class="s-container"><h2>' . $this->t($en, $ar) . '</h2><div class="s-grid s-grid--3">' . $cards . '</div></div></section>';
    }

    private function form($en, $ar, array $fields, $message = false)
    {
        $labels = ['name' => ['Name', 'الاسم'], 'email' => ['Email', 'البريد الإلكتروني'], 'phone' => ['Phone', 'رقم الهاتف'],
            'date' => ['Date', 'التاريخ'], 'time' => ['Time', 'الوقت']];

        $inputs = '';
        foreach ($fields as $name => $type) {
            $inputs .= '<label>' . $this->t(...$labels[$name]) . '<input type="' . $type . '" name="' . $name . '" required></label>';
        }
        if ($message) {
            $inputs .= '<label>' . $this->t('Message', 'الرسالة') . '<textarea name="message" rows="4" required></textarea></label>';
        }

        return '<section class="s-section" id="contact"><div class="s-container s-narrow"><h2>' . $this->t($en, $ar)
            . '</h2><form class="s-form" data-studio-form="1">' . $inputs . '<button type="submit" class="s-btn">'
            . $this->t('Send', 'إرسال') . '</button></form></div></section>';
    }

    private function tabs()
    {
        return '<nav class="s-tabbar"><a href="home">' . $this->t('Home', 'الرئيسية') . '</a><a href="order">' . $this->t('Order', 'اطلب') . '</a></nav>';
    }

    private function footer()
    {
        return '<footer class="s-footer"><p>© ' . $this->t('My brand', 'علامتي') . '</p></footer>';
    }
}
