<?php

declare(strict_types=1);

return [

    'cart' => [
        'empty' => 'Sepet boş.',
        'nothing_to_collect' => 'Sepette tahsil edilecek bir tutar yok.',
        'no_zone' => 'Sepetin bir gönderim bölgesi yok, bu nedenle hiçbir gönderim seçeneği geçerli değil.',
        'email_required' => 'Sepeti tamamlamadan önce bir e-posta adresi belirtin.',
        'billing_address_required' => 'Ödemeyi tamamlamadan önce sepete bir fatura adresi ekleyin: gönderilmeyen bir sepetin vergilerini bu adres belirler.',
        'metadata_invalid' => 'Meta veriler, NUL karakteri içermeyen JSON olmalıdır.',
        'metadata_too_large' => 'Meta veri yükü çok büyük.',
    ],

    'purchasable' => [
        'not_available' => 'Bu ürün satın alınamaz.',
        'sold_through_variants' => 'Bu ürün varyantları üzerinden satılıyor, bunun yerine varyantlarından birini ekleyin.',
        'missing_price' => 'Bu ürünün :currency para biriminde fiyatı yok.',
    ],

    'shipping' => [
        'method_required' => 'Ödeme adımına geçmeden önce sepete bir gönderim yöntemi belirleyin.',
        'address_required' => 'Ödeme adımına geçmeden önce sepete bir gönderim adresi belirleyin.',
        'option_not_available' => 'Bu gönderim seçeneği sepet için kullanılamıyor.',
        'option_gone' => 'Seçilen gönderim seçeneği artık kullanılamıyor.',
        'price_changed' => 'Gönderim fiyatı seçildiğinden beri değişti. Yeni fiyatı onaylamak için gönderim yöntemini tekrar belirleyin.',
        'origin_missing' => 'Canlı kargo ücretleri kullanılamıyor: hiçbir envanter konumu gönderim çıkış noktası olarak kullanılamıyor.',
        'carrier_unavailable' => '":carrier" ücretleri geçici olarak kullanılamıyor.',
        'currency_mismatch' => ':currency para biriminde fiyatlandırılan seçenekler kaldırıldı: sepet :cart_currency para biriminde fiyatlandırılıyor.',
        'outside_zone' => 'Gönderim adresi sepet bölgesinin dışında. Ülkesinin bölgesini seçin.',
        'provider_unavailable' => 'Seçilen kargo firmasının ücretleri geçici olarak kullanılamıyor. Birazdan tekrar deneyin.',
    ],

    'payment' => [
        'method_required' => 'Sepeti tamamlamadan önce bir ödeme yöntemi belirleyin.',
        'method_required_for_session' => 'Bir ödeme oturumu açmadan önce sepete bir ödeme yöntemi belirleyin.',
        'method_not_available' => 'Bu ödeme yöntemi sepet için kullanılamıyor.',
        'method_not_configured' => '":method" ödeme yöntemi yapılandırılmamış. Başka bir ödeme yöntemi seçin.',
        'provider_unavailable' => 'Ödeme sağlayıcısı ödeme oturumunu açamadı. Birazdan tekrar deneyin.',
        'session_mismatch' => 'Ödeme oturumu artık sepet toplamıyla eşleşmiyor. Yeni bir ödeme oturumu oluşturup tekrar deneyin.',
        'session_in_progress' => 'Başka bir istek bu sepet için ödeme oturumunu açıyor. Birazdan tekrar deneyin.',
        'session_required' => 'Sepeti tamamlamadan önce bir ödeme oturumu açın.',
        'released' => 'Sipariş oluşturulamadan önce sepetin bir kısmı stokta kalmadı. Ödeme iade edildi: sepeti güncelleyip tekrar ödeme yapın.',
    ],

    'order' => [
        'restricted_includes' => 'Sipariş onay sorgusunda yalnızca `items` dahil edilebilir. Siparişin tamamı için hesap sipariş uç noktasını kullanın.',
        'files_unavailable' => 'Bu siparişin dosyaları, sipariş ödendikten sonra kullanılabilir.',
    ],

    'catalog' => [
        'unknown_currency' => '":code" para birimi bilinmiyor veya bu mağazada etkin değil.',
        'no_currency' => 'Fiyata göre sıralama ve filtreleme için mağazada yapılandırılmış bir para birimi gerekir.',
        'filter_too_wide' => 'Bir filtre en fazla :max değer kabul eder.',
    ],

    'promotion' => [
        'not_found' => 'Bu promosyon kodu geçersiz.',
        'not_applicable' => 'Bu promosyon kodu sepetiniz için geçerli değil.',
    ],

];
