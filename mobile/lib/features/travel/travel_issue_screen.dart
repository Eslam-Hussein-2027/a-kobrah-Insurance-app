import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../persons/person.dart';
import '../persons/persons_repository.dart';
import 'travel_models.dart';
import 'travel_repository.dart';

/// Travel request, step 1: the insured person, then the trip (zone, length of stay, start date).
/// "Know the price" opens the review with the total and the issue button. One insured per policy.
class TravelIssueScreen extends ConsumerWidget {
  const TravelIssueScreen({super.key, this.initialZone, this.initialDays});

  /// Pre-selected from the price calculator.
  final String? initialZone;
  final int? initialDays;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AsyncView(
      value: ref.watch(travelOptionsProvider),
      onRetry: () => ref.invalidate(travelOptionsProvider),
      builder: (options) => options.zones.isEmpty
          ? Scaffold(
              appBar: AppBar(),
              body: ErrorView(message: l10n.travelUnavailable),
            )
          : _TravelForm(options: options, initialZone: initialZone, initialDays: initialDays),
    );
  }
}

class _TravelForm extends ConsumerStatefulWidget {
  const _TravelForm({required this.options, this.initialZone, this.initialDays});

  final TravelOptions options;
  final String? initialZone;
  final int? initialDays;

  @override
  ConsumerState<_TravelForm> createState() => _TravelFormState();
}

class _TravelFormState extends ConsumerState<_TravelForm> {
  final _formKey = GlobalKey<FormState>();

  late TravelZone? _zone = widget.options.zone(widget.initialZone ?? '');
  late int? _days = _zone?.duration(widget.initialDays ?? 0)?.days;
  DateTime _startDate = DateUtils.dateOnly(DateTime.now()).add(const Duration(days: 1));

  /// The insured; the account holder by default once the list is loaded.
  int? _personId;
  bool _personChosen = false;

  Future<void> _pickStartDate() async {
    final today = DateUtils.dateOnly(DateTime.now());
    final picked = await showDatePicker(
      context: context,
      initialDate: _startDate,
      firstDate: today,
      lastDate: today.add(Duration(days: widget.options.maxStartDaysAhead)),
    );
    if (picked != null) setState(() => _startDate = picked);
  }

  /// "+": add a person and select them.
  Future<void> _addPerson() async {
    final added = await context.push<Person>('/persons/new');
    if (added != null && mounted) {
      setState(() {
        _personId = added.id;
        _personChosen = true;
      });
    }
  }

  /// The travel partner prints passport names: English letters (when it is linked).
  bool get _latinNames => ref.read(personOptionsProvider).asData?.value.latinNames ?? false;

