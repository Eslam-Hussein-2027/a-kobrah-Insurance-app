import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/l10n.dart';
import '../../core/text_input.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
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

  String? _requiredText(String? value, {int min = 2}) =>
      (value == null || value.trim().length < min) ? context.l10n.requiredField : null;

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
                      decoration: InputDecoration(hintText: l10n.tripleNameHint, errorText: _errors['full_name']),
                      validator: (value) => _requiredText(value, min: 3),
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.surname,
                    child: TextFormField(
                      key: const ValueKey('surname'),
                      controller: _surname,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(errorText: _errors['surname']),
                      validator: _requiredText,
                    ),
                  ),
                  LabeledField(
                    required: true,
                    label: l10n.gender,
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
                  LabeledField(
                    required: true,
                    label: l10n.nationality,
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
