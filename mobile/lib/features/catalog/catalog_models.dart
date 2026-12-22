/// Product catalog and company information served by the API (already localized).
library;

enum Issuance {
  /// Issued and paid in the app.
  instant,

  /// Sent as a request; staff reply with a price or issue it.
  request,
}

class ProductField {
  const ProductField({
    required this.key,
    required this.label,
    required this.type,
    required this.required,
    this.min,
    this.max,
    this.options = const [],
  });

  factory ProductField.fromJson(Map<String, dynamic> json) => ProductField(
    key: json['key'] as String,
    label: json['label'] as String,
    type: ProductFieldType.fromValue(json['type'] as String),
    required: json['required'] == true,
    min: json['min'] as num?,
    max: json['max'] as num?,
    options: ((json['options'] as List?) ?? const []).cast<Map<String, dynamic>>().map(FieldOption.fromJson).toList(),
  );

  final String key;
  final String label;
  final ProductFieldType type;
  final bool required;
  final num? min;
  final num? max;

  /// Choices of a [ProductFieldType.select] field.
  final List<FieldOption> options;
}

/// One choice of a select field: the value sent to the API and its label.
class FieldOption {
  const FieldOption({required this.value, required this.label});

  factory FieldOption.fromJson(Map<String, dynamic> json) =>
      FieldOption(value: json['value'].toString(), label: json['label'] as String);

  final String value;
  final String label;
}

enum ProductFieldType {
  text,
  integer,
  number,
  date,

  /// One of the customer's vehicles (sent as its id).
  vehicle,

  /// One of the field's options (sent as the option's value).
  select;

  static ProductFieldType fromValue(String value) =>
      ProductFieldType.values.firstWhere((t) => t.name == value, orElse: () => ProductFieldType.text);
}

class ProductDocument {
  const ProductDocument({required this.key, required this.label});

  factory ProductDocument.fromJson(Map<String, dynamic> json) =>
      ProductDocument(key: json['key'] as String, label: json['label'] as String);

  final String key;
  final String label;
}

class Product {
  const Product({
    required this.code,
    required this.name,
    required this.title,
    required this.description,
    required this.issuance,
    required this.icon,
    required this.covers,
    required this.documents,
    required this.fields,
    this.group,
  });

  factory Product.fromJson(Map<String, dynamic> json) => Product(
    code: json['code'] as String,
    name: json['name'] as String,
    title: json['title'] as String,
    description: json['description'] as String,
    issuance: json['issuance'] == 'instant' ? Issuance.instant : Issuance.request,
    icon: json['icon'] as String,
    covers: (json['covers'] as List).cast<String>(),
    documents: (json['documents'] as List).cast<Map<String, dynamic>>().map(ProductDocument.fromJson).toList(),
    fields: (json['fields'] as List).cast<Map<String, dynamic>>().map(ProductField.fromJson).toList(),
    group: json['group'] as String?,
  );

  static const motor = 'motor';

  /// وثيقة تأمين المركبات الآلية الموحدة: the motor steps with the unified cover.
  static const unifiedMotor = 'unified_motor';
  static const travel = 'travel';

  final String code;

  /// Short name ("التأمين الإجباري").
  final String name;

  /// Full name ("التأمين الإجباري للمركبات").
  final String title;
  final String description;
  final Issuance issuance;

  /// Icon key mapped by [productIcon].
  final String icon;
  final List<String> covers;
  final List<ProductDocument> documents;
  final List<ProductField> fields;

  /// Code of the card it sits in ([ProductGroup]), or null for its own card on the home screen.
  final String? group;

  bool get isInstant => issuance == Issuance.instant;
}

/// A card that holds several products, e.g. التأمين الصحي → Vitality and المسؤولية الطبية
/// (which in turn holds فردي and جماعي).
class ProductGroup {
  const ProductGroup({
    required this.code,
    required this.name,
    required this.description,
    required this.icon,
    this.parent,
  });

