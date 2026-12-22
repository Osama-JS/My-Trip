<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GranularPermissionsSeeder extends Seeder
{
    public static function definitions(): array
    {
        return [
            'dashboard' => [
                'ar' => 'لوحة التحكم والبحث العام',
                'en' => 'Dashboard & Global Search',
                'items' => [
                    'dashboard.view' => ['عرض لوحة التحكم والإحصائيات', 'View dashboard & statistics'],
                    'dashboard.switch_version' => ['التبديل بين إصدار لوحة التحكم (v1 / v2)', 'Switch dashboard version'],
                    'global_search.use' => ['استخدام البحث الشامل في الهيدر', 'Use global header search'],
                ],
            ],
            'users' => [
                'ar' => 'المستخدمون والمشتركون',
                'en' => 'Users & Subscribers',
                'items' => [
                    'users.view' => ['عرض قائمة المستخدمين وتفاصيلهم', 'View users'],
                    'users.create' => ['إضافة مستخدم جديد', 'Create users'],
                    'users.edit' => ['تعديل بيانات المستخدمين', 'Edit users'],
                    'users.delete' => ['حذف مستخدم', 'Delete users'],
                    'users.toggle_status' => ['تفعيل أو إيقاف حساب مستخدم', 'Toggle user status'],
                    'users.verify' => ['توثيق حساب مستخدم يدوياً', 'Verify user manually'],
                    'users.reset_password' => ['إعادة تعيين كلمة مرور مستخدم', 'Reset user password'],
                    'users.activity.view' => ['عرض سجل نشاط المستخدم', 'View user activity'],
                    'users.bookings.view' => ['عرض حجوزات المستخدم داخل ملفه', 'View user bookings'],
                    'subscribers.view' => ['عرض قائمة المشتركين بالنشرة البريدية', 'View subscribers'],
                    'subscribers.export' => ['تصدير قائمة المشتركين', 'Export subscribers'],
                ],
            ],
            'rbac' => [
                'ar' => 'الأدوار والصلاحيات',
                'en' => 'Roles & Permissions',
                'items' => [
                    'roles.view' => ['عرض الأدوار', 'View roles'],
                    'roles.create' => ['إنشاء دور جديد', 'Create roles'],
                    'roles.edit' => ['تعديل دور وصلاحياته', 'Edit roles & permissions'],
                    'roles.delete' => ['حذف دور', 'Delete roles'],
                    'permissions.view' => ['عرض الصلاحيات', 'View permissions'],
                    'permissions.create' => ['إنشاء صلاحية', 'Create permissions'],
                    'permissions.edit' => ['تعديل صلاحية', 'Edit permissions'],
                    'permissions.delete' => ['حذف صلاحية', 'Delete permissions'],
                ],
            ],
            'companies' => [
                'ar' => 'الشركات والوكلاء وأكواد الشركات',
                'en' => 'Companies, Agents & Codes',
                'items' => [
                    'companies.view' => ['عرض الشركات وتفاصيلها', 'View companies'],
                    'companies.create' => ['إضافة شركة جديدة', 'Create companies'],
                    'companies.edit' => ['تعديل بيانات الشركة', 'Edit companies'],
                    'companies.delete' => ['حذف شركة', 'Delete companies'],
                    'companies.toggle_status' => ['تفعيل أو تعطيل شركة', 'Toggle company status'],
                    'company_agents.view' => ['عرض وكلاء الشركة', 'View company agents'],
                    'company_agents.create' => ['إضافة وكيل لشركة', 'Create company agents'],
                    'company_agents.edit' => ['تعديل بيانات وكيل', 'Edit company agents'],
                    'company_agents.delete' => ['حذف وكيل', 'Delete company agents'],
                    'company_agents.toggle_status' => ['تفعيل أو تعطيل وكيل', 'Toggle agent status'],
                    'company_codes.view' => ['عرض أكواد الشركات', 'View company codes'],
                    'company_codes.create' => ['إضافة كود شركة', 'Create company codes'],
                    'company_codes.edit' => ['تعديل كود شركة', 'Edit company codes'],
                    'company_codes.delete' => ['حذف كود شركة', 'Delete company codes'],
                    'company_codes.toggle_status' => ['تفعيل أو تعطيل كود شركة', 'Toggle company code status'],
                ],
            ],
            'flights' => [
                'ar' => 'حجوزات الطيران',
                'en' => 'Flight Bookings',
                'items' => [
                    'flights.bookings.view' => ['عرض حجوزات الطيران والرحلات الجارية', 'View flight bookings'],
                    'flights.bookings.search' => ['البحث عن رحلات والتحقق من الأسعار', 'Search flights & validate fare'],
                    'flights.bookings.create' => ['إنشاء حجز طيران من لوحة التحكم', 'Create flight booking'],
                    'flights.bookings.invoice' => ['عرض/تحميل فاتورة حجز طيران', 'View flight invoice'],
                    'flights.analytics.view' => ['عرض تحليلات الطيران', 'View flight analytics'],
                    'flights.profits.view' => ['عرض أرباح الطيران وتفاصيلها', 'View flight profits'],
                    'flights.profits.export' => ['تصدير تقارير أرباح الطيران', 'Export flight profits'],
                    'airports.sync' => ['مزامنة بيانات المطارات من المزود', 'Sync airports data'],
                ],
            ],
            'hotels' => [
                'ar' => 'حجوزات الفنادق',
                'en' => 'Hotel Bookings',
                'items' => [
                    'hotels.bookings.view' => ['عرض حجوزات الفنادق والمدفوعة غير المؤكدة', 'View hotel bookings'],
                    'hotels.bookings.invoice' => ['عرض/تحميل فاتورة حجز فندق', 'View hotel invoice'],
                    'hotels.bookings.voucher' => ['تحميل قسيمة (Voucher) الفندق', 'Download hotel voucher'],
                    'hotels.bookings.retry_supplier' => ['إعادة محاولة تأكيد الحجز لدى المزود', 'Retry supplier booking'],
                    'hotels.bookings.force_confirm' => ['التأكيد الإجباري لحجز الفندق يدوياً', 'Force confirm hotel booking'],
                    'hotels.analytics.view' => ['عرض تحليلات الفنادق', 'View hotel analytics'],
                    'hotels.profits.view' => ['عرض أرباح الفنادق وتفاصيلها', 'View hotel profits'],
                    'hotels.profits.export' => ['تصدير تقارير أرباح الفنادق', 'Export hotel profits'],
                ],
            ],
            'trips' => [
                'ar' => 'الباقات والرحلات السياحية',
                'en' => 'Tour Packages & Trips',
                'items' => [
                    'trips.view' => ['عرض الباقات السياحية وإحصائياتها', 'View trips'],
                    'trips.create' => ['إضافة باقة سياحية جديدة', 'Create trips'],
                    'trips.edit' => ['تعديل باقة سياحية', 'Edit trips'],
                    'trips.delete' => ['حذف باقة سياحية', 'Delete trips'],
                    'trips.toggle_status' => ['تفعيل أو تعطيل باقة', 'Toggle trip status'],
                    'trips.renew' => ['تجديد باقة سياحية', 'Renew trips'],
                    'trips.images.manage' => ['إدارة صور الباقة السياحية', 'Manage trip images'],
                    'trips.itinerary.manage' => ['إدارة برنامج الرحلة وترتيبه', 'Manage trip itinerary'],
                    'trips.packages.manage' => ['إدارة فئات الباقات داخل الرحلة', 'Manage trip packages'],
                    'trips.seasons.manage' => ['إدارة المواسم والأسعار الموسمية', 'Manage trip seasons'],
                    'trips.addons.manage' => ['إدارة الإضافات الاختيارية للباقة', 'Manage trip addons'],
                    'trip_categories.view' => ['عرض تصنيفات الباقات', 'View trip categories'],
                    'trip_categories.create' => ['إضافة تصنيف باقات', 'Create trip categories'],
                    'trip_categories.edit' => ['تعديل تصنيف باقات', 'Edit trip categories'],
                    'trip_categories.delete' => ['حذف تصنيف باقات', 'Delete trip categories'],
                ],
            ],
            'trip_bookings' => [
                'ar' => 'حجوزات الباقات السياحية',
                'en' => 'Package Bookings',
                'items' => [
                    'bookings.general.view' => ['عرض صفحة الحجوزات العامة وتفاصيلها', 'View general bookings'],
                    'trip_bookings.view' => ['عرض حجوزات الباقات وتفاصيلها', 'View trip bookings'],
                    'trip_bookings.create' => ['إنشاء حجز باقة يدوياً', 'Create trip booking'],
                    'trip_bookings.edit' => ['تعديل بيانات حجز باقة', 'Edit trip booking'],
                    'trip_bookings.delete' => ['حذف حجز باقة', 'Delete trip booking'],
                    'trip_bookings.update_status' => ['تغيير حالة الحجز الأساسية', 'Update booking status'],
                    'trip_bookings.update_state' => ['تغيير مرحلة تنفيذ الحجز', 'Update booking state'],
                    'trip_bookings.upload_ticket' => ['رفع التذاكر والملفات للحجز', 'Upload booking tickets'],
                    'trip_bookings.send_ticket' => ['إرسال التذاكر للعميل', 'Send booking tickets'],
                    'trip_bookings.analytics.view' => ['عرض تحليلات حجوزات الباقات', 'View trip bookings analytics'],
                    'trip_bookings.profits.view' => ['عرض أرباح الباقات السياحية', 'View trip bookings profits'],
                    'trip_bookings.profits.export' => ['تصدير تقارير أرباح الباقات', 'Export trip bookings profits'],
                ],
            ],
            'insurance' => [
                'ar' => 'تأمين السفر',
                'en' => 'Travel Insurance',
                'items' => [
                    'insurance.policies.view' => ['عرض وثائق التأمين وتفاصيلها', 'View insurance policies'],
                    'insurance.policies.download_pdf' => ['تحميل شهادة التأمين PDF', 'Download insurance PDF'],
                    'insurance.policies.cancel' => ['إلغاء وثيقة تأمين', 'Cancel insurance policy'],
                    'insurance.profits.view' => ['عرض أرباح التأمين', 'View insurance profits'],
                ],
            ],
            'finance' => [
                'ar' => 'المالية: المدفوعات والحوالات والمحافظ',
                'en' => 'Finance, Payments & Wallets',
                'items' => [
                    'payments.view' => ['عرض سجل عمليات الدفع', 'View payment logs'],
                    'payments.payload.view' => ['عرض تفاصيل استجابة بوابة الدفع JSON', 'View gateway payload'],
                    'bank_transfers.view' => ['عرض الحوالات البنكية والإيصالات', 'View bank transfers'],
                    'bank_transfers.approve' => ['اعتماد حوالة بنكية', 'Approve bank transfer'],
                    'bank_transfers.reject' => ['رفض حوالة بنكية', 'Reject bank transfer'],
                    'bank_transfers.export' => ['تصدير سجل الحوالات CSV', 'Export bank transfers'],
                    'wallets.view' => ['عرض محافظ العملاء وأرصدتهم', 'View wallets'],
                    'wallets.credit_debit' => ['إضافة أو خصم رصيد من محفظة عميل', 'Credit/debit wallet'],
                    'commissions.view' => ['عرض صفحة العمولات', 'View commissions'],
                ],
            ],
            'bank_accounts' => [
                'ar' => 'الحسابات البنكية',
                'en' => 'Bank Accounts',
                'items' => [
                    'bank_accounts.view' => ['عرض الحسابات البنكية', 'View bank accounts'],
                    'bank_accounts.create' => ['إضافة حساب بنكي', 'Create bank accounts'],
                    'bank_accounts.edit' => ['تعديل حساب بنكي', 'Edit bank accounts'],
                    'bank_accounts.delete' => ['حذف حساب بنكي', 'Delete bank accounts'],
                    'bank_accounts.toggle_status' => ['تفعيل أو تعطيل حساب بنكي', 'Toggle bank account status'],
                ],
            ],
            'content' => [
                'ar' => 'المحتوى والوجهات',
                'en' => 'Content & Destinations',
                'items' => [
                    'countries.view' => ['عرض الدول', 'View countries'],
                    'countries.create' => ['إضافة دولة', 'Create countries'],
                    'countries.edit' => ['تعديل دولة', 'Edit countries'],
                    'countries.delete' => ['حذف دولة', 'Delete countries'],
                    'countries.toggle_status' => ['تفعيل أو تعطيل دولة', 'Toggle country status'],
                    'cities.view' => ['عرض المدن', 'View cities'],
                    'cities.create' => ['إضافة مدينة', 'Create cities'],
                    'cities.edit' => ['تعديل مدينة', 'Edit cities'],
                    'cities.delete' => ['حذف مدينة', 'Delete cities'],
                    'cities.toggle_status' => ['تفعيل أو تعطيل مدينة', 'Toggle city status'],
                    'banners.view' => ['عرض البنرات الإعلانية', 'View banners'],
                    'banners.create' => ['إضافة بنر', 'Create banners'],
                    'banners.edit' => ['تعديل بنر', 'Edit banners'],
                    'banners.delete' => ['حذف بنر', 'Delete banners'],
                    'banners.toggle_status' => ['تفعيل أو تعطيل بنر', 'Toggle banner status'],
                    'banners.reorder' => ['إعادة ترتيب البنرات', 'Reorder banners'],
                    'pages.view' => ['عرض الصفحات الثابتة', 'View pages'],
                    'pages.create' => ['إضافة صفحة', 'Create pages'],
                    'pages.edit' => ['تعديل صفحة', 'Edit pages'],
                    'pages.delete' => ['حذف صفحة', 'Delete pages'],
                    'pages.toggle_status' => ['تفعيل أو تعطيل صفحة', 'Toggle page status'],
                    'questions.view' => ['عرض الأسئلة الشائعة', 'View FAQs'],
                    'questions.create' => ['إضافة سؤال شائع', 'Create FAQs'],
                    'questions.edit' => ['تعديل سؤال شائع', 'Edit FAQs'],
                    'questions.delete' => ['حذف سؤال شائع', 'Delete FAQs'],
                    'questions.toggle_status' => ['تفعيل أو تعطيل سؤال شائع', 'Toggle FAQ status'],
                    'content.translate' => ['استخدام أداة الترجمة التلقائية', 'Use auto-translate tool'],
                ],
            ],
            'support_notifications' => [
                'ar' => 'الدعم الفني والإشعارات',
                'en' => 'Support & Notifications',
                'items' => [
                    'support.view' => ['عرض تذاكر الدعم الفني وتفاصيلها', 'View support tickets'],
                    'support.reply' => ['الرد على تذاكر الدعم وإرفاق ملفات', 'Reply to support tickets'],
                    'support.update_status' => ['تغيير حالة التذكرة', 'Update ticket status'],
                    'support.assign' => ['إسناد التذكرة إلى مشرف', 'Assign support ticket'],
                    'notifications.view' => ['عرض سجل الإشعارات وتنبيهات الهيدر', 'View notifications'],
                    'notifications.send' => ['إرسال إشعارات للعملاء', 'Send notifications'],
                    'notifications.mark_read' => ['تعليم الإشعارات كمقروءة', 'Mark notifications as read'],
                    'notifications.delete' => ['حذف إشعار', 'Delete notifications'],
                ],
            ],
            'reports' => [
                'ar' => 'التقارير وسجلات المزودين',
                'en' => 'Reports & API Logs',
                'items' => [
                    'reports.api_logs.view' => ['عرض سجلات استجابات المزودين API Logs', 'View API logs'],
                    'reports.search_logs.view' => ['عرض سجلات البحث Search Logs', 'View search logs'],
                    'reports.audit_logs.view' => ['عرض سجل رقابة عمليات الإدارة Audit Logs', 'View admin audit logs'],
                ],
            ],
            'settings' => [
                'ar' => 'إعدادات المنصة (لكل تبويب)',
                'en' => 'Platform Settings (Per Tab)',
                'items' => [
                    'settings.access' => ['الدخول إلى صفحة الإعدادات', 'Access settings page'],
                    'settings.general.view' => ['عرض تبويب الإعدادات العامة', 'View general settings'],
                    'settings.general.edit' => ['تعديل الإعدادات العامة وقفل الأمان', 'Edit general settings'],
                    'settings.media.view' => ['عرض تبويب الشعار والهوية', 'View media & logo settings'],
                    'settings.media.edit' => ['تعديل الشعار والهوية البصرية', 'Edit media & logo settings'],
                    'settings.contact.view' => ['عرض تبويب الاتصال والتواصل', 'View contact & social settings'],
                    'settings.contact.edit' => ['تعديل بيانات الاتصال والتواصل', 'Edit contact & social settings'],
                    'settings.apps.view' => ['عرض تبويب تطبيقات الجوال', 'View mobile apps settings'],
                    'settings.apps.edit' => ['تعديل إعدادات تطبيقات الجوال', 'Edit mobile apps settings'],
                    'settings.pricing.view' => ['عرض تبويب هوامش الربح والأسعار', 'View pricing & markups settings'],
                    'settings.pricing.edit' => ['تعديل هوامش الربح والأسعار والضرائب', 'Edit pricing & markups settings'],
                    'settings.ai.view' => ['عرض تبويب الذكاء الاصطناعي وOCR', 'View AI & OCR settings'],
                    'settings.ai.edit' => ['تعديل إعدادات الذكاء الاصطناعي وOCR', 'Edit AI & OCR settings'],
                    'settings.payments.view' => ['عرض تبويب بوابات الدفع', 'View payment gateways settings'],
                    'settings.payments.edit' => ['تعديل بوابات الدفع ومفاتيح الربط', 'Edit payment gateways settings'],
                    'settings.travelopro.view' => ['عرض تبويب الربط مع Travelopro', 'View Travelopro API settings'],
                    'settings.travelopro.edit' => ['تعديل إعدادات ومفاتيح Travelopro', 'Edit Travelopro API settings'],
                    'settings.email_whitelist.view' => ['عرض تبويب القائمة البيضاء للبريد', 'View email whitelist'],
                    'settings.email_whitelist.edit' => ['تعديل القائمة البيضاء للبريد', 'Edit email whitelist'],
                    'settings.about_us.view' => ['عرض تبويب محتوى من نحن', 'View About Us settings'],
                    'settings.about_us.edit' => ['تعديل محتوى من نحن', 'Edit About Us settings'],
                    'settings.insurance.view' => ['عرض إعدادات مزود التأمين', 'View insurance settings'],
                    'settings.insurance.edit' => ['تعديل إعدادات مزود التأمين', 'Edit insurance settings'],
                    'settings.insurance.test' => ['اختبار اتصال مزود التأمين', 'Test insurance connection'],
                ],
            ],
            'system' => [
                'ar' => 'صحة النظام والمراقبة والنسخ الاحتياطي',
                'en' => 'System Health, Monitor & Backups',
                'items' => [
                    'system.health.view' => ['عرض صفحة صحة النظام', 'View system health'],
                    'system.status.view' => ['عرض صفحة حالة النظام العامة', 'View system status'],
                    'system.live_monitor.view' => ['عرض المراقبة الحية Live Monitor', 'View live monitor'],
                    'system.cache.manage' => ['تنفيذ أوامر الكاش والتحسين', 'Manage cache & optimize'],
                    'system.logs.view' => ['عرض ملفات السجلات Logs', 'View system logs'],
                    'system.logs.clear' => ['مسح ملفات السجلات', 'Clear system logs'],
                    'system.jobs.retry' => ['إعادة تشغيل المهام الفاشلة', 'Retry failed jobs'],
                    'system.jobs.flush' => ['حذف المهام الفاشلة', 'Flush failed jobs'],
                    'system.backups.create' => ['إنشاء نسخة احتياطية', 'Create backups'],
                    'system.backups.download' => ['تحميل نسخة احتياطية', 'Download backups'],
                    'system.backups.delete' => ['حذف نسخة احتياطية', 'Delete backups'],
                    'system.benchmark.run' => ['تشغيل اختبار الأداء Benchmark', 'Run benchmark'],
                ],
            ],
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $groups = self::definitions();
        $newNames = [];
        $order = 1;

        DB::transaction(function () use ($groups, &$newNames, &$order) {
            foreach ($groups as $groupKey => $groupData) {
                foreach ($groupData['items'] as $name => [$labelAr, $labelEn]) {
                    $newNames[] = $name;
                    Permission::updateOrCreate(
                        ['name' => $name, 'guard_name' => 'web'],
                        [
                            'group_key' => $groupKey,
                            'group_label_ar' => $groupData['ar'],
                            'group_label_en' => $groupData['en'],
                            'label_ar' => $labelAr,
                            'label_en' => $labelEn,
                            'sort_order' => $order++,
                        ]
                    );
                }
            }

            // Ensure core roles exist and assign new permissions
            $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
            $superAdmin->syncPermissions($newNames);

            $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
            // Admin gets all permissions except destructive RBAC/system purge ones by default
            $adminExcluded = [
                'permissions.create',
                'permissions.edit',
                'permissions.delete',
                'roles.delete',
                'system.logs.clear',
                'system.jobs.flush',
                'system.backups.delete',
            ];
            $adminPerms = array_values(array_diff($newNames, $adminExcluded));
            $admin->syncPermissions($adminPerms);

            // Cleanly remove legacy permissions that are no longer in the new catalog
            $oldIds = Permission::where('guard_name', 'web')
                ->whereNotIn('name', $newNames)
                ->pluck('id')
                ->toArray();

            if (!empty($oldIds)) {
                DB::table('role_has_permissions')->whereIn('permission_id', $oldIds)->delete();
                DB::table('model_has_permissions')->whereIn('permission_id', $oldIds)->delete();
                Permission::whereIn('id', $oldIds)->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Granular permissions seeded: ' . count($newNames) . ' permissions across ' . count($groups) . ' groups.');
    }
}
