<?php

return [
    'title' => 'الإشعارات',
    'unread' => 'غير مقروء',
    'unread_count' => '{1} إشعار واحد غير مقروء|{2} إشعاران غير مقروءين|[3,10] :count إشعارات غير مقروءة|[11,*] :count إشعارًا غير مقروء',
    'mark_all_read' => 'تحديد الكل كمقروء',
    'all_read' => 'تم تحديد كل الإشعارات كمقروءة',
    'empty' => 'لا توجد إشعارات بعد',
    'empty_unread' => 'قرأت كل الإشعارات',
    'email_preferences' => 'إشعارات البريد الإلكتروني',
    'email_preferences_hint' => 'تصلك كل الإشعارات داخل المنصة دائمًا. اختر ما تريد استلامه بالبريد أيضًا.',
    'preferences_saved' => 'تم حفظ تفضيلات البريد',
    'greeting' => 'مرحبًا :name،',
    'open' => 'عرض التفاصيل',
    'mail_footer' => 'يمكنك تغيير إشعارات البريد من صفحة الإشعارات في حسابك.',
    'events' => [
        'rfq_matching' => [
            'title' => 'طلب جديد يناسبك',
            'body' => '«:title» في :category، :governorate. قدّم عرضك قبل انتهاء الموعد.',
        ],
        'rfq_addressed_to_you' => [
            'title' => 'مشترٍ طلب عرض سعر منك',
            'body' => 'الطلب «:title» موجّه إليك أنت فقط.',
        ],
        'rfq_deadline_passed' => [
            'title' => 'انتهى موعد استقبال العروض',
            'body' => 'انتهى موعد طلبك «:title». راجع العروض التي وصلتك واختر الأنسب.',
        ],
        'rfq_removed' => [
            'title' => 'تمت إزالة طلبك',
            'body' => 'أزال فريق المنصة طلبك «:title» لمخالفته قواعد النشر.',
        ],
        'quote_received' => [
            'title' => 'عرض سعر جديد',
            'body' => 'قدّم :supplier عرض سعر على طلبك «:title».',
        ],
        'quote_rejected' => [
            'title' => 'لم يُقبل عرضك',
            'body' => 'رفض المشتري عرضك على «:title». يمكنك معرفة السبب من صفحة عروضك.',
        ],
        'quote_selected' => [
            'title' => 'تم اختيار عرضك',
            'body' => 'اختار المشتري عرضك على «:title». افتح المحادثة لإتمام الاتفاق.',
        ],
        'quote_not_selected' => [
            'title' => 'تم اختيار عرض آخر',
            'body' => 'اختار المشتري عرضًا آخر على «:title».',
        ],
        'quote_removed' => [
            'title' => 'تمت إزالة عرضك',
            'body' => 'أزال فريق المنصة عرضك على «:title» لمخالفته قواعد النشر.',
        ],
        'message_removed' => [
            'title' => 'تمت إزالة رسالة لك',
            'body' => 'أزال فريق المنصة رسالة أرسلتها لمخالفتها قواعد المنصة.',
        ],
        'sample_requested' => [
            'title' => 'المشتري يطلب عينة',
            'body' => 'طلب المشتري عينة قبل اتخاذ القرار في «:title». وافق أو اعتذر من صفحة عروضك.',
        ],
        'sample_accepted' => [
            'title' => 'وافق المورّد على العينة',
            'body' => 'وافق :supplier على توفير عينة لطلبك «:title».',
        ],
        'sample_declined' => [
            'title' => 'العينة غير متاحة',
            'body' => 'اعتذر :supplier عن توفير عينة لطلبك «:title».',
        ],
        'supplier_matched' => [
            'title' => 'مورّد جديد يناسب طلبك',
            'body' => 'انضم :supplier إلى المنصة ويمكنه تقديم عرض على «:title».',
        ],
        'document_accepted' => [
            'title' => 'تم قبول مستندك',
            'body' => 'راجع الفريق :document وقبله.',
        ],
        'document_rejected' => [
            'title' => 'مستند يحتاج إلى إعادة رفع',
            'body' => 'لم يُقبل :document. ستجد ملاحظة الفريق في صفحة المستندات.',
        ],
        'account_verified' => [
            'title' => 'تم توثيق حسابك',
            'body' => 'ظهرت شارة التوثيق على صفحتك، ويمكنك الآن تقديم العروض.',
        ],
        'account_rejected' => [
            'title' => 'لم يكتمل توثيق حسابك',
            'body' => 'راجع ملاحظة الفريق في صفحة المستندات ثم أعد رفع المطلوب.',
        ],
        'account_pending' => [
            'title' => 'حسابك قيد المراجعة',
            'body' => 'يراجع الفريق بيانات شركتك وسنخبرك بالنتيجة.',
        ],
        'catalog_approved' => [
            'title' => 'تم اعتماد الكتالوج',
            'body' => 'أصبح كتالوج شركتك ظاهرًا في صفحتك العامة.',
        ],
        'catalog_hidden' => [
            'title' => 'تم إخفاء الكتالوج',
            'body' => 'لم يعد كتالوج شركتك ظاهرًا في صفحتك العامة. تأكد من خلوّه من بيانات التواصل ثم ارفعه مرة أخرى.',
        ],
        'product_hidden' => [
            'title' => 'تم إخفاء أحد منتجاتك',
            'body' => 'أخفى فريق المنصة المنتج «:product» من الموقع.',
        ],
        'product_restored' => [
            'title' => 'عاد منتجك إلى الموقع',
            'body' => 'أعاد فريق المنصة إظهار المنتج «:product».',
        ],
        'subscription_started' => [
            'title' => 'اشتراكك مفعّل',
            'body' => 'خطة «:plan» سارية حتى :date.',
        ],
        'subscription_expiring' => [
            'title' => 'اشتراكك ينتهي قريبًا',
            'body' => 'ينتهي اشتراكك في :date. جدّده لتستمر في استخدام المحادثات وبيانات المشترين.',
        ],
        'tender_status_changed' => [
            'title' => 'تحديث على طلب المناقصة',
            'body' => 'أصبحت حالة طلبك على المناقصة رقم :number: :status.',
        ],
        'admin_buyer_registered' => [
            'title' => 'مشترٍ جديد',
            'body' => 'سجّلت شركة :company كمشترٍ.',
        ],
        'admin_supplier_registered' => [
            'title' => 'مورّد جديد بانتظار التوثيق',
            'body' => 'سجّلت شركة :company كمورّد.',
        ],
        'admin_document_uploaded' => [
            'title' => 'مستند جديد للمراجعة',
            'body' => 'رفعت شركة :company مستند: :document.',
        ],
        'admin_catalog_uploaded' => [
            'title' => 'كتالوج جديد للمراجعة',
            'body' => 'رفعت شركة :company كتالوجًا. راجعه قبل ظهوره للعامة.',
        ],
        'admin_subscription_started' => [
            'title' => 'اشتراك جديد',
            'body' => 'بدأت شركة :company خطة «:plan».',
        ],
        'admin_tender_applied' => [
            'title' => 'طلب جديد على مناقصة',
            'body' => 'قدّمت شركة :company على المناقصة رقم :number.',
        ],
        'admin_rfq_published' => [
            'title' => 'طلب شراء جديد',
            'body' => 'نُشر الطلب «:title» برقم :reference.',
        ],
        'admin_product_discounted' => [
            'title' => 'خصم جديد على منتج',
            'body' => 'خفّضت شركة :company سعر «:product» بنسبة :percent%.',
        ],
    ],
];
