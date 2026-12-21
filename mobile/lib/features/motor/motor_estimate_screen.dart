import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/l10n.dart';
import '../../core/text_input.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../policies/models.dart';
import '../policies/policies_repository.dart';
import '../vehicles/regulator_class_fields.dart';
import '../vehicles/vehicle.dart';
import '../vehicles/vehicles_repository.dart';

/// "Know the price" for compulsory insurance, before registering the vehicle.
/// With the Insurance Supervisory Authority linked, the price follows its vehicle class (official tariff);
/// otherwise our tariff by manufacture year and engine size.
class MotorEstimateScreen extends ConsumerStatefulWidget {
  const MotorEstimateScreen({super.key, this.unified = false});

  /// The unified policy's price: the compulsory premium plus its addition.
  final bool unified;

  @override
  ConsumerState<MotorEstimateScreen> createState() => _MotorEstimateScreenState();
}

class _MotorEstimateScreenState extends ConsumerState<MotorEstimateScreen> {
  final _formKey = GlobalKey<FormState>();
  final _engine = TextEditingController();
  final _seats = TextEditingController();
  final _payload = TextEditingController();
  int? _year;
  String? _regType;
  String? _regSpec;
  String? _regDetail;
  Quote? _quote;
  bool _loading = false;

  @override
  void dispose() {
    for (final c in [_engine, _seats, _payload]) {
      c.dispose();
    }
    super.dispose();
  }

  void _clearQuote() {
    if (_quote != null) setState(() => _quote = null);
  }

  String? _digits(TextEditingController c) {
    final text = toWesternDigits(c.text.trim()).replaceAll('٫', '.');
    return text.isEmpty ? null : text;
  }

