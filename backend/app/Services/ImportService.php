<?php

namespace App\Services;

use App\Models\Farmer;
use App\Models\ImportBatch;
use App\Models\Land;
use App\Models\IrrigationLift;
use App\Models\LandType;
use App\Models\Member;
use App\Models\Mouza;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use App\Models\Village;
use App\Services\Imports\FinanceImporter;
use App\Services\Imports\ImportTemplate;
use App\Services\Imports\WaterImporter;
use App\Support\AreaUnit;
use App\Support\Bn;
use App\Support\ImportValue;
use App\Support\Spreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Data migration wizard. A CSV/xlsx upload is stored under an upload token;
 * the user maps its columns to fields (auto-guessed from the header); the
 * mapped rows are validated into a preview token; commit re-validates
 * against the current database and imports the valid rows under one
 * ImportBatch, so the audit page and a later rollback can find them.
 */
class ImportService
{
    /** type => [label, permission needed besides import.create, money type?] */
    public const TYPES = [
        'farmers' => ['কৃষক', 'farmer.create', false],
        'lands' => ['জমি', 'land.create', false],
        'savings_opening' => ['সঞ্চয় প্রারম্ভিক জের', 'savings.create', true],
        'share_opening' => ['শেয়ার প্রারম্ভিক জের', 'share.create', true],
        'loan_opening' => ['চলমান ঋণ', 'loan.create', true],
        'legacy_irrigation' => ['পুরনো সেচ বকেয়া', 'irrigation.create', true],
        'payments' => ['পুরনো রশিদ', 'payment.create', true],
        'water_connections' => ['পানির সংযোগ ও পুরনো বকেয়া', 'water.create', true],
    ];

    public const COLUMNS = [
        'farmers' => [
            'name_bn' => ['নাম', 'name', 'কৃষকের নাম'], 'name_en' => ['ইংরেজি নাম', 'english name'], 'father_name' => ['পিতার নাম', 'father', 'পিতা', 'পিতা/স্বামী'],
            'mother_name' => ['মাতার নাম', 'mother', 'মাতা'], 'spouse_name' => ['স্বামী/স্ত্রীর নাম', 'স্বামী/স্ত্রী', 'spouse'],
            'marital_status' => ['বৈবাহিক অবস্থা', 'marital status'], 'gender' => ['লিঙ্গ', 'sex', 'gender'],
            'date_of_birth' => ['জন্ম তারিখ', 'জন্মতারিখ', 'date of birth', 'dob'],
            'nid' => ['nid', 'এনআইডি', 'জাতীয় পরিচয়পত্র', 'এনআইডি নং', 'nid no'], 'birth_reg_no' => ['জন্ম নিবন্ধন নং', 'জন্ম নিবন্ধন', 'birth reg no'],
            'mobile' => ['মোবাইল', 'phone', 'mobile', 'মোবাইল নং'], 'alt_mobile' => ['বিকল্প মোবাইল', 'alt mobile'], 'email' => ['ইমেইল', 'email'],
            'upazila' => ['উপজেলা', 'upazila'], 'union' => ['ইউনিয়ন', 'union'], 'village' => ['গ্রাম', 'village'],
            'mouza_jl' => ['মৌজা jl', 'jl', 'জেএল'], 'para' => ['পাড়া', 'বাড়ি', 'পাড়া/বাড়ি'],
            'post_office' => ['ডাকঘর', 'post office'], 'post_code' => ['পোস্ট কোড', 'post code'],
            'occupation' => ['পেশা', 'occupation'], 'secondary_occupation' => ['দ্বিতীয় পেশা', 'secondary occupation'],
            'education_level' => ['শিক্ষাগত যোগ্যতা', 'শিক্ষা', 'education'], 'blood_group' => ['রক্তের গ্রুপ', 'blood group'],
            'farmer_type' => ['কৃষকের ধরন', 'farmer type'],
            'member_no' => ['সদস্য নং', 'member no'], 'admitted_on' => ['ভর্তির তারিখ', 'admission date'],
            'remarks' => ['মন্তব্য', 'remarks'],
        ],
        'lands' => [
            'upazila' => ['উপজেলা'], 'mouza_jl' => ['মৌজা jl', 'jl', 'জেএল'], 'survey' => ['জরিপ'], 'khatian_no' => ['খতিয়ান', 'khatian'],
            'dag_no' => ['দাগ', 'dag'], 'area' => ['পরিমাণ', 'area'], 'area_unit' => ['একক', 'unit'], 'land_type' => ['জমির ধরন', 'type'],
            'status' => ['অবস্থা'], 'owners' => ['মালিক', 'owner'], 'owned_since' => ['মালিকানার তারিখ'],
            'cultivator' => ['চাষি', 'cultivator'], 'cultivation_type' => ['চাষের ধরন'], 'cultivation_since' => ['চাষ শুরুর তারিখ'],
            'terms' => ['শর্ত', 'বর্গার শর্ত'], 'lift' => ['লিফট', 'lift'],
        ],
        'savings_opening' => [
            'member_ref' => ['সদস্য নং', 'member no', 'সদস্য', 'nid', 'farmer id'], 'amount' => ['জের', 'টাকা', 'balance', 'amount', 'স্থিতি'],
            'date' => ['তারিখ', 'date'], 'remarks' => ['মন্তব্য', 'remarks'],
        ],
        'share_opening' => [
            'member_ref' => ['সদস্য নং', 'member no', 'সদস্য', 'nid', 'farmer id'], 'amount' => ['শেয়ার মূলধন', 'জের', 'টাকা', 'amount'],
            'date' => ['তারিখ', 'date'], 'remarks' => ['মন্তব্য', 'remarks'],
        ],
        'loan_opening' => [
            'member_ref' => ['সদস্য নং', 'member no', 'সদস্য', 'nid'], 'product' => ['ঋণের ধরন', 'product', 'ঋণ পণ্য'],
            'amount' => ['মূল ঋণ', 'ঋণের পরিমাণ', 'loan amount'], 'disbursed_on' => ['বিতরণের তারিখ', 'disbursed on'],
            'first_due_on' => ['প্রথম কিস্তির তারিখ', 'first due'], 'principal_outstanding' => ['বকেয়া আসল', 'outstanding principal'],
            'interest_outstanding' => ['বকেয়া সুদ', 'outstanding interest'], 'legacy_no' => ['পুরনো ঋণ নং', 'old loan no'],
        ],
        'legacy_irrigation' => [
            'land_code' => ['জমির কোড', 'land code'], 'upazila' => ['উপজেলা'], 'mouza_jl' => ['মৌজা jl', 'jl', 'জেএল'],
            'khatian_no' => ['খতিয়ান', 'khatian'], 'dag_no' => ['দাগ', 'dag'], 'season' => ['মৌসুম', 'season'],
            'amount' => ['বিলের টাকা', 'বিল', 'amount'], 'paid' => ['আদায়', 'আদায়কৃত', 'paid'],
            'invoice_date' => ['বিলের তারিখ', 'তারিখ', 'date'], 'cultivator' => ['চাষি', 'cultivator'],
        ],
        'payments' => [
            'legacy_no' => ['পুরনো রশিদ নং', 'রশিদ নং', 'receipt no'], 'date' => ['তারিখ', 'date'],
            'invoice_no' => ['ইনভয়েস নং', 'invoice no'], 'land_code' => ['জমির কোড', 'land code'], 'season' => ['মৌসুম', 'season'],
            'amount' => ['টাকা', 'পরিমাণ', 'amount'], 'method' => ['মাধ্যম', 'method'], 'payer' => ['প্রদানকারী', 'payer'],
            'remarks' => ['মন্তব্য', 'remarks'],
        ],
        'water_connections' => [
            'name_bn' => ['গ্রাহকের নাম', 'নাম', 'name'], 'name_en' => ['ইংরেজি নাম', 'english name'], 'father_name' => ['পিতা/স্বামী', 'পিতার নাম', 'father'],
            'mobile' => ['মোবাইল', 'phone'], 'village' => ['গ্রাম', 'village'], 'address' => ['পাড়া/বাড়ি', 'পাড়া', 'ঠিকানা', 'address'],
            'type' => ['সংযোগের ধরন', 'ধরন', 'type'], 'monthly_fee' => ['আলাদা মাসিক ফি', 'মাসিক ফি', 'fee'],
            'connected_on' => ['সংযোগের তারিখ', 'তারিখ', 'connected on'], 'farmer_code' => ['কৃষক আইডি', 'farmer id'],
            'due' => ['পুরনো বকেয়া', 'বকেয়া', 'due'],
        ],
    ];

