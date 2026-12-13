<?php

namespace App\Services\Imports;

use App\Models\IrrigationLift;
use App\Models\Land;
use App\Models\LandType;
use App\Models\LoanProduct;
use App\Models\Mouza;
use App\Models\Season;
use App\Models\Upazila;
use App\Models\Village;
use App\Models\WaterConnectionType;
use App\Support\AreaUnit;
use App\Support\XlsxWriter as X;

/**
 * The Excel template for one import type, ready to fill in by hand:
 *
 *  1. "তথ্য" (first sheet, the one the importer reads): the header row the
 *     importer recognises — required columns in green — then empty rows typed
 *     as Text, so mobile and NID numbers keep their leading zero and never
 *     turn into 1.99E+16; drop-downs where the value must match a list.
 *  2. "নির্দেশনা": the rules, the order to import in, and for each column
 *     what to write, with an example.
 *  3. "তালিকা": the lists behind the drop-downs, read from this society's own
 *     records (villages, mouzas with JL, land types, lifts, seasons, loan
 *     products, water connection types) at download time.
 */
class ImportTemplate
{
    private const DATA = 'তথ্য';

    private const HELP = 'নির্দেশনা';

    private const LISTS = 'তালিকা';

    /** What to write in each column (the example comes from the importer's sample row). */
    private const GUIDE = [
        'farmers' => [
            'name_bn' => 'কৃষকের পুরো নাম, বাংলায়।',
            'name_en' => 'ইংরেজিতে নাম। না জানলে খালি রাখুন।',
            'father_name' => 'পিতার নাম।',
            'mother_name' => 'মাতার নাম।',
            'spouse_name' => 'স্বামী বা স্ত্রীর নাম। না থাকলে খালি।',
            'marital_status' => 'বিবাহিত / অবিবাহিত / তালাক প্রাপ্ত / বিধবা/বিপত্নীক — তালিকা থেকে বাছুন।',
            'gender' => 'পুরুষ / মহিলা / অন্যান্য — তালিকা থেকে বাছুন।',
            'date_of_birth' => 'জন্ম তারিখ, দিন/মাস/বছর (যেমন ১৫/০৬/১৯৭৫)। না জানলে খালি।',
            'nid' => 'জাতীয় পরিচয়পত্র নম্বর: ১০, ১৩ বা ১৭ অঙ্ক। একই NID দুজনের হবে না। না থাকলে খালি।',
            'birth_reg_no' => 'NID না থাকলে ১৭ অঙ্কের জন্ম নিবন্ধন নম্বর। না থাকলে খালি।',
            'mobile' => '১১ অঙ্কের মোবাইল, ০১ দিয়ে শুরু (+৮৮ ও ড্যাশ নিজে বাদ যায়)। না থাকলে খালি।',
            'alt_mobile' => 'আরেকটি মোবাইল নম্বর (ঐচ্ছিক)।',
            'email' => 'ইমেইল ঠিকানা (ঐচ্ছিক)।',
            'upazila' => 'উপজেলার নাম, সফটওয়্যারে যেভাবে লেখা আছে।',
            'union' => 'ইউনিয়নের নাম।',
            'village' => 'গ্রামের নাম — আগে সফটওয়্যারের "এলাকা" পাতায় গ্রামটি থাকতে হবে ("তালিকা" শিট দেখুন)।',
            'mouza_jl' => 'মৌজার JL নম্বর (শুধু নম্বর)। কোন JL কোন মৌজা, "তালিকা" শিটে আছে।',
            'para' => 'পাড়া বা বাড়ির নাম। না থাকলে খালি।',
            'post_office' => 'ডাকঘরের নাম (ঐচ্ছিক)।',
            'post_code' => '৪ অঙ্কের পোস্ট কোড (ঐচ্ছিক)।',
            'occupation' => 'প্রধান পেশা — তালিকা থেকে বাছুন ("কৃষি", "ব্যবসা", "দিনমজুর" লিখলেও চলবে)।',
            'secondary_occupation' => 'অন্য কোনো পেশা থাকলে, নিজের মতো লিখুন (সর্বোচ্চ ৫০ অক্ষর)।',
            'education_level' => 'শিক্ষাগত যোগ্যতা — তালিকা থেকে বাছুন (SSC, HSC, ডিগ্রি লিখলেও চলবে)।',
            'blood_group' => 'রক্তের গ্রুপ: A+, A-, B+, B-, AB+, AB-, O+, O-।',
            'farmer_type' => 'জমির মালিক / মালিক ও নিজ চাষি / বর্গাচাষি / লিজ চাষি / কৃষি শ্রমিক — তালিকা থেকে বাছুন।',
            'member_no' => 'সমিতির সদস্য হলে পুরোনো খাতার সদস্য নং; সদস্য না হলে খালি।',
            'admitted_on' => 'সদস্য নং দিলে সদস্যপদে ভর্তির তারিখ (দিন/মাস/বছর) আবশ্যক।',
            'remarks' => 'যেকোনো মন্তব্য (যেমন পুরোনো খাতার পৃষ্ঠা নম্বর)।',
        ],
        'lands' => [
            'upazila' => 'জমি যে উপজেলায়।',
            'mouza_jl' => 'মৌজার JL নম্বর (শুধু নম্বর)।',
            'survey' => 'জরিপ: RS / BS / SA / CS। খালি রাখলে RS ধরা হবে।',
            'khatian_no' => 'খতিয়ান নম্বর।',
            'dag_no' => 'দাগ নম্বর।',
            'area' => 'জমির পরিমাণ — শুধু সংখ্যা (যেমন ৩৩ বা ১.৫)।',
            'area_unit' => 'পরিমাণের একক: শতক / একর / বিঘা / কাঠা / হেক্টর। খালি রাখলে শতক।',
            'land_type' => 'জমির ধরন — তালিকা থেকে বাছুন।',
            'status' => 'চাষাধীন / পতিত / বিরোধপূর্ণ / নিষ্ক্রিয়। খালি রাখলে চাষাধীন।',
            'owners' => 'মালিকের কৃষক আইডি (বা NID বা সদস্য নং), কোলন দিয়ে অংশ %। একাধিক মালিক হলে সেমিকোলন (;) দিয়ে আলাদা। অংশ না দিলে সমান ভাগ। কৃষক আগে Import হতে হবে।',
            'owned_since' => 'মালিকানা শুরুর তারিখ। খালি রাখলে আজকের তারিখ।',
            'cultivator' => 'যিনি চাষ করেন তাঁর কৃষক আইডি। খালি রাখলে চাষির তথ্য ছাড়া জমি উঠবে।',
            'cultivation_type' => 'নিজ চাষ / বর্গা / লিজ। খালি রাখলে: চাষি মালিক হলে নিজ চাষ, না হলে বর্গা।',
            'cultivation_since' => 'চাষ শুরুর তারিখ। খালি রাখলে মালিকানার তারিখ।',
            'terms' => 'বর্গা/লিজের শর্ত (যেমন: ফসলের অর্ধেক)।',
            'lift' => 'যে লিফট থেকে সেচ পায় — তালিকা থেকে বাছুন। না জানলে খালি।',
        ],
        'savings_opening' => [
            'member_ref' => 'সদস্য নং (বা কৃষক আইডি বা NID)। সদস্য আগে Import হতে হবে।',
            'amount' => 'চালুর দিনের সঞ্চয় স্থিতি (টাকা)। কমা দিলেও চলবে।',
            'date' => 'জেরের তারিখ। খালি রাখলে চালুর তারিখ।',
            'remarks' => 'যেমন পুরোনো খাতার নম্বর ও পৃষ্ঠা।',
        ],
        'share_opening' => [
            'member_ref' => 'সদস্য নং (বা কৃষক আইডি বা NID)।',
            'amount' => 'চালুর দিনের শেয়ার মূলধন (টাকা)।',
            'date' => 'জেরের তারিখ। খালি রাখলে চালুর তারিখ।',
            'remarks' => 'মন্তব্য।',
        ],
        'loan_opening' => [
            'member_ref' => 'ঋণগ্রহীতার সদস্য নং। একজনের একটিই চলমান ঋণ।',
            'product' => 'ঋণের ধরন — তালিকা থেকে বাছুন (সুদের হার ও কিস্তি এখান থেকে আসে)।',
            'amount' => 'যত টাকা ঋণ দেওয়া হয়েছিল।',
            'disbursed_on' => 'ঋণ বিতরণের তারিখ।',
            'first_due_on' => 'প্রথম কিস্তির তারিখ। খালি রাখলে ঋণের ধরন অনুযায়ী।',
            'principal_outstanding' => 'চালুর দিনে বাকি আসল। পুরো শোধ হওয়া ঋণ Import করবেন না।',
            'interest_outstanding' => 'চালুর দিনে বাকি সুদ/লাভ। না জানলে খালি।',
            'legacy_no' => 'পুরোনো খাতার ঋণ নম্বর।',
        ],
        'legacy_irrigation' => [
            'land_code' => 'জমির কোড (L-000001)। না জানলে খালি রেখে উপজেলা + মৌজা JL + দাগ দিন।',
            'upazila' => 'জমির কোড না দিলে উপজেলা।',
            'mouza_jl' => 'জমির কোড না দিলে মৌজার JL।',
            'khatian_no' => 'খতিয়ান নম্বর (ঐচ্ছিক)।',
            'dag_no' => 'জমির কোড না দিলে দাগ নম্বর।',
            'season' => 'মৌসুম — তালিকা থেকে বাছুন। মৌসুমটি আগে সফটওয়্যারে তৈরি থাকতে হবে।',
            'amount' => 'ওই মৌসুমের মোট বিল (টাকা)।',
            'paid' => 'এর মধ্যে যত আদায় হয়েছে। খালি = ০।',
            'invoice_date' => 'বিলের তারিখ।',
            'cultivator' => 'চাষির কৃষক আইডি — জমিতে বর্তমান চাষি না থাকলে আবশ্যক।',
        ],
        'payments' => [
            'legacy_no' => 'পুরোনো রশিদ বইয়ের রশিদ নম্বর। একই নম্বর দুবার চলবে না।',
            'date' => 'রশিদের তারিখ।',
            'invoice_no' => 'যে ইনভয়েসের টাকা (IRR-…)। না জানলে খালি রেখে জমির কোড + মৌসুম দিন।',
            'land_code' => 'জমির কোড (ইনভয়েস নং না দিলে)।',
            'season' => 'মৌসুম (ইনভয়েস নং না দিলে)।',
            'amount' => 'রশিদের টাকা।',
            'method' => 'শুধু নগদ।',
            'payer' => 'যিনি টাকা দিয়েছেন।',
            'remarks' => 'মন্তব্য।',
        ],
        'water_connections' => [
            'name_bn' => 'গ্রাহকের নাম, বাংলায়।',
            'name_en' => 'ইংরেজিতে নাম (ঐচ্ছিক)।',
            'father_name' => 'পিতা বা স্বামীর নাম।',
            'mobile' => '১১ অঙ্কের মোবাইল।',
            'village' => 'গ্রাম — তালিকা থেকে। না মিললে খালি থাকবে, পরে ঠিক করা যাবে।',
            'address' => 'পাড়া/বাড়ি।',
            'type' => 'সংযোগের ধরন — তালিকা থেকে বাছুন।',
            'monthly_fee' => 'এই গ্রাহকের মাসিক ফি ধরনের ফি থেকে আলাদা হলে; না হলে খালি।',
            'connected_on' => 'সংযোগের তারিখ।',
            'farmer_code' => 'গ্রাহক সমিতির কৃষক হলে কৃষক আইডি (ঐচ্ছিক)।',
            'due' => 'চালুর দিনের পুরোনো বকেয়া (টাকা)। না থাকলে খালি।',
        ],
    ];