  Future<void> _calculate(RegulatorOptions? regulator) async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _loading = true);
    try {
      final repository = ref.read(policiesRepositoryProvider);
      final coverageTypeId = widget.unified ? await _unifiedCoverageId() : null;
      final quote = regulator != null
          ? await repository.estimate(
              regulatorTypeId: _regType,
              regulatorSpecId: _regSpec,
              regulatorDetailId: _regDetail,
              seats: int.tryParse(_digits(_seats) ?? ''),
              payloadTons: _digits(_payload),
              coverageTypeId: coverageTypeId,
            )
          : await repository.estimate(
              manufactureYear: _year!,
              engineCc: int.parse(_digits(_engine)!),
              coverageTypeId: coverageTypeId,
            );
      if (mounted) setState(() => _quote = quote);
    } on ApiException catch (e) {
      if (mounted) showMessage(context, errorMessage(context, e), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  /// The unified cover's id; the server refuses it if it is not offered.
  Future<int?> _unifiedCoverageId() async =>
      (await ref.read(coverageTypesProvider.future)).where((c) => c.isUnified).firstOrNull?.id;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final options = ref.watch(vehicleOptionsProvider);
    final regulator = options.asData?.value.regulator;
    final quote = _quote;

    return Scaffold(
      appBar: AppBar(title: Text(widget.unified ? l10n.unifiedPriceTitle : l10n.motorPriceTitle)),
      bottomNavigationBar: BottomActionBar(
        button: quote == null
            ? PrimaryButton(
                label: l10n.calculatePrice,
                loading: _loading,
                onPressed: options.hasValue && (regulator?.available ?? true) ? () => _calculate(regulator) : null,
              )
            : PrimaryButton(
                label: l10n.issueNow,
                onPressed: () => context.pushReplacement(
                  widget.unified ? '/motor/issue?coverage=${CoverageType.unified}' : '/motor/issue',
                ),
              ),
      ),
      body: AsyncView(
        value: options,
        onRetry: () => ref.invalidate(vehicleOptionsProvider),
        builder: (options) => Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (options.regulator case final regulator?) ..._officialInputs(regulator) else ..._tariffInputs(),
              const SizedBox(height: 22),
              if (quote != null) ...[
                PriceCard(
                  title: l10n.estimatedPriceOneYear,
                  total: formatMoney(context, quote.premium),
                  rows: [
                    if (!quote.official) ...[
                      (l10n.basePrice, formatMoney(context, quote.basePrice)),
                      for (final factor in quote.factors)
                        ('${factor.label} (${factor.input})', '× ${factor.multiplier}'),
                    ],
                    if (quote.fees.isNotEmpty) (l10n.netPremium, formatMoney(context, quote.netPremium)),
                    for (final fee in quote.fees) (fee.label, formatMoney(context, fee.amount)),
                  ],
                ),
                const SizedBox(height: 12),
              ],
              Text(
                widget.unified
                    ? l10n.unifiedPriceNote
                    : quote?.official == true
                    ? l10n.officialTariffNote
                    : l10n.estimateDisclaimer,
                style: const TextStyle(fontSize: 13, color: AppColors.muted),
              ),
            ],
          ),
        ),
      ),
    );
  }

  /// The authority's class, seats, and the load for goods vehicles / trailers.
  List<Widget> _officialInputs(RegulatorOptions regulator) {
    final l10n = context.l10n;
    final type = regulator.type(_regType);

    return [
      RegulatorClassFields(
        options: regulator,
        typeId: _regType,
        specId: _regSpec,
        detailId: _regDetail,
        onChanged: (type, spec, detail) => setState(() {
          _regType = type;
          _regSpec = spec;
          _regDetail = detail;
          _quote = null;
        }),
      ),
      LabeledField(
        label: l10n.seats,
        child: TextFormField(
          key: const ValueKey('seats'),
          controller: _seats,
          keyboardType: TextInputType.number,
          textDirection: TextDirection.ltr,
          maxLength: 3,
          inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9٠-٩]'))],
          decoration: const InputDecoration(hintText: '5', counterText: ''),
          onChanged: (_) => _clearQuote(),
        ),
      ),
      if (type?.needsTonnage ?? false)
        LabeledField(
          required: true,
          label: l10n.payloadTons,
          child: TextFormField(
            key: const ValueKey('payload_tons'),
            controller: _payload,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            textDirection: TextDirection.ltr,
            inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9٠-٩.٫]'))],
            decoration: InputDecoration(hintText: l10n.payloadExampleHint, suffixText: l10n.tonsUnit),
            onChanged: (_) => _clearQuote(),
            validator: (value) {
              final tons = double.tryParse(_digits(_payload) ?? '');
              return tons == null || (type!.number == 9 && tons <= 0) ? l10n.payloadRequired : null;
            },
          ),
        ),
    ];
  }

  /// Our tariff: manufacture year and engine size.
  List<Widget> _tariffInputs() {
    final l10n = context.l10n;
    final currentYear = DateTime.now().year;

    return [
      DropdownButtonFormField<int>(
        initialValue: _year,
        menuMaxHeight: 320,
        decoration: InputDecoration(labelText: l10n.year),
        items: [
          for (var year = currentYear + 1; year >= 1970; year--) DropdownMenuItem(value: year, child: Text('$year')),
        ],
        validator: (value) => value == null ? l10n.requiredField : null,
        onChanged: (value) => setState(() {
          _year = value;
          _quote = null;
        }),
      ),
      const SizedBox(height: 14),
      TextFormField(
        controller: _engine,
        keyboardType: TextInputType.number,
        inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9٠-٩]'))],
        decoration: InputDecoration(labelText: l10n.engineCc, suffixText: l10n.ccUnit, hintText: '1600'),
        onChanged: (_) => _clearQuote(),
        validator: (value) {
          final cc = int.tryParse(toWesternDigits(value?.trim() ?? ''));
          return (cc == null || cc < 50 || cc > 10000) ? l10n.engineCcInvalid : null;
        },
      ),
    ];
  }
}