    public const REQUIRED = [
        'farmers' => ['name_bn', 'father_name', 'gender', 'upazila', 'union', 'village', 'mouza_jl'],
        'lands' => ['upazila', 'mouza_jl', 'khatian_no', 'dag_no', 'area', 'land_type', 'owners'],
        'savings_opening' => ['member_ref', 'amount'],
        'share_opening' => ['member_ref', 'amount'],
        'loan_opening' => ['member_ref', 'product', 'amount', 'disbursed_on', 'principal_outstanding'],
        'legacy_irrigation' => ['season', 'amount'],
        'payments' => ['legacy_no', 'date', 'amount'],
        'water_connections' => ['name_bn', 'type', 'connected_on'],
    ];

    private const SAMPLE = [
        // keyed by column, so a new column can't shift the rest
        'farmers' => [
            'name_bn' => 'আব্দুল করিম', 'name_en' => 'Abdul Karim', 'father_name' => 'রহিম উদ্দিন', 'mother_name' => 'রহিমা খাতুন',
            'spouse_name' => 'ফাতেমা বেগম', 'marital_status' => 'বিবাহিত', 'gender' => 'পুরুষ', 'date_of_birth' => '15/06/1975',
            'nid' => '1985123456', 'birth_reg_no' => '', 'mobile' => '01711223344', 'alt_mobile' => '', 'email' => '',
            'upazila' => 'সাভার', 'union' => 'আশুলিয়া', 'village' => 'পলাশবাড়ী', 'mouza_jl' => '12', 'para' => 'উত্তর পাড়া',
            'post_office' => 'আশুলিয়া', 'post_code' => '1341', 'occupation' => 'কৃষক', 'secondary_occupation' => 'মৎস্য চাষ',
            'education_level' => 'প্রাথমিক', 'blood_group' => 'B+', 'farmer_type' => 'মালিক ও নিজ চাষি',
            'member_no' => '96', 'admitted_on' => '01/01/2010', 'remarks' => '',
        ],
        'lands' => ['সাভার', '12', 'RS', '145', '1023', '33', 'শতক', 'মাঝারি উঁচু জমি', 'চাষাধীন',
            'F-000001:50; F-000002:50', '01/01/2015', 'F-000003', 'বর্গা', '01/01/2024', 'ফসলের অর্ধেক', '২য় লিফট'],
        'savings_opening' => ['96', '12,500', '', 'খাতা নং ৩, পৃষ্ঠা ১২'],
        'share_opening' => ['96', '5000', '', ''],
        'loan_opening' => ['96', 'কৃষি ঋণ', '50000', '15/01/2026', '', '30000', '', 'পুরনো-১২'],
        'legacy_irrigation' => ['L-000001', '', '', '', '', 'বোরো ২০২৫', '3300', '1000', '15/03/2025', ''],
        'payments' => ['১২৩৪', '20/04/2025', 'IRR-000010', '', '', '1500', 'নগদ', 'আব্দুল করিম', ''],
        'water_connections' => ['রহিম উদ্দিন', 'Rahim Uddin', 'করিম উদ্দিন', '01711223344', 'পলাশবাড়ী', 'উত্তর পাড়া', 'আবাসিক', '', '01/03/2022', '', '600'],
    ];

