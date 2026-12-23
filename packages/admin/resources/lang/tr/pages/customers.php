<?php

declare(strict_types=1);

return [

    'menu' => 'Müşteriler',
    'single' => 'müşteri',
    'title' => 'Müşteri siparişlerini ve detaylarını yönet',
    'description' => 'Profilleri inceleyin, yaşam boyu etkinliği izleyin ve tüm hesapları tek yerden yönetin.',
    'content' => 'Müşteri bilgilerinizi yönetebileceğiniz ve satın alma geçmişlerini görüntüleyebileceğiniz yerdir.',

    'overview' => 'Profil genel bakış',
    'overview_description' => 'Müşterinin posta alabileceği kalıcı bir adres kullanın.',
    'address_title' => 'Adres',
    'address_description' => 'Bu müşterinin birincil adresi. Bu adres varsayılan teslimat adresi olarak tanımlanacaktır.',
    'notification_title' => 'Bildirimler',
    'notification_description' => 'Müşterilerinizi hesapları hakkında bilgilendirin.',
    'marketing_email' => 'Müşteri pazarlama e-postaları almayı kabul etti.',
    'marketing_description' => 'Varsa pazarlama e-postalarınıza abone olmadan önce müşterilerinizden izin almalısınız.',
    'send_invitation' => 'Davet e-postası gönder.',
    'invitation_description' => 'Müşteri, şifresini belirlemek için bir bağlantı alır. Bu e-posta olmadan mağazanızın şifremi unuttum sayfasını kullanabilir.',
    'invitation_not_sent' => 'Müşteri oluşturuldu, ancak davet e-postası gönderilmedi.',

    'period' => ':period süredir müşteri',

    'stats' => [
        'total' => 'Toplam müşteri',
        'total_subtitle' => 'Kayıtlı tüm hesaplar',
        'new' => 'Yeni müşteriler',
        'new_30_days' => 'son 30 gün içinde',
        'new_empty' => '30 gün içinde yeni müşteri yok',
        'active' => 'Aktif müşteriler',
        'active_subtitle' => 'en az bir ödemeli sipariş verdi',
        'active_empty' => 'Henüz aktif müşteri yok',
        'avg_ltv' => 'Ortalama yaşam boyu değer',
        'avg_ltv_subtitle' => 'Aktif müşteri başına ortalama gelir',
        'avg_ltv_empty' => 'İlk ödemeli sipariş bekleniyor',
    ],

    'header' => [
        'since' => ':date tarihinden beri müşteri',
        'orders_count' => '{0} sipariş yok|{1} :count sipariş|[2,*] :count sipariş',
        'id' => 'Müşteri kimliği #:id',
        'active' => 'Aktif',
        'inactive' => 'Pasif',
        'previous' => 'Önceki müşteri',
        'next' => 'Sonraki müşteri',
        'last_order' => 'Son sipariş: :time',
    ],

    'details' => [
        'title' => 'Müşteri detayları',
        'id' => 'Müşteri kimliği',
        'copy_id' => 'Müşteri kimliğini kopyala',
        'copied' => 'Panoya kopyalandı',
        'created' => 'Oluşturuldu',
        'email_status' => 'E-posta',
        'email_verified' => 'Doğrulandı',
        'email_unverified' => 'Doğrulanmadı',
        'marketing_on' => 'Abone',
        'marketing_off' => 'Abone değil',
        'two_factor_on' => 'Etkin',
        'two_factor_off' => 'Devre dışı',
    ],

    'contact' => [
        'title' => 'İletişim bilgileri',
        'no_phone' => 'Kayıtlı telefon numarası yok',
    ],

    'default_address' => [
        'title' => 'Varsayılan adres',
        'empty' => 'Bu müşterinin kayıtlı bir adresi yok.',
    ],

    'create' => [
        'description' => 'Bir müşteri hesabı oluşturun ve isteğe bağlı olarak şifresini seçmesi için e-postayla bir bağlantı gönderin.',
    ],

    'modal' => [
        'title' => 'Bu müşteriyi arşivle',
        'description' => 'Bu müşteriyi devre dışı bırakmak istediğinizden emin misiniz? Tüm verileri (siparişler ve adresler) mağazanızdan kalıcı olarak silinecektir. Bu işlem geri alınamaz.',
        'success_message' => 'Bu müşteriyi başarıyla arşivlediniz, artık müşteri listenizde görünmeyecek.',
    ],

    'profile' => [
        'title' => 'Profil',
        'description' => 'Müşterinizin tüm genel bilgileri burada bulunabilir.',
        'account' => 'Hesap',
        'account_description' => 'Bilgilerin müşteri hesabında nasıl kullanıldığını yönetin.',
        'marketing' => 'E-posta Pazarlama',
        'two_factor' => 'İki Faktörlü Kimlik Doğrulama',
    ],

    'addresses' => [
        'title' => 'Adresler',
        'shipping' => 'Teslimat Adresi',
        'billing' => 'Fatura Adresi',
        'shipping_section' => 'Teslimat adresleri',
        'billing_section' => 'Fatura adresleri',
        'default' => 'Varsayılan adres',
        'customer' => 'Müşteri adresleri',
        'empty_text' => 'Bu müşterinin henüz bir teslimat veya fatura adresi yok.',
        'shipping_empty_title' => 'Teslimat adresi yok',
        'shipping_empty' => 'Bu müşteri henüz bir teslimat adresi kaydetmedi.',
        'billing_empty_title' => 'Fatura adresi yok',
        'billing_empty' => 'Bu müşteri henüz bir fatura adresi kaydetmedi.',
    ],

    'orders' => [
        'placed' => 'Sipariş Tarihi',
        'total' => 'Toplam',
        'ship_to' => 'Teslimat Adresi',
        'order_number' => 'Sipariş :number',
        'details' => 'Sipariş Detayları',
        'items' => 'Sipariş ürünleri',
        'view' => 'Siparişi görüntüle',
        'empty_text' => 'Sipariş bulunamadı...',
        'no_shipping' => 'Kargo yöntemi yok',
        'estimated' => 'Kargo tarihi',
    ],

    'anonymize' => [
        'action' => 'Müşteriyi anonimleştir',
        'title' => 'Bu müşteriyi anonimleştir',
        'description' => 'Bu işlem, bu müşteri için tüm kişisel verileri (ad, e-posta, telefon, adresler) kalıcı olarak anonimleştirecektir. Sipariş geçmişi muhasebe amaçları için korunacaktır. Bu işlem geri alınamaz.',
        'confirm' => 'Evet, anonimleştir',
        'success' => 'Müşteri başarıyla anonimleştirildi.',
        'first_name' => 'Silindi',
        'last_name' => 'Müşteri',
    ],

    'picker' => [
        'title' => 'Müşteri seç',
        'description' => 'Bir veya daha fazla müşteri ara ve seç.',
        'bulk_add' => 'Seçili müşterileri ekle',
        'empty' => 'Eşleşen müşteri bulunamadı.',
    ],
];
