import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';
import 'app_localizations_en.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'generated/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale) : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate = _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates = <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[Locale('ar'), Locale('en')];

  /// No description provided for @appTitle.
  ///
  /// In ar, this message translates to:
  /// **'العربية الكبرى للتأمين'**
  String get appTitle;

  /// No description provided for @appName.
  ///
  /// In ar, this message translates to:
  /// **'العربية للتأمين'**
  String get appName;

  /// No description provided for @phoneLabel.
  ///
  /// In ar, this message translates to:
  /// **'رقم الهاتف'**
  String get phoneLabel;

  /// No description provided for @sendCode.
  ///
  /// In ar, this message translates to:
  /// **'إرسال رمز التحقق'**
  String get sendCode;

  /// No description provided for @verifyPolicyLink.
  ///
  /// In ar, this message translates to:
  /// **'التحقق من وثيقة تأمين'**
  String get verifyPolicyLink;

  /// No description provided for @otpTitle.
  ///
  /// In ar, this message translates to:
  /// **'رمز التحقق'**
  String get otpTitle;

  /// No description provided for @otpSubtitle.
  ///
  /// In ar, this message translates to:
  /// **'أدخل الرمز المكوّن من 6 أرقام المرسل إلى الرقم {phone}'**
  String otpSubtitle(String phone);

  /// No description provided for @otpLength.
  ///
  /// In ar, this message translates to:
  /// **'الرمز يجب أن يتكون من 6 أرقام'**
  String get otpLength;

  /// No description provided for @confirm.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد'**
  String get confirm;

  /// No description provided for @resendCode.
  ///
  /// In ar, this message translates to:
  /// **'إعادة إرسال الرمز'**
  String get resendCode;

  /// No description provided for @resendIn.
  ///
  /// In ar, this message translates to:
  /// **'إعادة الإرسال بعد {seconds} ثانية'**
  String resendIn(int seconds);

  /// No description provided for @codeResent.
  ///
  /// In ar, this message translates to:
  /// **'تم إرسال رمز جديد'**
  String get codeResent;

  /// No description provided for @fullName.
  ///
  /// In ar, this message translates to:
  /// **'الاسم الكامل'**
  String get fullName;

  /// No description provided for @nationalNumber.
  ///
  /// In ar, this message translates to:
  /// **'الرقم الوطني'**
  String get nationalNumber;

  /// No description provided for @idImage.
  ///
  /// In ar, this message translates to:
  /// **'صورة إثبات الهوية'**
  String get idImage;

  /// No description provided for @licenseImage.
  ///
  /// In ar, this message translates to:
  /// **'صورة رخصة القيادة'**
  String get licenseImage;

  /// No description provided for @camera.
  ///
  /// In ar, this message translates to:
  /// **'الكاميرا'**
  String get camera;

  /// No description provided for @gallery.
  ///
  /// In ar, this message translates to:
  /// **'معرض الصور'**
  String get gallery;

  /// No description provided for @tabVehicles.
  ///
  /// In ar, this message translates to:
  /// **'المركبات'**
  String get tabVehicles;

  /// No description provided for @addVehicle.
  ///
  /// In ar, this message translates to:
  /// **'إضافة مركبة'**
  String get addVehicle;

  /// No description provided for @editVehicle.
  ///
  /// In ar, this message translates to:
  /// **'تعديل المركبة'**
  String get editVehicle;

  /// No description provided for @noVehicles.
  ///
  /// In ar, this message translates to:
  /// **'لم تضف أي مركبة بعد'**
  String get noVehicles;

  /// No description provided for @noVehiclesHint.
  ///
  /// In ar, this message translates to:
  /// **'أضف مركبتك لتتمكن من تأمينها'**
  String get noVehiclesHint;

  /// No description provided for @plateNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم اللوحة'**
  String get plateNo;

  /// No description provided for @plateHint.
  ///
  /// In ar, this message translates to:
  /// **'مثال: 5-123456'**
  String get plateHint;

  /// No description provided for @vin.
  ///
  /// In ar, this message translates to:
  /// **'رقم الهيكل'**
  String get vin;

  /// No description provided for @vinHint.
  ///
  /// In ar, this message translates to:
  /// **'17 حرفًا ورقمًا'**
  String get vinHint;

  /// No description provided for @make.
  ///
  /// In ar, this message translates to:
  /// **'نوع المركبة'**
  String get make;

  /// No description provided for @model.
  ///
  /// In ar, this message translates to:
  /// **'الطراز'**
  String get model;

  /// No description provided for @year.
  ///
  /// In ar, this message translates to:
  /// **'سنة الصنع'**
  String get year;

  /// No description provided for @engineCc.
  ///
  /// In ar, this message translates to:
  /// **'سعة المحرك'**
  String get engineCc;

  /// No description provided for @ccUnit.
  ///
  /// In ar, this message translates to:
  /// **'سي سي'**
  String get ccUnit;

  /// No description provided for @save.
  ///
  /// In ar, this message translates to:
  /// **'حفظ'**
  String get save;

  /// No description provided for @delete.
  ///
  /// In ar, this message translates to:
  /// **'حذف'**
  String get delete;

  /// No description provided for @edit.
  ///
  /// In ar, this message translates to:
  /// **'تعديل'**
  String get edit;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @deleteVehicleTitle.
  ///
  /// In ar, this message translates to:
  /// **'حذف المركبة'**
  String get deleteVehicleTitle;

  /// No description provided for @deleteVehicleConfirm.
  ///
  /// In ar, this message translates to:
  /// **'هل تريد حذف المركبة {plate}؟'**
  String deleteVehicleConfirm(String plate);

  /// No description provided for @vehicleAdded.
  ///
  /// In ar, this message translates to:
  /// **'تمت إضافة المركبة'**
  String get vehicleAdded;

  /// No description provided for @vehicleUpdated.
  ///
  /// In ar, this message translates to:
  /// **'تم تحديث بيانات المركبة'**
  String get vehicleUpdated;

  /// No description provided for @vehicleDeleted.
  ///
  /// In ar, this message translates to:
  /// **'تم حذف المركبة'**
  String get vehicleDeleted;

  /// No description provided for @noPolicies.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد وثائق تأمين بعد'**
  String get noPolicies;

  /// No description provided for @noPoliciesHint.
  ///
  /// In ar, this message translates to:
  /// **'اختر منتجًا من الرئيسية لإصدار أول وثيقة.'**
  String get noPoliciesHint;

  /// No description provided for @policyNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم الوثيقة'**
  String get policyNo;

  /// No description provided for @coverage.
  ///
  /// In ar, this message translates to:
  /// **'نوع التأمين'**
  String get coverage;

  /// No description provided for @startDate.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ البداية'**
  String get startDate;

  /// No description provided for @endDate.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ النهاية'**
  String get endDate;

  /// No description provided for @issuedAt.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ الإصدار'**
  String get issuedAt;

  /// No description provided for @coverStartsAt.
  ///
  /// In ar, this message translates to:
  /// **'تبدأ التغطية'**
  String get coverStartsAt;

  /// No description provided for @coverStartsLater.
  ///
  /// In ar, this message translates to:
  /// **'لم تبدأ التغطية بعد'**
  String get coverStartsLater;

  /// No description provided for @premium.
  ///
  /// In ar, this message translates to:
  /// **'القسط'**
  String get premium;

  /// No description provided for @vehicle.
  ///
  /// In ar, this message translates to:
  /// **'المركبة'**
  String get vehicle;

  /// No description provided for @policyDetails.
  ///
  /// In ar, this message translates to:
  /// **'تفاصيل الوثيقة'**
  String get policyDetails;

  /// No description provided for @downloadPdf.
  ///
  /// In ar, this message translates to:
  /// **'تحميل الوثيقة للطباعة (PDF)'**
  String get downloadPdf;

  /// No description provided for @pdfMobileOnly.
  ///
  /// In ar, this message translates to:
  /// **'تحميل الوثيقة متاح من تطبيق الهاتف'**
  String get pdfMobileOnly;

  /// No description provided for @pendingPaymentTitle.
  ///
  /// In ar, this message translates to:
  /// **'الوثيقة بانتظار الدفع'**
  String get pendingPaymentTitle;

  /// No description provided for @pendingPaymentBody.
  ///
  /// In ar, this message translates to:
  /// **'يمكنك دفع القسط الآن إلكترونيًا، وبعد تأكيد الدفع ستتمكن من تحميل الوثيقة وطباعتها مباشرة.'**
  String get pendingPaymentBody;

  /// No description provided for @customerService.
  ///
  /// In ar, this message translates to:
  /// **'خدمة العملاء'**
  String get customerService;

  /// No description provided for @cancelRequestConfirm.
  ///
  /// In ar, this message translates to:
  /// **'هل تريد إلغاء طلب هذه الوثيقة؟'**
  String get cancelRequestConfirm;

  /// No description provided for @policyCancelled.
  ///
  /// In ar, this message translates to:
  /// **'تم إلغاء الطلب'**
  String get policyCancelled;

  /// No description provided for @policyCreated.
  ///
  /// In ar, this message translates to:
  /// **'تم إنشاء الوثيقة، يرجى إتمام الدفع لتفعيلها'**
  String get policyCreated;

  /// No description provided for @basePrice.
  ///
  /// In ar, this message translates to:
  /// **'السعر الأساسي'**
  String get basePrice;

  /// No description provided for @priceDetails.
  ///
  /// In ar, this message translates to:
  /// **'تفاصيل السعر'**
  String get priceDetails;

  /// No description provided for @coverageStart.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ بداية التأمين'**
  String get coverageStart;

  /// No description provided for @issuePolicy.
  ///
  /// In ar, this message translates to:
  /// **'إصدار الوثيقة'**
  String get issuePolicy;

  /// No description provided for @kycMissingTitle.
  ///
  /// In ar, this message translates to:
  /// **'المستندات مطلوبة'**
  String get kycMissingTitle;

  /// No description provided for @kycMissingBody.
  ///
  /// In ar, this message translates to:
  /// **'يجب رفع صورة إثبات الهوية وصورة رخصة القيادة قبل إصدار وثيقة التأمين الإجباري.'**
  String get kycMissingBody;

  /// No description provided for @goToProfile.
  ///
  /// In ar, this message translates to:
  /// **'رفع المستندات'**
  String get goToProfile;

  /// No description provided for @documents.
  ///
  /// In ar, this message translates to:
  /// **'المستندات'**
  String get documents;

  /// No description provided for @uploaded.
  ///
  /// In ar, this message translates to:
  /// **'تم الرفع'**
  String get uploaded;

  /// No description provided for @notUploaded.
  ///
  /// In ar, this message translates to:
  /// **'لم يتم الرفع'**
  String get notUploaded;

  /// No description provided for @upload.
  ///
  /// In ar, this message translates to:
  /// **'رفع'**
  String get upload;

  /// No description provided for @replace.
  ///
  /// In ar, this message translates to:
  /// **'تغيير'**
  String get replace;

  /// No description provided for @documentUploaded.
  ///
  /// In ar, this message translates to:
  /// **'تم رفع المستند'**
  String get documentUploaded;

  /// No description provided for @language.
  ///
  /// In ar, this message translates to:
  /// **'اللغة'**
  String get language;

  /// No description provided for @logout.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get logout;

  /// No description provided for @logoutConfirm.
  ///
  /// In ar, this message translates to:
  /// **'هل تريد تسجيل الخروج؟'**
  String get logoutConfirm;

  /// No description provided for @verifyTitle.
  ///
  /// In ar, this message translates to:
  /// **'التحقق من وثيقة'**
  String get verifyTitle;

  /// No description provided for @verifySubtitle.
  ///
  /// In ar, this message translates to:
  /// **'أدخل رقم الوثيقة ورقم اللوحة للتحقق من صلاحية الوثيقة'**
  String get verifySubtitle;

  /// No description provided for @check.
  ///
  /// In ar, this message translates to:
  /// **'تحقق'**
  String get check;

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'إعادة المحاولة'**
  String get retry;

  /// No description provided for @requiredField.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحقل مطلوب'**
  String get requiredField;

  /// No description provided for @networkError.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر الاتصال بالخادم. تحقق من الإنترنت وحاول مرة أخرى.'**
  String get networkError;

  /// No description provided for @unexpectedError.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع، حاول مرة أخرى.'**
  String get unexpectedError;

  /// No description provided for @currency.
  ///
  /// In ar, this message translates to:
  /// **'د.ل'**
  String get currency;

  /// No description provided for @payOnline.
  ///
  /// In ar, this message translates to:
  /// **'ادفع الآن إلكترونيًا'**
  String get payOnline;

  /// No description provided for @checkPaymentStatus.
  ///
  /// In ar, this message translates to:
  /// **'تحقق من حالة الدفع'**
  String get checkPaymentStatus;

  /// No description provided for @orPayAtOffice.
  ///
  /// In ar, this message translates to:
  /// **'أو ادفع في أحد مكاتب الشركة مع ذكر رقم الوثيقة.'**
  String get orPayAtOffice;

  /// No description provided for @paymentSucceeded.
  ///
  /// In ar, this message translates to:
  /// **'تم الدفع بنجاح وتفعيل الوثيقة'**
  String get paymentSucceeded;

  /// No description provided for @paymentFailed.
  ///
  /// In ar, this message translates to:
  /// **'لم تتم عملية الدفع، يمكنك المحاولة مرة أخرى'**
  String get paymentFailed;

  /// No description provided for @paymentNotConfirmedYet.
  ///
  /// In ar, this message translates to:
  /// **'لم يتم تأكيد الدفع بعد، حاول بعد لحظات'**
  String get paymentNotConfirmedYet;

  /// No description provided for @verificationQrTitle.
  ///
  /// In ar, this message translates to:
  /// **'رمز التحقق من الوثيقة'**
  String get verificationQrTitle;

  /// No description provided for @verificationQrHint.
  ///
  /// In ar, this message translates to:
  /// **'يمكن لرجال المرور والجهات الحكومية والشركات مسح هذا الرمز بكاميرا الهاتف للتأكد من صحة الوثيقة.'**
  String get verificationQrHint;

  /// No description provided for @tabHome.
  ///
  /// In ar, this message translates to:
  /// **'الرئيسية'**
  String get tabHome;

  /// No description provided for @tabMyInsurance.
  ///
  /// In ar, this message translates to:
  /// **'تأميناتي'**
  String get tabMyInsurance;

  /// No description provided for @tabAccount.
  ///
  /// In ar, this message translates to:
  /// **'حسابي'**
  String get tabAccount;

  /// No description provided for @hello.
  ///
  /// In ar, this message translates to:
  /// **'مرحبًا،'**
  String get hello;

  /// No description provided for @contactUs.
  ///
  /// In ar, this message translates to:
  /// **'تواصل معنا'**
  String get contactUs;

  /// No description provided for @insuranceProducts.
  ///
  /// In ar, this message translates to:
  /// **'منتجات التأمين'**
  String get insuranceProducts;

  /// No description provided for @myPoliciesCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{وثائقي} other{وثائقي ({count})}}'**
  String myPoliciesCount(int count);

  /// No description provided for @calculatePrice.
  ///
  /// In ar, this message translates to:
  /// **'احسب السعر'**
  String get calculatePrice;

  /// No description provided for @verifyPolicyShort.
  ///
  /// In ar, this message translates to:
  /// **'تحقق من وثيقة'**
  String get verifyPolicyShort;

  /// No description provided for @branches.
  ///
  /// In ar, this message translates to:
  /// **'فروعنا'**
  String get branches;

  /// No description provided for @uninsuredVehicle.
  ///
  /// In ar, this message translates to:
  /// **'مركبة بدون تأمين'**
  String get uninsuredVehicle;

  /// No description provided for @insureItNow.
  ///
  /// In ar, this message translates to:
  /// **'أمّنها الآن'**
  String get insureItNow;

  /// No description provided for @noActivePolicy.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد وثيقة سارية'**
  String get noActivePolicy;

  /// No description provided for @noActivePolicyHint.
  ///
  /// In ar, this message translates to:
  /// **'أصدر وثيقة التأمين الإجباري لمركبتك في دقائق.'**
  String get noActivePolicyHint;

  /// No description provided for @verificationCode.
  ///
  /// In ar, this message translates to:
  /// **'رمز التحقق'**
  String get verificationCode;

  /// No description provided for @endsOn.
  ///
  /// In ar, this message translates to:
  /// **'تنتهي في {date}'**
  String endsOn(String date);

  /// No description provided for @daysLeft.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{تنتهي اليوم} =1{متبقٍ يوم واحد} =2{متبقٍ يومان} few{متبقٍ {count} أيام} many{متبقٍ {count} يومًا} other{متبقٍ {count} يوم}}'**
  String daysLeft(int count);

  /// No description provided for @otherActivePolicies.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =1{ولديك وثيقة سارية أخرى في «تأميناتي»} =2{ولديك وثيقتان ساريتان أخريان في «تأميناتي»} few{ولديك {count} وثائق سارية أخرى في «تأميناتي»} other{ولديك {count} وثيقة سارية أخرى في «تأميناتي»}}'**
  String otherActivePolicies(int count);

  /// No description provided for @issuedInstantly.
  ///
  /// In ar, this message translates to:
  /// **'تصدر فورًا عبر التطبيق'**
  String get issuedInstantly;

  /// No description provided for @issuedAfterReview.
  ///
  /// In ar, this message translates to:
  /// **'تصدر بعد مراجعة الطلب'**
  String get issuedAfterReview;

  /// No description provided for @issuePolicyHint.
  ///
  /// In ar, this message translates to:
  /// **'ادفع إلكترونيًا واستلم الوثيقة في الحال'**
  String get issuePolicyHint;

  /// No description provided for @requestPolicy.
  ///
  /// In ar, this message translates to:
  /// **'طلب إصدار وثيقة'**
  String get requestPolicy;

  /// No description provided for @requestPolicyHint.
  ///
  /// In ar, this message translates to:
  /// **'أرسل بياناتك وسيتواصل معك موظف'**
  String get requestPolicyHint;

  /// No description provided for @knowThePrice.
  ///
  /// In ar, this message translates to:
  /// **'اعرف السعر'**
  String get knowThePrice;

  /// No description provided for @knowThePriceHint.
  ///
  /// In ar, this message translates to:
  /// **'احسب القيمة قبل إصدار الوثيقة'**
  String get knowThePriceHint;

  /// No description provided for @requestQuote.
  ///
  /// In ar, this message translates to:
  /// **'طلب عرض سعر'**
  String get requestQuote;

  /// No description provided for @requestQuoteHint.
  ///
  /// In ar, this message translates to:
  /// **'يصلك السعر خلال يوم عمل'**
  String get requestQuoteHint;

  /// No description provided for @whatIsCovered.
  ///
  /// In ar, this message translates to:
  /// **'ماذا تغطي الوثيقة'**
  String get whatIsCovered;

  /// No description provided for @requiredDocuments.
  ///
  /// In ar, this message translates to:
  /// **'المستندات المطلوبة'**
  String get requiredDocuments;

  /// No description provided for @haveAQuestion.
  ///
  /// In ar, this message translates to:
  /// **'لديك سؤال؟ اتصل بنا على'**
  String get haveAQuestion;

  /// No description provided for @add.
  ///
  /// In ar, this message translates to:
  /// **'إضافة'**
  String get add;

  /// No description provided for @more.
  ///
  /// In ar, this message translates to:
  /// **'المزيد'**
  String get more;

  /// No description provided for @choose.
  ///
  /// In ar, this message translates to:
  /// **'اختر'**
  String get choose;

  /// No description provided for @optional.
  ///
  /// In ar, this message translates to:
  /// **'اختياري'**
  String get optional;

  /// No description provided for @notes.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظات'**
  String get notes;

  /// No description provided for @notice.
  ///
  /// In ar, this message translates to:
  /// **'تنبيه'**
  String get notice;

  /// No description provided for @total.
  ///
  /// In ar, this message translates to:
  /// **'الإجمالي'**
  String get total;

  /// No description provided for @continueLabel.
  ///
  /// In ar, this message translates to:
  /// **'متابعة'**
  String get continueLabel;

  /// No description provided for @stepReview.
  ///
  /// In ar, this message translates to:
  /// **'الخطوة 2 من 3 · المراجعة'**
  String get stepReview;

  /// No description provided for @payAfterIssueHint.
  ///
  /// In ar, this message translates to:
  /// **'بعد الإصدار تنتقل إلى صفحة الوثيقة لإتمام الدفع إلكترونيًا أو في المقر الرئيسي.'**
  String get payAfterIssueHint;

  /// No description provided for @issueNow.
  ///
  /// In ar, this message translates to:
  /// **'أصدر الوثيقة الآن'**
  String get issueNow;

  /// No description provided for @estimateDisclaimer.
  ///
  /// In ar, this message translates to:
  /// **'السعر تقديري، ويظهر السعر النهائي عند الإصدار حسب البيانات المسجّلة.'**
  String get estimateDisclaimer;

  /// No description provided for @estimatedPrice.
  ///
  /// In ar, this message translates to:
  /// **'السعر التقديري'**
  String get estimatedPrice;

  /// No description provided for @estimatedPriceOneYear.
  ///
  /// In ar, this message translates to:
  /// **'السعر التقديري لسنة واحدة'**
  String get estimatedPriceOneYear;

  /// No description provided for @increase.
  ///
  /// In ar, this message translates to:
  /// **'زيادة'**
  String get increase;

  /// No description provided for @decrease.
  ///
  /// In ar, this message translates to:
  /// **'إنقاص'**
  String get decrease;

  /// No description provided for @call.
  ///
  /// In ar, this message translates to:
  /// **'اتصال'**
  String get call;

  /// No description provided for @motorIssueTitle.
  ///
  /// In ar, this message translates to:
  /// **'إصدار تأمين إجباري'**
  String get motorIssueTitle;

  /// No description provided for @motorStepVehicle.
  ///
  /// In ar, this message translates to:
  /// **'الخطوة 1 من 3 · المركبة'**
  String get motorStepVehicle;

  /// No description provided for @checkDataNotice.
  ///
  /// In ar, this message translates to:
  /// **'يرجى التأكد من صحة بيانات المركبة قبل الإصدار، فهي تُطبع على الوثيقة.'**
  String get checkDataNotice;

  /// No description provided for @chooseVehicle.
  ///
  /// In ar, this message translates to:
  /// **'اختر المركبة'**
  String get chooseVehicle;

  /// No description provided for @addNewVehicle.
  ///
  /// In ar, this message translates to:
  /// **'إضافة مركبة جديدة'**
  String get addNewVehicle;

  /// No description provided for @policyData.
  ///
  /// In ar, this message translates to:
  /// **'بيانات الوثيقة'**
  String get policyData;

  /// No description provided for @policyDuration.
  ///
  /// In ar, this message translates to:
  /// **'مدة التأمين'**
  String get policyDuration;

  /// No description provided for @oneYear.
  ///
  /// In ar, this message translates to:
  /// **'سنة واحدة'**
  String get oneYear;

  /// No description provided for @insuredPerson.
  ///
  /// In ar, this message translates to:
  /// **'المؤمَّن له'**
  String get insuredPerson;

  /// No description provided for @insuredUntil.
  ///
  /// In ar, this message translates to:
  /// **'مؤمّنة حتى {date}'**
  String insuredUntil(String date);

  /// No description provided for @hasPendingPolicy.
  ///
  /// In ar, this message translates to:
  /// **'لها وثيقة بانتظار الدفع'**
  String get hasPendingPolicy;

  /// No description provided for @notInsured.
  ///
  /// In ar, this message translates to:
  /// **'غير مؤمّنة'**
  String get notInsured;

  /// No description provided for @viewPolicy.
  ///
  /// In ar, this message translates to:
  /// **'عرض الوثيقة'**
  String get viewPolicy;

  /// No description provided for @motorPriceTitle.
  ///
  /// In ar, this message translates to:
  /// **'اعرف سعر التأمين الإجباري'**
  String get motorPriceTitle;

  /// No description provided for @unifiedIssueTitle.
  ///
  /// In ar, this message translates to:
  /// **'إصدار الوثيقة الموحدة'**
  String get unifiedIssueTitle;

  /// No description provided for @unifiedPriceTitle.
  ///
  /// In ar, this message translates to:
  /// **'اعرف سعر الوثيقة الموحدة'**
  String get unifiedPriceTitle;

  /// No description provided for @unifiedPriceNote.
  ///
  /// In ar, this message translates to:
  /// **'السعر = قسط التأمين الإجباري + إضافة الوثيقة الموحدة، وهو نفس المبلغ عند الإصدار لنفس بيانات المركبة.'**
  String get unifiedPriceNote;

  /// No description provided for @policyType.
  ///
  /// In ar, this message translates to:
  /// **'نوع الوثيقة'**
  String get policyType;

  /// No description provided for @coverageUnavailable.
  ///
  /// In ar, this message translates to:
  /// **'هذه الوثيقة غير متاحة حاليًا.'**
  String get coverageUnavailable;

  /// No description provided for @engineCcInvalid.
  ///
  /// In ar, this message translates to:
  /// **'أدخل سعة محرك صحيحة (50 - 10000)'**
  String get engineCcInvalid;

  /// No description provided for @travelIssueTitle.
  ///
  /// In ar, this message translates to:
  /// **'طلب وثيقة مسافر'**
  String get travelIssueTitle;

  /// No description provided for @travelStepTrip.
  ///
  /// In ar, this message translates to:
  /// **'الخطوة 1 من 3 · الرحلة والمسافرون'**
  String get travelStepTrip;

  /// No description provided for @travelPriceTitle.
  ///
  /// In ar, this message translates to:
  /// **'اعرف سعر تأمين السفر'**
  String get travelPriceTitle;

  /// No description provided for @travelUnavailable.
  ///
  /// In ar, this message translates to:
  /// **'تأمين السفر غير متاح حاليًا، تواصل مع خدمة العملاء.'**
  String get travelUnavailable;

  /// No description provided for @destination.
  ///
  /// In ar, this message translates to:
  /// **'الوجهة'**
  String get destination;

  /// No description provided for @tripLength.
  ///
  /// In ar, this message translates to:
  /// **'مدة الرحلة'**
  String get tripLength;

  /// No description provided for @tripDetails.
  ///
  /// In ar, this message translates to:
  /// **'بيانات الرحلة'**
  String get tripDetails;

  /// No description provided for @travelDate.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ السفر'**
  String get travelDate;

  /// No description provided for @coverageEndsOn.
  ///
  /// In ar, this message translates to:
  /// **'تنتهي التغطية في {date}'**
  String coverageEndsOn(String date);

  /// No description provided for @travellers.
  ///
  /// In ar, this message translates to:
  /// **'المسافرون'**
  String get travellers;

  /// No description provided for @travellersNumber.
  ///
  /// In ar, this message translates to:
  /// **'عدد المسافرين'**
  String get travellersNumber;

  /// No description provided for @travellersCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{لم تختر أي مسافر} =1{مسافر واحد} =2{مسافران} few{{count} مسافرين} many{{count} مسافرًا} other{{count} مسافر}}'**
  String travellersCount(int count);

  /// No description provided for @daysCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =1{يوم واحد} =2{يومان} few{{count} أيام} many{{count} يومًا} other{{count} يوم}}'**
  String daysCount(int count);

  /// No description provided for @fromPrice.
  ///
  /// In ar, this message translates to:
  /// **'من {price}'**
  String fromPrice(String price);

  /// No description provided for @pricePerTraveller.
  ///
  /// In ar, this message translates to:
  /// **'سعر الفرد'**
  String get pricePerTraveller;

  /// No description provided for @addTravellersHint.
  ///
  /// In ar, this message translates to:
  /// **'أضف الأشخاص المسافرين أولًا (الاسم وتاريخ الميلاد ورقم الجواز).'**
  String get addTravellersHint;

  /// No description provided for @passportMissing.
  ///
  /// In ar, this message translates to:
  /// **'بدون رقم جواز'**
  String get passportMissing;

  /// No description provided for @passportRequiredFor.
  ///
  /// In ar, this message translates to:
  /// **'يرجى إضافة رقم جواز السفر لـ: {names}'**
  String passportRequiredFor(String names);

  /// No description provided for @addPassport.
  ///
  /// In ar, this message translates to:
  /// **'إضافة رقم الجواز'**
  String get addPassport;

  /// No description provided for @addPerson.
  ///
  /// In ar, this message translates to:
  /// **'إضافة شخص'**
  String get addPerson;

  /// No description provided for @editPerson.
  ///
  /// In ar, this message translates to:
  /// **'تعديل بيانات الشخص'**
  String get editPerson;

  /// No description provided for @deletePerson.
  ///
  /// In ar, this message translates to:
  /// **'حذف الشخص'**
  String get deletePerson;

  /// No description provided for @deletePersonConfirm.
  ///
  /// In ar, this message translates to:
  /// **'هل تريد حذف {name} من قائمة الأشخاص؟ الوثائق الصادرة له لا تتأثر.'**
  String deletePersonConfirm(String name);

  /// No description provided for @personAdded.
  ///
  /// In ar, this message translates to:
  /// **'تمت إضافة الشخص'**
  String get personAdded;

  /// No description provided for @personUpdated.
  ///
  /// In ar, this message translates to:
  /// **'تم تحديث البيانات'**
  String get personUpdated;

  /// No description provided for @personDeleted.
  ///
  /// In ar, this message translates to:
  /// **'تم حذف الشخص'**
  String get personDeleted;

  /// No description provided for @relationship.
  ///
  /// In ar, this message translates to:
  /// **'صلة القرابة'**
  String get relationship;

  /// No description provided for @relationshipSelf.
  ///
  /// In ar, this message translates to:
  /// **'أنا'**
  String get relationshipSelf;

  /// No description provided for @relationshipSpouse.
  ///
  /// In ar, this message translates to:
  /// **'الزوج / الزوجة'**
  String get relationshipSpouse;

  /// No description provided for @relationshipChild.
  ///
  /// In ar, this message translates to:
  /// **'ابن / ابنة'**
  String get relationshipChild;

  /// No description provided for @relationshipParent.
  ///
  /// In ar, this message translates to:
  /// **'أب / أم'**
  String get relationshipParent;

  /// No description provided for @relationshipSibling.
  ///
  /// In ar, this message translates to:
  /// **'أخ / أخت'**
  String get relationshipSibling;

  /// No description provided for @relationshipOther.
  ///
  /// In ar, this message translates to:
  /// **'آخر'**
  String get relationshipOther;

  /// No description provided for @birthDate.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ الميلاد'**
  String get birthDate;

  /// No description provided for @bornOn.
  ///
  /// In ar, this message translates to:
  /// **'مواليد {date}'**
  String bornOn(String date);

  /// No description provided for @passportNo.
  ///
  /// In ar, this message translates to:
  /// **'رقم جواز السفر'**
  String get passportNo;

  /// No description provided for @passportShort.
  ///
  /// In ar, this message translates to:
  /// **'جواز {number}'**
  String passportShort(String number);

  /// No description provided for @passportNeededForTravel.
  ///
  /// In ar, this message translates to:
  /// **'مطلوب لتأمين السفر'**
  String get passportNeededForTravel;

  /// No description provided for @sendRequest.
  ///
  /// In ar, this message translates to:
  /// **'إرسال الطلب'**
  String get sendRequest;

  /// No description provided for @requestSent.
  ///
  /// In ar, this message translates to:
  /// **'تم إرسال طلبك، وسيتواصل معك أحد موظفي الشركة.'**
  String get requestSent;

  /// No description provided for @attach.
  ///
  /// In ar, this message translates to:
  /// **'إرفاق'**
  String get attach;

  /// No description provided for @documentsLaterHint.
  ///
  /// In ar, this message translates to:
  /// **'يمكنك إرسال الطلب الآن وإرفاق المستندات لاحقًا عند تواصل الموظف معك.'**
  String get documentsLaterHint;

  /// No description provided for @addVehicleFirst.
  ///
  /// In ar, this message translates to:
  /// **'أضف مركبتك أولًا من «المركبات».'**
  String get addVehicleFirst;

  /// No description provided for @requestContactHint.
  ///
  /// In ar, this message translates to:
  /// **'سيتواصل معك موظف من الشركة على الرقم {phone} خلال يوم عمل.'**
  String requestContactHint(String phone);

  /// No description provided for @requestDetails.
  ///
  /// In ar, this message translates to:
  /// **'تفاصيل الطلب'**
  String get requestDetails;

  /// No description provided for @sentOn.
  ///
  /// In ar, this message translates to:
  /// **'أُرسل في {date}'**
  String sentOn(String date);

  /// No description provided for @requestWaitingHint.
  ///
  /// In ar, this message translates to:
  /// **'طلبك قيد المتابعة، وسيصلك رد الشركة هنا.'**
  String get requestWaitingHint;

  /// No description provided for @requestData.
  ///
  /// In ar, this message translates to:
  /// **'بيانات الطلب'**
  String get requestData;

  /// No description provided for @companyReply.
  ///
  /// In ar, this message translates to:
  /// **'رد الشركة'**
  String get companyReply;

  /// No description provided for @offeredPrice.
  ///
  /// In ar, this message translates to:
  /// **'السعر المعروض'**
  String get offeredPrice;

  /// No description provided for @acceptOfferHint.
  ///
  /// In ar, this message translates to:
  /// **'لقبول العرض تواصل مع خدمة العملاء أو انتظر اتصال الموظف.'**
  String get acceptOfferHint;

  /// No description provided for @withdrawRequest.
  ///
  /// In ar, this message translates to:
  /// **'سحب الطلب'**
  String get withdrawRequest;

  /// No description provided for @withdrawRequestConfirm.
  ///
  /// In ar, this message translates to:
  /// **'هل تريد سحب هذا الطلب؟'**
  String get withdrawRequestConfirm;

  /// No description provided for @requestWithdrawn.
  ///
  /// In ar, this message translates to:
  /// **'تم سحب الطلب'**
  String get requestWithdrawn;

  /// No description provided for @noRequests.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد طلبات'**
  String get noRequests;

  /// No description provided for @noRequestsHint.
  ///
  /// In ar, this message translates to:
  /// **'الطلبات التي ترسلها للمنتجات الأخرى تظهر هنا.'**
  String get noRequestsHint;

  /// No description provided for @requestsNotificationHint.
  ///
  /// In ar, this message translates to:
  /// **'يصلك إشعار عند رد الشركة على أي طلب.'**
  String get requestsNotificationHint;

  /// No description provided for @filterAllPolicies.
  ///
  /// In ar, this message translates to:
  /// **'كل الوثائق'**
  String get filterAllPolicies;

  /// No description provided for @filterActive.
  ///
  /// In ar, this message translates to:
  /// **'السارية'**
  String get filterActive;

  /// No description provided for @filterRequests.
  ///
  /// In ar, this message translates to:
  /// **'الطلبات'**
  String get filterRequests;

  /// No description provided for @validUntil.
  ///
  /// In ar, this message translates to:
  /// **'سارية حتى {date}'**
  String validUntil(String date);

  /// No description provided for @endedOn.
  ///
  /// In ar, this message translates to:
  /// **'انتهت في {date}'**
  String endedOn(String date);

  /// No description provided for @awaitingPayment.
  ///
  /// In ar, this message translates to:
  /// **'بانتظار الدفع'**
  String get awaitingPayment;

  /// No description provided for @cancelPolicyRequest.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء الوثيقة'**
  String get cancelPolicyRequest;

  /// No description provided for @account.
  ///
  /// In ar, this message translates to:
  /// **'الحساب'**
  String get account;

  /// No description provided for @settings.
  ///
  /// In ar, this message translates to:
  /// **'الإعدادات'**
  String get settings;

  /// No description provided for @personalInfo.
  ///
  /// In ar, this message translates to:
  /// **'المعلومات الشخصية'**
  String get personalInfo;

  /// No description provided for @documentsMissing.
  ///
  /// In ar, this message translates to:
  /// **'المستندات غير مكتملة'**
  String get documentsMissing;

  /// No description provided for @branchesAndAgents.
  ///
  /// In ar, this message translates to:
  /// **'الفروع والوكلاء'**
  String get branchesAndAgents;

  /// No description provided for @headOffice.
  ///
  /// In ar, this message translates to:
  /// **'المقر الرئيسي'**
  String get headOffice;

  /// No description provided for @agentsComingSoon.
  ///
  /// In ar, this message translates to:
  /// **'تُضاف الفروع والوكلاء الجدد هنا فور اعتمادهم.'**
  String get agentsComingSoon;

  /// No description provided for @website.
  ///
  /// In ar, this message translates to:
  /// **'الموقع الإلكتروني'**
  String get website;

  /// No description provided for @privacy.
  ///
  /// In ar, this message translates to:
  /// **'الخصوصية'**
  String get privacy;

  /// No description provided for @aboutCompany.
  ///
  /// In ar, this message translates to:
  /// **'عن الشركة'**
  String get aboutCompany;

  /// No description provided for @appVersion.
  ///
  /// In ar, this message translates to:
  /// **'الإصدار'**
  String get appVersion;

  /// No description provided for @aboutApp.
  ///
  /// In ar, this message translates to:
  /// **'عن التطبيق'**
  String get aboutApp;

  /// No description provided for @aboutAppBody.
  ///
  /// In ar, this message translates to:
  /// **'تطبيق العربية الكبرى للتأمين يتيح لك إصدار وثيقة التأمين من هاتفك ودفع قيمتها إلكترونيًا، وتبقى وثائقك معك في أي وقت مع رمز تحقق يثبت صحتها.'**
  String get aboutAppBody;

  /// No description provided for @aboutAppFeatureIssue.
  ///
  /// In ar, this message translates to:
  /// **'إصدار الوثيقة خلال دقائق بدون زيارة المكتب'**
  String get aboutAppFeatureIssue;

  /// No description provided for @aboutAppFeaturePay.
  ///
  /// In ar, this message translates to:
  /// **'الدفع الإلكتروني عبر المحافظ وتطبيقات المصارف الليبية'**
  String get aboutAppFeaturePay;

  /// No description provided for @aboutAppFeatureVerify.
  ///
  /// In ar, this message translates to:
  /// **'رمز QR على كل وثيقة يتحقق منه رجال المرور والجهات الرسمية'**
  String get aboutAppFeatureVerify;

  /// No description provided for @aboutAppFeatureSupport.
  ///
  /// In ar, this message translates to:
  /// **'متابعة طلباتك والتواصل مع خدمة العملاء من التطبيق'**
  String get aboutAppFeatureSupport;

  /// No description provided for @aboutAppCopyright.
  ///
  /// In ar, this message translates to:
  /// **'© {year} العربية الكبرى للتأمين المساهمة'**
  String aboutAppCopyright(int year);

  /// No description provided for @payWith.
  ///
  /// In ar, this message translates to:
  /// **'طريقة الدفع'**
  String get payWith;

  /// No description provided for @paymentService.
  ///
  /// In ar, this message translates to:
  /// **'خدمة الدفع'**
  String get paymentService;

  /// No description provided for @walletPhone.
  ///
  /// In ar, this message translates to:
  /// **'رقم هاتفك المسجّل في {method}'**
  String walletPhone(String method);

  /// No description provided for @walletPhoneHint.
  ///
  /// In ar, this message translates to:
  /// **'سيصلك رمز تحقق على هذا الرقم'**
  String get walletPhoneHint;

  /// No description provided for @sendPaymentCode.
  ///
  /// In ar, this message translates to:
  /// **'إرسال رمز التحقق'**
  String get sendPaymentCode;

  /// No description provided for @enterPaymentCode.
  ///
  /// In ar, this message translates to:
  /// **'أدخل الرمز الذي وصلك على الرقم {phone} لإتمام الدفع.'**
  String enterPaymentCode(String phone);

  /// No description provided for @confirmPayment.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد الدفع'**
  String get confirmPayment;

  /// No description provided for @changeNumberOrResend.
  ///
  /// In ar, this message translates to:
  /// **'تغيير الرقم أو إعادة إرسال الرمز'**
  String get changeNumberOrResend;

  /// No description provided for @checkBeforeSending.
  ///
  /// In ar, this message translates to:
  /// **'يرجى التأكد من صحة البيانات قبل إرسالها.'**
  String get checkBeforeSending;

  /// No description provided for @insuredDetails.
  ///
  /// In ar, this message translates to:
  /// **'بيانات المؤمن'**
  String get insuredDetails;

  /// No description provided for @vehicleDetails.
  ///
  /// In ar, this message translates to:
  /// **'بيانات المركبة'**
  String get vehicleDetails;

  /// No description provided for @ownerName.
  ///
  /// In ar, this message translates to:
  /// **'اسم المالك'**
  String get ownerName;

  /// No description provided for @ownerNameHint.
  ///
  /// In ar, this message translates to:
  /// **'اسم مالك السيارة'**
  String get ownerNameHint;

  /// No description provided for @ownerAddress.
  ///
  /// In ar, this message translates to:
  /// **'عنوان المالك'**
  String get ownerAddress;

  /// No description provided for @ownerAddressHint.
  ///
  /// In ar, this message translates to:
  /// **'عنوان مالك السيارة'**
  String get ownerAddressHint;

  /// No description provided for @vehicleColor.
  ///
  /// In ar, this message translates to:
  /// **'لون المركبة'**
  String get vehicleColor;

  /// No description provided for @countryOfOrigin.
  ///
  /// In ar, this message translates to:
  /// **'بلد الصنع'**
  String get countryOfOrigin;

  /// No description provided for @licensePurpose.
  ///
  /// In ar, this message translates to:
  /// **'الغرض من الترخيص'**
  String get licensePurpose;

  /// No description provided for @seats.
  ///
  /// In ar, this message translates to:
  /// **'عدد الركاب'**
  String get seats;

  /// No description provided for @metalPlate.
  ///
  /// In ar, this message translates to:
  /// **'لوحة معدنية'**
  String get metalPlate;

  /// No description provided for @licensingAuthority.
  ///
  /// In ar, this message translates to:
  /// **'جهة الترخيص'**
  String get licensingAuthority;

  /// No description provided for @tapToChoose.
  ///
  /// In ar, this message translates to:
  /// **'انقر للاختيار'**
  String get tapToChoose;

  /// No description provided for @tapToChooseYear.
  ///
  /// In ar, this message translates to:
  /// **'انقر لاختيار سنة الصنع'**
  String get tapToChooseYear;

  /// No description provided for @search.
  ///
  /// In ar, this message translates to:
  /// **'بحث'**
  String get search;

  /// No description provided for @useTypedValue.
  ///
  /// In ar, this message translates to:
  /// **'استخدام «{value}»'**
  String useTypedValue(String value);

  /// No description provided for @noResults.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد نتائج'**
  String get noResults;

  /// No description provided for @numberBetween.
  ///
  /// In ar, this message translates to:
  /// **'أدخل رقمًا من {min} إلى {max}'**
  String numberBetween(int min, int max);

  /// No description provided for @vehicleDetailsMissing.
  ///
  /// In ar, this message translates to:
  /// **'بيانات المركبة غير مكتملة'**
  String get vehicleDetailsMissing;

  /// No description provided for @vehicleDetailsMissingHint.
  ///
  /// In ar, this message translates to:
  /// **'أكمل بيانات المالك والترخيص قبل إصدار الوثيقة، فهي تُطبع عليها.'**
  String get vehicleDetailsMissingHint;

  /// No description provided for @completeDetails.
  ///
  /// In ar, this message translates to:
  /// **'إكمال البيانات'**
  String get completeDetails;

  /// No description provided for @loginTitle.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get loginTitle;

  /// No description provided for @loginWelcomeBack.
  ///
  /// In ar, this message translates to:
  /// **'مرحبًا بعودتك إلى التطبيق'**
  String get loginWelcomeBack;

  /// No description provided for @phoneHint.
  ///
  /// In ar, this message translates to:
  /// **'أدخل رقم الهاتف'**
  String get phoneHint;

  /// No description provided for @phoneHelper.
  ///
  /// In ar, this message translates to:
  /// **'أدخل رقم الهاتف بدون رمز الدولة (أرقام فقط - يمكن استخدام الأرقام العربية أو الدولية)'**
  String get phoneHelper;

  /// No description provided for @password.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور'**
  String get password;

  /// No description provided for @passwordHint.
  ///
  /// In ar, this message translates to:
  /// **'أدخل كلمة المرور'**
  String get passwordHint;

  /// No description provided for @newPasswordHint.
  ///
  /// In ar, this message translates to:
  /// **'أدخل كلمة المرور ({min} أحرف على الأقل)'**
  String newPasswordHint(int min);

  /// No description provided for @confirmPassword.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد كلمة المرور'**
  String get confirmPassword;

  /// No description provided for @forgotPassword.
  ///
  /// In ar, this message translates to:
  /// **'هل نسيت كلمة المرور؟'**
  String get forgotPassword;

  /// No description provided for @loginButton.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل دخول'**
  String get loginButton;

  /// No description provided for @newUserRegister.
  ///
  /// In ar, this message translates to:
  /// **'مستخدم جديد؟ سجّل الآن'**
  String get newUserRegister;

  /// No description provided for @signUpTitle.
  ///
  /// In ar, this message translates to:
  /// **'التسجيل'**
  String get signUpTitle;

  /// No description provided for @signUpSubtitle.
  ///
  /// In ar, this message translates to:
  /// **'املأ النموذج لإنشاء حساب'**
  String get signUpSubtitle;

  /// No description provided for @firstName.
  ///
  /// In ar, this message translates to:
  /// **'الإسم'**
  String get firstName;

  /// No description provided for @lastName.
  ///
  /// In ar, this message translates to:
  /// **'اللقب'**
  String get lastName;

  /// No description provided for @address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان'**
  String get address;

  /// No description provided for @signUpButton.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل'**
  String get signUpButton;

  /// No description provided for @haveAccountSignIn.
  ///
  /// In ar, this message translates to:
  /// **'هل لديك حساب؟ دخول'**
  String get haveAccountSignIn;

  /// No description provided for @passwordTooShort.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور يجب أن تكون {min} أحرف على الأقل'**
  String passwordTooShort(int min);

  /// No description provided for @passwordsDontMatch.
  ///
  /// In ar, this message translates to:
  /// **'كلمتا المرور غير متطابقتين'**
  String get passwordsDontMatch;

  /// No description provided for @verifyPhoneTitle.
  ///
  /// In ar, this message translates to:
  /// **'تأكيد رقم الهاتف'**
  String get verifyPhoneTitle;

  /// No description provided for @resetPasswordTitle.
  ///
  /// In ar, this message translates to:
  /// **'استعادة كلمة المرور'**
  String get resetPasswordTitle;

  /// No description provided for @resetPasswordSubtitle.
  ///
  /// In ar, this message translates to:
  /// **'أدخل رقم هاتفك المسجّل، وسنرسل لك رمز تحقق برسالة نصية لتعيين كلمة مرور جديدة.'**
  String get resetPasswordSubtitle;

  /// No description provided for @setNewPassword.
  ///
  /// In ar, this message translates to:
  /// **'تعيين كلمة المرور'**
  String get setNewPassword;

  /// No description provided for @newPassword.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور الجديدة'**
  String get newPassword;

  /// No description provided for @currentPassword.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور الحالية'**
  String get currentPassword;

  /// No description provided for @changePassword.
  ///
  /// In ar, this message translates to:
  /// **'تغيير كلمة المرور'**
  String get changePassword;

  /// No description provided for @passwordChanged.
  ///
  /// In ar, this message translates to:
  /// **'تم تغيير كلمة المرور'**
  String get passwordChanged;

  /// No description provided for @showPassword.
  ///
  /// In ar, this message translates to:
  /// **'إظهار كلمة المرور'**
  String get showPassword;

  /// No description provided for @hidePassword.
  ///
  /// In ar, this message translates to:
  /// **'إخفاء كلمة المرور'**
  String get hidePassword;

  /// No description provided for @nationalNumberHint.
  ///
  /// In ar, this message translates to:
  /// **'12 رقمًا يبدأ بـ 1 أو 2'**
  String get nationalNumberHint;

  /// No description provided for @profileSaved.
  ///
  /// In ar, this message translates to:
  /// **'تم حفظ معلوماتك الشخصية'**
  String get profileSaved;

  /// No description provided for @netPremium.
  ///
  /// In ar, this message translates to:
  /// **'صافي القسط'**
  String get netPremium;

  /// No description provided for @horsepower.
  ///
  /// In ar, this message translates to:
  /// **'القوة بالحصان'**
  String get horsepower;

  /// No description provided for @horsepowerHint.
  ///
  /// In ar, this message translates to:
  /// **'كما في رخصة السير، مثال: 16'**
  String get horsepowerHint;

  /// No description provided for @payloadTons.
  ///
  /// In ar, this message translates to:
  /// **'الحمولة (لمركبات النقل)'**
  String get payloadTons;

  /// No description provided for @payloadHint.
  ///
  /// In ar, this message translates to:
  /// **'اتركها فارغة إن لم تكن مركبة نقل'**
  String get payloadHint;

  /// No description provided for @tonsUnit.
  ///
  /// In ar, this message translates to:
  /// **'طن'**
  String get tonsUnit;

  /// No description provided for @beingIssued.
  ///
  /// In ar, this message translates to:
  /// **'قيد الإصدار'**
  String get beingIssued;

  /// No description provided for @beingIssuedBody.
  ///
  /// In ar, this message translates to:
  /// **'تم الدفع، والوثيقة قيد الإصدار من هيئة الإشراف على التأمين. ستصبح سارية خلال دقائق؛ اسحب الشاشة للأسفل للتحديث.'**
  String get beingIssuedBody;

  /// No description provided for @companyReference.
  ///
  /// In ar, this message translates to:
  /// **'الرقم المرجعي لدى الشركة'**
  String get companyReference;

  /// No description provided for @regulatorClassTitle.
  ///
  /// In ar, this message translates to:
  /// **'تصنيف المركبة لدى هيئة الإشراف على التأمين'**
  String get regulatorClassTitle;

  /// No description provided for @regulatorType.
  ///
  /// In ar, this message translates to:
  /// **'نوع المركبة'**
  String get regulatorType;

  /// No description provided for @regulatorTypeHint.
  ///
  /// In ar, this message translates to:
  /// **'انقر لاختيار نوع المركبة'**
  String get regulatorTypeHint;

  /// No description provided for @regulatorSpec.
  ///
  /// In ar, this message translates to:
  /// **'فئة المركبة'**
  String get regulatorSpec;

  /// No description provided for @regulatorDetail.
  ///
  /// In ar, this message translates to:
  /// **'تفصيل الفئة'**
  String get regulatorDetail;

  /// No description provided for @regulatorUnavailableTitle.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر تحميل تصنيفات الهيئة'**
  String get regulatorUnavailableTitle;

  /// No description provided for @regulatorUnavailableBody.
  ///
  /// In ar, this message translates to:
  /// **'منظومة هيئة الإشراف على التأمين لا ترد الآن. حاول مرة أخرى بعد قليل.'**
  String get regulatorUnavailableBody;

  /// No description provided for @payloadRequired.
  ///
  /// In ar, this message translates to:
  /// **'أدخل الحمولة بالطن لهذا النوع من المركبات'**
  String get payloadRequired;

  /// No description provided for @officialTariffNote.
  ///
  /// In ar, this message translates to:
  /// **'السعر حسب تعرفة هيئة الإشراف على التأمين، وهو نفس المبلغ عند الإصدار.'**
  String get officialTariffNote;

  /// No description provided for @payloadExampleHint.
  ///
  /// In ar, this message translates to:
  /// **'مثال: 3.5'**
  String get payloadExampleHint;

  /// No description provided for @insuredName.
  ///
  /// In ar, this message translates to:
  /// **'اسم المؤمن'**
  String get insuredName;

  /// No description provided for @chooseInsuredHint.
  ///
  /// In ar, this message translates to:
  /// **'انقر لاختيار المؤمن'**
  String get chooseInsuredHint;

  /// No description provided for @addInsuredHint.
  ///
  /// In ar, this message translates to:
  /// **'أضف المؤمن بزر +'**
  String get addInsuredHint;

  /// No description provided for @insuranceDetails.
  ///
  /// In ar, this message translates to:
  /// **'بيانات التأمين'**
  String get insuranceDetails;

  /// No description provided for @geographicZone.
  ///
  /// In ar, this message translates to:
  /// **'المنطقة الجغرافية'**
  String get geographicZone;

  /// No description provided for @stayLength.
  ///
  /// In ar, this message translates to:
  /// **'مدة الإقامة'**
  String get stayLength;

  /// No description provided for @insuranceStartDate.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ بداية التأمين'**
  String get insuranceStartDate;

  /// No description provided for @chooseZoneFirst.
  ///
  /// In ar, this message translates to:
  /// **'اختر المنطقة الجغرافية أولًا'**
  String get chooseZoneFirst;

  /// No description provided for @showPrice.
  ///
  /// In ar, this message translates to:
  /// **'معرفة السعر'**
  String get showPrice;

  /// No description provided for @addPersonTitle.
  ///
  /// In ar, this message translates to:
  /// **'بيانات إضافة شخص'**
  String get addPersonTitle;

  /// No description provided for @tripleName.
  ///
  /// In ar, this message translates to:
  /// **'الاسم الثلاثي'**
  String get tripleName;

  /// No description provided for @tripleNameHint.
  ///
  /// In ar, this message translates to:
  /// **'كما في جواز السفر'**
  String get tripleNameHint;

  /// No description provided for @surname.
  ///
  /// In ar, this message translates to:
  /// **'اللقب'**
  String get surname;

  /// No description provided for @gender.
  ///
  /// In ar, this message translates to:
  /// **'الجنس'**
  String get gender;

  /// No description provided for @nationality.
  ///
  /// In ar, this message translates to:
  /// **'الجنسية'**
  String get nationality;

  /// No description provided for @birthPlace.
  ///
  /// In ar, this message translates to:
  /// **'مكان الميلاد'**
  String get birthPlace;

  /// No description provided for @birthPlaceHint.
  ///
  /// In ar, this message translates to:
  /// **'مثال: بنغازي'**
  String get birthPlaceHint;

  /// No description provided for @identityDetails.
  ///
  /// In ar, this message translates to:
  /// **'بيانات الهوية الشخصية'**
  String get identityDetails;

  /// No description provided for @tapToChooseDate.
  ///
  /// In ar, this message translates to:
  /// **'انقر لاختيار التاريخ'**
  String get tapToChooseDate;

  /// No description provided for @passportInvalid.
  ///
  /// In ar, this message translates to:
  /// **'أدخل رقم جواز صحيح (أحرف وأرقام إنجليزية)'**
  String get passportInvalid;

  /// No description provided for @passportScanTitle.
  ///
  /// In ar, this message translates to:
  /// **'مسح صورة الجواز'**
  String get passportScanTitle;

  /// No description provided for @passportScanBody.
  ///
  /// In ar, this message translates to:
  /// **'يمكنك تعبئة البيانات بشكل تلقائي من خلال مسح صورة الجواز'**
  String get passportScanBody;

  /// No description provided for @passportScanReading.
  ///
  /// In ar, this message translates to:
  /// **'جارٍ قراءة الجواز…'**
  String get passportScanReading;

  /// No description provided for @passportScanDone.
  ///
  /// In ar, this message translates to:
  /// **'عبّأنا البيانات من الجواز. راجعها وأضف مكان الميلاد.'**
  String get passportScanDone;

  /// No description provided for @passportScanCheck.
  ///
  /// In ar, this message translates to:
  /// **'قرأنا الجواز، لكن بعض البيانات قد لا تكون دقيقة. راجعها جيدًا وأضف مكان الميلاد.'**
  String get passportScanCheck;

  /// No description provided for @passportScanFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّرت قراءة الجواز. صوّر صفحة البيانات كاملة بإضاءة جيدة، مع ظهور السطرين في أسفلها.'**
  String get passportScanFailed;

  /// No description provided for @latinNameHint.
  ///
  /// In ar, this message translates to:
  /// **'بالأحرف الإنجليزية كما في جواز السفر'**
  String get latinNameHint;

  /// No description provided for @latinNameError.
  ///
  /// In ar, this message translates to:
  /// **'اكتب الاسم بالأحرف الإنجليزية كما في جواز السفر'**
  String get latinNameError;

  /// No description provided for @latinNameRequiredFor.
  ///
  /// In ar, this message translates to:
  /// **'اكتب الاسم واللقب بالأحرف الإنجليزية كما في جواز السفر لـ: {names}'**
  String latinNameRequiredFor(String names);

  /// No description provided for @editDetails.
  ///
  /// In ar, this message translates to:
  /// **'تعديل البيانات'**
  String get editDetails;

  /// No description provided for @priceFromTravelSystem.
  ///
  /// In ar, this message translates to:
  /// **'السعر من منظومة تأمين السفر، ويُحسب حسب عمر كل مسافر.'**
  String get priceFromTravelSystem;

  /// No description provided for @calculatingPrice.
  ///
  /// In ar, this message translates to:
  /// **'جارٍ حساب السعر…'**
  String get calculatingPrice;

  /// No description provided for @travellersBirthDates.
  ///
  /// In ar, this message translates to:
  /// **'تاريخ ميلاد كل مسافر'**
  String get travellersBirthDates;

  /// No description provided for @travellerNumber.
  ///
  /// In ar, this message translates to:
  /// **'المسافر {number}'**
  String travellerNumber(int number);

  /// No description provided for @ageInYears.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{أقل من سنة} =1{سنة واحدة} =2{سنتان} few{{count} سنوات} other{{count} سنة}}'**
  String ageInYears(int count);

  /// No description provided for @addTraveller.
  ///
  /// In ar, this message translates to:
  /// **'إضافة مسافر'**
  String get addTraveller;

  /// No description provided for @removeTraveller.
  ///
  /// In ar, this message translates to:
  /// **'حذف المسافر'**
  String get removeTraveller;
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) => <String>['ar', 'en'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar':
      return AppLocalizationsAr();
    case 'en':
      return AppLocalizationsEn();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