    /** Farmer columns whose value must come from a config list: key => [erp.farmer.* list, label]. */
    public const FARMER_OPTIONS = [
        'marital_status' => ['marital_statuses', 'বৈবাহিক অবস্থা'],
        'occupation' => ['occupations', 'পেশা'],
        'education_level' => ['education_levels', 'শিক্ষাগত যোগ্যতা'],
        'blood_group' => ['blood_groups', 'রক্তের গ্রুপ'],
        'farmer_type' => ['farmer_types', 'কৃষকের ধরন'],
    ];

    /** Other ways old registers write the same value (matched after the label and the key). */
    private const OPTION_ALIASES = [
        'occupations' => [
            'farmer' => ['কৃষি', 'কৃষিকাজ', 'কৃষি কাজ', 'চাষী', 'চাষি', 'গৃহস্থ'],
            'business' => ['ব্যবসা', 'ব্যাবসা', 'ব্যবসায়', 'ব্যাবসায়ী'],
            'service' => ['চাকরি', 'চাকুরী', 'চাকুরি', 'চাকুরীজীবী', 'চাকরিজীবি', 'job'],
            'labour' => ['দিনমজুর', 'মজুর', 'শ্রমজীবী', 'labor', 'day labourer'],
            'housewife' => ['গৃহিনী', 'গৃহকর্ম', 'house wife'],
        ],
        'education_levels' => [
            'none' => ['নাই', 'নেই', 'অশিক্ষিত', 'স্বাক্ষর জ্ঞান', 'illiterate'],
            'primary' => ['পঞ্চম', '৫ম', 'psc'],
            'secondary' => ['এসএসসি', 'ssc', 'দাখিল', 'অষ্টম', '৮ম', 'jsc', 'এসএসসি পাশ'],
            'higher_secondary' => ['এইচএসসি', 'hsc', 'আলিম'],
            'graduate' => ['বিএ', 'ba', 'bsc', 'বিএসসি', 'ডিগ্রী', 'ডিগ্রি', 'অনার্স', 'ফাজিল', 'honours'],
            'postgraduate' => ['এমএ', 'ma', 'msc', 'মাস্টার্স', 'কামিল', 'masters'],
        ],
        'marital_statuses' => [
            'divorced' => ['তালাকপ্রাপ্ত', 'তালাক'],
            'unmarried' => ['অবিবাহিতা'],
            'widowed' => ['বিধবা', 'বিপত্নীক'],
        ],
        'farmer_types' => [
            'tenant' => ['লিজ চাষি', 'ইজারা চাষি', 'লিজ'],
            'sharecropper' => ['বর্গা', 'বর্গা চাষি', 'বর্গাচাষী'],
            'owner_cultivator' => ['মালিক ও চাষি', 'নিজ চাষি'],
        ],
    ];

    /** How long an unfinished upload/preview is kept. */
    private const TTL_HOURS = 24;

    public function __construct(
        private LandService $lands,
        private MembershipService $membership,
        private FarmerDuplicateService $duplicates,
        private FinanceImporter $finance,
        private WaterImporter $water,
    ) {}

    public static function isMoney(string $type): bool
    {
        return self::TYPES[$type][2] ?? false;
    }

    public function canImport(User $user, string $type): bool
    {
        return $user->can('import.create') && $user->can(self::TYPES[$type][1]);
    }

    /** Field list for the mapping step. */
    public function columns(string $type): array
    {
        return collect(self::COLUMNS[$type])->map(fn ($aliases, $key) => [
            'key' => $key, 'label' => $key === 'mouza_jl' ? __('মৌজা JL') : __($aliases[0]),
            'required' => in_array($key, self::REQUIRED[$type], true),
        ])->values()->all();
    }

    /** Template: header row (Bangla labels) + one sample row. */
    public function templateRows(string $type): array
    {
        $headers = array_map(fn ($aliases) => $aliases[0], self::COLUMNS[$type]);
        if (isset($headers['mouza_jl'])) {
            $headers['mouza_jl'] = 'মৌজা JL';
        }

        $sample = self::SAMPLE[$type];
        if (! array_is_list($sample)) {
            $sample = array_map(fn ($key) => $sample[$key] ?? '', array_keys(self::COLUMNS[$type]));
        }

        return [array_values($headers), $sample];
    }

    /** The Excel template (instructions and this society's lists inside), written to a temp file. */
    public function templateWorkbook(string $type): string
    {
        [$headers, $sample] = $this->templateRows($type);
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new ImportTemplate)->write($path, $type, __(self::TYPES[$type][0]), self::isMoney($type), self::COLUMNS[$type], $headers, $sample, self::REQUIRED[$type]);

