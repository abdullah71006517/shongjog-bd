<?php
// বাংলা মন্তব্য: বাংলা ইংরেজি ভাষা বদলের কাজ এখানে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Core;

final class I18n {
    // বাংলা: lang এর কাজ এখানে হয়।
    public static function lang(): string {
        Session::start();
        $l = $_SESSION['lang'] ?? ($_COOKIE['lang'] ?? 'en');
        return in_array($l, ['en', 'bn'], true) ? $l : 'en';
    }

    // বাংলা: set এর কাজ এখানে হয়।
    public static function set(string $l): void {
        Session::start();
        $_SESSION['lang'] = in_array($l, ['en', 'bn'], true) ? $l : 'en';
        setcookie('lang', $_SESSION['lang'], ['expires' => time() + 86400 * 180, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }

    // বাংলা: t এর কাজ এখানে হয়।
    public static function t(string $k): string {
        $d = self::dict();
        return $d[self::lang()][$k] ?? $d['en'][$k] ?? $k;
    }

    // বাংলা: dict এর কাজ এখানে হয়।
    private static function dict(): array {
        return [
            'en' => [
                'home' => 'Home',
                'command' => 'Command Center',
                'report' => 'Report incident',
                'track' => 'Track report',
                'needs' => 'Needs and shortages',
                'inventory' => 'Inventory',
                'allocations' => 'Allocations',
                'incidents' => 'Incidents',
                'organizations' => 'Organizations',
                'tasks' => 'Tasks',
                'feedback' => 'Feedback',
                'audit' => 'Audit',
                'admin' => 'Admin',
                'login' => 'Log in',
                'register' => 'Register',
                'logout' => 'Log out',
                'dashboard' => 'Dashboard',
                'public_map' => 'Public map',
                'guidance' => 'Emergency guidance',
                'notifications' => 'Notifications',
                'reports' => 'Reports',
                'credits' => 'Credits',
                'tagline' => 'One crisis. One shared picture. Coordinated assistance.',
                'remaining_gap' => 'Remaining gap',
                'verified_delivered' => 'Verified delivered',
                'incoming' => 'Qualifying incoming',
                'approved_need' => 'Approved need',
                'submit' => 'Submit',
                'save' => 'Save',
                'search' => 'Search',
                'status' => 'Status',
                'area' => 'Area',
                'event' => 'Event',
                'priority' => 'Priority',
                'deadline' => 'Required by',
                'quantity' => 'Quantity',
                'division' => 'Division',
                'district' => 'District',
                'upazila' => 'Upazila',
                'union' => 'Union',
            ],
            'bn' => [
                'home' => 'হোম',
                'command' => 'কমান্ড সেন্টার',
                'report' => 'ঘটনা জানান',
                'track' => 'রিপোর্ট ট্র্যাক করুন',
                'needs' => 'চাহিদা ও ঘাটতি',
                'inventory' => 'মজুদ',
                'allocations' => 'বরাদ্দ',
                'incidents' => 'ঘটনাসমূহ',
                'organizations' => 'সংগঠন',
                'tasks' => 'কাজ',
                'feedback' => 'মতামত',
                'audit' => 'অডিট',
                'admin' => 'অ্যাডমিন',
                'login' => 'লগ ইন',
                'register' => 'নিবন্ধন',
                'logout' => 'লগ আউট',
                'dashboard' => 'ড্যাশবোর্ড',
                'public_map' => 'পাবলিক ম্যাপ',
                'guidance' => 'জরুরি নির্দেশনা',
                'notifications' => 'বিজ্ঞপ্তি',
                'reports' => 'প্রতিবেদন',
                'credits' => 'কৃতজ্ঞতা',
                'tagline' => 'একটি সংকট। একটি যৌথ চিত্র। সমন্বিত সহায়তা।',
                'remaining_gap' => 'অবশিষ্ট ঘাটতি',
                'verified_delivered' => 'যাচাইকৃত সরবরাহ',
                'incoming' => 'আসন্ন সরবরাহ',
                'approved_need' => 'অনুমোদিত চাহিদা',
                'submit' => 'জমা দিন',
                'save' => 'সংরক্ষণ',
                'search' => 'খুঁজুন',
                'status' => 'অবস্থা',
                'area' => 'এলাকা',
                'event' => 'ইভেন্ট',
                'priority' => 'অগ্রাধিকার',
                'deadline' => 'প্রয়োজনীয় তারিখ',
                'quantity' => 'পরিমাণ',
                'division' => 'বিভাগ',
                'district' => 'জেলা',
                'upazila' => 'উপজেলা',
                'union' => 'ইউনিয়ন',
            ],
        ];
    }
}
