@php
    /**
     * Compulsory motor policy in the Insurance Supervisory Authority's format (هيئة الإشراف على التأمين):
     * page 1 the certificate, page 2 the general terms. Arabic, RTL, A4, black & white.
     *
     * The unified policy (وثيقة تأمين المركبات الآلية الموحدة) is the same document with its own title, the
     * company's logo (it is not issued at the authority), its cover limits and its special terms.
     *
     * mPDF notes: numbers, dates and Latin text next to Arabic are wrapped in <bdo dir="ltr"> so the
     * BiDi algorithm does not reorder them; tables use separate borders for the boxed values.
     *
     * @var \App\Models\Policy $policy
     * @var \App\Models\Vehicle $vehicle
     * @var \App\Models\User $customer
     */
    $text = __('pdf.motor');
    $unified = $policy->product === \App\Enums\InsuranceProduct::UnifiedMotor ? __('pdf.unified') : null;
    $dash = '-';
    $snapshot = (array) $policy->pricing_snapshot;
    $fees = collect($snapshot['fees'] ?? [])->pluck('amount', 'key');
    // Two decimals, or three when the amount has dirhams (the authority's totals are exact, e.g. 110.275).
    $money = fn ($value) => number_format((float) $value, ((int) round((float) $value * 1000)) % 10 !== 0 ? 3 : 2, '.', ',');
    $date = fn ($value) => $value?->format('d/m/Y');
    $make = \Illuminate\Support\Facades\Lang::has("vehicles.makes.{$vehicle->make}", 'ar')
        ? __("vehicles.makes.{$vehicle->make}", [], 'ar')
        : $vehicle->make;
    $phone = fn (?string $local) => $local ? '+218'.ltrim($local, '0') : $dash;
    $box = $company['policy_form'];
    $headerLogo = $unified ? $logo : $authorityLogo;
    $premiumColumns = [
        ['صافي القسط/الاشتراك', $snapshot['net_premium'] ?? $policy->premium],
        ['الضريبة', $fees['tax'] ?? 0],
        ['رسوم الإشراف', $fees['supervision'] ?? 0],
        ['الدمغة', $fees['stamp'] ?? 0],
        ['رسوم الإصدار', $fees['issuance'] ?? 0],
        ...(isset($fees['unified']) ? [['إضافة الوثيقة الموحدة', $fees['unified']]] : []),
    ];
    $columnWidth = round(100 / (count($premiumColumns) + 1), 2).'%';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $policy->policy_no }}</title>
    <style>
        @page { margin: 8mm 10mm 7mm 10mm; }

        body { font-family: amiri; font-size: 10pt; color: #000; }
        table { width: 100%; }

        .title { font-size: 16pt; font-weight: bold; text-align: center; }

        .box { border: 0.8pt solid #000; padding: 2mm 3mm; }
        .legal { font-size: 10.5pt; font-weight: bold; line-height: 1.55; text-align: justify; }
        .company td { padding: 0.9mm 0; font-size: 9.5pt; }
        .company td.k { font-weight: bold; width: 46%; }

        .bar { background-color: #c8c8c8; text-align: center; font-weight: bold; font-size: 11pt; padding: 1mm 0; margin: 1.8mm 0 0.6mm 0; }

        .fields { border-collapse: separate; border-spacing: 1.6mm 1mm; }
        .fields td.k { font-weight: bold; width: 17%; white-space: nowrap; }
        .fields td.v { border: 0.7pt solid #000; padding: 1.1mm 2.5mm; width: 33%; }

        .premium { border-collapse: separate; border-spacing: 1.2mm 1.2mm; }
        .premium td { border: 0.7pt solid #000; text-align: center; padding: 1.4mm 1mm; }
        .premium td.h { font-size: 9pt; }

        .subject { font-size: 9.5pt; line-height: 1.6; vertical-align: top; }
        .stamp { border: 0.8pt solid #000; text-align: center; vertical-align: middle; height: 22mm; }
        .strong { font-weight: bold; font-size: 10.5pt; }

        .limits { margin-top: 1mm; }
        .limits td { font-size: 9pt; padding: 1.2mm 1mm; }
        .limits td.limits-title { background-color: #c8c8c8; font-weight: bold; font-size: 10pt; width: 16%; }

        .terms-title { font-size: 15pt; font-weight: bold; text-align: center; margin-bottom: 4mm; }
        .terms { font-size: 10pt; line-height: 1.75; text-align: justify; }
        .terms ol { margin: 0; padding-right: 6mm; }
        .terms li { margin-bottom: 1.2mm; }
        .terms .sub { padding-right: 6mm; margin-top: 0.6mm; }
    </style>
</head>
<body>

{{-- ================= Header: authority logo · title · QR ================= --}}
<table>
    <tr>
        <td style="width: 22%; text-align: right; vertical-align: middle;">
            @if ($headerLogo)
                <img src="{{ $headerLogo }}" style="height: 17mm;" alt="">
            @endif
        </td>
        <td style="width: 56%; vertical-align: middle;" class="title">{{ $unified['title'] ?? $text['title'] }}</td>
        {{-- Signed verification link: scanning opens the company's page with the live status. --}}
        <td style="width: 22%; text-align: left; vertical-align: middle;">
            <barcode code="{{ $verificationUrl }}" type="QR" size="0.85" error="M" disableborder="1" />
        </td>
    </tr>
</table>

{{-- ================= Company · legal basis ================= --}}
<table style="margin-top: 2mm;">
    <tr>
        <td style="width: 49%; vertical-align: top;" class="box">
            <table class="company">
                <tr><td class="k">الشركة المصدرة للوثيقة</td><td>{{ $box['legal_name'] }}</td></tr>
                <tr><td class="k">العنوان</td><td>{{ $box['address'] }}</td></tr>
                <tr><td class="k">تاريخ التأسيس</td><td><bdo dir="ltr">{{ $box['founded_on'] }}</bdo></td></tr>
                <tr><td class="k">رأس المال المكتتب به</td><td><bdo dir="ltr">{{ $box['subscribed_capital'] }}</bdo></td></tr>
                <tr><td class="k">رقم هاتف الشركة</td><td><bdo dir="ltr">{{ $phone($box['phone']) }}</bdo></td></tr>
            </table>
        </td>
        <td style="width: 2%;"></td>
        <td style="width: 49%; vertical-align: middle;" class="box legal">{{ $text['legal_basis'] }}</td>
    </tr>
</table>

{{-- ================= Insured ================= --}}
<div class="bar">بيانات المؤمن له / المشترك</div>
<table class="fields">
    <tr>
        <td class="k">اسم المؤمن له / المشترك</td>
        <td class="v">{{ $vehicle->owner_name ?? $customer->name }}</td>
        <td class="k">الجنسية</td>
        <td class="v">{{ filled($customer->national_id) ? 'ليبي' : $dash }}</td>
    </tr>
    <tr>
        <td class="k">رقم الإثبات الشخصي</td>
        <td class="v"><bdo dir="ltr">{{ $customer->national_id ?? $dash }}</bdo></td>
        <td class="k">العنوان</td>
        <td class="v">{{ $vehicle->owner_address ?? $customer->address ?? $dash }}</td>
    </tr>
    <tr>
        <td class="k">رقم الهاتف</td>
        <td class="v"><bdo dir="ltr">{{ $customer->phone }}</bdo></td>
        <td class="k">البريد الإلكتروني</td>
        <td class="v">{{ $dash }}</td>
    </tr>
</table>

{{-- ================= Policy ================= --}}
<div class="bar">بيانات الوثيقة / العقد</div>
<table class="fields">
    <tr>
        <td class="k">رقم الوثيقة</td>
        <td class="v"><bdo dir="ltr">{{ $policy->policy_no }}</bdo></td>
        <td class="k">تاريخ الإصدار</td>
        <td class="v"><bdo dir="ltr">{{ ($policy->issued_at ?? now())->format('d/m/Y - H:i') }}</bdo></td>
    </tr>
    <tr>
        <td class="k">مركز إصدار الوثيقة</td>
        <td class="v">{{ $issuingCenter }}</td>
        <td class="k">إعداد</td>
        <td class="v">{{ $preparedBy }}</td>
    </tr>
    <tr>
        @if ($policy->effective_at?->greaterThan($policy->periodStart()))
            {{-- Paid on the start day: cover begins two hours after issuance (company rule). --}}
            <td class="k">تبدأ التغطية</td>
            <td class="v"><bdo dir="ltr">{{ $date($policy->effectiveFrom()) }} - {{ $policy->effectiveFrom()->format('H:i') }}</bdo></td>
        @else
            <td class="k">من ظهر يوم</td>
            <td class="v"><bdo dir="ltr">{{ $date($policy->start_date) }} - 12:00</bdo> ظ</td>
        @endif
        <td class="k">إلى ظهر يوم</td>
        <td class="v"><bdo dir="ltr">{{ $date($policy->end_date) }} - 12:00</bdo> ظ</td>
    </tr>
</table>

{{-- ================= Vehicle ================= --}}
<div class="bar">بيانات المركبة</div>
<table class="fields">
    <tr>
        <td class="k">رقم اللوحة</td>
        <td class="v"><bdo dir="ltr">{{ $vehicle->plate_no }}</bdo></td>
        <td class="k">عدد الركاب</td>
        <td class="v">{{ $vehicle->seats ?? $dash }}</td>
    </tr>
    <tr>
        <td class="k">النوع</td>
        <td class="v">{{ $make }} {{ $vehicle->model }}</td>
        <td class="k">الحمولة</td>
        <td class="v">{{ $vehicle->payload_tons ? rtrim(rtrim($vehicle->payload_tons, '0'), '.').' طن' : $dash }}</td>
    </tr>
    <tr>
        <td class="k">سنة الصنع</td>
        <td class="v">{{ $vehicle->year }}</td>
        <td class="k">اللون</td>
        <td class="v">{{ $vehicle->color?->label() ?? $dash }}</td>
    </tr>
    <tr>
        <td class="k">نوع الترخيص</td>
        <td class="v">{{ $vehicle->license_purpose?->label() ?? $dash }}</td>
        <td class="k">القوة بالحصان</td>
        <td class="v">{{ $vehicle->horsepower ?? $dash }}</td>
    </tr>
    <tr>
        <td class="k">جهة الترخيص</td>
        <td class="v">{{ $vehicle->licensing_authority?->label() ?? $dash }}</td>
        <td class="k">رقم الهيكل</td>
        <td class="v"><bdo dir="ltr">{{ $vehicle->vin }}</bdo></td>
    </tr>
</table>

{{-- ================= Premium ================= --}}
<div class="bar">بيانات احتساب القسط / الإشتراك</div>
<table class="premium">
    <tr>
        @foreach ($premiumColumns as [$label])
            <td class="h" style="width: {{ $columnWidth }};">{{ $label }}</td>
        @endforeach
        <td class="h" style="width: {{ $columnWidth }};">الإجمالي</td>
    </tr>
    <tr>
        @foreach ($premiumColumns as [, $amount])
            <td><bdo dir="ltr">{{ $money($amount) }}</bdo></td>
        @endforeach
        <td><b><bdo dir="ltr">{{ $money($policy->premium) }}</bdo></b></td>
    </tr>
</table>

@if ($unified)
    {{-- ================= Unified policy: cover limits, one row (page 1 is full) ================= --}}
    <table class="premium limits">
        <tr>
            <td class="limits-title">{{ $unified['limits_title'] }}</td>
            @foreach ($unified['limits'] as $label => $limit)
                <td>{{ $label }}: <b>{{ $limit }}</b></td>
            @endforeach
        </tr>
    </table>
@endif

{{-- ================= Legal references · company stamp ================= --}}
<table style="margin-top: 3mm;">
    <tr>
        <td style="width: 62%;" class="subject">
            خاضعة لأحكام:
            @foreach ($text['subject_to'] as $reference)
                <div>- {{ $reference }}</div>
            @endforeach
        </td>
        <td style="width: 3%;"></td>
        <td style="width: 35%;" class="stamp">
            @if ($stamp)
                <img src="{{ $stamp }}" style="height: 16mm;" alt=""><br>
            @endif
            ختم وإعتماد الشركة
        </td>
    </tr>
</table>

<div class="strong" style="margin-top: 2mm;">{{ $text['no_alterations'] }}</div>
<div class="strong">{{ $text['terms_on_back'] }}</div>

{{-- ================= Page 2: general terms ================= --}}
<pagebreak />

<div class="terms-title">{{ $text['terms_title'] }}</div>
<div class="terms"@if ($unified) style="font-size: 9.5pt; line-height: 1.6;"@endif>
    <ol>
        @foreach ($text['terms'] as $term)
            @if (is_array($term))
                <li>
                    {{ $term['text'] }}
                    @foreach ($term['items'] as $index => $item)
                        <div class="sub">{{ ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز'][$index] }}. {{ $item }}</div>
                    @endforeach
                </li>
            @else
                <li>{{ $term }}</li>
            @endif
        @endforeach
    </ol>
</div>

@if ($unified)
    <div class="terms-title" style="margin-top: 3mm; margin-bottom: 2mm; font-size: 13pt;">{{ $unified['special_terms_title'] }}</div>
    <div class="terms" style="font-size: 9.5pt; line-height: 1.6;">
        <ol>
            @foreach ($unified['special_terms'] as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>
    </div>
@endif

</body>
</html>