    /** What has to be in the software (or imported) first. */
    private const BEFORE = [
        'farmers' => 'গ্রাম, ইউনিয়ন ও মৌজা আগে সফটওয়্যারের "এলাকা" পাতায় থাকতে হবে।',
        'lands' => 'আগে কৃষক Import করুন — মালিক ও চাষির ঘরে কৃষক আইডি লাগে (কৃষক তালিকা থেকে Export করে নিন)।',
        'savings_opening' => 'আগে কৃষক Import করুন (সদস্য নং ও ভর্তির তারিখসহ)।',
        'share_opening' => 'আগে কৃষক Import করুন (সদস্য নং ও ভর্তির তারিখসহ)।',
        'loan_opening' => 'আগে কৃষক (সদস্য নংসহ) Import করুন, আর ঋণের ধরনগুলো সেটিংসে তৈরি রাখুন।',
        'legacy_irrigation' => 'আগে জমি Import করুন, আর মৌসুমগুলো সেচ মডিউলে তৈরি রাখুন।',
        'payments' => 'আগে পুরোনো সেচ বকেয়া (ইনভয়েস) Import করুন।',
        'water_connections' => 'সংযোগের ধরন ও তাদের ফি আগে পানি সরবরাহের সেটিংসে ঠিক করুন।',
    ];

