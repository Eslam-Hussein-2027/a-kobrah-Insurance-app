import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/l10n.dart';
import '../../core/text_input.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import 'mrz.dart';
import 'passport_scanner.dart';
import 'person.dart';
import 'persons_repository.dart';

/// Add (person == null) or edit a traveller, with what their passport says.
class PersonFormScreen extends ConsumerStatefulWidget {
  const PersonFormScreen({super.key, this.person});

  final Person? person;

  @override
  ConsumerState<PersonFormScreen> createState() => _PersonFormScreenState();
}

class _PersonFormScreenState extends ConsumerState<PersonFormScreen> {
  static const _fields = ['full_name', 'surname', 'gender', 'nationality', 'birth_date', 'birth_place', 'passport_no'];

  final _formKey = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.person?.fullName);
  late final _surname = TextEditingController(text: widget.person?.surname);
  late final _birthPlace = TextEditingController(text: widget.person?.birthPlace);
  late final _passport = TextEditingController(text: widget.person?.passportNo);
  late String? _gender = widget.person?.gender?.value;
  late String? _nationality = widget.person?.nationality?.value;
  late DateTime? _birthDate = widget.person == null ? null : DateTime.tryParse(widget.person!.birthDate);
  bool _saving = false;
  bool _scanning = false;

  /// Bumped when a passport scan fills the pickers, so they show the new values.
  int _filled = 0;
  Map<String, String?> _errors = const {};

  bool get _editing => widget.person != null;

  @override
  void dispose() {
    for (final controller in [_name, _surname, _birthPlace, _passport]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _pickBirthDate() async {
    final today = DateUtils.dateOnly(DateTime.now());
    final picked = await showDatePicker(
      context: context,
      initialDate: _birthDate ?? DateTime(today.year - 30),
      firstDate: DateTime(1900),
      lastDate: today,
      initialEntryMode: DatePickerEntryMode.calendarOnly,
    );
    if (picked != null) setState(() => _birthDate = picked);
  }

  Future<void> _save(PersonOptions options) async {
    if (!_formKey.currentState!.validate()) return;

    final l10n = context.l10n;
    setState(() {
      _saving = true;
      _errors = const {};
    });

    final input = PersonInput(
      fullName: _name.text.trim(),
      surname: _surname.text.trim(),
      gender: _gender!,
      nationality: _nationality ?? options.defaultNationality!,
      birthDate: isoDate(_birthDate!),
      birthPlace: _birthPlace.text.trim(),
      passportNo: toWesternDigits(_passport.text.trim()).replaceAll(' ', '').toUpperCase(),
    );

    try {
      final repository = ref.read(personsRepositoryProvider);
      final saved = _editing ? await repository.update(widget.person!.id, input) : await repository.create(input);
      ref.invalidate(personsProvider);
      if (!mounted) return;
      showMessage(context, _editing ? l10n.personUpdated : l10n.personAdded);
      // The caller (e.g. the travel request) can select the person it just added.
      context.pop(saved);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _errors = {for (final field in _fields) field: e.fieldError(field)});
      if (e.fieldErrors.isEmpty) showMessage(context, errorMessage(context, e), isError: true);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    final l10n = context.l10n;
    final confirmed = await confirmDialog(
      context,
      title: l10n.deletePerson,
      message: l10n.deletePersonConfirm(widget.person!.name),
      confirmLabel: l10n.delete,
      destructive: true,
    );
    if (!confirmed || !mounted) return;

    try {
      await ref.read(personsRepositoryProvider).delete(widget.person!.id);
      ref.invalidate(personsProvider);
      if (!mounted) return;
      showMessage(context, l10n.personDeleted);
      context.pop();
    } on ApiException catch (e) {
      if (mounted) showMessage(context, errorMessage(context, e), isError: true);
    }
  }

  /// Fill the form from the passport's machine-readable lines (all but the place of birth).
  Future<void> _scanPassport(PersonOptions options) async {
    final l10n = context.l10n;
    final scanner = ref.read(passportScannerProvider);

    setState(() => _scanning = true);
    try {
      final text = await scanner.scan(context);
      if (text == null || !mounted) return;

      final mrz = parsePassportMrz(text);
      if (mrz == null) {
        showMessage(context, l10n.passportScanFailed, isError: true);
        return;
      }

      setState(() {
        if (mrz.givenNames != null) _name.text = mrz.givenNames!;
        if (mrz.surname != null) _surname.text = mrz.surname!;
        if (mrz.gender != null) _gender = mrz.gender;
        if (options.nationalities.any((n) => n.value == mrz.nationality)) _nationality = mrz.nationality;
        if (mrz.birthDate != null) _birthDate = mrz.birthDate;
        if (mrz.passportNo != null) _passport.text = mrz.passportNo!;
        _filled++;
      });
      showMessage(context, mrz.verified ? l10n.passportScanDone : l10n.passportScanCheck);
    } catch (_) {
      if (mounted) showMessage(context, l10n.passportScanFailed, isError: true);
    } finally {
      if (mounted) setState(() => _scanning = false);
    }
  }

  String? _requiredText(String? value, {int min = 2}) =>
      (value == null || value.trim().length < min) ? context.l10n.requiredField : null;

  /// With the travel partner linked, names are typed in English letters as in the passport.
  String? _nameText(PersonOptions options, String? value, {int min = 2}) =>
      _requiredText(value, min: min) ??
      (options.latinNames && !isLatinName(value!) ? context.l10n.latinNameError : null);

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final options = ref.watch(personOptionsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(_editing ? l10n.editPerson : l10n.addPersonTitle),
        actions: [
          if (_editing)
            IconButton(
              tooltip: l10n.delete,
              onPressed: _delete,
              icon: const Icon(Icons.delete_outline, color: AppColors.danger),
            ),
        ],
      ),
      bottomNavigationBar: BottomActionBar(
        button: PrimaryButton(
          label: _editing ? l10n.save : l10n.add,
          loading: _saving,
          onPressed: options.hasValue ? () => _save(options.requireValue) : null,
        ),
      ),
      body: AsyncView(
        value: options,
        onRetry: () => ref.invalidate(personOptionsProvider),
        builder: (options) => Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
            children: [
              NoticeBanner(title: l10n.notice, message: l10n.checkBeforeSending),
              if (ref.watch(passportScannerProvider).supported) ...[
                const SizedBox(height: 12),
                _ScanPassportBanner(scanning: _scanning, onTap: () => _scanPassport(options)),
              ],
              SectionTitle(l10n.insuredDetails),
              FormSection(
                children: [
                  LabeledField(
                    required: true,
                    label: l10n.tripleName,
                    child: TextFormField(
                      key: const ValueKey('full_name'),
                      controller: _name,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(
                        hintText: options.latinNames ? 'AHMED ALI SALEM' : l10n.tripleNameHint,
                        helperText: options.latinNames ? l10n.latinNameHint : null,
                        errorText: _errors['full_name'],
                      ),
                      validator: (value) => _nameText(options, value, min: 3),
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.surname,
                    child: TextFormField(
                      key: const ValueKey('surname'),
                      controller: _surname,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(
                        hintText: options.latinNames ? 'ALSHERIF' : null,
                        helperText: options.latinNames ? l10n.latinNameHint : null,
                        errorText: _errors['surname'],
                      ),
                      validator: (value) => _nameText(options, value),
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.gender,
                    // A new field when a passport scan sets the value.
                    child: KeyedSubtree(
                      key: ValueKey('gender-$_filled'),
                      child: ChoiceField(
                        key: const ValueKey('gender'),
                        title: l10n.gender,
                        options: options.genders,
                        value: _gender,
                        errorText: _errors['gender'],
                        validator: (value) => value == null ? l10n.requiredField : null,
                        onChanged: (value) => setState(() => _gender = value),
                      ),
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.nationality,
                    // A new field when a passport scan sets the value.
                    child: KeyedSubtree(
                      key: ValueKey('nationality-$_filled'),
                      child: ChoiceField(
                        key: const ValueKey('nationality'),
                        title: l10n.nationality,
                        options: options.nationalities,
                        // Libyan unless changed.
                        value: _nationality ?? options.defaultNationality,
                        errorText: _errors['nationality'],
                        validator: (value) => value == null ? l10n.requiredField : null,
                        onChanged: (value) => setState(() => _nationality = value),
                      ),
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.birthDate,
                    child: FormField<DateTime>(
                      key: ValueKey('birth_date-$_birthDate'),
                      initialValue: _birthDate,
                      validator: (_) => _birthDate == null ? l10n.requiredField : null,
                      builder: (field) => InkWell(
                        borderRadius: BorderRadius.circular(14),
                        onTap: _pickBirthDate,
                        child: InputDecorator(
                          isEmpty: _birthDate == null,
                          decoration: InputDecoration(
                            hintText: l10n.tapToChooseDate,
                            errorText: _errors['birth_date'] ?? field.errorText,
                            suffixIcon: const Icon(Icons.calendar_month_outlined, color: AppColors.navy),
                          ),
                          child: _birthDate == null
                              ? null
                              : Text(formatDate(context, isoDate(_birthDate!)), style: const TextStyle(fontSize: 15)),
                        ),
                      ),
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.birthPlace,
                    child: TextFormField(
                      key: const ValueKey('birth_place'),
                      controller: _birthPlace,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(hintText: l10n.birthPlaceHint, errorText: _errors['birth_place']),
                      validator: _requiredText,
                    ),
                  ),
                ],
              ),
              SectionTitle(l10n.identityDetails),
              FormSection(
                children: [
                  LabeledField(
                    required: true,
                    label: l10n.passportNo,
                    child: TextFormField(
                      key: const ValueKey('passport_no'),
                      controller: _passport,
                      textDirection: TextDirection.ltr,
                      textCapitalization: TextCapitalization.characters,
                      decoration: InputDecoration(hintText: 'LY1234567', errorText: _errors['passport_no']),
                      validator: (value) {
                        final passport = toWesternDigits(value?.trim() ?? '').replaceAll(' ', '');
                        return RegExp(r'^[A-Za-z0-9]{5,20}$').hasMatch(passport) ? null : l10n.passportInvalid;
                      },
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Green box at the top of the form: photograph the passport to fill the form.
class _ScanPassportBanner extends StatelessWidget {
  const _ScanPassportBanner({required this.scanning, required this.onTap});

  final bool scanning;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Material(
      color: AppColors.successTint,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: AppColors.success.withValues(alpha: 0.25)),
      ),
      child: InkWell(
        key: const ValueKey('scan-passport'),
        borderRadius: BorderRadius.circular(16),
        onTap: scanning ? null : onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.passportScanTitle, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 4),
                    Text(
                      scanning ? l10n.passportScanReading : l10n.passportScanBody,
                      style: const TextStyle(fontSize: 13, height: 1.5, color: AppColors.ink),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              scanning
                  ? const SizedBox.square(dimension: 26, child: CircularProgressIndicator(strokeWidth: 2.5))
                  : const Icon(Icons.document_scanner_outlined, size: 30, color: AppColors.success),
            ],
          ),
        ),
      ),
    );
  }
}