  factory ProductGroup.fromJson(Map<String, dynamic> json) => ProductGroup(
    code: json['code'] as String,
    name: json['name'] as String,
    description: json['description'] as String,
    icon: json['icon'] as String,
    parent: json['parent'] as String?,
  );

  final String code;
  final String name;
  final String description;

  /// Icon key mapped by [productIcon].
  final String icon;

  /// The card holding this one, or null when it is on the home screen.
  final String? parent;
}

/// One card of a catalog screen: a product, or a group of products.
class CatalogEntry {
  CatalogEntry.product(Product product)
    : code = product.code,
      name = product.name,
      description = product.description,
      icon = product.icon,
      isGroup = false;

  CatalogEntry.group(ProductGroup group)
    : code = group.code,
      name = group.name,
      description = group.description,
      icon = group.icon,
      isGroup = true;

  final String code;
  final String name;
  final String description;
  final String icon;
  final bool isGroup;

  String get route => isGroup ? '/groups/$code' : '/products/$code';
}

/// The offered products arranged in cards: what the home screen shows, and what each card holds.
class CatalogMenu {
  CatalogMenu(this.products, List<ProductGroup> groups) : _groups = {for (final group in groups) group.code: group};

  final List<Product> products;
  final Map<String, ProductGroup> _groups;

  ProductGroup? group(String code) => _groups[code];

  /// The home screen: products without a card, and the outermost cards, in catalog order.
  List<CatalogEntry> get home => entriesIn(null);

  /// What a card holds (or the home screen, for null): its products and the cards inside it.
  List<CatalogEntry> entriesIn(String? groupCode) {
    final entries = <CatalogEntry>[];
    final seen = <String>{};

    for (final product in products) {
      final chain = _chain(product);
      final CatalogEntry entry;

      if (groupCode == null) {
        entry = chain.isEmpty ? CatalogEntry.product(product) : CatalogEntry.group(_groups[chain.last]!);
      } else {
        final index = chain.indexOf(groupCode);
        if (index < 0) continue;
        entry = index == 0 ? CatalogEntry.product(product) : CatalogEntry.group(_groups[chain[index - 1]]!);
      }

      if (seen.add('${entry.isGroup ? 'g' : 'p'}:${entry.code}')) entries.add(entry);
    }

    return entries;
  }

  /// The product's card, then the card holding it, up to the one on the home screen.
  List<String> _chain(Product product) {
    final chain = <String>[];
    for (String? code = product.group; code != null && _groups.containsKey(code) && !chain.contains(code);) {
      chain.add(code);
      code = _groups[code]!.parent;
    }
    return chain;
  }
}

class Branch {
  const Branch({required this.name, required this.city, required this.phone, required this.isHeadOffice});

  factory Branch.fromJson(Map<String, dynamic> json) => Branch(
    name: json['name'] as String,
    city: json['city'] as String,
    phone: json['phone'] as String,
    isHeadOffice: json['is_head_office'] == true,
  );

  final String name;
  final String city;
  final String phone;
  final bool isHeadOffice;
}

class CompanyInfo {
  const CompanyInfo({
    required this.name,
    required this.phone,
    required this.website,
    required this.address,
    required this.branches,
    required this.about,
    required this.privacy,
  });

  factory CompanyInfo.fromJson(Map<String, dynamic> json) => CompanyInfo(
    name: json['name'] as String,
    phone: json['phone'] as String,
    website: json['website'] as String,
    address: json['address'] as String,
    branches: (json['branches'] as List).cast<Map<String, dynamic>>().map(Branch.fromJson).toList(),
    about: (json['about'] as List).cast<String>(),
    privacy: (json['privacy'] as List).cast<String>(),
  );

  final String name;
  final String phone;
  final String website;
  final String address;
  final List<Branch> branches;
  final List<String> about;
  final List<String> privacy;
}
