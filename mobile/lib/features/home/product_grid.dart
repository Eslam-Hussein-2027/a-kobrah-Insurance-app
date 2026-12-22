import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme.dart';
import '../catalog/catalog_models.dart';
import '../catalog/product_icon.dart';

/// The home screen's products and product cards (e.g. التأمين الصحي): small cards, three to a row,
/// each with its line icon and name. A short last row stays centred.
class ProductGrid extends StatelessWidget {
  const ProductGrid({super.key, required this.entries});

  final List<CatalogEntry> entries;

  static const _spacing = 10.0;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = (constraints.maxWidth - 2 * _spacing) / 3;
        // Full width, so the centring does not depend on how the parent sizes the Wrap.
        return SizedBox(
          width: constraints.maxWidth,
          child: Wrap(
            alignment: WrapAlignment.center,
            spacing: _spacing,
            runSpacing: _spacing,
            children: [
              for (final entry in entries)
                SizedBox(
                  width: width,
                  child: _ProductCard(entry: entry),
                ),
            ],
          ),
        );
      },
    );
  }
}

class _ProductCard extends StatelessWidget {
  const _ProductCard({required this.entry});

  final CatalogEntry entry;

  static const _iconSize = 36.0;
  static const _fontSize = 14.0;
  static const _lineHeight = 1.4;

  @override
  Widget build(BuildContext context) {
    final lineIcon = productLineIcon(entry.code);
    // Room for two lines in every card, so the cards in a row are the same height.
    final textHeight = MediaQuery.textScalerOf(context).scale(_fontSize) * _lineHeight * 2 + 2;

    return DecoratedBox(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        boxShadow: const [BoxShadow(color: Color(0x0F14178F), blurRadius: 12, offset: Offset(0, 4))],
      ),
      child: Material(
        color: Colors.white,
        clipBehavior: Clip.antiAlias,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: const BorderSide(color: AppColors.border),
        ),
        child: InkWell(
          onTap: () => context.push(entry.route),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(8, 18, 8, 12),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                SizedBox.square(
                  dimension: _iconSize,
                  child: lineIcon != null
                      ? Image.asset(lineIcon, color: AppColors.navy, semanticLabel: entry.name)
                      : Icon(productIcon(entry.icon), color: AppColors.navy, size: _iconSize - 4),
                ),
                const SizedBox(height: 10),
                SizedBox(
                  height: textHeight,
                  child: Center(
                    child: Text(
                      entry.name,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: _fontSize,
                        fontWeight: FontWeight.w600,
                        height: _lineHeight,
                        color: AppColors.ink,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
