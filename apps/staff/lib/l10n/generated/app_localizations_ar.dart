// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'سمارت باربر للفريق';

  @override
  String get loginTitle => 'دخول الفريق';

  @override
  String get loginSubtitle => 'استخدم البريد وكلمة المرور من دعوة صالونك.';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get password => 'كلمة المرور';

  @override
  String get signIn => 'تسجيل الدخول';

  @override
  String get emailInvalid => 'أدخل بريداً إلكترونياً صحيحاً.';

  @override
  String get passwordRequired => 'أدخل كلمة المرور.';

  @override
  String get twoFactorTitle => 'المصادقة الثنائية';

  @override
  String get twoFactorSubtitle =>
      'أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة.';

  @override
  String get recoverySubtitle => 'أدخل أحد رموز الاسترداد التي حفظتها.';

  @override
  String get code => 'رمز المصادقة';

  @override
  String get recoveryCode => 'رمز الاسترداد';

  @override
  String get verify => 'تحقق';

  @override
  String get useRecovery => 'استخدم رمز استرداد بدلاً من ذلك';

  @override
  String get useAuthenticator => 'استخدم تطبيق المصادقة';

  @override
  String get codeRequired => 'أدخل الرمز.';

  @override
  String get salonPickerTitle => 'اختر الصالون';

  @override
  String get salonPickerSubtitle =>
      'تعمل في أكثر من صالون. يمكنك التبديل لاحقاً بتسجيل الدخول مرة أخرى.';

  @override
  String get sessionExpired => 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.';

  @override
  String get startOver => 'البدء من جديد';

  @override
  String get tabToday => 'اليوم';

  @override
  String get tabQueue => 'الطابور';

  @override
  String get tabCustomers => 'العملاء';

  @override
  String get tabPos => 'الدفع';

  @override
  String get tabMe => 'أنا';

  @override
  String get posSoonTitle => 'الدفع';

  @override
  String get posSoonBody => 'استلم المدفوعات والإكراميات من جوالك مباشرة.';

  @override
  String get meTitle => 'أنا';

  @override
  String get meSalon => 'الصالون';

  @override
  String get meRoles => 'الدور';

  @override
  String get meLanguage => 'اللغة';

  @override
  String get meTheme => 'المظهر';

  @override
  String get roleOwner => 'المالك';

  @override
  String get roleGeneralManager => 'المدير العام';

  @override
  String get roleBranchManager => 'مدير الفرع';

  @override
  String get roleReceptionist => 'موظف الاستقبال';

  @override
  String get roleBarber => 'حلاق';

  @override
  String get roleAccountant => 'المحاسب';

  @override
  String get roleMarketingManager => 'مدير التسويق';

  @override
  String get roleInventoryManager => 'مدير المخزون';

  @override
  String get signOutConfirmTitle => 'تسجيل الخروج؟';

  @override
  String get signOutConfirmBody =>
      'ستحتاج إلى كلمة المرور لتسجيل الدخول مرة أخرى.';

  @override
  String get actionArrived => 'وصل العميل';

  @override
  String get actionStart => 'ابدأ الخدمة';

  @override
  String get actionComplete => 'إنهاء';

  @override
  String get addService => 'إضافة خدمة أو إضافة';

  @override
  String get addServiceTitle => 'إضافة إلى هذه الزيارة';

  @override
  String addedToSale(String total) {
    return 'تمت الإضافة. الإجمالي الآن $total';
  }

  @override
  String get askPhotoConsent => 'العميل يوافق على التصوير';

  @override
  String get backToToday => 'العودة إلى اليوم';

  @override
  String get beardStyle => 'اللحية';

  @override
  String get bookingTitle => 'الحجز';

  @override
  String get cancelRequest => 'إلغاء الطلب';

  @override
  String get consentAgreed => 'يوافق';

  @override
  String consentBody(String name) {
    return 'اسأل $name: هل نحتفظ بصور قصته هنا بشكل خاص لتكرارها في المرة القادمة؟ يمكنه سحب الموافقة في أي وقت من تطبيقه.';
  }

  @override
  String get consentTitle => 'الموافقة على التصوير';

  @override
  String get customerCardTitle => 'العميل';

  @override
  String customerNote(String note) {
    return 'ملاحظة العميل: $note';
  }

  @override
  String get customersHintTitle => 'ابحث عن عميل';

  @override
  String get customersHintBody => 'ابحث بالاسم أو الهاتف لفتح بطاقته وسجله.';

  @override
  String get decrease => 'أقل';

  @override
  String get increase => 'أكثر';

  @override
  String get discount => 'الخصم';

  @override
  String get favouriteStyles => 'القصات المفضلة';

  @override
  String get fromDate => 'من';

  @override
  String get toDate => 'إلى';

  @override
  String get guardNumbers => 'أرقام الماكينة';

  @override
  String get guardSides => 'الجانبان';

  @override
  String get guardTop => 'الأعلى';

  @override
  String get guardBack => 'الخلف';

  @override
  String get hairStyle => 'الشعر';

  @override
  String get inTheChair => 'على الكرسي';

  @override
  String get nextUp => 'التالي';

  @override
  String get timelineToday => 'جدول اليوم';

  @override
  String get lastStyle => 'آخر قصة';

  @override
  String lastVisitOn(String date, String services) {
    return 'آخر زيارة $date: $services';
  }

  @override
  String get loyalty => 'الولاء';

  @override
  String minutes(int count) {
    return '$count د';
  }

  @override
  String get mySchedule => 'جدولي';

  @override
  String get myTakingsToday => 'دخلي اليوم';

  @override
  String get noBookingsToday => 'لا توجد حجوزات اليوم';

  @override
  String get noBookingsTodayBody => 'تظهر الحجوزات الجديدة هنا فور وصولها.';

  @override
  String get noCustomersFound => 'لم يُعثر على عملاء';

  @override
  String get noHistoryYet => 'لا توجد زيارات مسجّلة بعد.';

  @override
  String get noPhotoConsent => 'لا توجد موافقة على التصوير في هذا الصالون بعد.';

  @override
  String get noShifts => 'لا توجد ساعات عمل';

  @override
  String get noShiftsBody => 'لم يحدّد مديرك ساعات عملك للأسبوعين القادمين.';

  @override
  String noShowsCount(int count) {
    return '$count غياب';
  }

  @override
  String get noTimeOff => 'لا توجد طلبات إجازة';

  @override
  String get noTimeOffBody => 'اطلب أيام إجازة من هنا؛ يوافق عليها مديرك.';

  @override
  String get noteForCustomer => 'ملاحظة للعميل';

  @override
  String get noteForCustomerHint => 'تظهر في تطبيقه، مثل نصائح التصفيف.';

  @override
  String get privateNote => 'ملاحظة خاصة';

  @override
  String get privateNoteHint => 'للفريق فقط. لا تظهر للعميل أبداً.';

  @override
  String notesLabel(String notes) {
    return 'ملاحظات: $notes';
  }

  @override
  String owes(String amount) {
    return 'عليه $amount';
  }

  @override
  String photoAngle(String angle) {
    return 'صورة: $angle';
  }

  @override
  String get photosAllowed => 'التصوير مسموح';

  @override
  String get photosNotAllowed => 'بدون صور';

  @override
  String get pickValidDates => 'اختر تاريخ البداية والنهاية.';

  @override
  String pointsCount(int count) {
    return '$count نقطة';
  }

  @override
  String prefersBarber(String name) {
    return 'يفضّل $name';
  }

  @override
  String privateNoteLine(String note) {
    return 'خاص: $note';
  }

  @override
  String get productsHint => 'مفصولة بفواصل، مثل شمع مطفي';

  @override
  String productsLine(String products) {
    return 'المنتجات: $products';
  }

  @override
  String get productsUsed => 'المنتجات المستخدمة';

  @override
  String get reasonOptional => 'السبب (اختياري)';

  @override
  String get recordStyle => 'تسجيل القصة';

  @override
  String get requestTimeOff => 'طلب إجازة';

  @override
  String get rewardReady => 'المكافأة جاهزة';

  @override
  String get salePaid => 'تم الدفع. شكراً!';

  @override
  String get saleReadyForYou => 'جاهزة للدفع عند الكاشير.';

  @override
  String get saleSentToReception =>
      'أُرسلت إلى الاستقبال — يدفع العميل عند الكاشير.';

  @override
  String get saleTitle => 'عملية البيع';

  @override
  String get saveAndContinue => 'حفظ ومتابعة';

  @override
  String get searchCustomers => 'بحث';

  @override
  String get searchCustomersHint => 'الاسم أو الهاتف';

  @override
  String get sendRequest => 'إرسال الطلب';

  @override
  String servicesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count خدمة',
      few: '$count خدمات',
      two: 'خدمتان',
      one: 'خدمة واحدة',
      zero: 'لا خدمات',
    );
    return '$_temp0';
  }

  @override
  String get statusPending => 'قيد الانتظار';

  @override
  String get statusConfirmed => 'مؤكد';

  @override
  String get statusArrived => 'وصل';

  @override
  String get statusInService => 'قيد الخدمة';

  @override
  String get statusCompleted => 'مكتمل';

  @override
  String get statusCancelled => 'ملغى';

  @override
  String get statusNoShow => 'لم يحضر';

  @override
  String get stylesUnavailable => 'تعذّر تحميل القصات. اسحب لإعادة المحاولة.';

  @override
  String get takePhoto => 'التقط صورة';

  @override
  String takeAnotherPhoto(int count) {
    return 'التقط صورة أخرى ($count محفوظة)';
  }

  @override
  String get takingsUnavailable => 'تعذّر تحميل الدخل الآن.';

  @override
  String get timeOff => 'الإجازات';

  @override
  String get timeOffAnnual => 'سنوية';

  @override
  String get timeOffSick => 'مرضية';

  @override
  String get timeOffPersonal => 'شخصية';

  @override
  String get timeOffOther => 'أخرى';

  @override
  String get timeOffApproved => 'موافق عليها';

  @override
  String get timeOffRejected => 'مرفوضة';

  @override
  String get timeOffCancelled => 'ملغاة';

  @override
  String get timeOffPending => 'قيد المراجعة';

  @override
  String tipsAmount(String amount) {
    return 'إكراميات $amount';
  }

  @override
  String get toTheTill => 'إلى الكاشير';

  @override
  String get total => 'الإجمالي';

  @override
  String get visitHistory => 'سجل الزيارات';

  @override
  String visitsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count زيارة',
      few: '$count زيارات',
      two: 'زيارتان',
      one: 'زيارة واحدة',
      zero: 'عميل جديد',
    );
    return '$_temp0';
  }

  @override
  String get walkIn => 'بدون حجز';

  @override
  String get captureTitle => 'ماذا فعلت؟';

  @override
  String get queueBranch => 'الفرع';

  @override
  String get queueAddWalkIn => 'إضافة عميل بلا موعد';

  @override
  String get queueAdd => 'إضافة إلى الطابور';

  @override
  String get queueAdded => 'أُضيف إلى الطابور.';

  @override
  String get queueNoBranchTitle => 'لا يوجد فرع';

  @override
  String get queueNoBranchBody => 'لم يتم تعيينك في فرع بعد.';

  @override
  String get queueBarbers => 'الحلاقون';

  @override
  String get queueNoBarbers => 'لا يوجد حلاق يعمل لبقية اليوم.';

  @override
  String get queueFreeNow => 'متاح الآن';

  @override
  String queueInChairUntil(String time) {
    return 'على الكرسي حتى $time';
  }

  @override
  String queueBookedUntil(String time) {
    return 'محجوز حتى $time';
  }

  @override
  String get queueCallNext => 'نادِ التالي';

  @override
  String get queueNobodyForYou =>
      'لا يوجد في الطابور من يمكن خدمته على هذا الكرسي الآن.';

  @override
  String get queueLine => 'الطابور';

  @override
  String queueWaitingCount(int count) {
    return '$count بالانتظار';
  }

  @override
  String get queueEmptyTitle => 'لا أحد بالانتظار';

  @override
  String get queueEmptyBody =>
      'يظهر هنا بالترتيب من تضيفه أو من ينضم من تطبيق العملاء.';

  @override
  String queueWith(String name) {
    return 'مع $name';
  }

  @override
  String queueAskedFor(String name) {
    return 'طلب $name';
  }

  @override
  String queueLikely(String name) {
    return 'غالباً $name';
  }

  @override
  String get queueVip => 'مميّز';

  @override
  String get queueHasAppointment => 'لديه موعد';

  @override
  String get queueNormal => 'عادي';

  @override
  String get queueInChair => 'على الكرسي';

  @override
  String get queueCalled => 'تمت مناداته';

  @override
  String queueEstimate(String time, int minutes) {
    return 'حوالي $time ($minutes دقيقة)';
  }

  @override
  String get queueNoEstimate => 'لا وقت متاحاً لبقية اليوم';

  @override
  String queueMovedBecause(String reason) {
    return 'نُقل: $reason';
  }

  @override
  String queueCallTo(String name) {
    return 'نادِ إلى $name';
  }

  @override
  String get queueCallToMe => 'نادِ إلى كرسيي';

  @override
  String get queueStart => 'ابدأ';

  @override
  String get queueFinish => 'إنهاء';

  @override
  String get queueMove => 'نقل';

  @override
  String get queueLeft => 'غادر';

  @override
  String queueMoveTitle(String name) {
    return 'نقل $name';
  }

  @override
  String get queueNewPlace => 'المكان الجديد في الطابور';

  @override
  String get queueReason => 'السبب';

  @override
  String get queueReasonHint => 'مطلوب، ويُحفظ في سجل التدقيق.';

  @override
  String get queueReasonRequired => 'اكتب سبباً قصيراً من فضلك.';

  @override
  String get queueName => 'الاسم';

  @override
  String get queuePhone => 'الهاتف';

  @override
  String get queueServices => 'الخدمات';

  @override
  String get queueBarber => 'الحلاق';

  @override
  String get queueAnyBarber => 'أي حلاق';

  @override
  String get queuePriority => 'الأولوية';

  @override
  String get notificationsTitle => 'الإشعارات';

  @override
  String get notificationsReadAll => 'تحديد الكل كمقروء';

  @override
  String get notificationsEmptyTitle => 'لا توجد إشعارات';

  @override
  String get notificationsEmptyBody =>
      'ستظهر هنا الحجوزات الجديدة لك وقرارات الإجازات.';

  @override
  String get stockTitle => 'فحص المخزون';

  @override
  String get stockCode => 'الباركود أو الرمز';

  @override
  String get stockCodeHint => 'امسح أو اكتب الرمز';

  @override
  String get stockScan => 'مسح الباركود';

  @override
  String get stockFind => 'بحث';

  @override
  String get stockEmptyTitle => 'امسح منتجاً';

  @override
  String get stockEmptyBody => 'اعرف سعره وكم يتوفر منه في فرعك.';

  @override
  String get stockPrice => 'السعر';

  @override
  String get stockOnHand => 'في هذا الفرع';

  @override
  String get stockProfessional => 'استخدام مهني';

  @override
  String get stockUse => 'استُخدم في خدمة';

  @override
  String stockUseTitle(String name) {
    return 'كم استخدمت من $name؟';
  }

  @override
  String get stockUsed => 'سُجّل وحُدّث المخزون.';

  @override
  String get stockLess => 'أقل';

  @override
  String get stockMore => 'أكثر';

  @override
  String get stockRecord => 'تسجيل';

  @override
  String get cameraPermissionTitle => 'الوصول إلى الكاميرا مغلق';

  @override
  String get cameraPermissionBody =>
      'اسمح بالوصول إلى الكاميرا من الإعدادات، أو اكتب الرمز.';

  @override
  String get cameraUnavailable => 'الكاميرا غير متاحة';

  @override
  String get commissionsTitle => 'عمولاتي';

  @override
  String get commissionsThisMonth => 'هذا الشهر حتى الآن';

  @override
  String get commissionsThisMonthHint =>
      'لم تدخل في كشف بعد. المستردات تخفضها.';

  @override
  String get commissionsServices => 'الخدمات';

  @override
  String get commissionsProducts => 'المنتجات';

  @override
  String get commissionsTips => 'الإكراميات';

  @override
  String get commissionsStatements => 'الكشوف';

  @override
  String get commissionsEmptyTitle => 'لا توجد كشوف بعد';

  @override
  String get commissionsEmptyBody => 'تظهر كشوفك هنا عندما يعدّها الصالون.';

  @override
  String get commissionsApproved => 'معتمد';

  @override
  String get commissionsDraft => 'مسودة — قد تتغير';

  @override
  String get commissionsStatement => 'الكشف';

  @override
  String get commissionsDeductions => 'الخصومات';

  @override
  String commissionsMinus(String amount) {
    return '−$amount';
  }

  @override
  String get commissionsNoLines => 'لا عمولات في هذه الفترة.';

  @override
  String get commissionsRefund => 'استرداد';

  @override
  String get commissionsLockedNote =>
      'معتمد ومقفل. المستردات بعد الاعتماد تظهر في كشفك التالي.';

  @override
  String get walletStampTitle => 'ختم بطاقة';

  @override
  String get walletStampSubtitle => 'امسح بطاقة الأختام الرقمية للعميل';

  @override
  String get walletCode => 'رمز البطاقة';

  @override
  String get walletCodeHint => 'امسح رمز QR أو اكتب رمز الاستقبال';

  @override
  String get walletScan => 'مسح البطاقة';

  @override
  String get walletFind => 'بحث عن البطاقة';

  @override
  String get walletEmptyTitle => 'امسح بطاقة العميل';

  @override
  String get walletEmptyBody =>
      'اطلب من العميل فتح بطاقته الرقمية ثم امسح رمز QR.';

  @override
  String get walletStamps => 'الأختام';

  @override
  String get walletVisits => 'الحلاقات';

  @override
  String walletStampsOf(int stamps, int required) {
    return '$stamps من $required أختام';
  }

  @override
  String get walletRewardReady => 'المكافأة جاهزة';

  @override
  String walletRewardIs(String reward) {
    return 'المكافأة: $reward';
  }

  @override
  String get walletPaused => 'موقوفة';

  @override
  String get walletStampVisit => 'ختم زيارة اليوم';

  @override
  String get walletStamped => 'تم ختم الزيارة';

  @override
  String get walletStampedReward => 'تم ختم الزيارة — المكافأة جاهزة';

  @override
  String get walletAlreadyStamped => 'تم ختم هذه البطاقة اليوم بالفعل.';
}
