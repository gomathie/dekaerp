<?php

return [
    'navigation' => [
        'title' => 'التقارير',
    ],
    'common' => [
        'from-to'                  => ':report - من :from إلى :to',
        'expand-all'               => 'توسيع الكل',
        'collapse-all'             => 'طي الكل',
        'account'                  => 'الحساب',
        'date'                     => 'التاريخ',
        'communication'            => 'التواصل',
        'partner'                  => 'الشريك',
        'journal'                  => 'دفتر اليومية',
        'invoice-date'             => 'تاريخ الفاتورة',
        'due-date'                 => 'تاريخ الاستحقاق',
        'debit'                    => 'مدين',
        'credit'                   => 'دائن',
        'balance'                  => 'الرصيد',
        'total'                    => 'الإجمالي',
        'opening-balance'          => 'الرصيد الافتتاحي',
        'initial-balance'          => 'الرصيد الابتدائي',
        'end-balance'              => 'الرصيد النهائي',
        'not-due'                  => 'غير مستحق',
        'no-data'                  => 'لا توجد بيانات متاحة',
        'no-accounts-transactions' => 'لا توجد حسابات بها معاملات في هذه الفترة',
    ],
    'pages' => [
        'balance-sheet' => [
            'navigation' => [
                'title' => 'الميزانية العمومية',
                'group' => 'تقارير البيانات المالية',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
            'content' => [
                'sections' => [
                    'assets' => [
                        'title'       => 'الأصول',
                        'total-label' => 'إجمالي الأصول',
                        'subsections' => [
                            'current-assets' => [
                                'title'       => 'الأصول المتداولة',
                                'total-label' => 'إجمالي الأصول المتداولة',
                            ],
                            'fixed-assets' => [
                                'title'       => 'الأصول الثابتة',
                                'total-label' => 'إجمالي الأصول الثابتة',
                            ],
                            'non-current-assets' => [
                                'title'       => 'الأصول غير المتداولة',
                                'total-label' => 'إجمالي الأصول غير المتداولة',
                            ],
                        ],
                    ],
                    'liabilities' => [
                        'title'       => 'الالتزامات',
                        'total-label' => 'إجمالي الالتزامات',
                        'subsections' => [
                            'current-liabilities' => [
                                'title'       => 'الالتزامات المتداولة',
                                'total-label' => 'إجمالي الالتزامات المتداولة',
                            ],
                            'non-current-liabilities' => [
                                'title'       => 'الالتزامات غير المتداولة',
                                'total-label' => 'إجمالي الالتزامات غير المتداولة',
                            ],
                        ],
                    ],
                    'equity' => [
                        'title'       => 'حقوق الملكية',
                        'total-label' => 'إجمالي حقوق الملكية',
                        'subsections' => [
                            'unallocated-earnings' => [
                                'title'          => 'الأرباح غير المخصصة',
                                'current-year'   => 'الأرباح غير المخصصة للسنة الحالية',
                                'previous-years' => 'الأرباح غير المخصصة للسنوات السابقة',
                                'total-label'    => 'إجمالي الأرباح غير المخصصة',
                            ],
                            'retained-earnings' => [
                                'title'       => 'الأرباح المحتجزة',
                                'total-label' => 'إجمالي الأرباح المحتجزة',
                            ],
                        ],
                    ],
                ],
                'grand-total-label' => 'الالتزامات + حقوق الملكية',
            ],
        ],
        'profit-loss' => [
            'navigation' => [
                'title' => 'الأرباح والخسائر',
                'group' => 'تقارير البيانات المالية',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
            'content' => [
                'sections' => [
                    'revenue' => [
                        'title'         => 'الإيرادات',
                        'total-label'   => 'إجمالي الإيرادات',
                        'empty-message' => 'لا توجد حسابات إيرادات بحركات خلال هذه الفترة',
                    ],
                    'cost-of-sales' => [
                        'title'        => 'تكلفة البضاعة المباعة',
                        'total-label'  => 'إجمالي تكلفة البضاعة المباعة',
                        'gross-profit' => 'مجمل الربح',
                        'gross-loss'   => 'مجمل الخسارة',
                    ],
                    'expenses' => [
                        'title'         => 'المصروفات',
                        'total-label'   => 'إجمالي المصروفات',
                        'empty-message' => 'لا توجد حسابات مصروفات بحركات خلال هذه الفترة',
                    ],
                ],
            ],
        ],
        'general-ledger' => [
            'navigation' => [
                'title' => 'دفتر الأستاذ العام',
                'group' => 'تقارير التدقيق',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
        ],
        'tax-summary' => [
            'navigation' => [
                'title' => 'ملخص الضرائب',
                'group' => 'تقارير التدقيق',
            ],
            'actions'  => ['export-excel' => 'تصدير إلى Excel'],
            'filters'  => ['date-range' => 'نطاق التاريخ'],
            'columns'  => ['tax' => 'الضريبة', 'rate' => 'النسبة', 'base' => 'المبلغ الخاضع للضريبة', 'amount' => 'الضريبة'],
            'sections' => ['sales' => 'على المبيعات (المحصّلة)', 'purchases' => 'على المشتريات (المدفوعة)'],
            'totals'   => [
                'collected'       => 'إجمالي المحصّل',
                'paid'            => 'إجمالي المدفوع',
                'net'             => 'الصافي',
                'net-payable'     => 'صافي الضريبة المستحقة الدفع',
                'net-reclaimable' => 'صافي الضريبة القابلة للاسترداد',
            ],
            'empty' => 'لا توجد ضرائب في هذه الفترة.',
            'note'  => 'مستخرج من الفواتير وفواتير الموردين وإشعارات الدائن والمبالغ المستردة المرحّلة والمؤرخة في الفترة. تُخفّض إشعارات الدائن والمبالغ المستردة الإجماليات. راجع محاسبك قبل تقديم الإقرار.',
        ],
        'cash-flow' => [
            'navigation' => [
                'title' => 'التدفق النقدي',
                'group' => 'تقارير البيانات المالية',
            ],
            'actions'  => ['export-excel' => 'تصدير إلى Excel'],
            'filters'  => ['date-range' => 'نطاق التاريخ'],
            'columns'  => ['account' => 'من أو إلى', 'in' => 'الوارد', 'out' => 'الصادر', 'net' => 'الصافي'],
            'sections' => ['operating' => 'الأنشطة التشغيلية', 'investing' => 'الأنشطة الاستثمارية', 'financing' => 'الأنشطة التمويلية'],
            'totals'   => [
                'opening' => 'النقد في بداية الفترة',
                'section' => 'صافي النقد',
                'net'     => 'صافي التغير في النقد',
                'closing' => 'النقد في نهاية الفترة',
            ],
            'other' => 'أخرى',
            'empty' => 'لا توجد حركة نقدية في هذه الفترة.',
            'note'  => 'مستخرج من القيود المرحّلة على حسابات البنك والصندوق. يظهر كل قيد تحت حساب الطرف المقابل. تُستبعد التحويلات بين حسابات البنك والصندوق الخاصة بك.',
        ],
        'trial-balance' => [
            'navigation' => [
                'title' => 'ميزان المراجعة',
                'group' => 'تقارير التدقيق',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
        ],
        'partner-ledger' => [
            'navigation' => [
                'title' => 'دفتر الأستاذ للشركاء',
                'group' => 'تقارير الشركاء',
            ],
            'actions' => [
                'export-excel' => 'تصدير إكسل',
                'export-pdf'   => 'تصدير PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'partners'   => 'الشركاء',
                'journals'   => 'دفاتر اليومية',
            ],
        ],
        'aged-receivable' => [
            'navigation' => [
                'title' => 'أعمار الذمم المدينة',
                'group' => 'تقارير الشركاء',
            ],
            'actions' => [
                'export-excel' => 'تصدير إكسل',
                'export-pdf'   => 'تصدير PDF',
            ],
            'filters' => [
                'as-of'         => 'حتى تاريخ',
                'based-on'      => 'بناءً على',
                'period-length' => 'طول الفترة (بالأيام)',
                'journals'      => 'دفاتر اليومية',
                'partners'      => 'الشركاء',
                'entries'       => 'القيود',
                'options'       => [
                    'due-date'       => 'تاريخ الاستحقاق',
                    'invoice-date'   => 'تاريخ الفاتورة',
                    'days-30'        => '30 يوم',
                    'days-60'        => '60 يوم',
                    'days-90'        => '90 يوم',
                    'posted-entries' => 'القيود المرحلة',
                    'all-entries'    => 'كل القيود',
                ],
            ],
        ],
        'aged-payable' => [
            'navigation' => [
                'title' => 'أعمار الذمم الدائنة',
                'group' => 'تقارير الشركاء',
            ],
            'actions' => [
                'export-excel' => 'تصدير إكسل',
                'export-pdf'   => 'تصدير PDF',
            ],
            'filters' => [
                'as-of'         => 'حتى تاريخ',
                'based-on'      => 'بناءً على',
                'period-length' => 'طول الفترة (بالأيام)',
                'journals'      => 'دفاتر اليومية',
                'partners'      => 'الشركاء',
                'entries'       => 'القيود',
                'options'       => [
                    'due-date'       => 'تاريخ الاستحقاق',
                    'invoice-date'   => 'تاريخ الفاتورة',
                    'days-30'        => '30 يوم',
                    'days-60'        => '60 يوم',
                    'days-90'        => '90 يوم',
                    'posted-entries' => 'القيود المرحلة',
                    'all-entries'    => 'كل القيود',
                ],
            ],
        ],
        'multi-currency' => [
            'navigation'       => [
                'title' => 'تعدد العملات',
                'group' => 'تقارير التدقيق',
            ],
            'actions'          => [
                'export-excel' => 'تصدير إلى Excel',
            ],
            'filters'          => [
                'date-range'     => 'الفترة',
                'side'           => 'المستندات',
                'sales'          => 'المبيعات (الفواتير والإشعارات الدائنة)',
                'purchases'      => 'المشتريات (فواتير الموردين والمبالغ المستردة)',
                'currency'       => 'العملة',
                'all-currencies' => 'كل العملات',
            ],
            'note'             => 'المبالغ بعملة :base تستخدم سعر الصرف الذي رُحّل به كل مستند، ما لم يذكر العمود سعر اليوم.',
            'empty'            => 'لا توجد فواتير مرحّلة في هذه الفترة.',
            'documents-count'  => '{1} مستند واحد|[2,*] :count مستندات',
            'company-currency' => 'عملة الشركة',
            'figures'          => [
                'invoiced' => 'المفوتر',
                'received' => 'المحصّل',
                'open'     => 'المستحق',
            ],
            'average-rate'     => 'متوسط السعر: :rate',
            'sections'         => [
                'by-currency' => 'حسب العملة',
                'exchange'    => 'أرباح وخسائر الصرف المرحّلة',
                'documents'   => 'المستندات',
            ],
            'columns'          => [
                'currency'      => 'العملة',
                'invoiced'      => 'المفوتر',
                'average-rate'  => 'متوسط السعر',
                'invoiced-base' => 'المفوتر بعملة :base',
                'open'          => 'المستحق',
                'open-base'     => 'المستحق بعملة :base (المرحّل)',
                'open-today'    => 'المستحق بعملة :base (اليوم)',
                'difference'    => 'الفرق',
                'number'        => 'الرقم',
                'date'          => 'التاريخ',
                'contact'       => 'جهة الاتصال',
                'amount'        => 'المبلغ',
                'rate'          => 'السعر',
                'base-amount'   => 'بعملة :base',
                'status'        => 'الحالة',
            ],
            'totals'           => [
                'total' => 'الإجمالي بعملة :base',
            ],
            'today-note'       => 'قيمة اليوم تستخدم آخر سعر مسجل. العملة التي لا سعر لها تظهر — ولا تدخل في ذلك الإجمالي.',
            'exchange'         => [
                'gains'  => 'الأرباح',
                'losses' => 'الخسائر',
                'net'    => 'الصافي',
            ],
            'documents-limit'  => 'تُعرض أحدث :count مستندات. الإجماليات أعلاه تحتسبها كلها.',
        ],
    ],
];
