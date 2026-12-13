# পল্লী সমবায় সমিতি + কৃষি সেচ ERP (Polsha)

সমবায় সমিতি ও কৃষি সেচ ব্যবস্থাপনার জন্য পূর্ণাঙ্গ ERP।
**Stack:** React (Vite + TypeScript + Ant Design) → REST API → Laravel 12 → MySQL/MariaDB · **Deployment:** Shared cPanel

```
polsha/
├── backend/    Laravel API  (cPanel: api.yourdomain.com)
└── frontend/   React build  (cPanel: public_html)
```

---

## সূচিপত্র

1. [মূল নকশা-সিদ্ধান্ত](#১-মূল-নকশা-সিদ্ধান্ত)
2. [১০ ফেজের রোডম্যাপ](#২-১০-ফেজের-রোডম্যাপ)
3. [ফেজ ১ ও ২ — চূড়ান্ত সিদ্ধান্ত](#৩-ফেজ-১-ও-২--চূড়ান্ত-সিদ্ধান্ত)
4. [ফেজ ১ — স্ক্রিন স্পেসিফিকেশন](#৪-ফেজ-১--স্ক্রিন-স্পেসিফিকেশন)
5. [ফেজ ২ — স্ক্রিন স্পেসিফিকেশন](#৫-ফেজ-২--স্ক্রিন-স্পেসিফিকেশন)
6. [ডেটাবেস ও API](#৬-ডেটাবেস-ও-api)
7. [অগ্রগতি](#৭-অগ্রগতি) — [বাকি কাজ](#বাকি-কাজ)
8. [লোকাল ডেভেলপমেন্ট](#৮-লোকাল-ডেভেলপমেন্ট)
9. [cPanel ডিপ্লয়মেন্ট](#৯-cpanel-ডিপ্লয়মেন্ট)

---

## ১. মূল নকশা-সিদ্ধান্ত

সব ফেজে এই নিয়মগুলো মানা হবে:

1. **Accounting আগে, টাকার মডিউল পরে।** প্রতিটি আর্থিক লেনদেন একটি Posting Engine-এর মাধ্যমে সঙ্গে সঙ্গে ডাবল-এন্ট্রি জার্নালে যাবে। Operational টেবিল (সেচ/সঞ্চয়/ঋণ) বিস্তারিত রাখবে; Reconciliation দুটো মিলিয়ে দেখবে।
2. **একটাই Approval Engine** — Draft → Pending → Approved/Rejected → Posted। সদস্যপদ, ঋণ, রেট পরিবর্তন, সম্পদ বাতিল সবাই এটা ব্যবহার করবে। যে পাঠায় সে নিজে অনুমোদন করতে পারবে না (Maker ≠ Checker)।
3. **আর্থিক রেকর্ড কখনো ডিলিট নয়** — বাতিল মানে উল্টো এন্ট্রি (reverse journal) + Audit Log।
4. **Invoice-এ Snapshot** — মালিকের নাম, পিতার নাম, দাগ, খতিয়ান, পরিমাণ ইনভয়েস তৈরির মুহূর্তে কপি হবে; পরে জমির মালিকানা বদলালেও পুরোনো ইনভয়েস বদলাবে না।
5. **Shared hosting বাস্তবতা** — কোনো স্থায়ী queue worker নেই; প্রতি মিনিটের cron `schedule:run` দিয়ে SMS, ব্যাকআপ, রিপোর্ট ও queue চলবে।
6. **কারিগরি মান** —
   - টাকা `DECIMAL(15,2)`
   - অর্থবছর জুলাই–জুন
   - সিরিয়াল নম্বর DB lock দিয়ে
   - রিপোর্ট PDF: ব্রাউজারের Print → PDF (বাংলা ফন্ট ঠিক থাকে); Excel: ব্রাউজারেই তৈরি
   - Sanctum Bearer token
   - Timezone `Asia/Dhaka`

**মূল পরিকল্পনায় যোগ করা:** খানা/Household, সঞ্চয়ের মুনাফা বণ্টন, শেয়ার লভ্যাংশ, ঋণের সুদ পদ্ধতি (Flat/Declining), Overdue Aging, দৈনিক স্বয়ংক্রিয় ব্যাকআপ।

### সিস্টেমের মূল সম্পর্ক

```
                 FARMER
          ┌────────┴────────┐
       MEMBER          NON-MEMBER
    ┌─────┼─────┐
 Savings Share Loan

FARMER ── LAND ──┬── OWNER
                 └── CULTIVATOR → IRRIGATION → INVOICE → PAYMENT
                                                          │
                                              ┌───────────┴──────────┐
                                          CASH/BANK             ACCOUNTING → GENERAL LEDGER
```

---

## ২. ১০ ফেজের রোডম্যাপ

| ফেজ | বিষয় | যার উপর নির্ভরশীল | অবস্থা |
|---|---|---|---|
| ১ | ভিত্তি, প্রশাসন ও অনুমোদন ব্যবস্থা | — | ✅ সম্পন্ন |
| ২ | কৃষক, সদস্য ও পাতওয়ারী | ১ | ✅ সম্পন্ন (লাইভ) |
| ৩ | জমি, বর্গা ও Data Health | ২ | ✅ সম্পন্ন (লাইভ) |
| ৩ক | দ্বিভাষিক (বাংলা/English) ও ভাষা Toggle | ৩ | ✅ সম্পন্ন (লাইভ) |
| ৪ | Accounting Backbone, ক্যাশ ও ব্যাংক | ১ | ✅ সম্পন্ন (লাইভ) |
| ৫ | সেচ ও রশিদ ব্যবস্থা | ৩, ৪ | ✅ সম্পন্ন (লাইভ) |
| ৬ | সঞ্চয় ও শেয়ার | ২, ৫ | ✅ সম্পন্ন (লাইভ) |
| ৭ | ঋণ | ৬ | ✅ সম্পন্ন (লাইভ) |
| ৮ | Combined Payment, Day Reconciliation, QR ও সম্পদ + ১৫-গ্রুপ মেন্যু | ৫, ৬, ৭ | ✅ সম্পন্ন (লাইভ) |
| ৯ | রিপোর্ট, ড্যাশবোর্ড, Integrity Scan ও SMS | ৮ | ✅ সম্পন্ন (লাইভ) |
| ১০ | Import/Migration, UAT ও Go-Live | সব | ✅ সফটওয়্যার সম্পন্ন (লাইভ) — UAT/Parallel Run সমিতির হাতে |
| ১১ | সমিতির ওয়েবসাইট (ল্যান্ডিং পেজ) | ১ | ✅ সম্পন্ন (লাইভ) |
| ১২ | পানি সরবরাহ (বাড়ি বাড়ি পানি, ওয়াসার মতো) | ৪, ৫ | ✅ সম্পন্ন (লাইভ) |
| ১৩ | লিফট অনুযায়ী সেচের রেট (১ম/২য়/৩য় লিফট) | ৫ | ✅ সম্পন্ন (লাইভ, ২৪/১১/২০২৬) |
| ১৪ | সমিতির কাগজের নকশায় রিপোর্ট, রশিদ ও ফর্ম — ধাপ ১: জমা-খরচ বিবরণী ও এক নজরে | ৪, ৯ | ✅ সম্পন্ন — তিন ধাপই (লাইভ, ২৫/১১/২০২৬) |

> ফেজ ৪ শুধু ফেজ ১-এর উপর নির্ভরশীল — দুজন ডেভেলপার থাকলে ফেজ ২–৩-এর সমান্তরালে চালানো যায়।

### চূড়ান্ত মেন্যু কাঠামো ও ফেজ-ম্যাপিং

Sidebar হুবহু নিচের ১৫টি গ্রুপ ও ১১৭টি আইটেমে (১১০টি আলাদা পাতা) সাজানো (ফেজ ৮-এ পুনর্বিন্যাস সম্পন্ন) — **কোনো আইটেম বাদ নেই**। ফেজ ১২-এ সেচের পরে নতুন গ্রুপ **🚰 পানি সরবরাহ** (৭টি আইটেম) যোগ হয়েছে — এখন মোট ১৬টি গ্রুপ।
- ফেজ ১০-এ সব আইটেম তৈরি হয়েছে; "শীঘ্রই আসছে" পাতার ব্যবস্থা (`comingSoon.ts`) ভবিষ্যতে নতুন মেন্যুর জন্য রাখা আছে।
- একই স্ক্রিন একাধিক গ্রুপে থাকতে পারে (যেমন Voter List, QR Scanner, Ledger Integrity)। সেক্ষেত্রে দুই জায়গাতেই মেন্যু হাইলাইট হয়।
- মেন্যুতে নেই এমন পুরোনো স্ক্রিন (খানা, Duplicates, রেওয়ামিল, অনুমোদনের নিয়ম, ব্যাকআপ, সিরিয়াল নম্বর, এলাকা, ঋণ/সঞ্চয় অডিট ইত্যাদি) সংশ্লিষ্ট পাতার উপরের বোতাম থেকে খোলা যায়।
- ইংরেজি মোডে মেন্যুর নাম হুবহু নিচের ইংরেজি নাম।

চিহ্ন: ✅ তৈরি আছে

| # | গ্রুপ | মেন্যু আইটেম → অবস্থা |
|---|---|---|
| ১ | 🏠 Dashboard | Dashboard ✅ |
| ২ | 👨‍🌾 Farmers & Members | Farmer List ✅ (Add Farmer বোতাম এখানে; মেন্যু থেকে সরানো) · Membership Applications ✅ · Member List ✅ · Voter List ✅ · Farmer Merge ✅ · Deleted Farmers ✅ · Patwari List ✅ · Mouza Management ✅ |
| ৩ | 🌾 Land Management | Land List ✅ · Add Land ✅ · Land Profile ✅ · Owner & Cultivator ✅ · Borga / Sharecropping ✅ · Land Transfer ✅ · Land Transfer List ✅ · Land History ✅ · Land Types ✅ · Land Reports ✅ |
| ৪ | 💧 Irrigation | Seasons ✅ · Irrigation Invoices ✅ · Irrigation Rates ✅ · Old Receipt Entry ✅ · Billing Split Preview ✅ · Season / Land-Type Lookup ✅ · Categories ✅ · Category Rates ✅ · Rate Audit History ✅ · Due Mismatch ✅ |
| ৫ | 💰 Savings | Savings Account List ✅ · Share Collection List ✅ · Withdrawal List ✅ · Withdrawal Approval ✅ · Close Account ✅ · Account History ✅ |
| ৬ | 🏦 Loans | Loan List ✅ · Pending Loans ✅ · Approved Loans ✅ · Loan Applications ✅ · Loan Plans ✅ · Loan Details ✅ · Loan Schedule ✅ · Loan Installments ✅ · Loan Payments ✅ · Guarantors ✅ · Loan Due ✅ |
| ৭ | 💳 Cash & Payments | Payments ✅ · Receipt List ✅ · Combined Payment ✅ · QR Scanner ✅ · QR Scan History ✅ · Cash Book ✅ · Hand Cash ✅ · Cash Audit ✅ · Approvals ✅ |
| ৮ | 📒 Cash Book & Ledger | Irrigation Cash Statement ✅ · Society Cash Statement ✅ · Income & Expense Cash Book ✅ · Cash Book (Ledger) ✅ · Export Audit ✅ |
| ৯ | 🏢 Assets | Asset Dashboard ✅ · Asset Registry ✅ · Stock ✅ · Asset Transfer ✅ · Installation ✅ · Repair ✅ · Repair Schedule ✅ · Sales ✅ · QR Scanner ✅ · QR History ✅ · Asset Reports ✅ |
| ১০ | 📊 Accounting | Financial Summary ✅ · Chart of Accounts ✅ · Journal Entries ✅ · Period Close ✅ · Opening Cash Balance ✅ · Source vs Ledger ✅ · Irrigation Cash & Bank ✅ · Monthly Reconciliation ✅ · Share Capital Reconciliation ✅ · Ledger Integrity ✅ · Bank Accounts ✅ · Vouchers ✅ · Public Payment Requests ✅ · Payment Reconciliation ✅ |
| ১১ | 📑 Reports | Collection Reports ✅ · Due Reports ✅ · Audit Reports ✅ |
| ১২ | 🔍 Audit & Monitoring | System Audit Log ✅ · Data Integrity Scan ✅ · Day Reconciliation ✅ |
| ১৩ | 👤 Admin | Users ✅ · Roles ✅ · Permissions ✅ · Patwari Management ✅ · Mouza Data Health ✅ · Ledger Integrity ✅ · Receipt Serial Admin ✅ |
| ১৪ | 🛠️ Tools & Import | Farmer Import ✅ · Land Import ✅ · Savings Opening Import ✅ · Share Opening Import ✅ · Loan Opening Import ✅ · Payment Import ✅ · Legacy Irrigation Import ✅ · Import Audit ✅ |
| ১৫ | ⚙️ Settings | General Settings ✅ · Branding & Logo ✅ · Receipt Settings ✅ · SMS Settings ✅ · SMS Templates ✅ · SMS Logs ✅ · Financial Year ✅ · System Preferences ✅ · System & Installation ✅ · License ✅ · Website ✅ · Website Messages ✅ |
| ১৬ | 🚰 Water Supply (সেচের পরে) | Connections & Customers ✅ · Create Monthly Bills ✅ · Water Bills ✅ · Collect Bills ✅ · Water Receipts ✅ · Dues ✅ · Connection Types & Fees ✅ |

আলাদা পাতা হিসেবে: তৈরি ✅ ১১০টি — সব মেন্যু আইটেম চালু (ফেজ ১০; Land Transfer List যোগ হয়েছে নতুন নকশার সময়)। কোন পাতা নতুন নকশায় আনা হয়েছে আর কোনগুলো বাকি, তা [বাকি কাজ](#বাকি-কাজ) অংশে।

<details>
<summary><b>ফেজ ১ — ভিত্তি, প্রশাসন ও অনুমোদন ব্যবস্থা</b></summary>

- Laravel API + React প্রজেক্ট সেটআপ; cPanel deployment pipeline শুরু থেকেই
- লগইন, ইউজার যোগ/নিষ্ক্রিয়, পাসওয়ার্ড রিসেট, User History
- Role (১২টি) ও Permission (প্রতি মডিউলে View/Create/Edit/Delete/Approve/Export/Admin)
- **Audit Log** — কে, কখন, কোন মডিউলে, কী করেছে, পুরোনো ও নতুন মান (Model Observer দিয়ে স্বয়ংক্রিয়)
- **কেন্দ্রীয় Approval Engine**
- **এলাকা:** বিভাগ → জেলা → উপজেলা → ইউনিয়ন → গ্রাম → মৌজা (মৌজা কোডসহ)
- Settings: সমিতির নাম, ঠিকানা, লোগো, অর্থবছর; সিরিয়াল নম্বরের নিয়ম
- দৈনিক স্বয়ংক্রিয় DB ব্যাকআপ (cron)

**সম্পন্ন হওয়ার শর্ত:** ইউজার লগইন করতে পারবে, Role অনুযায়ী মেনু দেখাবে/লুকাবে, সব পরিবর্তন Audit Log-এ দেখা যাবে, লাইভ সার্ভারে চলবে।
</details>

<details>
<summary><b>ফেজ ২ — কৃষক, সদস্য ও পাতওয়ারী</b></summary>

- **কৃষক:** তালিকা, যোগ, প্রোফাইল, NID/মোবাইল/পিতা-মাতা/ঠিকানা/গ্রাম/মৌজা, খানা, ডকুমেন্ট, History
- **Duplicate Detection ও Farmer Merge** (অনুমোদনসহ)
- **সদস্যপদ:** আবেদন → ভর্তি ফি → অনুমোদন (দুই ধাপ) → Member Number
- সক্রিয়/নিষ্ক্রিয়, বাতিল, পুনর্বহাল, Membership History
- ভর্তি রেজিস্টার, ভোটার তালিকা
- **পাতওয়ারী:** তালিকা, দায়িত্বাধীন মৌজা, দায়িত্বের ইতিহাস

**সম্পন্ন হওয়ার শর্ত:** একজন কৃষক যোগ করে সদস্য বানানো যাবে; ডুপ্লিকেট হলে সিস্টেম সতর্ক করবে।
</details>

<details>
<summary><b>ফেজ ৩ — জমি, বর্গা ও Data Health</b></summary>

- **জমি:** Land ID, মৌজা, দাগ, খতিয়ান, পরিমাণ (শতক/একর রূপান্তর), ধরন, অবস্থা
- **মালিকানা ও চাষি সম্পর্ক:** আলাদা টেবিলে, শুরু/শেষ তারিখসহ — কিছুই overwrite হবে না
  - একাধিক মালিক ও তাদের অংশ
  - মালিক আর চাষি একই বা ভিন্ন ব্যক্তি
- **বর্গা:** বর্গাচাষি, মেয়াদ, ইতিহাস
- জমি ↔ পাতওয়ারী সংযোগ
- **Data Health প্যানেল:** ভুল মৌজা, অসম্পূর্ণ তথ্য, ডুপ্লিকেট জমি, চাষিবিহীন জমি, অবৈধ সম্পর্ক
- কৃষক ও জমির প্রাথমিক Excel Import

**সম্পন্ন হওয়ার শর্ত:** যেকোনো জমির মালিক ও চাষির পূর্ণ ইতিহাস দেখা যাবে; মৌজাভিত্তিক গণনা সঠিক হবে।
</details>

<details>
<summary><b>ফেজ ৪ — Accounting Backbone, ক্যাশ ও ব্যাংক</b></summary>

- **Chart of Accounts:** সম্পদ, দায়, মূলধন, আয়, ব্যয় — আগে থেকে সাজানো
- Journal, Voucher (হাতে দেওয়া এন্ট্রি + অনুমোদন)
- **Posting Engine:** প্রতিটি লেনদেনের ধরনের জন্য ডেবিট/ক্রেডিট নিয়ম
- **আলাদা Cash Stream:** সেচের নগদ, সমিতির নগদ, বিবিধ নগদ
- **ব্যাংক:** অ্যাকাউন্ট, জমা, উত্তোলন, স্থানান্তর, FDR
- Accounting Period ও Period Close (বন্ধ মাসে এন্ট্রি নিষিদ্ধ)
- Opening Balance
- General Ledger, Trial Balance, Cash Book

**সম্পন্ন হওয়ার শর্ত:** ভাউচার দিলে Trial Balance মিলবে; বন্ধ মাসে এন্ট্রি করা যাবে না।
</details>

<details>
<summary><b>ফেজ ৫ — সেচ ও রশিদ ব্যবস্থা</b></summary>

- **মৌসুম:** ফসল, শুরু, শেষ, অবস্থা
- **রেট:** জমির ধরন × ক্যাটাগরি × মৌসুম × কার্যকর তারিখ; রেটের ইতিহাস; পরিবর্তনে অনুমোদন
- **ইনভয়েস:**
  - একক বা Bulk (পুরো মৌসুম/মৌজা)
  - Billing Split Preview
  - ইনভয়েস চাষির নামে, মালিকের তথ্য snapshot হিসেবে
- **রশিদের সাধারণ ব্যবস্থা (সব মডিউল ব্যবহার করবে):**
  - নগদ/ব্যাংক/অন্যান্য
  - বাংলা রশিদ প্রিন্ট (QR সহ)
  - রশিদ বাতিল = অনুমোদন + উল্টো এন্ট্রি
- সেচ আদায় (আংশিকও), বকেয়া, পুরোনো রশিদ এন্ট্রি, Due Mismatch, Rate Audit

**সম্পন্ন হওয়ার শর্ত:** এক মৌসুমের ইনভয়েস → আদায় → রশিদ → লেজার স্বয়ংক্রিয়ভাবে মিলবে।
</details>

<details>
<summary><b>ফেজ ৬ — সঞ্চয় ও শেয়ার</b></summary>

- **সঞ্চয়** (শুধু সক্রিয় সদস্য):
  - অ্যাকাউন্ট, প্রারম্ভিক ব্যালেন্স
  - জমা, উত্তোলন, সমন্বয় (অনুমোদনসহ)
  - দৈনিক/মাসিক/বার্ষিক স্টেটমেন্ট
- **সঞ্চয়ের মুনাফা বণ্টন:** হার → Preview → অনুমোদন → Posting
- **শেয়ার:** ক্রয়, প্রারম্ভিক শেয়ার, হস্তান্তর (অনুমোদনসহ), সমন্বয়, স্টেটমেন্ট
- **লভ্যাংশ:** শেয়ারের অনুপাতে
- শেয়ার ও সঞ্চয় কখনো এক অ্যাকাউন্টে নয়
- Share Capital Reconciliation

**সম্পন্ন হওয়ার শর্ত:** সদস্যের স্টেটমেন্ট ব্যালেন্স = লেজার ব্যালেন্স।
</details>

<details>
<summary><b>ফেজ ৭ — ঋণ</b></summary>

- **ঋণের ধরন:** সর্বোচ্চ সীমা, সুদ, মেয়াদ, কিস্তির সংখ্যা ও ধরন, **Flat বা Declining** পদ্ধতি
- **ধাপ:** আবেদন → Pending → অনুমোদন → বিতরণ → কিস্তি → সমাপ্ত
- **জামিনদার:** অবশ্যই সদস্য; একজন কতজনের জামিনদার হতে পারবে তার সীমা
- **কিস্তির তালিকা:** স্বয়ংক্রিয়; আসল ও সুদ আলাদা
- **জরিমানা:** দেরিতে দিলে
- **পরিশোধ ভাগের ক্রম:** জরিমানা → সুদ → আসল
- **Overdue Aging:** ১–৩০ / ৩১–৯০ / ৯০+ দিন
- ঋণের স্টেটমেন্ট ও ইতিহাস

**সম্পন্ন হওয়ার শর্ত:** বিতরণ থেকে শেষ কিস্তি পর্যন্ত; লেজারে আসল/সুদ/জরিমানা আলাদা খাতে।
</details>

<details>
<summary><b>ফেজ ৮ — Combined Payment, Day Reconciliation, QR ও সম্পদ</b></summary>

- **Combined Payment:**
  - এক রশিদে সেচ + সঞ্চয় + ঋণ + শেয়ার
  - স্বয়ংক্রিয় ভাগ; দরকারে ইউজার বদলাতে পারবে
  - কোন খাত আগে মিটবে তা Settings-এ
- **Day Reconciliation:**
  - প্রারম্ভিক + আদায় − পরিশোধ = প্রত্যাশিত শেষ ব্যালেন্স
  - আসল নগদের সাথে মিলিয়ে দিন বন্ধ; অমিল থাকলে লিখে রাখতে হবে
- **Bank Reconciliation:** মাসিক, স্টেটমেন্টের সাথে এক এক করে
- **QR:** কৃষক, সদস্য, জমি, রশিদ, সম্পদ; মোবাইল ক্যামেরায় স্ক্যান; স্ক্যানের ইতিহাস
- **সম্পদ:**
  - Registry, ক্রয়, স্থাপন, স্থানান্তর
  - রক্ষণাবেক্ষণের সময়সূচি ও মেরামত
  - মাসিক অবচয় (স্বয়ংক্রিয় Posting)
  - বিক্রয়/বাতিলে অনুমোদন
  - Asset Dashboard (মোট ক্রয়মূল্য, বর্তমান মূল্য, অবস্থা/ধরনভিত্তিক গণনা, আসন্ন রক্ষণাবেক্ষণ)
  - Stock / Installation / Repair / Sales — Registry-র অবস্থাভিত্তিক আলাদা মেন্যু-ভিউ
- **মেন্যু তালিকা থেকে যোগ:**
  - Sidebar হুবহু উপরের ১৫-গ্রুপ কাঠামোয় (সব আইটেম; বাকিগুলো "শীঘ্রই আসছে" পাতায়)
  - Hand Cash (খাতভিত্তিক হাতে নগদ), Cash Audit (দিন বন্ধের রেজিস্টার)
  - Pending / Approved Loans মেন্যু লিংক, Opening Cash Balance স্ক্রিন
  - Land Profile / Land History / Loan Details / Schedule / Installments — খুঁজে সরাসরি খোলার পাতা
  - Permissions (Role বাছাই করে অনুমতির ম্যাট্রিক্স)

**সম্পন্ন হওয়ার শর্ত:** এক পেমেন্ট ৪ মডিউলে সঠিক ভাগ হবে; দিনশেষে ক্যাশ মিলিয়ে দিন বন্ধ করা যাবে।
</details>

<details>
<summary><b>ফেজ ৯ — রিপোর্ট, ড্যাশবোর্ড, Integrity Scan ও SMS</b></summary>

- **রিপোর্ট** (Filter + ব্রাউজারে Print → PDF + Excel; রিপোর্ট কেন্দ্রে মোট ৫৮টি):
  - কৃষক/সদস্য, জমি, সেচ, সঞ্চয়, ঋণ
  - হিসাব: Cash Book, Ledger, Trial Balance, আয়-ব্যয়, Balance Sheet, Cash Flow
- **ড্যাশবোর্ড:**
  - ১২টি KPI
  - ৩০ দিনের দৈনিক আদায়ের চার্ট
  - আজকের আদায় ও পেমেন্ট, Pending Approval, সতর্কতা
  - cache করা, যাতে shared hosting-এও দ্রুত
- **রাতের Integrity Scan:**
  - জমি ও কৃষকের তথ্য: মালিকহীন/ডুপ্লিকেট/অসম্পূর্ণ জমি, অংশ ১০০% নয়, ভুল মৌজা, NID/মোবাইল নেই
  - হিসাব: ভাউচারহীন রশিদ/ইনভয়েস/ঋণ/সঞ্চয়, না মেলা ভাউচার, রেওয়ামিল, মডিউল বনাম খতিয়ান
- **Ledger Integrity:** মডিউলের হিসাব বনাম লেজার
- **SMS:**
  - Settings, Template, Log
  - OTP, পেমেন্ট নিশ্চিতকরণ
  - বকেয়া/ঋণ/সেচের রিমাইন্ডার
  - cron-নির্ভর queue
- **মেন্যু তালিকা থেকে যোগ:**
  - Cash Book & Ledger: সেচ ও সমিতির নগদ বিবরণী, আয়-ব্যয় ক্যাশ বই, Export Audit
  - Accounting: Financial Summary, Source vs Ledger, Irrigation Cash & Bank, Payment Reconciliation, Financial Year
  - Public Payment Requests (লগইন ছাড়া অনলাইনে পেমেন্টের অনুরোধ → ক্যাশিয়ার যাচাই → রশিদ)
  - Reports: Collection / Due / Audit; Land ও Asset Reports
  - Deleted Farmers (পুনরুদ্ধারসহ), Owner & Cultivator / Borga / Land Transfer তালিকা
  - Season / Land-Type Lookup, Category Rates ম্যাট্রিক্স, Guarantors তালিকা, Voter History ও Voter Audit
  - Receipt Serial Admin (রশিদ বই/সিরিয়াল বরাদ্দ, ফাঁক ও ডুপ্লিকেট পর্যবেক্ষণ)

**সম্পন্ন হওয়ার শর্ত:** ম্যানেজার শুধু ড্যাশবোর্ড দেখেই অবস্থা বুঝবেন; প্রতিদিন সকালে Integrity রিপোর্ট তৈরি থাকবে।
</details>

<details>
<summary><b>ফেজ ১০ — Import/Migration, UAT ও Go-Live</b></summary>

- **Import Wizard:** Excel আপলোড → কলাম মেলানো → যাচাই → ভুলের রিপোর্ট → Preview → নিশ্চিত → Import → Audit
  - কৃষক, জমি, সঞ্চয়/শেয়ার/ঋণের প্রারম্ভিক ব্যালেন্স, পুরোনো সেচ, পেমেন্ট
  - প্রতিটি Import-এর Batch ID; দরকারে পুরো Batch Rollback
  - Import Audit পাতা (কোন Batch, কে, কত সারি, ভুল, Rollback)
- **বাকি Settings:**
  - ইনভয়েস, রশিদ ও সদস্য কার্ডের নকশা
  - লেটারহেড, স্বাক্ষর, ফুটার
  - License, মেয়াদ, ইনস্টলেশনের তথ্য
  - Branding & Logo, Receipt Settings ও System Preferences আলাদা পাতায়
- **UAT:** প্রতিটি Role দিয়ে আসল কাজের পরিস্থিতি
- **Parallel Run:** ২–৪ সপ্তাহ পুরোনো খাতা ও নতুন সিস্টেম পাশাপাশি
- **নিরাপত্তা ও গতি:**
  - নিরাপত্তা পর্যালোচনা, ধীর query ঠিক করা
  - cPanel-এ OPcache এবং config ও route cache
- **প্রশিক্ষণ:** Role-ভিত্তিক বাংলা ব্যবহার-নির্দেশিকা → Go-Live

**সম্পন্ন হওয়ার শর্ত:** পুরোনো ডেটার মোট = নতুন সিস্টেমের মোট; সমিতি পুরোপুরি নতুন সিস্টেমে।
</details>

---

## ৩. ফেজ ১ ও ২ — চূড়ান্ত সিদ্ধান্ত

| বিষয় | সিদ্ধান্ত |
|---|---|
| **Farmer ID** | `F-000001` — সিস্টেম-প্রদত্ত, অপরিবর্তনীয়। মৌজা/গ্রাম কোড ID-তে থাকবে না। |
| **Member Number** | পুরোনো খাতার নম্বর **হুবহু** থাকবে (নমুনা: `10001`, `230`, `5876`, `96` — সব সংখ্যা)। সংখ্যা হিসেবে সংরক্ষণ, স্ক্রিনে বাংলা অঙ্কে। নতুন সদস্য = পুরোনোদের সর্বোচ্চ + ১ (যেমন `10002`)। Prefix নেই (Settings-এ যোগ করা যায়)। হাতে নম্বর বসানো শুধু পুরোনো এন্ট্রি/Import-এ, `member.admin` অনুমতিতে, ডুপ্লিকেট নিষিদ্ধ। |
| **ভর্তি ফি** | Settings-এ নির্দিষ্ট ফি স্বয়ংক্রিয় বসবে; ইউজার হাতে বদলাতে পারবে — তখন কারণ বাধ্যতামূলক, নির্দিষ্ট ও আসল ফি দুটোই Audit Log-এ। |
| **সদস্য হওয়ার যোগ্যতা** | যেকোনো সক্রিয় কৃষক আবেদন করতে পারবে। |
| **ভোটার তালিকা** | কাট-অফ তারিখে সব সক্রিয় সদস্য = ভোটার। মেয়াদের কোনো শর্ত নেই (Settings-এ শর্ত যোগের সুযোগ আছে)। |
| **সদস্যপদ অনুমোদন** | দুই ধাপ: **Manager → সভাপতি/বোর্ড (President)**। Reactivation-এও একই। |
| **কাজের এলাকা** | শুধু Role ও Permission ভিত্তিক; মৌজা-ভিত্তিক সীমাবদ্ধতা নেই। |
| **ফোল্ডার নাম** | `backend/` (Laravel), `frontend/` (React)। |

### Role (১৪টি — মূল ১২টি, পরে যোগ মাঠকর্মী ও পানি কর্মকর্তা)

| Role | নাম | মূল দায়িত্ব |
|---|---|---|
| Super Admin | সুপার অ্যাডমিন | সব অনুমতি (পরিবর্তনযোগ্য নয়) |
| Admin | অ্যাডমিন | সিস্টেম ও ইউজার ব্যবস্থাপনা |
| President | সভাপতি/বোর্ড | চূড়ান্ত অনুমোদন |
| Manager | ম্যানেজার | দৈনন্দিন কাজ, প্রথম ধাপের অনুমোদন |
| Accountant | হিসাবরক্ষক | হিসাব, লেজার |
| Cashier | ক্যাশিয়ার | টাকা গ্রহণ ও প্রদান |
| Irrigation Officer | সেচ কর্মকর্তা | সেচ ইনভয়েস ও আদায় |
| Member Officer | সদস্য কর্মকর্তা | কৃষক ও সদস্য |
| Loan Officer | ঋণ কর্মকর্তা | ঋণ |
| Asset Officer | সম্পদ কর্মকর্তা | সম্পদ |
| Auditor | অডিটর | শুধু দেখা ও Export |
| Data Entry | ডাটা এন্ট্রি | তথ্য এন্ট্রি |
| Field Collector | মাঠকর্মী | মাঠে গিয়ে মোবাইলে আদায় (শুধু সেই পাতা) |
| Water Officer | পানি কর্মকর্তা | পানির সংযোগ, মাসিক বিল ও আদায় |

**Permission ফরম্যাট:** `module.action` — action: `view`, `create`, `edit`, `delete`, `approve`, `export`, `admin`।
মডিউল তালিকা: [backend/config/erp.php](backend/config/erp.php)।

---

## ৪. ফেজ ১ — স্ক্রিন স্পেসিফিকেশন

**সাধারণ নিয়ম:**
- সব তালিকায়: Search, Filter, Pagination (২৫/৫০/১০০), Sort
- Export বাটন দেখাবে শুধু `*.export` অনুমতি থাকলে
- যার অনুমতি নেই সে বাটন দেখবে না; API-তেও একই অনুমতি আবার যাচাই হবে
- Delete সবক্ষেত্রে Soft Delete; কোথাও ব্যবহৃত রেকর্ড ডিলিট করা যাবে না
- ইনপুটে বাংলা অঙ্ক (০–৯) দিলে স্বয়ংক্রিয়ভাবে ইংরেজিতে রূপান্তর হবে
- তারিখ `DD/MM/YYYY`

| কোড | স্ক্রিন | Route | অনুমতি |
|---|---|---|---|
| S-101 | লগইন | `/login` | Public |
| S-102 | পাসওয়ার্ড রিসেট | `/forgot-password` | Public (নিবন্ধিত মোবাইলে SMS কোড দিয়ে) |
| S-103 | আমার প্রোফাইল ও পাসওয়ার্ড | `/profile` | সবাই |
| S-104 | App Layout (Sidebar, Topbar, Footer) | — | সবাই |
| S-105 | ইউজার তালিকা | `/admin/users` | `user.view` |
| S-106 | ইউজার যোগ/সম্পাদনা | `/admin/users/new`, `/:id/edit` | `user.create` / `user.edit` |
| S-107 | ইউজারের বিস্তারিত (তথ্য, লগইন ইতিহাস, কাজ) | `/admin/users/:id` | `user.view` (+ `audit.view`) |
| S-108 | Role তালিকা | `/admin/roles` | `role.view` / `role.create` / `role.edit` / `role.delete` |
| S-109 | Permission Matrix | `/admin/roles/:id/permissions` | `role.admin` |
| S-110 | Audit Log (আগের/পরের মান পাশাপাশি) | `/audit/logs` | `audit.view`, `audit.export` |
| S-111 | Approval Inbox (আমার কাছে / আমার পাঠানো / সব) | `/approvals` | `approval.view` (+ step role) |
| S-112 | অনুমোদনের বিস্তারিত (পরিবর্তন, ডকুমেন্ট, মন্তব্য, টাইমলাইন) | `/approvals/:id` | সংশ্লিষ্টরা |
| S-113 | অনুমোদনের নিয়ম | `/admin/approval-rules` | `approval.admin` |
| S-114 | Location Master (tree) | `/masters/locations` | `location.*` |
| S-115 | মৌজা তালিকা ও ফর্ম | `/masters/mouzas` | `mouza.*` |
| S-116 | সাধারণ সেটিংস | `/settings/general` | `settings.admin` |
| S-117 | সিরিয়াল নম্বরের নিয়ম | `/settings/sequences` | `settings.admin` |
| S-118 | ব্যাকআপ | `/admin/backups` | শুধু Super Admin |

**গুরুত্বপূর্ণ নিয়ম:**
- **লগইন:**
  - ইউজারনেম বা মোবাইল দিয়ে লগইন
  - পরপর ৫ বার ভুল হলে ১৫ মিনিট লক
  - প্রতিটি চেষ্টা (সফল/ব্যর্থ) লগে থাকবে
- **প্রথম লগইন:** পাসওয়ার্ড না বদলানো পর্যন্ত অন্য কোনো API কাজ করবে না।
- **পাসওয়ার্ড:** কমপক্ষে ৮ অক্ষর, অন্তত একটি অক্ষর ও একটি সংখ্যা। বদলালে অন্য সব ডিভাইস থেকে লগআউট।
- **ইউজার:**
  - নিজেকে নিষ্ক্রিয় করা যাবে না
  - শুধু Super Admin আরেকজনকে Super Admin বানাতে পারবে
- **Role:**
  - System Role ও ইউজার আছে এমন Role মোছা যাবে না
  - Super Admin-এর অনুমতি অপরিবর্তনীয়
- **Audit Log:**
  - শুধু পড়া যাবে, কেউ বদলাতে বা মুছতে পারবে না
  - পাসওয়ার্ড কখনো লগে যাবে না
- **Approval:**
  - নিজের অনুরোধ নিজে অনুমোদন নয়
  - প্রত্যাখ্যান বা ফেরত পাঠাতে কারণ বাধ্যতামূলক
  - নিয়ম বন্ধ থাকলে (বা পরিমাণ সীমার নিচে হলে) স্বয়ংক্রিয় অনুমোদন
- **মৌজা:** একই উপজেলায় JL নম্বর অনন্য।
- **সিরিয়াল নম্বর:** "পরের নম্বর" কমানো যাবে না।
- **ব্যাকআপ:**
  - প্রতিদিন রাত ২টায় স্বয়ংক্রিয়
  - ৩০ দিন রাখা হবে
  - gzip করা `.sql.gz`

---

## ৫. ফেজ ২ — স্ক্রিন স্পেসিফিকেশন

| কোড | স্ক্রিন | Route | অনুমতি |
|---|---|---|---|
| S-201 | কৃষক তালিকা | `/farmers` | `farmer.view`, `farmer.export` |
| S-202 | কৃষক যোগ/সম্পাদনা | `/farmers/new`, `/:id/edit` | `farmer.create` / `farmer.edit` |
| S-203 | কৃষকের প্রোফাইল (৭ ট্যাব) | `/farmers/:id` | `farmer.view` |
| S-204 | কৃষকের ডকুমেন্ট | প্রোফাইল ট্যাব | `farmer.view` / `farmer.edit` |
| S-205 | ডুপ্লিকেট পর্যালোচনা | `/farmers/duplicates` | `farmer.view` / `farmer.edit` |
| S-206 | কৃষক Merge | `/farmers/merge` | `farmer.edit` → `farmer.approve` |
| S-207 | খানা তালিকা ও বিস্তারিত | `/households` | `farmer.view` / `farmer.edit` |
| S-208 | সদস্যপদ আবেদন তালিকা | `/membership/applications` | `membership.*` |
| S-209 | সদস্যপদ আবেদন ফর্ম | `/membership/applications/new` | `membership.create` |
| S-210 | সদস্য তালিকা | `/members` | `member.view`, `member.export` |
| S-211 | সদস্যপদের অবস্থা পরিবর্তন (Modal) | — | `member.edit` → `member.approve` |
| S-212 | ভর্তি রেজিস্টার | `/members/admission-register` | `member.view`, `member.export` |
| S-213 | ভোটার তালিকা | `/members/voters` | `member.view` (তৈরি: `member.admin`) |
| S-214 | পাতওয়ারী তালিকা ও ফর্ম | `/masters/patwaris` | `patwari.*` |

### কৃষক ফর্মের ফিল্ড (S-202)

**ক. ব্যক্তিগত তথ্য**

| ফিল্ড | নিয়ম |
|---|---|
| নাম (বাংলা) | বাধ্যতামূলক |
| নাম (ইংরেজি) | ঐচ্ছিক |
| পিতার নাম | বাধ্যতামূলক |
| মাতার নাম, স্বামী/স্ত্রীর নাম | ঐচ্ছিক |
| লিঙ্গ | বাধ্যতামূলক |
| জন্মতারিখ | ঐচ্ছিক; বয়স ১৮-এর কম হলে সতর্কতা |
| NID | ১০/১৩/১৭ অঙ্ক, অনন্য |
| জন্ম নিবন্ধন নম্বর | NID না থাকলে |
| মোবাইল | `01XXXXXXXXX` |
| বিকল্প মোবাইল | ঐচ্ছিক |
| ছবি | সর্বোচ্চ ২MB, স্বয়ংক্রিয় compress |

**খ. ঠিকানা**

| ফিল্ড | নিয়ম |
|---|---|
| বিভাগ → জেলা → উপজেলা → ইউনিয়ন → গ্রাম | cascading; গ্রাম বাধ্যতামূলক |
| মৌজা | বাধ্যতামূলক, বাছাই করা গ্রাম অনুযায়ী |
| বাড়ি/পাড়া, ডাকঘর | ঐচ্ছিক |

**গ. খানা**

| ফিল্ড | নিয়ম |
|---|---|
| খানা | খুঁজে বাছাই অথবা নতুন |
| খানাপ্রধানের সাথে সম্পর্ক | খানা বাছাই করলে বাধ্যতামূলক |

**ঘ. অন্যান্য**

| ফিল্ড | নিয়ম |
|---|---|
| পেশা | ঐচ্ছিক |
| মন্তব্য | ঐচ্ছিক |

**সংরক্ষণের আগে ডুপ্লিকেট যাচাই:**
- একই NID → সংরক্ষণ **আটকে যাবে**।
- একই মোবাইল, অথবা একই নাম + পিতার নাম + গ্রাম → সতর্কবার্তা ও মিলে যাওয়াদের তালিকা। ইউজার বেছে নেবে: "আলাদা ব্যক্তি, সংরক্ষণ করুন" অথবা "আগেরজনকে খুলুন"।

### কৃষক প্রোফাইলের ট্যাব (S-203)

1. সারসংক্ষেপ
2. সদস্যপদ
3. ডকুমেন্ট
4. খানা
5. জমি (খালি জায়গা, পূরণ হবে ফেজ ৩-এ)
6. আর্থিক তথ্য (খালি জায়গা, পূরণ হবে ফেজ ৫–৭-এ)
7. ইতিহাস (Audit টাইমলাইন)

### সদস্যপদ আবেদন ফর্ম (S-209)

| ফিল্ড | নিয়ম |
|---|---|
| কৃষক | বাধ্যতামূলক; নন-মেম্বার ও সক্রিয় কৃষক |
| আবেদনের তারিখ | বাধ্যতামূলক; ভবিষ্যৎ তারিখ নয় |
| নমিনি (এক বা একাধিক) | নাম, সম্পর্ক, NID, মোবাইল, অংশ %; সবার অংশ যোগ করে ১০০% |
| প্রস্তাবক / সমর্থক | ঐচ্ছিক; সক্রিয় সদস্যদের মধ্য থেকে |
| ভর্তি ফি | Settings থেকে স্বয়ংক্রিয়; হাতে বদলালে কারণ বাধ্যতামূলক |
| ফি পরিশোধের অবস্থা | পরিশোধিত / বাকি |
| প্রাথমিক শেয়ার (কয়টি) | শুধু তথ্য; আসল শেয়ার হিসাব ফেজ ৬-এ |
| আবেদনপত্রের স্ক্যান | ঐচ্ছিক |
| স্বাক্ষর / টিপসই | ঐচ্ছিক |

- একজন কৃষকের একই সময়ে একটির বেশি অপেক্ষমাণ আবেদন নয়।
- চূড়ান্ত অনুমোদনের পর:
  - Member Number তৈরি হবে
  - কৃষকের ধরন "সদস্য" হবে
  - সদস্যপদের ইতিহাসে লাইন যোগ হবে
- ঐচ্ছিক: সভার সিদ্ধান্ত নম্বর ও তারিখ।
- **ভর্তি ফি:** এখন শুধু "গ্রহণ করা হয়েছে" হিসেবে লেখা থাকবে। ফেজ ৪–৫-এর পর Migration Job দিয়ে লেজারে যাবে।

### সদস্যপদের অবস্থা পরিবর্তন (S-211)

প্রতিটি কাজে দুই ধাপের অনুমোদন (Manager → President) লাগবে।

| কাজ | ফিল্ড |
|---|---|
| নিষ্ক্রিয় করা | কারণ, কার্যকর তারিখ |
| সক্রিয় করা | কারণ, কার্যকর তারিখ |
| সদস্যপদ বাতিল | কারণ (মৃত্যু/পদত্যাগ/বহিষ্কার/অন্যান্য), কার্যকর তারিখ, সভার সিদ্ধান্ত নম্বর |
| পুনর্বহাল | কারণ, পুনর্ভর্তি ফি |

- বাতিল হওয়া Member Number কখনো অন্য কাউকে দেওয়া হবে না।
- পুনর্বহাল হলে পুরোনো নম্বরই ফিরে আসবে।
- ফেজ ৫–৭-এর পর: সঞ্চয়, শেয়ার বা ঋণে টাকা বাকি থাকলে সদস্যপদ বাতিল করা যাবে না।

---

## ৬. ডেটাবেস ও API

### টেবিল

```
ফেজ ১: users, login_logs, roles, permissions, model_has_roles, role_has_permissions,
        personal_access_tokens, audit_logs, approval_rules, approval_requests,
        approval_steps, approval_comments, divisions, districts, upazilas, unions,
        villages, mouzas, mouza_village, settings, sequences, backups

ফেজ ২: farmers, farmer_documents, households, duplicate_dismissals,
        membership_applications, membership_nominees, members,
        membership_status_history, voter_lists, voter_list_items,
        patwaris, patwari_mouza_assignments

ফেজ ১২: water_connection_types, water_connections, water_bills, water_bill_penalties
        (রশিদ: receipts / receipt_items, module = 'water')
```

### API (ফেজ ১ — তৈরি হয়েছে)

```
POST   /api/auth/login                      (throttle 10/min)
POST   /api/auth/logout
GET    /api/public/settings | /api/public/logo
GET    /api/me ; POST /api/me ; POST /api/me/password ; POST /api/me/logout-all

GET|POST       /api/users ; GET|PUT /api/users/{id}
POST           /api/users/{id}/toggle-active | reset-password | force-logout
GET            /api/users/{id}/login-logs | activity | photo

GET|POST       /api/roles ; PUT|DELETE /api/roles/{id} ; POST /api/roles/{id}/duplicate
GET|PUT        /api/roles/{id}/permissions

GET            /api/audit-logs ; /api/audit-logs/meta ; /api/audit-logs/{id}

GET            /api/approvals?tab=mine|sent|all ; /api/approvals/pending-count
GET            /api/approvals/{id} ; POST /api/approvals/{id}/decide | comments
GET|PUT        /api/approval-rules[/{id}]

GET|POST       /api/locations/{divisions|districts|upazilas|unions|villages}
PUT            /api/locations/{level}/{id}
GET|POST       /api/mouzas ; GET|PUT /api/mouzas/{id}

GET|PUT        /api/settings ; POST /api/settings/logo
GET            /api/sequences ; PUT /api/sequences/{id}
GET|POST       /api/backups ; GET /api/backups/{id}/download
```

### API (ফেজ ১১–১২)

```
GET            /api/public/website ; /api/public/website/images/{name}     (লগইন ছাড়া)
GET|PUT        /api/settings/website ; POST /api/settings/website/images|files   (settings.admin)
POST           /api/public/website/messages                                 (লগইন ছাড়া; যোগাযোগের ফর্ম)
GET|PUT|DELETE /api/website-messages[/{id}]                                 (settings.admin)

GET            /api/water/meta | types | connections | connections-summary | connections/{id}
GET            /api/water/connections/{id}/dues | billing/preview?period=YYYY-MM
GET            /api/water/bills | bills/{id} | receipts | receipts/{id} | dues | funds   (water.view)
POST           /api/water/connections | billing | collect                              (water.create)
PUT|POST       /api/water/connections/{id} ; connections/{id}/status ;
               bills/{id}/cancel ; receipts/{id}/cancel                               (water.edit)
POST|PUT       /api/water/types[/{id}]                                                 (water.admin)
```

### Approval Engine ব্যবহার (পরের মডিউলগুলোর জন্য)

```php
// 1) config/erp.php → 'approval_handlers' => ['membership.admit' => MembershipAdmitHandler::class]
// 2) Handler implements App\Approvals\ApprovalHandler (approved / rejected / returned)
// 3) অনুরোধ পাঠানো:
app(ApprovalService::class)->submit('membership.admit', 'সদস্যপদ: করিম', $application, $payload);
```

---

## ৭. অগ্রগতি

### ফেজ ১

**Backend — ✅ সম্পন্ন**
- [x] Laravel 12 + Sanctum + spatie/laravel-permission, MySQL, `Asia/Dhaka`, CORS
- [x] Migration: users, login_logs, audit_logs, approvals, locations, mouzas, settings, sequences, backups
- [x] লগইন (ইউজারনেম/মোবাইল, বাংলা অঙ্ক), ৫ বার ভুলে লক, token মেয়াদ, প্রথম লগইনে পাসওয়ার্ড বদল
- [x] User CRUD, সক্রিয়/নিষ্ক্রিয়, পাসওয়ার্ড রিসেট, জোর করে লগআউট, লগইন ও কাজের ইতিহাস
- [x] Role CRUD, Duplicate, Permission Matrix (২৫ মডিউল × ৭ action), ১২টি Role-এর ডিফল্ট অনুমতি
- [x] Auditable trait — create/update/delete/restore স্বয়ংক্রিয় লগ, পাসওয়ার্ড বাদ
- [x] Approval Engine — বহু ধাপ, Maker≠Checker, কারণ বাধ্যতামূলক, Inbox, মন্তব্য, নিয়ম সম্পাদনা
- [x] Location (৮ বিভাগ + ৬৪ জেলা seed), মৌজা (JL নম্বর উপজেলায় অনন্য)
- [x] Settings, লোগো, Sequence (Farmer/Member/Application/Household)
- [x] ব্যাকআপ (mysqldump + gzip, দৈনিক cron, ৩০ দিন রাখা)
- [x] Feature test: ১৫টি পাস (Auth, Approval, Sequence, Sanctum guard-এ Role তালিকা)

**Frontend — ✅ সম্পন্ন**
- [x] Vite + React + TypeScript + Ant Design 6 + React Router + TanStack Query; বাংলা locale, Hind Siliguri ফন্ট
- [x] API client (Bearer token, 401-এ লগআউট, 422 ফিল্ড-এরর ফর্মে), Auth context, `Can` কম্পোনেন্ট
- [x] S-101 লগইন, প্রথম লগইনে বাধ্যতামূলক পাসওয়ার্ড বদল, S-103 প্রোফাইল
- [x] S-104 Layout — অনুমতি অনুযায়ী মেনু, অনুমোদন Badge, মোবাইলে Drawer মেনু
- [x] S-105/106/107 ইউজার তালিকা, ফর্ম, বিস্তারিত (লগইন ও কাজের ইতিহাস), পাসওয়ার্ড রিসেট, জোর করে লগআউট
- [x] S-108 Role তালিকা, S-109 Permission Matrix (সারি/কলাম একসাথে টিক)
- [x] S-110 Audit Log (Filter + আগের/পরের মান পাশাপাশি)
- [x] S-111/112/113 Approval Inbox, বিস্তারিত (ধাপ টাইমলাইন, মন্তব্য, সিদ্ধান্ত), নিয়ম সম্পাদনা
- [x] S-114 এলাকা (৫ কলামের cascading), S-115 মৌজা (JL নম্বর, গ্রাম সংযোগ)
- [x] S-116 সাধারণ সেটিংস ও লোগো, S-117 সিরিয়াল নম্বর, S-118 ব্যাকআপ
- [x] পেজ lazy-load (প্রথম লোড ~২৮০KB)
- [x] ব্রাউজার (Edge) দিয়ে পুরো flow যাচাই — console/HTTP error নেই

**Deployment — ✅ সম্পন্ন**
- [x] cPanel নির্দেশিকা (নিচে ৯ নম্বর অংশ), React Router-এর জন্য `.htaccess`, cron
- [x] লাইভ cPanel সার্ভারে ডিপ্লয় ও যাচাই — https://smartirrigation.click (২৩/০৯/২০২৬)

### ফেজ ২ — কৃষক, সদস্য ও পাতওয়ারী — ✅ সম্পন্ন
- [x] S-201/202/203 কৃষক তালিকা (Filter, Excel), যোগ/সম্পাদনা (ছবি স্বয়ংক্রিয় ছোট), প্রোফাইল (৭ ট্যাব, প্রিন্ট)
- [x] S-204 কৃষকের ডকুমেন্ট আপলোড — private storage, শুধু লগইন করা ইউজার দেখতে পারেন
- [x] S-207 খানা (Household) তালিকা, বিস্তারিত, খানাপ্রধান বদল, সদস্য যোগ/বাদ; কৃষক ফর্ম থেকে নতুন খানা
- [x] S-205 Duplicate Detection — একই NID আটকায়; একই মোবাইল বা একই গ্রামে নাম+পিতার নাম মিললে সতর্ক করে ("মোঃ/মোহাম্মদ", "মোছাঃ/মোসাম্মৎ" ইত্যাদি বানান-পার্থক্য উপেক্ষা করে); পর্যালোচনা স্ক্রিন ও "ডুপ্লিকেট নয়"
- [x] S-206 Farmer Merge — ফিল্ড ধরে বাছাই, ম্যানেজারের অনুমোদনের পর ডকুমেন্ট/সদস্যপদ/আবেদন/খানা স্থানান্তর
- [x] S-208/209 সদস্যপদ আবেদন (নমিনি ১০০%, প্রস্তাবক/সমর্থক, ভর্তি ফি — ভিন্ন হলে কারণ বাধ্যতামূলক, স্ক্যান/স্বাক্ষর) → Manager → President → Member Number
- [x] ফেরত আসা আবেদন সংশোধন করে আবার পাঠানো
- [x] S-210/211 সদস্য তালিকা (Excel), নিষ্ক্রিয়/সক্রিয়/বাতিল/পুনর্বহাল — দুই ধাপ অনুমোদন, পুনর্বহালে পুরোনো নম্বর ফেরত, Membership History টাইমলাইন
- [x] পুরোনো খাতার সদস্য নম্বর হুবহু এন্ট্রি (`member.admin`); নতুন নম্বর সর্বোচ্চ পুরোনো নম্বরের পর থেকে
- [x] S-212 ভর্তি রেজিস্টার (প্রিন্ট/PDF ব্রাউজারের প্রিন্ট দিয়ে, Excel)
- [x] S-213 ভোটার তালিকা (Snapshot, প্রিন্ট, Excel) ও Voter Audit (কে বাদ পড়লেন ও কেন)
- [x] S-214 পাতওয়ারী তালিকা, মৌজা দায়িত্ব ও দায়িত্বের ইতিহাস (বাদ দেওয়া মৌজার শেষ তারিখ থাকে)
- [x] Feature test: নতুন ১৬টি (মোট ৩১টি পাস); ব্রাউজারে পুরো flow যাচাই
- [x] সদস্য কার্ড প্রিন্ট — ফেজ ১০-এ সম্পন্ন (সমিতির নাম ও কার্ডের নোটসহ)
- [x] ভর্তি ফি লেজারে তোলা — ফেজ ৪-এ সম্পন্ন

> **নকশা থেকে পরিবর্তন:** আলাদা `farmer_merges` টেবিলের বদলে মার্জের পুরো রেকর্ড Approval Request (payload) ও Audit Log-এ থাকে; `patwari_mouza_history`-এর বদলে `patwari_mouza_assignments` (শুরু/শেষ তারিখসহ)।

### ফেজ ৩ — জমি, বর্গা ও Data Health — ✅ সম্পন্ন
- [x] জমির তথ্য: Land ID (`L-000001`), মৌজা, জরিপ (RS/BS/SA/CS), খতিয়ান, দাগ, পরিমাণ, ধরন, অবস্থা (চাষাধীন/পতিত/বিরোধপূর্ণ/নিষ্ক্রিয়)
- [x] পরিমাণ সবসময় শতকে সংরক্ষিত; ইনপুটে শতক/একর/বিঘা/কাঠা/হেক্টর; ১ বিঘা = কত শতক Settings থেকে (ডিফল্ট ৩৩)
- [x] জমির ধরন — আলাদা তালিকা (Settings → জমির ধরন), ফেজ ৫-এর সেচ রেটের ভিত্তি
- [x] মালিকানা — একাধিক মালিক, অংশ মিলে ১০০%; হস্তান্তরে পুরোনো মালিকানা শেষ তারিখসহ থাকে, কিছুই মুছে যায় না
- [x] চাষি সম্পর্ক — নিজ চাষ / বর্গা / লিজ, শর্ত ও মেয়াদসহ; নিজ চাষে চাষি অবশ্যই মালিক, বর্গায় মালিক চাষি হতে পারেন না
- [x] হস্তান্তরে চাষ স্বয়ংক্রিয় ঠিক থাকে: আগের মালিকের "নিজ চাষ" শেষ হয়; বর্গাচাষি মালিক হলে বর্গা শেষ হয়ে "নিজ চাষ" শুরু
- [x] একই মৌজা/জরিপ/খতিয়ান/দাগে জমি থাকলে সতর্কতা ("আলাদা অংশ" হলে নিশ্চিত করে সংরক্ষণ)
- [x] জমির History — মালিকানা ও চাষের টাইমলাইন + পরিবর্তনের লগ
- [x] জমি ↔ পাতওয়ারী — মৌজার বর্তমান দায়িত্ব থেকে; পাতওয়ারী তালিকায় দায়িত্বাধীন জমির সংখ্যা
- [x] কৃষক প্রোফাইলের "জমি" ট্যাব — মালিকানাধীন (অংশ অনুযায়ী মোট পরিমাণ) ও চাষ করা জমি, বর্তমান ও অতীত
- [x] Data Health — ১৩টি যাচাই (জমি ৯, কৃষক ৩, মৌজা ১) + ডুপ্লিকেট কৃষক; মৌজাভিত্তিক জমি/পরিমাণ/কৃষক/সমস্যার হিসাব; প্রতিটি সমস্যার তালিকা থেকে সরাসরি রেকর্ডে যাওয়া
- [x] কৃষক ও জমির প্রাথমিক CSV Import — Template, বাংলা/ইংরেজি কলাম, বাংলা অঙ্ক, "১.৫ একর"-এর মতো পরিমাণ, মালিক/চাষি Farmer ID/NID/সদস্য নং দিয়ে, পুরোনো সদস্য নম্বরসহ; প্রিভিউ → নিশ্চিত → Batch ID (Rollback ফেজ ১০-এ সম্পন্ন)
- [x] জমির তালিকা (Filter, মোট পরিমাণ, Excel), যোগ/সম্পাদনা, বিস্তারিত (প্রিন্ট)
- [x] Feature test: নতুন ৮টি (মোট ৩৯টি পাস); ব্রাউজারে পুরো flow যাচাই

### ফেজ ৩ক — দ্বিভাষিক (বাংলা/English) — ✅ সম্পন্ন
- [x] Topbar ও লগইন পাতায় বাংলা/English toggle; পছন্দ ইউজারের প্রোফাইলে (`users.locale`) সংরক্ষিত, নতুন ডিভাইসে নিজে থেকে চালু
- [x] Frontend-এর সব লেখা (৬৬৩টি) অনুবাদ-ব্যবস্থায়; antd ও dayjs locale ভাষা অনুযায়ী
- [x] English-এ ইংরেজি অঙ্ক ও তারিখ; বাংলায় বাংলা অঙ্ক (Settings অনুযায়ী)
- [x] Backend-এর বার্তা, validation error ও ফিল্ডের নাম দুই ভাষায় (২৯৩টি key); ভাষা আসে `X-Locale` header থেকে — ব্রাউজারের `Accept-Language` উপেক্ষা করা হয়, যাতে ইংরেজি ব্রাউজারে বাংলা ইউজারের বার্তা বদলে না যায়
- [x] মেনু, রোল, অনুমতির মডিউল, স্ট্যাটাস, জমির ধরন, অনুমোদনের নিয়ম, সিরিয়াল নম্বরের লেবেল দুই ভাষায়
- [x] English মোডে ইংরেজি নাম (কৃষক, ইউজার, সমিতি) থাকলে সেটাই আগে দেখায়
- [x] CSV export-এর শিরোনাম ভাষা অনুযায়ী
- [x] অনুবাদ বাদ পড়লে ধরার যাচাই-script: `npm run i18n:check` (frontend), `php scripts/i18n-check.php` (backend)
- [x] ৩টি নতুন test (মোট ৪২টি পাস); ব্রাউজারে English মোডে ২৭টি পাতা স্ক্যান — বাকি বাংলা শুধু ডেটা (নাম, গ্রাম, ইউজারের লেখা)
- [x] ফেজ ৪ থেকে প্রতিটি নতুন স্ক্রিন শুরু থেকেই দুই ভাষায় (নিয়ম নিচে)

> **দ্বিভাষিক কোড লেখার নিয়ম:**
> - **Frontend:** লেখা সবসময় `tx('বাংলা লেখা')` দিয়ে (`import { t as tx } from '.../lib/i18n'`), আর `src/locales/en.json`-এ ইংরেজি যোগ করুন। ভুলে গেলে `npm run i18n:wrap` নিজে মুড়ে দেয়, আর `npm run i18n:check` বাদ পড়াগুলো দেখায়।
> - **Backend:** বার্তা `__('বাংলা লেখা')` দিয়ে, `lang/en.json`-এ ইংরেজি। `php scripts/i18n-wrap.php` ও `php scripts/i18n-check.php` একইভাবে কাজ করে।
> - **ডেটা অনুবাদ হয় না:** নাম, গ্রাম, ইউজারের লেখা যেমন আছে তেমনই থাকে।
> - **ইনপুট চেনার লেখা মুড়বেন না:** Import-এর কলামের নাম, লিঙ্গ চেনার তালিকা, নামের prefix — এগুলো constant বা `SKIP_FUNCTIONS`-এ রাখুন।
> - **Settings:** সমিতির ইংরেজি নাম Settings-এ দিলে English মোডে সেটাই দেখাবে।

### ফেজ ৪ — Accounting Backbone, ক্যাশ ও ব্যাংক — ✅ সম্পন্ন
- [x] Chart of Accounts (সম্পদ/দায়/মূলধন/আয়/ব্যয়) seed — গাছের মতো তালিকা, গ্রুপে উপ-হিসাবের জের যোগ হয়ে দেখায়; নতুন হিসাব/উপ-হিসাব; সিস্টেম হিসাবের কোড/ধরন বদলানো যায় না, লেনদেন থাকলে মোছা যায় না
- [x] Journal Entry ও Journal Lines — ডেবিট = ক্রেডিট না হলে পাঠানো যায় না; Manager অনুমোদনের পর পোস্ট, ফেরত এলে সংশোধন করে আবার পাঠানো
- [x] ভাউচার নম্বর ধরন অনুযায়ী (JV/RV/PV/CV/OB), ভাউচার তালিকা (Filter, Excel), বিস্তারিত ও প্রিন্ট
- [x] পোস্ট হওয়া ভাউচার মোছা বা বদলানো যায় না — বাতিল (Reversal) হয় অনুমোদনের পর উল্টো ভাউচার দিয়ে
- [x] Posting Engine (`LedgerService`) — নগদ জমা/খরচ/স্থানান্তর ও ভর্তি ফি-র ডেবিট/ক্রেডিট নিয়ম এক জায়গায়
- [x] Cash Stream: সেচের নগদ, সমিতির নগদ, বিবিধ নগদ — আলাদা জের; এক খাতের টাকা অন্য খাতে শুধু স্থানান্তর দিয়ে
- [x] নগদ ও ব্যাংক অবস্থান — তারিখ অনুযায়ী প্রারম্ভিক জের, দিনের জমা, খরচ, সমাপনী জের; জের ছাড়িয়ে খরচ আটকায়
- [x] ব্যাংক অ্যাকাউন্ট (চলতি/সঞ্চয়ী/FDR — মেয়াদপূর্তি ও সুদের হার), জমা, উত্তোলন, স্থানান্তর, Bank Balance; ব্যাংক স্টেটমেন্ট ও মেলানো (Reconcile)
- [x] Opening Balance — চালুর দিনের জের; পার্থক্য নিজে থেকে "প্রারম্ভিক জের সমন্বয়" হিসাবে যায়
- [x] Accounting Period — প্রথম লেনদেনে মাস নিজে খোলে; মাস শেষ হলে বন্ধ করা যায়, বন্ধ মাসে এন্ট্রি আটকায়; কারণসহ আবার খোলা
- [x] General Ledger, Cash Book (নগদ/ব্যাংকে জমা/খরচ কলাম), Trial Balance — প্রিন্ট ও Excel
- [x] ভর্তি ফি-র লেজারে তোলার Migration Job (`php artisan accounting:post-admission-fees`); নতুন ভর্তিতে নিজে থেকে পোস্ট
- [x] অনুমতি: ক্যাশিয়ার শুধু নগদ, ব্যাংক ইউজার শুধু ব্যাংক; হিসাবরক্ষক সব হিসাব দেখেন
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test: নতুন ১০টি (মোট ৫২টি পাস); ব্রাউজারে পুরো flow ও English স্ক্যান যাচাই

### ফেজ ৫ — সেচ ও রশিদ ব্যবস্থা — ✅ সম্পন্ন
- [x] সেচের ধরন (Settings → সেচের ধরন) — রেটের ক্যাটাগরি; জমিতে সেচের ধরন বসানো যায়
- [x] মৌসুম (ফসল, শুরু, শেষ, পরিশোধের শেষ তারিখ, অবস্থা: পরিকল্পিত/চলমান/বন্ধ)
- [x] সেচের রেট — প্রতি শতক, সেচের ধরন × (ঐচ্ছিক) জমির ধরন × মৌসুম, কার্যকর তারিখ; Rate History; প্রতিটি নতুন/পরিবর্তিত রেট Manager অনুমোদনের পরই চালু
- [x] ইনভয়েস তৈরি — একক (জমির পাতা থেকেও) ও Bulk (মৌসুম/মৌজা ধরে), Billing Split Preview, বিলের হিসাব আগে দেখা; একই মৌসুমে একই জমিতে দ্বিতীয় ইনভয়েস আটকায়
- [x] নিজের জমি → কৃষকের নামে; বর্গা/লিজ → চাষির নামে; মালিক, পিতা, মৌজা, দাগ, খতিয়ান, পরিমাণ ইনভয়েসে Snapshot হিসেবে সংরক্ষিত
- [x] ইনভয়েসের সময়েই লেজারে পোস্ট (ডেবিট সেচ পাওনা / ক্রেডিট সেচ আয়); অপরিশোধিত ইনভয়েস বাতিল অনুমোদনসহ, উল্টো ভাউচার দিয়ে
- [x] Payment/Receipt Engine — নগদ/ব্যাংক/অন্যান্য, এক রশিদে একাধিক ইনভয়েস, আংশিক আদায়; আদায়ে ডেবিট সেচের নগদ বা ব্যাংক / ক্রেডিট সেচ পাওনা
- [x] রশিদ তালিকা ও প্রিন্টযোগ্য রশিদ (লোগো, কথায় টাকা, বর্গা হলে মালিকের নাম, আদায়ের পরের বকেয়া সংরক্ষিত, QR); QR স্ক্যানে পাবলিক যাচাই পাতা
- [x] রশিদ বাতিল — অনুমোদনের পর উল্টো ভাউচার, ইনভয়েসের বকেয়া ফিরে আসে; রশিদে "বাতিলকৃত" ছাপ
- [x] সেচ বকেয়া তালিকা (মৌসুম/মৌজা/মেয়াদোত্তীর্ণ Filter, CSV), কৃষকের সেচ হিসাব (Invoice History ও রশিদ)
- [x] পুরোনো রশিদ এন্ট্রি (Legacy নম্বর ও তারিখসহ)
- [x] Due Mismatch (ইনভয়েস ↔ রশিদ ↔ লেজার মেলানো), Rate Audit (রেট ছাড়া জমি, রেটের সাথে না মেলা ইনভয়েস, রেট পরিবর্তনের লগ)
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test: নতুন ৯টি (মোট ৬১টি পাস); ব্রাউজারে ইনভয়েস → আদায় → রশিদ → বাতিল → লেজার মিল পুরো flow ও English স্ক্যান যাচাই

### ফেজ ৬ — সঞ্চয় ও শেয়ার — ✅ সম্পন্ন
- [x] সঞ্চয় হিসাব — প্রতি সদস্যে ১টি সাধারণ সঞ্চয় (শুধু সক্রিয় সদস্য), স্বয়ংক্রিয় হিসাব নম্বর (SAV-), Opening Balance (অনুমোদনসহ)
- [x] জমা (সাথে সাথে পোস্ট), উত্তোলন (সবসময় অনুমোদনের পর; অপেক্ষার সময় টাকা আটকে থাকে), সমন্বয় (কারণ ও বিপরীত হিসাবসহ, অনুমোদনের পর)
- [x] সঞ্চয় জমা/উত্তোলনের প্রিন্টযোগ্য রশিদ (কথায় টাকা), লেনদেন বাতিল অনুমোদনসহ উল্টো ভাউচার দিয়ে; Savings History (Filter, Excel)
- [x] Member Statement — প্রতিটি লেনদেন/দৈনিক/মাসিক/বার্ষিক, তারিখের সীমা, প্রারম্ভিক ও সমাপনী জের, প্রিন্ট ও Excel
- [x] সঞ্চয়ের মুনাফা বণ্টন — প্রতি সদস্যের মুনাফা ম্যানুয়াল লেখা (বা % দিয়ে একসাথে বসানো) → অনুমোদন → সঞ্চয়ে জমা ও লেজারে পোস্ট
- [x] Savings Audit — সদস্যদের মোট জের ↔ লেজার (২২০০) মিল, প্রতিটি হিসাবের লেনদেন-যোগফল যাচাই
- [x] শেয়ার হিসাব (SHR-), শেয়ার ক্রয়, Opening Share — শুধু টাকার অঙ্কে
- [x] শেয়ার হস্তান্তর (অনুমোদনের পর; প্রাপকের হিসাব না থাকলে নিজে খোলে), সমন্বয়
- [x] Share Capital Statement (সদস্য বিবরণী) ও শেয়ার মূলধন তালিকা
- [x] লভ্যাংশ বণ্টন — ভিত্তি তারিখের শেয়ার জের অনুযায়ী আনুপাতিক; অনুমোদনের পর সদস্যের সঞ্চয় হিসাবে জমা
- [x] Share Capital Reconciliation — শেয়ার জের ↔ লেজার (৩২০০)
- [x] নিজের পাঠানো অনুরোধ নিজে অনুমোদন করা যায় না; সব নতুন স্ক্রিন বাংলা/English-এ; Feature test: নতুন ৬টি (মোট ৬৭টি পাস); ব্রাউজারে জমা → উত্তোলন → শেয়ার ক্রয় → হস্তান্তর → মুনাফা → লভ্যাংশ পুরো flow — Statement-এর সমাপনী জের = হিসাবের জের, অডিটে লেজারের সাথে পার্থক্য ০

### ফেজ ৭ — ঋণ — ✅ সম্পন্ন
- [x] Loan Product — ধরন (কৃষি/ব্যবসায়িক/সাধারণ/জরুরি), সর্বোচ্চ সীমা, বার্ষিক সুদ (Flat/Declining), কিস্তির ধরন (মাসিক/সাপ্তাহিক/ত্রৈমাসিক-মৌসুমি/এককালীন — ফসল ওঠার পর), কিস্তির সংখ্যা/মেয়াদ, জরিমানার হার ও ছাড়ের দিন, প্রয়োজনীয় জামিনদার; ফর্মেই নমুনা কিস্তির তালিকা
- [x] ঋণসীমা = সর্বোচ্চ সীমা ও (গুণিতক × সঞ্চয়+শেয়ার) — যেটি কম; প্রতি সদস্যে একটিই চলমান/অপেক্ষমাণ ঋণ
- [x] আবেদন → Pending → অনুমোদন (নিজে নিজের অনুমোদন নয়) → বিতরণ (নগদ/ব্যাংক, তহবিলে টাকা যাচাই) → কিস্তি → সমাপ্ত; অনুমোদিত আবেদন বিতরণের আগে বাতিল করা যায়
- [x] জামিনদার — সক্রিয় সদস্য হতে হবে, ঋণগ্রহীতা নিজে নয়, একজন সর্বোচ্চ কতটি চলমান ঋণের জামিনদার হবেন তা সেটিংসে
- [x] বিতরণের দিন থেকে স্বয়ংক্রিয় কিস্তির তালিকা — প্রতি কিস্তিতে আসল ও সুদ আলাদা; প্রথম কিস্তির তারিখ চাইলে হাতে দেওয়া যায়
- [x] জরিমানা — মেয়াদোত্তীর্ণ কিস্তির বকেয়ার উপর মাসিক %, ছাড়ের দিনের পর দিন হিসাবে
- [x] ঋণ পরিশোধ — ভাগের ক্রম জরিমানা → সুদ → আসল; প্রিন্টযোগ্য রশিদ (ভাগসহ, কথায় টাকা); সর্বশেষ জমা বাতিল অনুমোদনসহ উল্টো ভাউচার দিয়ে
- [x] লেজারে আসল (১৩৩০ ঋণ প্রাপ্য), সুদ আয় (৪৩০০) ও জরিমানা আয় (৪৪০০) আলাদা হিসাবে
- [x] Loan Statement (প্রিন্ট/Excel), Loan Due (তারিখভিত্তিক, আগামী N দিনের কিস্তিসহ), Loan History ও পরিশোধের তালিকা (Filter, Excel)
- [x] Overdue Aging (১–৩০ / ৩১–৯০ / ৯০+) — বাকেট অনুযায়ী সারাংশ ও তালিকা
- [x] ঋণ অডিট — কিস্তির তালিকার আসল বাকি ↔ লেজার (১৩৩০), পরিশোধ ↔ কিস্তি, ভাউচার যাচাই; চলমান ঋণ থাকলে সদস্যপদ বাতিল করা যায় না
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test: নতুন ৪টি (মোট ৭১টি পাস); ব্রাউজারে ধরন → আবেদন → অনুমোদন → বিতরণ → কিস্তি → রশিদ পুরো flow — Statement-এর সমাপনী = আসল বাকি, অডিটে লেজারের সাথে পার্থক্য ০
- [x] **সহজ ঋণ মডিউল (০১/১০/২০২৬, সমিতির সিদ্ধান্তে):**
  - মেনু ১১ → ৬টি: ঋণের তালিকা (ট্যাব: সব / অনুমোদনের অপেক্ষায় / বিতরণ বাকি / চলমান / পরিশোধিত), নতুন ঋণ, কিস্তি আদায়, বকেয়া ঋণ, জামিনদার, ঋণের প্ল্যান।
  - এক ঋণের সব তথ্য এক পেজে ট্যাবে: সারসংক্ষেপ, কিস্তিসূচি, পরিশোধের ইতিহাস, জামিনদার। পুরোনো "ঋণের বিস্তারিত / কিস্তিসূচি / কিস্তি" লিংক তালিকায় নিয়ে যায়।
  - প্ল্যানের ফর্মে মূল ঘর ৬টি: নাম, সর্বোচ্চ ঋণ, সুদ, কিস্তির ধরন ও সংখ্যা, জরিমানা। কোড আপনা-আপনি বসে (LP-01…); বাকিগুলো "উন্নত সেটিংস"-এ।
  - নতুন প্ল্যানে সুদ শুধু ফ্ল্যাট। কিস্তির ধরন ৪টিই থাকছে: মাসিক, সাপ্তাহিক, ত্রৈমাসিক, এককালীন।
  - জরিমানা: প্রতিটি দেরি কিস্তিতে একবারই — নির্দিষ্ট টাকা, অথবা কিস্তির %। পুরোনো ঋণগুলো আগের দিন-হিসাবের নিয়মেই চলে।
  - নতুন ঋণের ফর্মে সাথে সাথে দেখায়: প্রতি কিস্তি কত, কয়টি, মোট সুদ ও মোট ফেরত।
  - "কিস্তি আদায়" এক স্ক্রিনে: সদস্য খুঁজলেই "কিস্তি + জরিমানা = আজ দিতে হবে" (কিছু বাকি না থাকলে পরের কিস্তি)। টাকা লিখে আদায় করলেই রশিদ।
  - অনুমোদন ও বিতরণ আগের মতোই আলাদা ধাপ; একজন সদস্যের একটাই চলমান ঋণ।

### ফেজ ৮ — Combined Payment, Day Reconciliation, QR ও সম্পদ — ✅ সম্পন্ন
- [x] Combined Payment — এক রশিদে ঋণ → সেচ → শেয়ার (ক্রম Settings-এ), বাকি টাকা সঞ্চয়ে; আদায়ের সময় হাতে ভাগ বদলানো যায়; ন্যূনতম শেয়ার মূলধন Settings-এ; বাতিল = অনুমোদন + সব খাত একসাথে রিভার্স; সমন্বিত রশিদ প্রিন্ট ও QR যাচাই
- [x] Day Reconciliation — খাতভিত্তিক প্রারম্ভিক + আদায় − প্রদান = প্রত্যাশিত, নোট গণনা, গরমিলে কারণ বাধ্যতামূলক; বন্ধ দিনে নগদ লেনদেন নিষিদ্ধ; পুনরায় খুলতে অনুমোদন; বন্ধ দিনের রেজিস্টার (Cash Audit)
- [x] Bank Reconciliation — মাসিক; স্টেটমেন্ট লাইন পেস্ট, স্বয়ংক্রিয়/হাতে মিল, ব্যাংকের লেনদেন থেকে ভাউচার, মিলকরণ বিবরণী, চূড়ান্ত করলে লক
- [x] QR — কৃষক, সদস্য, জমি, রশিদ, সমন্বিত রশিদ, সম্পদ; রশিদের QR লগইন ছাড়া যাচাই, বাকিগুলো লগইনসহ; ক্যামেরা স্ক্যানার ও কোড লিখে খোঁজা; প্রতিটি স্ক্যানের ইতিহাস
- [x] Asset Registry — কোড, নাম, শ্রেণি (আয়ুষ্কাল ও অবশিষ্ট মূল্যের ডিফল্টসহ), ক্রয়ের তারিখ ও মূল্য, অবস্থান, দায়িত্বপ্রাপ্ত, বর্তমান মূল্য, অবস্থা; CSV
- [x] সম্পদ ক্রয় (নগদ/ব্যাংক/বাকি ভাউচার), পূর্বের সম্পদ ও অনুদান, Stock, স্থানান্তর, স্থাপন — সব চলাচলের ইতিহাস
- [x] রক্ষণাবেক্ষণের সময়সূচি (পুনরাবৃত্তিসহ), মেরামতে পাঠানো ও শেষ করা, মেরামত খরচের ভাউচার
- [x] অবচয় — সরল রেখা পদ্ধতি, মাসিক; বাদ পড়া মাস ক্রমানুসারে; বন্ধ হিসাবকালে বাদ
- [x] বিক্রয় ও বাতিল — অনুমোদনের পর লাভ/ক্ষতির ভাউচার
- [x] Asset Dashboard; Stock / Installation / Repair / Sales মেন্যু-ভিউ
- [x] Sidebar হুবহু ১৫-গ্রুপ মেন্যু (সব আইটেম; অতৈরি আইটেম "শীঘ্রই আসছে" পাতায় ফেজ ও বিকল্প লিংকসহ); Hand Cash, Cash Audit, Pending/Approved Loans, Opening Cash Balance, Land/Loan Lookup, Permissions
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test মোট ৭৭টি পাস; ব্রাউজারে সব মেন্যু আইটেম, সম্পদ, সমন্বিত আদায়, QR ও দিন বন্ধের flow

### ফেজ ৯ — রিপোর্ট, ড্যাশবোর্ড, Integrity Scan ও SMS — ✅ সম্পন্ন (লাইভ)
- [x] কৃষক/সদস্য রিপোর্ট: Farmer, Member, Non-member, Member History, Household, Voter
- [x] জমি রিপোর্ট: Land, Owner, Cultivator, Borga, Land History, মৌজাভিত্তিক, ধরনভিত্তিক
- [x] সেচ রিপোর্ট: Invoice, Collection, Due, Season, Rate, Cultivation History
- [x] সঞ্চয় রিপোর্ট: Collection, Statement, Balance
- [x] ঋণ রিপোর্ট: Loan, Disbursement, Installment Collection, Due
- [x] হিসাব রিপোর্ট: Cash Book, Ledger, Trial Balance, আয়-ব্যয়, Balance Sheet, Cash Flow, Bank Reconciliation
- [x] সব রিপোর্টে ব্রাউজারের Print → PDF (বাংলা ফন্টসহ) ও Excel Export
- [x] ড্যাশবোর্ড: ১২টি KPI, ৩০ দিনের চার্ট, সাম্প্রতিক লেনদেন, Pending Approval, আজকের আদায়/পেমেন্ট, সতর্কতা
- [x] রাতের Integrity Scan (জমি/কৃষকের তথ্য, ভাউচার পোস্টিং, মডিউল বনাম খতিয়ান) — প্রতি রাত ১:৩০-এ, হাতেও চালানো যায়
- [x] Ledger Integrity (মডিউল বনাম লেজার)
- [x] SMS (যেকোনো HTTP গেটওয়ে): Settings, Template, Log, OTP, পেমেন্ট নিশ্চিতকরণ, বকেয়া/ঋণ/সেচ রিমাইন্ডার, সঞ্চয় নিশ্চিতকরণ
- [x] SMS দিয়ে পাসওয়ার্ড রিসেট (S-102)
- [x] Cash Book & Ledger: সেচ ও সমিতির নগদ বিবরণী, আয়-ব্যয় ক্যাশ বই, Export Audit
- [x] Accounting: Financial Summary, Source vs Ledger, Irrigation Cash & Bank, Payment Reconciliation, Financial Year
- [x] Public Payment Requests (`/pay` — বিকাশ/নগদে পাঠিয়ে লগইন ছাড়া জমা → ক্যাশিয়ার যাচাই → রশিদ ও SMS)
- [x] Deleted Farmers (পুনরুদ্ধার), Owner & Cultivator / Borga / Land Transfer তালিকা, Asset Reports
- [x] Season / Land-Type Lookup, Category Rates ম্যাট্রিক্স, Guarantors তালিকা, Voter History ও Voter Audit
- [x] Receipt Serial Admin (রশিদ বই/সিরিয়াল বরাদ্দ, ফাঁক ও ডুপ্লিকেট)
- [x] Financial Year বন্ধ (আয়-ব্যয় শূন্য করে পুঞ্জীভূত উদ্বৃত্তে স্থানান্তর)
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test মোট ৮৭টি পাস; ব্রাউজারে সব মেন্যু, সব রিপোর্ট, Excel ডাউনলোড, স্ক্যান, রশিদ বই, SMS, অর্থবছর, অনলাইন জমা ও পাসওয়ার্ড রিসেটের flow

### ফেজ ১০ — Import/Migration, UAT ও Go-Live — ✅ সফটওয়্যার সম্পন্ন (লাইভ)
- [x] Import Wizard — আপলোড (Excel .xlsx / CSV) → কলাম মেলানো (নিজে অনুমান) → যাচাই → ভুলের রিপোর্ট (ডাউনলোড) → Preview → নিশ্চিত → Import → Audit; বাংলা অঙ্ক, "১২,৫০০", দিন/মাস/বছর
- [x] Import: কৃষক, জমি, সঞ্চয় ও শেয়ারের প্রারম্ভিক জের, চলমান ঋণ (বকেয়া আসল/সুদসহ কিস্তিসূচি), পুরোনো সেচ বকেয়া, পুরোনো রশিদ — প্রতিটির Template; পুরোনো খাতা, Excel ও অন্য সফটওয়্যারের export তিনটিই চলে
- [x] কৃষক Import-এ কৃষকের ফর্মের সব ঘর (১৩/১২/২০২৬) — স্বামী/স্ত্রী, বৈবাহিক অবস্থা, জন্ম তারিখ, জন্ম নিবন্ধন, বিকল্প মোবাইল, ইমেইল, ডাকঘর, পোস্ট কোড, পেশা, দ্বিতীয় পেশা, শিক্ষা, রক্তের গ্রুপ, কৃষকের ধরন, মন্তব্য; Template-এ এগুলোর drop-down ও নির্দেশনা; "কৃষি", "SSC", "বর্গা", "b +ve"-এর মতো লেখাও বোঝে
- [x] টাকার Import চালুর তারিখে "প্রারম্ভিক জের সমন্বয়" (Opening Balance Equity) হিসাবের বিপরীতে লেজারে পোস্ট
- [x] Import Batch ও Rollback — অ্যাডমিনের আবেদন → অন্য অ্যাডমিনের অনুমোদন; Import-এর পরে লেনদেন হয়ে থাকলে আটকায় ও কারণ দেখায়; Import Audit পাতা (Filter, বাদ পড়া সারি, কলাম মেলানো)
- [x] নকশা: লোগো, স্বাক্ষর, সিল, ব্র্যান্ড রং, লেটারহেড, ফুটার; রশিদের কাগজ (A4/A5/থার্মাল), ১/২ কপি, QR ও বকেয়া দেখানো; সদস্য কার্ড (সমিতির নাম ও নোট)
- [x] License — RSA স্বাক্ষরিত কী, ইনস্টলেশন আইডিতে বাঁধা; মেয়াদের ৩০ দিন আগে সতর্কতা, শেষ হলে শুধু-দেখা (Read-only) অবস্থা; সুপার অ্যাডমিন নতুন কী বসান; সিস্টেমের তথ্য (ভার্সন, ডিস্ক, শেষ ব্যাকআপ, cron)
- [x] Branding & Logo, Receipt Settings, System Preferences (ডিফল্ট ভাষা, পাতার সারি, নিষ্ক্রিয় লগআউট, চালুর তারিখ) আলাদা পাতায় — ১৫-গ্রুপ মেন্যুর সব ১০৯টি পাতা চালু
- [x] নিরাপত্তা পর্যালোচনা — নতুন সব route-এ অনুমতি, ছবি/স্বাক্ষর private storage-এ, License ও SMS কী ব্রাউজারে যায় না; লাইভে OPcache, config/route cache
- [x] Role-ভিত্তিক বাংলা ব্যবহার-নির্দেশিকা — [docs/user-guide.md](docs/user-guide.md)
- [x] UAT, Parallel Run ও Go-Live চেকলিস্ট — [docs/go-live-checklist.md](docs/go-live-checklist.md)
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test মোট ৯৬টি পাস; ব্রাউজারে Import → Audit → Rollback আবেদন → অনুমোদন, রশিদ ২ কপি, লাইসেন্স (জাল কী আটকায়), English ও মোবাইল স্ক্যান
- [x] নতুন ড্যাশবোর্ড ও লেআউট (অনুমোদিত নকশা অনুযায়ী) — গাঢ় নীল সাইডবার (লোগো, ট্রি-লাইন সাবমেন্যু, সদস্য আবেদনের ব্যাজ), উপরে কৃষক/জমির খোঁজ, নোটিফিকেশন ও ব্যবহারকারী; ১৩টি KPI (গত মাস/মৌসুমের তুলনায় %), ৪০ দিনের দৈনিক আদায় চার্ট, এই মৌসুমের আদায় বনাম বকেয়া ডোনাট, সাম্প্রতিক লেনদেন, অপেক্ষমাণ অনুমোদন ও গুরুত্বপূর্ণ সতর্কতা (৩০ দিনের বেশি সেচ বকেয়া, ঋণ কিস্তি, সদস্য আবেদন, সঞ্চয় উত্তোলন, ব্যাংক মিলকরণ, সম্পদ রক্ষণাবেক্ষণ); বাংলা/English ও মোবাইল; Dashboard feature test
- [x] নতুন কৃষক তালিকা (অনুমোদিত নকশা অনুযায়ী) — ব্রেডক্রাম্ব; কৃষক যোগ/ইমপোর্ট/বাল্ক কার্ড/আরও বোতাম; ৫টি সারাংশ কার্ড (মোট, সদস্য %, নন-মেম্বার %, অপেক্ষমাণ সদস্যপদ, মোট জমি একরে); মৌজা, সদস্য অবস্থা, পেশা ও জমির মালিক ফিল্টার (আরও ফিল্টারে এলাকা ও সক্রিয়/নিষ্ক্রিয়); ছবি, মোট জমি, সদস্য নং ও অবস্থা ট্যাগসহ টেবিল, এক্সপোর্ট, কলাম দেখানো/লুকানো, নির্বাচিতদের QR সদস্য কার্ড একসাথে প্রিন্ট; feature test
- [x] নতুন কৃষক প্রোফাইল (অনুমোদিত নকশা অনুযায়ী) — ছবি, পরিচিতি ও QR; মোট জমি/সেচ বকেয়া/সঞ্চয়/ঋণ স্থিতি কার্ড; ১১টি ট্যাব (ওভারভিউ, ব্যক্তিগত তথ্য, সদস্যপদ, জমি ও চাষ, সেচ, সঞ্চয়, ঋণ, শেয়ার, পেমেন্ট, ডকুমেন্ট, ইতিহাস); ব্যক্তিগত ও সদস্যপদের তথ্য (ভর্তি ফি, প্রাথমিক/মোট শেয়ার, ভোটাধিকার), ছবি ও ডকুমেন্ট, জমির তালিকা, সেচ/সঞ্চয়/ঋণ/শেয়ার সারাংশ; কৃষকের ইমেইল ঘর; সেটিংসে প্রতি শেয়ারের মূল্য; feature test
- [x] নতুন সাধারণ সেটিংস (অনুমোদিত নকশা অনুযায়ী) — সব সেটিংস পাতায় একই শিরোনাম ও ট্যাব (সাধারণ, ব্র্যান্ডিং ও লোগো, রশিদ, অর্থবছর, SMS, সিস্টেম পছন্দসমূহ, লাইসেন্স); সমিতির তথ্য (ধরন, যোগাযোগের ব্যক্তি, পদবি, ইমেইল, মোবাইল), লোগো আপলোড/প্রিভিউ/সরানো, প্রিন্টের ঠিকানা (রশিদ ও রিপোর্টে ছাপা হয়), ডিফল্ট এলাকা ও মৌজা (নতুন কৃষকের ফর্মে আগে থেকে বসে), দাপ্তরিক ফোন/ইমেইল/ওয়েবসাইট, তারিখের ফরম্যাট, ভাষা ও মুদ্রা; সদস্যপদ/জমি/ঋণ/পেমেন্টের নিয়ম সিস্টেম পছন্দসমূহে সরানো হয়েছে; feature test
- [x] নতুন কৃষক যোগ/সম্পাদনা ফর্ম (অনুমোদিত নকশা অনুযায়ী) — সদস্যপদের বিকল্প (নন-মেম্বার বা পুরোনো খাতার সদস্য নম্বরসহ বিদ্যমান সদস্য, শুধু member.admin), ব্যক্তিগত তথ্য, ঠিকানা (পোস্ট কোডসহ), ছবি ও সহায়ক ডকুমেন্ট (NID সামনে/পেছনে, অন্যান্য) একই সাথে সংরক্ষণ, অতিরিক্ত তথ্য (রক্তের গ্রুপ, শিক্ষা, কৃষকের ধরন), পরিবারের সদস্যের তালিকা, খানা; সংরক্ষণের পর সদস্যপদের আবেদন খোলার বিকল্প; প্রোফাইলে নতুন তথ্য দেখায়; feature test
- [x] নতুন সদস্যপদ আবেদন ফর্ম (অনুমোদিত নকশা অনুযায়ী) — ৪ ধাপের অগ্রগতি, কৃষক বাছাই ও বিবরণ কার্ড, সদস্যপদের বিবরণ (ভর্তি ফি, প্রতি শেয়ারের মূল্য × শেয়ার সংখ্যা = মোট টাকা, পেশা/শিক্ষা/রক্তের গ্রুপ কৃষকের প্রোফাইলে যায়, মন্তব্য), নমিনি ও প্রস্তাবক, সহায়ক ডকুমেন্ট (NID কৃষকের ডকুমেন্টে, ছবি কৃষকের ছবিতে, স্বাক্ষরিত ফর্ম ও স্বাক্ষর আবেদনে), ফি সারাংশ, গুরুত্বপূর্ণ তথ্য ও প্রিভিউ; খসড়া বা সরাসরি জমা; feature test
- [x] নতুন সদস্যপদ আবেদন তালিকা (অনুমোদিত নকশা অনুযায়ী) — ৫টি সারাংশ কার্ড (মোট, অপেক্ষমাণ, অনুমোদিত, প্রত্যাখ্যাত, ভর্তি ফি বাকি), অবস্থা/পেমেন্ট/মৌজা/তারিখ ফিল্টার, ছবি-সহ টেবিল ও Excel; 👁 বোতামে আবেদনের পাতা খোলে (ব্যবহারকারীর অনুরোধে নিচের বিবরণ প্যানেল সরানো হয়েছে); feature test
- [x] নতুন সদস্য তালিকা (অনুমোদিত নকশা অনুযায়ী) — ৪টি সারাংশ কার্ড (মোট, সক্রিয়, নিষ্ক্রিয়, এই মাসের নতুন; গত মাসের তুলনায় %), অবস্থা/শিক্ষা/মৌজা/পেশা/যোগদানের তারিখ ফিল্টার, ছবি (না থাকলে নামের আদ্যক্ষর), শিক্ষা ও পেশাসহ টেবিল, কলাম দেখানো/লুকানো, প্রথম/শেষ পাতার বোতাম; সদস্য যোগ (আবেদন বা পুরোনো খাতা) ও এক্সপোর্ট মেনু; অবস্থা পরিবর্তন আগের মতো অনুমোদনসহ; feature test
- [x] নতুন ভোটার তালিকা (অনুমোদিত নকশা অনুযায়ী) — ভোটার তালিকা বাছাই, ৪টি কার্ড (মোট, সক্রিয়, নিষ্ক্রিয়/বাদ পড়া, নতুন; আগের তালিকার তুলনায় %), ভোটার/সদস্যপদের অবস্থা, মৌজা, শিক্ষা, পেশা ও যোগদানের তারিখ ফিল্টার; নতুন তালিকা তৈরি, Excel (ভোটার ও বাদ পড়া), স্বাক্ষরসহ প্রিন্ট; feature test
- [x] নতুন কৃষক মার্জ পাতা (অনুমোদিত নকশা অনুযায়ী) — উৎস ও লক্ষ্য কৃষক খুঁজে বাছাই, তথ্য মিলিয়ে প্রতিটি ঘরের চূড়ান্ত মান বাছাই, স্বয়ংক্রিয় বাছাই, সংশ্লিষ্ট তথ্য স্থানান্তর (জমি ও সেচের রেকর্ড বাছাইযোগ্য; সঞ্চয়, ঋণ, ভোটার সদস্যপদের সাথে যায়; পরিবারের তথ্যও যায়), প্রিভিউ ও মার্জের ইতিহাস; feature test
- [x] নতুন মুছে ফেলা কৃষক পাতা (অনুমোদিত নকশা অনুযায়ী) — মুছার কারণ কোডসহ (ডুপ্লিকেট, ভুল তথ্য, কৃষক নন, অন্যান্য; মার্জ হওয়া রেকর্ডও এখানে), ৪টি কার্ড, তারিখ/মুছেছেন/মৌজা/কারণ ফিল্টার, পুনরুদ্ধার ও স্থায়ীভাবে মুছা (অন্য রেকর্ড যুক্ত থাকলে নিষেধ), Excel; কৃষক তালিকা থেকে কারণসহ মুছার ব্যবস্থা; feature test
- [x] নতুন পাটোয়ারী তালিকা (অনুমোদিত নকশা অনুযায়ী) — ৪টি কার্ড, অবস্থা/জেলা/উপজেলা/মৌজা ফিল্টার, জেলা-উপজেলা দায়িত্বপ্রাপ্ত মৌজা থেকে, যোগদানের তারিখ = প্রথম দায়িত্বের তারিখ, ছবি যুক্ত কৃষকের ছবি থেকে; বিস্তারিত ও দায়িত্বের ইতিহাস; feature test
- [x] নতুন মৌজা ব্যবস্থাপনা পাতা (অনুমোদিত নকশা অনুযায়ী) — ৪টি কার্ড (মৌজা, কৃষক, জমির রেকর্ড, জমির পরিমাণ), জেলা/উপজেলা/পাটোয়ারী ফিল্টার, প্রতিটি মৌজার পাটোয়ারী, কৃষক ও জমির হিসাব, Excel ও প্রিন্ট; feature test
- [x] নতুন জমির প্রোফাইল (অনুমোদিত নকশা অনুযায়ী) — জমির নং/দাগ/খতিয়ান/মালিকের নাম দিয়ে খোঁজা, জমির সারাংশ, প্রতীকী নকশা (GPS সীমানা এখনো সংরক্ষিত হয় না), মালিক ও বর্তমান চাষির কার্ড, ৮টি ট্যাব (সাধারণ, মালিকানা, চাষ, বর্গা/লিজ, সেচ ইনভয়েস, ইতিহাস, ডকুমেন্ট, সংশ্লিষ্ট কৃষক); নতুন: জমির ডকুমেন্ট (খতিয়ান, নকশা, নামজারি, দলিল) আপলোড/দেখা/ডাউনলোড ও নোট; সেচকৃত জমি = সর্বশেষ মৌসুমের ইনভয়েসের পরিমাণ; feature test
- [x] জমি মেন্যুর বাকি পাতা একই নকশায় (নিজস্ব স্যাম্পল ছাড়া, আগের অনুমোদিত পাতার ধাঁচে) — মালিক ও চাষি (কৃষকভিত্তিক, মালিক/চাষি সুইচ), বর্গা / লিজ চাষ (চলমান ও শেষ, মেয়াদ), জমি হস্তান্তর (আগের → নতুন মালিক, অংশ বদল/পূর্ণ হস্তান্তর), জমির ইতিহাস (সব জমির পরিবর্তনের লগ), জমির ধরন (জমির সংখ্যা ও পরিমাণসহ), জমির রিপোর্ট (সারসংক্ষেপ, মৌজা/ধরন/অবস্থা অনুযায়ী বার, সব জমির রিপোর্ট এক পাতায়); প্রতিটিতে ৪টি কার্ড, ফিল্টার ও Excel/CSV/প্রিন্ট; `/api/land-register/*`; feature test
- [x] নতুন জমির তালিকা (অনুমোদিত নকশা অনুযায়ী) — ৪টি কার্ড (জমির রেকর্ড, মালিক, মোট একর, মৌজা), দুই সারির ফিল্টার (খোঁজা, মৌজা, উপজেলা, জেলা, জমির ধরন, মালিকানার ধরন একক/যৌথ, চাষের অবস্থা, বর্গা/লিজ, একরে পরিমাণের পরিসর), মালিকের ছবি, রঙিন জমির ধরন, নিজে চাষ করলে "নিজে", কলাম, প্রিন্ট, Excel ও ইমপোর্ট; `/api/lands/summary`; feature test
- [x] নতুন জমি যোগ / সম্পাদনার ফর্ম (অনুমোদিত নকশা অনুযায়ী) — মৌলিক তথ্য, অবস্থান (জেলা/উপজেলা/ইউনিয়ন মৌজা থেকে, গ্রাম, পাটোয়ারী, অক্ষাংশ-দ্রাঘিমাংশ ফোনের GPS দিয়ে, ঠিকানা), পরিমাণ (একর ও বর্গফুট, সেচকৃত ও সেচহীন), মালিক (একক বা যৌথ, অংশসহ) ও চাষির কার্ড, বর্গা/লিজ (ফসলের অংশ, চুক্তির তারিখ), ডকুমেন্ট টেনে এনে আপলোড; Enter চাপলে আর অর্ধেক ফর্ম জমা হয় না; নতুন কলাম village_id, latitude, longitude, location_note, irrigable_decimal; জমির প্রোফাইলে গুগল ম্যাপ লিংক; feature test
- [x] নতুন মালিক ও চাষি পাতা (অনুমোদিত নকশা অনুযায়ী) — প্রতি জমিতে এক সারি: মালিক (ছবিসহ, যৌথ হলে +n) ও বর্তমান চাষি (নিজে চাষ করলে "নিজে"), চাষের ধরন, জমির ধরন, পরিমাণ, অবস্থা; ৪টি কার্ড (জমির রেকর্ড, মালিক, চাষি, বর্গা/লিজ), খোঁজা (নাম, NID, মোবাইল), মৌজা/উপজেলা/জেলা/মালিকানা/চাষের অবস্থা/বর্গা/জমির ধরন ফিল্টার; মেনু থেকে মালিকানা হস্তান্তর ও চাষি পরিবর্তন; feature test
- [x] নতুন বর্গা / লিজ চাষ পাতা (অনুমোদিত নকশা অনুযায়ী) — ৪টি কার্ড (মোট বর্গা রেকর্ড, বর্গা জমি, বর্গাচাষি, সক্রিয় চুক্তি), মালিক ও চাষির তথ্য (ছবি ও সদস্য নংসহ) দলবদ্ধ কলামে, অংশ %, শুরু ও শেষের তারিখ, অবস্থা সক্রিয় / মেয়াদোত্তীর্ণ / শেষ; মৌজা/উপজেলা/জেলা/মালিক/চাষি/জমির ধরন/চুক্তির অবস্থা ফিল্টার; নতুন কলাম land_cultivations.share_percent ও contract_end (পুরোনো শর্তের লেখা থেকে অংশ বসানো হয়েছে); জমি যোগ ও চাষি পরিবর্তনের ফর্মে অংশ % ও চুক্তি শেষের তারিখ; feature test
- [x] সুপার অ্যাডমিন কৃষক মার্জ করলে অনুমোদন লাগে না — সঙ্গে সঙ্গে কার্যকর হয় (অন্যদের মার্জ আগের মতো ম্যানেজারের অনুমোদনে); আগে পাঠানো নিজের পেন্ডিং মার্জ সুপার অ্যাডমিন নিজেই অনুমোদন করতে পারেন; অনুমোদনের পাতায় পেন্ডিং অনুরোধে কে অনুমোদন দেবেন তা লেখা থাকে; feature test
- [x] ডেমো ডাটা — `php artisan demo:seed --farmers=100` এক বছরের সব মডিউলের ডাটা বসায় (কৃষক, জমি, খানা, পুরোনো ও নতুন সদস্য, আবেদন, সঞ্চয়/শেয়ার, উত্তোলন, হিসাব বন্ধ, মুনাফা ও লভ্যাংশ বণ্টন, ৩ মৌসুমের সেচ বিল ও আদায়, পুরোনো রশিদ বই ও রশিদ, রশিদ বাতিল, ঋণ ও কিস্তি, একত্রিত পেমেন্ট, অনলাইন পেমেন্ট অনুরোধ, সম্পদ — স্থাপন/স্থানান্তর/মেরামত/বিক্রয়/বাতিল ও অবচয়, অফিস খরচ, ব্যাংক জমা, জার্নাল ও রিভার্সাল, মাসিক ব্যাংক মিলকরণ, দিন বন্ধ, হিসাবকাল ও অর্থবছর বন্ধ, প্রতিটি ধরনের CSV ইমপোর্ট, QR স্ক্যান, এক্সপোর্ট লগ, ডেটা সঠিকতা স্ক্যান; ডেমোর SMS কখনো পাঠানো হয় না) — সিস্টেমের নিজের API দিয়ে, ডেমো ব্যবহারকারীদের মাধ্যমে, সব অনুমোদনসহ; আগে স্ন্যাপশট নেয়; `php artisan demo:purge` এক ধাপে সব মুছে আগের অবস্থায় ফেরায়
- [x] নতুন জমি হস্তান্তর (অনুমোদিত নকশা অনুযায়ী) — ধাপে ধাপে ফর্ম: জমি খোঁজা ও নকশা, বর্তমান মালিক, নতুন মালিক (নিবন্ধিত কৃষক বা নতুন কৃষক তৈরি), পূর্ণ/আংশিক হস্তান্তর (অংশ %), কারণ, তারিখ, টাকা, দলিল; খসড়া রাখা যায়, তারপর অনুমোদনের জন্য পাঠানো হয় — ম্যানেজার অনুমোদন দিলে মালিকানা বদলায় (সুপার অ্যাডমিনের হস্তান্তর সরাসরি কার্যকর); নতুন টেবিল land_transfers (নম্বর LT-YYYY-0001), আগের সব হস্তান্তর LT-YYYY-H#### হিসেবে তালিকায় আনা হয়েছে; `/lands/transfers/:id` হস্তান্তরের বিস্তারিত পাতা; feature test
- [x] নতুন জমি হস্তান্তরের তালিকা (অনুমোদিত নকশা অনুযায়ী) — ৪টি কার্ড (মোট, সম্পন্ন, অনুমোদনের অপেক্ষায়, প্রত্যাখ্যাত), খোঁজা, মৌজা/উপজেলা/জেলা/ধরন/অবস্থা/তারিখ ফিল্টার, বর্তমান ও নতুন মালিক ছবিসহ, ধরন ও অবস্থার ট্যাগ, CSV/প্রিন্ট; মেনুতে "জমি হস্তান্তর" (ফর্ম) ও "জমি হস্তান্তরের তালিকা"; জমির প্রোফাইলের "মালিকানা হস্তান্তর" এখন এই ফর্ম খোলে
- [x] নতুন কৃষক মার্জের তালিকা (অনুমোদিত নকশা অনুযায়ী) — মেনুর "কৃষক একীকরণ" এখন তালিকা খোলে (`/farmers/merge`), মার্জ ফর্ম "নতুন মার্জ অনুরোধ" বোতামে (`/farmers/merge/new`); ৪টি কার্ড (মোট, মার্জ সম্পন্ন, অপেক্ষমাণ, প্রত্যাখ্যাত), খোঁজা (নাম, সদস্য নং, NID, অনুরোধ নং), অবস্থা/অনুরোধকারী/তারিখ ফিল্টার, দুই কৃষক ছবি ও NID-সহ, কারণ, অনুরোধকারীর নাম ও রোল, CSV/প্রিন্ট; প্রতিটি অনুরোধের নম্বর MR-YYYY-001 (আগেরগুলোতেও বসানো হয়েছে) ও মার্জের কারণ; অপেক্ষমাণ অনুরোধ পাঠানো ব্যক্তি (বা সুপার অ্যাডমিন) সম্পাদনা (নম্বর একই থাকে) বা মুছতে পারেন; মার্জের সময়ের NID/সদস্য নং সংরক্ষিত থাকে; feature test
- [x] নতুন জমির ইতিহাসের তালিকা (অনুমোদিত নকশা অনুযায়ী) — প্রতিটি জমিতে যা ঘটেছে তার এক তালিকা: জমি তৈরি, মালিক যুক্ত, চাষি যুক্ত/পরিবর্তন, বর্গা চুক্তি ও শেষ, হস্তান্তর, সেচ (ইনভয়েস), তথ্য পরিবর্তন — আলাদা টেবিল থেকে একত্র করে (`/api/land-register/activities`); ৬টি কার্ড (মোট, মালিকানা, চাষাবাদ, বর্গা, হস্তান্তর, সেচ), খোঁজা, কার্যক্রমের ধরন/মৌজা/উপজেলা/জেলা/তারিখ/সম্পাদনকারী ফিল্টার, সংশ্লিষ্ট ব্যক্তি ছবি ও ভূমিকাসহ, সম্পাদনকারীর রোল ও নাম, রেফারেন্স নং (ইনভয়েস/হস্তান্তর নং), CSV/প্রিন্ট; 👁 থেকে জমি, হস্তান্তর বা ইনভয়েস খোলে; feature test
- [x] একটি জমির ইতিহাস (অনুমোদিত নকশা অনুযায়ী) — `/lands/lookup/history/:id` (মেন্যু বদলানো হয়নি; জমির ইতিহাসের তালিকার 👁 থেকে খোলে): উপরে জমির তথ্য ও নকশা, ট্যাব (সব, মালিকানা, চাষ, বর্গা, হস্তান্তর, সেচ, ডকুমেন্ট), পুরোনো থেকে নতুন টাইমলাইন, প্রতিটি ঘটনার বিস্তারিত পয়েন্ট (মালিক, সদস্য নং, অংশ, চুক্তির তারিখ, হস্তান্তরের কারণ ও টাকা, সেচের মৌসুম…); ডকুমেন্ট যুক্ত হওয়াও এখন ইতিহাসে আসে; feature test
- [x] নতুন জমির ধরন (অনুমোদিত নকশা অনুযায়ী) — ধরনের কোড, নির্দিষ্ট শ্রেণি (কৃষি/আবাসিক/জলাশয়/অকৃষি/অন্যান্য; আগের শ্রেণি রূপান্তর করা হয়েছে), ডিফল্ট রেট (৳/একর); ৪টি কার্ড; যোগ/সম্পাদনা/দেখা ডানের প্যানেলে; ব্যবহৃত হয়নি এমন ধরন মুছে ফেলা যায়, ব্যবহৃত ধরন শুধু নিষ্ক্রিয়; feature test
- [x] নতুন জমির রিপোর্ট (অনুমোদিত নকশা অনুযায়ী) — ৫টি কার্ড (মোট জমি, মালিক, চাষাধীন, হস্তান্তরিত, সেচকৃত), ধরনভিত্তিক বার চার্ট, মালিকানা ও চাষাবাদের অবস্থার ডোনাট, মৌজা/উপজেলা/জেলা/তারিখ ফিল্টার; "রিপোর্ট তৈরি করুন" (৮ ধরনের রিপোর্ট, প্রিন্ট/PDF, Excel, CSV); তৈরি হওয়া রিপোর্টের তালিকা এক্সপোর্ট লগ থেকে — দেখা, আবার ডাউনলোড, তালিকা থেকে সরানো (লগে থেকে যায়); feature test
- [x] সেচ অংশ নতুন নকশায় (১৭টি স্যাম্পল; সাইড মেন্যু অপরিবর্তিত):
  - মৌসুম — তালিকা, নতুন/সম্পাদনা ফর্ম ও বিস্তারিত পাতা (`/irrigation/seasons/:id`); মৌসুমের কোড ও ধরন (রবি/খরিফ/গ্রীষ্মকালীন) যোগ, আগের মৌসুমে বসানো হয়েছে; ব্যবহৃত হয়নি এমন মৌসুম মোছা যায়
  - সেচ ইনভয়েস — তালিকা (৪টি কার্ড: মোট/পরিশোধিত/অপেক্ষমাণ/মেয়াদোত্তীর্ণ), নতুন ইনভয়েস (বাড়তি চার্জ যেমন সার্ভিস চার্জ ও ছাড় — হিসাবের খাতায় মোট টাকা ওঠে), বিস্তারিত পাতা (চার্জের তালিকা, পরিশোধের তথ্য, প্রিন্ট)
  - একসাথে ইনভয়েস — ধাপভিত্তিক; সেচের উৎস দিয়ে ছাঁকা ও কোন কোন জমির বিল হবে টিক দিয়ে বাছাই
  - সেচ চার্জ আদায় — যেকোনো কৃষকের বকেয়া ইনভয়েস খুঁজে টিক দিয়ে আদায়; প্রত্যেক কৃষকের জন্য আলাদা রশিদ, সব একসাথে সংরক্ষণ (`/receipts/batch`)
  - সেচের রেট — সব মৌসুমের রেট তালিকা (কার্যকর শুরু/শেষ, অবস্থা), নতুন রেট প্রস্তাব পাতা (বর্তমান রেট, পরিবর্তন %, আগের রেট; অনুমোদনে যায়), ক্যাটাগরিভিত্তিক রেট (ডানে প্রস্তাবের প্যানেল), সেচের ধরন (কোড যোগ, ব্যবহৃত হয়নি এমন ধরন মোছা যায়), রেট অডিট ইতিহাস (আগের → নতুন রেট, কে প্রস্তাব করেছেন; বিল যাচাই আলাদা বোতামে)
  - পুরোনো রশিদ — তালিকা (নতুন) ও এন্ট্রি ফর্ম; মেন্যুর "পুরোনো রশিদ এন্ট্রি" এখন তালিকা খোলে
  - বকেয়া অমিল — প্রতিটি ইনভয়েসের প্রত্যাশিত বনাম আদায় (কম/বেশি/মিল), ডানে বিস্তারিত ও আদায়ের ইতিহাস; লেজার যাচাই আলাদা বোতামে
  - মৌসুম / জমির ধরন অনুসন্ধান — দুই তালিকা এক পাতায়
  - সিদ্ধান্ত: রেট আগের মতোই প্রতি শতক (স্যাম্পলের "ঘণ্টা" নয়); "সেচের উৎস" = সেচের ধরন; feature test (মোট ১২৮টি পাস)
- [x] নিরাপত্তা সংশোধন (০৪/১০/২০২৬): অনলাইন পেমেন্টের অবস্থা দেখতে এখন পুরো মোবাইল নম্বর (01XXXXXXXXX) মিলতে হয় — আগে মোবাইলের ঘরে শুধু "-" দিলেই অন্যের টাকা, TrxID ও প্রত্যাখ্যানের কারণ দেখা যেত; feature test
- [x] অ্যাপ সাব-পাথেও চলে (যেমন লোকাল XAMPP-এ `http://localhost/polsha`) — Router basename, QR/যাচাই/`/pay` লিংক build-এর base অনুযায়ী; লাইভে base `/` তাই কিছু বদলায়নি
- [ ] UAT (প্রতিটি Role দিয়ে) — সমিতি চেকলিস্ট ধরে করবে
- [ ] Parallel Run (২–৪ সপ্তাহ) — সমিতি
- [ ] প্রশিক্ষণ ও Go-Live — সমিতি

### ফেজ ১১ — সমিতির ওয়েবসাইট (ল্যান্ডিং পেজ) — ✅ সম্পন্ন (লাইভ, ০৪/১০/২০২৬)
- [x] লগইন ছাড়া মূল ঠিকানা (`/`) খুললে সমিতির ওয়েবসাইট; লগইন করা ইউজার আগের মতো ড্যাশবোর্ডে; `/site` সবসময় ওয়েবসাইট দেখায়
- [x] সফটওয়্যারের রং ও ধাঁচে নকশা: ওপরের যোগাযোগ-লাইন, হেডার (লোগো, মেন্যু, বাংলা/English, লগইন), ব্যানার ("অনলাইনে বিল দিন" ও দ্রুত সেবা: বিল জমা, পেমেন্টের অবস্থা, রশিদ যাচাই), সংখ্যার সারি, আমাদের সম্পর্কে, সেবাসমূহ (সেচ, পানি সরবরাহ, সঞ্চয়, ঋণ, শেয়ার, অনলাইন পেমেন্ট), নোটিশ বোর্ড, পরিচালনা কমিটি, গ্যালারি, যোগাযোগ ও গুগল ম্যাপ, ফুটার; মোবাইলে মানানসই
- [x] সেটিংস → **ওয়েবসাইট** ট্যাব: শিরোনামের লাইন, পরিচিতি, প্রতিষ্ঠার সাল, কর্ম এলাকা, ছবি, নোটিশ, কমিটি (ছবি ও ক্রম), গ্যালারি (১২টি পর্যন্ত), যোগাযোগ ও ম্যাপ — প্রতিটি লেখা বাংলা ও (ঐচ্ছিক) English; চালু/বন্ধ করা যায় (বন্ধ থাকলে আগের মতো লগইন পাতা)
- [x] খালি অংশ নিজে লুকানো থাকে (নমুনা নাম লাইভে যায় না); ফোন/ইমেইল/ঠিকানা খালি থাকলে সাধারণ সেটিংস থেকে; নিবন্ধন নং সাধারণ সেটিংস থেকে
- [x] সংখ্যার সারি আসল হিসাব থেকে: সক্রিয় সদস্য, কৃষক, সর্বশেষ মৌসুমের সেচকৃত জমি (একর), চালু পানির সংযোগ, বছরের সেবা (প্রতিষ্ঠার সাল থেকে) — ১০ মিনিট cache
- [x] ছবি আপলোডে নিজে ছোট হয় (১৬০০px, JPEG); পাতা থেকে সরালে সার্ভার থেকেও মুছে যায়; গুগল ম্যাপে শুধু google.com/maps-এর embed লিংক চলে
- [x] Feature test: ৬টি
- [x] **নতুন হোমপেজ নকশা (০৫/১০/২০২৬)** — সমিতির দেওয়া নমুনা ছবি হুবহু অনুসরণ করে: ওপরের নীল সারি (ঠিকানা, ফোন, ইমেইল, সোশ্যাল আইকন, বাংলা/English), হেডার (লোগো + নাম + উপনাম + স্লোগান, মেন্যু, "সদস্য / গ্রাহক লগইন"), ৩টি ছবির স্লাইডার (তীর ও ডট, ৬ সেকেন্ডে বদলায়; বড় শিরোনামের [বন্ধনীর] শব্দ সবুজ; ডানে ৪টি সেবা কার্ড), **দ্রুত সেবা** (অনলাইনে বিল দিন → `/pay`, পেমেন্টের অবস্থা → `/pay?tab=status`, রশিদ যাচাই, সেবার অনুরোধ), সংখ্যার সারি (কৃষক ও সদস্য, একর সেচের জমি, আবাসিক পানির সংযোগ + নির্ভরযোগ্য পানি, সুস্থ সমাজ), আমাদের সম্পর্কে (ছবি + লক্ষ্য/উদ্দেশ্য/মূল্যবোধ), "আমরা যা করি" (৪টি ছবির কার্ড, "আরও জানুন" ও "সব সেবা দেখুন"), সাম্প্রতিক নোটিশ + সচরাচর জিজ্ঞাসা (৮টি ডিফল্ট প্রশ্ন), "সদস্য হোন" ব্যানার, ৫ কলামের ফুটার; মোবাইলে মানানসই। নমুনার ছবি থেকে কাটা লোগো/সেবার ছবি ও Pexels-এর (ফ্রি লাইসেন্স) ছবি `frontend/public/landing-img/`-এ — সমিতি নিজের ছবি দিলে সেগুলো দেখায়
- [x] সেটিংস → ওয়েবসাইটে নতুন ঘর: লোগোর পাশের নাম/উপনাম/স্লোগান, শিরোনামের উপরের লাইন, বড় শিরোনাম, পেছনের ছবি (৩টি), "আমাদের সম্পর্কে"-র শিরোনাম, লক্ষ্য/উদ্দেশ্য/মূল্যবোধ, প্রশ্নোত্তর (২০টি পর্যন্ত, ক্রম বদলানো যায়), Facebook/YouTube/Instagram লিংক; কমিটি ও গ্যালারি থাকলে আলাদা অংশে দেখায়, ম্যাপের লিংক ফুটারে "ম্যাপে দেখুন"; Feature test: ৭টি
- [x] **পানি → সংযোগ ও গ্রাহক পাতার নতুন নকশা (০৫/১০/২০২৬)** — সমিতির দেওয়া নমুনা অনুযায়ী: ৫টি রঙিন সারাংশ কার্ড (মোট গ্রাহক, চালু সংযোগ ও বিচ্ছিন্ন — মোটের %, বকেয়া আছে এমন সংযোগ, এই মাসের মোট বিল ও গত মাসের তুলনা), খোঁজার কার্ড (নাম/মোবাইল/সংযোগ নং/গ্রাহক আইডি/ঠিকানা, অবস্থা, ধরন, গ্রাম), টুলবার (নতুন সংযোগ, ইমপোর্ট, এক্সপোর্ট — টিক দেওয়া সারি বা সব, প্রিন্ট, কলাম সেটিংস — মনে থাকে), নাম-আদ্যক্ষরের রঙিন ছবি, অবস্থা ও ধরনের রঙিন ট্যাগ, দেখা/সম্পাদনা/আরও বোতাম, "১ থেকে ১০ দেখানো হচ্ছে" ও পাতা-প্রতি সারি। নমুনার "মিটার নং" নেই (বিল নির্দিষ্ট মাসিক), তার জায়গায় বকেয়া; মাসিক ফি কলাম সেটিংস থেকে চালু করা যায়; গ্রাহক আইডি = কৃষক আইডি (কৃষক হলে)
- [x] **সবসময় HTTPS (১৫/১০/২০২৬)** — `http://` দিয়ে এলে স্থায়ীভাবে (301) `https://`-এ যায় (পথ ও query সহ); ফ্রি সার্টিফিকেট নবায়নের `/.well-known/` বাদ। দুই লাইভ সাইটে (pmpbssl.com, smartirrigation.click) শুধু `.htaccess`-এ বসানো — cPanel-এর PHP অংশ যেমন ছিল তেমন আছে
- [x] **অনলাইন লাইসেন্স যাচাই (১৫/১০/২০২৬)** — আগের অফলাইন লাইসেন্স (`LICENSE_ENFORCE` চালু/বন্ধ সুইচসহ) বাদ; এখন SNS CRM-এর লাইসেন্স সার্ভার (`LICENSE_SERVER_URL`, ডিফল্ট `https://syncsolutionbd.com/api/v1`; `LICENSE_PRODUCT_SLUG`)। সার্ভারের প্রতিটি উত্তর RSA-2048/SHA-256 স্বাক্ষরিত — `"{status}|{license_key}|{domain}|{expires_at}"` স্বাক্ষর মিললে তবেই `license_state` টেবিলে রাখা হয়; সক্রিয় করার সময় শুধু সফল উত্তর রাখা হয় (ভুল কী লিখলে চলমান লাইসেন্স নষ্ট হয় না)। সার্ভারের rate limit (429) বা নেটওয়ার্ক সমস্যা কখনো "অবৈধ" ধরা হয় না — আগের বৈধ উত্তর থেকে যায়। ৬ ঘণ্টার cache, "এখনই আবার যাচাই" (প্রতি ব্যবহারকারী ৩০ সেকেন্ডে একবার), সার্ভার না পেলে শেষ বৈধ উত্তর ৫ দিন পর্যন্ত, মেয়াদের পর ২ দিন গ্রেস (ব্যানার), মেয়াদের ৩ দিন আগে একবার পপ-আপ; শিডিউলারে প্রতি ৬ ঘণ্টায় যাচাই। ব্লক হলে লগইনের পর সরাসরি `/license-verification` (যেকোনো লগইন করা ব্যবহারকারী কী দিতে পারেন), API 403 + `WORKSPACE_LOCKED`। **বাইপাস-রোধ:** একাধিক আলাদা স্তরে যাচাই (শুধু মিডলওয়্যারে নয়); সংরক্ষিত উত্তরের স্বাক্ষর প্রতিবার আবার মেলানো হয় — ডাটাবেজে হাতে "active" বসালে ধরা পড়ে; public key কোডে বসানো, `.env`-এর অন্য কী অগ্রাহ্য; কোনো মাস্টার সুইচ নেই; টেস্টে দেখানো যে মিডলওয়্যার ছাড়াও বাকি স্তর আটকায় (বিস্তারিত তালিকা ইচ্ছা করে এখানে রাখা হয়নি)। Artisan: `license:activate {key}`, `license:verify --force`, `license:status`। Feature test: ১১টি
- [x] **বাকি পানির পাতাগুলো একই নকশায় (০৭/১০/২০২৬)** — পানির বিল, বিল আদায়, পানির রশিদ, বকেয়া তালিকা, সংযোগের ধরন ও ফি: সবগুলোতে একই ব্রেডক্রাম্ব, ৫টি রঙিন কার্ড, "ফিল্টার ও খোঁজ" কার্ড, তালিকার টুলবার (এক্সপোর্ট — টিক দেওয়া বা সব, প্রিন্ট, কলাম সেটিংস) ও পাতা-বদল (`pages/water/WaterList.tsx` — একবার লেখা, সব পাতায় ব্যবহার)। নতুন কার্ড: রশিদ — আজকের/এই মাসের আদায়, বাতিল রশিদ; বকেয়া — ৩+ বিল বাকি, বকেয়া নিয়ে বিচ্ছিন্ন; ধরন — আনুমানিক মাসিক বিল, ফি ঠিক নেই। রশিদের CSV এক্সপোর্ট নতুন। ঠিক করা ভুল: বিল আদায়ের পাতায় মাসিক ফি ৳০ দেখাত
- [x] **মাসিক বিল পাতার নতুন নকশা (০৬/১০/২০২৬)** — মেন্যুর "মাসিক বিল তৈরি" এখন নমুনার মতো এক মাসের বিলের তালিকা: ৫টি কার্ড (মোট বিল, পরিশোধিত, অপেক্ষমাণ, মেয়াদোত্তীর্ণ — মোটের %, মোট টাকা), ফিল্টার ও খোঁজ (নাম/সংযোগ নং/বিল নং/মোবাইল, বিলের মাস, পরিশোধের অবস্থা, গ্রাম), তালিকা (বিল নং, গ্রাহক আইডি, নাম, সংযোগ নং, এলাকা, মাস, টাকা, শেষ তারিখ, অবস্থা; দেখা / টাকা আদায় / আরও — জরিমানা মওকুফ, বাতিলের অনুরোধ), এক্সপোর্ট (টিক দেওয়া বা সব), প্রিন্ট, কলাম সেটিংস। "মাসিক বিল তৈরি করুন" চাপলে আগের মতো আগাম হিসাব দেখে একসাথে বিল তৈরি। শেষ তারিখ পার হওয়া বকেয়া বিল = মেয়াদোত্তীর্ণ
- [x] **পানির সংযোগের বিস্তারিত পাতার নতুন নকশা (০৬/১০/২০২৬)** — নমুনা অনুযায়ী: উপরে তালিকায় ফেরা/সম্পাদনা/প্রিন্ট/আরও, গ্রাহকের কার্ড (আদ্যক্ষর, আইডি, নাম, ধরন, অবস্থা) ও মোবাইল/ঠিকানা/সংযোগ নং/মিটার নং/সংযোগের তারিখ; ট্যাব: এক নজরে, বিল ও পরিশোধ, কার্যক্রমের লগ; সংযোগ ও গ্রাহকের তথ্য, সাম্প্রতিক বিল ও পরিশোধ, ছবি ও ডকুমেন্ট (ছবি ও PDF/JPG আপলোড-ডাউনলোড-মোছা), অবস্থান (OpenStreetMap ম্যাপ, গুগল ম্যাপে দিকনির্দেশনা), দ্রুত কাজ (বিল তৈরি, ডকুমেন্ট, টাকা গ্রহণ, সম্পাদনা, বিচ্ছিন্ন, পুনঃসংযোগ)। সংযোগে নতুন ঐচ্ছিক ঘর: বিকল্প মোবাইল, মিটার নং, পাইপের মাপ, অক্ষাংশ/দ্রাঘিমাংশ, ছবি; নতুন টেবিল `water_connection_documents`। নমুনার "মিটার রিডিং" ও "সার্ভিস রিকোয়েস্ট" অংশ নেই (বিল নির্দিষ্ট মাসিক) — তার জায়গায় সাম্প্রতিক পরিশোধ ও কার্যক্রমের লগ
- [x] **রেস্পন্সিভ ঠিক করা (০৫/১০/২০২৬)** — সফটওয়্যারের ১৪৩টি পাতা ও ওয়েবসাইট ৩৬০/৭৬৮/১১০০px চওড়ায় স্বয়ংক্রিয় স্ক্রিনশট ও "পাশে উপচে পড়া" মাপ দিয়ে যাচাই: ড্যাশবোর্ডের ১৫টি কার্ড এক গ্রিডে (চওড়া স্ক্রিনে ৫, ল্যাপটপে ৩–৪, মোবাইলে ২ কলাম; লম্বা নাম দুই লাইনে), সাইডবারে ওয়েবসাইট সেটিংসের ছোট নাম ও উপনাম; সব পাতায় টেবিল নিজের ঘরে পাশে স্ক্রল করে, নির্দিষ্ট চওড়ার ফিল্টার মোবাইলে ছোট হয়, মোবাইলে বিস্তারিত তালিকা এক কলামে; আয়-ব্যয় ক্যাশ বই, সেচ বিল তৈরির বোতামের সারি, মৌসুম ও সম্পদের বিস্তারিত পাতা আর ওয়েবসাইটের স্লাইডার/ব্যানার মোবাইলে ঠিক
- [x] **ওয়েবসাইট এখন আলাদা আলাদা পাতায় (২৯/১০/২০২৬)** — মেন্যুর প্রতিটি ঘরের নিজের ঠিকানা: হোম `/` (বাকি পাতাগুলোর সংক্ষিপ্ত অংশ ও "আরও দেখুন"), আমাদের সম্পর্কে `/about` (পরিচিতি, তথ্য, লক্ষ্য/উদ্দেশ্য/মূল্যবোধ, সংখ্যা, সভাপতির বাণী, কমিটি), আমাদের সেবা `/services` ও প্রতিটি সেবার পাতা `/services/<নাম>` (সেচ, পানি, সঞ্চয়, ঋণ, শেয়ার, অনলাইন পেমেন্ট — কী পাবেন, কীভাবে নেবেন, কী লাগবে; পানির পাতায় সংযোগের ধরন ও ফি সরাসরি সফটওয়্যার থেকে), নোটিশ `/notices` (ধরন অনুযায়ী বাছাই, পাতা ভাগ) ও প্রতিটি নোটিশের পাতা `/notices/<id>` (পুরো লেখা, PDF বা ছবি সংযুক্তি), গ্যালারি `/gallery` (বড় করে দেখা), প্রশ্নোত্তর `/faq` (খোঁজা যায়), যোগাযোগ `/contact` (ঠিকানা, ফোন, ইমেইল, সময়, ম্যাপ ও বার্তা পাঠানোর ফর্ম)। প্রতিটি পাতায় শিরোনামের ব্যানার ও "হোম > …" পথ, ব্রাউজারের ট্যাবে পাতার নাম, মেন্যুতে চলতি পাতা চিহ্নিত
- [x] যোগাযোগের ফর্মের বার্তা যায় সেটিংস → **ওয়েবসাইটের বার্তা**-য় (নতুন/পড়া হয়েছে, খোঁজা, নোট, মুছে ফেলা); স্প্যাম ঠেকাতে লুকানো ঘর, প্রতি মিনিটে ৩টি ও এক মোবাইল থেকে দিনে ৩টি বার্তার সীমা
- [x] সেটিংস → ওয়েবসাইটে নতুন ঘর: সভাপতির বাণী (নাম, পদবি, ছবি, বাণী), নোটিশের পুরো লেখা ও সংযুক্তি (PDF ১০ MB পর্যন্ত বা ছবি), নোটিশ ৩০টি পর্যন্ত; নোটিশ সম্পাদনা করলেও তার পাতার ঠিকানা বদলায় না। Feature test: ১২টি

### ফেজ ১২ — পানি সরবরাহ (বাড়ি বাড়ি পানি) — ✅ সম্পন্ন (লাইভ, ০৪/১০/২০২৬)

**সমিতির সিদ্ধান্ত (০৪/১০/২০২৬):** বিল ধরন অনুযায়ী নির্দিষ্ট মাসিক টাকা (মিটার নয়) · গ্রাহক গ্রামের যে কেউ (কৃষক/সদস্য হওয়া লাগে না) · টাকা আলাদা তহবিল **"পানির নগদ"**-এ · জরিমানার স্বয়ংক্রিয় নিয়ম নেই — আদায়ের সময় আলাদা ঘরে হাতে বসানো হয়।

- [x] **সংযোগের ধরন ও মাসিক ফি** — আবাসিক / বাণিজ্যিক / প্রাতিষ্ঠানিক (শুরুতে ফি ০; প্রথম বিলের আগে সমিতি ঠিক করবে), প্রতিটির মাসিক ফি ও সংযোগ ফি; শুধু `water.admin` (ম্যানেজার, অ্যাডমিন) বদলাতে পারেন; ফি বদলালে পুরোনো বিল বদলায় না
- [x] **সংযোগ ও গ্রাহক** — প্রতিটি সংযোগ একটি গ্রাহক হিসাব (`WC-000001`): নাম, পিতা/স্বামী, মোবাইল, NID, গ্রাম, পাড়া/বাড়ি, ধরন, দরকারে এই সংযোগের আলাদা মাসিক ফি, সংযোগের তারিখ; ৫টি কার্ড (মোট, চালু, বিচ্ছিন্ন, এই মাসে নতুন, মোট বকেয়া), ফিল্টার, Excel
- [x] নতুন সংযোগে সংযোগ ফি দিলে সেটা আলাদা বিল (সংযোগ ফি আয়); সংযোগের পাতায় বিল ও রশিদের ইতিহাস
- [x] **বিচ্ছিন্ন / পুনঃসংযোগ / বন্ধ** — কারণ ও তারিখসহ; বিচ্ছিন্ন থাকলে মাসিক বিল হয় না; পুনঃসংযোগ ফি দিলে বিল হয়; বকেয়া থাকলে বন্ধ করা যায় না
- [x] **মাসিক বিল তৈরি** — মাস বাছাই → কারা বিল পাবেন তার প্রিভিউ (ফি ঠিক না থাকা সংযোগ আলাদা সতর্কতায়) → একসাথে সব বিল (`WB-YYYY-000001`); মাসের শেষের পরে সংযোগ হলে সেই মাসের বিল হয় না; একই মাসে দ্বিতীয় বিল হয় না
- [x] প্রতিটি বিল তৈরির সাথে লেজারে: ডেবিট পানির বিল পাওনা (১৩৪০) / ক্রেডিট পানির বিল আয় (৪৬০০) বা সংযোগ ফি আয় (৪৬২০); বিলে গ্রাহক ও সংযোগের তথ্য Snapshot হিসেবে থাকে
- [x] **বিল আদায়** — গ্রাহক খুঁজে (নাম/মোবাইল/সংযোগ নং) বকেয়া বিল টিক দিয়ে বাছাই, আংশিক আদায়ও; **জরিমানার আলাদা ঘর** (সবচেয়ে পুরোনো বাছাই করা বিলে যোগ হয়; ডেবিট পাওনা / ক্রেডিট জরিমানা আয় ৪৬১০); নগদ যায় **পানির নগদ (১১১৫)**-এ, ব্যাংক/অন্যান্যে বাছাই করা হিসাবে
- [x] **পানির রশিদ** — সেচের রশিদের মতো একই ধাঁচে (২ কপি, QR যাচাই, কথায় টাকা, আদায়ের পর বকেয়া, স্বাক্ষর, পুনর্মুদ্রণে "প্রতিলিপি"); রশিদের তালিকা আলাদা — সেচের রশিদ তালিকা ও সারাংশে পানির রশিদ মেশে না
- [x] **রশিদ বাতিল** (ম্যানেজারের অনুমোদনে) — আদায় উল্টে যায়, সেই রশিদের জরিমানাও উল্টে যায়, বিল আবার বকেয়া
- [x] **বিল বাতিল** (অপরিশোধিত বিল, ম্যানেজারের অনুমোদনে — `water.bill_cancel`) — বিল ও জরিমানার ভাউচার উল্টো এন্ট্রি দিয়ে বাতিল
- [x] **বকেয়া তালিকা** — সংযোগভিত্তিক বকেয়া, বকেয়া বিলের সংখ্যা, সবচেয়ে পুরোনো বিল; "কমপক্ষে N টি বিল বাকি" দিয়ে বিচ্ছিন্নের তালিকা; Excel
- [x] "পানির নগদ" নগদ তহবিলের তালিকায় যুক্ত — দিন বন্ধ (নগদ মিলান), হাতে নগদ, ড্যাশবোর্ডের হাতে নগদে নিজে আসে
- [x] অনুমতি `water.*` ও নতুন রোল **পানি কর্মকর্তা** (লগইন করলে সরাসরি সংযোগের তালিকায়); ম্যানেজার, ক্যাশিয়ার, হিসাবরক্ষক, সভাপতি, অডিটর, অ্যাডমিনকে উপযুক্ত অনুমতি
- [x] সব নতুন স্ক্রিন বাংলা/English-এ; Feature test: নতুন ৫টি (মোট ১৬১টি পাস)
- [x] ডেমো ডাটায় পানি সরবরাহ (০৪/১০/২০২৬): ধরনের ফি, ৪৫টি পুরোনো ও প্রতি মাসে নতুন সংযোগ (সংযোগ ফিসহ; গ্রাহক কৃষক ও অ-কৃষক), প্রতি মাসের ৩ তারিখে বিল, সময়মতো/দেরিতে জরিমানাসহ/আংশিক/বিকাশ ও ব্যাংকে আদায়, নিয়মিত বকেয়াদার, বিচ্ছিন্ন → জরিমানাসহ পরিশোধ → পুনঃসংযোগ ফি, সংযোগ বন্ধ, অনুমোদনসহ বিল বাতিল ও রশিদ বাতিল, পানির পাম্পের বিদ্যুৎ ও মেরামত খরচ, পানির নগদ ব্যাংকে জমা; নতুন ডেমো ইউজার "ডেমো পানি কর্মকর্তা"
- [x] `demo:purge` এখন সমিতির বর্তমান সেটিংস (ওয়েবসাইট, ফি, লাইসেন্স ইত্যাদি) ও আসল ব্যবহারকারীদের লগইন (পাসওয়ার্ড, রোল) রেখে দেয় — শুধু ডাটা মোছে; মুছে যাওয়া কৃষক/জমি/আবেদনের পুরোনো আপলোড ফাইলও সরায়। MariaDB 10.11-এর dump পুরোনো mysql client-এও ফেরানো যায় (প্রথম "sandbox mode" লাইন বাদ যায়)
- [x] ডেমোতে একই নাম ও পিতার নামের আলাদা ব্যক্তি যোগ করে "ডুপ্লিকেট নয়" চিহ্ন — এখন ব্যবহারকারীর সব মডিউলে ডেমো ডাটা থাকে (খালি থাকে শুধু cache/jobs ও পাসওয়ার্ড-রিসেটের কোড)

### ফেজ ১২ক — পানির বিল সব জায়গায় (০৫/১০/২০২৬)
- [x] **সংযোগের সাথে কৃষক:** সংযোগের ফর্মে ঐচ্ছিক "গ্রাহক কি নিবন্ধিত কৃষক?" — বাছাই করলে নাম, পিতা, গ্রাম নিজে বসে; সংযোগের পাতায় কৃষকের লিংক
- [x] **একত্রিত পেমেন্টে পানি:** কৃষকের সংযোগগুলোর বকেয়া বিল নতুন খাত "পানি" হিসেবে আসে (বকেয়ার ক্রম সিস্টেম পছন্দসমূহে — এখন ৪টি: ঋণ, সেচ, পানি, শেয়ার); পানির অংশে পানির রশিদ, নগদ যায় পানির নগদে; তালিকা, Excel ও রশিদে "পানি" কলাম
- [x] **মাঠে আদায়ে পানি:** মোবাইলে কৃষকের বকেয়ায় পানির বিল; অফিসে জমা নিলে পানির অংশ "পানির নগদ"-এ যায়
- [x] **অনলাইন পেমেন্টে পানি (`/pay`):** কৃষক আইডির বদলে পানির সংযোগ নং (WC-…) দিয়েও জমা — কৃষক না হলেও; ক্যাশিয়ার যাচাই করলে পুরোনো বিল আগে পরিশোধ হয়ে পানির রশিদ; বকেয়ার বেশি নেওয়া যায় না; অবস্থা দেখার পাতায় রশিদ নং
- [x] **ড্যাশবোর্ড:** "পানির বিল আদায় (এই মাস)" ও "পানির বিল বকেয়া" কার্ড, আদায়ের চার্টে পানি, সতর্কতায় "২ মাস বা বেশি পানির বিল বকেয়া"
- [x] **নগদ বিবরণী (পানি সরবরাহ)** — পানি মেন্যুতে; সেচের বিবরণীর মতো (আয়/ব্যয়ের খাত, পানির বিল আদায়, ব্যাংকে জমা); **আয়-ব্যয় নগদ বইয়ে "পানির" ট্যাব**
- [x] **Ledger Integrity:** পানির বিল বকেয়া বনাম পানির বিল পাওনা (১৩৪০), খতিয়ানে না ওঠা পানির বিল, পেমেন্ট মিলকরণে পানি
- [x] **রিপোর্ট সেন্টারে "পানি সরবরাহ"** — সংযোগের তালিকা, বিলিং রেজিস্টার, আদায়, সংযোগভিত্তিক বকেয়া, মাসভিত্তিক সারসংক্ষেপ (আদায়ের হার %)
- [x] **SMS:** মাসিক বিল তৈরি হলে গ্রাহককে বিলের SMS (মোট বকেয়াসহ; SMS সেটিংসে চালু/বন্ধ), পানির আদায়ে পেমেন্ট নিশ্চিতকরণ, শেষ তারিখের আগে বকেয়ার রিমাইন্ডার; নতুন টেমপ্লেট water_bill, water_due
- [x] **ইমপোর্ট: পানির সংযোগ ও পুরনো বকেয়া** — টুলস ও ইমপোর্টে; ধরন কোড/নামে, গ্রাম নামে, বাংলা অঙ্ক, Excel-এর হারানো ০; পুরনো বকেয়া "পুরনো বকেয়া" বিল হিসেবে (প্রারম্ভিক জের সমন্বয়ের বিপরীতে); রোলব্যাক — পরে বিল/আদায় না হলে, ভাউচার উল্টে সংযোগ বন্ধ
- [x] **জরিমানা মওকুফ:** অপরিশোধিত জরিমানা ম্যানেজার কারণসহ মওকুফ করতে পারেন (বিলের তালিকায়), লেজারে উল্টো এন্ট্রি ও অডিট লগ
- [x] Feature test: পানির মোট ১১টি (পুরো সফটওয়্যারে ১৬৭টি পাস)

### ফেজ ১৩ — লিফট অনুযায়ী সেচের রেট — ✅ সম্পন্ন (লাইভ, ২৪/১১/২০২৬)
- [x] **লিফট** — পানি কয় ধাপে তুলে জমিতে আসে (১ম, ২য়, ৩য় লিফট); নতুন তালিকা `irrigation_lifts` (L1/L2/L3 আগে থেকে বসানো), সেচ → সেচের রেট → **লিফট** ট্যাবে; Settings-অনুমতিতে নতুন লিফট যোগ/সম্পাদনা; ব্যবহৃত লিফট মোছা যায় না, নিষ্ক্রিয় হয়
- [x] **জমির লিফট** — জমির ফর্মে "লিফট" ঘর (জমির স্থায়ী তথ্য, বদল জমির ইতিহাসে); জমির তালিকায় লিফট কলাম ও ফিল্টার ("লিফট বসানো নেই"সহ), টিক দেওয়া জমিগুলোতে একসাথে লিফট বসানো (`POST /api/irrigation-lifts/assign`); জমির প্রোফাইলে লিফট; জমির Import-এ "লিফট" কলাম
- [x] **রেট** — সেচের রেটে নতুন মাপকাঠি লিফট: মৌসুম × সেচের উৎস × লিফট × (ঐচ্ছিক) জমির ধরন; **লিফট অনুযায়ী রেট** ট্যাবে ছক (সারি = উৎস, কলাম = লিফট) — ঘরে রেট লিখে একসাথে অনুমোদনের জন্য পাঠানো; চালু, আসন্ন ও অপেক্ষমাণ রেট ঘরেই দেখা যায়; রেটের তালিকা, একটি রেটের ফর্ম, রেট বদলের ইতিহাস ও আগের মৌসুম থেকে কপি — সবখানে লিফট
- [x] **রেট বাছাইয়ের নিয়ম** — কোনো মৌসুমে কোনো উৎসের লিফট-রেট চালু হলে সেই উৎসে শুধু জমির লিফটের রেট গণ্য (লিফটের মধ্যে জমির ধরনের রেট আগে); লিফট বসানো নেই এমন জমির বিল হয় না ("জমিতে লিফট বসানো নেই"); লিফট-রেট না থাকলে আগের মতো সাধারণ রেট — পুরোনো মৌসুম ও ইনভয়েস অপরিবর্তিত
- [x] **ইনভয়েস** — বিল তৈরির মুহূর্তের লিফট ইনভয়েসে থাকে (`invoices.lift_id` + snapshot), পরে জমির লিফট বদলালেও বিল বদলায় না; ইনভয়েসের পাতা ও রশিদে লিফট; Bulk বিলে লিফট ফিল্টার, লিফট কলাম, লিফটভিত্তিক সারাংশ (জমি × রেট = টাকা) ও লিফট বসানো নেই এমন জমির সতর্কতা
- [x] **রিপোর্ট ও যাচাই** — রিপোর্ট কেন্দ্রে "লিফটভিত্তিক সেচ সারসংক্ষেপ" (লিফট ধরে ইনভয়েস, পরিমাণ, বিল, আদায়, বকেয়া, আদায়ের হার); সেচ ইনভয়েস ও কৃষকভিত্তিক বকেয়া রিপোর্টে লিফট ফিল্টার; রেট রিপোর্টে লিফট কলাম; রেট যাচাইয়ে "লিফট বসানো নেই" সতর্কতা ও লিফটভিত্তিক "রেট নেই"; আদায় যাচাইয়ে লিফট
- [x] ডেমো ডাটায় জমির লিফট (ডেমোর রেট লিফট ছাড়া, তাই আগের মতো বিল হয়)
- [x] সব নতুন লেখা বাংলা/English-এ; Feature test: নতুন ৬টি (`IrrigationLiftTest`)
- [x] **লিফট কমা/বাড়া ও একই রেট (২৪/১১/২০২৬, সমিতির সিদ্ধান্তে):** লিফট নিষ্ক্রিয় করতে হলে তার জমিগুলো কোন লিফটে যাবে বাছাই বাধ্যতামূলক — এক ধাপে সব জমি সরে, তারপর লিফট নিষ্ক্রিয়; নিষ্ক্রিয় লিফটের রেট নতুন বিলে গণ্য হয় না ও পরের মৌসুমে কপি হয় না; উঁচু-নিচু সব জমিতে একই লিফটের রেট একই, তাই রেটের ফর্ম থেকে জমির ধরন ও "উৎস × জমির ধরন ছক" ট্যাব সরানো; feature test (মোট ৭টি লিফটের)

### ফেজ ১৪ — সমিতির কাগজের নকশায় রিপোর্ট, রশিদ ও ফর্ম
সমিতির দেওয়া ১২টি কাগজের ছবি অনুযায়ী তিন ধাপে।

**ধাপ ১ — রিপোর্ট ✅ (২৫/১১/২০২৬)**
- [x] **জমা-খরচ বিবরণী** (ক্যাশ বই ও খতিয়ান → জমা-খরচ বিবরণী) — সমিতি, সেচ ও ওয়াটার সাপ্লাই ট্যাব; মাস বাছাই; প্রতিটি খাতে মাসিক ও বাৎসরিক (অর্থবছরের শুরু থেকে) টাকা; মোট, প্রারম্ভিক মজুদ, হস্ত মজুদ, সর্বমোট; স্মারক নং; চারটি স্বাক্ষর; প্রিন্ট/PDF ও CSV; ওয়াটারের শিরোনাম Settings-এর `water_statement_title` দিয়ে বদলানো যায়
- [x] **খাত সাজান** ট্যাব — প্রতিটি তহবিলের জমা ও খরচের খাত, ক্রম (উপরে/নিচে), নাম, কোন হিসাবের টাকা আসবে (একটি হিসাব এক দিকের একটিই খাতে), নিষ্ক্রিয়, মুছা
- [x] সমিতির তিনটি ছাপা বিবরণী থেকে ১৮৬টি খাত ও Chart of Accounts-এ ১২৩টি নতুন হিসাব (migration `2026_11_25_100000_statement_heads`); সেচের আদায় মৌসুম অনুযায়ী আলাদা সারিতে; দুই জায়গায় একই নাম থাকা খাত ("হাওলাত আদায়", "পুকুর বিক্রয়") একবার রাখা হয়েছে
- [x] **এক নজরে সমিতি** (রিপোর্ট → এক নজরে সমিতি) — তারিখ বাছাই; হিসাব থেকে সদস্য, মূলধন, উত্তোলন, লভ্যাংশ, ব্যাংক, ঋণ ও সার্ভিস চার্জ (পুরুষ/মহিলা আলাদা); "হাতে লেখা তথ্য" (উপ-প্রকল্প, এলাকা, পরিবার, কমিটি, সভা, প্রশিক্ষণ, তারিখ) Settings-অনুমতিতে; প্রিন্ট/PDF
- [x] সব নতুন লেখা বাংলা/English-এ; Feature test: নতুন ৪টি (`ReceiptPaymentStatementTest`)

**ধাপ ২ — রশিদ ও ভাউচার ✅ (২৫/১১/২০২৬)** — সব রশিদ আগের মতো Receipt Settings অনুযায়ী (A5, ১/২ কপি, সিল, QR, পুনর্মুদ্রণের ছাপ); নতুন সাধারণ কাঠামো `components/PaperSlip.tsx` (লোগো ও নাম, রেজিঃ লাইন, কালো পট্টিতে ঠিকানা, ফোন, কালো পিলে শিরোনাম, ডট-দেওয়া ঘর — খালি ঘর হাতে লেখার জন্য ফাঁকা)
- [x] **সেচ চার্জ আদায় রশিদ** — ক্রমিক নং (পুরোনো রশিদে পুরোনো নং) ও তারিখ; জমির মালিক ও পিতা, মৌজা, গ্রাম; বর্গা/লিজ হলে বর্গাদার ও পিতা, গ্রাম/মহল্লা; ছক: ১ মৌসুম (জমির পরিমাণ, হার — লিফটসহ, টাকা = পরিমাণ × হার পর্যন্ত), ২ ভর্তি ফি/নালা চার্জ (ইনভয়েসের অতিরিক্ত চার্জ), ৩ বকেয়া আদায় (আগের মৌসুম), ৪ বিবিধ; কথায়; মোট/আদায়/বাকী; সম্পাদক, আদায়কারী ও হিসাবরক্ষকের স্বাক্ষর
- [x] **পানির বিল আদায়ের রসিদ** — সংযোগ তারিখ, গ্রাহক, পিতা/স্বামী, গ্রাম, সংযোগ ফি (ফেরতযোগ্য নহে), গ্রাহক নং, **ওয়ার্ড নং**, মাসিক ফি, মাসের নাম (সর্বশেষ মাস), বকেয়া মাস, বিবিধ (জরিমানাসহ), **প্রতিশ্রুতি ফি**, মোট, কথায়, বিল পরিশোধের তারিখ, জরিমানাসহ পরিশোধের তারিখ (হাতে লেখার জন্য ফাঁকা); নতুন: সংযোগে ওয়ার্ড নং, সংযোগের ধরনে প্রতিশ্রুতি ফি (নতুন সংযোগে আলাদা বিল, আয় হিসাব "প্রতিশ্রুতি ফি" — migration `2026_11_25_110000_water_ward_and_commitment_fee`); জমা-খরচ বিবরণীতে পানির আদায় বিলের ধরন অনুযায়ী (মাসিক বিল / সংযোগ ফি / প্রতিশ্রুতি ফি)
- [x] **শেয়ার সঞ্চয় আদায়ের রসিদ** (`components/MemberSlip.tsx`) — সদস্যের নাম, সদস্য নং, পিতা/স্বামী, গ্রাম; ভর্তি ফি, শেয়ার, সঞ্চয়, ঋণ আসল, ঋণ লাভ (সুদ + জরিমানা), ঋণ ফরম, বিবিধ, মোট, কথায় — সঞ্চয়/শেয়ার জমা, একত্রিত পেমেন্ট (সেচ/পানি থাকলে আলাদা লাইন), ঋণের কিস্তি ও সদস্যপদ ভর্তির রশিদ — চার জায়গাতেই এই নকশা; উত্তোলনের স্লিপ আগের মতো
- [x] **ক্যাশ ক্রেডিট ভাউচার** (`components/CashVoucher.tsx`) — ভাউচারের পাতা থেকে প্রিন্ট: বরাবর সভাপতি/সম্পাদক, তারিখ ও ভাউচার নং, ছক (বিবরণ, খতিয়ান পৃষ্ঠা, হিসাব কোড, টাকা, পয়সা), কথায়, হিসাবরক্ষক-সম্পাদক-সভাপতির স্বাক্ষর; প্রদান ভাউচার = ক্যাশ ক্রেডিট, প্রাপ্তি = ক্যাশ ডেবিট, অন্যগুলো নিজের নামে; একটি কপি
- [x] "ঋণ ফরম" লাইন — ঋণ ফরম বিক্রয়ের টাকা নেওয়ার ব্যবস্থা ধাপ ৩-এ যোগ হয়েছে (ঋণের আবেদনে "ঋণ ফরম ফি")

**ধাপ ৩ — আবেদন ফর্ম ✅ (২৫/১১/২০২৬)** — A4 ফর্ম, রেকর্ড থেকে পূরণ করা; না থাকা তথ্যের ঘর ডট দিয়ে ফাঁকা; বাছাই (বৈবাহিক অবস্থা, ঋণের উদ্দেশ্য/ধরন, আংশিক/সম্পূর্ণ, শেয়ার/সঞ্চয়) গোল দাগে চিহ্নিত; কোড `components/PaperForms.tsx`
- [x] **সদস্যপদের আবেদন পত্র** (আবেদনের পাতা → "আবেদনপত্র প্রিন্ট") — ছবি; প্রথম অংশ: নাম, পিতা, মাতা, স্বামী/স্ত্রী, **বৈবাহিক অবস্থা**, বয়স (আবেদনের দিনে), গ্রাম/মহল্লা, পেশা প্রধান ও **অপ্রধান**; দ্বিতীয় অংশ: নিজের ও বর্গা/বন্ধকী জমি এবং উপ-প্রকল্পে উপকৃত জমি (জমির রেকর্ড থেকে, একরে — সেচের উৎস থাকা জমি = উপকৃত), **জলাভূমি** (নিজের ও ব্যবহারের), **পরিবারের বাৎসরিক আয়**, নমিনি; তৃতীয় অংশ: অঙ্গীকার; পরিচয়দানকারী (প্রস্তাবক, সদস্য নং সহ), নমিনি, আবেদনকারী, হিসাবরক্ষক-সম্পাদক-সভাপতির সীল ও স্বাক্ষর
- [x] **ঋণের আবেদন** (ঋণের পাতা → "আবেদনপত্র") — বার্ষিক মুনাফা (সুদের হার), ছবি, ঋণগ্রহীতার নাম-পিতা-গ্রাম-পোষ্ট-উপজেলা-জেলা-সদস্য নং, **উদ্দেশ্য** (পারিবারিক/ব্যবসা/মৎস্য/পশু পালন/রিক্সা/কৃষি — ফর্মে বাছাই বা লেখা), টাকা ও কথায়; ঋণ উপ-কমিটির সুপারিশ (অনুমোদনের পর টাকা ও পরিশোধের শেষ তারিখ), ঋণের ধরন মৌসুম ভিত্তিক/মাসিক, মঞ্জুরি, সম্পাদক-সভাপতির স্বাক্ষর
- [x] **অঙ্গীকার নামা** (ঋণের পাতা → "অঙ্গীকারনামা") — ঋণগ্রহীতা, টাকা, ফেরতের ধরন; **পারিবারিক জামিনদার** (নতুন — সদস্য না হলেও চলবে: নাম, পিতা, সম্পর্ক, ঠিকানা, মোবাইল, সদস্য নং থাকলে; ঋণের ফর্মে) ও সাধারণ সদস্য জামিনদার; আহ্বায়ক, সম্পাদক, সভাপতি
- [x] **শেয়ার/সঞ্চয় উত্তোলনের আবেদন** (উত্তোলনের লেনদেনের প্রিন্ট) — আংশিক/সম্পূর্ণ (উত্তোলনের পর জের শূন্য হলে সম্পূর্ণ), শেয়ার/সঞ্চয়, মোট শেয়ার/সঞ্চয় = উত্তোলনের আগের জের, মোট উত্তোলন, স্থিতি, সদস্য কোড
- [x] **ঋণ ফরম ফি** — ঋণের আবেদনের সময় দিলে সমিতির নগদে জমা, আয় "ঋণ ফরম বিক্রয়" (হিসাব কী `loan_form_income`)
- [x] নতুন ঘর (migration `2026_11_25_120000_paper_form_fields`): `farmers.marital_status`, `farmers.secondary_occupation` (কৃষকের ফর্ম ও সদস্যপদের আবেদনে), `membership_applications.wetland_own_decimal / wetland_used_decimal / annual_income`, `loans.family_guarantor` (JSON), `loans.form_fee`, `loans.form_fee_journal_id`
- [x] Feature test: নতুন ২টি (ঋণ ফরম ফি ও জামিনদার; সদস্যপদের ফর্মের ঘর ও জমির হিসাব)

### বাকি কাজ

_হালনাগাদ: ০৪-১০-২০২৬।_ সফটওয়্যারের ১০টি ফেজ শেষ, মেন্যুর সব পাতা লাইভে চালু; ফেজ ১১ (ওয়েবসাইট) ও ফেজ ১২ (পানি সরবরাহ) লাইভে। বাকি আছে নিচের কাজগুলো।

#### পানি সরবরাহ ও ওয়েবসাইট
- [x] পানি সরবরাহ লাইভে deploy (০৪/১০/২০২৬; আগে ডাটাবেজ ব্যাকআপ `polsha-20261004-202947.sql.gz`)
- [ ] সমিতি: সংযোগের ধরনগুলোর মাসিক ফি ও সংযোগ ফি ঠিক করা (এখন ০ — ফি না দিলে বিল হয় না)
- [ ] সমিতি: সেটিংস → ওয়েবসাইটে কমিটির নাম/ছবি, নোটিশ, গ্যালারি, সোশ্যাল লিংক, নিজের ছবি, যোগাযোগ ও ম্যাপ বসানো; সাধারণ সেটিংসে ফোন, ঠিকানা ও নিবন্ধন নং
- [x] পানির পরের ধাপ (০৫/১০/২০২৬) — নিচে "ফেজ ১২ক" অংশে
- [x] সেটিংসের ৮টি ট্যাব — সারি পাশে স্ক্রল করে, আর খোলা ট্যাবটি নিজে থেকে দৃশ্যমান জায়গায় আসে
- [x] ডিপ্লয়ের পর পুরোনো release (`backend.old`) থেকে ডাটাবেজ ব্যাকআপের দ্বিতীয় কপি সরানো হয় (ডিস্ক বাঁচে); আগের release-এ ফেরার নির্দেশনায় ব্যাকআপ ফিরিয়ে আনার ধাপ যোগ

#### ক. নতুন নকশায় আনা (ডিজাইন স্যাম্পল অনুযায়ী, পিক্সেল টু পিক্সেল)

নতুন নকশায় আনা হয়ে গেছে:
- [x] Dashboard
- [x] 👨‍🌾 Farmers & Members — সব পাতা (Farmer List, Farmer Profile, Add/Edit Farmer, Membership Applications ও আবেদন ফর্ম, Member List, Voter List, Farmer Merge ফর্ম ও Farmer Merge List, Deleted Farmers, Patwari List, Mouza Management)
- [x] 🌾 Land Management — সব পাতা (Land List, Add Land, Land Profile, Owner & Cultivator, Borga, Land Transfer ফর্ম/বিস্তারিত, Land Transfer List, Land History List, Land Types, Land Reports)
- [x] ⚙️ Settings — ৭টি সেটিংস পাতা

চালু আছে কিন্তু এখনো পুরোনো সাধারণ নকশায় (স্যাম্পল পেলে, না হলে "একই স্টাইলে"):
- [x] 💧 Irrigation — Seasons, Irrigation Invoices, Irrigation Rates, Old Receipt Entry, Billing Split Preview, Season / Land-Type Lookup, Categories, Category Rates, Rate Audit History, Due Mismatch (সঙ্গে সেচ চার্জ আদায় — Cash & Payments → Payments)
- [x] 💰 Savings — সহজ করে সাজানো (সমিতির সিদ্ধান্ত, ২৯-০৯-২০২৬): মেন্যুতে শুধু ৬টি পাতা — সঞ্চয় হিসাবের তালিকা, শেয়ার আদায়ের তালিকা, উত্তোলনের তালিকা, উত্তোলন অনুমোদন, হিসাব বন্ধ, হিসাবের ইতিহাস। আগের তিন স্তরের মেন্যু, আলাদা জমার পাতা, হিসাব খোলার পাতা, বিবরণী ও রিপোর্ট পাতা পুরোপুরি সরানো; পুরোনো ঠিকানা খুললে নতুন পাতায় যায়। Voter History, Voter Audit, Admission Register শুধু "কৃষক ও সদস্য" গ্রুপে।
  - নিয়ম: সঞ্চয়, শেয়ার ও ঋণ শুধু সদস্যের। সদস্যপদ অনুমোদন হলে (বা পুরোনো খাতার/ইমপোর্ট করা সদস্য যোগ হলে) সঞ্চয় ও শেয়ার হিসাব নিজে থেকে খোলে; আগের সদস্যদের যাঁদের হিসাব ছিল না, আপডেটের সময় একবারে খুলে দেওয়া হয়েছে। সদস্য নন এমন কৃষকের প্রোফাইলে সঞ্চয়/শেয়ার/ঋণ ট্যাবে "সদস্য নন" বার্তা ও আবেদনের বোতাম। আবেদনের প্রাথমিক শেয়ারের টাকা নিজে থেকে জমা হয় না (টাকা নেওয়া হয়েছে কি না আবেদনে লেখা থাকে না) — প্রথম শেয়ার আদায় স্বাভাবিকভাবে এন্ট্রি করতে হয়
  - সঞ্চয় হিসাবের তালিকা: সঞ্চয়/শেয়ার দুটোই; প্রতিটি সারিতে "জমা নিন" (শেয়ারে "শেয়ার আদায়") — রশিদসহ; "দেখুন" থেকে হিসাবের পাতা ও বিবরণী (প্রিন্ট/Excel); হিসাব বন্ধ ও ইতিহাস
  - শেয়ার আদায়ের তালিকা (নতুন আদায় — শেয়ার সংখ্যা দিলে টাকা নিজে বসে), উত্তোলনের তালিকা (নতুন উত্তোলন — উত্তোলনযোগ্য জের পর্যন্ত, অনুমোদনে যায়), উত্তোলন অনুমোদন (এখানেই অনুমোদন/প্রত্যাখ্যান; যিনি এন্ট্রি করেছেন তিনি পারেন না), হিসাব বন্ধ (জের শূন্য → আবেদন → ম্যানেজারের অনুমোদন; অপেক্ষার সময় লেনদেন বন্ধ; সদস্যপদ বাতিল হলে হিসাবও বন্ধ, আবার চালু হলে খোলে), হিসাবের ইতিহাস (খোলা, বন্ধের আবেদন, বন্ধ, নামঞ্জুর, আবার চালু); প্রতিটি লেনদেনের পাতায় তার নিজের ইতিহাস
  - রিপোর্ট সেন্টারে নতুন ৫টি রিপোর্ট: সঞ্চয় ও শেয়ার আদায়, সঞ্চয় জমা, সঞ্চয় উত্তোলন, সঞ্চয় জের (যেকোনো তারিখ পর্যন্ত), শেয়ার মূলধন। সঙ্গে ঠিক করা: রিপোর্ট সেন্টারের "সদস্যের হিসাব বিবরণী" আসল লেনদেনের বদলে দুটি অর্থহীন সারি দেখাত; নাম দিয়ে খুঁজলে সঞ্চয়/শেয়ার হিসাব ও ঋণের সব রেকর্ড চলে আসত
- [x] 🏦 Loans — অনুমোদিত নকশার ধাঁচে (৩০-০৯-২০২৬):
  - ঋণের তালিকা (অপেক্ষমাণ ও অনুমোদিত ঋণ একই পাতায় অবস্থা বাছাই করে): ৪ কার্ড — মোট ঋণ, চলমান ঋণের বাকি আসল, অপেক্ষমাণ/বিতরণ বাকি, মেয়াদোত্তীর্ণ কিস্তি; ফিল্টার, কলাম বাছাই, এক্সপোর্ট; সারি থেকে কিস্তি জমা/বিতরণ/পরিশোধের তালিকা
  - ঋণ পরিশোধ: আসল/সুদ/জরিমানার কার্ড (ফিল্টার অনুযায়ী), রশিদ প্রিন্ট; একটি ঋণের সব পরিশোধ আলাদা করে দেখা যায়
  - ঋণের বকেয়া: ১–৩০ / ৩১–৯০ / ৯০+ দিনের মেয়াদোত্তীর্ণ ও মোট এখন দেয় কার্ড, তারিখ ও আগামী কিস্তির দিন দিয়ে ছাঁকা
  - ঋণের আবেদন: ধাপভিত্তিক ফর্ম, পাশে ঋণসীমা ও সম্ভাব্য কিস্তির তালিকা
  - ঋণের বিস্তারিত: ঋণ নং ও অবস্থা, আসল বাকি / সুদ বাকি / এখন দেয়; সদস্য ও জামিনদার, ঋণের শর্ত; কিস্তির তালিকা, ঋণ বিবরণী ও রশিদ ট্যাবে
  - রশিদের বিস্তারিত: পর্দায় বিস্তারিত, কাগজে শুধু রশিদ; তালিকার প্রিন্ট বোতাম সরাসরি প্রিন্ট খোলে
  - ঋণের প্ল্যান: কার্ড, খোঁজা, অবস্থা; সম্পাদনার ফর্ম আগের মতো
  - ঋণের বিস্তারিত/কিস্তিসূচি/কিস্তি (খোঁজার পাতা) ও জামিনদার আগের সাধারণ পাতায় আছে
- [x] 💳 Cash & Payments — অনুমোদিত নকশার ধাঁচে (৩০-০৯-২০২৬):
  - রশিদ তালিকা: ৪ কার্ড — মোট রশিদ, মোট আদায়, আজকের আদায়, বাতিল/বাতিলের অপেক্ষায়; ফিল্টার, এক্সপোর্ট, সারি থেকে সরাসরি প্রিন্ট
  - একত্রিত পেমেন্ট: মোট আদায় এবং সেচ / ঋণ / সঞ্চয় + শেয়ারে কত গেল তার কার্ড (ফিল্টার অনুযায়ী); সমন্বিত আদায়ের ফর্ম ধাপে ধাপে, পাশে প্রদানকারীর তথ্য ও রশিদের সারাংশ
  - দুই ধরনের রশিদের বিস্তারিত: পর্দায় বিস্তারিত (তারিখ, টাকা, খাত/ইনভয়েস, ভাউচার), কাগজে শুধু রশিদ (QR সহ); তালিকার প্রিন্ট বোতাম সরাসরি প্রিন্ট খোলে
  - QR স্ক্যানার (ক্যামেরা বা কোড লিখে, পাশে সাম্প্রতিক স্ক্যান) ও QR স্ক্যান ইতিহাস (মোট/পাওয়া গেছে/পাওয়া যায়নি/আজকের কার্ড)
  - ক্যাশ বই: হিসাব ও তারিখ বেছে প্রারম্ভিক জের, মোট জমা, মোট খরচ, সমাপনী জের; হাতে নগদ: নগদ ও ব্যাংকের তহবিল একই তালিকায়, সারি থেকে জমা/খরচ/স্থানান্তর
  - দিন শেষের নগদ মিলান ও নগদ অডিট (বন্ধ দিনের রেজিস্টার): মোট বন্ধ দিন, গরমিলের দিন, খোলার অনুরোধ, বন্ধ হয়নি এমন দিনের কার্ড; রেজিস্টার থেকে যেকোনো দিন খুলে দেখা যায়
  - অনুমোদন: আমার কাছে অপেক্ষমাণ ও আমার পাঠানো (অপেক্ষমাণ/অনুমোদিত/প্রত্যাখ্যাত) কার্ড, ট্যাব, মডিউল ও অবস্থা দিয়ে ছাঁকা
- [x] **বাংলাদেশের সব এলাকা ও ঠিকানার ঘর ঠিক করা (০৪/১০/২০২৬):**
  - সব ৮টি বিভাগ, ৬৪টি জেলা, ৪৯৪টি উপজেলা ও ৪,৫৪০টি ইউনিয়ন (বাংলা ও ইংরেজি নাম) — খোলা ডেটাসেট nuhil/bangladesh-geocode (MIT) থেকে, ফাইল `backend/database/data/bd-locations.json`। কমান্ড: `php artisan locations:import-bd` — আগে থেকে থাকা এলাকা নাম মিলিয়ে রাখে, শুধু যা নেই তা যোগ করে; বারবার চালানো নিরাপদ। নতুন ইনস্টল ও `demo:purge`-এর পরেও নিজে চলে।
  - গ্রামের দেশজোড়া কোনো খোলা তালিকা নেই: কৃষক ফর্মে গ্রামের তালিকার নিচেই "নতুন গ্রামের নাম + যোগ করুন" (এলাকা যোগের অনুমতি থাকলে)।
  - মৌজাও একইভাবে ফর্ম থেকে যোগ করা যায় (নাম ও JL নং; বাছাই করা গ্রামের সাথে যুক্ত হয়)। গ্রামের সাথে মৌজা না থাকলে ইউনিয়নের মৌজাগুলো দেখায়; কৃষক সংরক্ষণের সময় একই ইউনিয়নের মৌজা ও গ্রাম নিজে যুক্ত হয় (অন্য ইউনিয়নের মৌজা আগের মতো বাতিল)।
- [x] **সহজ সম্পদ ও হিসাব মডিউল (০৪/১০/২০২৬, সমিতির সিদ্ধান্তে; সাইড ন্যাভ অপরিবর্তিত):**
  - পাতার ভেতরে ট্যাব: ভাউচার ↔ জার্নাল এন্ট্রি ↔ প্রারম্ভিক নগদ জের; মাসিক ব্যাংক মিলকরণ ↔ পেমেন্ট মিলকরণ ↔ শেয়ার মূলধন মিলকরণ ↔ উৎস বনাম খতিয়ান ↔ লেজার সঠিকতা; ব্যাংক হিসাব ↔ সেচের নগদ ও ব্যাংক; অনলাইন পেমেন্ট অনুরোধ ↔ পেমেন্ট মিলকরণ; সম্পদ রেজিস্টার ↔ স্টক ↔ বিক্রয়; স্থানান্তর ↔ স্থাপন ↔ মেরামত ↔ মেরামত সূচি; QR স্ক্যানার ↔ QR ইতিহাস।
  - জার্নাল এন্ট্রিতে "সহজ এন্ট্রি" ট্যাব (ডিফল্ট): টাকা গেল (খরচ) / টাকা এলো (আয়) / নগদ ↔ ব্যাংক — খাত, টাকা, নগদ বা ব্যাংক বাছাই করলে সফটওয়্যার নিজে ডেবিট-ক্রেডিট বানায় (পরিশোধ/প্রাপ্তি/কন্ট্রা ভাউচার); জার্নালের মতোই ম্যানেজারের অনুমোদনের পর পোস্ট। "বিস্তারিত এন্ট্রি (ডেবিট-ক্রেডিট)" আগের মতো।
  - ভাউচার তালিকায় প্রতিটি ভাউচারের নিচে সাধারণ ভাষায়: "টাকা এলো — খাত (জমা: নগদ/ব্যাংক)", "টাকা গেল — খাত (… থেকে)", "স্থানান্তর — … থেকে …", "সমন্বয় — …"।
  - নতুন সম্পদ ফর্ম: নাম, শ্রেণি, অবস্থান, দায়িত্বপ্রাপ্ত, তারিখ, ক্রয়মূল্য, পরিশোধের মাধ্যম সামনে; ইংরেজি নাম, ব্র্যান্ড, সিরিয়াল, সরবরাহকারী, মৌজা, মন্তব্য, অবশিষ্ট মূল্য ও আয়ুষ্কাল (খালি রাখলে শ্রেণি থেকে), রেফারেন্স "আরও তথ্য"-তে।
  - সম্পদের পাতায় সরাসরি বোতাম: স্থানান্তর, মেরামতে পাঠান, মেরামত শেষ (বাকি চলাচল "আরও"-তে)।
  - মেরামত এক ধাপে: "মেরামতে পাঠান"-এ কী মেরামত ও কবে ফেরত আসার কথা দিলে মেরামত সূচিতে কাজও তৈরি হয়; "মেরামত শেষ"-এ খরচ দিলে কাজ সম্পন্ন (খরচের ভাউচার) ও সম্পদ ফেরত — একসাথে।
- [x] **সহজ কৃষক ও জমি মডিউল (০৩/১০/২০২৬, সমিতির সিদ্ধান্তে; সাইড ন্যাভ অপরিবর্তিত):**
  - পাতার ভেতরে ট্যাব (মেন্যু যেমন ছিল তেমন): সব কৃষক ↔ মুছে ফেলা কৃষক; সদস্য তালিকা ↔ ভর্তি রেজিস্টার; ভোটার তালিকা ↔ ইতিহাস ↔ অডিট; কৃষক একীকরণ ↔ সম্ভাব্য ডুপ্লিকেট; পাটোয়ারী ↔ মৌজা; মালিক ও চাষি ↔ বর্গা; নতুন হস্তান্তর ↔ হস্তান্তরের তালিকা; জমির প্রোফাইল ↔ জমির ইতিহাস।
  - নতুন কৃষক ফর্ম: প্রথমে শুধু নাম, পিতা, লিঙ্গ, NID, মোবাইল ও ঠিকানা (গ্রাম, মৌজা, পাড়া); বিভাগ–ইউনিয়ন সমিতির ডিফল্ট এলাকা থেকে বসে ("এলাকা বদলান" দিয়ে খোলে)। বাকি সব (মাতা, জন্মতারিখ, ইমেইল, পেশা, ছবি-ডকুমেন্ট, পরিবার, খানা) "আরও তথ্য (ঐচ্ছিক)"-তে।
  - সদস্যপদ আবেদন: কৃষক, তারিখ, ভর্তি ফি, শেয়ার, ফি পরিশোধ ও নমিনি সামনে; পেশা, শিক্ষা, প্রস্তাবক/সমর্থক, সভার সিদ্ধান্ত, ডকুমেন্ট "আরও তথ্য"-তে। অনুমোদন আগের মতোই লাগে।
  - ফি পরিশোধিত হলে অনুমোদনের দিনেই প্রাথমিক শেয়ারের টাকা সদস্যের শেয়ার হিসাবে জমা হয়; আবেদনের পাতায় "ভর্তি রশিদ প্রিন্ট" (ভর্তি ফি + প্রাথমিক শেয়ার, ভাউচার ও লেনদেন নং)।
  - নতুন জমি ফর্ম: পরিমাণ শতকে (পাশে একর হিসাব); সামনে মৌলিক তথ্য, সেচের ধরন, মালিক, চাষি ও বর্গা; অবস্থান (জেলা–GPS), সেচকৃত জমি, অবস্থা, মন্তব্য, ডকুমেন্ট "আরও তথ্য"-তে (সম্পাদনায় খোলা)।
  - জমির পাতায় "মালিকানা হস্তান্তর" ও "চাষি পরিবর্তন/দিন" সরাসরি বোতাম।
  - জমি হস্তান্তর ৩ ধাপে, একবারে এক ধাপ: কোন মালিক → কাকে → কত অংশ ও তারিখ (দলিলসহ জমা)।
- [x] **টাকার রশিদের নতুন ডিজাইন — রেফারেন্স সাইটের রশিদের মতো (০৩/১০/২০২৬):** সেচ, কম্বাইন্ড, ঋণের কিস্তি ও সঞ্চয়/শেয়ার — চারটি রশিদই একই ধাঁচে।
  - এক A4 পাতায় দুই কপি (কৃষক/সদস্য কপি ও অফিস কপি), মাঝে কাটার ড্যাশ লাইন; নতুন ইনস্টলে ডিফল্ট ২ কপি (রশিদ সেটিংসে বদলানো যায়)।
  - ওপরে বাঁয়ে লোগো ও সমিতির নাম, মাঝে নীল আন্ডারলাইন করা শিরোনাম, ডানে QR ও "যাচাই করুন"; রশিদ নং, আদায়ের তথ্য, সংগৃহীত তারিখ; জলছাপে সমিতির নাম।
  - নীল বক্সে "লেবেল : মান" লাইন। সেচের রশিদে: কৃষক/মালিকের নাম ও আইডি, পিতা/স্বামীর নাম, গ্রাম/মোবাইল, কৃষক ও মালিক সদস্য কিনা, মৌজা, জমির ধরন/রেট, দাগ, জমির পরিমাণ, চার্জ (হাল)/জরিমানা, চার্জ (বকেয়া)/জরিমানা, মোট আদায়, কথায়, আদায়ের পর বকেয়া, খতিয়ান/পাটোয়ারীর নাম ও মোবাইল।
  - নিচে দুই পাশে স্বাক্ষরের লাইন (আদায়কারীর স্বাক্ষরের ছবি থাকলে বসে), "এটি সিস্টেম-জেনারেটেড রশিদ" লেখা; আবার প্রিন্টে "প্রতিলিপি — কপি N"।
- [x] **আয়-ব্যয় নগদ বই — সমিতি ও সেচ, খাতার ধাঁচে (০৩/১০/২০২৬, রেফারেন্স সাইট অনুযায়ী):** ক্যাশ বই ও খতিয়ান → আয়-ব্যয় নগদ বই (সাইড ন্যাভ অপরিবর্তিত)।
  - পাতার ওপরে ৩টি ট্যাব: সমিতির আয়-ব্যয় নগদ বই · সেচের আয়-ব্যয় নগদ বই · সব আয়-ব্যয় এন্ট্রি (আগের তালিকা)।
  - শুরু ও শেষ তারিখ, রিপোর্টের ধরন (আয় ও ব্যয় / শুধু আয় / শুধু ব্যয়); Excel, CSV, প্রিন্ট (আড়াআড়ি, সব লাইন)।
  - বাঁয়ে সমিতির নাম, ঠিকানা, মোবাইল, ইমেইল; ডানে বইয়ের নাম, সময়কাল, "আয় ও ব্যয়"।
  - প্রতিটি নগদ ভাউচার এক লাইনে: তারিখ, রশিদ/ভাউচার নং, কার কাছ থেকে/কাকে, খাতের কলামে টাকা, মোট, দিনের মোট। সমিতির আয়ে শেয়ার, সঞ্চয়, ব্যাংক থেকে উত্তোলন, ঋণ আদায়, সুদ ও জরিমানা ইত্যাদি; সেচের আয়ে সেচ চার্জ; ব্যয়ে ব্যাংকে জমা, ঋণ বিতরণ, ফেরত ও প্রতিটি খরচের খাত আলাদা কলামে (বেশি হলে বিবিধে)।
  - নিচে মোট আয় / পূর্ববর্তী জের / সর্বমোট আয় এবং মোট ব্যয় / হাতে নগদ জের / সর্বমোট ব্যয়; কলামের মোটে ক্লিক করলে পেছনের লেনদেন দেখা যায়; প্রতি পাশে ২৫ লাইনের পাতা।
  - মাঠ-আদায় জমা দুই তহবিলে ভাগ হলে প্রতিটি বইয়ে নিজের অংশটুকু আসে। API: GET /cashbook/income-expense-book?stream=society|irrigation (IncomeExpenseCashBookService)।
- [x] **সমিতির নগদ বিবরণী — অডিটের ধাঁচে (০৩/১০/২০২৬, নমুনা ছবি অনুযায়ী):** ক্যাশ বই ও খতিয়ান → সমিতির নগদ বিবরণী।
  - সেচের বিবরণীর মতো একই পাতা (তারিখ, প্রারম্ভিক তহবিল, Excel ও প্রিন্ট): আয়ের খাত | ব্যয়ের খাত, মোট, প্রারম্ভিক ও হাতে নগদ তহবিল, স্বাক্ষর।
  - সমিতির তহবিল = সমিতির নগদ + বিবিধ নগদ; নগদ ব্যাংকে জমা ও ব্যাংক থেকে উত্তোলন আলাদা খাত হিসেবে আসে, তাই হাতে নগদ তহবিল = আসল হাতের নগদ।
  - নিচে পর্যবেক্ষণ (ব্যাংক হিসাব): প্রতিটি ব্যাংক হিসাবের শুরুর জের, প্রাপ্ত সুদ, কর্তনকৃত ব্যাংক চার্জ, জমা, উত্তোলন, শেষের জের ও মোট।
- [x] **সেচ নগদ বিবরণী — অডিটের ধাঁচে (০৩/১০/২০২৬, নমুনা ছবি অনুযায়ী):** ক্যাশ বই ও খতিয়ান → সেচ নগদ বিবরণী।
  - শুরু ও শেষ তারিখ (ডিফল্ট চলতি অর্থবছর), প্রারম্ভিক তহবিল (খালি রাখলে হিসাব থেকে); CSV ও প্রিন্ট/PDF।
  - এক পাতায় বাঁয়ে আয়ের খাত, ডানে ব্যয়ের খাত (হিসাবভিত্তিক); মোট আয়/ব্যয়, প্রারম্ভিক তহবিল, হাতে নগদ তহবিল, সর্বমোট, শেষ তারিখে ব্যাংক জমা; নিচে নিরীক্ষা কর্মকর্তা, সভাপতি, সাধারণ সম্পাদক, কোষাধ্যক্ষ ও কমিটির সদস্যদের স্বাক্ষরের জায়গা।
  - সেচের নগদ ↔ ব্যাংক স্থানান্তর আয়/ব্যয় নয় (ব্যাংক জমায় দেখায়); মাঠ-আদায় জমা ও বাতিল রশিদ সেচ চার্জ আদায়ের সাথে নিট।
- [x] **সহজ সেচ মডিউল (০৩/১০/২০২৬, সমিতির সিদ্ধান্তে):**
  - মেনু ১০ → ৬টি: মৌসুম, সেচের রেট, বিল তৈরি, সেচ ইনভয়েস, সেচ বকেয়া, পুরোনো রশিদ এন্ট্রি। "অনুসন্ধান" ও "সেচ বকেয়া অমিল" অডিট ও পর্যবেক্ষণ গ্রুপে।
  - "সেচের রেট" এক পাতায় ট্যাবে: রেটের তালিকা, উৎস × জমির ধরন ছক, রেট বদলের ইতিহাস, সেচের উৎস (অ্যাডমিন)। পুরোনো ক্যাটাগরিভিত্তিক রেট ও রেট অডিটের লিংক এখানে আনে।
  - "আগের মৌসুমের রেট কপি": নতুন মৌসুমে আগের মৌসুমের সব উৎস/জমির ধরনের রেট একবারে, দরকারে বদলে; সব মিলে একটাই অনুমোদন (irrigation.rate_batch), অনুমোদনে একসাথে চালু।
  - "বিল তৈরি" এক পাতায় ট্যাবে: একসাথে অনেক জমির বিল, একটি জমির বিল (জমির পাতা থেকে আসা লিংক ঠিক জমি নিয়ে খোলে)।
  - "সেচ বকেয়া" মেনুতে; প্রতিটি সারি থেকে সরাসরি টাকা আদায়।
- [x] **সহজ নগদ ও পেমেন্ট (০২/১০/২০২৬, সমিতির সিদ্ধান্তে):**
  - মেনু ১০ → ৮টি: টাকা আদায়, রশিদ, মাঠে আদায় (মোবাইল), দিন বন্ধ, হাতে নগদ, QR স্ক্যানার, QR স্ক্যান ইতিহাস, অনুমোদন। "ক্যাশ বই" শুধু "ক্যাশ বই ও খতিয়ান" গ্রুপে।
  - "টাকা আদায়" এক জায়গায়:
    - ট্যাব "একজন কৃষক — সব বকেয়া": কৃষক খোঁজা বা কার্ডের QR; ঋণ/সেচ/শেয়ার/সঞ্চয়ের ভাগ নিজে থেকে হয়, "ভাগ বদলান" চাপলে হাতে বদলানো যায়।
    - সেখানে তারিখ "আজ" আর মাধ্যম "নগদ" আগে থেকে বসানো; অন্য তারিখ, মাধ্যম বা মন্তব্য লাগলে তবেই ঘরগুলো খোলে।
    - ট্যাব "একসাথে অনেক কৃষকের সেচ বিল": আগের "পেমেন্ট" পাতা।
  - "রশিদ" এক জায়গায়: ট্যাব "সমন্বিত রশিদ" ও "সেচের রশিদ"। পুরোনো "একত্রিত পেমেন্ট"-এর লিংক এখানে নিয়ে আসে।
  - "দিন বন্ধ" সরাসরি খোলে। উপরে তিনটি সংখ্যা: খাতা অনুযায়ী থাকার কথা, গুনে পাওয়া, গরমিল। নোট গুনে হিসাব ঐচ্ছিক, ভাঁজ করা।
  - "হাতে নগদ"-এ উপরে তিনটি বড় বাটন: টাকা জমা, খরচ, স্থানান্তর।
- [x] 📒 Cash Book & Ledger — অনুমোদিত নকশার ধাঁচে (৩০-০৯-২০২৬):
  - সেচ নগদ বিবরণী ও সমিতির নগদ বিবরণী: প্রারম্ভিক জের, মোট জমা, মোট খরচ, সমাপনী জেরের কার্ড; তারিখ ও খোঁজা, প্রতিটি লাইনের চলতি জের, ভাউচারে লিংক, এক্সপোর্ট (Excel/CSV/প্রিন্ট)
  - আয়-ব্যয় নগদ বই: মোট আয়, মোট ব্যয়, নিট উদ্বৃত্ত/ঘাটতি; আয়/ব্যয় ও খাত দিয়ে ছাঁকা
  - ক্যাশ বই (খতিয়ান): যেকোনো হিসাবের খতিয়ান (নগদ ও পেমেন্টের সাথে একই পাতা)
  - Export অডিট: কে কখন কোন তালিকা/রিপোর্ট এক্সপোর্ট বা প্রিন্ট করেছেন — মোট, আজকের, এই মাসের এক্সপোর্ট ও ইউজারের কার্ড; ইউজার, ফরম্যাট ও তারিখ দিয়ে ছাঁকা, প্রতিটির ফিল্টার দেখা যায়
- [x] 🏢 Assets — অনুমোদিত নকশার ধাঁচে (৩০-০৯-২০২৬):
  - সম্পদ ড্যাশবোর্ড: চালু সম্পদ, ক্রয়মূল্য, অবচয়, বর্তমান মূল্যের কার্ড; স্ট্যাটাস ও ভৌত অবস্থার বার, সার্ভিস/মেরামতের হিসাব, শ্রেণিভিত্তিক মূল্য, সাম্প্রতিক চলাচল
  - সম্পদ রেজিস্টার / স্টক / বিক্রয়: কার্ড (মূল্য, স্টক, স্থাপিত, মেরামতে, বিক্রয়ের অবস্থা), ফিল্টার, এক্সপোর্ট; বিক্রয় পাতা থেকেই বিক্রয়/বাতিলের আবেদন
  - সম্পদ স্থানান্তর / স্থাপন / মেরামত: কার্ড ও তালিকা; সম্পদ বেছে এই পাতা থেকেই স্থানান্তর, স্থাপন, স্টকে ফেরত, মেরামতে পাঠানো ও মেরামত শেষ করা যায়
  - মেরামত সূচি: নির্ধারিত, মেয়াদোত্তীর্ণ, ৩০ দিনের মধ্যে, এ বছর সম্পন্ন (খরচসহ); খোঁজা ও ধরন; এখান থেকেই নতুন কাজ নির্ধারণ ও সম্পন্ন/বাতিল
  - সম্পদের বিস্তারিত: মূল্য ও অবচয়ের কার্ড, তথ্য, অবস্থান, QR লেবেল, চলাচল/মেরামত/অবচয়ের ইতিহাস; না থাকা সম্পদে "পাওয়া যায়নি" দেখায়
  - নতুন সম্পদ / সম্পাদনা: ধাপভিত্তিক ফর্ম, পাশে মাসিক ও বার্ষিক অবচয়ের হিসাব ও শ্রেণির নিয়ম
  - সম্পদের রিপোর্ট: কার্ড ও চারটি রিপোর্ট (রেজিস্টার, ধরনভিত্তিক, অবচয়, মেরামত) — ফিল্টার, প্রিন্ট ও এক্সপোর্টসহ
- [x] 📊 Accounting — অনুমোদিত নকশার ধাঁচে (৩০-০৯-২০২৬), ১৪টি পাতা:
  - ভাউচার: মোট, এই মাসে পোস্টেড (টাকাসহ), অনুমোদনের অপেক্ষায়, রিভার্সড কার্ড; ধরন/অবস্থা/হিসাব/তারিখ দিয়ে ছাঁকা, এক্সপোর্ট
  - জার্নাল এন্ট্রি ও প্রারম্ভিক নগদ জের: ধাপভিত্তিক ফর্ম, পাশে ডেবিট-ক্রেডিটের চলতি হিসাব; ভাউচারের বিস্তারিত পাতা নতুন করে (তথ্য, প্রস্তুত/অনুমোদন, লাইন, রিভার্সাল)
  - হিসাবের তালিকা: গাছ আকারে, সম্পদ / দায়+মূলধন / আয়−ব্যয়ের কার্ড, ধরন-রকম-অবস্থা দিয়ে ছাঁকা, সারি থেকে খতিয়ান/উপ-হিসাব/সম্পাদনা
  - ব্যাংক হিসাব: মোট জের, সক্রিয় হিসাব, এফডিআর, ৩০ দিনে মেয়াদপূর্তির কার্ড; সারি থেকে স্টেটমেন্ট, জমা, স্থানান্তর
  - মাসিক ব্যাংক মিলকরণ: তালিকা (গত মাস কয়টি ব্যাংক মেলানো হয়েছে) ও বিস্তারিত (স্টেটমেন্ট বনাম খাতা, পার্থক্য, লাইন মেলানো)
  - হিসাবকাল বন্ধ, অনলাইন পেমেন্ট অনুরোধ, লেজার সঠিকতা, শেয়ার মূলধন মিলকরণ: কার্ড, ফিল্টার ও নতুন নকশা
  - আর্থিক সারসংক্ষেপ, উৎস বনাম খতিয়ান, সেচের নগদ ও ব্যাংক, পেমেন্ট মিলকরণ: রিপোর্টের নিজের সারাংশ/মোট কার্ডে দেখায়, রিপোর্ট আগের মতো ফিল্টার/প্রিন্ট/এক্সপোর্টসহ
- [x] 📑 Reports ও 🔍 Audit & Monitoring — অনুমোদিত নকশার ধাঁচে (০১-১০-২০২৬):
  - আদায়ের / বকেয়ার / অডিট রিপোর্ট (আর ভোটার ইতিহাস, ভোটার অডিট, জামিনদার): একই রিপোর্ট-কাঠামো — রিপোর্টের নিজের সারাংশ কার্ডে, প্রতিটি রিপোর্ট ট্যাবে, ফিল্টার/প্রিন্ট/এক্সপোর্টসহ
  - সিস্টেম অডিট লগ: মোট, আজকের লগ, আজ কাজ করেছেন, আজ মুছে ফেলা কার্ড; ইউজার/মডিউল/কাজ/রেকর্ড/তারিখ দিয়ে ছাঁকা; আগের-নতুন মানের বিস্তারিত
  - ডেটা সঠিকতা স্ক্যান: সর্বশেষ স্ক্যানের অসঙ্গতি ও গুরুতর সমস্যা, মোট স্ক্যান; স্ক্যানের ফলাফল আলাদা বাক্সে
  - দৈনিক মিলকরণ: নগদ ও পেমেন্টের দিন বন্ধের পাতা (আগেই নতুন নকশায়)
- [x] 👤 Admin — অনুমোদিত নকশার ধাঁচে (০১-১০-২০২৬):
  - ইউজার: মোট, সক্রিয়, লক, আজ লগইন কার্ড; সারি থেকে দেখা/সম্পাদনা/নিষ্ক্রিয়/পাসওয়ার্ড রিসেট/লগআউট; ইউজারের বিস্তারিত (তথ্য, রোল, লগইন ও কাজের ইতিহাস) ও ধাপভিত্তিক ফর্ম
  - রোল ও অনুমতি: রোলের কার্ড ও তালিকা; অনুমতির পাতায় রোল বাছাই, দেওয়া অনুমতি/সম্পূর্ণ মডিউল/অসংরক্ষিত পরিবর্তনের কার্ড, মডিউল × কাজের ছক
  - মৌজা ডেটা হেলথ ও রশিদ সিরিয়াল প্রশাসন: কার্ড, যাচাইয়ের টাইল, মৌজাভিত্তিক হিসাব; রশিদ বইয়ের অবস্থা অনুযায়ী কার্ড
- [x] 🛠️ Tools & Import — সব ইমপোর্ট পাতা একই কাঠামোয় (ইমপোর্ট অডিটের লিংকসহ); ইমপোর্ট অডিটে মোট ব্যাচ, ইমপোর্ট/বাদ পড়া সারি ও রোলব্যাক অপেক্ষমাণ কার্ড
- [x] বাকি সব ছোট পাতা (রেওয়ামিল, অনুমোদনের বিস্তারিত ও নিয়ম, ব্যাকআপ, অবচয়, সম্পদের শ্রেণি, ডুপ্লিকেট, খানা, মুনাফা বণ্টন, সেচ বকেয়া ও বিবরণী, ঋণ অডিট, এলাকা, রিপোর্ট কেন্দ্র, প্রোফাইল, SMS লগ/টেমপ্লেট, সিরিয়াল নম্বর) একই পাতা-কাঠামোয় (ব্রেডক্রাম্ব, শিরোনাম, বোতাম) — পুরোনো শিরোনাম-ধাঁচ আর কোথাও নেই

#### খ. ছোট কাজ (ডেভেলপারের দিক থেকে)
- [x] লাইভে ডেমো ডাটা আবার বসানো (`demo:purge` → `demo:seed --farmers=100`) — ১০০ কৃষক, এক বছর, সব মডিউল
- [ ] সুপার অ্যাডমিনের জমি হস্তান্তর সরাসরি কার্যকর হবে কি না — সমিতির নিশ্চিত করা বাকি (এখন সরাসরি কার্যকর হয়)

#### ঘ. উন্নতি (পরামর্শ, ২৯-০৯-২০২৬)
- [x] ডিপ্লয় স্ক্রিপ্টে যাচাই — দুই প্যাকেজ খুলে দেখে তারপর লাইভে হাত দেয়; ভুল প্যাকেজ হলে কিছুই বদলায় না; migrate-এর আগে নিজেই ডাটাবেস ব্যাকআপ নেয় ("আপডেটের আগে")
- [x] সার্ভারের বাইরে ব্যাকআপ — Backups পাতায় ইমেইল ঠিকানা (আর ঐচ্ছিক জিপ পাসওয়ার্ড, AES-256) দিলে প্রতি রাতের ব্যাকআপ ইমেইলে যায়; প্রতিটি ব্যাকআপের পাশে "ইমেইলে পাঠান" বোতাম ও পাঠানোর অবস্থা। সেটিংসের গোপন মান (SMS key, লাইসেন্স, জিপ পাসওয়ার্ড) অডিট লগে আর লেখা হয় না
- [x] রশিদ পুনর্মুদ্রণের রেকর্ড — সেচ রশিদ, একত্রিত রশিদ, ঋণের কিস্তির রশিদ, সঞ্চয়/শেয়ারের স্লিপ: প্রতিটি প্রিন্ট (বোতাম বা Ctrl+P) কপি নম্বরসহ লেখা থাকে; দ্বিতীয়বার থেকে কাগজে "প্রতিলিপি — কপি N" ছাপা হয়
- [x] সাইট দ্রুত খোলা — ইংরেজি অভিধান শুধু English মোডে নামে; React আলাদা ফাইলে, তাই আপডেটের পরও ব্রাউজারে জমা থাকে (বাংলায় প্রথম ডাউনলোড ~৩৭০ → ~৩০০ KB gzip)
- [x] লগইন ছাড়া API ডাকলে 500-এর বদলে ঠিকঠাক 401
- [x] টাকা-পয়সার গাফিলতির সতর্কবার্তা (০২/১০/২০২৬, সমিতির সিদ্ধান্তে শুধু সফটওয়্যারের ঘণ্টায়):
  - উপরের ঘণ্টা আইকনে ক্লিক করলে তালিকা (ফোনে পাশ থেকে খোলে)। কারণ মিটলে নিজে থেকে সরে যায়।
  - তিন ধরনের সতর্কবার্তা: নগদ দিন বন্ধ হয়নি (নগদ দেখার অনুমতি যাদের), মাঠকর্মীর হাতে টাকা জমা হয়নি (মাঠ-আদায় দেখা/জমা নেওয়ার অনুমতি যাদের), অনুমোদন আটকে আছে (যিনি অনুমোদন দেবেন)।
  - কত দিন পরে দেখাবে তা সিস্টেম পছন্দসমূহে (ডিফল্ট ৩ / ২ / ৩ দিন)।
- [ ] ব্যাকআপ/ডেটা সঠিকতা/SMS/লাইসেন্সের সতর্কবার্তা, এবং ইমেইল/SMS-এ পাঠানো — সমিতি এবার বাদ রেখেছে
- [ ] প্রতিটি পরিবর্তনের পর মূল পাতাগুলো নিজে খুলে দেখার স্বয়ংক্রিয় পরীক্ষা
- [ ] মাস শেষে সদস্যকে সারাংশ SMS/বিবরণী (সঞ্চয় ধাপ ৫-এর পরে)
- [x] মাঠকর্মীর মোবাইল আদায় (০২/১০/২০২৬) — নগদ ও পেমেন্ট → "মাঠে আদায় (মোবাইল)":
  - নতুন রোল "মাঠকর্মী" (শুধু এই পাতা; লগইন করলে সরাসরি এখানে আসেন) ও অনুমতির মডিউল "মাঠে আদায়" (field.*)।
  - ফোনে কৃষক খোঁজা (নাম/মোবাইল/আইডি/সদস্য নং বা কার্ডের QR), বকেয়া দেখা (ঋণের কিস্তি, সেচ বিল, শেয়ার), টাকা নিলে সমন্বিত রশিদ হয় (ঋণ → সেচ → শেয়ার → সঞ্চয়); রশিদের QR ও SMS।
  - টাকা থাকে "মাঠকর্মীর হাতে নগদ (জমা বাকি)" (১১১৪) হিসাবে; অফিসে ক্যাশিয়ার/হিসাবরক্ষক/ম্যানেজার গুনে "জমা নিন" করলে এক কন্ট্রা ভাউচারে সেচের অংশ সেচের নগদে, বাকি সমিতির নগদে যায় (জমা নং FD-YYYY-…)। নিজের আদায় নিজে জমা নেওয়া যায় না।
  - জমা হয়ে যাওয়া মাঠ-রশিদ আর বাতিল করা যায় না; জমার আগে বাতিল হলে স্বাভাবিক নিয়মে উল্টে যায়।
  - শুধু অনলাইনে কাজ করে (অফলাইন জমা নেই)।

#### গ. সমিতির কাজ (Go-Live-এর আগে)
- [ ] আরও ব্যবহারকারী তৈরি (অন্তত একজন Manager/President) — লাইভে এখন শুধু admin সক্রিয়; নিজের পাঠানো অনুরোধ নিজে অনুমোদন করা যায় না
- [ ] SMS Gateway-এর তথ্য (URL/key/sender) দেওয়া — না দিলে SMS শুধু লগ হয়, পাঠানো হয় না
- [ ] UAT — প্রতিটি Role দিয়ে [docs/go-live-checklist.md](docs/go-live-checklist.md) ধরে
- [ ] আসল মৌজা (JL সহ) এলাকা পাতায় যোগ — এখন শুধু ডেমোর মৌজা আছে, তা ছাড়া কৃষক Import হবে না
- [ ] পুরোনো তথ্য Import — কৃষক, জমি, সঞ্চয়, শেয়ার, ঋণের প্রারম্ভিক জের
- [ ] Parallel Run (২–৪ সপ্তাহ)
- [ ] আসল ব্যবহারের আগে `php artisan demo:purge` দিয়ে ডেমো ডাটা মুছে ফেলা
- [ ] প্রশিক্ষণ ও Go-Live
- [ ] নিরাপত্তা: cPanel/SSH পাসওয়ার্ড বদলানো

> **নিয়ম:** প্রতিটি কাজ শেষ হলে এখানে `[x]` করা হবে এবং [রোডম্যাপ টেবিলের](#২-১০-ফেজের-রোডম্যাপ) অবস্থা আপডেট হবে (⚪ বাকি → 🟡 চলছে → ✅ সম্পন্ন)।

---

## ৮. লোকাল ডেভেলপমেন্ট

**প্রয়োজন:** PHP ≥ 8.2 (pdo_mysql, mbstring, intl, gd, zip, fileinfo), Composer 2, Node 20+, MySQL/MariaDB (XAMPP চলবে)।

```bash
# Backend
cd backend
cp .env.example .env              # DB_*, FRONTEND_URL, MYSQLDUMP_PATH ঠিক করুন
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8000      # http://127.0.0.1:8000
php artisan test                   # Feature tests

# Frontend
cd frontend
npm install
npm run dev                        # http://localhost:5173
```

**প্রথম লগইন:** ইউজারনেম `admin`, পাসওয়ার্ড `admin12345` (অথবা `.env`-এর `ADMIN_PASSWORD`)। প্রথম লগইনেই পাসওয়ার্ড বদলাতে হবে।

XAMPP-এ Windows: `.env`-এ `MYSQLDUMP_PATH="F:/web/mysql/bin/mysqldump.exe"`।

**এখনকার লোকাল (১২/১২/২০২৬):** `http://localhost/pmwmcs` — XAMPP `C:\xampp`, build `C:\xampp\htdocs\pmwmcs`, backend `F:\All Projects\Polsha\backend`, DB `polsha`। বিস্তারিত [plan.md](plan.md) §৯ ও [development.md](development.md)। নিচের ধাপগুলো একই, শুধু `/polsha` → `/pmwmcs`।

**XAMPP-এ লাইভের মতো সাব-পাথে (`http://localhost/polsha`):**
- `frontend/.env.xampp.local`-এ `VITE_API_URL=/polsha/api` (ফাইলটি git-এ যায় না)
- build: `MSYS_NO_PATHCONV=1 npx vite build --mode xampp --base /polsha/ --outDir F:/Lovable/polsha-web --emptyOutDir` (Git Bash-এ `MSYS_NO_PATHCONV=1` না দিলে `/polsha/` পথ বদলে যায়)
- build ফোল্ডারে `.htaccess` (`RewriteBase /polsha/`, `/polsha/api/*` → `laravel.php`) ও `laravel.php` (backend-এর পথসহ) রাখতে হয় — `--emptyOutDir` এগুলো মুছে দেয়, তাই প্রতি build-এর পরে আবার কপি করুন
- Apache-এ `Alias /polsha "F:/Lovable/polsha-web"` (`AllowOverride All`), backend `.env`-এ `APP_URL=http://localhost/polsha` ও লোকাল MySQL-এর port
- লাইভের ডাটাবেজ আনলে: MariaDB 10.11-এর dump-এর প্রথম লাইন (`/*M!999999\- enable the sandbox mode */`) পুরোনো 10.4 client বোঝে না — import-এর আগে সেটা মুছে দিন
- `phpunit.xml`-এ `APP_URL=http://localhost` বাঁধা, তাই লোকাল `.env`-এর সাব-পাথ টেস্টে প্রভাব ফেলে না

---

## ৯. cPanel ডিপ্লয়মেন্ট

**লাইভ:** https://smartirrigation.click (প্রথম deploy: ২৩/০৯/২০২৬ — ফেজ ১ ও ২)

### কাঠামো

```
/home/smartirrigation/
├── public_html/                  ← frontend/dist (React build)
│   ├── index.html, assets/
│   ├── .htaccess                 ← /api/* → laravel.php, বাকি সব → index.html
│   └── laravel.php               ← Laravel-এর front controller
└── polsha/
    ├── backend/                  ← Laravel (public_html-এর বাইরে, .env ওয়েব থেকে দেখা যায় না)
    ├── backend.old/              ← আগের release (দরকারে ফেরত যাওয়ার জন্য)
    ├── releases/                 ← আপলোড করা backend.tgz, frontend.tgz
    └── server-deploy.sh          ← deploy/server-deploy.sh-এর কপি
```

- API চলে **একই ডোমেইনের `/api` পথে** — আলাদা subdomain বা CORS লাগে না। `frontend/.env.production`-এ `VITE_API_URL=/api`।
- `api.smartirrigation.click` subdomain ও `~/mk_erp` আগের একটি প্রজেক্টের — এগুলোতে হাত দেওয়া হয়নি।
- ডেটাবেস: `smartirrigation_irrigdb` (ইউজার `smartirrigation_irrig`; পাসওয়ার্ড শুধু সার্ভারের `polsha/backend/.env`-এ)। cPanel প্রতিটি নামের আগে `smartirrigation_` যোগ করে।
- PHP 8.2 (ea-php82), MariaDB 10.11।

### নতুন ভার্সন deploy করার ধাপ

```bash
# লোকালে
cd frontend && npm run build && tar -czf ../frontend.tgz -C dist . && cd ..
git archive --format=tar.gz -o backend.tgz HEAD backend
# দুটো ফাইল সার্ভারের ~/polsha/releases/-এ আপলোড করুন (SFTP / cPanel File Manager), তারপর SSH-এ:
bash ~/polsha/server-deploy.sh
```

`server-deploy.sh` যা করে:
1. নতুন backend খোলে; আগের `.env` ও `storage/` (আপলোড করা ফাইল, ব্যাকআপ) রেখে দেয়
2. `composer install --no-dev`, `migrate --force`
3. release বদলায় (আগেরটা `backend.old`), তারপর config/route cache
4. `public_html`-এ শুধু build-এর নিজের ফাইলগুলো বদলায়
5. cron নিশ্চিত করে

প্রথম deploy-এ `~/polsha/.first-deploy.env` (DB তথ্য, APP_URL, ADMIN_PASSWORD) থেকে `.env` তৈরি হয়, seed চলে, তারপর ফাইলটি মুছে ফেলা হয়।

**সমস্যা হলে আগের release-এ ফেরা:** `cd ~/polsha && mv backend backend.bad && mv backend.old backend && cd backend && php artisan config:cache && php artisan route:cache`
তারপর ডাটাবেজ ব্যাকআপগুলো ফিরিয়ে আনুন (deploy-এর সময় শুধু নতুন release-এ রাখা হয়, যাতে ডিস্কে দুই কপি না থাকে): `mv ~/polsha/backend.bad/storage/app/private/backups ~/polsha/backend/storage/app/private/`

### Cron (স্বয়ংক্রিয়ভাবে বসানো)

```
* * * * * cd /home/smartirrigation/polsha/backend && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

এই একটি cron চালায়: দৈনিক ব্যাকআপ (রাত ২টা, ৩০ দিন রাখা), queue খালি করা (স্থায়ী worker ছাড়া), মেয়াদোত্তীর্ণ token মুছে ফেলা।

### প্রথম লগইন

ইউজারনেম `admin`; প্রথম পাসওয়ার্ড deploy-এর সময় random তৈরি করে মালিককে আলাদাভাবে জানানো হয়েছে (README বা git-এ রাখা হয়নি)। প্রথম লগইনেই পাসওয়ার্ড বদলাতে হয়।