  void _showPrice(Person? insured) {
    if (!_formKey.currentState!.validate() || insured == null || !insured.canTravel) return;
    if (_latinNames && !insured.hasLatinName) return;

    final zone = _zone!;
    context.push(
      '/travel/review',
      extra: TravelSelection(
        zone: zone,
        duration: zone.duration(_days!)!,
        startDate: _startDate,
        travellers: [insured],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final persons = ref.watch(personsProvider);
    final latinNames = ref.watch(personOptionsProvider).asData?.value.latinNames ?? false;
    final all = persons.asData?.value ?? const <Person>[];
    final selectedId = _personChosen ? _personId : (_personId ?? all.firstOrNull?.id);
    final insured = all.where((p) => p.id == selectedId).firstOrNull;
    final zone = _zone;
    String? required(Object? value) => value == null ? l10n.requiredField : null;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.travelIssueTitle)),
      bottomNavigationBar: BottomActionBar(
        button: PrimaryButton(label: l10n.showPrice, onPressed: persons.hasValue ? () => _showPrice(insured) : null),
      ),
      body: Form(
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
                  label: l10n.insuredName,
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: AsyncView(
                          value: persons,
                          onRetry: () => ref.invalidate(personsProvider),
                          // A new field when the selection is set from outside (after "+").
                          builder: (list) => KeyedSubtree(
                            key: ValueKey('insured-$selectedId-${list.length}'),
                            child: ChoiceField(
                              key: const ValueKey('insured'),
                              title: l10n.insuredName,
                              options: [for (final person in list) (value: '${person.id}', label: person.name)],
                              value: selectedId?.toString(),
                              hint: list.isEmpty ? l10n.addInsuredHint : l10n.chooseInsuredHint,
                              validator: required,
                              onChanged: (value) => setState(() {
                                _personId = int.tryParse(value);
                                _personChosen = true;
                              }),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      SizedBox.square(
                        dimension: 52,
                        child: IconButton.filled(
                          key: const ValueKey('add-insured'),
                          tooltip: l10n.addPerson,
                          style: IconButton.styleFrom(
                            backgroundColor: AppColors.navy,
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                          onPressed: _addPerson,
                          icon: const Icon(Icons.add, size: 26),
                        ),
                      ),
                    ],
                  ),
                ),
                if (insured != null && !insured.canTravel)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 14),
                    child: NoticeBanner(
                      icon: Icons.badge_outlined,
                      message: l10n.passportRequiredFor(insured.name),
                      action: TextButton(
                        style: TextButton.styleFrom(padding: EdgeInsets.zero, minimumSize: const Size(0, 32)),
                        onPressed: () => context.push('/persons/${insured.id}/edit', extra: insured),
                        child: Text(l10n.addPassport),
                      ),
                    ),
                  )
                else if (insured != null && latinNames && !insured.hasLatinName)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 14),
                    child: NoticeBanner(
                      icon: Icons.translate,
                      message: l10n.latinNameRequiredFor(insured.name),
                      action: TextButton(
                        style: TextButton.styleFrom(padding: EdgeInsets.zero, minimumSize: const Size(0, 32)),
                        onPressed: () => context.push('/persons/${insured.id}/edit', extra: insured),
                        child: Text(l10n.editDetails),
                      ),
                    ),
                  ),
              ],
            ),
            SectionTitle(l10n.insuranceDetails),
            FormSection(
              children: [
                LabeledField(
                  required: true,
                  label: l10n.geographicZone,
                  child: ChoiceField(
                    key: const ValueKey('zone'),
                    title: l10n.geographicZone,
                    options: [for (final z in widget.options.zones) (value: z.value, label: z.label)],
                    value: zone?.value,
                    validator: required,
                    onChanged: (value) => setState(() {
                      _zone = widget.options.zone(value);
                      if (_zone?.duration(_days ?? 0) == null) _days = null;
                    }),
                  ),
                ),
                LabeledField(
                  required: true,
                  label: l10n.stayLength,
                  // Each zone has its own lengths: a new field when the zone changes.
                  child: KeyedSubtree(
                    key: ValueKey('days-${zone?.value}-$_days'),
                    child: ChoiceField(
                      key: const ValueKey('days'),
                      title: l10n.stayLength,
                      options: [
                        for (final d in zone?.durations ?? const <TravelDuration>[])
                          (value: '${d.days}', label: daysLabel(context, d.days)),
                      ],
                      value: _days?.toString(),
                      hint: zone == null ? l10n.chooseZoneFirst : null,
                      validator: required,
                      onChanged: (value) => setState(() => _days = int.tryParse(value)),
                    ),
                  ),
                ),
                LabeledField(
                  required: true,
                  label: l10n.insuranceStartDate,
                  child: InkWell(
                    key: const ValueKey('start-date'),
                    borderRadius: BorderRadius.circular(14),
                    onTap: _pickStartDate,
                    child: InputDecorator(
                      decoration: const InputDecoration(
                        suffixIcon: Icon(Icons.calendar_month_outlined, color: AppColors.navy),
                      ),
                      child: Text(
                        '${formatDate(context, isoDate(_startDate))} - '
                        '${DateFormat.EEEE(Localizations.localeOf(context).languageCode).format(_startDate)}',
                        style: const TextStyle(fontSize: 15),
                      ),
                    ),
                  ),
                ),
                if (_days != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 14),
                    child: Text(
                      l10n.coverageEndsOn(formatDate(context, isoDate(_startDate.add(Duration(days: _days! - 1))))),
                      style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

String daysLabel(BuildContext context, int days) => context.l10n.daysCount(days);

String travellersLabel(BuildContext context, int count) => context.l10n.travellersCount(count);
