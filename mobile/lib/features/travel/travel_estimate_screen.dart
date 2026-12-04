import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import 'travel_issue_screen.dart';
import 'travel_models.dart';
import 'travel_repository.dart';

/// "Know the price" for travel. Our table: price per traveller × travellers, computed live. When the travel
/// policy system prices by age (`price_by_age`), each traveller's date of birth is asked and the server
/// calculates (POST /travel/estimate).
class TravelEstimateScreen extends ConsumerStatefulWidget {
  const TravelEstimateScreen({super.key});

  @override
  ConsumerState<TravelEstimateScreen> createState() => _TravelEstimateScreenState();
}

class _TravelEstimateScreenState extends ConsumerState<TravelEstimateScreen> {
  String? _zoneValue;
  int? _days;
  int _travellers = 1;

  // Price by age (the travel partner is linked): one date of birth per traveller.
  final List<DateTime?> _birthDates = [null];
  bool _showMissing = false;
  bool _calculating = false;
  int _request = 0;
  TravelEstimate? _estimate;
  String? _error;

  /// Any change clears the price shown: it was for the old choices.
  void _changed(VoidCallback change) => setState(() {
    change();
    _request++;
    _estimate = null;
    _error = null;
    _calculating = false;
  });

  Future<void> _pickBirthDate(int index) async {
    final today = DateUtils.dateOnly(DateTime.now());
    final picked = await showDatePicker(
      context: context,
      initialDate: _birthDates[index] ?? DateTime(today.year - 30),
      firstDate: DateTime(1900),
      lastDate: today,
      initialEntryMode: DatePickerEntryMode.calendarOnly,
    );
    if (picked != null) _changed(() => _birthDates[index] = picked);
  }

  Future<void> _calculate(TravelZone zone, TravelDuration duration) async {
    if (_birthDates.contains(null)) {
      setState(() => _showMissing = true);
      return;
    }

    final request = ++_request;
    setState(() {
      _calculating = true;
      _error = null;
    });

    try {
      final estimate = await ref
          .read(travelRepositoryProvider)
          .estimate(zone: zone.value, days: duration.days, birthDates: [for (final date in _birthDates) date!]);
      if (mounted && request == _request) setState(() => _estimate = estimate);
    } catch (error) {
      if (mounted && request == _request) setState(() => _error = errorMessage(context, error));
    } finally {
      if (mounted && request == _request) setState(() => _calculating = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.travelPriceTitle)),
      body: AsyncView(
        value: ref.watch(travelOptionsProvider),
        onRetry: () => ref.invalidate(travelOptionsProvider),
        builder: (options) {
          if (options.zones.isEmpty) return ErrorView(message: l10n.travelUnavailable);

          final zone = options.zone(_zoneValue ?? '') ?? options.zones.first;
          final duration = zone.duration(_days ?? -1) ?? zone.durations.first;
          final total = duration.pricePerTraveller * _travellers;
          final estimate = _estimate;
          void issue() => context.pushReplacement('/travel/issue?zone=${zone.value}&days=${duration.days}');

          return Column(
            children: [
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                  children: [
                    SectionTitle(l10n.destination, padding: const EdgeInsets.fromLTRB(0, 8, 0, 10)),
                    ChoiceChips<String>(
                      expand: true,
                      options: [for (final z in options.zones) (z.value, z.label)],
                      selected: zone.value,
                      onSelected: (value) => _changed(() => _zoneValue = value),
                    ),
                    SectionTitle(l10n.tripLength),
                    ChoiceChips<int>(
                      expand: zone.durations.length <= 4,
                      options: [for (final d in zone.durations) (d.days, daysLabel(context, d.days))],
                      selected: duration.days,
                      onSelected: (days) => _changed(() => _days = days),
                    ),
                    if (options.priceByAge) ...[
                      SectionTitle(l10n.travellersBirthDates),
                      for (var i = 0; i < _birthDates.length; i++)
                        _BirthDateField(
                          key: ValueKey('traveller-$i-${_birthDates.length}'),
                          label: l10n.travellerNumber(i + 1),
                          date: _birthDates[i],
                          missing: _showMissing && _birthDates[i] == null,
                          onTap: () => _pickBirthDate(i),
                          onRemove: _birthDates.length > 1 ? () => _changed(() => _birthDates.removeAt(i)) : null,
                        ),
                      if (_birthDates.length < options.maxTravellers)
                        Align(
                          alignment: AlignmentDirectional.centerStart,
                          child: TextButton.icon(
                            onPressed: () => _changed(() => _birthDates.add(null)),
                            icon: const Icon(Icons.person_add_alt_1_outlined),
                            label: Text(l10n.addTraveller),
                          ),
                        ),
                      const SizedBox(height: 12),
                      if (_error != null) NoticeBanner(message: _error!, tone: StatusTone.danger),
                      if (estimate != null) ...[
                        PriceCard(
                          title: l10n.estimatedPrice,
                          total: formatMoney(context, estimate.premium),
                          rows: [
                            for (final (i, traveller) in estimate.travellers.indexed)
                              (
                                '${l10n.travellerNumber(i + 1)} · ${l10n.ageInYears(traveller.age)}',
                                formatMoney(context, traveller.premium),
                              ),
                          ],
                        ),
                        if (estimate.fromPartner) ...[
                          const SizedBox(height: 12),
                          Text(
                            l10n.priceFromTravelSystem,
                            style: const TextStyle(fontSize: 13, color: AppColors.muted),
                          ),
                        ],
                      ],
                    ] else ...[
                      SectionTitle(l10n.travellersNumber),
                      _Stepper(
                        value: _travellers,
                        max: options.maxTravellers,
                        label: travellersLabel(context, _travellers),
                        onChanged: (value) => setState(() => _travellers = value),
                      ),
                      const SizedBox(height: 24),
                      PriceCard(
                        title: l10n.estimatedPrice,
                        total: formatMoney(context, amount(total)),
                        rows: [(l10n.pricePerTraveller, formatMoney(context, amount(duration.pricePerTraveller)))],
                      ),
                    ],
                    const SizedBox(height: 12),
                    Text(l10n.estimateDisclaimer, style: const TextStyle(fontSize: 13, color: AppColors.muted)),
                  ],
                ),
              ),
              BottomActionBar(
                button: options.priceByAge && estimate == null
                    ? PrimaryButton(
                        label: l10n.calculatePrice,
                        loading: _calculating,
                        onPressed: () => _calculate(zone, duration),
                      )
                    : PrimaryButton(label: l10n.issueNow, onPressed: issue),
              ),
            ],
          );
        },
      ),
    );
  }
}

