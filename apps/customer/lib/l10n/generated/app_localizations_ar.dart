// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'سمارت باربر';

  @override
  String get languageTitle => 'اختر لغتك';

  @override
  String get languageSubtitle => 'Choose your language';

  @override
  String get languageChangeLater => 'يمكنك تغييرها لاحقاً من ملفك الشخصي.';

  @override
  String get phoneTitle => 'سجّل الدخول برقم جوالك';

  @override
  String get phoneSubtitle => 'سنرسل إليك رمزاً من 6 أرقام.';

  @override
  String get phoneLabel => 'رقم الجوال';

  @override
  String get phoneHint => '5512 3456';

  @override
  String get phoneInvalid => 'أدخل رقم جوال صحيحاً.';

  @override
  String get sendCode => 'إرسال الرمز';

  @override
  String get sessionExpired => 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.';

  @override
  String get otpTitle => 'أدخل الرمز';

  @override
  String otpSubtitle(String phone) {
    return 'أرسلناه إلى $phone';
  }

  @override
  String get otpLabel => 'الرمز المكوّن من 6 أرقام';

  @override
  String get otpInvalidFormat => 'أدخل الأرقام الستة من الرسالة.';

  @override
  String get verify => 'تحقق';

  @override
  String resendIn(int seconds) {
    return 'إعادة الإرسال بعد $seconds ث';
  }

  @override
  String get resend => 'إعادة إرسال الرمز';

  @override
  String get codeResent => 'رمز جديد في الطريق إليك.';

  @override
  String get changeNumber => 'تغيير الرقم';

  @override
  String get tabHome => 'الرئيسية';

  @override
  String get tabBook => 'احجز';

  @override
  String get tabAiStudio => 'الاستوديو';

  @override
  String get tabAppointments => 'مواعيدي';

  @override
  String get tabProfile => 'حسابي';

  @override
  String get greetingMorning => 'صباح الخير';

  @override
  String get greetingAfternoon => 'مساء الخير';

  @override
  String get greetingEvening => 'مساء الخير';

  @override
  String get homeSoonTitle => 'صالونك بلمسة واحدة';

  @override
  String get homeSoonBody => 'سيظهر هنا موعدك القادم وخدماتك المفضلة ومكافآتك.';

  @override
  String get bookSoonTitle => 'الحجز يُفتح قريباً';

  @override
  String get bookSoonBody => 'اختر الخدمة والحلاق والوقت — ببضع لمسات.';

  @override
  String get appointmentsSoonTitle => 'لا توجد مواعيد بعد';

  @override
  String get appointmentsSoonBody => 'ستظهر هنا زياراتك القادمة والسابقة.';

  @override
  String get profileTitle => 'حسابي';

  @override
  String get profileGuestName => 'أهلاً بك';

  @override
  String get profileLanguage => 'اللغة';

  @override
  String get profileTheme => 'المظهر';

  @override
  String profileVersion(String version) {
    return 'الإصدار $version';
  }

  @override
  String get signOutConfirmTitle => 'تسجيل الخروج؟';

  @override
  String get signOutConfirmBody =>
      'ستحتاج إلى رمز جديد لتسجيل الدخول مرة أخرى.';

  @override
  String greetingWithName(String greeting, String name) {
    return '$greeting، $name';
  }

  @override
  String get accountDeleted =>
      'تم حذف حسابك. تحتفظ صالوناتك بسجلات مجهولة الهوية فقط.';

  @override
  String get addToCalendar => 'أضف إلى التقويم';

  @override
  String get anyBarber => 'أي حلاق متاح';

  @override
  String get anyBarberHint => 'سنحجز لك مع أول حلاق متاح.';

  @override
  String bookAgain(String services) {
    return 'احجز مجددًا: $services';
  }

  @override
  String get bookAnother => 'احجز موعدًا آخر';

  @override
  String get bookNow => 'احجز الآن';

  @override
  String get bookingCancelled => 'تم إلغاء الحجز.';

  @override
  String get bookingConfirmedTitle => 'تم حجزك';

  @override
  String get bookingDetailTitle => 'الموعد';

  @override
  String get bookingPendingBody => 'سيؤكد الصالون قريبًا وسنخبرك.';

  @override
  String get bookingPendingTitle => 'تم إرسال الطلب';

  @override
  String get branchPickerTitle => 'اختر الفرع';

  @override
  String get bundlesTitle => 'الباقات';

  @override
  String get callSalon => 'اتصال';

  @override
  String get cameraPermissionBody =>
      'اسمح بالوصول إلى الكاميرا من الإعدادات، أو اكتب رمز الصالون.';

  @override
  String get cameraPermissionTitle => 'الوصول إلى الكاميرا مغلق';

  @override
  String get cameraUnavailable => 'الكاميرا غير متاحة';

  @override
  String get cancelBooking => 'إلغاء الحجز';

  @override
  String get cancelBookingBody => 'سيصبح هذا الوقت متاحًا لغيرك.';

  @override
  String get cancelBookingTitle => 'إلغاء هذا الموعد؟';

  @override
  String cancelPolicy(String day, String time) {
    return 'التعديل مجاني حتى $day، $time. بعد ذلك يُرجى الاتصال بالصالون.';
  }

  @override
  String get cancelPolicyAnytime => 'يمكنك التعديل أو الإلغاء حتى وقت الموعد.';

  @override
  String get cannotRescheduleBody =>
      'لم يعد ممكنًا تعديل هذا الموعد من التطبيق. يُرجى الاتصال بالصالون.';

  @override
  String get cannotRescheduleTitle => 'لا يمكن تعديل هذا الموعد';

  @override
  String get changePhoto => 'تغيير الصورة';

  @override
  String get closedToday => 'مغلق اليوم';

  @override
  String get confirm => 'تأكيد';

  @override
  String get confirmBooking => 'تأكيد الحجز';

  @override
  String get confirmNewTime => 'تأكيد الوقت الجديد';

  @override
  String get currentSalon => 'صالونك';

  @override
  String get deleteAccount => 'حذف حسابي';

  @override
  String get deleteAccountBody =>
      'سيتم تسجيل خروجك من كل الأجهزة. يُحذف اسمك ورقمك من كل الصالونات التي زرتها، وتبقى الإيصالات سجلات مجهولة الهوية. لا يمكن التراجع عن ذلك.';

  @override
  String get deleteAccountConfirm => 'حذف';

  @override
  String get deleteAccountHint => 'يحذف ملفك وصورتك وملاحظات زياراتك.';

  @override
  String get deleteAccountTitle => 'حذف حسابك؟';

  @override
  String get directions => 'الاتجاهات';

  @override
  String get discount => 'الخصم';

  @override
  String durationHours(int hours) {
    return '$hours س';
  }

  @override
  String durationHoursMinutes(int hours, int minutes) {
    return '$hours س $minutes د';
  }

  @override
  String durationMinutes(int minutes) {
    return '$minutes د';
  }

  @override
  String get editName => 'تعديل الاسم';

  @override
  String get keepBooking => 'إبقاء الموعد';

  @override
  String get nameLabel => 'اسمك';

  @override
  String get nextAppointment => 'موعدك القادم';

  @override
  String get noBranchesBody => 'لا يوجد فرع مفتوح لهذا الصالون حاليًا.';

  @override
  String get noBranchesTitle => 'لا يوجد فرع متاح';

  @override
  String get noNextAppointment => 'ليس لديك موعد قادم.';

  @override
  String get noPastBody => 'تظهر هنا الزيارات المكتملة والملغاة.';

  @override
  String get noPastTitle => 'لا توجد زيارات سابقة';

  @override
  String get noServicesBody =>
      'لا توجد خدمات متاحة للحجز عبر الإنترنت في هذا الفرع بعد.';

  @override
  String get noServicesTitle => 'لا توجد خدمات متاحة';

  @override
  String get noSlotsBody => 'جرّب يومًا آخر أو حلاقًا آخر.';

  @override
  String get noSlotsTitle => 'لا توجد أوقات متاحة في هذا اليوم';

  @override
  String get noUpcomingBody => 'احجز زيارتك القادمة بخطوات قليلة.';

  @override
  String get noUpcomingTitle => 'لا توجد زيارات قادمة';

  @override
  String get notesHint => 'أي شيء يجب أن يعرفه الحلاق';

  @override
  String get notesLabel => 'ملاحظة (اختيارية)';

  @override
  String get notificationSettings => 'الإشعارات';

  @override
  String get notifyBookingUpdates => 'تحديثات الحجز';

  @override
  String get notifyBookingUpdatesHint => 'التأكيدات والتعديلات والإلغاءات.';

  @override
  String get notifyOffers => 'العروض';

  @override
  String get notifyOffersHint => 'عروض من الصالونات التي تزورها.';

  @override
  String get notifyReminders => 'التذكيرات';

  @override
  String get notifyRemindersHint => 'قبل يوم وقبل ساعتين من موعدك.';

  @override
  String get notifySystemHint =>
      'يمكنك أيضًا إيقاف الإشعارات من إعدادات هاتفك.';

  @override
  String openToday(String hours) {
    return 'مفتوح اليوم $hours';
  }

  @override
  String get past => 'السابقة';

  @override
  String get payAtSalon => 'الدفع في الصالون.';

  @override
  String get photoUpdated => 'تم تحديث الصورة.';

  @override
  String get popularServices => 'الخدمات الأكثر طلبًا';

  @override
  String get rateLastVisit => 'كيف كانت زيارتك الأخيرة؟';

  @override
  String rateLastVisitWith(String barber) {
    return 'كيف كانت زيارتك مع $barber؟';
  }

  @override
  String get rateVisit => 'قيّم زيارتك';

  @override
  String get rateVisitBody => 'تقييمك يساعد الصالون والعملاء الآخرين.';

  @override
  String get rateVisitTitle => 'قيّم زيارتك';

  @override
  String get ratingCommentHint => 'ما الذي أعجبك؟ وما الذي يمكن تحسينه؟';

  @override
  String get ratingCommentLabel => 'تعليق (اختياري)';

  @override
  String get ratingRequired => 'اختر من نجمة إلى خمس نجوم.';

  @override
  String get ratingSubmit => 'إرسال التقييم';

  @override
  String get ratingThanks => 'شكرًا لتقييمك.';

  @override
  String get reschedule => 'تغيير الموعد';

  @override
  String rescheduleCurrent(String day, String time) {
    return 'الموعد الحالي $day الساعة $time';
  }

  @override
  String get rescheduled => 'تم نقل الموعد.';

  @override
  String salonBranches(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count فرع',
      few: '$count فروع',
      two: 'فرعان',
      one: 'فرع واحد',
    );
    return '$_temp0';
  }

  @override
  String get salonChooseAnother => 'اختر صالونًا آخر';

  @override
  String get salonCodeHint => 'مثال: elite-barbers';

  @override
  String get salonCodeLabel => 'رمز الصالون أو رابطه';

  @override
  String get salonCodeNotFound => 'لم نجد هذا الصالون.';

  @override
  String get salonCodeRequired => 'أدخل رمز الصالون أو رابطه.';

  @override
  String get salonEntrySubtitle =>
      'امسح رمز QR في الصالون، أو استخدم رابطه، أو أدخل رمزه.';

  @override
  String get salonEntryTitle => 'ابحث عن صالونك';

  @override
  String get salonLinkNotFoundBody =>
      'قد يكون الرابط قديمًا أو أن الصالون مغلق.';

  @override
  String get salonOpen => 'فتح الصالون';

  @override
  String get salonScanHint => 'وجّه الكاميرا إلى رمز QR الخاص بالصالون.';

  @override
  String get salonScanQr => 'مسح رمز QR';

  @override
  String get salonSearchEmpty => 'لم نجد صالونات';

  @override
  String get salonSearchEmptyBody =>
      'تظهر فقط الصالونات التي اختارت الظهور في البحث. اطلب رمز QR من صالونك.';

  @override
  String get salonSearchHelper => 'حرفان على الأقل';

  @override
  String get salonSearchLabel => 'اسم الصالون';

  @override
  String get salonSearchTitle => 'البحث';

  @override
  String get salonYours => 'صالوناتك';

  @override
  String get salonYoursEmpty => 'ستظهر هنا الصالونات التي تحجز لديها.';

  @override
  String get save => 'حفظ';

  @override
  String get servicesTitle => 'الخدمات';

  @override
  String get slotTakenAlternatives => 'الأوقات المتاحة التالية';

  @override
  String get slotTakenMessage =>
      'حجز شخص آخر هذا الوقت للتو. يُرجى اختيار وقت آخر.';

  @override
  String get specialtyBeard => 'اللحية';

  @override
  String get specialtyClassicCut => 'قصة كلاسيكية';

  @override
  String get specialtyColoring => 'صبغ';

  @override
  String get specialtyFacial => 'عناية بالوجه';

  @override
  String get specialtyFade => 'تدريج';

  @override
  String get specialtyKids => 'أطفال';

  @override
  String get specialtyLongHair => 'شعر طويل';

  @override
  String get specialtyShave => 'حلاقة';

  @override
  String get specialtyStyling => 'تصفيف';

  @override
  String starsLabel(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count نجمة',
      few: '$count نجوم',
      two: 'نجمتان',
      one: 'نجمة واحدة',
    );
    return '$_temp0';
  }

  @override
  String get statusArrived => 'وصل';

  @override
  String get statusCancelled => 'ملغى';

  @override
  String get statusCompleted => 'مكتمل';

  @override
  String get statusConfirmed => 'مؤكد';

  @override
  String get statusInService => 'على الكرسي';

  @override
  String get statusNoShow => 'لم يحضر';

  @override
  String get statusPending => 'بانتظار التأكيد';

  @override
  String get statusUnknown => 'محدّث';

  @override
  String get stepBarber => 'اختر حلاقك';

  @override
  String stepOf(int current, int total) {
    return '$current من $total';
  }

  @override
  String get stepServices => 'اختر الخدمات';

  @override
  String get stepSummary => 'المراجعة والتأكيد';

  @override
  String get stepTime => 'اختر الوقت';

  @override
  String get switchSalon => 'تغيير الصالون';

  @override
  String get tax => 'ضريبة القيمة المضافة';

  @override
  String get timelineRescheduled => 'تم تغيير الموعد';

  @override
  String get timelineTitle => 'السجل';

  @override
  String get today => 'اليوم';

  @override
  String get total => 'الإجمالي';

  @override
  String get upcoming => 'القادمة';

  @override
  String get viewBooking => 'عرض الموعد';

  @override
  String get yourRating => 'تقييمك';

  @override
  String get cannotOpenLink => 'تعذّر فتح هذا على هاتفك.';

  @override
  String get loyaltyTitle => 'مكافآتي';

  @override
  String get loyaltyHomeBody =>
      'بطاقة الأختام والنقاط والعضوية في هذا الصالون.';

  @override
  String get loyaltyEmptyTitle => 'لا توجد مكافآت بعد';

  @override
  String get loyaltyEmptyBody =>
      'لم يبدأ هذا الصالون برنامج ولاء بعد. تفقّد لاحقاً.';

  @override
  String get loyaltyRewardReady => 'المكافأة جاهزة';

  @override
  String get loyaltyRewardReadyBody =>
      'مكافأتك جاهزة. اطلبها عند الدفع في زيارتك القادمة.';

  @override
  String loyaltyPunchesOf(String n, String of) {
    return '⁦$n / $of⁩';
  }

  @override
  String loyaltyVisitsToGo(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count زيارة متبقية للمكافأة',
      few: '$count زيارات متبقية للمكافأة',
      two: 'زيارتان متبقيتان للمكافأة',
      one: 'زيارة واحدة متبقية للمكافأة',
    );
    return '$_temp0';
  }

  @override
  String loyaltyPoints(String n) {
    return '$n نقطة';
  }

  @override
  String loyaltyPointsWorth(String amount) {
    return 'بقيمة $amount';
  }

  @override
  String get loyaltyHistory => 'السجل';

  @override
  String get loyaltyEntryEarn => 'مكتسبة';

  @override
  String get loyaltyEntryRedeem => 'مستخدمة';

  @override
  String get loyaltyEntryExpire => 'منتهية';

  @override
  String get loyaltyEntryReverse => 'مستردة';

  @override
  String get loyaltyEntryAdjust => 'تعديل';

  @override
  String get loyaltyFootnote =>
      'تُكتسب المكافآت من الزيارات المدفوعة وتُستخدم في الصالون.';

  @override
  String get membershipsTitle => 'العضويات';

  @override
  String get membershipActive => 'فعّالة';

  @override
  String get membershipPaused => 'موقوفة مؤقتاً';

  @override
  String get membershipCancelled => 'ملغاة';

  @override
  String get membershipExpired => 'منتهية';

  @override
  String membershipPausedUntil(String date) {
    return 'موقوفة حتى $date';
  }

  @override
  String membershipEndsOn(String date) {
    return 'تنتهي في $date';
  }

  @override
  String membershipRenewsOn(String date) {
    return 'تتجدد في $date';
  }

  @override
  String membershipUsedOf(int used, int of) {
    return 'استُخدم $used من $of';
  }

  @override
  String get addFavourite => 'إضافة إلى المفضلة';

  @override
  String get removeFavourite => 'إزالة من المفضلة';

  @override
  String get barberBusySoon =>
      'لا يتوفر وقت قريب لدى حلاقك — هذه المواعيد مع حلاق آخر.';

  @override
  String get beard => 'اللحية';

  @override
  String get hair => 'الشعر';

  @override
  String get chooseAnotherTime => 'اختر وقتاً آخر';

  @override
  String get guardNumbersLabel => 'أرقام الماكينة';

  @override
  String get guardSides => 'الجانبان';

  @override
  String get guardTop => 'الأعلى';

  @override
  String get guardBack => 'الخلف';

  @override
  String get historyEmptyTitle => 'لا يوجد سجل قصات بعد';

  @override
  String get historyEmptyBody =>
      'بعد كل زيارة يسجّل حلاقك القصة هنا لتطلب نفسها في المرة القادمة.';

  @override
  String get noTimesSoon => 'لا توجد أوقات متاحة خلال الأسبوعين القادمين.';

  @override
  String get nothingRecorded => 'لم يسجّل حلاقك قصة لهذه الزيارة.';

  @override
  String get nothingToRepeat => 'لا توجد زيارة مكتملة لتكرارها بعد.';

  @override
  String get photoConsentTitle => 'احتفظ بصور قصاتي هنا';

  @override
  String get photoConsentBody =>
      'خاصة بك وبحلاقي الصالون لتكرار قصتك. أوقفها لحذفها.';

  @override
  String photoOf(String angle) {
    return 'صورة: $angle';
  }

  @override
  String get productsLabel => 'المنتجات';

  @override
  String get servicesLabel => 'الخدمات';

  @override
  String get sameAsLastTime => 'نفس المرة الماضية';

  @override
  String get styleHistory => 'السجل';

  @override
  String get visitDetail => 'زيارتك';

  @override
  String withBarber(String name) {
    return 'مع $name';
  }

  @override
  String get withdraw => 'إيقاف وحذف';

  @override
  String get withdrawPhotosTitle => 'حذف صوري؟';

  @override
  String get withdrawPhotosBody =>
      'سيتوقف الصالون عن تصوير قصاتك وستُحذف الصور الموجودة. يمكنك تفعيل ذلك مجدداً في أي وقت.';

  @override
  String get aiPromoTitle => 'جرّب القصة على صورتك';

  @override
  String get aiPromoBody => 'شاهد القصة على صورتك قبل أن تحجزها.';

  @override
  String get aiStudioTitle => 'استوديو الشعر الذكي';

  @override
  String get aiNotOfferedTitle => 'غير متاح في هذا الصالون';

  @override
  String get aiNotOfferedBody =>
      'لم يفعّل هذا الصالون استوديو الشعر الذكي بعد.';

  @override
  String aiTriesLeft(int count, int limit) {
    return 'التجارب المتبقية اليوم: $count من $limit';
  }

  @override
  String get aiDailyLimitReached =>
      'استخدمت تجارب اليوم. عُد غداً لتجارب جديدة.';

  @override
  String get aiSalonQuotaReached => 'التجارب متوقفة في هذا الصالون لهذا الشهر.';

  @override
  String get aiAddPhoto => 'أضف صورة';

  @override
  String get aiAddPhotoBody => 'التقط صورة واضحة من الأمام. لا يراها أحد غيرك.';

  @override
  String aiPrivacyNote(int days) {
    return 'صورتك خاصة. تُحذف تلقائياً بعد $days يوماً، أو متى شئت.';
  }

  @override
  String get aiContinueLastPhoto => 'استخدم آخر صورة';

  @override
  String get aiGuideTitle => 'للحصول على صورة جيدة';

  @override
  String get aiGuideFace => 'انظر إلى الكاميرا، ورأسك داخل الإطار البيضاوي';

  @override
  String get aiGuideLight => 'إضاءة متساوية بلا ظلال قوية';

  @override
  String get aiGuideClear => 'بلا قبعة أو نظارة شمسية، والشعر بعيد عن الوجه';

  @override
  String get aiTakePhoto => 'التقط صورة';

  @override
  String get aiChoosePhoto => 'اختر من المعرض';

  @override
  String get aiUploading => 'جارٍ رفع صورتك…';

  @override
  String get aiPhotoReadError => 'تعذّرت قراءة الصورة. جرّب صورة أخرى.';

  @override
  String get aiPickHairStyle => 'القصة';

  @override
  String get aiPickBeard => 'اللحية';

  @override
  String get aiPickLength => 'الطول';

  @override
  String get aiPickFade => 'التدريج';

  @override
  String get aiPickColour => 'اللون';

  @override
  String get aiKeepAsIs => 'كما هو';

  @override
  String get aiTryItOn => 'جرّبها';

  @override
  String get aiChooseSomething => 'اختر تغييراً واحداً على الأقل لتجربته.';

  @override
  String get aiGeneratingTitle => 'نجهّز المعاينة…';

  @override
  String get aiGeneratingQueued => 'بانتظار دورك';

  @override
  String get aiGeneratingProcessing =>
      'نطبّق القصة على صورتك، وعادةً يستغرق ذلك أقل من دقيقة';

  @override
  String get aiGeneratingSlow => 'يستغرق الأمر أطول من المعتاد. سنواصل التحقق.';

  @override
  String get aiBefore => 'قبل';

  @override
  String get aiAfter => 'بعد';

  @override
  String get aiCompareHint => 'اسحب للمقارنة';

  @override
  String get aiPreviewDisclaimer =>
      'معاينة تساعدك على الاختيار. النتيجة الفعلية تعتمد على شعرك.';

  @override
  String get aiTryAnother => 'جرّب غيرها';

  @override
  String get aiSave => 'حفظ';

  @override
  String get aiSaved => 'محفوظة';

  @override
  String get aiBookThisStyle => 'احجز هذه القصة';

  @override
  String get aiShare => 'مشاركة';

  @override
  String get aiRetry => 'حاول مجدداً';

  @override
  String get aiUseAnotherPhoto => 'استخدم صورة أخرى';

  @override
  String get aiDeletePhoto => 'احذف صورتي';

  @override
  String get aiDeletePhotoTitle => 'حذف هذه الصورة؟';

  @override
  String get aiDeletePhotoBody =>
      'ستُحذف صورتك وكل المعاينات المأخوذة منها، ومنها المحفوظة.';

  @override
  String get aiDeleted => 'حُذفت صورتك.';

  @override
  String get aiSavedStyles => 'القصات المحفوظة';

  @override
  String get aiRemoveSaved => 'إزالة من المحفوظة';

  @override
  String get aiSuitsMeTitle => 'أي قصة تناسبني؟';

  @override
  String get aiSuitsMeBody =>
      'أجب عن ثلاثة أسئلة سريعة واحصل على اقتراحات من قصات هذا الصالون.';

  @override
  String get aiQuizMaintenance => 'كم من الوقت تريد أن تقضي في تصفيف شعرك؟';

  @override
  String get aiQuizLength => 'أي طول تفضّل؟';

  @override
  String get aiQuizVibe => 'أي مظهر تبحث عنه؟';

  @override
  String get aiMaintenanceLow => 'قليل';

  @override
  String get aiMaintenanceMedium => 'متوسط';

  @override
  String get aiMaintenanceHigh => 'أستمتع بالتصفيف';

  @override
  String get aiLengthShort => 'قصير';

  @override
  String get aiLengthMedium => 'متوسط';

  @override
  String get aiLengthLong => 'طويل';

  @override
  String get aiVibeClassic => 'كلاسيكي';

  @override
  String get aiVibeModern => 'عصري';

  @override
  String get aiVibeBold => 'جريء';

  @override
  String get aiVibeNatural => 'طبيعي';

  @override
  String get aiShowSuggestions => 'اعرض الاقتراحات';

  @override
  String get aiTopPick => 'الاقتراح الأول';

  @override
  String get aiAlternative => 'يستحق التجربة أيضاً';

  @override
  String get aiNoSuggestionTitle => 'لا يوجد تطابق قريب';

  @override
  String get aiNoSuggestionBody =>
      'لا تتطابق قصات هذا الصالون مع إجاباتك بشكل قريب. جرّب إجابات أخرى أو اسأل حلاقك.';

  @override
  String get aiTryThis => 'جرّبها على صورتي';

  @override
  String get aiFadeNone => 'بلا تدريج';

  @override
  String get aiFadeLow => 'منخفض';

  @override
  String get aiFadeMid => 'متوسط';

  @override
  String get aiFadeHigh => 'عالٍ';

  @override
  String get aiFadeSkin => 'على الجلد';

  @override
  String get aiColourNatural => 'طبيعي';

  @override
  String get aiColourBlack => 'أسود';

  @override
  String get aiColourDarkBrown => 'بني داكن';

  @override
  String get aiColourLightBrown => 'بني فاتح';

  @override
  String get aiColourGrey => 'رمادي';

  @override
  String aiWithBarber(String name) {
    return 'مع $name';
  }

  @override
  String get rebookTitle => 'حان وقت قصة جديدة؟';

  @override
  String rebookBody(int days, String date) {
    return 'تزورنا عادةً كل $days يوماً — كنا نتوقعك حوالي $date.';
  }

  @override
  String get remindMeLater => 'ذكّرني لاحقاً';

  @override
  String get remindLaterDone => 'سنذكّرك مجدداً بعد أيام.';

  @override
  String get queueTitle => 'طابور الانتظار';

  @override
  String get queueWalkIn => 'تعال الآن دون موعد';

  @override
  String queueWaitNow(int minutes) {
    return 'الانتظار الآن حوالي $minutes دقيقة';
  }

  @override
  String get queueClosedToday => 'الطابور مغلق لبقية اليوم.';

  @override
  String get queueJoinTitle => 'انضم إلى الطابور';

  @override
  String get queueJoinBody =>
      'ليس لديك موعد؟ انضم إلى الطابور وتابع دورك مباشرة.';

  @override
  String get queueBranch => 'الفرع';

  @override
  String queueBranchWait(int count, int minutes) {
    return '$count بالانتظار · حوالي $minutes دقيقة';
  }

  @override
  String get queueServices => 'ماذا تريد؟';

  @override
  String get queueBarber => 'الحلاق';

  @override
  String get queuePickService => 'اختر خدمة واحدة على الأقل لترى مدة الانتظار.';

  @override
  String queueWaitIfJoin(int minutes) {
    return 'الانتظار حوالي $minutes دقيقة إذا انضممت الآن';
  }

  @override
  String get queueJoin => 'انضم الآن';

  @override
  String get queueJoined => 'أنت الآن في الطابور.';

  @override
  String queuePosition(int position) {
    return 'دورك رقم $position';
  }

  @override
  String queueAhead(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count شخصاً قبلك',
      few: '$count أشخاص قبلك',
      two: 'شخصان قبلك',
      one: 'شخص واحد قبلك',
    );
    return '$_temp0';
  }

  @override
  String queueEstimate(String time, int minutes) {
    return 'دورك حوالي $time (بعد $minutes دقيقة تقريباً)';
  }

  @override
  String get queueNoEstimate => 'سنخبرك عندما يتوفر كرسي.';

  @override
  String get queueYourTurn => 'جاء دورك!';

  @override
  String queueGoToBarber(String name) {
    return 'تفضّل إلى $name.';
  }

  @override
  String get queueGoToChair => 'تفضّل إلى الاستقبال.';

  @override
  String get queueInChair => 'أنت على الكرسي';

  @override
  String get queueEnjoy => 'استمتع بقصتك.';

  @override
  String get queueLiveNote =>
      'تتحدّث هذه الصفحة تلقائياً، وسننبهك عندما يقترب دورك.';

  @override
  String get queueLeave => 'مغادرة الطابور';

  @override
  String get queueLeaveTitle => 'مغادرة الطابور؟';

  @override
  String get queueLeaveBody => 'ستفقد مكانك في الطابور.';

  @override
  String get queueStay => 'البقاء';

  @override
  String get queueLeft => 'غادرت الطابور.';

  @override
  String get matchNote => 'ترشيحات مناسبة لخدماتك — للاسترشاد وليست ضماناً.';

  @override
  String matchScore(int score) {
    return 'تطابق $score٪';
  }

  @override
  String bestMatch(int score) {
    return 'الأنسب · $score٪';
  }

  @override
  String get notificationsTitle => 'الإشعارات';

  @override
  String get notificationsReadAll => 'تحديد الكل كمقروء';

  @override
  String get notificationsEmptyTitle => 'لا شيء هنا بعد';

  @override
  String get notificationsEmptyBody =>
      'ستظهر هنا تحديثات حجوزاتك والتذكيرات والمكافآت من الصالون.';

  @override
  String get messagingTitle => 'واتساب والرسائل النصية';

  @override
  String get messagingHint =>
      'لا يراسلك الصالون هنا إلا بموافقتك. أرسل STOP على واتساب في أي وقت للإيقاف.';

  @override
  String get consentWhatsappUpdates => 'تحديثات الحجز عبر واتساب';

  @override
  String get consentWhatsappUpdatesHint => 'التأكيدات والتغييرات والتذكيرات.';

  @override
  String get consentWhatsappOffers => 'العروض عبر واتساب';

  @override
  String get consentWhatsappOffersHint => 'عروض من الصالون بين حين وآخر.';

  @override
  String get consentSmsOffers => 'العروض عبر الرسائل النصية';

  @override
  String get consentSmsOffersHint =>
      'عروض من الصالون بين حين وآخر برسالة نصية.';

  @override
  String get consentWhatsappUnavailable =>
      'هذا الصالون لا يرسل رسائل واتساب بعد.';

  @override
  String get walletTitle => 'بطاقتي الرقمية';

  @override
  String get walletEntryTitle => 'بطاقة الأختام الرقمية';

  @override
  String get walletEntryBody => 'أضِفها إلى محفظة هاتفك وتابع كل زيارة.';

  @override
  String get walletUnavailableTitle => 'لا توجد بطاقة رقمية هنا بعد';

  @override
  String get walletUnavailableBody =>
      'هذا الصالون لا يقدّم بطاقات أختام رقمية بعد.';

  @override
  String get walletInactive =>
      'أوقف الصالون هذه البطاقة مؤقتًا. أختامك محفوظة.';

  @override
  String get walletVisitsLabel => 'الحلاقات';

  @override
  String walletHaircuts(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count حلاقة حتى الآن',
      few: '$count حلاقات حتى الآن',
      two: 'حلاقتان حتى الآن',
      one: 'حلاقة واحدة حتى الآن',
      zero: 'لا حلاقات بعد',
    );
    return '$_temp0';
  }

  @override
  String walletStampsLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count ختمًا متبقيًا للمكافأة',
      few: '$count أختام متبقية للمكافأة',
      two: 'ختمان متبقيان للمكافأة',
      one: 'ختم واحد متبقٍ للمكافأة',
      zero: 'مكافأتك في الزيارة القادمة',
    );
    return '$_temp0';
  }

  @override
  String walletRewardReadyBody(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مكافآت جاهزة — اطلبها من الاستقبال في زيارتك القادمة.',
      one: 'مكافأتك جاهزة — اطلبها من الاستقبال في زيارتك القادمة.',
    );
    return '$_temp0';
  }

  @override
  String walletRewardReady(String n) {
    return '$n جاهزة';
  }

  @override
  String get walletGetTitle => 'بطاقة أختامك في جيبك';

  @override
  String get walletGetBody => 'بطاقة رقمية بأختامك وكل حلاقة، محدّثة دائمًا.';

  @override
  String get walletGetPointStamps =>
      'تُضاف الأختام تلقائيًا عند الدفع في الصالون.';

  @override
  String get walletGetPointWallet =>
      'أضِفها إلى Apple Wallet أو Google Wallet بلمسة واحدة.';

  @override
  String get walletGetPointPhones => 'تعمل على كل الهواتف عبر بطاقة الويب.';

  @override
  String get walletGetCta => 'احصل على بطاقتي';

  @override
  String get walletAddApple => 'أضِف إلى Apple Wallet';

  @override
  String get walletAddGoogle => 'أضِف إلى Google Wallet';

  @override
  String get walletInApple => 'في Apple Wallet · فتح';

  @override
  String get walletInGoogle => 'في Google Wallet · فتح';

  @override
  String get walletOpenWeb => 'فتح بطاقة الويب';

  @override
  String get walletWebHint =>
      'احفظ بطاقة الويب على الشاشة الرئيسية لتبقى على بُعد لمسة.';

  @override
  String get walletOpenFailed => 'تعذّر فتح البطاقة. حاول مرة أخرى.';

  @override
  String get walletShowAtDesk => 'اعرض هذا في الاستقبال';

  @override
  String get walletQrLabel => 'رمز QR للبطاقة ليمسحه الاستقبال';

  @override
  String get walletDeskCode => 'رمز الاستقبال';

  @override
  String get walletCopyCode => 'نسخ الرمز';

  @override
  String get walletCodeCopied => 'تم نسخ الرمز';

  @override
  String get nearbyTitle => 'رحّبوا بي عندما أمرّ بالقرب';

  @override
  String get nearbyBody =>
      'تصلك رسالة قصيرة من الصالون عندما تكون قريبًا — ولا تتجاوز الحد الذي يضعه الصالون.';

  @override
  String get nearbyPrivacy =>
      'نستخدم فقط دخولك منطقة الصالون. لا نتتبّع مسارك ولا نحفظه.';

  @override
  String get nearbyNeedsAlways =>
      'اسمح بالموقع «دائمًا» ليعمل هذا والتطبيق مغلق.';

  @override
  String get nearbyPermissionNeeded => 'يلزم إذن الموقع لتنبيهات القرب.';

  @override
  String get nearbyOpenSettings => 'فتح الإعدادات';

  @override
  String get nearbyOnToast => 'تنبيهات القرب مفعّلة';

  @override
  String get nearbyOffToast => 'تنبيهات القرب متوقفة';

  @override
  String get nearbyRetry => 'تعذّر تحميل تنبيهات القرب. إعادة المحاولة';
}
