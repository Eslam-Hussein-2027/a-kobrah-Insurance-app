@extends('layouts.public')

@section('title', 'تحميل التطبيق')

@section('content')
    <h1>تطبيق العربية للتأمين</h1>

    @if (! $ready)
        <p>ملف التطبيق غير جاهز بعد. شغّل <span class="ltr">build-apk.cmd</span> على الكمبيوتر أولًا، ثم حدّث هذه الصفحة.</p>
    @else
        @if ($onLocalhost)
            <div class="note">هذه الصفحة مفتوحة بعنوان هذا الكمبيوتر الداخلي، فرمز QR لن يعمل على الجوال. افتحها بعنوان الشبكة الذي يظهر في نافذة <span class="ltr">build-apk.cmd</span>، مثل <span class="ltr">http://192.168.x.x:8000/app</span>.</div>
        @else
            <p>امسح الرمز بكاميرا جوال أندرويد على نفس شبكة الواي فاي:</p>
            {{-- Drawn by the QR library from our own URL: squares only, no text from the request. --}}
            <div style="background:#fff;display:inline-block;padding:12px;border:1px solid var(--border);border-radius:16px;margin:10px 0">{!! $qr !!}</div>
            <p class="checked-at"><span class="ltr">{{ $page }}</span></p>
        @endif

        <a class="btn btn-pay" href="{{ $download }}" style="text-decoration:none">تحميل التطبيق (<span class="ltr">{{ $sizeMb }}</span> ميجا)</a>

        <div class="note">
            <b>بعد التحميل على الجوال:</b><br>
            ١. افتح الملف ← <b>تثبيت</b>.<br>
            ٢. إن طلب السماح: <b>الإعدادات</b> ← فعّل <b>السماح</b> ← ارجع واضغط <b>تثبيت</b>.<br>
            ٣. إن ظهر تحذير Play Protect: <b>التفاصيل</b> ← <b>التثبيت على أي حال</b>.<br>
            نسخة تجريبية: تعمل والجوال على نفس الواي فاي والخادم يعمل على الكمبيوتر.
        </div>
        <p class="checked-at">آخر تجهيز للملف: <span class="ltr">{{ $builtAt }}</span></p>
    @endif
@endsection