/// One traveller's date of birth (tap to choose), with a button to remove the traveller.
class _BirthDateField extends StatelessWidget {
  const _BirthDateField({
    super.key,
    required this.label,
    required this.date,
    required this.missing,
    required this.onTap,
    this.onRemove,
  });

  final String label;
  final DateTime? date;
  final bool missing;
  final VoidCallback onTap;
  final VoidCallback? onRemove;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final date = this.date;

    return LabeledField(
      required: true,
      label: label,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: InkWell(
              borderRadius: BorderRadius.circular(14),
              onTap: onTap,
              child: InputDecorator(
                isEmpty: date == null,
                decoration: InputDecoration(
                  hintText: '${l10n.birthDate} — ${l10n.tapToChooseDate}',
                  errorText: missing ? l10n.requiredField : null,
                  suffixIcon: const Icon(Icons.calendar_month_outlined, color: AppColors.navy),
                ),
                child: date == null
                    ? null
                    : Text(formatDate(context, isoDate(date)), style: const TextStyle(fontSize: 15)),
              ),
            ),
          ),
          if (onRemove != null)
            IconButton(
              tooltip: l10n.removeTraveller,
              onPressed: onRemove,
              icon: const Icon(Icons.delete_outline, color: AppColors.danger),
            ),
        ],
      ),
    );
  }
}

class _Stepper extends StatelessWidget {
  const _Stepper({required this.value, required this.max, required this.label, required this.onChanged});

  final int value;
  final int max;
  final String label;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(8),
        child: Row(
          children: [
            IconButton.outlined(
              tooltip: l10n.increase,
              onPressed: value < max ? () => onChanged(value + 1) : null,
              icon: const Icon(Icons.add),
            ),
            Expanded(
              child: Text(
                label,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
              ),
            ),
            IconButton.outlined(
              tooltip: l10n.decrease,
              onPressed: value > 1 ? () => onChanged(value - 1) : null,
              icon: const Icon(Icons.remove),
            ),
          ],
        ),
      ),
    );
  }
}
