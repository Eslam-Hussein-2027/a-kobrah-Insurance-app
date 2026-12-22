// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'العربية الكبرى للتأمين';

  @override
  String get appName => 'العربية للتأمين';

  @override
  String get phoneLabel => 'رقم الهاتف';

  @override
  String get sendCode => 'إرسال رمز التحقق';

  @override
  String get verifyPolicyLink => 'التحقق من وثيقة تأمين';

  @override
  String get otpTitle => 'رمز التحقق';

  @override
  String otpSubtitle(String phone) {
    return 'أدخل الرمز المكوّن من 6 أرقام المرسل إلى الرقم $phone';
  }

  @override
  String get otpLength => 'الرمز يجب أن يتكون من 6 أرقام';

  @override
  String get confirm => 'تأكيد';

  @override
  String get resendCode => 'إعادة إرسال الرمز';

  @override
  String resendIn(int seconds) {
    return 'إعادة الإرسال بعد $seconds ثانية';
  }

  @override
  String get codeResent => 'تم إرسال رمز جديد';

  @override
  String get fullName => 'الاسم الكامل';

  @override
  String get nationalNumber => 'الرقم الوطني';

  @override
  String get idImage => 'صورة إثبات الهوية';

  @override
  String get licenseImage => 'صورة رخصة القيادة';

  @override
  String get camera => 'الكاميرا';

  @override
  String get gallery => 'معرض الصور';

  @override
  String get tabVehicles => 'المركبات';

  @override
  String get addVehicle => 'إضافة مركبة';

  @override
  String get editVehicle => 'تعديل المركبة';

  @override
  String get noVehicles => 'لم تضف أي مركبة بعد';

  @override
  String get noVehiclesHint => 'أضف مركبتك لتتمكن من تأمينها';

  @override
  String get plateNo => 'رقم اللوحة';

  @override
  String get plateHint => 'مثال: 5-123456';

  @override
  String get vin => 'رقم الهيكل';

  @override
  String get vinHint => '17 حرفًا ورقمًا';

  @override
  String get make => 'نوع المركبة';

  @override
  String get model => 'الطراز';

  @override
  String get year => 'سنة الصنع';

  @override
  String get engineCc => 'سعة المحرك';

  @override
  String get ccUnit => 'سي سي';

  @override
  String get save => 'حفظ';

  @override
  String get delete => 'حذف';

  @override
  String get edit => 'تعديل';

  @override
  String get cancel => 'إلغاء';

  @override
  String get deleteVehicleTitle => 'حذف المركبة';

  @override
  String deleteVehicleConfirm(String plate) {
    return 'هل تريد حذف المركبة $plate؟';
  }

  @override
  String get vehicleAdded => 'تمت إضافة المركبة';

  @override
  String get vehicleUpdated => 'تم تحديث بيانات المركبة';

  @override
  String get vehicleDeleted => 'تم حذف المركبة';

  @override
  String get noPolicies => 'لا توجد وثائق تأمين بعد';

  @override
  String get noPoliciesHint => 'اختر منتجًا من الرئيسية لإصدار أول وثيقة.';

  @override
  String get policyNo => 'رقم الوثيقة';

  @override
  String get coverage => 'نوع التأمين';

  @override
  String get startDate => 'تاريخ البداية';

  @override
  String get endDate => 'تاريخ النهاية';

  @override
  String get issuedAt => 'تاريخ الإصدار';

  @override
  String get coverStartsAt => 'تبدأ التغطية';

  @override
  String get coverStartsLater => 'لم تبدأ التغطية بعد';

  @override
  String get premium => 'القسط';

  @override
  String get vehicle => 'المركبة';

  @override
  String get policyDetails => 'تفاصيل الوثيقة';

  @override
  String get downloadPdf => 'تحميل الوثيقة للطباعة (PDF)';

  @override
  String get pdfMobileOnly => 'تحميل الوثيقة متاح من تطبيق الهاتف';

  @override
  String get pendingPaymentTitle => 'الوثيقة بانتظار الدفع';

  @override
  String get pendingPaymentBody =>
      'يمكنك دفع القسط الآن إلكترونيًا، وبعد تأكيد الدفع ستتمكن من تحميل الوثيقة وطباعتها مباشرة.';

  @override
  String get customerService => 'خدمة العملاء';

  @override
  String get cancelRequestConfirm => 'هل تريد إلغاء طلب هذه الوثيقة؟';

  @override
  String get policyCancelled => 'تم إلغاء الطلب';

  @override
  String get policyCreated => 'تم إنشاء الوثيقة، يرجى إتمام الدفع لتفعيلها';

  @override
  String get basePrice => 'السعر الأساسي';

  @override
  String get priceDetails => 'تفاصيل السعر';

  @override
  String get coverageStart => 'تاريخ بداية التأمين';

  @override
  String get issuePolicy => 'إصدار الوثيقة';

  @override
  String get kycMissingTitle => 'المستندات مطلوبة';

  @override
  String get kycMissingBody => 'يجب رفع صورة إثبات الهوية وصورة رخصة القيادة قبل إصدار وثيقة التأمين الإجباري.';

  @override
  String get goToProfile => 'رفع المستندات';

  @override
  String get documents => 'المستندات';

  @override
  String get uploaded => 'تم الرفع';

  @override
  String get notUploaded => 'لم يتم الرفع';

  @override
  String get upload => 'رفع';

  @override
  String get replace => 'تغيير';

  @override
  String get documentUploaded => 'تم رفع المستند';

  @override
  String get language => 'اللغة';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get logoutConfirm => 'هل تريد تسجيل الخروج؟';

  @override
  String get verifyTitle => 'التحقق من وثيقة';

  @override
  String get verifySubtitle => 'أدخل رقم الوثيقة ورقم اللوحة للتحقق من صلاحية الوثيقة';

  @override
  String get check => 'تحقق';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get requiredField => 'هذا الحقل مطلوب';

  @override
  String get networkError => 'تعذّر الاتصال بالخادم. تحقق من الإنترنت وحاول مرة أخرى.';

  @override
  String get unexpectedError => 'حدث خطأ غير متوقع، حاول مرة أخرى.';

  @override
  String get currency => 'د.ل';

  @override
  String get payOnline => 'ادفع الآن إلكترونيًا';

  @override
  String get checkPaymentStatus => 'تحقق من حالة الدفع';

  @override
  String get orPayAtOffice => 'أو ادفع في أحد مكاتب الشركة مع ذكر رقم الوثيقة.';

  @override
  String get paymentSucceeded => 'تم الدفع بنجاح وتفعيل الوثيقة';

  @override
  String get paymentFailed => 'لم تتم عملية الدفع، يمكنك المحاولة مرة أخرى';

  @override
  String get paymentNotConfirmedYet => 'لم يتم تأكيد الدفع بعد، حاول بعد لحظات';

  @override
  String get verificationQrTitle => 'رمز التحقق من الوثيقة';

  @override
  String get verificationQrHint =>
      'يمكن لرجال المرور والجهات الحكومية والشركات مسح هذا الرمز بكاميرا الهاتف للتأكد من صحة الوثيقة.';

  @override
  String get tabHome => 'الرئيسية';

  @override
  String get tabMyInsurance => 'تأميناتي';

  @override
  String get tabAccount => 'حسابي';

  @override
  String get hello => 'مرحبًا،';

  @override
  String get contactUs => 'تواصل معنا';

  @override
  String get insuranceProducts => 'منتجات التأمين';

  @override
  String myPoliciesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(count, locale: localeName, other: 'وثائقي ($count)', zero: 'وثائقي');
    return '$_temp0';
  }

  @override
  String get calculatePrice => 'احسب السعر';

  @override
  String get verifyPolicyShort => 'تحقق من وثيقة';

  @override
  String get branches => 'فروعنا';

  @override
  String get uninsuredVehicle => 'مركبة بدون تأمين';

  @override
  String get insureItNow => 'أمّنها الآن';

  @override
  String get noActivePolicy => 'لا توجد وثيقة سارية';

  @override
  String get noActivePolicyHint => 'أصدر وثيقة التأمين الإجباري لمركبتك في دقائق.';

  @override
  String get verificationCode => 'رمز التحقق';

  @override
  String endsOn(String date) {
    return 'تنتهي في $date';
  }

  @override
  String daysLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'متبقٍ $count يوم',
      many: 'متبقٍ $count يومًا',
      few: 'متبقٍ $count أيام',
      two: 'متبقٍ يومان',
      one: 'متبقٍ يوم واحد',
      zero: 'تنتهي اليوم',
    );
    return '$_temp0';
  }

  @override
  String otherActivePolicies(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'ولديك $count وثيقة سارية أخرى في «تأميناتي»',
      few: 'ولديك $count وثائق سارية أخرى في «تأميناتي»',
      two: 'ولديك وثيقتان ساريتان أخريان في «تأميناتي»',
      one: 'ولديك وثيقة سارية أخرى في «تأميناتي»',
    );
    return '$_temp0';
  }

  @override
  String get issuedInstantly => 'تصدر فورًا عبر التطبيق';

  @override
  String get issuedAfterReview => 'تصدر بعد مراجعة الطلب';

  @override
  String get issuePolicyHint => 'ادفع إلكترونيًا واستلم الوثيقة في الحال';

  @override
  String get requestPolicy => 'طلب إصدار وثيقة';

  @override
  String get requestPolicyHint => 'أرسل بياناتك وسيتواصل معك موظف';

  @override
  String get knowThePrice => 'اعرف السعر';

  @override
  String get knowThePriceHint => 'احسب القيمة قبل إصدار الوثيقة';

  @override
  String get requestQuote => 'طلب عرض سعر';

  @override
  String get requestQuoteHint => 'يصلك السعر خلال يوم عمل';

  @override
  String get whatIsCovered => 'ماذا تغطي الوثيقة';

  @override
  String get requiredDocuments => 'المستندات المطلوبة';

  @override
  String get haveAQuestion => 'لديك سؤال؟ اتصل بنا على';

  @override
  String get add => 'إضافة';

  @override
  String get more => 'المزيد';

  @override
  String get choose => 'اختر';

  @override
  String get optional => 'اختياري';

  @override
  String get notes => 'ملاحظات';

  @override
  String get notice => 'تنبيه';

  @override
  String get total => 'الإجمالي';

  @override
  String get continueLabel => 'متابعة';

  @override
  String get stepReview => 'الخطوة 2 من 3 · المراجعة';

  @override
  String get payAfterIssueHint => 'بعد الإصدار تنتقل إلى صفحة الوثيقة لإتمام الدفع إلكترونيًا أو في المقر الرئيسي.';

  @override
  String get issueNow => 'أصدر الوثيقة الآن';

  @override
  String get estimateDisclaimer => 'السعر تقديري، ويظهر السعر النهائي عند الإصدار حسب البيانات المسجّلة.';

  @override
  String get estimatedPrice => 'السعر التقديري';

  @override
  String get estimatedPriceOneYear => 'السعر التقديري لسنة واحدة';

  @override
  String get increase => 'زيادة';

  @override
  String get decrease => 'إنقاص';

  @override
  String get call => 'اتصال';

  @override
  String get motorIssueTitle => 'إصدار تأمين إجباري';

  @override
  String get motorStepVehicle => 'الخطوة 1 من 3 · المركبة';

  @override
  String get checkDataNotice => 'يرجى التأكد من صحة بيانات المركبة قبل الإصدار، فهي تُطبع على الوثيقة.';

  @override
  String get chooseVehicle => 'اختر المركبة';

  @override
  String get addNewVehicle => 'إضافة مركبة جديدة';

  @override
  String get policyData => 'بيانات الوثيقة';

  @override
  String get policyDuration => 'مدة التأمين';

  @override
  String get oneYear => 'سنة واحدة';

  @override
  String get insuredPerson => 'المؤمَّن له';

  @override
  String insuredUntil(String date) {
    return 'مؤمّنة حتى $date';
  }

  @override
  String get hasPendingPolicy => 'لها وثيقة بانتظار الدفع';

  @override
  String get notInsured => 'غير مؤمّنة';

  @override
  String get viewPolicy => 'عرض الوثيقة';

  @override
  String get motorPriceTitle => 'اعرف سعر التأمين الإجباري';

  @override
  String get unifiedIssueTitle => 'إصدار الوثيقة الموحدة';

  @override
  String get unifiedPriceTitle => 'اعرف سعر الوثيقة الموحدة';

  @override
  String get unifiedPriceNote =>
      'السعر = قسط التأمين الإجباري + إضافة الوثيقة الموحدة، وهو نفس المبلغ عند الإصدار لنفس بيانات المركبة.';

  @override
  String get policyType => 'نوع الوثيقة';

  @override
  String get coverageUnavailable => 'هذه الوثيقة غير متاحة حاليًا.';

  @override
  String get engineCcInvalid => 'أدخل سعة محرك صحيحة (50 - 10000)';

  @override
  String get travelIssueTitle => 'طلب وثيقة مسافر';

  @override
  String get travelStepTrip => 'الخطوة 1 من 3 · الرحلة والمسافرون';

  @override
  String get travelPriceTitle => 'اعرف سعر تأمين السفر';

  @override
  String get travelUnavailable => 'تأمين السفر غير متاح حاليًا، تواصل مع خدمة العملاء.';

  @override
  String get destination => 'الوجهة';

  @override
  String get tripLength => 'مدة الرحلة';

  @override
  String get tripDetails => 'بيانات الرحلة';

  @override
  String get travelDate => 'تاريخ السفر';

  @override
  String coverageEndsOn(String date) {
    return 'تنتهي التغطية في $date';
  }

  @override
  String get travellers => 'المسافرون';

  @override
  String get travellersNumber => 'عدد المسافرين';

  @override
  String travellersCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مسافر',
      many: '$count مسافرًا',
      few: '$count مسافرين',
      two: 'مسافران',
      one: 'مسافر واحد',
      zero: 'لم تختر أي مسافر',
    );
    return '$_temp0';
  }

  @override
  String daysCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count يوم',
      many: '$count يومًا',
      few: '$count أيام',
      two: 'يومان',
      one: 'يوم واحد',
    );
    return '$_temp0';
  }

  @override
  String fromPrice(String price) {
    return 'من $price';
  }

  @override
  String get pricePerTraveller => 'سعر الفرد';

  @override
  String get addTravellersHint => 'أضف الأشخاص المسافرين أولًا (الاسم وتاريخ الميلاد ورقم الجواز).';

  @override
  String get passportMissing => 'بدون رقم جواز';

  @override
  String passportRequiredFor(String names) {
    return 'يرجى إضافة رقم جواز السفر لـ: $names';
  }

  @override
  String get addPassport => 'إضافة رقم الجواز';

  @override
  String get addPerson => 'إضافة شخص';

  @override
  String get editPerson => 'تعديل بيانات الشخص';

  @override
  String get deletePerson => 'حذف الشخص';

  @override
  String deletePersonConfirm(String name) {
    return 'هل تريد حذف $name من قائمة الأشخاص؟ الوثائق الصادرة له لا تتأثر.';
  }

  @override
  String get personAdded => 'تمت إضافة الشخص';

  @override
  String get personUpdated => 'تم تحديث البيانات';

  @override
  String get personDeleted => 'تم حذف الشخص';

  @override
  String get relationship => 'صلة القرابة';

  @override
  String get relationshipSelf => 'أنا';

  @override
  String get relationshipSpouse => 'الزوج / الزوجة';

  @override
  String get relationshipChild => 'ابن / ابنة';

  @override
  String get relationshipParent => 'أب / أم';

  @override
  String get relationshipSibling => 'أخ / أخت';

  @override
  String get relationshipOther => 'آخر';

  @override
  String get birthDate => 'تاريخ الميلاد';

  @override
  String bornOn(String date) {
    return 'مواليد $date';
  }

  @override
  String get passportNo => 'رقم جواز السفر';

  @override
  String passportShort(String number) {
    return 'جواز $number';
  }

  @override
  String get passportNeededForTravel => 'مطلوب لتأمين السفر';

  @override
  String get sendRequest => 'إرسال الطلب';

  @override
  String get requestSent => 'تم إرسال طلبك، وسيتواصل معك أحد موظفي الشركة.';

  @override
  String get attach => 'إرفاق';

  @override
  String get documentsLaterHint => 'يمكنك إرسال الطلب الآن وإرفاق المستندات لاحقًا عند تواصل الموظف معك.';

  @override
  String get addVehicleFirst => 'أضف مركبتك أولًا من «المركبات».';

  @override
  String requestContactHint(String phone) {
    return 'سيتواصل معك موظف من الشركة على الرقم $phone خلال يوم عمل.';
  }

  @override
  String get requestDetails => 'تفاصيل الطلب';

  @override
  String sentOn(String date) {
    return 'أُرسل في $date';
  }

  @override
  String get requestWaitingHint => 'طلبك قيد المتابعة، وسيصلك رد الشركة هنا.';

  @override
  String get requestData => 'بيانات الطلب';

  @override
  String get companyReply => 'رد الشركة';

  @override
  String get offeredPrice => 'السعر المعروض';

  @override
  String get acceptOfferHint => 'لقبول العرض تواصل مع خدمة العملاء أو انتظر اتصال الموظف.';

  @override
  String get withdrawRequest => 'سحب الطلب';

  @override
  String get withdrawRequestConfirm => 'هل تريد سحب هذا الطلب؟';

  @override
  String get requestWithdrawn => 'تم سحب الطلب';

  @override
  String get noRequests => 'لا توجد طلبات';

  @override
  String get noRequestsHint => 'الطلبات التي ترسلها للمنتجات الأخرى تظهر هنا.';

  @override
  String get requestsNotificationHint => 'يصلك إشعار عند رد الشركة على أي طلب.';

  @override
  String get filterAllPolicies => 'كل الوثائق';

  @override
  String get filterActive => 'السارية';

  @override
  String get filterRequests => 'الطلبات';

  @override
  String validUntil(String date) {
    return 'سارية حتى $date';
  }

  @override
  String endedOn(String date) {
    return 'انتهت في $date';
  }

  @override
  String get awaitingPayment => 'بانتظار الدفع';

  @override
  String get cancelPolicyRequest => 'إلغاء الوثيقة';

  @override
  String get account => 'الحساب';

  @override
  String get settings => 'الإعدادات';

  @override
  String get personalInfo => 'المعلومات الشخصية';

  @override
  String get documentsMissing => 'المستندات غير مكتملة';

  @override
  String get branchesAndAgents => 'الفروع والوكلاء';

  @override
  String get headOffice => 'المقر الرئيسي';

  @override
  String get agentsComingSoon => 'تُضاف الفروع والوكلاء الجدد هنا فور اعتمادهم.';

  @override
  String get website => 'الموقع الإلكتروني';

  @override
  String get privacy => 'الخصوصية';

  @override
  String get aboutCompany => 'عن الشركة';

  @override
  String get appVersion => 'الإصدار';

  @override
  String get aboutApp => 'عن التطبيق';

  @override
  String get aboutAppBody =>
      'تطبيق العربية الكبرى للتأمين يتيح لك إصدار وثيقة التأمين من هاتفك ودفع قيمتها إلكترونيًا، وتبقى وثائقك معك في أي وقت مع رمز تحقق يثبت صحتها.';

  @override
  String get aboutAppFeatureIssue => 'إصدار الوثيقة خلال دقائق بدون زيارة المكتب';

  @override
  String get aboutAppFeaturePay => 'الدفع الإلكتروني عبر المحافظ وتطبيقات المصارف الليبية';

  @override
  String get aboutAppFeatureVerify => 'رمز QR على كل وثيقة يتحقق منه رجال المرور والجهات الرسمية';

  @override
  String get aboutAppFeatureSupport => 'متابعة طلباتك والتواصل مع خدمة العملاء من التطبيق';

  @override
  String aboutAppCopyright(int year) {
    return '© $year العربية الكبرى للتأمين المساهمة';
  }

  @override
  String get payWith => 'طريقة الدفع';

  @override
  String get paymentService => 'خدمة الدفع';

  @override
  String walletPhone(String method) {
    return 'رقم هاتفك المسجّل في $method';
  }

  @override
  String get walletPhoneHint => 'سيصلك رمز تحقق على هذا الرقم';

  @override
  String get sendPaymentCode => 'إرسال رمز التحقق';

  @override
  String enterPaymentCode(String phone) {
    return 'أدخل الرمز الذي وصلك على الرقم $phone لإتمام الدفع.';
  }

  @override
  String get confirmPayment => 'تأكيد الدفع';

  @override
  String get changeNumberOrResend => 'تغيير الرقم أو إعادة إرسال الرمز';

  @override
  String get checkBeforeSending => 'يرجى التأكد من صحة البيانات قبل إرسالها.';

  @override
  String get insuredDetails => 'بيانات المؤمن';

  @override
  String get vehicleDetails => 'بيانات المركبة';

  @override
  String get ownerName => 'اسم المالك';

  @override
  String get ownerNameHint => 'اسم مالك السيارة';

  @override
  String get ownerAddress => 'عنوان المالك';

  @override
  String get ownerAddressHint => 'عنوان مالك السيارة';

  @override
  String get vehicleColor => 'لون المركبة';

  @override
  String get countryOfOrigin => 'بلد الصنع';

  @override
  String get licensePurpose => 'الغرض من الترخيص';

  @override
  String get seats => 'عدد الركاب';

  @override
  String get metalPlate => 'لوحة معدنية';

  @override
  String get licensingAuthority => 'جهة الترخيص';

  @override
  String get tapToChoose => 'انقر للاختيار';

  @override
  String get tapToChooseYear => 'انقر لاختيار سنة الصنع';

  @override
  String get search => 'بحث';

  @override
  String useTypedValue(String value) {
    return 'استخدام «$value»';
  }

  @override
  String get noResults => 'لا توجد نتائج';

  @override
  String numberBetween(int min, int max) {
    return 'أدخل رقمًا من $min إلى $max';
  }

  @override
  String get vehicleDetailsMissing => 'بيانات المركبة غير مكتملة';

  @override
  String get vehicleDetailsMissingHint => 'أكمل بيانات المالك والترخيص قبل إصدار الوثيقة، فهي تُطبع عليها.';

  @override
  String get completeDetails => 'إكمال البيانات';

  @override
  String get loginTitle => 'تسجيل الدخول';

  @override
  String get loginWelcomeBack => 'مرحبًا بعودتك إلى التطبيق';

  @override
  String get phoneHint => 'أدخل رقم الهاتف';

  @override
  String get phoneHelper => 'أدخل رقم الهاتف بدون رمز الدولة (أرقام فقط - يمكن استخدام الأرقام العربية أو الدولية)';

  @override
  String get password => 'كلمة المرور';

  @override
  String get passwordHint => 'أدخل كلمة المرور';

  @override
  String newPasswordHint(int min) {
    return 'أدخل كلمة المرور ($min أحرف على الأقل)';
  }

  @override
  String get confirmPassword => 'تأكيد كلمة المرور';

  @override
  String get forgotPassword => 'هل نسيت كلمة المرور؟';

  @override
  String get loginButton => 'تسجيل دخول';

  @override
  String get newUserRegister => 'مستخدم جديد؟ سجّل الآن';

  @override
  String get signUpTitle => 'التسجيل';

  @override
  String get signUpSubtitle => 'املأ النموذج لإنشاء حساب';

  @override
  String get firstName => 'الإسم';

  @override
  String get lastName => 'اللقب';

  @override
  String get address => 'العنوان';

  @override
  String get signUpButton => 'تسجيل';

  @override
  String get haveAccountSignIn => 'هل لديك حساب؟ دخول';

  @override
  String passwordTooShort(int min) {
    return 'كلمة المرور يجب أن تكون $min أحرف على الأقل';
  }

  @override
  String get passwordsDontMatch => 'كلمتا المرور غير متطابقتين';

  @override
  String get verifyPhoneTitle => 'تأكيد رقم الهاتف';

  @override
  String get resetPasswordTitle => 'استعادة كلمة المرور';

  @override
  String get resetPasswordSubtitle => 'أدخل رقم هاتفك المسجّل، وسنرسل لك رمز تحقق برسالة نصية لتعيين كلمة مرور جديدة.';

  @override
  String get setNewPassword => 'تعيين كلمة المرور';

  @override
  String get newPassword => 'كلمة المرور الجديدة';

  @override
  String get currentPassword => 'كلمة المرور الحالية';

  @override
  String get changePassword => 'تغيير كلمة المرور';

  @override
  String get passwordChanged => 'تم تغيير كلمة المرور';

  @override
  String get showPassword => 'إظهار كلمة المرور';

  @override
  String get hidePassword => 'إخفاء كلمة المرور';

  @override
  String get nationalNumberHint => '12 رقمًا يبدأ بـ 1 أو 2';

  @override
  String get profileSaved => 'تم حفظ معلوماتك الشخصية';

  @override
  String get netPremium => 'صافي القسط';

  @override
  String get horsepower => 'القوة بالحصان';

  @override
  String get horsepowerHint => 'كما في رخصة السير، مثال: 16';

  @override
  String get payloadTons => 'الحمولة (لمركبات النقل)';

  @override
  String get payloadHint => 'اتركها فارغة إن لم تكن مركبة نقل';

  @override
  String get tonsUnit => 'طن';

  @override
  String get beingIssued => 'قيد الإصدار';

  @override
  String get beingIssuedBody =>
      'تم الدفع، والوثيقة قيد الإصدار من هيئة الإشراف على التأمين. ستصبح سارية خلال دقائق؛ اسحب الشاشة للأسفل للتحديث.';

  @override
  String get companyReference => 'الرقم المرجعي لدى الشركة';

  @override
  String get regulatorClassTitle => 'تصنيف المركبة لدى هيئة الإشراف على التأمين';

  @override
  String get regulatorType => 'نوع المركبة';

  @override
  String get regulatorTypeHint => 'انقر لاختيار نوع المركبة';

  @override
  String get regulatorSpec => 'فئة المركبة';

  @override
  String get regulatorDetail => 'تفصيل الفئة';

  @override
  String get regulatorUnavailableTitle => 'تعذّر تحميل تصنيفات الهيئة';

  @override
  String get regulatorUnavailableBody => 'منظومة هيئة الإشراف على التأمين لا ترد الآن. حاول مرة أخرى بعد قليل.';

  @override
  String get payloadRequired => 'أدخل الحمولة بالطن لهذا النوع من المركبات';

  @override
  String get officialTariffNote => 'السعر حسب تعرفة هيئة الإشراف على التأمين، وهو نفس المبلغ عند الإصدار.';

  @override
  String get payloadExampleHint => 'مثال: 3.5';

  @override
  String get insuredName => 'اسم المؤمن';

  @override
  String get chooseInsuredHint => 'انقر لاختيار المؤمن';

  @override
  String get addInsuredHint => 'أضف المؤمن بزر +';

  @override
  String get insuranceDetails => 'بيانات التأمين';

  @override
  String get geographicZone => 'المنطقة الجغرافية';

  @override
  String get stayLength => 'مدة الإقامة';

  @override
  String get insuranceStartDate => 'تاريخ بداية التأمين';

  @override
  String get chooseZoneFirst => 'اختر المنطقة الجغرافية أولًا';

  @override
  String get showPrice => 'معرفة السعر';

  @override
  String get addPersonTitle => 'بيانات إضافة شخص';

  @override
  String get tripleName => 'الاسم الثلاثي';

  @override
  String get tripleNameHint => 'كما في جواز السفر';

  @override
  String get surname => 'اللقب';

  @override
  String get gender => 'الجنس';

  @override
  String get nationality => 'الجنسية';

  @override
  String get birthPlace => 'مكان الميلاد';

  @override
  String get birthPlaceHint => 'مثال: بنغازي';

  @override
  String get identityDetails => 'بيانات الهوية الشخصية';

  @override
  String get tapToChooseDate => 'انقر لاختيار التاريخ';

  @override
  String get passportInvalid => 'أدخل رقم جواز صحيح (أحرف وأرقام إنجليزية)';

  @override
  String get passportScanTitle => 'مسح صورة الجواز';

  @override
  String get passportScanBody => 'يمكنك تعبئة البيانات بشكل تلقائي من خلال مسح صورة الجواز';

  @override
  String get passportScanReading => 'جارٍ قراءة الجواز…';

  @override
  String get passportScanDone => 'عبّأنا البيانات من الجواز. راجعها وأضف مكان الميلاد.';

  @override
  String get passportScanCheck => 'قرأنا الجواز، لكن بعض البيانات قد لا تكون دقيقة. راجعها جيدًا وأضف مكان الميلاد.';

  @override
  String get passportScanFailed =>
      'تعذّرت قراءة الجواز. صوّر صفحة البيانات كاملة بإضاءة جيدة، مع ظهور السطرين في أسفلها.';

  @override
  String get latinNameHint => 'بالأحرف الإنجليزية كما في جواز السفر';

  @override
  String get latinNameError => 'اكتب الاسم بالأحرف الإنجليزية كما في جواز السفر';

  @override
  String latinNameRequiredFor(String names) {
    return 'اكتب الاسم واللقب بالأحرف الإنجليزية كما في جواز السفر لـ: $names';
  }

  @override
  String get editDetails => 'تعديل البيانات';

  @override
  String get priceFromTravelSystem => 'السعر من منظومة تأمين السفر، ويُحسب حسب عمر كل مسافر.';

  @override
  String get calculatingPrice => 'جارٍ حساب السعر…';

  @override
  String get travellersBirthDates => 'تاريخ ميلاد كل مسافر';

  @override
  String travellerNumber(int number) {
    return 'المسافر $number';
  }

  @override
  String ageInYears(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count سنة',
      few: '$count سنوات',
      two: 'سنتان',
      one: 'سنة واحدة',
      zero: 'أقل من سنة',
    );
    return '$_temp0';
  }

  @override
  String get addTraveller => 'إضافة مسافر';

  @override
  String get removeTraveller => 'حذف المسافر';
}
