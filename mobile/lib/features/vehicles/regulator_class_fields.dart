import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../shared/widgets.dart';
import 'vehicle.dart';
import 'vehicles_repository.dart';

/// The Insurance Supervisory Authority's vehicle class, which sets the compulsory premium: the main
/// type, then one of its specific models, then (only when the type has them) an optional detail model.
/// Choosing another type clears the models.
class RegulatorClassFields extends ConsumerWidget {
  const RegulatorClassFields({
    super.key,
    required this.options,
    required this.typeId,
    required this.specId,
    required this.detailId,
    required this.onChanged,
    this.errors = const {},
  });

  final RegulatorOptions options;
  final String? typeId;
  final String? specId;
  final String? detailId;
  final void Function(String? typeId, String? specId, String? detailId) onChanged;

  /// Server errors by field (regulator_type_id, regulator_spec_id, regulator_detail_id).
  final Map<String, String?> errors;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;

    if (!options.available) {
      return Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: NoticeBanner(
          title: l10n.regulatorUnavailableTitle,
          message: l10n.regulatorUnavailableBody,
          action: TextButton(onPressed: () => ref.invalidate(vehicleOptionsProvider), child: Text(l10n.retry)),
        ),
      );
    }

    final typeId = this.typeId;
    final classes = typeId == null ? null : ref.watch(regulatorClassesProvider(typeId));
    String? required(String? value) => value == null ? l10n.requiredField : null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        LabeledField(
          required: true,
          label: l10n.regulatorType,
          child: ChoiceField(
            key: const ValueKey('regulator_type_id'),
            title: l10n.regulatorType,
            options: [for (final type in options.types) (value: type.value, label: type.label)],
            value: typeId,
            hint: l10n.regulatorTypeHint,
            errorText: errors['regulator_type_id'],
            validator: required,
            onChanged: (value) {
              if (value != typeId) onChanged(value, null, null);
            },
          ),
        ),
        if (typeId != null && classes != null)
          classes.when(
            loading: () => const Padding(padding: EdgeInsets.only(bottom: 14), child: LinearProgressIndicator()),
            error: (error, _) => Padding(
              padding: const EdgeInsets.only(bottom: 14),
              child: NoticeBanner(
                message: errorMessage(context, error),
                action: TextButton(
                  onPressed: () => ref.invalidate(regulatorClassesProvider(typeId)),
                  child: Text(l10n.retry),
                ),
              ),
            ),
            // A new subtree per type, so the pickers start empty after the type changes.
            data: (models) => KeyedSubtree(
              key: ValueKey(typeId),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  LabeledField(
                    required: true,
                    label: l10n.regulatorSpec,
                    child: ChoiceField(
                      key: const ValueKey('regulator_spec_id'),
                      title: l10n.regulatorSpec,
                      options: models.specs,
                      value: specId,
                      errorText: errors['regulator_spec_id'],
                      validator: required,
                      onChanged: (value) => onChanged(typeId, value, detailId),
                    ),
                  ),
                  if (models.details.isNotEmpty)
                    LabeledField(
                      label: l10n.regulatorDetail,
                      child: ChoiceField(
                        key: const ValueKey('regulator_detail_id'),
                        title: l10n.regulatorDetail,
                        options: models.details,
                        value: detailId,
                        errorText: errors['regulator_detail_id'],
                        onChanged: (value) => onChanged(typeId, specId, value),
                      ),
                    ),
                ],
              ),
            ),
          ),
      ],
    );
  }
}
