<?php

declare(strict_types=1);

return [

    'menu' => 'Ayarlar',
    'single' => 'ayar',
    'site' => 'Site',

    'empty_country_selector' => 'Lütfen bir ülke seçin',
    'logo_description' => 'Sitenizde görünecek mağaza logonuz. Bu öğeler faturalarınızda görünecektir.',
    'confirm_password_content' => 'Güvenliğiniz için devam etmek üzere şifrenizi onaylayın.',

    'general' => [
        'title' => 'Mağaza Ayarları',
        'store_details' => 'Mağaza detayları',
        'store_detail_summary' => 'Müşterileriniz sizinle iletişime geçmek için bu bilgileri kullanacak.',
        'email_helper' => 'Müşterileriniz sizinle iletişime geçmeleri gerekiyorsa bu adresi kullanacak.',
        'phone_number_helper' => 'Müşterileriniz sizi doğrudan aramaları gerekiyorsa bu numarayı kullanacak.',
        'assets' => 'Öğeler',
        'assets_summary' => 'Sitenizde görünecek mağaza logonuz ve kapak görseliniz. Bu öğeler faturalarınızda görünecektir.',
        'store_address' => 'Mağaza adresi',
        'store_address_summary' => 'Bu adres faturalarınızda görünecektir. Kullanılan adresi düzenleyebilirsiniz.',
        'store_currency' => 'Mağaza para birimi',
        'social_links' => 'Sosyal bağlantılar',
        'add_social_link' => 'Sosyal bağlantı ekle',
        'social_links_summary' => 'Sosyal ağlardaki farklı hesaplarınız hakkında bilgiler. Kullanıcılar resmi sayfalarınızda sizinle doğrudan iletişime geçebilecek.',
    ],

    'location' => [
        'menu' => 'Konumlar',
        'single' => 'konum',
        'description' => 'Envanter stokladığınız, siparişleri yerine getirdiğiniz ve ürün sattığınız yerleri yönetin.',
        'count' => ':count yapılandırılmış konumunuz var.',
        'add' => 'Konum ekle',
        'detail' => 'Detaylar',
        'detail_summary' => 'Bu konuma tanımlamayı kolaylaştıracak kısa bir ad verin. Bu adı ürünler gibi alanlarda göreceksiniz.',
        'address' => 'Konum adresi',
        'address_summary' => 'Konumunuzun eksiksiz bilgileri. Lütfen geçerli bilgiler girin, müşterileriniz için erişilebilir olabilir.',
        'set_default' => 'Varsayılan konum olarak ayarla',
        'set_default_summary' => 'Bu konumdaki envanter çevrimiçi satışa uygundur ve varsayılan olarak kullanılacaktır',
        'priority_summary' => 'Stok birden fazla konuma tahsis edilirken düşük değerler önce karşılanır.',
        'is_default' => 'Bu sizin varsayılan konumunuz. Çevrimiçi siparişleri bu konumdan karşılayıp karşılamayacağınızı değiştirmek için önce başka bir varsayılan konum seçin.',
        'remove_stock' => 'Bu konumdaki stok (:count adet) ve stok geçmişi silinecek.',
    ],

    'analytics' => [
        'google' => 'Google Analytics',
        'google_description' => 'Google Analytics, sitenizi ziyaret edenleri takip etmenizi sağlar ve pazarlamanıza yardımcı olacak raporlar oluşturur.',
        'gtag' => 'Google Tag Manager',
        'gtag_description' => 'Google Tag Manager, pazarlama yöneticilerinin kolayca etiket eklemesine olanak tanır (Analytics, yeniden pazarlama vb.)',
        'pixel' => 'Facebook Pixel',
        'pixel_description' => 'Facebook Pixel, alıcılarınıza en çok benzeyen yeni müşteriler bulmak için reklam kampanyaları oluşturmanıza yardımcı olur.',
        'no_json' => 'JSON dosyası eklenmedi',
    ],

    'legal' => [
        'title' => 'Yasal politika',
        'refund' => 'İade politikası',
        'privacy' => 'Gizlilik politikası',
        'shipping' => 'Kargo politikası',
        'terms_of_use' => 'Kullanım koşulları',
        'summary' => 'Mağazanızdaki ürünlerin tüm kullanıcılarının ve tüketicilerinin tabi olacağı :policy politikasını tanımlayın.',
    ],

];
