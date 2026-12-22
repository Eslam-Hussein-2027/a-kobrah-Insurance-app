import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import 'catalog_models.dart';
import 'catalog_repository.dart';
import 'product_icon.dart';

/// A card that holds several products, e.g. التأمين الصحي (Vitality, المسؤولية الطبية) or
/// المسؤولية الطبية (فردي, جماعي): pick one to open its page.
class GroupScreen extends ConsumerWidget {
  const GroupScreen({super.key, required this.code});

  final String code;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(),
      body: AsyncView(
        value: ref.watch(catalogMenuProvider),
        onRetry: () => ref
          ..invalidate(productsProvider)
          ..invalidate(productGroupsProvider),
        builder: (menu) {
          final group = menu.group(code);
          final entries = menu.entriesIn(code);
          if (group == null || entries.isEmpty) return ErrorView(message: context.l10n.unexpectedError);
          return _GroupBody(group: group, entries: entries);
        },
      ),
    );
  }
}

class _GroupBody extends StatelessWidget {
  const _GroupBody({required this.group, required this.entries});

  final ProductGroup group;
  final List<CatalogEntry> entries;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            IconBox(productIcon(group.icon), size: 56),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(group.name, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, height: 1.3)),
                  const SizedBox(height: 4),
                  Text(group.description, style: const TextStyle(fontSize: 14, color: AppColors.muted)),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        for (final entry in entries) ...[_EntryCard(entry: entry), const SizedBox(height: 12)],
      ],
    );
  }
}

class _EntryCard extends StatelessWidget {
  const _EntryCard({required this.entry});

  final CatalogEntry entry;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => context.push(entry.route),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              IconBox(productIcon(entry.icon), size: 48, filled: true),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(entry.name, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
                    const SizedBox(height: 2),
                    Text(entry.description, style: const TextStyle(fontSize: 13, color: AppColors.muted)),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              const Icon(Icons.chevron_right, color: AppColors.subtle),
            ],
          ),
        ),
      ),
    );
  }
}