    /**
     * @param  array<string, array<int, string>>  $columns  key => aliases (the first is the header)
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $sample
     * @param  array<int, string>  $required
     */
    public function write(string $path, string $type, string $label, bool $money, array $columns, array $headers, array $sample, array $required): void
    {
        $keys = array_keys($columns);
        $lists = $this->lists($type, $keys);

        // ---- the lists sheet: two columns per list (value, and what it is)
        $listRows = [];
        $listCols = [];   // key => column index of the value
        $widths = [];
        $col = 0;
        foreach ($lists as $key => [$title, $items]) {
            $listCols[$key] = $col;
            $listRows[0][$col] = ['v' => $title, 's' => X::HEAD];
            $listRows[0][$col + 1] = ['v' => 'বিবরণ', 's' => X::HEAD];
            foreach (array_values($items) as $i => [$value, $note]) {
                $listRows[$i + 1][$col] = ['v' => (string) $value, 's' => X::TEXT];
                $listRows[$i + 1][$col + 1] = ['v' => (string) $note, 's' => X::TEXT];
            }
            $widths[$col] = 22;
            $widths[$col + 1] = 30;
            $widths[$col + 2] = 3;
            $col += 3;
        }
        $listRows = $this->fill($listRows);

        // ---- the data sheet
        $head = [];
        $dataWidths = [];
        $validations = [];
        foreach ($keys as $i => $key) {
            $isReq = in_array($key, $required, true);
            $head[] = ['v' => $headers[$i], 's' => $isReq ? X::HEAD_REQ : X::HEAD];
            $dataWidths[] = in_array($key, ['owners', 'name_bn', 'name_en', 'father_name', 'mother_name', 'spouse_name', 'farmer_type', 'remarks', 'terms', 'address', 'product', 'season'], true) ? 26 : 16;
            if (isset($listCols[$key])) {
                $count = count($lists[$key][1]);
                $validations[] = [$i, X::range(self::LISTS, $listCols[$key], 2, $count + 1)];
            }
        }

        // ---- the instructions sheet
        $help = [
            [['v' => "{$label} — Import-এর Excel ফাইল", 's' => X::TITLE]],
            [['v' => 'এই ফাইলটি পূরণ করে সফটওয়্যারের Import পাতায় আপলোড করুন।', 's' => X::NOTE]],
            [],
            [['v' => 'যেভাবে পূরণ করবেন', 's' => X::BOLD]],
        ];
        $rules = [
            'প্রথম শিট "'.self::DATA.'"-এ লিখুন — প্রতি সারিতে একটি রেকর্ড। প্রথম সারির শিরোনাম বদলাবেন না, শিটের ক্রমও বদলাবেন না (শুধু প্রথম শিট পড়া হয়)।',
            'সবুজ শিরোনামের ঘর আবশ্যক। ধূসর শিরোনামের ঘর না জানলে খালি রাখুন।',
            'তারিখ লিখুন দিন/মাস/বছর — যেমন ১৫/০১/২০২৬। বাংলা বা ইংরেজি অঙ্ক দুটোই চলবে।',
            'সব ঘর "লেখা (Text)" ফরম্যাটে রাখা — মোবাইল ও NID-এর শুরুর ০ মুছবে না। অন্য ফাইল থেকে কপি করলে Ctrl+Shift+V (শুধু মান) দিয়ে পেস্ট করুন।',
            '▼ চিহ্নের ঘরে তালিকা থেকে বাছুন; পুরো তালিকা "'.self::LISTS.'" শিটে।',
            'শেষে "Excel Workbook (.xlsx)" হিসেবে সেভ করুন। একবারে সর্বোচ্চ ৫,০০০ সারি।',
            'আপলোডের পর সফটওয়্যার প্রতিটি সারি যাচাই করে ভুলের তালিকা দেখায় — কিছুই সংরক্ষণ হয় না যতক্ষণ না আপনি নিশ্চিত করেন।',
        ];
        if ($money) {
            $rules[] = 'এগুলো টাকার হিসাব: Import-এর পর প্রারম্ভিক জের হিসেবে খাতায় যায়। ভুল হলে অন্য একজন অ্যাডমিনের অনুমোদনে পুরো ব্যাচ ফেরত নেওয়া যায় (পরে লেনদেন না হয়ে থাকলে)।';
        }
        $rules[] = 'আগে যা লাগবে: '.self::BEFORE[$type];
        foreach ($rules as $n => $rule) {
            $help[] = [['v' => \App\Support\Bn::toBnDigits((string) ($n + 1)).'।', 's' => X::WRAP], ['v' => $rule, 's' => X::WRAP]];
        }
        $help[] = [];
        $help[] = [['v' => 'কলামগুলো', 's' => X::BOLD]];
        $help[] = [
            ['v' => 'ক্রম', 's' => X::HEAD], ['v' => 'কলাম', 's' => X::HEAD], ['v' => 'আবশ্যক?', 's' => X::HEAD],
            ['v' => 'কী লিখবেন', 's' => X::HEAD], ['v' => 'উদাহরণ', 's' => X::HEAD],
        ];
        foreach ($keys as $i => $key) {
            $help[] = [
                ['v' => X::col($i), 's' => X::CELL],
                ['v' => $headers[$i], 's' => X::CELL],
                ['v' => in_array($key, $required, true) ? 'হ্যাঁ' : 'না', 's' => X::CELL],
                ['v' => self::GUIDE[$type][$key] ?? '', 's' => X::CELL],
                // an example from this society's own list where there is one (its upazila, a real JL, a real lift)
                ['v' => (string) (isset($lists[$key]) ? $lists[$key][1][0][0] : ($sample[$i] ?? '')), 's' => X::CELL],
            ];
        }

        $sheets = [
            ['name' => self::DATA, 'rows' => [$head], 'widths' => $dataWidths, 'text_cols' => count($keys), 'freeze' => true,
                'lists' => $validations, 'blank_rows' => 500, 'tall_head' => true],
            ['name' => self::HELP, 'rows' => $help, 'widths' => [8, 24, 10, 70, 28]],
        ];
        if ($lists) {
            $sheets[] = ['name' => self::LISTS, 'rows' => $listRows, 'widths' => $widths, 'freeze' => true];
        }
        X::write($path, $sheets);
    }

