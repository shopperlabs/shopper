<?php

declare(strict_types=1);

return [

    'menu' => 'İndirimler',
    'single' => 'indirim',
    'title' => 'İndirimleri ve promosyonları yönet',
    'description' => 'Ödeme sırasında veya müşteri siparişlerinde uygulanan indirim ve promosyon kodları oluşturun ve yönetin.',

    'empty_message' => 'İndirim bulunamadı...',
    'search' => 'İndirim kodu ara',
    'name_helptext' => 'Müşteriler ödeme sırasında bu indirim kodunu girecek.',

    'method' => 'Yöntem',
    'method_code' => 'İndirim kodu',
    'method_code_description' => 'Müşteriler bu indirimi kullanmak için ödeme sırasında bir kod girer.',
    'method_automatic' => 'Otomatik',
    'method_automatic_description' => 'Sepet eşleştiğinde, kod olmadan otomatik olarak uygulanır.',

    'type_percentage_description' => 'Siparişte veya seçilen ürünlerde yüzde indirimi.',
    'type_fixed_description' => 'Siparişte veya seçilen ürünlerde sabit tutar indirimi.',
    'apply_to_order_description' => 'Tüm sipariş toplamına indirim uygular.',
    'apply_to_products_description' => 'Yalnızca seçilen ürünlere indirim uygular.',
    'eligibility_everyone_description' => 'Herkes bu promosyonu kullanabilir.',
    'eligibility_customers_description' => 'Yalnızca seçilen müşteriler kullanabilir.',

    'exclusivity_class' => 'Özel kullanım sınıfı',
    'exclusivity_class_helptext' => 'Aynı sınıftaki indirimler birbiriyle asla birleşmez.',
    'exclusivity_order' => 'Sipariş',
    'exclusivity_product' => 'Ürün',
    'exclusivity_shipping' => 'Kargo',
    'combinable' => 'Diğer indirimlerle birleştirilebilir',
    'combinable_helptext' => 'Bu indirimin, diğer özel kullanım sınıflarındaki indirimlerle birleşmesine izin verin.',
    'priority' => 'Öncelik',
    'priority_helptext' => 'Birden fazla indirim rekabet ettiğinde önce daha küçük sayılar değerlendirilir.',

    'campaign' => 'Kampanya',
    'campaign_description' => 'Bütçesini ve kullanım sınırlarını paylaşmak için bu indirimi bir kampanyaya bağlayın.',
    'campaign_helptext' => 'Bir kampanyadaki indirimler aynı bütçeyi ve kullanım sınırlarını paylaşır.',
    'campaign_locked_helper' => 'Kampanya bütçe takibinin tutarlı kalması için promosyon kullanıldıktan sonra kampanya değiştirilemez.',
    'campaign_none' => 'Kampanya yok',
    'campaign_currency_mismatch' => 'Bölge :zone, kampanya ise :campaign kullanıyor. Aynı para birimine sahip bir bölge ve kampanya seçin.',

    'wizard' => [
        'type' => 'Tür',
        'details' => 'Detaylar',
        'campaign' => 'Kampanya',
    ],

    'percentage' => 'Yüzde',
    'percentage_description' => '% olarak uygulanan indirim',
    'fixed_amount' => 'Sabit tutar',
    'fixed_amount_description' => 'Tam sayı olarak indirim',
    'configuration_description' => 'İndirim kodu, yayınla düğmesine bastığınız andan itibaren geçerli olur ve değiştirilmezse aktif kalır.',
    'condition_description' => 'İndirim kodu, değiştirilmediği takdirde tüm ürünler için geçerlidir.',
    'applies_to' => 'Uygulanacak Yer',
    'entire_order' => 'Tüm sipariş',
    'specific_products' => 'Belirli ürünler',
    'select_products' => 'Ürünleri seç',
    'min_requirement' => 'Minimum gereksinimler',
    'none' => 'Yok',
    'min_amount' => 'Minimum satın alma tutarı (:currency)',
    'min_value' => 'Minimum Gereken Değer',
    'applies_only_selected' => 'Yalnızca seçilen ürünlere uygulanır.',
    'min_quantity' => 'Minimum ürün miktarı',
    'customer_eligibility' => 'Müşteri uygunluğu',
    'everyone' => 'Herkes',
    'specific_customers' => 'Belirli müşteriler',
    'select_customers' => 'Müşterileri seç',
    'usage_limits' => 'Kullanım limitleri',
    'usage_label' => 'Bu indirimin toplamda kullanılabileceği sayıyı sınırla',
    'usage_label_description' => 'Bu limit tüm müşteriler için geçerlidir, bireysel değildir.',
    'usage_value' => 'Kullanım limit değeri',
    'limit_one_per_user' => 'Müşteri başına bir kullanımla sınırla',
    'active_dates' => 'Aktif tarihler',
    'active_dates_description' => 'İndirimin kullanıcılara sunulacağı tarihler.',
    'start_date' => 'Başlangıç tarihi',
    'choose_start_date' => 'Başlangıç tarihi seçin',
    'end_date' => 'Bitiş tarihi',
    'choose_end_date' => 'Bitiş tarihi seçin',
    'empty_code' => 'Henüz bilgi girilmedi.',
    'count_items' => ':count ürün',
    'min_purchase' => 'Minimum satın alma',

    'modals' => [
        'stock_available' => ':stock mevcut',
        'add_products' => 'Ürün Ekle',
        'add_selected_products' => 'Seçilen Ürünleri Ekle',
        'search_product' => 'Ürün adına göre ara',

        'add_customers' => 'Müşteri Ekle',
        'search_customer' => 'Müşteri adına göre ara',
        'add_selected_customers' => 'Seçilen Müşterileri Ekle',

        'remove' => [
            'title' => 'Bu kodu sil',
            'description' => 'Bu kodu silmek istediğinizden emin misiniz? Tüm veriler kaldırılacaktır. Bu işlem geri alınamaz.',
            'success_message' => 'İndirim kodu başarıyla kaldırıldı!',
        ],
    ],

    'active_today' => 'Bugün aktif',
    'active_from_today' => 'Bugünden itibaren aktif',
    'active_from' => ':date tarihinden itibaren aktif',
    'active_date' => ':date aktif',
    'active_from_to' => ':start - :end arası aktif',
    'one_per_customer' => 'müşteri başına bir',

    'save' => 'İndirim kodu :code başarıyla kaydedildi!',
    'total_use' => 'Kullanım Sayısı',

    'create' => [
        'description' => 'Yeni bir indirim kodu oluşturun. Sağdaki özet, formu doldurdukça güncellenir; böylece müşterilerinizin tam olarak ne alacağını görebilirsiniz.',
    ],

    'edit' => [
        'description' => 'Bu indirimi güncelleyin ve gerçek kullanımını ve gelir etkisini inceleyin.',
    ],

    'sections' => [
        'general' => 'Genel',
        'general_description' => 'İndirimin kodu, türü ve görünürlüğü.',
        'configuration' => 'Yapılandırma',
        'configuration_description' => 'İndirimin kaç kez kullanılabileceği ve ne zaman aktif olduğu.',
        'targeting' => 'Hedefleme',
        'targeting_description' => 'Hangi ürünlerin ve müşterilerin bu indirim için uygun olduğu.',
        'combinations' => 'Birleştirmeler',
        'combinations_description' => 'Bu indirimin diğerleriyle nasıl birleştiğini ve değerlendirme önceliğini kontrol edin.',
        'advanced' => 'Gelişmiş',
        'advanced_description' => 'İndirime eklenen özel meta veriler.',
    ],

    'zone_frozen_helper' => 'Sabit tutarlı bir indirim kullanıldıktan sonra bölge değiştirilemez. Mevcut siparişlerde para birimi tutarlılığı korunur.',

    'summary' => [
        'title' => 'Kural özeti',
        'empty' => 'Özetin gerçek zamanlı güncellendiğini görmek için bir tür ve değer seçin.',
        'uses_total' => 'maksimum kullanım',
        'type_percentage' => '%:value indirim',
        'type_fixed_amount' => ':amount indirim',
        'minimum_price' => 'Sepet ≥ :amount',
        'minimum_quantity' => 'En az :count ürün|En az :count ürün',
        'visibility_public' => 'Herkese açık',
        'visibility_hidden' => 'Gizli',
        'rows' => [
            'type' => 'Tür',
            'code' => 'Kod',
            'zone' => 'Bölge',
            'applies' => 'Uygulanır',
            'for' => 'İçin',
            'minimum' => 'Minimum',
            'usage' => 'Kullanım',
            'usage_value' => '{1} en fazla :count kullanım|[2,*] en fazla :count kullanım',
            'active' => 'Aktif',
            'visibility' => 'Görünürlük',
        ],
    ],

    'stats' => [
        'title' => 'Performans',
        'usage' => 'Kullanım',
        'orders' => 'Siparişler',
        'gross_revenue' => 'Brüt gelir',
        'discount_cost' => 'İndirim maliyeti',
        'aov_with' => 'Kod ile ortalama sipariş değeri',
        'disclaimer' => 'İstatistikler, indirim takibi geçişinden bu yana ödemeli siparişleri içerir. Tutarlar yalnızca :currency para birimindeki siparişleri kapsar.',
    ],

    'actions' => [
        'duplicate' => 'Çoğalt',
        'duplicate_confirm_heading' => 'Bu indirim çoğaltılsın mı?',
        'duplicate_confirm_description' => '`_COPY` son ekli yeni bir koda sahip, aktif düğmesi kapalı ve kullanım sayacı sıfırlanmış bir kopya oluşturulacaktır. Düzenlemeyi tamamlamak için yeni indirime yönlendirileceksiniz.',
        'duplicate_in_progress' => 'Bir çoğaltma zaten devam ediyor.',
        'duplicate_success' => 'İndirim :code olarak çoğaltıldı.',
    ],

    'products_picker' => [
        'title' => 'Bu indirimin uygulanacağı ürünleri seçin',
        'description' => 'Bir veya daha fazla ürün seçin. Seçimi onayladığınızda indirim formunda görüneceklerdir.',
        'button' => 'Ürünlere göz at',
        'bulk_add' => 'Seçilen ürünleri ekle',
        'empty' => 'Eşleşen ürün bulunamadı.',
        'empty_field' => 'Ürün seçilmedi. Bir tane eklemek için "Ürünlere göz at"a tıklayın.',
        'required' => 'İndirim belirli ürünlere uygulandığında en az bir ürün seçin.',
    ],

    'customers_picker' => [
        'title' => 'Bu indirim için uygun müşterileri seçin',
        'description' => 'Bir veya daha fazla müşteri seçin. Seçimi onayladığınızda indirim formunda görüneceklerdir.',
        'button' => 'Müşterilere göz at',
        'bulk_add' => 'Seçilen müşterileri ekle',
        'empty' => 'Eşleşen müşteri bulunamadı.',
        'empty_field' => 'Müşteri seçilmedi. Bir tane eklemek için "Müşterilere göz at"a tıklayın.',
        'required' => 'İndirim belirli müşterileri hedeflediğinde en az bir müşteri seçin.',
    ],

    'apply_to_switch' => [
        'heading' => 'Tüm siparişe geçilsin mi?',
        'description' => 'Bu indirim için belirli ürünler seçtiniz. Tüm siparişe geçmek, onları seçimden kaldıracaktır.',
        'submit' => 'Evet, geç ve temizle',
        'cancel' => 'Belirli ürünleri koru',
    ],

    'eligibility_switch' => [
        'heading' => 'Herkese geçilsin mi?',
        'description' => 'Belirli müşteriler seçtiniz. Herkese geçmek, onları seçimden kaldıracaktır.',
        'submit' => 'Evet, geç ve temizle',
        'cancel' => 'Belirli müşterileri koru',
    ],

    'eligibility_picker' => [
        'required' => 'Bu uygunluk modu için en az bir hedef seçin.',
    ],
];