        return $path;
    }

    /** Step 1: read the file, keep the raw cells, and guess the column mapping. */
    public function upload(string $type, UploadedFile $file, User $user): array
    {
        $this->prune();
        $raw = Spreadsheet::read($file->getRealPath(), $file->getClientOriginalExtension());
        $headerLine = array_key_first($raw);
        $header = $raw[$headerLine];
        unset($raw[$headerLine]);
        if (! $raw) {
            throw ValidationException::withMessages(['file' => __('শিরোনাম ছাড়া কোনো সারি নেই।')]);
        }
        $token = Str::uuid()->toString();
        Storage::disk('local')->put("imports/upload-{$token}.json", json_encode([
            'type' => $type, 'user_id' => $user->id, 'filename' => $file->getClientOriginalName(), 'header' => $header, 'rows' => $raw,
        ], JSON_UNESCAPED_UNICODE));

        $guess = [];
        foreach ($this->mapHeader($type, $header) as $index => $key) {
            $guess[$key] ??= $index;
        }

        return [
            'upload_token' => $token,
            'filename' => $file->getClientOriginalName(),
            'total' => count($raw),
            'headers' => array_map(fn ($h, $i) => ['index' => $i, 'label' => $h !== '' ? $h : __('কলাম :n', ['n' => $i + 1])], $header, array_keys($header)),
            'sample' => array_map(fn ($cells) => array_values($cells), array_slice(array_values($raw), 0, 5)),
            'columns' => $this->columns($type),
            'mapping' => (object) $guess,
        ];
    }

    /** Step 2: apply the chosen mapping (field => column index) and validate. */
    public function validateMapped(string $uploadToken, array $mapping, User $user): array
    {
        $stored = $this->stored("imports/upload-{$uploadToken}.json", $user);
        $type = $stored['type'];
        $mapping = array_filter($mapping, fn ($i, $k) => $i !== null && $i !== '' && isset(self::COLUMNS[$type][$k]), ARRAY_FILTER_USE_BOTH);
        $missing = array_diff(self::REQUIRED[$type], array_keys($mapping));
        if ($missing) {
            throw ValidationException::withMessages(['mapping' => __('প্রয়োজনীয় কলাম মেলানো হয়নি: ').implode(', ', array_map(fn ($k) => __(self::COLUMNS[$type][$k][0]), $missing))]);
        }
        $rows = [];
        foreach ($stored['rows'] as $line => $cells) {
            $rows[(int) $line] = array_map(fn ($i) => trim((string) ($cells[(int) $i] ?? '')), $mapping);
        }
        $headers = [];
        foreach ($mapping as $key => $i) {
            $headers[$key] = $stored['header'][(int) $i] ?? '';
        }

        return $this->previewRows($type, $rows, $stored['filename'], $headers, $user);
    }

    /** One-shot upload with the automatic mapping (kept for the farmer/land pages). */
    public function preview(string $type, UploadedFile $file, User $user): array
    {
        $up = $this->upload($type, $file, $user);
        $mapping = (array) $up['mapping'];
        $missing = array_diff(self::REQUIRED[$type], array_keys($mapping));
        if ($missing) {
            $labels = array_map(fn ($k) => self::COLUMNS[$type][$k][0], $missing);
            throw ValidationException::withMessages(['file' => __('প্রয়োজনীয় কলাম পাওয়া যায়নি: ').implode(', ', $labels).__('। Template ডাউনলোড করে ব্যবহার করুন।')]);
        }

        return $this->validateMapped($up['upload_token'], $mapping, $user);
    }

    private function previewRows(string $type, array $rows, string $filename, array $mapping, User $user): array
    {
        [$valid, $errors, $warnings] = $this->validateRows($type, $rows, $user);

        $token = Str::uuid()->toString();
        Storage::disk('local')->put("imports/{$token}.json", json_encode([
            'type' => $type, 'user_id' => $user->id, 'filename' => $filename, 'rows' => $rows, 'mapping' => $mapping,
        ], JSON_UNESCAPED_UNICODE));

        return [
            'token' => $token,
            'type' => $type,
            'total' => count($rows),
            'valid' => count($valid),
            'amount' => round(array_sum(array_map(fn ($r) => (float) ($r['principal_outstanding'] ?? $r['due'] ?? $r['amount'] ?? 0), $valid)), 2),
            'errors' => $errors,
            'warnings' => $warnings,
            'sample' => array_slice(array_values($valid), 0, 20),
        ];
    }

    private function stored(string $path, User $user): array
    {
        if (! Storage::disk('local')->exists($path)) {
            throw ValidationException::withMessages(['token' => __('প্রিভিউ পাওয়া যায়নি বা মেয়াদ শেষ। আবার আপলোড করুন।')]);
        }
        $stored = json_decode(Storage::disk('local')->get($path), true);
        if ($stored['user_id'] !== $user->id) {
            abort(403);
        }
        abort_unless($this->canImport($user, $stored['type']), 403);

        return $stored;
    }

    /** Uploads and previews nobody finished. */
    private function prune(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files('imports') as $f) {
            if ($disk->lastModified($f) < now()->subHours(self::TTL_HOURS)->getTimestamp()) {
                $disk->delete($f);
            }
        }
    }

    public function commit(string $token, bool $allowSimilar, User $user): ImportBatch
    {
        $path = "imports/{$token}.json";
        $stored = $this->stored($path, $user);
        $type = $stored['type'];
        [$valid, $errors, $warnings] = $this->validateRows($type, $stored['rows'], $user);
        // Duplicate-suspect warnings only exist for farmers and lands; money warnings are informational.
        if (! $allowSimilar && ! self::isMoney($type)) {
            $warnedLines = array_column($warnings, 'line');
            foreach ($valid as $line => $row) {
                if (in_array($line, $warnedLines, true)) {
                    unset($valid[$line]);
                    $errors[] = ['line' => $line, 'messages' => [__('সতর্কতার কারণে বাদ (সম্ভাব্য ডুপ্লিকেট)')]];
                }
            }
        }

        $batch = DB::transaction(function () use ($type, $stored, $valid, $errors, $user) {
            $batch = ImportBatch::create([
                'type' => $type, 'filename' => $stored['filename'], 'total_rows' => count($stored['rows']),
                'mapping' => $stored['mapping'] ?? null, 'created_by' => $user->id,
            ]);
            $imported = 0;
            $amount = 0.0;
            foreach ($valid as $line => $row) {
                try {
                    $amount += (float) DB::transaction(fn () => match ($type) {
                        'farmers' => $this->importFarmer($row, $batch, $user),
                        'lands' => $this->importLand($row, $batch, $user),
                        'water_connections' => $this->water->import($row, $batch),
                        default => $this->finance->import($type, $row, $batch),
                    });
                    $imported++;
                } catch (ValidationException $e) {
                    $errors[] = ['line' => $line, 'messages' => collect($e->errors())->flatten()->all()];
                } catch (Throwable $e) {
                    report($e);
                    $errors[] = ['line' => $line, 'messages' => [__('সংরক্ষণে ত্রুটি: ').Str::limit($e->getMessage(), 150)]];
                }
            }
            usort($errors, fn ($a, $b) => $a['line'] <=> $b['line']);
            $batch->update(['imported_rows' => $imported, 'skipped_rows' => count($stored['rows']) - $imported, 'errors' => $errors, 'total_amount' => round($amount, 2)]);

            return $batch;
        });

        Storage::disk('local')->delete($path);
        AuditLogger::log('import', 'import', $batch, null, ['type' => $type, 'imported' => $batch->imported_rows, 'skipped' => $batch->skipped_rows, 'amount' => (float) $batch->total_amount]);

        return $batch;
    }

    // ---------------------------------------------------------------- mapping

    private function mapHeader(string $type, array $header): array
    {
        $norm = fn ($s) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $s)));
        $map = [];
        foreach ($header as $i => $h) {
            $h = $norm($h);
            foreach (self::COLUMNS[$type] as $key => $aliases) {
                if ($h === $key || in_array($h, array_map($norm, $aliases), true)) {
                    $map[$i] = $key;
                }
            }
        }

        return $map;
    }

    // ------------------------------------------------------------- validation

    /** @return array{0: array<int,array>, 1: array, 2: array} [valid rows, errors, warnings] */
    private function validateRows(string $type, array $rows, User $user): array
    {
        $valid = $errors = $warnings = [];
        $seen = [];
        foreach ($rows as $line => $row) {
            [$resolved, $errs, $warns] = match ($type) {
                'farmers' => $this->validateFarmer($row, $user, $seen, $line),
                'lands' => $this->validateLand($row, $seen, $line),
                'water_connections' => $this->water->validate($row, $seen, $line),
                default => $this->finance->validate($type, $row, $seen, $line),
            };
            if ($errs) {
                $errors[] = ['line' => $line, 'messages' => $errs];
            } else {
                $valid[$line] = $resolved;
            }
            if ($warns) {
                $warnings[] = ['line' => $line, 'messages' => $warns];
            }
        }

        return [$valid, $errors, $warnings];
    }

    private function validateFarmer(array $r, User $user, array &$seen, int $line): array
    {
        $e = $w = [];
        foreach (self::REQUIRED['farmers'] as $k) {
            if (($r[$k] ?? '') === '') {
                $e[] = self::COLUMNS['farmers'][$k][0].__(' খালি');
            }
        }
        $gender = $this->gender($r['gender'] ?? '');
        if (($r['gender'] ?? '') !== '' && ! $gender) {
            $e[] = __('লিঙ্গ বোঝা যায়নি (পুরুষ/মহিলা/অন্যান্য)');
        }
        $nid = Bn::toEnDigits($r['nid'] ?? '') ?: null;
        if ($nid && ! preg_match('/^(\d{10}|\d{13}|\d{17})$/', $nid)) {
            $e[] = __('NID ১০/১৩/১৭ অঙ্কের নয়');
        }
        $mobile = $this->mobile($r['mobile'] ?? '');
        if ($mobile && ! preg_match('/^01[3-9]\d{8}$/', $mobile)) {
            $e[] = __('মোবাইল নম্বর সঠিক নয়');
        }
        $altMobile = $this->mobile($r['alt_mobile'] ?? '');
        if ($altMobile && ! preg_match('/^01[3-9]\d{8}$/', $altMobile)) {
            $e[] = __('বিকল্প মোবাইল নম্বর সঠিক নয়');
        }
        $birthReg = preg_replace('/\D/', '', Bn::toEnDigits($r['birth_reg_no'] ?? '') ?? '') ?: null;
        if ($birthReg && strlen($birthReg) !== 17) {
            $e[] = __('জন্ম নিবন্ধন নম্বর ১৭ অঙ্কের হতে হবে');
        }
        $email = trim($r['email'] ?? '') ?: null;
        if ($email && (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
            $e[] = __('ইমেইল সঠিক নয়');
        }
        $postCode = Bn::toEnDigits(trim($r['post_code'] ?? '')) ?: null;
        if ($postCode && ! preg_match('/^\d{4}$/', $postCode)) {
            $e[] = __('পোস্ট কোড ৪ অঙ্কের হতে হবে');
        }
        $dob = null;
        if (($r['date_of_birth'] ?? '') !== '') {
            $dob = $this->date($r['date_of_birth']);
            if (! $dob || $dob >= today()->toDateString()) {
                $e[] = __('জন্ম তারিখ বোঝা যায়নি (দিন/মাস/বছর)');
                $dob = null;
            }
        }
        $options = [];
        foreach (self::FARMER_OPTIONS as $key => [$list, $label]) {
            $options[$key] = $this->option($list, $r[$key] ?? '');
            if (($r[$key] ?? '') !== '' && ! $options[$key]) {
                $e[] = __(':p0 ":p1" তালিকায় নেই', ['p0' => __($label), 'p1' => $r[$key]]);
            }
        }
        foreach (['name_bn' => 150, 'name_en' => 150, 'father_name' => 150, 'mother_name' => 150, 'spouse_name' => 150,
            'secondary_occupation' => 50, 'post_office' => 100, 'para' => 255, 'remarks' => 2000] as $key => $max) {
            if (mb_strlen($r[$key] ?? '') > $max) {
                $e[] = __(':p0 সর্বোচ্চ :p1 অক্ষর', ['p0' => __(self::COLUMNS['farmers'][$key][0]), 'p1' => Bn::toBnDigits((string) $max)]);
            }
        }

        [$village, $mouza, $locErr, $locWarn] = $this->resolveLocation($r);
        $e = array_merge($e, $locErr);
        $w = array_merge($w, $locWarn);

        if ($nid) {
            if (isset($seen['nid'][$nid])) {
                $e[] = __('একই NID ফাইলের :p0 নং সারিতেও আছে', ['p0' => $seen['nid'][$nid]]);
            } elseif (Farmer::where('nid', $nid)->exists()) {
                $e[] = __('এই NID-এর কৃষক আগে থেকেই আছেন');
            }
            $seen['nid'][$nid] ??= $line;
        }

        $memberNo = null;
        $admittedOn = null;
        if (($r['member_no'] ?? '') !== '') {
            $memberNo = (int) Bn::toEnDigits($r['member_no']);
            if (! $user->can('member.admin')) {
                $e[] = __('সদস্য নং Import করতে member.admin অনুমতি লাগবে');
            } elseif ($memberNo < 1) {
                $e[] = __('সদস্য নং সঠিক নয়');
            } elseif (isset($seen['member'][$memberNo])) {
                $e[] = __('সদস্য নং :p0 ফাইলের :p1 নং সারিতেও আছে', ['p0' => $memberNo, 'p1' => $seen['member'][$memberNo]]);
            } elseif (Member::where('member_no', $memberNo)->exists()) {
                $e[] = __('সদস্য নং :p0 ইতিমধ্যে ব্যবহৃত', ['p0' => $memberNo]);
            }
            $seen['member'][$memberNo] ??= $line;
            $admittedOn = $this->date($r['admitted_on'] ?? '');
            if (! $admittedOn) {
                $e[] = __('সদস্য নং দিলে ভর্তির তারিখ (দিন/মাস/বছর) দিতে হবে');
            }
        }

        if (! $e && $village) {
            $similar = $this->duplicates->check(['name_bn' => $r['name_bn'], 'father_name' => $r['father_name'], 'village_id' => $village->id, 'mobile' => $mobile]);
            if ($similar['warn']) {
                $w[] = __('সম্ভাব্য ডুপ্লিকেট: ').collect($similar['warn'])->map(fn ($m) => "{$m['farmer_code']} {$m['name_bn']}")->implode(', ');
            }
        }

        return [[
            'name_bn' => $r['name_bn'], 'name_en' => ($r['name_en'] ?? '') ?: null, 'father_name' => $r['father_name'],
            'mother_name' => ($r['mother_name'] ?? '') ?: null, 'spouse_name' => ($r['spouse_name'] ?? '') ?: null,
            'gender' => $gender, 'date_of_birth' => $dob, 'nid' => $nid, 'birth_reg_no' => $birthReg,
            'mobile' => $mobile, 'alt_mobile' => $altMobile, 'email' => $email,
            'village_id' => $village?->id, 'mouza_id' => $mouza?->id, 'para' => ($r['para'] ?? '') ?: null,
            'post_office' => ($r['post_office'] ?? '') ?: null, 'post_code' => $postCode,
            'secondary_occupation' => ($r['secondary_occupation'] ?? '') ?: null, 'remarks' => ($r['remarks'] ?? '') ?: null,
            ...$options,
            'member_no' => $memberNo, 'admitted_on' => $admittedOn,
            // For the preview table:
            'village' => $village?->name_bn, 'mouza' => $mouza?->name_bn,
        ], $e, $w];
    }

    private function validateLand(array $r, array &$seen, int $line): array
    {
        $e = $w = [];
        foreach (self::REQUIRED['lands'] as $k) {
            if (($r[$k] ?? '') === '') {
                $e[] = self::COLUMNS['lands'][$k][0].__(' খালি');
            }
        }
        $upazila = $this->upazila($r['upazila'] ?? '', $e);
        $jl = Bn::toEnDigits($r['mouza_jl'] ?? '');
        $mouza = $upazila && $jl !== '' ? Mouza::where('upazila_id', $upazila->id)->where('jl_no', $jl)->first() : null;
        if ($upazila && $jl !== '' && ! $mouza) {
            $e[] = __('এই উপজেলায় JL :p0-এর মৌজা নেই', ['p0' => $jl]);
        }

        $survey = strtoupper(trim($r['survey'] ?? '')) ?: 'RS';
        $survey = ['আর.এস' => 'RS', 'বি.এস' => 'BS', 'এস.এ' => 'SA', 'সি.এস' => 'CS'][$survey] ?? $survey;
        if (! array_key_exists($survey, Land::SURVEYS)) {
            $e[] = __('জরিপ RS/BS/SA/CS হতে হবে');
        }
        $khatian = Bn::toEnDigits($r['khatian_no'] ?? '');
        $dag = Bn::toEnDigits($r['dag_no'] ?? '');

        $unitKey = array_search(trim($r['area_unit'] ?? ''), AreaUnit::LABELS, true) ?: (array_key_exists(trim($r['area_unit'] ?? ''), AreaUnit::LABELS) ? trim($r['area_unit']) : 'decimal');
        $area = ($r['area'] ?? '') !== '' ? AreaUnit::parse($r['area'], $unitKey) : null;
        if (($r['area'] ?? '') !== '' && (! $area || $area <= 0)) {
            $e[] = __('পরিমাণ সঠিক নয়');
        }

        $type = ($r['land_type'] ?? '') !== '' ? LandType::where('name_bn', $r['land_type'])->first() : null;
        if (($r['land_type'] ?? '') !== '' && ! $type) {
            $e[] = __('জমির ধরন ":p0" তালিকায় নেই', ['p0' => $r['land_type']]);
        }
        $liftRef = trim((string) ($r['lift'] ?? ''));
        $lift = $liftRef !== '' ? IrrigationLift::where('name_bn', $liftRef)->orWhere('name_en', $liftRef)->orWhere('code', strtoupper(Bn::toEnDigits($liftRef)))->first() : null;
        if ($liftRef !== '' && ! $lift) {
            $e[] = __('লিফট ":p0" তালিকায় নেই', ['p0' => $liftRef]);
        }
        $status = array_search($r['status'] ?? '', Land::STATUSES, true) ?: (array_key_exists($r['status'] ?? '', Land::STATUSES) ? $r['status'] : 'cultivated');

        $owners = [];
        foreach (array_filter(array_map('trim', preg_split('/[;,]/u', $r['owners'] ?? ''))) as $part) {
            [$ref, $share] = array_pad(explode(':', $part, 2), 2, null);
            $farmer = $this->farmerRef($ref);
            if (! $farmer) {
                $e[] = __('মালিক ":p0" পাওয়া যায়নি (Farmer ID, NID বা সদস্য নং দিন)', ['p0' => $ref]);

                continue;
            }
            $owners[] = ['farmer_id' => $farmer->id, 'share_percent' => $share !== null ? (float) Bn::toEnDigits($share) : null, 'name' => $farmer->name_bn];
        }
        if ($owners) {
            $unset = array_filter($owners, fn ($o) => $o['share_percent'] === null);
            if (count($unset) === count($owners)) { // no shares given → split equally
                $each = round(100 / count($owners), 2);
                foreach ($owners as $i => $o) {
                    $owners[$i]['share_percent'] = $i === count($owners) - 1 ? round(100 - $each * (count($owners) - 1), 2) : $each;
                }
            }
            try {
                $this->lands->assertOwners($owners);
            } catch (ValidationException $ex) {
                $e = array_merge($e, collect($ex->errors())->flatten()->all());
            }
        }
        $ownedSince = ($r['owned_since'] ?? '') !== '' ? $this->date($r['owned_since']) : now()->toDateString();
        if (! $ownedSince) {
            $e[] = __('মালিকানার তারিখ বোঝা যায়নি');
        }

        $cultivation = null;
        if (($r['cultivator'] ?? '') !== '') {
            $cf = $this->farmerRef($r['cultivator']);
            $ctype = ['নিজ' => 'own', 'নিজ চাষ' => 'own', 'বর্গা' => 'borga', 'লিজ' => 'lease', 'ইজারা' => 'lease'][trim($r['cultivation_type'] ?? '')]
                ?? (in_array($r['cultivation_type'] ?? '', ['own', 'borga', 'lease'], true) ? $r['cultivation_type'] : null);
            $isOwner = $cf && in_array($cf->id, array_column($owners, 'farmer_id'), true);
            $ctype ??= $isOwner ? 'own' : 'borga';
            if (! $cf) {
                $e[] = __('চাষি ":p0" পাওয়া যায়নি', ['p0' => $r['cultivator']]);
            } elseif ($ctype === 'own' && ! $isOwner) {
                $e[] = __('নিজ চাষ হলে চাষিকে মালিকদের একজন হতে হবে');
            } elseif ($ctype === 'borga' && $isOwner) {
                $e[] = __('মালিক নিজের জমিতে বর্গাচাষি হতে পারেন না');
            }
            $since = ($r['cultivation_since'] ?? '') !== '' ? $this->date($r['cultivation_since']) : $ownedSince;
            $cultivation = $cf ? ['farmer_id' => $cf->id, 'type' => $ctype, 'terms' => ($r['terms'] ?? '') ?: null, 'start_date' => $since, 'name' => $cf->name_bn] : null;
        }

        if ($mouza && $khatian !== '' && $dag !== '') {
            $key = "{$mouza->id}|{$survey}|{$khatian}|{$dag}";
            if (isset($seen['land'][$key])) {
                $w[] = __('একই মৌজা/জরিপ/খতিয়ান/দাগ ফাইলের :p0 নং সারিতেও আছে', ['p0' => $seen['land'][$key]]);
            } elseif ($this->lands->similar($mouza->id, $survey, $khatian, $dag)->isNotEmpty()) {
                $w[] = __('একই মৌজা/জরিপ/খতিয়ান/দাগে আগে থেকেই জমি আছে');
            }
            $seen['land'][$key] ??= $line;
        }

        return [[
            'mouza_id' => $mouza?->id, 'mouza' => $mouza?->name_bn, 'survey' => $survey, 'khatian_no' => $khatian, 'dag_no' => $dag,
            'area_decimal' => $area, 'land_type_id' => $type?->id, 'lift_id' => $lift?->id, 'status' => $status,
            'owners' => $owners, 'owned_since' => $ownedSince, 'cultivation' => $cultivation,
        ], $e, $w];
    }

    // -------------------------------------------------------------- importing

    private function importFarmer(array $r, ImportBatch $batch, User $user): void
    {
        $farmer = Farmer::create([
            'farmer_code' => SequenceService::next('farmer'),
            'name_bn' => $r['name_bn'], 'name_en' => $r['name_en'], 'father_name' => $r['father_name'],
            'mother_name' => $r['mother_name'], 'gender' => $r['gender'], 'nid' => $r['nid'], 'mobile' => $r['mobile'],
            'village_id' => $r['village_id'], 'mouza_id' => $r['mouza_id'], 'para' => $r['para'],
            ...collect(['spouse_name', 'marital_status', 'date_of_birth', 'birth_reg_no', 'alt_mobile', 'email', 'post_office', 'post_code',
                'occupation', 'secondary_occupation', 'education_level', 'blood_group', 'farmer_type', 'remarks'])
                ->mapWithKeys(fn ($k) => [$k => $r[$k] ?? null])->all(),
            'created_by' => $user->id, 'import_batch_id' => $batch->id,
        ]);
        // Import names the pairing explicitly, so link the mouza to the village if it isn't yet.
        DB::table('mouza_village')->insertOrIgnore(['mouza_id' => $r['mouza_id'], 'village_id' => $r['village_id']]);

        if ($r['member_no']) {
            $this->membership->createLegacy($farmer, $r['member_no'], $r['admitted_on'], __('Import ব্যাচ #').$batch->id, $user->id);
        }
    }

    private function importLand(array $r, ImportBatch $batch, User $user): void
    {
        $cult = $r['cultivation'];
        unset($cult['name']);
        $this->lands->create(
            ['mouza_id' => $r['mouza_id'], 'survey' => $r['survey'], 'khatian_no' => $r['khatian_no'], 'dag_no' => $r['dag_no'],
                'area_decimal' => $r['area_decimal'], 'land_type_id' => $r['land_type_id'], 'lift_id' => $r['lift_id'] ?? null, 'status' => $r['status']],
            array_map(fn ($o) => ['farmer_id' => $o['farmer_id'], 'share_percent' => $o['share_percent']], $r['owners']),
            $r['owned_since'],
            $cult ?: null,
            $user->id,
            $batch->id,
        );
    }

    // ---------------------------------------------------------------- helpers

    private function resolveLocation(array $r): array
    {
        $e = $w = [];
        $upazila = $this->upazila($r['upazila'] ?? '', $e);
        $union = $upazila && ($r['union'] ?? '') !== '' ? Union::where('upazila_id', $upazila->id)->where('name_bn', $r['union'])->first() : null;
        if ($upazila && ($r['union'] ?? '') !== '' && ! $union) {
            $e[] = __('ইউনিয়ন ":p0" এই উপজেলায় নেই', ['p0' => $r['union']]);
        }
        $village = $union && ($r['village'] ?? '') !== '' ? Village::where('union_id', $union->id)->where('name_bn', $r['village'])->first() : null;
        if ($union && ($r['village'] ?? '') !== '' && ! $village) {
            $e[] = __('গ্রাম ":p0" এই ইউনিয়নে নেই — আগে এলাকা পাতায় যোগ করুন', ['p0' => $r['village']]);
        }
        $jl = Bn::toEnDigits($r['mouza_jl'] ?? '');
        $mouza = $upazila && $jl !== '' ? Mouza::where('upazila_id', $upazila->id)->where('jl_no', $jl)->first() : null;
        if ($upazila && $jl !== '' && ! $mouza) {
            $e[] = __('JL :p0-এর মৌজা এই উপজেলায় নেই', ['p0' => $jl]);
        }
        if ($mouza && $village && ! $mouza->villages()->where('villages.id', $village->id)->exists()) {
            $w[] = __('মৌজা :p0 গ্রাম :p1-এর সাথে যুক্ত ছিল না — Import-এ যুক্ত করা হবে', ['p0' => $mouza->name_bn, 'p1' => $village->name_bn]);
        }

        return [$village, $mouza, $e, $w];
    }

    private function upazila(string $name, array &$e): ?Upazila
    {
        if ($name === '') {
            return null;
        }
        $matches = Upazila::where('name_bn', $name)->get();
        if ($matches->count() === 1) {
            return $matches->first();
        }
        $e[] = $matches->isEmpty() ? __('উপজেলা ":p0" পাওয়া যায়নি', ['p0' => $name]) : __('উপজেলা ":p0" একাধিক জেলায় আছে', ['p0' => $name]);

        return null;
    }

    private function farmerRef(?string $ref): ?Farmer
    {
        return ImportValue::farmer($ref);
    }

    private function gender(string $v): ?string
    {
        $v = mb_strtolower(trim($v));

        return match (true) {
            in_array($v, ['পুরুষ', 'male', 'm', 'পু'], true) => 'male',
            in_array($v, ['মহিলা', 'নারী', 'female', 'f', 'ম'], true) => 'female',
            in_array($v, ['অন্যান্য', 'other'], true) => 'other',
            default => null,
        };
    }

    private function date(string $v): ?string
    {
        return ImportValue::date($v);
    }

    /** Bangla digits, spaces/dashes and +88 removed; the leading 0 Excel drops put back. */
    private function mobile(string $v): ?string
    {
        $m = preg_replace('/[\s\-]/', '', Bn::toEnDigits(trim($v)) ?? '');
        $m = preg_replace('/^(\+?88)(?=01)/', '', $m);
        if (strlen($m) === 10 && str_starts_with($m, '1')) {
            $m = '0'.$m;
        }

        return $m ?: null;
    }

    /**
     * A value from one of the erp.farmer.* lists: its Bangla label (also each
     * part of "বিধবা/বিপত্নীক" and the text around "(SSC)"), its key, or a
     * common way of writing it. Case and spaces don't matter.
     */
    private function option(string $list, string $v): ?string
    {
        $norm = fn ($s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $s)));
        $v = $norm($v);
        if ($v === '') {
            return null;
        }
        if ($list === 'blood_groups') {
            // "a positive", "B -ve", "O+ve", "এবি পজিটিভ" → A+, B-, O+, AB+
            $v = str_replace(['positive', 'পজিটিভ', 'negative', 'নেগেটিভ', 'এবি', 'এ', 'বি', 'ও'], ['+', '+', '-', '-', 'ab', 'a', 'b', 'o'], $v);
            $v = strtoupper(preg_replace('/([+-])ve$/', '$1', str_replace(' ', '', $v)));
        }
        foreach (config("erp.farmer.$list") as $key => $label) {
            $names = [$key, $label, ...preg_split('/[\/()]/u', $label), ...(self::OPTION_ALIASES[$list][$key] ?? [])];
            foreach ($names as $name) {
                if ($norm($name) !== '' && $norm($name) === $norm($v)) {
                    return $key;
                }
            }
        }

        return null;
    }
}