    /** Rows keyed by column → dense rows. */
    private function fill(array $rows): array
    {
        $out = [];
        $max = 0;
        foreach ($rows as $r) {
            $max = max($max, $r ? max(array_keys($r)) : 0);
        }
        ksort($rows);
        foreach ($rows as $r) {
            $out[] = array_map(fn ($c) => $r[$c] ?? null, range(0, $max));
        }

        return $out;
    }

    /**
     * The lists for this type's columns: key => [title, [[value, note], ...]].
     * A list with nothing in it is left out (the column then has no drop-down).
     */
    private function lists(string $type, array $keys): array
    {
        $want = array_flip($keys);
        $out = [];
        $add = function (string $key, string $title, iterable $items) use (&$out, $want) {
            $items = collect($items)->values()->all();
            if (isset($want[$key]) && $items) {
                $out[$key] = [$title, $items];
            }
        };

        $villages = fn () => Village::with('union.upazila')->orderBy('name_bn')->get();
        if ($type === 'farmers' || $type === 'water_connections') {
            $vs = $villages();
            $add('village', 'গ্রাম', $vs->map(fn ($v) => [$v->name_bn, trim(($v->union?->name_bn ?? '').', '.($v->union?->upazila?->name_bn ?? ''), ', ')]));
            if ($type === 'farmers') {
                $add('gender', 'লিঙ্গ', [['পুরুষ', ''], ['মহিলা', ''], ['অন্যান্য', '']]);
                foreach (\App\Services\ImportService::FARMER_OPTIONS as $key => [$list, $title]) {
                    $add($key, $title, collect(config("erp.farmer.$list"))->map(fn ($label) => [$label, '']));
                }
                $unions = $vs->pluck('union')->filter()->unique('id')->sortBy('name_bn');
                $add('union', 'ইউনিয়ন', $unions->map(fn ($u) => [$u->name_bn, $u->upazila?->name_bn ?? '']));
            }
        }
        if (in_array($type, ['farmers', 'lands', 'legacy_irrigation'], true)) {
            $mouzas = Mouza::with('upazila')->orderBy('upazila_id')->orderBy('jl_no')->get();
            $upazilaIds = $mouzas->pluck('upazila_id')
                ->merge($type === 'farmers' ? Village::with('union')->get()->pluck('union.upazila_id') : [])
                ->filter()->unique();
            $add('upazila', 'উপজেলা', Upazila::with('district')->whereIn('id', $upazilaIds)->orderBy('name_bn')->get()
                ->map(fn ($u) => [$u->name_bn, $u->district?->name_bn ?? '']));
            $add('mouza_jl', 'মৌজা JL', $mouzas->map(fn ($m) => [(string) $m->jl_no, trim($m->name_bn.', '.($m->upazila?->name_bn ?? ''), ', ')]));
        }
        if ($type === 'lands') {
            $add('survey', 'জরিপ', collect(Land::SURVEYS)->except('other')->map(fn ($label, $code) => [$code, $label])->values());
            $add('area_unit', 'একক', collect(AreaUnit::LABELS)->map(fn ($l) => [$l, '']));
            $add('land_type', 'জমির ধরন', LandType::where('is_active', true)->orderBy('sort_order')->get()->map(fn ($t) => [$t->name_bn, '']));
            $add('status', 'অবস্থা', collect(Land::STATUSES)->map(fn ($l) => [$l, '']));
            $add('cultivation_type', 'চাষের ধরন', [['নিজ চাষ', 'মালিক নিজে চাষ করেন'], ['বর্গা', 'অন্য কেউ ভাগে চাষ করেন'], ['লিজ', 'টাকায় ইজারা']]);
            $add('lift', 'লিফট', IrrigationLift::where('is_active', true)->orderBy('sort_order')->get()->map(fn ($l) => [$l->name_bn, $l->code ?? '']));
        }
        if ($type === 'loan_opening') {
            $add('product', 'ঋণের ধরন', LoanProduct::where('is_active', true)->orderBy('name_bn')->get()->map(fn ($p) => [$p->name_bn, $p->code ?? '']));
        }
        if (in_array($type, ['legacy_irrigation', 'payments'], true)) {
            $add('season', 'মৌসুম', Season::orderByDesc('start_date')->get()->unique('name_bn')->map(fn ($s) => [$s->name_bn, $s->start_date ? \App\Support\Bn::toBnDigits($s->start_date->format('Y')) : '']));
        }
        if ($type === 'payments') {
            $add('method', 'মাধ্যম', [['নগদ', '']]);
        }
        if ($type === 'water_connections') {
            $add('type', 'সংযোগের ধরন', WaterConnectionType::where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn ($t) => [$t->name_bn, 'মাসিক ফি '.\App\Support\Bn::toBnDigits(number_format((float) $t->monthly_fee))]));
        }

        // keep the drop-downs in the order of the data columns
        return collect($keys)->filter(fn ($k) => isset($out[$k]))->mapWithKeys(fn ($k) => [$k => $out[$k]])->all();
    }
}
