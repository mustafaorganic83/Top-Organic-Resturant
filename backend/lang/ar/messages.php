<?php

return [
    // General
    'success' => 'تمت العملية بنجاح',
    'error' => 'حدث خطأ أثناء تنفيذ العملية',
    'not_found' => 'العنصر المطلوب غير موجود',
    'created' => 'تم الإنشاء بنجاح',
    'updated' => 'تم التحديث بنجاح',
    'deleted' => 'تم الحذف بنجاح',
    'restored' => 'تم الاستعادة بنجاح',

    // Restaurant
    'restaurant' => [
        'created' => 'تم إنشاء المطعم بنجاح',
        'updated' => 'تم تحديث بيانات المطعم بنجاح',
        'deleted' => 'تم حذف المطعم بنجاح',
        'not_found' => 'المطعم غير موجود',
    ],

    // Branch
    'branch' => [
        'created' => 'تم إنشاء الفرع بنجاح',
        'updated' => 'تم تحديث بيانات الفرع بنجاح',
        'deleted' => 'تم حذف الفرع بنجاح',
        'not_found' => 'الفرع غير موجود',
    ],

    // Menu
    'menu' => [
        'category_created' => 'تم إنشاء الفئة بنجاح',
        'category_updated' => 'تم تحديث الفئة بنجاح',
        'category_deleted' => 'تم حذف الفئة بنجاح',
        'item_created' => 'تم إنشاء الصنف بنجاح',
        'item_updated' => 'تم تحديث الصنف بنجاح',
        'item_deleted' => 'تم حذف الصنف بنجاح',
        'item_not_available' => 'هذا الصنف غير متوفر حالياً',
    ],

    // Order
    'order' => [
        'created' => 'تم إنشاء الطلب بنجاح',
        'updated' => 'تم تحديث الطلب بنجاح',
        'cancelled' => 'تم إلغاء الطلب',
        'completed' => 'تم إكمال الطلب',
        'not_found' => 'الطلب غير موجود',
        'cannot_cancel' => 'لا يمكن إلغاء هذا الطلب',
        'already_paid' => 'تم دفع قيمة الطلب بالفعل',
    ],

    // Customer
    'customer' => [
        'created' => 'تم إنشاء العميل بنجاح',
        'updated' => 'تم تحديث بيانات العميل بنجاح',
        'deleted' => 'تم حذف العميل بنجاح',
        'not_found' => 'العميل غير موجود',
    ],

    // Inventory
    'inventory' => [
        'updated' => 'تم تحديث المخزون بنجاح',
        'low_stock' => 'المخزون منخفض لهذا الصنف',
        'out_of_stock' => 'هذا الصنف غير متوفر في المخزون',
    ],

    // Payment
    'payment' => [
        'success' => 'تمت عملية الدفع بنجاح',
        'failed' => 'فشلت عملية الدفع',
        'refunded' => 'تم استرداد المبلغ بنجاح',
    ],
];
